<?php
/**
 * Test script to verify CLIP embedding generation during image upload
 * Usage: php test_embedding_upload.php <image_path> <property_id>
 */

// Get command line arguments
$imagePath = $argv[1] ?? null;
$propertyId = $argv[2] ?? 3;

if (!$imagePath || !file_exists($imagePath)) {
    echo "Usage: php test_embedding_upload.php <image_path> <property_id>\n";
    echo "Error: Image file not found or not specified\n";
    exit(1);
}

// Read image and encode as base64
$imageData = file_get_contents($imagePath);
$base64Image = base64_encode($imageData);

// Prepare API request
$apiUrl = 'http://localhost/internship/pmg_crm_stage/public/api/image_ai.php?action=mobile_analyze';

$postData = json_encode([
    'property_id' => $propertyId,
    'image_base64' => $base64Image,
    'filename' => basename($imagePath),
    'api_key' => 'local-test-key-12345'
]);

// Initialize cURL
$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($postData)
]);

echo "Testing CLIP embedding generation...\n";
echo "Image: " . basename($imagePath) . "\n";
echo "Property ID: $propertyId\n";
echo "Sending request to API...\n\n";

// Execute request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Status: $httpCode\n";
echo "Response:\n";
echo str_repeat('=', 80) . "\n";

// Pretty print JSON response
$jsonResponse = json_decode($response, true);
if ($jsonResponse) {
    $status = $jsonResponse['status'] ?? 'unknown';
    echo "Status: " . ($status === 'success' ? 'SUCCESS' : 'FAILED') . "\n";
    
    if (isset($jsonResponse['error'])) {
        echo "Error: " . $jsonResponse['error'] . "\n";
    }
    
    if (isset($jsonResponse['analyses']) && is_array($jsonResponse['analyses'])) {
        echo "\nAnalyses received:\n";
        
        foreach ($jsonResponse['analyses'] as $idx => $analysis) {
            echo "\n--- Image " . ($idx + 1) . " ---\n";
            echo "Filename: " . ($analysis['filename'] ?? 'unknown') . "\n";
            
            // Check for embedding in analysis
            if (isset($analysis['analysis']['embedding'])) {
                $embedding = $analysis['analysis']['embedding'];
                $embeddingCount = is_array($embedding) ? count($embedding) : 0;
                echo "  ✓ Embedding: Generated ($embeddingCount dimensions)\n";
                
                if ($embeddingCount > 0) {
                    echo "    First 5 values: ";
                    echo implode(', ', array_slice($embedding, 0, 5)) . "\n";
                }
            } else {
                echo "  ✗ Embedding: NOT FOUND\n";
            }
            
            // Check for features
            if (isset($analysis['analysis']['structured'])) {
                echo "  ✓ Features: Generated\n";
            }
            
            // Check for stored info
            if (isset($analysis['stored']['iPPicID'])) {
                echo "  ✓ Picture ID: " . $analysis['stored']['iPPicID'] . "\n";
            }
        }
    }
    
    echo "\nFull response:\n";
    echo json_encode($jsonResponse, JSON_PRETTY_PRINT) . "\n";
} else {
    echo $response . "\n";
}

echo str_repeat('=', 80) . "\n";
