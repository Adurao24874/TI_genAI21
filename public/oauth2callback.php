<?php
require_once './includes/common.php';

$client_id = 'YOUR_GOOGLE_OAUTH_CLIENT_ID';
$client_secret = 'YOUR_GOOGLE_OAUTH_CLIENT_SECRET';
$redirect_uri = SITE_ADDRESS . 'oauth2callback.php';

if (!isset($_GET['code'])) {
    die("Authorization code not received.");
}

// Step 1: Exchange code for tokens
$fields = [
    'code' => $_GET['code'],
    'client_id' => $client_id,
    'client_secret' => $client_secret,
    'redirect_uri' => $redirect_uri,
    'grant_type' => 'authorization_code'
];

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$data = json_decode($response, true);
curl_close($ch);

// Step 2: Store tokens in gen_user
$user_id = isset($_SESSION['target_uid']) ? (int)$_SESSION['target_uid'] : $sess_user_id;

if (!empty($data['access_token']) && !empty($data['refresh_token'])) {
    $access_token = db_input($data['access_token']);
    $refresh_token = db_input($data['refresh_token']);
    $expiry_at = date('Y-m-d H:i:s', time() + intval($data['expires_in']));

    sql_query("UPDATE gen_user SET vGoogleToken = '$access_token', dtTokenExpiry = '$expiry_at',
        vGoogleRefreshToken = '$refresh_token', dtLastUpdated = NOW()
        WHERE iUID = $user_id", 'OAUTH_CALLBACK');
} else {
    // Token retrieval failed
    $_SESSION[PROJ_SESSION_ID]->error_info = "Authorization failed. Please try again.";
}

// Step 3: Redirect back
$redirect_url = isset($_SESSION['redirect_param']) ? $_SESSION['redirect_param'] : 'home.php';
unset($_SESSION['redirect_param'], $_SESSION['target_uid']);
header("Location: $redirect_url");
exit;
