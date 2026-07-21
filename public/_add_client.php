<?php
$NO_PRELOAD=1;
require_once('./includes/common.php');
// echo "1";
//     exit;
$TODAY=TODAY;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $txtname = db_input2($_POST['clientName']);
    $txtlocation = db_input2($_POST['clientCity']);

    $txtclientid = NextID("iClientID", "client");
    $txtcode = GetUniqueCode($txtclientid, $txtname, 'iClientID', 'cCode', 'client');

    $query = "INSERT INTO client (iClientID, cCode, vName, vLocation,dReg, cStatus) 
              VALUES ($txtclientid, '$txtcode', '$txtname', '$txtlocation', '$TODAY','A')";
      
    $r = sql_query($query);

    if ($r) {
        echo json_encode(['status' => 'success', 'client_id' => $txtclientid]);
    } else {
        echo json_encode(['status' => 'error']);
    }
}
?>
