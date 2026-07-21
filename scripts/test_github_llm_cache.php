<?php
// Test: hit chatbot_api.php chat action twice and inspect llm_cache in response
$url = 'http://localhost/internship/pmg_crm_stage/public/api/chatbot_api.php';
$payload = ['action'=>'chat','session_id'=>'test_cache','message'=>'Ping for llm cache test'];
$opts = ['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>json_encode($payload),'timeout'=>15]];
$ctx = stream_context_create($opts);
$res1 = @file_get_contents($url, false, $ctx);
var_dump($res1);
// second request immediately
$res2 = @file_get_contents($url, false, $ctx);
var_dump($res2);
?>