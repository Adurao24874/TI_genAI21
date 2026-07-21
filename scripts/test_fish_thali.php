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
    if ($res === false) { echo "Request failed: " . (error_get_last()['message'] ?? 'unknown') . "\n"; return null; }
    return json_decode($res, true);
}

echo "Select property OLGS_Noi Varo...\n";
$sel = post(['action'=>'select_property','property_code'=>'OLGS_Noi Varo']);
var_dump($sel['context'] ?? null);

echo "Requesting fish thali hotel recommendations...\n";
$chat = post(['action'=>'chat','session_id'=>'fish_test','message'=>'Recommend hotels with best fish thali nearby','context'=>['selected_property_id'=>$sel['context']['selected_property_id'] ?? null]]);
if (!$chat) { echo "Chat request failed\n"; exit(1); }
var_dump(['success'=>$chat['success'] ?? null, 'llm_status'=>$chat['llm_status'] ?? null, 'message'=>substr($chat['message'] ?? '',0,400)] );
if (!empty($chat['nearby_places'])) {
    echo "Nearby places returned: " . count($chat['nearby_places']) . "\n";
    $top = array_filter($chat['nearby_places'], function($p){ return !empty($p['top_rank']); });
    echo "Top-ranked places (by rating):\n";
    foreach ($top as $p) {
        echo sprintf("#%s %s (rating: %s) - %s km\n", $p['top_rank'], $p['name'], $p['rating'] ?? 'N/A', $p['distance_km'] ?? 'N/A');
    }
} else {
    echo "No nearby_places returned\n";
}

?>