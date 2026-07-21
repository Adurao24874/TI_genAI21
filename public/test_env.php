<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
$path = realpath(__DIR__ . '/../credentials.env');
echo "Realpath: $path\n";
$result = @parse_ini_file($path);
if ($result === false) {
    echo "parse_ini_file returned false\n";
    $contents = file_get_contents($path);
    echo "CONTENTS:\n" . htmlspecialchars($contents);
} else {
    echo "Parsed ok\n";
    echo '<pre>' . var_export($result, true) . '</pre>';
}
?>