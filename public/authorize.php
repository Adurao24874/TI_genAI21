<?php
//define('SITE_ADDRESS', 'http://localhost/property_mgmt_grp/public/'); // Update this to your actual site address
require_once('./includes/common.php');
$client_id = '1095758781854-5rcalckll7qmmmi3f4cmjm29o8su9qtf.apps.googleusercontent.com';
$redirect_uri = urlencode(SITE_ADDRESS. 'oauth2callback.php');
$scope = 'https://www.googleapis.com/auth/calendar.events';

$auth_url = "https://accounts.google.com/o/oauth2/v2/auth?response_type=code&client_id={$client_id}&redirect_uri={$redirect_uri}&scope={$scope}&access_type=offline&prompt=consent";

header('Location: ' . $auth_url);
exit;
