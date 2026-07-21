<?php
$provider = $argv[1] ?? 'auto';
$url = 'http://localhost/internship/pmg_crm_stage/public/api/chatbot_api.php';
$payload = json_encode(["action"=>"chat","session_id"=>"test","message"=>"Hello from provider test","provider"=>$provider]);
$opts = [
    'http'=>[
        'method'=>'POST',
        'header'=>"Content-Type: application/json\r\n",
        'content'=>$payload,
        'timeout'=>15
    ]
];
$ctx = stream_context_create($opts);
$res = @file_get_contents($url, false, $ctx);
var_dump($http_response_header ?? null);
var_dump($res);
?>