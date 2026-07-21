<?php
header('Content-Type: application/json');

// Prefer Python service for streamlined output; fallback to legacy PHP DB path
$serviceBase = 'http://127.0.0.1:8810';
$healthUrl = $serviceBase . '/health';
$apiUrl = $serviceBase . '/properties/pending_inspection';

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

$usePython = false;
list($resp, $http) = http_request($healthUrl, 'GET', null, [], 2);
$usePython = ($resp !== false && $http === 200);

if ($usePython) {
    list($resp, $http) = http_request($apiUrl, 'GET', null, [], 10);
    if ($resp !== false && $http >= 200 && $http < 300) {
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'code' => 200,
            'data' => json_decode($resp, true)
        ]);
        exit;
    }
}

// Fallback to original implementation
require_once('../includes/common_api.php');
GetConnected();

try {
    $sql = "SELECT `iPropertyID`,`cCode`,`iLocID`,`vLocation` FROM `property` WHERE `dInspection` IS NULL AND `cStatus` LIKE '%A%'";
    $result = sql_query($sql);
    $properties = [];
    while ($row = sql_fetch_assoc($result)) { $properties[] = $row; }
    if (empty($properties)) {
        http_response_code(404);
        echo json_encode(['status' => 'success','code' => 404,'data' => [],'message' => 'No properties found.']);
    } else {
        http_response_code(200);
        echo json_encode(['status' => 'success','code' => 200,'data' => $properties]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error','code' => 500,'message' => 'Internal Server Error','error' => $e->getMessage()]);
}
