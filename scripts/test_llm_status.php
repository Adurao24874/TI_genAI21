<?php
$url = 'http://localhost/internship/pmg_crm_stage/public/api/chatbot_api.php';
$payload = json_encode(['action' => 'llm_status']);
$opts = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $payload,
        'timeout' => 10
    ]
];
$ctx = stream_context_create($opts);
$resp = @file_get_contents($url, false, $ctx);
if ($resp === false) {
    $err = error_get_last()['message'] ?? 'unknown error';
    echo "Request failed: $err\n";
    exit(1);
}
echo $resp . PHP_EOL;
?>