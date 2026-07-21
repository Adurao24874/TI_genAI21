<?php
header('Content-Type: application/json');
$credentialsPath = dirname(dirname(__DIR__)) . '/credentials.env';
if (file_exists($credentialsPath)) {
    $lines = file($credentialsPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), ';') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, '"\'');
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}
$key = getenv('GOOGLE_MAPS_API_KEY');
$out = ['google_maps_key_present' => (bool)$key];
if ($key) {
    $url = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode('Porvorim') . '&key=' . $key;
    $opts = ['http' => ['method' => 'GET', 'timeout' => 10]];
    $ctx = stream_context_create($opts);
    $resp = @file_get_contents($url, false, $ctx);
    if ($resp === false) {
        $out['geocode_fetch_error'] = true;
    } else {
        $data = json_decode($resp, true);
        $out['geocode_status'] = $data['status'] ?? null;
        if (isset($data['error_message'])) $out['geocode_error_message'] = $data['error_message'];
    }
}
echo json_encode($out, JSON_PRETTY_PRINT);
