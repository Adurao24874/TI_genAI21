<?php
$NO_PRELOAD = 1;
require_once('./includes/common.php');

$leadId = db_input($_POST['leadId']);
$taskId = db_input($_POST['taskId']);
$propertyIds = $_POST['propertyIds']; // array of property IDs

$response = [];

foreach ($propertyIds as $pid) {
    $pid = db_input($pid);
    $q = "SELECT COUNT(*) FROM lead_dat 
          WHERE iLeadID = $leadId AND iPropertyID = $pid AND iTaskID = $taskId AND cStatus != 'D'";
    $r = sql_query($q, 'CHECK_DUPLICATE_TASK');
    list($count) = sql_fetch_row($r);
    if ($count > 0) {
        $response[] = $pid;
    }
}

echo json_encode($response);