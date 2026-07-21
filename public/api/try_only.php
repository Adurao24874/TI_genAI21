<?php
$pythonSearchResult = (function() use (&$input, &$query, &$limit, &$searchType, &$nlpFeatures, &$nlpLocations, &$python_search_failed) {
    try {
        $serviceBase = 'http://127.0.0.1:8810';
        $healthUrl = $serviceBase . '/health';
        $searchUrl = $serviceBase . '/search';
        ensureEmbeddingServiceRunning($healthUrl, 45);  // Allow up to 45s for model loading on cold start
        // Support optional RAG parameters when caller selects search_type=rag
        $rag_mode = $input['rag_mode'] ?? $_GET['rag_mode'] ?? $_POST['rag_mode'] ?? null;
        $rag_top_k_retrieval = intval($input['rag_top_k_retrieval'] ?? $_GET['rag_top_k_retrieval'] ?? $_POST['rag_top_k_retrieval'] ?? 200);
        $rag_top_k_rerank = intval($input['rag_top_k_rerank'] ?? $_GET['rag_top_k_rerank'] ?? $_POST['rag_top_k_rerank'] ?? 20);
        $rag_include_explanations = ($input['rag_include_explanations'] ?? $_GET['rag_include_explanations'] ?? $_POST['rag_include_explanations'] ?? false) ? true : false;

        $payloadBody = ['query' => $query, 'limit' => $limit, 'search_type' => $searchType];
        if ($searchType === 'rag') {
            $payloadBody['rag_mode'] = $rag_mode ?? getenv('RAG_MODE') ?: 'rerank';
            $payloadBody['rag_top_k_retrieval'] = $rag_top_k_retrieval;
            $payloadBody['rag_top_k_rerank'] = $rag_top_k_rerank;
            $payloadBody['rag_include_explanations'] = $rag_include_explanations;
        }

        debug_log("Forwarding to Python /search with payload: " . json_encode($payloadBody));

        // TEST SUPPORT (TEST MODE ONLY) - DO NOT USE IN PRODUCTION
        // For automated tests we accept a `test_rag_properties` array in the request JSON. When
        // provided, the endpoint will mock the python /search response using that array and
        // return it as if it were the RAG results. This hook exists only to make deterministic
        // end-to-end tests possible and must NOT be used in production traffic.
        if (!empty($input['test_rag_properties']) && is_array($input['test_rag_properties'])) {
            $resp = json_encode(['properties' => $input['test_rag_properties'], 'query' => $query]);
            $http = 200;
            debug_log('TEST MODE - Mocking Python /search response with ' . count($input['test_rag_properties']) . ' properties');
        } else {
            $payload = json_encode($payloadBody);
            list($resp, $http) = http_request($searchUrl, 'POST', $payload, ['Content-Type: application/json'], 10);
        }

        if ($resp !== false && $http === 200) {
            // Validate that the Python /search returned valid JSON
            $data = json_decode($resp, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
                debug_log("Invalid JSON returned from Python /search: " . substr($resp, 0, 2000));
                http_response_code(502);
                echo json_encode(['error' => 'RAG backend error: invalid response']);
                exit;
            }

                // If we ran the parse_query earlier, inject its feature tokens into the RAG response so PHP
                // feature-based promotions work consistently with the Python pipeline.
                if (!empty($nlpFeatures) && (!isset($data['features']) || !is_array($data['features']))) {
                    $data['features'] = $nlpFeatures;
                    debug_log('Injected parsed features into RAG response: ' . json_encode($nlpFeatures));
                }

            // Process Python /search response and optionally promote DB-matched properties for resolved locations
            if (is_array($data) && isset($data['properties'])) {
                // If NLP didn't find locations earlier, try DB gen_location matching before promotion
                if (empty($nlpLocations)) {
                    $connLR = new mysqli('localhost', 'root', '', 'pmg');
                    if (!$connLR->connect_error) {
                        $qLower = strtolower($query);
                        $locSqlAll = "SELECT iLocID, vLocation FROM gen_location WHERE cStatus = 'A'";
                        $locResAll = $connLR->query($locSqlAll);
                        $genMatches = [];
                        if ($locResAll) {
                            while ($lr = $locResAll->fetch_assoc()) {
                                $locName = strtolower(trim($lr['vLocation']));
                                if ($locName === '') continue;
                                if (strpos($qLower, $locName) !== false) {
                                    $genMatches[] = $lr['vLocation'];
                                }
                            }
                        }
                        if (!empty($genMatches)) {
                            $nlpLocations = array_merge($nlpLocations, $genMatches);
                            debug_log('Gen location matches from query (RAG success path): ' . json_encode($genMatches));
                        }
                        $connLR->close();
                    }
                }

                $properties = $data['properties'];
                if (!empty($nlpLocations)) {
                    $topLocations = array_map(function($p){ return strtolower($p['location'] ?? ''); }, array_slice($properties, 0, max(1, intval($payloadBody['limit'] ?? 5))));
                    $hasLocation = false;
                    foreach ($topLocations as $loc) {
                        foreach ($nlpLocations as $nl) {
                            if (strpos($loc, strtolower($nl)) !== false) { $hasLocation = true; break 2; }
                        }
                    }

                    if (!$hasLocation) {
                        debug_log('RAG results did not include requested location(s); attempting DB promotion: ' . json_encode($nlpLocations));
                        // Connect to DB and search for properties whose vLocation matches any nlpLocations
                        $connProm = new mysqli('localhost', 'root', '', 'pmg');
                        if (!$connProm->connect_error) {
                            $promoted = [];
                            foreach ($nlpLocations as $locCand) {
                                $locEsc = $connProm->real_escape_string(strtolower(trim($locCand)));
                                if ($locEsc === '') continue;
                                $promSql = "SELECT iPropertyID, cCode as property_code, vLocation, iPrice, iPriceListed, vComplexName, vLayout, vOverview, vAmenities, (SELECT COUNT(*) FROM inspection_pics ip2 WHERE ip2.iPropertyID = p.iPropertyID AND ip2.bImage_embedding IS NOT NULL) as embedding_count FROM property p WHERE p.cStatus IN ('I','A') AND LOWER(p.vLocation) LIKE '%" . $locEsc . "%'";
                                debug_log('DB location query for promotion: ' . $promSql);
                                $pr = $connProm->query($promSql);
                                if ($pr) {
                                    while ($r = $pr->fetch_assoc()) {
                                        $code = $r['property_code'];
                                        if (!isset($promoted[$code])) {
                                            $promoted[$code] = [
                                                'property_id' => $r['iPropertyID'],
                                                'similarity' => 0.92,
                                                'location' => $r['vLocation'],
                                                'property_code' => $code,
                                                'price' => $r['iPrice'],
                                                'price_listed' => $r['iPriceListed'],
                                                'complex_name' => $r['vComplexName'],
                                                'layout' => $r['vLayout'],
                                                'overview' => $r['vOverview'],
                                                'amenities' => $r['vAmenities'],
                                                'has_images' => ($r['embedding_count'] > 0)
                                            ];
                                        }
                                    }
                                }
                            }

                            if (!empty($promoted)) {
                                debug_log('Promoted properties from DB: ' . json_encode(array_values(array_map(function($p){return $p['property_id'];}, $promoted))));
                                // Insert promoted properties at start of properties list if not already present
                                $existingCodes = array_map(function($p){return $p['property_code'];}, $properties);
                                $finalProps = [];
                                foreach ($promoted as $code => $p) {
                                    if (!in_array($code, $existingCodes)) {
                                        // format matches external API output keys
                                        $finalProps[] = [
                                            'property_id' => $p['property_id'],
                                            'similarity' => $p['similarity'],
                                            'visual_similarity' => 0,
                                            'text_similarity' => 0,
                                            'has_images' => $p['has_images'],
                                            'property_code' => $p['property_code'],
                                            'location' => $p['location'],
                                            'price' => $p['price'],
                                            'price_listed' => $p['price_listed'],
                                            'complex_name' => $p['complex_name'],
                                            'layout' => $p['layout'],
                                            'overview' => $p['overview'],
                                            'amenities' => $p['amenities']
                                        ];
                                    }
                                }

                                // Prepend promoted to existing properties and truncate to limit
                                $data['properties'] = array_slice(array_merge($finalProps, $properties), 0, $payloadBody['limit']);
                            }

                            $connProm->close();
                        }

                        // FEATURE-BASED PROMOTION
                        if (!empty($data['features']) && is_array($data['features'])) {
                            debug_log('RAG results did not include requested features; attempting DB promotion: ' . json_encode($data['features']));
                            $connFeat = new mysqli('localhost', 'root', '', 'pmg');
                            if (!$connFeat->connect_error) {
                                $featurePromoted = [];
                                foreach ($data['features'] as $feat) {
                                    $f = $connFeat->real_escape_string(trim(strtolower($feat)));
                                    if ($f === '') continue;
                                    $promSqlF = "SELECT iPropertyID, cCode as property_code, vLocation, iPrice, iPriceListed, vComplexName, vLayout, vOverview, vAmenities, (SELECT COUNT(*) FROM inspection_pics ip2 WHERE ip2.iPropertyID = p.iPropertyID AND ip2.bImage_embedding IS NOT NULL) as embedding_count FROM property p LEFT JOIN property_inspection_speech_clubbed psc ON p.iPropertyID = psc.iPropertyID WHERE p.cStatus IN ('I','A') AND (LOWER(p.feature_summary) LIKE '%" . $f . "%' OR LOWER(p.vOverview) LIKE '%" . $f . "%' OR LOWER(p.vAmenities) LIKE '%" . $f . "%' OR LOWER(psc.feature_summary) LIKE '%" . $f . "%') LIMIT 10";
                                    debug_log('DB feature query for promotion: ' . $promSqlF);
                                    $prf = $connFeat->query($promSqlF);
                                    if ($prf) {
                                        while ($rp = $prf->fetch_assoc()) {
                                            $code = $rp['property_code'];
                                            if (!isset($featurePromoted[$code])) {
                                                $featurePromoted[$code] = [
                                                    'property_id' => $rp['iPropertyID'],
                                                    'property_code' => $rp['property_code'],
                                                    'location' => $rp['vLocation'],
                                                    'price' => $rp['iPrice'],
                                                    'price_listed' => $rp['iPriceListed'],
                                                    'complex_name' => $rp['vComplexName'],
                                                    'layout' => $rp['vLayout'],
                                                    'overview' => $rp['vOverview'],
                                                    'amenities' => $rp['vAmenities'],
                                                    'embedding_count' => $rp['embedding_count'],
                                                    'promoted_by_feature' => $feat
                                                ];
                                            }
                                        }
                                    }
                                }
                                if (!empty($featurePromoted)) {
                                    debug_log('Promoted properties from feature DB matches: ' . json_encode(array_values(array_map(function($p){return $p['property_id'];}, $featurePromoted))));
                                    $existingCodes = array_map(function($p){return $p['property_code'];}, $data['properties']);
                                    $finalProps = [];
                                    foreach ($featurePromoted as $code => $p) {
                                        if (!in_array($p['property_code'], $existingCodes)) {
                                            $finalProps[] = [
                                                'property_id' => $p['property_id'],
                                                'similarity' => 0.92,
                                                'visual_similarity' => 0,
                                                'text_similarity' => 0,
                                                'has_images' => ($p['embedding_count'] > 0),
                                                'property_code' => $p['property_code'],
                                                'location' => $p['location'],
                                                'price' => $p['price'],
                                                'price_listed' => $p['price_listed'],
                                                'complex_name' => $p['complex_name'],
                                                'layout' => $p['layout'],
                                                'overview' => $p['overview'],
                                                'amenities' => $p['amenities']
                                            ];
                                        }
                                    }
                                    if (!empty($finalProps)) {
                                        $data['properties'] = array_slice(array_merge($finalProps, $data['properties']), 0, $payloadBody['limit']);
                                    }
                                } else {
                                    // Fallback: suggest top villas when feature-specific matches are absent
                                    $fb = [];
                                    try {
                                        $ptype = (!empty($data['property_types']) && is_array($data['property_types'])) ? strtolower($data['property_types'][0]) : null;
                                        if ($ptype && in_array($ptype, ['villa','villas'])) {
                                            $fbSql = "SELECT iPropertyID, cCode as property_code, vLocation, iPrice FROM property p WHERE p.cStatus IN ('I','A') AND p.cCode LIKE 'VL_%' ORDER BY iPrice DESC LIMIT 5";
                                        } else {
                                            $fbSql = "SELECT iPropertyID, cCode as property_code, vLocation, iPrice FROM property p WHERE p.cStatus IN ('I','A') ORDER BY iPrice DESC LIMIT 5";
                                        }
                                        $fbr = $connFeat->query($fbSql);
                                        if ($fbr) {
                                            while ($fr = $fbr->fetch_assoc()) {
                                                $fb[] = [
                                                    'property_id' => $fr['iPropertyID'],
                                                    'property_code' => $fr['property_code'],
                                                    'location' => $fr['vLocation'],
                                                    'price' => $fr['iPrice'],
                                                    'suggested_reason' => 'no_feature_match'
                                                ];
                                            }
                                        }
                                        if (!empty($fb)) {
                                            $data['properties'] = array_slice(array_merge($fb, $data['properties']), 0, $payloadBody['limit']);
                                            debug_log('Feature fallback suggestions added to results');
                                        }
                                    } catch (Exception $e) {
                                        debug_log('Feature fallback query failed: ' . $e->getMessage());
                                    }
                                }
                                $connFeat->close();
                            }
                        }

            }

            header('Content-Type: application/json');
            echo json_encode($data, JSON_PRETTY_PRINT);
            exit;
        } else if ($resp === false) {
            debug_log("Python /search http error: HTTP $http");
        }
    } catch (Exception $e) {
        debug_log('Python /search exception: ' . $e->getMessage());
        // Mark that python RAG search failed so we can fallback to a local text search below
        $python_search_failed = true;
    }
    return null;
})();

