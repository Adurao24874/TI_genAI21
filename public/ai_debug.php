<?php
// Debug helper: check accessibility and file upload behavior
// REMOVE THIS FILE AFTER TESTING
require_once __DIR__ . '/includes/common.php';
header('Content-Type: text/plain; charset=utf-8');

echo "AI Debug Page - check server routing and upload settings\n";
echo "-----------------------------------------------\n";

echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? '') . "\n";
echo "DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? '') . "\n";

echo "\nPHP Upload settings:\n";
echo "file_uploads: " . ini_get('file_uploads') . "\n";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "\n";
echo "post_max_size: " . ini_get('post_max_size') . "\n";
echo "max_file_uploads: " . ini_get('max_file_uploads') . "\n";

// Extra debug: temporary upload directory and its permissions
$uploadTmp = ini_get('upload_tmp_dir') ? ini_get('upload_tmp_dir') : sys_get_temp_dir();
echo "upload_tmp_dir (ini): " . (ini_get('upload_tmp_dir') ?: '(not set)') . "\n";
echo "sys_get_temp_dir(): " . sys_get_temp_dir() . "\n";
echo "Effective upload tmp dir: " . $uploadTmp . "\n";
echo "upload_tmp_dir exists: " . (is_dir($uploadTmp) ? 'yes' : 'no') . "\n";
echo "upload_tmp_dir writable: " . (is_writable($uploadTmp) ? 'yes' : 'no') . "\n";

echo "\nENV IMAGE_API_KEY present: " . (getenv('IMAGE_API_KEY') ? 'yes' : 'no') . "\n";
echo "_ENV IMAGE_API_KEY present: " . (isset($_ENV['IMAGE_API_KEY']) ? 'yes' : 'no') . "\n";

echo "\nTo test file upload, use the HTML form below or POST to this URL with multipart/form-data (field name 'image').\n";

echo "\n== Current request method: " . ($_SERVER['REQUEST_METHOD'] ?? '') . " ==\n\n";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "\n--- POST payload (summary) ---\n";
    echo "count(\$_POST)=" . count($_POST) . "\n";
    echo "count(\$_FILES)=" . count($_FILES) . "\n";
    echo "\n\$_POST: \n"; var_export(array_keys($_POST)); echo "\n";
    echo "\n\$_FILES: \n"; var_export($_FILES); echo "\n";
    if (isset($_FILES['image']['tmp_name']) && $_FILES['image']['tmp_name']) {
        echo "\nTmp file exists: " . (file_exists($_FILES['image']['tmp_name']) ? 'yes' : 'no') . "\n";
        echo "Uploaded filename: " . ($_FILES['image']['name'] ?? '') . "\n";
        echo "Uploaded size: " . ($_FILES['image']['size'] ?? '') . "\n";
    }
}

// Simple HTML form for manual testing (also works if accessed via browser)
echo "\n\n--- Simple test form ---\n";
echo '<form method="post" enctype="multipart/form-data">';
echo '<input type="file" name="image"> <input type="submit" value="Upload Test">';
echo '</form>';

?>