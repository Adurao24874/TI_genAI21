<?php
$f = __DIR__ . '/api/delete_api_debug_helpers.php';
$r = ['file'=>$f,'status'=>'not found'];
if(file_exists($f)){
    $ok = @unlink($f);
    $r['status'] = $ok ? 'deleted' : 'failed';
}
echo json_encode($r, JSON_PRETTY_PRINT);

?>