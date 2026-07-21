<?php
/**
 * Natural Language Property Search API
 * Uses CLIP embeddings and cosine similarity to find properties matching user queries
 */

// Debug logging
function debug_log($message) {
    $log_file = dirname(dirname(__DIR__)) . '/debug_api_calls.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}

debug_log("API called - Method: " . $_SERVER['REQUEST_METHOD']);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Handle input
$input = json_decode(file_get_contents('php://input'), true);
$query = $input['query'] ?? $_GET['query'] ?? $_POST['query'] ?? '';
$limit = intval($input['limit'] ?? $_GET['limit'] ?? $_POST['limit'] ?? 10);
$searchType = $input['search_type'] ?? $_GET['search_type'] ?? $_POST['search_type'] ?? 'hybrid'; // hybrid, visual, text

debug_log("Input parsed - Query: '$query', Limit: $limit, SearchType: $searchType");

if (empty($query)) {
    debug_log("ERROR: Empty query");
    http_response_code(400);
    echo json_encode(['error' => 'Query parameter is required']);
    exit;
}

// Attempt a minimal, safe RAG proxy call: if it works, return the Python /search results directly; otherwise fall back to PHP.
$python_search_failed = true;
$serviceBase = 'http://127.0.0.1:8810';
$searchUrl = $serviceBase . '/search';
$healthUrl = $serviceBase . '/health';

try {
    // RAG options (defaults)
    $rag_mode = $input['rag_mode'] ?? $_GET['rag_mode'] ?? $_POST['rag_mode'] ?? getenv('RAG_MODE') ?: 'rerank';
    $rag_top_k_retrieval = intval($input['rag_top_k_retrieval'] ?? $_GET['rag_top_k_retrieval'] ?? $_POST['rag_top_k_retrieval'] ?? getenv('RAG_TOP_K_RETRIEVAL') ?: 200);
    $rag_top_k_rerank = intval($input['rag_top_k_rerank'] ?? $_GET['rag_top_k_rerank'] ?? $_POST['rag_top_k_rerank'] ?? getenv('RAG_TOP_K_RERANK') ?: 20);
    $rag_include_explanations = ($input['rag_include_explanations'] ?? $_GET['rag_include_explanations'] ?? $_POST['rag_include_explanations'] ?? false) ? true : false;

    // Quick health check and attempt request
    if (ensureEmbeddingServiceRunning($healthUrl, 5)) {
        $payload = json_encode([
            'query' => $query,
            'limit' => $limit,
            'search_type' => $searchType,
            'rag_mode' => $rag_mode,
            'rag_top_k_retrieval' => $rag_top_k_retrieval,
            'rag_top_k_rerank' => $rag_top_k_rerank,
            'rag_include_explanations' => $rag_include_explanations
        ]);

        list($resp, $http) = http_request($searchUrl, 'POST', $payload, ['Content-Type: application/json'], 10);

        if ($resp !== false && $http === 200) {
            $data = json_decode($resp, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($data) && isset($data['properties'])) {
                // Inject parsed features for consistency
                if (!empty($nlpFeatures) && (!isset($data['features']) || !is_array($data['features']))) {
                    $data['features'] = $nlpFeatures;
                }

                header('Content-Type: application/json');
                echo json_encode($data, JSON_PRETTY_PRINT);
                exit;
            } else {
                debug_log('Invalid JSON returned from Python /search or missing properties');
            }
        } else {
            debug_log("Python /search http error: HTTP $http");
        }
    }
} catch (Exception $e) {
    debug_log('Python /search exception: ' . $e->getMessage());
}
// mark as failed and continue with PHP fallback
$python_search_failed = true;

// If Python RAG failed and the user specifically requested RAG, fall back to a plain
// text-based search so the user still receives useful results rather than an empty list.
if (!empty($python_search_failed) && $searchType === 'rag') {
    debug_log("RAG backend failed; falling back to 'text' search for query: " . $query);
    $searchType = 'text';
}

/**
 * Parse query to extract numeric price intent and return a cleaned semantic query.
 * Supports phrases like:
 * - "under/below/less than 3 cr/crores/lakh/lakhs"
 * - "above/over/more than 2 cr"
 * - "between 2 cr and 3 cr"
 * Returns [cleaned_query, min_price_cr|null, max_price_cr|null]
 */
function parseSearchIntent($query) {
    $q = strtolower($query);
    $min = null; $max = null;

    $toCrore = function($num, $unit) {
        $n = floatval($num);
        $u = strtolower($unit);
        if ($u === 'lakh' || $u === 'lakhs') return $n / 100.0;
        // cr, crore, crores -> already crore
        return $n;
    };

    // between X unit and Y unit
    if (preg_match('/between\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?)\s+and\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?)/i', $q, $m)) {
        $min = $toCrore($m[1], $m[2]);
        $max = $toCrore($m[3], $m[4]);
        $q = preg_replace('/between\s+[\d\.]+\s*(cr|crores?|lakh|lakhs?)\s+and\s+[\d\.]+\s*(cr|crores?|lakh|lakhs?)/i', ' ', $q);
    }

    // under/below/less than/upto/up to <= X unit
    if (preg_match('/\b(under|below|less than|<=|upto|up to)\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?)\b/i', $q, $m)) {
        $max = $toCrore($m[2], $m[3]);
        $q = preg_replace('/\b(under|below|less than|<=|upto|up to)\s+[\d\.]+\s*(cr|crores?|lakh|lakhs?)\b/i', ' ', $q);
    }

    // above/over/more than/>= X unit
    if (preg_match('/\b(above|over|more than|>=)\s+([\d\.]+)\s*(cr|crores?|lakh|lakhs?)\b/i', $q, $m)) {
        $min = $toCrore($m[2], $m[3]);
        $q = preg_replace('/\b(above|over|more than|>=)\s+[\d\.]+\s*(cr|crores?|lakh|lakhs?)\b/i', ' ', $q);
    }

    // generic standalone number with unit (treat as target max to be safe when paired with qualifiers like "under")
    // Only if min/max not set by earlier rules
    if ($min === null && $max === null && preg_match('/\b([\d\.]+)\s*(cr|crores?|lakh|lakhs?)\b/i', $q, $m)) {
        // We won't enforce a hard filter here; leave min/max null but remove the token to avoid embedding noise
        $q = preg_replace('/\b([\d\.]+)\s*(cr|crores?|lakh|lakhs?)\b/i', ' ', $q);
    }

    // Remove multiple spaces and comparator words remnants
    $q = preg_replace('/\s+/', ' ', trim($q));
    return [$q, $min, $max];
}

// Extract filters and cleaned query (prefer Python NLP service; fallback to PHP)
list($cleanQuery, $minPriceCr, $maxPriceCr) = parseSearchIntent($query);
$nlpPropertyTypes = [];
$nlpLocations = [];
$nlpFeatures = []; // feature tokens from /parse_query (e.g., 'jacuzzi')
$serviceBase = 'http://127.0.0.1:8810';
$parseUrl = $serviceBase . '/parse_query';
$healthUrl = $serviceBase . '/health';

function http_request($url, $method = 'GET', $body = null, $headers = [], $timeout = 30) {
    $opts = ['http' => ['method' => $method, 'timeout' => $timeout]];
    if (!empty($headers)) {
        $opts['http']['header'] = implode("\r\n", $headers);
    }
    if ($body !== null) {
        $opts['http']['content'] = $body;
    }
    $context = stream_context_create($opts);
    $resp = @file_get_contents($url, false, $context);
    $httpCode = 0;
    if (isset($http_response_header) && is_array($http_response_header) && preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $m)) {
        $httpCode = intval($m[1]);
    }
    return [$resp, $httpCode];
} 

// Try to use the Python parser for richer intent extraction
ensureEmbeddingServiceRunning($healthUrl, 45);  // Allow up to 45s for model loading
try {
    $payload = json_encode(['text' => $query]);
    list($resp, $http) = http_request($parseUrl, 'POST', $payload, ['Content-Type: application/json'], 5);
    if ($resp !== false && $http === 200) {
        $data = json_decode($resp, true);
        if (!empty($data['cleaned_query'])) $cleanQuery = $data['cleaned_query'];
        if (array_key_exists('min_price_cr', $data) && $data['min_price_cr'] !== null) $minPriceCr = floatval($data['min_price_cr']);
        if (array_key_exists('max_price_cr', $data) && $data['max_price_cr'] !== null) $maxPriceCr = floatval($data['max_price_cr']);
        $nlpPropertyTypes = isset($data['property_types']) && is_array($data['property_types']) ? $data['property_types'] : [];
        $nlpLocations = isset($data['locations']) && is_array($data['locations']) ? $data['locations'] : [];
        $nlpFeatures = isset($data['tokens']['features']) && is_array($data['tokens']['features']) ? $data['tokens']['features'] : []; // tokens.features from /parse_query
    }
} catch (Exception $e) {
    // ignore, fallback to PHP parsing
}

// Heuristic: if parser did not extract locations but the user query contains phrases like
// "<location> property" or "property in <location>", extract candidate location tokens
if (empty($nlpLocations)) {
    // Match patterns like "Divar island property" or "property in Divar Island"
    if (preg_match_all('/\b([A-Za-z][A-Za-z\s]{0,40}?)\s+(?:property|properties|for sale)\b/i', $query, $m)) {
        foreach ($m[1] as $cand) {
            $cand = trim($cand);
            if ($cand !== '') $nlpLocations[] = $cand;
        }
    }
    if (empty($nlpLocations) && preg_match_all('/\bproperty\b.*?\bin\s+([A-Za-z][A-Za-z\s]{0,40})\b/i', $query, $m2)) {
        foreach ($m2[1] as $cand) {
            $cand = trim($cand);
            if ($cand !== '') $nlpLocations[] = $cand;
        }
    }

    // As a final fallback, capture single-word tokens adjacent to 'island' (e.g., 'Divar island')
    if (empty($nlpLocations) && preg_match_all('/\b([A-Za-z]+)\s+island\b/i', $query, $m3)) {
        foreach ($m3[1] as $cand) {
            $cand = trim($cand);
            if ($cand !== '') $nlpLocations[] = $cand . ' island';
        }
    }

    if (!empty($nlpLocations)) {
        debug_log('Heuristic location extraction added: ' . json_encode($nlpLocations));
    }
}

debug_log("Parsed query - Clean: '$cleanQuery', minPriceCr: " . var_export($minPriceCr, true) . ", maxPriceCr: " . var_export($maxPriceCr, true));
debug_log("NLP resolved locations: " . json_encode($nlpLocations));

/**
 * Generate CLIP text embedding for search query
 */
// Ensure the local embedding microservice is running (Windows): try health, else start, then wait
function ensureEmbeddingServiceRunning($healthUrl, $maxWaitSeconds = 25) {
    $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

    $isHealthy = function() use ($healthUrl) {
        $opts = ['http' => ['method' => 'GET', 'timeout' => 2]];
        $ctx = stream_context_create($opts);
        $resp = @file_get_contents($healthUrl, false, $ctx);
        return ($resp !== false);
    }; 

    if ($isHealthy()) return true;

    if ($isWindows) {
        // Launch the service in background using the venv Python
        $root = dirname(dirname(__DIR__));
        $venvPython = $root . '\\.venv\\Scripts\\python.exe';
        
        // Check if venv exists, otherwise use system python
        if (file_exists($venvPython)) {
            // Use venv python with uvicorn for proper startup
            $cmd = 'start "" /B cmd /c "cd /d "' . $root . '" && "' . $venvPython . '" -m uvicorn services.embedding_service:app --host 127.0.0.1 --port 8810 > NUL 2>&1"';
        } else {
            // Fallback to batch file if it exists
            $batFile = $root . '\\start_embedding_service.bat';
            if (file_exists($batFile)) {
                $cmd = 'start "" /B cmd /c "cd /d "' . $root . '" && start_embedding_service.bat > NUL 2>&1"';
            } else {
                // Last resort: system python
                $cmd = 'start "" /B cmd /c "cd /d "' . $root . '" && python -m uvicorn services.embedding_service:app --host 127.0.0.1 --port 8810 > NUL 2>&1"';
            }
        }
        debug_log("Auto-starting embedding service: " . $cmd);
        // popen in read mode detaches on Windows
        @pclose(@popen($cmd, 'r'));
    }

    // Wait for health up to maxWaitSeconds
    $start = time();
    while (time() - $start < $maxWaitSeconds) {
        if ($isHealthy()) return true;
        usleep(300000); // 300ms
    }
    return false;
}

function generateQueryEmbedding($query) {
    // First try: call local Python embedding microservice (FastAPI)
    $serviceBase = 'http://127.0.0.1:8810';
    $serviceUrl = $serviceBase . '/embed';
    $healthUrl  = $serviceBase . '/health';
    $payload = json_encode(['text' => $query]);

    // Make sure service is up (attempt auto-start if down)
    ensureEmbeddingServiceRunning($healthUrl, 25);

    // Prefer curl if available
    list($resp, $http) = http_request($serviceUrl, 'POST', $payload, ['Content-Type: application/json'], 6);
    if ($resp !== false && $http === 200) {
        $data = json_decode($resp, true);
        if (is_array($data) && isset($data['embedding']) && is_array($data['embedding'])) {
            return $data['embedding'];
        }
    } else {
        // Fallback to file_get_contents
        $opts = ['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 6,
        ]];
        $context = stream_context_create($opts);
        try {
            $resp = @file_get_contents($serviceUrl, false, $context);
            if ($resp !== false) {
                $data = json_decode($resp, true);
                if (is_array($data) && isset($data['embedding']) && is_array($data['embedding'])) {
                    return $data['embedding'];
                }
            }
        } catch (Exception $e) {
            error_log('Embedding service http error: ' . $e->getMessage());
        }
    }

    // Fallback to legacy Python script (slower)
    $pythonScript = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'compute_clip_text_embedding.py';
    
    $descriptorspec = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w')
    );
    
    $process = proc_open("python \"$pythonScript\"", $descriptorspec, $pipes);
    
    if (is_resource($process)) {
        // Write query and close input pipe
        fwrite($pipes[0], $query);
        fclose($pipes[0]);
        
        // Set non-blocking mode for output streams
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        
        $output = '';
        $error = '';
        $timeout = 15; // 15 second timeout
        $start_time = time();
        
        // Wait for output with timeout
        while (time() - $start_time < $timeout) {
            $status = proc_get_status($process);
            if (!$status['running']) {
                // Process finished, read remaining output
                $output .= stream_get_contents($pipes[1]);
                $error .= stream_get_contents($pipes[2]);
                break;
            }
            
            // Read available data
            $output .= fread($pipes[1], 4096);
            $error .= fread($pipes[2], 4096);
            
            usleep(100000); // Sleep 0.1 seconds
        }
        
        fclose($pipes[1]);
        fclose($pipes[2]);
        
        // Check if process is still running (timeout occurred)
        $status = proc_get_status($process);
        if ($status['running']) {
            // Process timed out, terminate it
            proc_terminate($process);
            proc_close($process);
            error_log("CLIP embedding timeout: Process killed after $timeout seconds");
            return null;
        }
        
        $return_value = proc_close($process);
        
        if ($return_value === 0 && !empty($output)) {
            $result = json_decode($output, true);
            return $result['embedding'] ?? null;
        } else {
            error_log("CLIP embedding error: $error (return code: $return_value)");
            return null;
        }
    }
    
    return null;
}

/**
 * Calculate cosine similarity between two vectors
 */
function cosineSimilarity($vectorA, $vectorB) {
    if (count($vectorA) !== count($vectorB)) {
        return 0;
    }
    
    $dotProduct = 0;
    $normA = 0;
    $normB = 0;
    
    for ($i = 0; $i < count($vectorA); $i++) {
        $dotProduct += $vectorA[$i] * $vectorB[$i];
        $normA += $vectorA[$i] * $vectorA[$i];
        $normB += $vectorB[$i] * $vectorB[$i];
    }
    
    if ($normA == 0 || $normB == 0) {
        return 0;
    }
    
    return $dotProduct / (sqrt($normA) * sqrt($normB));
}

/**
 * Calculate text similarity score based on keyword matching
 */
function calculateTextSimilarity($query, $property) {
    $query = strtolower($query);
    $score = 0;
    $maxScore = 0;
    
    // Define searchable fields with weights
    $searchFields = [
        'location' => 3,         // High weight for location
        'overview' => 2,         // Medium-high weight for overview
        'amenities' => 2,        // Medium-high weight for amenities
        'visual_features' => 2.5, // High weight for visual features (contains detailed image analysis)
        'layout' => 1.5,         // Medium weight for layout
        'complex_name' => 1,     // Lower weight for complex name
        'tags' => 1,             // Lower weight for tags
        'feature_summary' => 1   // Lower weight for feature summary
    ];
    
    foreach ($searchFields as $field => $weight) {
        $maxScore += $weight;
        $fieldValue = strtolower($property[$field] ?? '');
        
        if (!empty($fieldValue)) {
            // Check for exact phrase match
            if (strpos($fieldValue, $query) !== false) {
                $score += $weight;
            } else {
                // Check for individual word matches
                $queryWords = explode(' ', $query);
                $matchedWords = 0;
                
                foreach ($queryWords as $word) {
                    if (strlen($word) > 2 && strpos($fieldValue, $word) !== false) {
                        $matchedWords++;
                    }
                }
                
                if (count($queryWords) > 0) {
                    $score += ($matchedWords / count($queryWords)) * $weight * 0.7; // Partial match gets 70% weight
                }
            }
        }
    }
    
    // Price-based matching for price queries
    if (preg_match('/(\d+)\s*(cr|crore|lakh|lakhs?)/i', $query, $matches)) {
        $queryPrice = floatval($matches[1]);
        $propertyPrice = floatval($property['price'] ?? 0);
        
        if ($propertyPrice > 0) {
            $unit = strtolower($matches[2]);
            if (in_array($unit, ['lakh', 'lakhs'])) {
                $queryPrice = $queryPrice / 100; // Convert lakhs to crores
            }
            
            $priceDiff = abs($propertyPrice - $queryPrice) / max($propertyPrice, $queryPrice);
            if ($priceDiff < 0.3) { // Within 30% of target price
                $score += 2 * (1 - $priceDiff); // Add price match score
                $maxScore += 2;
            }
        }
    }
    
    return $maxScore > 0 ? $score / $maxScore : 0;
}

// Generate embedding for search query (for visual similarity)
$queryEmbedding = null;
$embeddingFailed = false;
if ($searchType === 'visual' || $searchType === 'hybrid') {
    debug_log("Generating query embedding for: $cleanQuery");
    $queryEmbedding = generateQueryEmbedding($cleanQuery);
    if (!$queryEmbedding) {
        $embeddingFailed = true;
        debug_log("WARNING: Failed to generate query embedding - falling back to keyword search");
        if ($searchType === 'visual') {
            // For visual-only search, fall back to keyword matching on visual features
            debug_log("Visual search fallback: Using keyword matching on visual features");
        }
    }
    debug_log("Query embedding generated: " . ($queryEmbedding ? "YES" : "NO (fallback active)"));
}

// Search for similar properties
debug_log("Connecting to database...");
$conn = new mysqli('localhost', 'root', '', 'pmg');
if ($conn->connect_error) {
    debug_log("ERROR: Database connection failed - " . $conn->connect_error);
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
debug_log("Database connected successfully");

// If the NLP didn't extract locations, try matching against known locations in the DB (gen_location)
if (empty($nlpLocations)) {
    $qLower = strtolower($query);
    // gen_location stores canonical names in vName; alias to vLocation for compatibility
    $locSqlAll = "SELECT iLocID, vName AS vLocation FROM gen_location WHERE cStatus = 'A'";
    try {
        $locResAll = $conn->query($locSqlAll);
    } catch (Exception $e) {
        debug_log("ERROR: gen_location query exception: " . $e->getMessage() . " SQL: " . $locSqlAll);
        $locResAll = false;
    }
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
        debug_log('Gen location matches from query: ' . json_encode($genMatches));
    }
}

// Get all properties, prioritizing those with embeddings
$sql = "SELECT DISTINCT
    p.iPropertyID,
    p.cCode as property_code,
    p.vLocation,
    p.iPrice,
    p.iPriceListed,
    p.vComplexName,
    p.vLayout,
    p.vOverview,
    p.vAmenities,
    p.iArea,
    p.iAreaBuiltUp,
    p.dDor as date_of_registration,
    p.cDevelStatus as development_status,
    p.dPossessionDate as possession_date,
    p.fBrokeragePerc as brokerage_percentage,
    p.cClearTitle as clear_title,
    p.vTags as tags,
    p.cFeature as featured,
    p.cStatus as status,
    p.vNotes as notes,
    p.feature_summary,
    (SELECT ip.bImage_embedding 
     FROM inspection_pics ip 
     WHERE ip.iPropertyID = p.iPropertyID 
     AND ip.bImage_embedding IS NOT NULL 
     LIMIT 1) as bImage_embedding,
    (SELECT COUNT(*) 
     FROM inspection_pics ip2 
     WHERE ip2.iPropertyID = p.iPropertyID 
     AND ip2.bImage_embedding IS NOT NULL) as embedding_count,
    (SELECT pe.vEmbedding 
     FROM property_embeddings pe 
     WHERE pe.iPropertyID = p.iPropertyID 
     LIMIT 1) as text_embedding,
    (SELECT psc.embedding_club 
     FROM property_inspection_speech_clubbed psc 
     WHERE psc.iPropertyID = p.iPropertyID 
     AND psc.cStatus = 'A'
     LIMIT 1) as visual_feature_embeddings,
    (SELECT psc.feature_summary 
     FROM property_inspection_speech_clubbed psc 
     WHERE psc.iPropertyID = p.iPropertyID 
     AND psc.cStatus = 'A'
     LIMIT 1) as visual_features,
    (SELECT psc.vKeywordEmbedding 
     FROM property_inspection_speech_clubbed psc 
     WHERE psc.iPropertyID = p.iPropertyID 
     AND psc.cStatus = 'A'
     LIMIT 1) as visual_keywords
FROM property p
WHERE p.cStatus IN ('I', 'A')  -- Include both Inspected and Available properties
ORDER BY embedding_count DESC, p.iPropertyID";

debug_log("Executing SQL query...");
debug_log("SQL (first 200 chars): " . substr($sql, 0, 200));

$result = $conn->query($sql);
$similarities = [];

if ($result) {
    debug_log("Query executed successfully, rows returned: " . $result->num_rows);
    $processedProperties = [];
    
    while ($row = $result->fetch_assoc()) {
        $propertyID = $row['iPropertyID'];
        
        // Debug log for Property 10
        if ($propertyID == 10) {
            debug_log("Processing Property 10:");
            debug_log("- Has image embedding: " . (!empty($row['bImage_embedding']) ? 'YES' : 'NO'));
            debug_log("- Has text embedding: " . (!empty($row['text_embedding']) ? 'YES' : 'NO'));
            debug_log("- Has visual features: " . (!empty($row['visual_feature_embeddings']) ? 'YES' : 'NO'));
        }
        
        // Compute budget factor (soft penalty rather than hard filter)
        $priceCr = isset($row['iPrice']) ? floatval($row['iPrice']) : 0.0;
        $budgetFactor = 1.0;
        if ($priceCr > 0) {
            if ($maxPriceCr !== null && $maxPriceCr > 0 && $priceCr > $maxPriceCr) {
                $overRatio = ($priceCr - $maxPriceCr) / max($maxPriceCr, 0.1);
                $budgetFactor *= max(0.5, 1.0 - ($overRatio * 0.6));
            }
            if ($minPriceCr !== null && $minPriceCr > 0 && $priceCr < $minPriceCr) {
                $underRatio = ($minPriceCr - $priceCr) / max($minPriceCr, 0.1);
                $budgetFactor *= max(0.6, 1.0 - ($underRatio * 0.5));
            }
        }

        $visualSimilarity = 0;
        $textSimilarity = 0;
        
        // Calculate visual similarity 
        if ($searchType === 'visual' || $searchType === 'hybrid') {
            // Try embedding-based similarity first
            if ($queryEmbedding && !empty($row['bImage_embedding'])) {
                $imageEmbedding = json_decode($row['bImage_embedding'], true);
                if ($imageEmbedding) {
                    $rawVisualSimilarity = cosineSimilarity($queryEmbedding, $imageEmbedding);
                    
                    // Apply validation for high visual similarities to prevent false positives
                    if ($rawVisualSimilarity > 0.3) {
                        // For high visual similarities, require keyword matches in visual content
                        $visualContent = strtolower(($row['visual_features'] ?? '') . ' ' . 
                                                   ($row['feature_summary'] ?? '') . ' ' . 
                                                   ($row['visual_keywords'] ?? '') . ' ' .
                                                   ($row['vAmenities'] ?? '') . ' ' .
                                                   ($row['vOverview'] ?? ''));
                        $queryWords = explode(' ', strtolower($query));
                        $hasVisualKeywordMatch = false;
                        
                        // Check for keyword matches in visual content
                        foreach ($queryWords as $word) {
                            $word = trim($word);
                            if (strlen($word) > 3 && strpos($visualContent, $word) !== false) {
                                $hasVisualKeywordMatch = true;
                                break;
                            }
                        }
                        
                        // For very high similarities (>0.5), require exact phrase or strong keyword match
                        if ($rawVisualSimilarity > 0.5) {
                            $queryPhrase = strtolower($query);
                            $hasExactPhrase = strpos($visualContent, $queryPhrase) !== false;
                            $hasStrongKeywordMatch = false;
                            
                            // Check for strong keyword matches (>4 characters)
                            foreach ($queryWords as $word) {
                                $word = trim($word);
                                if (strlen($word) > 4 && strpos($visualContent, $word) !== false) {
                                    $hasStrongKeywordMatch = true;
                                    break;
                                }
                            }
                            
                            if ($hasExactPhrase || $hasStrongKeywordMatch) {
                                $visualSimilarity = $rawVisualSimilarity;
                                debug_log("High visual similarity validated for property $propertyID: $rawVisualSimilarity");
                            } else {
                                debug_log("High visual similarity rejected for property $propertyID: $rawVisualSimilarity (no exact phrase or strong keyword match)");
                            }
                        } else if ($hasVisualKeywordMatch) {
                            $visualSimilarity = $rawVisualSimilarity;
                            debug_log("Medium visual similarity validated for property $propertyID: $rawVisualSimilarity");
                        } else {
                            debug_log("Medium visual similarity rejected for property $propertyID: $rawVisualSimilarity (no keyword match)");
                        }
                    } else {
                        // Low similarities are accepted without validation
                        $visualSimilarity = $rawVisualSimilarity;
                    }
                }
            }
            
            // For visual/hybrid search with failed embeddings, use keyword matching on visual features
            if (($searchType === 'visual' || $searchType === 'hybrid') && ($embeddingFailed || $visualSimilarity === 0)) {
                debug_log("Using visual fallback for property $propertyID (search type: $searchType)");
                $visualData = [
                    'visual_features' => $row['visual_features'],
                    'feature_summary' => $row['feature_summary'],
                    'visual_keywords' => $row['visual_keywords'],
                    'amenities' => $row['vAmenities'], // May contain visual descriptions
                    'overview' => $row['vOverview']   // May contain visual descriptions
                ];
                $visualSimilarity = calculateTextSimilarity($cleanQuery, $visualData);
                debug_log("Visual fallback similarity for property $propertyID: $visualSimilarity");
            }
        }
        
        // Calculate text similarity if search type includes text
        if ($searchType === 'text' || $searchType === 'hybrid') {
            $maxTextSimilarity = 0;
            
            // For hybrid search with embedding failures, prioritize keyword matching for consistency
            if ($searchType === 'hybrid' && $embeddingFailed) {
                // Use keyword-based similarity for consistency with visual fallback
                $propertyData = [
                    'location' => $row['vLocation'],
                    'overview' => $row['vOverview'],
                    'amenities' => $row['vAmenities'],
                    'layout' => $row['vLayout'],
                    'complex_name' => $row['vComplexName'],
                    'tags' => $row['tags'],
                    'feature_summary' => $row['feature_summary'],
                    'visual_features' => $row['visual_features'],
                    'price' => $row['iPrice']
                ];
                $maxTextSimilarity = calculateTextSimilarity($cleanQuery, $propertyData);
            } else {
                // 1. Check CLIP text embeddings from property_embeddings table
                if ($queryEmbedding && !empty($row['text_embedding'])) {
                    $propertyTextEmbedding = json_decode($row['text_embedding'], true);
                    if ($propertyTextEmbedding) {
                        $clipTextSimilarity = cosineSimilarity($queryEmbedding, $propertyTextEmbedding);
                        
                        // Enhanced validation for high similarities
                        $hasTextContent = !empty($row['vLocation']) || !empty($row['vOverview']) || 
                                         !empty($row['vAmenities']) || !empty($row['vLayout']);
                        
                        // For high similarities, require actual keyword matches
                        if ($clipTextSimilarity > 0.3) {
                            $allText = strtolower(($row['vLocation'] ?? '') . ' ' . 
                                                 ($row['vOverview'] ?? '') . ' ' . 
                                                 ($row['vAmenities'] ?? '') . ' ' . 
                                                 ($row['vLayout'] ?? ''));
                            $queryWords = explode(' ', strtolower($query));
                            $hasKeywordMatch = false;
                            
                            // Check for keyword matches - require at least one significant word match
                            foreach ($queryWords as $word) {
                                $word = trim($word);
                                if (strlen($word) > 3 && strpos($allText, $word) !== false) {
                                    $hasKeywordMatch = true;
                                    break;
                                }
                            }
                            
                            // For very high similarities, be even more strict
                            if ($clipTextSimilarity > 0.5) {
                                // Require exact phrase match for very high scores
                                $queryPhrase = strtolower(trim($query));
                                $hasExactMatch = strpos($allText, $queryPhrase) !== false;
                                
                                if ($hasTextContent && ($hasExactMatch || ($hasKeywordMatch && $clipTextSimilarity < 0.7))) {
                                    $maxTextSimilarity = max($maxTextSimilarity, $clipTextSimilarity);
                                }
                            } else {
                                // For moderate high similarities, just require keyword match
                                if ($hasTextContent && $hasKeywordMatch) {
                                    $maxTextSimilarity = max($maxTextSimilarity, $clipTextSimilarity);
                                }
                            }
                        } else {
                            // For low similarities, just check if there's content
                            if ($hasTextContent) {
                                $maxTextSimilarity = max($maxTextSimilarity, $clipTextSimilarity);
                            }
                        }
                    }
                }
                
                // 2. Check visual feature embeddings from speech_clubbed table
                if ($queryEmbedding && !empty($row['visual_feature_embeddings'])) {
                    $visualFeatureEmbeddings = json_decode($row['visual_feature_embeddings'], true);
                    if ($visualFeatureEmbeddings && is_array($visualFeatureEmbeddings)) {
                        // Handle nested array structure (multiple embeddings per property)
                        foreach ($visualFeatureEmbeddings as $embedding) {
                            if (is_array($embedding) && count($embedding) === 512) {
                                // This looks like a CLIP embedding (512 dimensions)
                                $visualFeatureSimilarity = cosineSimilarity($queryEmbedding, $embedding);
                                
                                // Add validation: require visual content for high similarities
                                $hasVisualContent = !empty($row['feature_summary']) || !empty($row['visual_features']);
                                
                                if ($hasVisualContent || $visualFeatureSimilarity < 0.5) {
                                    $maxTextSimilarity = max($maxTextSimilarity, $visualFeatureSimilarity);
                                }
                            }
                        }
                    }
                }
                
                // 3. Fallback to keyword-based similarity if no embeddings work
                if ($maxTextSimilarity === 0) {
                    $propertyData = [
                        'location' => $row['vLocation'],
                        'overview' => $row['vOverview'],
                        'amenities' => $row['vAmenities'],
                        'layout' => $row['vLayout'],
                        'complex_name' => $row['vComplexName'],
                        'tags' => $row['tags'],
                        'feature_summary' => $row['feature_summary'],
                        'visual_features' => $row['visual_features'],
                        'price' => $row['iPrice']
                    ];
                    $maxTextSimilarity = calculateTextSimilarity($cleanQuery, $propertyData);
                }
            }
            
            $textSimilarity = $maxTextSimilarity;
        }
        
    // Combine similarities based on search type
        $finalSimilarity = 0;
        switch ($searchType) {
            case 'visual':
                $finalSimilarity = $visualSimilarity;
                break;
            case 'text':
                $finalSimilarity = $textSimilarity;
                break;
            case 'hybrid':
            default:
                // For hybrid search, we need a more balanced approach
                // When embeddings fail, both visual and text use keyword matching
                if ($embeddingFailed) {
                    // Both visual and text are using keyword matching, so we can balance them equally
                    $finalSimilarity = ($visualSimilarity * 0.5) + ($textSimilarity * 0.5);
                } else {
                    // When embeddings work, we need to be careful about balancing
                    // If we have no image embedding, rely more on text
                    if (empty($row['bImage_embedding'])) {
                        $finalSimilarity = $textSimilarity;
                    } else {
                        // Balanced combination when both are available
                        // Reduce visual weight since CLIP image embeddings might not match text queries well
                        $finalSimilarity = ($visualSimilarity * 0.3) + ($textSimilarity * 0.7);
                    }
                }
                break;
        }
        
        // Location boosting/penalty based on NLP extracted locations
        if (!empty($nlpLocations)) {
            $locText = strtolower($row['vLocation'] ?? '');
            $matchedLoc = false;
            $exactMatch = false;
            foreach ($nlpLocations as $loc) {
                $loc = strtolower(trim($loc));
                if ($loc === '') continue;

                // Word-boundary aware match for exact phrase (normalize spaces/punctuation)
                $normLoc = preg_replace('/[^a-z0-9\s]/', ' ', $loc);
                $normLoc = preg_replace('/\s+/', ' ', trim($normLoc));
                $normProp = preg_replace('/[^a-z0-9\s]/', ' ', $locText);
                $normProp = preg_replace('/\s+/', ' ', trim($normProp));

                if ($normLoc !== '' && $normLoc === $normProp) {
                    $matchedLoc = true;
                    $exactMatch = true;
                    break;
                }

                if (strpos($locText, $loc) !== false) { $matchedLoc = true; }
            }

            if ($exactMatch) {
                // Very strong boost for exact location matches (deterministic)
                debug_log("Location exact match (boost) for property {$propertyID}: '{$row['vLocation']}' matching " . json_encode($nlpLocations));
                $finalSimilarity *= 2.0; // 2x boost
            } else if ($matchedLoc) {
                // Strong substring match
                debug_log("Location substring match (boost) for property {$propertyID}: '{$row['vLocation']}' matching " . json_encode($nlpLocations));
                $finalSimilarity *= 1.6; // 60% boost
            } else {
                $finalSimilarity *= 0.85; // slight downweight when location extracted but not matching
            }
        }

        // Apply budget factor
        $finalSimilarity *= $budgetFactor;

        // Debug log for Property 10 similarity
        if ($propertyID == 10) {
            debug_log("Property 10 similarities - Visual: $visualSimilarity, Text: $textSimilarity, Final: $finalSimilarity");
        }
        
        // Apply a small boost for explicit type mentions (e.g., 'villa')
        $queryHasVilla = (stripos($cleanQuery, 'villa') !== false) || (stripos($query, 'villa') !== false);
        if ($queryHasVilla) {
            $propHasVilla = false;
            foreach (['vLayout','vTags','vOverview','feature_summary','visual_features'] as $f) {
                if (!empty($row[$f]) && stripos($row[$f], 'villa') !== false) { $propHasVilla = true; break; }
            }
            if ($propHasVilla) {
                $finalSimilarity *= 1.1; // +10%
            }
        }

        // Only include results with some similarity (lower threshold to catch more results)
        if ($finalSimilarity > 0.02) {
            // Debug log for Property 10 inclusion
            if ($propertyID == 10) {
                debug_log("Property 10 INCLUDED in results (threshold: 0.02, similarity: $finalSimilarity)");
            }
            
            $processedProperties[$row['property_code']] = [
                'property_id' => $row['iPropertyID'],
                'similarity' => $finalSimilarity,
                'visual_similarity' => $visualSimilarity,
                'text_similarity' => $textSimilarity,
                'has_images' => !empty($row['bImage_embedding']),
                'property_code' => $row['property_code'],
                'location' => $row['vLocation'],
                'price' => $row['iPrice'],
                'price_listed' => $row['iPriceListed'],
                'complex_name' => $row['vComplexName'],
                'layout' => $row['vLayout'],
                'overview' => $row['vOverview'],
                'amenities' => $row['vAmenities'],
                'area' => $row['iArea'],
                'area_built_up' => $row['iAreaBuiltUp'],
                'date_of_registration' => $row['date_of_registration'],
                'development_status' => $row['development_status'],
                'possession_date' => $row['possession_date'],
                'brokerage_percentage' => $row['brokerage_percentage'],
                'clear_title' => $row['clear_title'],
                'tags' => $row['tags'],
                'featured' => $row['featured'],
                'status' => $row['status'],
                'notes' => $row['notes'],
                'feature_summary' => $row['feature_summary'],
                'visual_features' => $row['visual_features'],
                'has_visual_features' => !empty($row['visual_features']),
                'featured' => $row['featured'],
                'status' => $row['status'],
                'notes' => $row['notes'],
                'feature_summary' => $row['feature_summary'],
                'embedding_count' => $row['embedding_count']
            ];
        }
    }
}

// Sort by similarity (highest first)
$similarities = array_values($processedProperties);

debug_log("Before sorting - Total properties with similarity > 0.02: " . count($similarities));

// If NLP extracted locations, perform a DB-filtered query for those locations and "promote" matches
$promotedProperties = [];
if (!empty($nlpLocations)) {
    $locationPromotedCodes = [];
    foreach ($nlpLocations as $locCand) {
        $locClean = strtolower(trim($locCand));
        if ($locClean === '') continue;
        $locEsc = $conn->real_escape_string($locClean);
        // Use wildcard matches on vLocation to find candidate properties
        $locSql = "SELECT iPropertyID, cCode as property_code, vLocation, iPrice, iPriceListed, vComplexName, vLayout, vOverview, vAmenities, (SELECT COUNT(*) FROM inspection_pics ip2 WHERE ip2.iPropertyID = p.iPropertyID AND ip2.bImage_embedding IS NOT NULL) as embedding_count FROM property p WHERE p.cStatus IN ('I','A') AND LOWER(p.vLocation) LIKE '%" . $locEsc . "%'";
        debug_log("DB location query for '$locClean': " . $locSql);
        $locRes = $conn->query($locSql);
        if ($locRes) {
            while ($r = $locRes->fetch_assoc()) {
                $code = $r['property_code'];
                $locationPromotedCodes[] = $r['iPropertyID'];
                if (isset($processedProperties[$code])) {
                    // mark existing processed property as promoted and ensure high similarity
                    $entry = $processedProperties[$code];
                    $entry['promoted_by_location'] = true;
                    $entry['similarity'] = max($entry['similarity'], 0.92);
                    $promotedProperties[$code] = $entry;
                } else {
                    // property was filtered out earlier (low similarity), include it with a high forced similarity
                    $entry = [
                        'property_id' => $r['iPropertyID'],
                        'similarity' => 0.92,
                        'visual_similarity' => 0,
                        'text_similarity' => 0,
                        'has_images' => ($r['embedding_count'] > 0),
                        'property_code' => $r['property_code'],
                        'location' => $r['vLocation'],
                        'price' => $r['iPrice'],
                        'price_listed' => $r['iPriceListed'],
                        'complex_name' => $r['vComplexName'],
                        'layout' => $r['vLayout'],
                        'overview' => $r['vOverview'],
                        'amenities' => $r['vAmenities'],
                        'area' => null,
                        'area_built_up' => null,
                        'date_of_registration' => null,
                        'development_status' => null,
                        'possession_date' => null,
                        'brokerage_percentage' => null,
                        'clear_title' => null,
                        'tags' => null,
                        'featured' => null,
                        'status' => null,
                        'notes' => null,
                        'feature_summary' => null,
                        'visual_features' => null,
                        'has_visual_features' => false,
                        'embedding_count' => $r['embedding_count']
                    ];
                    $entry['promoted_by_location'] = true;
                    $promotedProperties[$code] = $entry;
                }
            }
        }
    }

    if (!empty($promotedProperties)) {
        debug_log("Promoting properties for resolved locations: " . json_encode(array_values(array_map(function($p){return $p['property_id'];}, $promotedProperties))));
        // Merge promoted -> processed, ensuring promoted entries come first and dedupe by code
        $merged = $promotedProperties + $processedProperties; // left keys preserved
        $similarities = array_values($merged);
    }
}

// Check if Property 10 is in the similarities array
$property10Found = false;
foreach ($similarities as $prop) {
    if ($prop['property_id'] == 10) {
        $property10Found = true;
        debug_log("Property 10 found in similarities with score: " . $prop['similarity']);
        break;
    }
}
if (!$property10Found) {
    debug_log("Property 10 NOT found in similarities array before sorting");
}

usort($similarities, function($a, $b) {
    return $b['similarity'] <=> $a['similarity'];
});

debug_log("After sorting - Top 5 property IDs and scores:");
for ($i = 0; $i < min(5, count($similarities)); $i++) {
    $rank = $i + 1;
    debug_log("#$rank: Property {$similarities[$i]['property_id']} - {$similarities[$i]['similarity']}");
}

// Get top N properties
$topProperties = array_slice($similarities, 0, $limit);

// Add additional info and format results
foreach ($topProperties as &$property) {
    // Get a sample image if available
    if ($property['has_images']) {
        $imgSql = "SELECT vName FROM inspection_pics WHERE iPropertyID = {$property['property_id']} AND bImage_embedding IS NOT NULL LIMIT 1";
        $imgResult = $conn->query($imgSql);
        if ($imgResult && $imgRow = $imgResult->fetch_assoc()) {
            $property['image_url'] = '/internship/pmg_crm_stage/public/uploads/inspection_images/' . $imgRow['vName'];
            $property['image_name'] = $imgRow['vName'];
        }
    } else {
        $property['image_url'] = null;
        $property['image_name'] = null;
    }
    
    $property['similarity_percentage'] = round($property['similarity'] * 100, 2);
    
    // Format price display
    if (isset($property['price']) && floatval($property['price']) > 0) {
        $property['price_formatted'] = '₹' . number_format(floatval($property['price']), 2) . ' Cr';
    } else {
        $property['price_formatted'] = '';
    }
    if (isset($property['price_listed']) && floatval($property['price_listed']) > 0) {
        $property['price_listed_formatted'] = '₹' . number_format(floatval($property['price_listed']), 2) . ' Cr';
    } else {
        $property['price_listed_formatted'] = '';
    }
    
    // Format area display
    if ($property['area']) {
        $property['area_formatted'] = number_format($property['area']) . ' sq m';
    }
    if ($property['area_built_up']) {
        $property['area_built_up_formatted'] = number_format($property['area_built_up']) . ' sq m';
    }
    
    // Status descriptions
    $statusMap = [
        'A' => 'Active',
        'I' => 'Inactive', 
        'S' => 'Sold',
        'H' => 'Hold'
    ];
    $property['status_text'] = $statusMap[$property['status']] ?? 'Unknown';
    
    // Development status
    $property['development_status_text'] = ($property['development_status'] === 'Y') ? 'Developed' : 'Under Development';
    
    // Clear title status
    $property['clear_title_text'] = ($property['clear_title'] === 'Y') ? 'Yes' : 'No';
    
    // Featured property
    $property['is_featured'] = ($property['featured'] === 'Y');
}

$conn->close();

// Return results
echo json_encode([
    'query' => $query,
    'total_results' => count($topProperties),
    'properties' => $topProperties
], JSON_PRETTY_PRINT);
?>
