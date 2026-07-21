<?php
require_once('./includes/common.php');
require 'includes/libs/vendor/autoload.php';
// echo "hello";
// exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['token'])) {
        throw new Exception('Token not provided');
    }

    $id_token = $data['token'];

    // Initialize Google client
    $client = new Google_Client();
    $client->setClientId('1095758781854-5rcalckll7qmmmi3f4cmjm29o8su9qtf.apps.googleusercontent.com');

    // Verify token
    $payload = $client->verifyIdToken($id_token);
    if (!$payload) {
        throw new Exception('Invalid Google token');
    }

    // Ensure required claims
    $required_claims = ['email', 'exp', 'name', 'sub'];
    foreach ($required_claims as $claim) {
        if (!isset($payload[$claim])) {
            throw new Exception('Invalid token structure');
        }
    }

    $email = $payload['email'];
    $expiry = date('Y-m-d H:i:s', $payload['exp']);
    $google_id = $payload['sub'];

    // Check user
    $q = "SELECT iUID, vName, cCode, vPic, iLevel, vGoogleToken, dtTokenExpiry 
          FROM gen_user 
          WHERE (vEmailID = '".db_input($email)."' OR vGoogleId = '".db_input($google_id)."')
          AND iLevel < $USER_LEVEL_STAFF AND cStatus='A'";
    $r = sql_query($q, 'GOOGLE_AUTH.1');

    if (!sql_num_rows($r)) {
        throw new Exception('Your Google account is not authorized to access this system');
    }

    list($u_id, $u_name, $u_code, $u_pic, $u_level, $existing_token, $existing_expiry) = sql_fetch_row($r);

    // Save or update token
    $update_q = "UPDATE gen_user SET 
                vEmailID = COALESCE(vEmailID, '".db_input($email)."'),
                vGoogleId = COALESCE(vGoogleId, '".db_input($google_id)."'),
                vGoogleToken = '".db_input($id_token)."',
                dtTokenExpiry = '".db_input($expiry)."',
                dtLastUpdated = NOW()
                WHERE iUID = $u_id";
    sql_query($update_q, 'GOOGLE_AUTH.2');

    // Start session
    session_destroy();
    session_start();
    session_regenerate_id();
    $_SESSION[PROJ_SESSION_ID] = new userdat;

    $_SESSION[PROJ_SESSION_ID]->log_time = NOW2;    
    $_SESSION[PROJ_SESSION_ID]->log_stat = "A";    
    $_SESSION[PROJ_SESSION_ID]->user_id = $u_id;    
    $_SESSION[PROJ_SESSION_ID]->user_name = $u_name;    
    $_SESSION[PROJ_SESSION_ID]->user_code = $u_code;
    $_SESSION[PROJ_SESSION_ID]->user_level = $u_level;
    $_SESSION[PROJ_SESSION_ID]->sess = session_id();
    $_SESSION[PROJ_SESSION_ID]->rmadr = $_SERVER['REMOTE_ADDR'];
    $_SESSION[PROJ_SESSION_ID]->lhs_menu = true;

    // Update last login
    sql_query("UPDATE gen_user SET dtLastLogin = NOW() WHERE iUID = $u_id", 'GOOGLE_AUTH.3');

    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $u_id,
            'name' => $u_name,
            'email' => $email
        ]
    ]);
    exit;

} catch (Exception $e) {
    error_log('Google Auth Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}
