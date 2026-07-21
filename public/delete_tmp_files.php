<?php
$files = [
    __DIR__ . '/tmp_test_formatter.php',
    __DIR__ . '/tmp_simple_payload.json',
    __DIR__ . '/tmp_query.json',
    dirname(__DIR__) . '/tmp_dump_timage.php',
    dirname(__DIR__) . '/tmp_db_check.php',
    dirname(__DIR__) . '/tmp_analyze_payload.json',
];
$result = [];
foreach($files as $f){
    if(file_exists($f)){
        $ok = @unlink($f);
        $result[$f] = $ok ? 'deleted' : 'failed';
    } else {
        $result[$f] = 'not found';
    }
}
echo json_encode($result, JSON_PRETTY_PRINT);

?>