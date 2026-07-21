<?php
/**
 * PHP Proxy for Python FastAPI Property Service
 * Handles CORS and provides a unified API interface
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Python service base URL
$PYTHON_SERVICE = 'http://127.0.0.1:8810';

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

// Get the action parameter
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_all':
            // Get all properties with pagination
            $limit = intval($_GET['limit'] ?? 50);
            $offset = intval($_GET['offset'] ?? 0);
            $url = "$PYTHON_SERVICE/properties/all?limit=$limit&offset=$offset";
            break;
            
        case 'get_property':
            // Get single property details
            $propertyId = intval($_GET['property_id'] ?? 0);
            if (!$propertyId) {
                throw new Exception('Property ID is required');
            }
            $url = "$PYTHON_SERVICE/property/$propertyId";
            break;
            
        case 'search':
            // Keyword search
            $query = $_GET['q'] ?? '';
            $limit = intval($_GET['limit'] ?? 10);
            $offset = intval($_GET['offset'] ?? 0);
            $url = "$PYTHON_SERVICE/property/search?q=" . urlencode($query) . "&limit=$limit&offset=$offset";
            break;
        case 'ai_search':
            // Proxy to Python /search (supports RAG and other search types)
            $q = $_GET['q'] ?? $_POST['q'] ?? '';
            $limit = intval($_GET['limit'] ?? $_POST['limit'] ?? 10);
            $search_type = $_GET['search_type'] ?? $_POST['search_type'] ?? 'hybrid';
            $payload = ['query' => $q, 'limit' => $limit, 'search_type' => $search_type];
            // Optional rag params
            if ($search_type === 'rag') {
                $payload['rag_mode'] = $_GET['rag_mode'] ?? $_POST['rag_mode'] ?? null;
                $payload['rag_top_k_retrieval'] = intval($_GET['rag_top_k_retrieval'] ?? $_POST['rag_top_k_retrieval'] ?? 200);
                $payload['rag_top_k_rerank'] = intval($_GET['rag_top_k_rerank'] ?? $_POST['rag_top_k_rerank'] ?? 20);
                $payload['rag_include_explanations'] = !empty($_GET['rag_include_explanations'] ?? $_POST['rag_include_explanations'] ?? false);
            }

            list($response, $httpCode) = http_request($PYTHON_SERVICE . '/search', 'POST', json_encode($payload), ['Content-Type: application/json'], 15);
            if ($response === false) {
                throw new Exception("Connection error: could not contact Python service");
            }
            if ($httpCode !== 200) {
                throw new Exception("Service returned error: HTTP $httpCode");
            }

            $url = null;
            echo $response;
            exit; 
            
        default:
            throw new Exception('Invalid action specified');
    }
    
    // Make request to Python service (non-cURL fallback)
    list($response, $httpCode) = http_request($url, 'GET', null, [], 30);
    if ($response === false) {
        throw new Exception("Connection error: could not contact Python service");
    }
    if ($httpCode !== 200) {
        throw new Exception("Service returned error: HTTP $httpCode");
    }
    // Return the response
    echo $response;
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}
