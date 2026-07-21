<?php
require_once './includes/common.php';

$client_id = '1095758781854-5rcalckll7qmmmi3f4cmjm29o8su9qtf.apps.googleusercontent.com';
$redirect_uri = SITE_ADDRESS . 'oauth2callback.php';

$params = [
    'client_id' => $client_id,
    'redirect_uri' => $redirect_uri,
    'response_type' => 'code',
    'scope' => 'https://www.googleapis.com/auth/calendar',
    'access_type' => 'offline',
    'prompt' => 'consent' // ensure refresh_token is always returned
];

// Set the user being authorized
$target_uid = isset($_GET['uid']) ? (int)$_GET['uid'] : $sess_user_id;
$_SESSION['target_uid'] = $target_uid;

// Optional: where to go after authorization
if (isset($_GET['redirect'])) {
    $_SESSION['redirect_param'] = $_GET['redirect'];
}

$auth_url = 'https://accounts.google.com/o/oauth2/auth?' . http_build_query($params);
header('Location: ' . $auth_url);
exit;
