<?php
/**
 * Property Details API
 * Returns detailed information about a specific property
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Prefer Python service for details and smart search, fallback to legacy code
$__serviceBase = 'http://127.0.0.1:8810';
$__healthUrl = $__serviceBase . '/health';
$__isHealthy = false;
if (function_exists('curl_init')) {
    // Ensure we have a local safe curl close function available
    if (!function_exists('safeCurlClose')) {
        function safeCurlClose(&$ch) {
            if (!$ch) return;
            // @noinspection PhpDeprecationInspection
            curl_close($ch);
            $ch = null;
        }
    }

    $ch = curl_init($__healthUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    safeCurlClose($ch);
    $__isHealthy = ($http === 200);
}

// If a property id is provided, proxy to Python details endpoint first
if ($__isHealthy) {
    $pid = $_GET['property_id'] ?? ($_GET['id'] ?? null);
    if ($pid !== null && is_numeric($pid)) {
        $detailUrl = $__serviceBase . '/property/' . intval($pid);
        if (function_exists('curl_init')) {
            $ch = curl_init($detailUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $resp = curl_exec($ch);
            $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            safeCurlClose($ch);
            if ($resp !== false && $http >= 200 && $http < 300) {
                echo $resp; // Already JSON matching expected schema
                exit;
            }
        }
    }
}

// Load credentials
function load_credentials() {
    $envPath = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'credentials.env';
    $config = [];
    
    if (is_file($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(ltrim($line), '#') === 0) continue;
            if (!str_contains($line, '=')) continue;
            list($key, $value) = array_map('trim', explode('=', $line, 2));
            if ($key === '') continue;
            $config[$key] = trim($value, "\"' ");
        }
    }
    
    return $config;
}

// Database connection
function get_db_connection() {
    $config = load_credentials();
    
    $host = $config['DB_HOST'] ?? 'localhost';
    $username = $config['DB_USERNAME'] ?? 'root';
    $password = $config['DB_PASSWORD'] ?? '';
    $database = $config['DB_NAME'] ?? 'pmg';
    
    $connection = new mysqli($host, $username, $password, $database);
    
    if ($connection->connect_error) {
        throw new Exception("Database connection failed: " . $connection->connect_error);
    }
    
    return $connection;
}

// Get property details
function get_property_details($property_id) {
    $connection = get_db_connection();
    
    // Get property information
    $sql = "SELECT 
                iPropertyID, cCode, vLocation, iPrice, iPriceListed, 
                vOverview, vAmenities, vTags, vLayout, vComplexName,
                iArea, iAreaBuiltUp, dInspection, dDor, dLastVisit,
                fBrokeragePerc, cClearTitle, cLiabilities, vLiabilitiesDesc,
                cSold, fAmtSold, dSold, feature_summary, cStatus
            FROM property 
            WHERE iPropertyID = ? AND cStatus IN ('A', 'I')";
    
    $stmt = $connection->prepare($sql);
    if (!$stmt) {
        throw new Exception("Query preparation failed: " . $connection->error);
    }
    
    $stmt->bind_param('i', $property_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Query execution failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $property = $result->fetch_assoc();
    
    if (!$property) {
        throw new Exception("Property not found");
    }
    
    // Get property images
    $img_sql = "SELECT iPicID, vName, vPic, tImage_features 
                FROM inspection_pics 
                WHERE iPropertyID = ? AND cStatus = 'A' 
                ORDER BY iRank ASC";
    
    $img_stmt = $connection->prepare($img_sql);
    $img_stmt->bind_param('i', $property_id);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result();
    
    $images = [];
    while ($img_row = $img_result->fetch_assoc()) {
        $features = null;
        if ($img_row['tImage_features']) {
            $features = json_decode($img_row['tImage_features'], true);
        }
        
        $images[] = [
            'pic_id' => $img_row['iPicID'],
            'name' => $img_row['vName'],
            'filename' => $img_row['vPic'],
            'features' => $features
        ];
    }
    
    // Parse feature summary if available
    $features_parsed = null;
    if ($property['feature_summary']) {
        $features_parsed = json_decode($property['feature_summary'], true);
    }
    
    $connection->close();
    
    return [
        'property_id' => $property['iPropertyID'],
        'code' => $property['cCode'],
        'location' => $property['vLocation'],
        'price' => floatval($property['iPrice']),
        'price_listed' => floatval($property['iPriceListed']),
        'overview' => $property['vOverview'],
        'amenities' => $property['vAmenities'],
        'tags' => $property['vTags'],
        'layout' => $property['vLayout'],
        'complex_name' => $property['vComplexName'],
        'area_total' => intval($property['iArea']),
        'area_built_up' => intval($property['iAreaBuiltUp']),
        'inspection_date' => $property['dInspection'],
        'date_of_registration' => $property['dDor'],
        'last_visit' => $property['dLastVisit'],
        'brokerage_percent' => floatval($property['fBrokeragePerc']),
        'clear_title' => $property['cClearTitle'],
        'has_liabilities' => $property['cLiabilities'],
        'liabilities_desc' => $property['vLiabilitiesDesc'],
        'is_sold' => $property['cSold'],
        'sold_amount' => floatval($property['fAmtSold']),
        'sold_date' => $property['dSold'],
        'status' => $property['cStatus'],
        'features' => $features_parsed,
        'images' => $images
    ];
}

// Main execution
// Small helpers used by smart_search
function get_table_text_columns($conn, $table){
    $table = $conn->real_escape_string($table);
    $sql = "SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '".$table."'";
    $res = $conn->query($sql);
    $cols = [];
    if($res){
        while($r = $res->fetch_assoc()){
            $dt = strtolower($r['DATA_TYPE']);
            // consider text-like types
            if(in_array($dt, ['varchar','text','mediumtext','longtext','char'])){
                $cols[] = $r['COLUMN_NAME'];
            }
        }
    }
    return $cols;
}

function get_table_columns($conn, $table){
    $table = $conn->real_escape_string($table);
    $sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '".$table."'";
    $res = $conn->query($sql);
    $cols = [];
    if($res){
        while($r = $res->fetch_assoc()){
            $cols[] = $r['COLUMN_NAME'];
        }
    }
    return $cols;
}

function get_embedding_columns($conn, $table){
    $table = $conn->real_escape_string($table);
    $sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '".$table."' AND (COLUMN_NAME LIKE '%embed%' OR COLUMN_NAME LIKE '%embedding%' OR COLUMN_NAME LIKE '%club%')";
    $res = $conn->query($sql);
    $cols = [];
    if($res){
        while($r = $res->fetch_assoc()){
            $cols[] = $r['COLUMN_NAME'];
        }
    }
    return $cols;
}

function cosine_similarity($a, $b){
    if(!is_array($a) || !is_array($b)) return null;
    $len = min(count($a), count($b));
    $dot = 0.0; $na = 0.0; $nb = 0.0;
    for($i=0;$i<$len;$i++){
        $x = floatval($a[$i]); $y = floatval($b[$i]);
        $dot += $x*$y; $na += $x*$x; $nb += $y*$y;
    }
    if($na<=0 || $nb<=0) return null;
    return $dot / (sqrt($na)*sqrt($nb));
}

function compute_query_embedding($text){
    // Try to call local helper compute_text_embedding.py similar to image_ai.php
    $helper = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'compute_text_embedding.py';
    if(!is_file($helper)) return null;
    $python = escapeshellcmd('python "'.$helper.'"');
    $descriptorspec = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w')
    );
    $proc = proc_open($python, $descriptorspec, $pipes);
    if(!is_resource($proc)) return null;
    fwrite($pipes[0], $text);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    $ret = proc_close($proc);
    if(!$out) return null;
    $decoded = json_decode($out, true);
    if(!$decoded || !isset($decoded['embedding']) || !is_array($decoded['embedding'])) return null;
    return $decoded['embedding'];
}

try {
    // support an optional 'action' for richer API usage
    $action = $_GET['action'] ?? null;
    if($action === 'smart_search'){
    // First attempt: proxy to Python smart search if healthy
    if ($__isHealthy) {
        $q = $_GET['q'] ?? ($_POST['q'] ?? null);
        $limitParam = isset($_GET['limit']) ? intval($_GET['limit']) : (isset($_POST['limit']) ? intval($_POST['limit']) : 10);
        if($limitParam <= 0) $limitParam = 10;
        if($limitParam > 100) $limitParam = 100;
        $payload = json_encode(['query' => (string)$q, 'limit' => $limitParam, 'search_type' => 'hybrid']);
        $searchUrl = $__serviceBase . '/search';
        if (function_exists('curl_init')) {
            $ch = curl_init($searchUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $resp = curl_exec($ch);
            $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($resp && $http === 200) { header('Content-Type: application/json'); echo $resp; exit; }
        }
    }
    $q = $_GET['q'] ?? ($_POST['q'] ?? null);
    // pagination params (client may request limit/offset)
    $limitParam = isset($_GET['limit']) ? intval($_GET['limit']) : (isset($_POST['limit']) ? intval($_POST['limit']) : 10);
    if($limitParam <= 0) $limitParam = 10;
    if($limitParam > 100) $limitParam = 100; // cap
    $offsetParam = isset($_GET['offset']) ? max(0,intval($_GET['offset'])) : 0;
        if(!$q || trim($q) === ''){
            throw new Exception('Query parameter q is required for smart_search');
        }
        $conn = get_db_connection();

        // 1) get column names for property and embedding table
    $property_text_cols = get_table_text_columns($conn, 'property');
    $inspection_cols = get_table_text_columns($conn, 'property_inspection_speech_clubbed');
    $embedding_cols = get_embedding_columns($conn, 'property_inspection_speech_clubbed');
    // list of available columns in property table (used for safe selects and numeric checks)
    $available = get_table_columns($conn, 'property');

    // 2) build keyword WHERE using tokenized query across property text columns
        $q_esc = $conn->real_escape_string($q);
        $tokens = preg_split('/\s+/', trim($q));
        $like_clauses = [];
    // prefer searching amenity/tag/overview/location/name columns explicitly if present
    $preferred_cols = array_unique(array_merge($property_text_cols, ['vAmenities','vTags','feature_summary','vOverview','vLayout','vComplexName','vLocation','vName']));
        foreach($tokens as $t){
            $t = trim($t);
            if($t === '') continue;
            $safe = mb_strtolower($conn->real_escape_string($t), 'UTF-8');
            foreach($preferred_cols as $col){
                if(!in_array($col, $property_text_cols) && !in_array($col, $available ?? [])) continue; // skip cols that don't exist
                $like_clauses[] = "LOWER($col) LIKE '%".$safe."%'";
            }
        }

        // numeric/area/price parsing: support units like 'Cr', 'crore', 'lakh', 'k', 'm', rupee amounts with commas, and comparators (under/over)
        $price_clause = '';
        $area_clause = '';
        $price_min = null; $price_max = null;

        // helper to normalize numeric text (remove commas/currency) — avoid PCRE \u escapes
        $normalize_num = function($s){
            $s = trim((string)$s);
            // remove common currency tokens and separators
            $s = str_ireplace(array(' ', ',', '.', '₹', 'Rs', 'Rs.', '$', '£', '€'), '', $s);
            return $s;
        };

        // check for comparator phrases in the full query (e.g. 'under 50 lakh', 'above 2 cr')
        $qLowerFull = mb_strtolower($q, 'UTF-8');
    if(preg_match('/\b(under|below|less than)\s+(\d[\d,\.\s]*)(?:\s*(cr|crore|crores|lakh|lakhs|k|thousand|m|million|mn))?/i', (string)$qLowerFull, $m)){
            $raw = $normalize_num($m[2]); $unit = $m[3] ?? '';
            $val = floatval($raw);
            // convert to crores
            if(preg_match('/lakh|lac/', $unit)) $val = $val * 0.01;
            else if(preg_match('/k|thousand/', $unit)) $val = ($val*1000) / 10000000.0;
            else if(preg_match('/m|million|mn/', $unit)) $val = ($val*1000000) / 10000000.0;
            // if no unit but raw has many digits assume rupees
            else if(strlen(preg_replace('/[^0-9]/','',$raw)) >= 5) $val = floatval($raw) / 10000000.0;
            $price_max = $val * 1.05; $price_min = 0;
        }
    if(preg_match('/\b(over|above|more than)\s+(\d[\d,\.\s]*)(?:\s*(cr|crore|crores|lakh|lakhs|k|thousand|m|million|mn))?/i', (string)$qLowerFull, $m)){
            $raw = $normalize_num($m[2]); $unit = $m[3] ?? '';
            $val = floatval($raw);
            if(preg_match('/lakh|lac/', $unit)) $val = $val * 0.01;
            else if(preg_match('/k|thousand/', $unit)) $val = ($val*1000) / 10000000.0;
            else if(preg_match('/m|million|mn/', $unit)) $val = ($val*1000000) / 10000000.0;
            else if(strlen(preg_replace('/[^0-9]/','',$raw)) >= 5) $val = floatval($raw) / 10000000.0;
            $price_min = $val * 0.95; $price_max = null;
        }

        foreach($tokens as $t){
            $t = trim($t);
            if($t === '') continue;
            $tn = $normalize_num($t);
            // 1) explicit crores/lakh
            if(preg_match('/^(\d+(?:\.\d+)?)\s*(cr|crore|crores)$/i', $t, $m)){
                $num = floatval($m[1]); // in Crores
                $price_min = max(0, $num * 0.9);
                $price_max = $num * 1.1;
            }
            else if(preg_match('/^(\d+(?:\.\d+)?)\s*(lakh|lac|lakhs|lacs)$/i', $t, $m)){
                $num = floatval($m[1]) * 0.01; // convert lakh -> crores
                $price_min = max(0, $num * 0.9);
                $price_max = $num * 1.1;
            }
            // 2) units like k/m
            else if(preg_match('/^(\d+(?:\.\d+)?)\s*(k|thousand)$/i', $t, $m)){
                $num_rupees = floatval($m[1]) * 1000; $num = $num_rupees / 10000000.0; $price_min = max(0,$num*0.9); $price_max = $num*1.1;
            }
            else if(preg_match('/^(\d+(?:\.\d+)?)\s*(m|million|mn)$/i', $t, $m)){
                $num_rupees = floatval($m[1]) * 1000000; $num = $num_rupees / 10000000.0; $price_min = max(0,$num*0.9); $price_max = $num*1.1;
            }
            // 3) area units (sqm, sqft)
            else if(preg_match('/^(\d+[\d,]*)\s*(sq\.?m|sqm|sq m|m2|m²)$/i', $t, $m)){
                $num = intval(str_replace(',','',$m[1]));
                if(in_array('iArea', $available)) $area_clause = "(iArea BETWEEN " . max(0,$num-50) . " AND " . ($num+50) . ")";
            }
            else if(preg_match('/^(\d+[\d,]*)\s*(sq\.?ft|sqft|sq ft|ft2)$/i', $t, $m)){
                $num = intval(str_replace(',','',$m[1]));
                // convert sqft to approximate sqm (1 sqm = 10.7639 sqft)
                $sqm = intval(round($num / 10.7639));
                if(in_array('iArea', $available)) $area_clause = "(iArea BETWEEN " . max(0,$sqm-50) . " AND " . ($sqm+50) . ")";
            }
            // 4) bedroom mentions
            else if(preg_match('/^(\d+)\s*bed/i', $t, $m)){
                $safe = (int)$m[1];
                if(in_array('vLayout', $available) || in_array('vOverview', $available)){
                    $like_clauses[] = "(vLayout LIKE '%".$safe." bed%' OR vOverview LIKE '%".$safe." bed%')";
                }
            }
            // 5) numeric token that looks like rupees (comma or long digits)
            else if(preg_match('/^[\d,]{5,}$/', $t) || preg_match('/^[\d]{5,}$/', $tn)){
                $raw = floatval(str_replace(',','',$t));
                $crores = $raw / 10000000.0;
                $price_min = max(0,$crores*0.9); $price_max = $crores*1.1;
            }
        }

        // finalize price clause if we computed min/max
        if(in_array('iPriceListed', $available) && ($price_min !== null || $price_max !== null)){
            if($price_min !== null && $price_max !== null) $price_clause = "(iPriceListed BETWEEN $price_min AND $price_max)";
            else if($price_min !== null) $price_clause = "(iPriceListed >= $price_min)";
            else if($price_max !== null) $price_clause = "(iPriceListed <= $price_max)";
        }

        // add full-query phrase LIKE checks to help location matching
        $qLowerPhrase = mb_strtolower($q_esc, 'UTF-8');
        $phraseCols = ['vLocation','vName','vComplexName','vOverview'];
        foreach($phraseCols as $pc){ if(in_array($pc, $available) && !in_array("LOWER($pc) LIKE '%".$qLowerPhrase."%'", $like_clauses)) $like_clauses[] = "LOWER($pc) LIKE '%".$qLowerPhrase."%'"; }

        // build where combining likes and numeric filters
        $where_parts = [];
        if(count($like_clauses)) $where_parts[] = '(' . implode(' OR ', $like_clauses) . ')';
        if($price_clause) $where_parts[] = $price_clause;
        if($area_clause) $where_parts[] = $area_clause;
        $where_kw = count($where_parts)?('(' . implode(' AND ', $where_parts) . ')') : '1=0';

    // 3) fetch candidate properties (limit to 200) using keyword filtering
    // Build a safe select list using actual available columns
    $available = get_table_columns($conn, 'property');
    // include classification fields used by the UI (cFeature, vTags)
    $wanted = ['iPropertyID','cCode','vLocation','vOverview','vName','vComplexName','feature_summary','cFeature','vTags'];
    $select = [];
    foreach($wanted as $w){ if(in_array($w, $available)) $select[] = $w; }
    if(empty($select)) $select = ['iPropertyID'];
    $sql = "SELECT " . implode(', ', $select) . " FROM property WHERE cStatus IN ('A','I') AND (".$where_kw.") LIMIT 200";
    $rs = $conn->query($sql);
    $candidates = [];
        if($rs){
            while($r = $rs->fetch_assoc()){
                $pid = intval($r['iPropertyID']);
                $candidates[$pid] = $r;
            }
        }

    // diagnostics: initial candidate count before inspection-based additions
    $initial_candidate_count = count($candidates);
    $inspection_added_count = 0;

        // Also check inspection text fields (feature_summary etc.) for keyword matches
        // This ensures human-readable inspection summaries (e.g. "potted plants") are considered
        if(!empty($inspection_cols)){
            $ins_like = [];
            $qLower = mb_strtolower($q_esc, 'UTF-8');
            foreach($inspection_cols as $col){
                // only text-like inspection cols
                $ins_like[] = "LOWER($col) LIKE '%".$qLower."%'";
            }
            if(count($ins_like)){
                $insSql = "SELECT DISTINCT iPropertyID FROM property_inspection_speech_clubbed WHERE (".implode(' OR ', $ins_like).") AND cStatus='A' LIMIT 500";
                $irs = $conn->query($insSql);
                if($irs){
                    $insPids = [];
                    while($ir = $irs->fetch_assoc()){
                        $insPids[] = intval($ir['iPropertyID']);
                    }
                    if(count($insPids)){
                        // fetch minimal property rows for these ids (if not already in candidates)
                        $newIds = array_diff($insPids, array_keys($candidates));
                        if(count($newIds)){
                            $idList2 = implode(',', array_map('intval',$newIds));
                            $cols = isset($select) && is_array($select) && count($select) ? $select : ['iPropertyID','cCode','vLocation','vOverview','vComplexName','feature_summary'];
                            $propSql2 = "SELECT " . implode(', ', $cols) . " FROM property WHERE iPropertyID IN (".$idList2.") AND cStatus IN ('A','I')";
                            $prs2 = $conn->query($propSql2);
                            if($prs2){
                                while($pr2 = $prs2->fetch_assoc()){
                                    $pid2 = intval($pr2['iPropertyID']);
                                    if(!isset($candidates[$pid2])) $candidates[$pid2] = $pr2;
                                }
                            }
                            // record how many inspection-derived ids were considered for addition
                            $inspection_added_count = count($newIds);
                        }
                    }
                }
            }
        }

        // If no keyword candidates found, try a broader keyword-only scan across more columns (fallback)
        if(empty($candidates)){
            // build fallback columns from available columns, prioritizing common text fields
            $fallback_cols = [];
            $extras = ['vOverview','vAmenities','vTags','vLayout','vComplexName','cCode'];
            foreach($extras as $c){ if(in_array($c, $available) && !in_array($c, $fallback_cols)) $fallback_cols[] = $c; }
            // add all remaining available text-like columns
            foreach($available as $c){ if(!in_array($c, $fallback_cols)) $fallback_cols[] = $c; }
            $fb_like = [];
            $qLower = mb_strtolower($q_esc, 'UTF-8');
            foreach($fallback_cols as $col){
                $fb_like[] = "LOWER($col) LIKE '%".$qLower."%'";
            }
            if(count($fb_like)){
                $fbSql = "SELECT " . implode(', ', $select) . " FROM property WHERE cStatus IN ('A','I') AND (".implode(' OR ', $fb_like).") LIMIT 500";
                $rs2 = $conn->query($fbSql);
                if($rs2){
                    while($r2 = $rs2->fetch_assoc()){
                        $pid = intval($r2['iPropertyID']);
                        $candidates[$pid] = $r2;
                    }
                }
            }
        }

    // diagnostics: fallback candidate count after fallback scan
    $fallback_candidate_count = count($candidates);

    // 4) attempt to compute query embedding if helper available
        $queryEmbedding = compute_query_embedding($q);

        // 5) if we have embeddings, compute similarity scores per property
        $scores = [];
        if($queryEmbedding !== null){
            // normalize query embedding to float array
            $queryEmbNorm = array_map('floatval', $queryEmbedding);

            // We'll compute similarities for candidates and also fetch top semantic-only matches
            $candidateIds = array_keys($candidates);

            // helper to extract and normalize embedding(s) from a JSON column value
            $extract_vectors = function($embJson) use ($queryEmbNorm){
                $decoded = json_decode($embJson, true);
                if(!$decoded) return [];
                $normalize = function($arr){
                    if(!is_array($arr)) return null;
                    $out = [];
                    foreach($arr as $v){
                        if(!is_numeric($v)) return null;
                        $out[] = floatval($v);
                    }
                    return $out;
                };
                // if this is a single flat vector
                if(isset($decoded[0]) && !is_array($decoded[0])){
                    $n = $normalize($decoded);
                    return $n===null?[]:[$n];
                }
                // if array of vectors
                if(is_array($decoded)){
                    $out = [];
                    foreach($decoded as $item){
                        $n = $normalize($item);
                        if($n !== null) $out[] = $n;
                    }
                    return $out;
                }
                return [];
            };

            // Build list of property IDs to check: start with candidates and allow fetching more semantic rows
            $checkIds = $candidateIds;

            // First, fetch embeddings for candidate properties
            if(!empty($checkIds)){
                $idList = implode(',', array_map('intval',$checkIds));
                // Prefer embedding_club (numeric arrays). vKeywordEmbedding is often textual in this DB.
                $embCol = in_array('embedding_club',$embedding_cols)?'embedding_club':(in_array('vKeywordEmbedding',$embedding_cols)?'vKeywordEmbedding':(count($embedding_cols)?$conn->real_escape_string($embedding_cols[0]):null));
                if($embCol){
                    $embSql = "SELECT iPropertyID, $embCol AS emb FROM property_inspection_speech_clubbed WHERE iPropertyID IN (".$idList.")";
                    $ers = $conn->query($embSql);
                    if($ers){
                        while($er = $ers->fetch_assoc()){
                            $pid = intval($er['iPropertyID']);
                            $embJson = $er['emb'] ?? null;
                            if(!$embJson) continue;
                            $vecs = $extract_vectors($embJson);
                            $best = null;
                            foreach($vecs as $vec){
                                $sim = cosine_similarity($queryEmbNorm, $vec);
                                if($sim !== null && ($best === null || $sim > $best)) $best = $sim;
                            }
                            if($best !== null) $scores[$pid] = $best;
                        }
                    }
                }
            }

            // If we still have less than 10 scored properties, find more semantic matches across inspection table
            if(count($scores) < 10){
                // Prefer embedding_club (numeric arrays). vKeywordEmbedding is often textual in this DB.
                $embCol = in_array('embedding_club',$embedding_cols)?'embedding_club':(in_array('vKeywordEmbedding',$embedding_cols)?'vKeywordEmbedding':(count($embedding_cols)?$conn->real_escape_string($embedding_cols[0]):null));
                if($embCol){
                    // fetch up to 200 rows from inspection table with non-null embeddings (excluding already checked)
                    $exclude = '';
                    if(!empty($checkIds)) $exclude = ' AND iPropertyID NOT IN ('.implode(',', array_map('intval',$checkIds)).')';
                    $ers2 = $conn->query("SELECT iPropertyID, $embCol AS emb FROM property_inspection_speech_clubbed WHERE $embCol IS NOT NULL $exclude LIMIT 200");
                    if($ers2){
                        while($er = $ers2->fetch_assoc()){
                            $pid = intval($er['iPropertyID']);
                            $embJson = $er['emb'] ?? null;
                            if(!$embJson) continue;
                            $vecs = $extract_vectors($embJson);
                            $best = null;
                            foreach($vecs as $vec){
                                $sim = cosine_similarity($queryEmbNorm, $vec);
                                if($sim !== null && ($best === null || $sim > $best)) $best = $sim;
                            }
                            if($best !== null) $scores[$pid] = $best;
                        }
                    }
                }
            }
        }

    // 6) produce combined ranking: prefer vector score if available, else keyword
        $results = [];
        foreach($candidates as $pid => $row){
                // If there are scored properties from semantic matching that were not part of the
                // original keyword candidates, fetch minimal property rows for them so we can
                // include semantic-only matches in the final results.
                $scoredOnly = array_values(array_diff(array_keys($scores), array_keys($candidates)));
                if(!empty($scoredOnly)){
                    $idList = implode(',', array_map('intval',$scoredOnly));
                    // reuse the previously built safe select list if available
                    $cols = isset($select) && is_array($select) && count($select) ? $select : ['iPropertyID','cCode','vLocation','vOverview','vComplexName','feature_summary'];
                    $propSql = "SELECT " . implode(', ', $cols) . " FROM property WHERE iPropertyID IN (".$idList.") AND cStatus IN ('A','I')";
                    $prs = $conn->query($propSql);
                    if($prs){
                        while($pr = $prs->fetch_assoc()){
                            $pid = intval($pr['iPropertyID']);
                            // only add if not already present
                            if(!isset($candidates[$pid])) $candidates[$pid] = $pr;
                        }
                    }
                }
            $kw_score = 0;
            // simple keyword score: count occurrences across searchable cols
            foreach($property_text_cols as $col){
                $val = strtolower($row[$col] ?? ($row['vOverview'] ?? ''));
                if($val && mb_stripos($val, $q, 0, 'UTF-8') !== false) $kw_score += 1;
            }
            $vec_score = $scores[$pid] ?? null;
            $results[] = [
                'iPropertyID'=>$pid,
                'cCode'=>$row['cCode'] ?? null,
                'vLocation'=>$row['vLocation'] ?? null,
                'vOverview'=>$row['vOverview'] ?? null,
                'vComplexName'=>$row['vComplexName'] ?? null,
                'feature_summary'=>$row['feature_summary'] ?? null,
                'kw_score'=>$kw_score,
                'vec_score'=>$vec_score
            ];
        }

        // sort by vec_score desc, then kw_score desc
        usort($results, function($a,$b){
            $as = $a['vec_score'] ?? -INF; $bs = $b['vec_score'] ?? -INF;
            if($as === $bs) return ($b['kw_score'] <=> $a['kw_score']);
            return ($bs <=> $as);
        });

        // return column info, diagnostics and paginated results
        $paged = array_slice($results, $offsetParam, $limitParam);

        // build numeric filters summary
        $numeric_filters = [];
        if($price_clause) $numeric_filters['price_clause'] = $price_clause;
        if($area_clause) $numeric_filters['area_clause'] = $area_clause;

        // compute embedding coverage count (rows in inspection table with non-null embedding)
        $emb_coverage = null;
        if(!empty($embedding_cols)){
            $preferEmb = in_array('embedding_club', $embedding_cols)?'embedding_club':$embedding_cols[0];
            $safeCol = $conn->real_escape_string($preferEmb);
            $resCov = $conn->query("SELECT COUNT(*) AS c FROM property_inspection_speech_clubbed WHERE $safeCol IS NOT NULL");
            if($resCov){ $rc = $resCov->fetch_assoc(); $emb_coverage = intval($rc['c'] ?? 0); }
        }

        $diagnostics = [
            'tokens'=>$tokens,
            'numeric_filters'=>$numeric_filters,
            'searched_columns'=>$preferred_cols,
            'initial_candidate_count'=>$initial_candidate_count,
            'fallback_candidate_count'=>$fallback_candidate_count,
            'inspection_added_count'=>$inspection_added_count,
            'embedding_columns'=>$embedding_cols,
            'embedding_coverage'=>$emb_coverage,
        ];

        echo json_encode([
            'status'=>'success',
            'query'=>$q,
            'limit'=>$limitParam,
            'offset'=>$offsetParam,
            'total_candidates'=>count($results),
            'property_text_columns'=>$property_text_cols,
            'inspection_text_columns'=>$inspection_cols,
            'embedding_columns'=>$embedding_cols,
            'query_has_embedding'=> $queryEmbedding !== null,
            'diagnostics'=>$diagnostics,
            'results'=>$paged
        ], JSON_PRETTY_PRINT);
        $conn->close();
        exit(0);
    }

    // Default: existing behaviour expecting id
    $property_id = $_GET['id'] ?? null;
    
    if (!$property_id || !is_numeric($property_id)) {
        throw new Exception("Valid property ID is required");
    }
    
    $property_id = intval($property_id);
    
    // Get property details
    $property_details = get_property_details($property_id);
    
    // Return results
    echo json_encode([
        'status' => 'success',
        'property' => $property_details
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
