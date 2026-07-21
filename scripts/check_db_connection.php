<?php
// Quick DB connection check script for pmg_crm_stage
// Usage: php scripts/check_db_connection.php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'pmg';

// Print environment info
$info = [
    'php_version' => PHP_VERSION,
    'mysqli_client_version' => mysqli_get_client_version(),
    'script' => __FILE__
];

$mysqli = @new mysqli($host, $user, $pass, $db);

if ($mysqli->connect_errno) {
    $info['status'] = 'error';
    $info['error'] = $mysqli->connect_error;
    $info['errno'] = $mysqli->connect_errno;
    echo json_encode($info, JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}

// Run a simple test query
if ($result = $mysqli->query('SELECT 1 as ok')) {
    $row = $result->fetch_assoc();
    $info['status'] = 'ok';
    $info['query_result'] = $row;
    $result->free();
    echo json_encode($info, JSON_PRETTY_PRINT) . PHP_EOL;
    $mysqli->close();
    exit(0);
} else {
    $info['status'] = 'error';
    $info['error'] = $mysqli->error;
    echo json_encode($info, JSON_PRETTY_PRINT) . PHP_EOL;
    $mysqli->close();
    exit(2);
}
