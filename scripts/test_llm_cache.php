<?php
$url = 'http://localhost/internship/pmg_crm_stage/public/api/chatbot_api.php';
function post($payload){
    global $url;
    $opts = [
        'http'=>[
            'method'=>'POST',
            'header'=>"Content-Type: application/json\r\n",
            'content'=>json_encode($payload),
            'timeout'=>30
        ]
    ];
    $ctx = stream_context_create($opts);
    $res = @file_get_contents($url, false, $ctx);
    if ($res === false) {
        echo "Request failed: " . (error_get_last()['message'] ?? 'unknown') . "\n";
        return null;
    }
    return json_decode($res, true);
}

$session = 'cache_test_' . time();

// First call - should set cache
echo "First request (expecting cache miss and LLM call):\n";
$r1 = post(['action'=>'chat','session_id'=>$session,'message'=>'Tell me about beaches near OLGS_Noi Varo','context'=>['selected_property_id'=>17]]);
var_dump(['success'=>$r1['success'] ?? null,'llm_status'=>$r1['llm_status'] ?? null,'llm_cache'=>$r1['llm_cache'] ?? null,'message_preview'=>substr($r1['message'] ?? '',0,140)]);

// Second call - identical prompt, should hit cache
echo "Second request (expecting cache hit):\n";
$r2 = post(['action'=>'chat','session_id'=>$session,'message'=>'Tell me about beaches near OLGS_Noi Varo','context'=>['selected_property_id'=>17]]);
var_dump(['success'=>$r2['success'] ?? null,'llm_status'=>$r2['llm_status'] ?? null,'llm_cache'=>$r2['llm_cache'] ?? null,'message_preview'=>substr($r2['message'] ?? '',0,140)]);

// Inspect cache directory for recent files
$files = glob(__DIR__ . '/../cache/llm_responses/*.json');
usort($files, function($a,$b){ return filemtime($b) - filemtime($a); });
echo "Recent cache files (top 5):\n";
foreach(array_slice($files,0,5) as $f) {
    echo basename($f) . " - " . date('c', filemtime($f)) . "\n";
}

?>