<?php
// Simple CLI test for RAG search
$base = 'http://localhost/internship/pmg_crm_stage/public/api/property_search.php';
$payload = [
    'query' => 'modern kitchen with white cabinets',
    'limit' => 5,
    'search_type' => 'rag',
    'rag_mode' => 'rerank',
    'rag_top_k_retrieval' => 200,
    'rag_top_k_rerank' => 10,
    'rag_include_explanations' => false,
];
$options = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => json_encode($payload),
        'timeout' => 30
    ]
];
$context = stream_context_create($options);
$resp = @file_get_contents($base, false, $context);
$http = 0;
if (isset($http_response_header) && preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $m)) {
    $http = intval($m[1]);
}
if ($resp === false) {
    $err = error_get_last()['message'] ?? 'unknown error';
    echo "Request failed: $err\n";
    exit(1);
}
echo "HTTP $http\n";
echo $resp . "\n";
