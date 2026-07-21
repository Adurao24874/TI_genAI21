<?php
$NO_PRELOAD = 1;
require_once('./includes/common.php');

$term = $_POST['q'] ?? '';

$sql = "SELECT iPropertyID as id, CONCAT(cCode, ' - ', vLocation) as text FROM property WHERE cCode LIKE '%$term%' ORDER BY cCode LIMIT 20";
$res = sql_query($sql);

$data = [];
while ($row = sql_fetch_array($res)) {
    $data[] = ['id' => $row['id'], 'text' => $row['text']];
}
// DFA( $data);
// exit;
echo json_encode($data);


?>