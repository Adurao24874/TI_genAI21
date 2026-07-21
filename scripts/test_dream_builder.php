<?php
// Simple test for Dream Builder confirm+search flow
$api = 'http://127.0.0.1/internship/pmg_crm_stage/public/api/property_search.php';
$payload = [
    'query' => '3BR garage near beach budget:200000-350000',
    'limit' => 5,
    // test hook: the property_search endpoint supports returning a test_rag_properties array for tests
    'test_rag_properties' => [
        [ 'id' => 101, 'title' => 'Beachside 3BR with garage', 'property_code' => 'BCH101', 'feature_summary' => '3BR garage garden sea view', 'price_formatted' => '$320,000', 'price_numeric' => 320000],
        [ 'id' => 102, 'title' => 'Cozy 2BR near beach', 'property_code' => 'BCH102', 'feature_summary' => '2BR no garage sea view', 'price_formatted' => '$220,000', 'price_numeric' => 220000]
    ]
];

$ch = curl_init($api);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$resp = curl_exec($ch);
$info = curl_getinfo($ch);
if ($resp === false) {
    echo "Request failed: " . curl_error($ch) . PHP_EOL;
} else {
    echo "HTTP " . ($info['http_code'] ?? '??') . "\n";
    echo $resp . PHP_EOL;
}
curl_close($ch);
