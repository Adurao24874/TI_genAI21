<?php
$NO_PRELOAD = 1;
require_once('./includes/common.php');

$TODAY = TODAY;

$rawData = file_get_contents("php://input");
$data = json_decode($rawData, true); // correctly decoding JSON

// Safely extract data from the JSON payload
$txtname = db_input2($data['client_name'] ?? '');
$txtemail = db_input2($data['client_email'] ?? '');
$txtmobile = db_input2($data['client_mobile'] ?? '');
$txtlocation = db_input2($data['client_location'] ?? '');
$txtnote = db_input2($data['note'] ?? '');

// Generate ID and code
$txtclientid = NextID("iClientID", "client");
$txtcode = GetUniqueCode($txtclientid, $txtname, 'iClientID', 'cCode', 'client');

// Prepare and execute the query
$query = "INSERT INTO client (iClientID, cCode, vName, vEmail, vMobile, vLocation,iLSID,vNote,dReg, cStatus) 
          VALUES ($txtclientid, '$txtcode', '$txtname', '$txtemail', '$txtmobile', '$txtlocation',1,'$txtnote', '$TODAY', 'A')";

$r = sql_query($query);

if ($r) {
    echo json_encode(['status' => 'success', 'client_id' => $txtclientid]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database insert failed']);
}
?>
