<?php
// Quick smoke test: assert chatbot returns non-fallback reply when GEMINI_RPD_LIMIT=0
$opts = [
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-type: application/json\r\n",
        'content' => json_encode(['action'=>'chat','session_id'=>'test_unlimited','message'=>'hello'])
    ]
];
$context  = stream_context_create($opts);
$res = @file_get_contents('http://127.0.0.1/internship/pmg_crm_stage/public/api/chatbot_api.php', false, $context);
if ($res === false) { echo "ERROR: no response from chatbot_api.php\n"; exit(2); }
$j = json_decode($res, true);
if (!empty($j['message']) && stripos($j['message'], 'temporarily unable') !== false) {
    echo "FALLBACK_PRESENT: chatbot reports rate-limited\n"; exit(3);
}
echo "OK: chatbot responsive — message: " . substr(($j['message'] ?? ''),0,200) . "\n";
exit(0);
?>