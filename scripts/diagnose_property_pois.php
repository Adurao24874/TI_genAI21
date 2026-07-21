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

echo "Selecting property OLGS_Noi Varo...\n";
$sel = post(['action'=>'select_property','property_code'=>'OLGS_Noi Varo']);
var_dump($sel);

echo "Asking about kindergartens near selected property (minimal context)...\n";
$chat = post(['action'=>'chat','session_id'=>'diag','message'=>"are there kindergartens for my children near this property?", 'context'=>['selected_property_id'=>$sel['context']['selected_property_id'] ?? null]]);
var_dump($chat);

echo "Asking about kindergartens near selected property (full context)...\n";
$chat2 = post(['action'=>'chat','session_id'=>'diag','message'=>"are there kindergartens for my children near this property?", 'context'=>$sel['context'] ?? []]);
var_dump($chat2);

// Now simulate the 'Show surroundings' flow (JS uses selData.context)
echo "Asking 'what is nearby' with full context (showSurroundings simulation)...\n";
$sur = post(['action'=>'chat','session_id'=>'diag','message'=>"what is nearby", 'context'=>$sel['context'] ?? []]);
var_dump($sur);

// If nearby_places present, write to a file for quick inspection
if (!empty($sur['nearby_places'])) {
    file_put_contents(__DIR__ . '/last_nearby_places.json', json_encode($sur['nearby_places'], JSON_PRETTY_PRINT));
    echo "Wrote last_nearby_places.json (" . count($sur['nearby_places']) . " entries)\n";
} else {
    echo "No nearby_places returned from 'what is nearby'\n";
}

?>