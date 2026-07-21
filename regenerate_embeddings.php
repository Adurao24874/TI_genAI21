<?php
/**
 * Batch regenerate CLIP embeddings for existing images
 * This script processes inspection_pics records that are missing embeddings
 * 
 * Usage: php regenerate_embeddings.php [limit] [start_id]
 * Example: php regenerate_embeddings.php 10 100
 */

require_once 'public/api/image_ai.php';

// Get command line arguments
$limit = isset($argv[1]) ? intval($argv[1]) : 10;
$startId = isset($argv[2]) ? intval($argv[2]) : 0;

echo "=================================================================\n";
echo "CLIP Embedding Regeneration Script\n";
echo "=================================================================\n";
echo "Limit: $limit records\n";
echo "Start ID: $startId\n";
echo "=================================================================\n\n";

// Query images without embeddings
$query = "SELECT iPicID, iPropertyID, vPic, vName 
          FROM inspection_pics 
          WHERE bImage_embedding IS NULL 
          AND iPicID >= $startId
          ORDER BY iPicID ASC 
          LIMIT $limit";

$result = $db->query($query);
$images = $result->fetchAll(PDO::FETCH_ASSOC);

if (empty($images)) {
    echo "No images found without embeddings.\n";
    exit(0);
}

echo "Found " . count($images) . " images to process\n\n";

$successCount = 0;
$failCount = 0;
$startTime = time();

foreach ($images as $idx => $img) {
    $num = $idx + 1;
    $picId = $img['iPicID'];
    $filename = $img['vName'] ?: $img['vPic'];
    
    echo "[$num/" . count($images) . "] Processing iPicID $picId: $filename\n";
    
    // Construct full path
    $imagePath = INSPECTION_IMAGE_PATH . $filename;
    
    // Check if file exists
    if (!file_exists($imagePath)) {
        echo "  ✗ File not found: $imagePath\n";
        $failCount++;
        continue;
    }
    
    // Generate embedding
    echo "  → Generating CLIP embedding...\n";
    $embeddingResult = generate_clip_embedding($imagePath);
    
    if (!$embeddingResult || !isset($embeddingResult['embedding'])) {
        echo "  ✗ Failed to generate embedding\n";
        $failCount++;
        continue;
    }
    
    $embedding = $embeddingResult['embedding'];
    $embeddingJson = json_encode($embedding);
    $embeddingSize = strlen($embeddingJson);
    
    echo "  → Embedding generated: " . count($embedding) . " dimensions ($embeddingSize bytes)\n";
    
    // Update database
    $updateQuery = "UPDATE inspection_pics 
                    SET bImage_embedding = :embedding,
                        dAnalysis_date = NOW()
                    WHERE iPicID = :pic_id";
    
    $stmt = $db->prepare($updateQuery);
    $success = $stmt->execute([
        ':embedding' => $embeddingJson,
        ':pic_id' => $picId
    ]);
    
    if ($success) {
        echo "  ✓ Database updated successfully\n";
        $successCount++;
    } else {
        echo "  ✗ Failed to update database\n";
        $failCount++;
    }
    
    echo "\n";
    
    // Small delay to avoid overloading
    usleep(100000); // 0.1 second
}

$endTime = time();
$duration = $endTime - $startTime;

echo "=================================================================\n";
echo "Processing Complete\n";
echo "=================================================================\n";
echo "Total processed: " . count($images) . "\n";
echo "Successful: $successCount\n";
echo "Failed: $failCount\n";
echo "Duration: {$duration}s (" . round($duration / 60, 2) . " minutes)\n";
echo "Average: " . ($successCount > 0 ? round($duration / $successCount, 2) : 0) . "s per image\n";
echo "=================================================================\n";

// Show next batch info if there might be more
if (count($images) == $limit) {
    $nextStartId = $images[count($images) - 1]['iPicID'] + 1;
    echo "\nTo process next batch, run:\n";
    echo "php regenerate_embeddings.php $limit $nextStartId\n";
}
