<?php
// Quick test to check if Python path is working now
echo "Testing Python script path...\n";

// Test the path that was failing
$scriptPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'compute_clip_text_embedding.py';
echo "Script path: $scriptPath\n";
echo "File exists: " . (file_exists($scriptPath) ? 'YES' : 'NO') . "\n";

// Test the working path
$correctPath = 'c:/xampp/htdocs/internship/pmg_crm_stage/compute_clip_text_embedding.py';
echo "Correct path: $correctPath\n";
echo "File exists: " . (file_exists($correctPath) ? 'YES' : 'NO') . "\n";

// Test a simple API call to see if embedding now works
echo "\nTesting small image upload...\n";

// Make a simple API request
$postData = [
    'action' => 'mobile_analyze',
    'property_id' => 15,
    'api_key' => 'local-test-key-12345',
    'image_data' => base64_encode('dummy_small_image_data_for_path_test')
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost/internship/pmg_crm_stage/public/api/image_ai.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-API-Key: local-test-key-12345']);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
// Ensure we have local helper if not already defined
if (!function_exists('safeCurlClose')) {
    function safeCurlClose(&$ch) {
        if (!$ch) return;
        // @noinspection PhpDeprecationInspection
        curl_close($ch);
        $ch = null;
    }
}

safeCurlClose($ch);

echo "HTTP Code: $httpCode\n";
echo "Response: " . substr($response, 0, 200) . "...\n";
?>
