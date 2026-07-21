<?php
/* Simple proxy to forward admin actions (backfill, progress, migrations) to the local embedding FastAPI service.
   Expects query param ?endpoint=<name> and forwards X-ADMIN-TOKEN header from the client.
   This is intentionally minimal and restricts allowed endpoints to a whitelist.
*/
header('Content-Type: application/json');

$allowed = [
    'backfill' => ['method' => 'POST', 'path' => '/admin/backfill'],
    'backfill_status' => ['method' => 'GET', 'path' => '/admin/backfill/status'],
    'backfill_progress' => ['method' => 'GET', 'path' => '/admin/backfill/progress'],
    'migrations_pending' => ['method' => 'GET', 'path' => '/admin/migrations/pending'],
    'migrations_file' => ['method' => 'GET', 'path' => '/admin/migrations/file'],
    'migrations_apply' => ['method' => 'POST', 'path' => '/admin/migrations/apply'],
    'migrations_jobs' => ['method' => 'GET', 'path' => '/admin/migrations/jobs'],
    'rag_status' => ['method' => 'GET', 'path' => '/rag/status']
];

$endpoint = $_GET['endpoint'] ?? '';
if (!isset($allowed[$endpoint])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid endpoint']);
    exit;
}

$svc = 'http://127.0.0.1:8810';
$cfg = $allowed[$endpoint];
$method = $cfg['method'];
$path = $cfg['path'];

// Build querystring for GET endpoints if parameters passed
$qs = '';
if ($method === 'GET') {
    // forward specific params if present (like filename)
    $params = [];
    foreach (['filename','apply_all'] as $k) {
        if (isset($_GET[$k])) $params[$k] = $_GET[$k];
    }
    if ($params) $qs = '?' . http_build_query($params);
}

// Read X-ADMIN-TOKEN header from client
$token = null;
$headers = getallheaders();
if (!empty($headers['X-ADMIN-TOKEN'])) $token = $headers['X-ADMIN-TOKEN'];
if (!empty($headers['x-admin-token'])) $token = $headers['x-admin-token'];

// read body
$body = file_get_contents('php://input');

$opts = ['http' => ['method' => $method, 'timeout' => 30]];
$reqHeaders = [];
if ($token) $reqHeaders[] = 'X-ADMIN-TOKEN: ' . $token;
if ($body) {
    $reqHeaders[] = 'Content-Type: application/json';
    $opts['http']['content'] = $body;
}
if ($reqHeaders) $opts['http']['header'] = implode("\r\n", $reqHeaders);

$context = stream_context_create($opts);
$url = $svc . $path . $qs;

$response = @file_get_contents($url, false, $context);
$httpCode = 0;
if (isset($http_response_header) && is_array($http_response_header) && preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $m)) {
    $httpCode = intval($m[1]);
}

if ($response === false) {
    http_response_code(502);
    echo json_encode(['error' => 'Upstream service error or down', 'http_code' => $httpCode]);
    exit;
}

http_response_code($httpCode ?: 200);
echo $response;
