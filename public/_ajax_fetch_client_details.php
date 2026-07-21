<?php
$NO_PRELOAD = 1;
require_once('./includes/common.php');

// Get client ID from request
$clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

// Initialize response
$response = [];

if ($clientId > 0) {
    // Execute query using sql_query() and sanitize input using intval
   // $result = sql_query("SELECT vMobile, vEmail FROM client WHERE iClientID = $clientId");
   $result = sql_query("SELECT vMobile AS mobile, vEmail AS email FROM client WHERE iClientID = $clientId LIMIT 1");


    if ($result && $result->num_rows > 0) {
        $response = $result->fetch_assoc();
    }
}

// Return JSON response
echo json_encode($response);
?>
