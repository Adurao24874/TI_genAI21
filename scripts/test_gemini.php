<?php
$key = getenv('GEMINI_API_KEY') ?: (trim(file_get_contents(__DIR__ . '/../credentials.env')) ? preg_replace('/.*GEMINI_API_KEY="?([^"]+)"?.*/s', '$1', file_get_contents(__DIR__ . '/../credentials.env')) : null);
if (!$key) { echo "No GEMINI_API_KEY available\n"; exit(1); }
$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $key;
$payload = json_encode([
    'contents' => [ ['role'=>'user','parts'=>[['text'=>'Say hello']]] ],
    'systemInstruction' => [ 'parts'=>[['text'=>'You are a test helper. Reply with OK.']] ],
    'generationConfig' => ['maxOutputTokens'=>20]
]);
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10
]);
$resp = curl_exec($ch);
$err = curl_error($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($err) { echo "cURL error: $err\n"; safeCurlClose($ch); exit(1); }
if ($http !== 200) { echo "HTTP $http\nResponse: $resp\n"; safeCurlClose($ch); exit(1); }
echo "Success: " . substr($resp, 0, 1000) . "\n";
safeCurlClose($ch);

function safeCurlClose(&$ch) {
    if (!$ch) return; 
    // @noinspection PhpDeprecationInspection
    curl_close($ch);
    $ch = null;
}
?>