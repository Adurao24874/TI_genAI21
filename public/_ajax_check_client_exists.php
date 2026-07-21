<?php
$NO_PRELOAD = 1;
require_once('./includes/common.php');

$rawData = file_get_contents("php://input");
$data = json_decode($rawData, true);

$email = db_input2($data['email'] ?? '');
$mobile = db_input2($data['mobile'] ?? '');

$exists = false;

if ($email || $mobile) {
    $where = [];
    if ($email) $where[] = "vEmail = '$email'";
    if ($mobile) $where[] = "vMobile = '$mobile'";
    $condition = implode(" OR ", $where);

    $checkQuery = "SELECT iClientID FROM client WHERE $condition LIMIT 1";
    $result = sql_query($checkQuery);

    if (sql_num_rows($result) > 0) {
        $exists = true;
    }
}

echo json_encode(['exists' => $exists]);
?>
