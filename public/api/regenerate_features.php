<?php
// Regenerate analysis for existing images with NULL tImage_features

// Load credentials and database connection (same as debug_db.php)
function load_credentials() {
    $envPath = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'credentials.env';
    $config = [];
    
    if (is_file($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(ltrim($line), '#') === 0) continue;
            if (!str_contains($line, '=')) continue;
            list($key, $value) = array_map('trim', explode('=', $line, 2));
            if ($key === '') continue;
            $config[$key] = trim($value, "\"' ");
        }
    }
    
    return $config;
}

function get_db_connection() {
    $config = load_credentials();
    
    $host = $config['DB_HOST'] ?? 'localhost';
    $username = $config['DB_USERNAME'] ?? 'root';
    $password = $config['DB_PASSWORD'] ?? '';
    $database = $config['DB_NAME'] ?? 'pmg';
    
    $connection = new mysqli($host, $username, $password, $database);
    
    if ($connection->connect_error) {
        throw new Exception("Database connection failed: " . $connection->connect_error);
    }
    
    return $connection;
}

// Include the image_ai.php functions
require_once 'image_ai.php';

try {
    $db = get_db_connection();
    echo "Database connected successfully\n";
    
    // Find records with NULL tImage_features but existing images
    $result = $db->query("SELECT iPicID, iPropertyID, vPic FROM inspection_pics WHERE tImage_features IS NULL AND vPic IS NOT NULL");
    
    echo "Query executed. Rows found: " . ($result ? $result->num_rows : 0) . "\n";
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "Processing: Property " . $row['iPropertyID'] . ", Image: " . $row['vPic'] . "\n";
            
            // Find the image file
            $imagePath = "C:\\xampp\\htdocs\\internship\\pmg_crm_stage\\public\\uploads\\inspection_images\\" . $row['vPic'];
            
            if (file_exists($imagePath)) {
                echo "Image found: $imagePath\n";
                
                // Call the analysis function
                $analysis = handle_analyze_simple($row['iPropertyID'], $imagePath);
                
                if ($analysis && isset($analysis['status']) && $analysis['status'] === 'success') {
                    // Convert to JSON
                    $analysisJson = json_encode($analysis, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
                    
                    // Update the database record
                    $updateSql = "UPDATE inspection_pics SET tImage_features = ? WHERE iPicID = ?";
                    $stmt = $db->prepare($updateSql);
                    $stmt->bind_param('si', $analysisJson, $row['iPicID']);
                    
                    if ($stmt->execute()) {
                        echo "✅ Successfully updated analysis for " . $row['vPic'] . "\n";
                        // enqueue embedding job to filesystem (non-blocking) - no DB schema changes
                        try {
                            $queueDir = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'embed_queue';
                            if (!is_dir($queueDir)) {
                                mkdir($queueDir, 0775, true);
                            }

                            $job = [
                                'iPicID' => intval($row['iPicID']),
                                'image_path' => $imagePath,
                                'analysis' => json_decode($analysisJson, true),
                                'created_at' => date('c')
                            ];

                            // unique filename: timestamp_pid_rand
                            $fname = sprintf('%s_job_%d_%s.json', date('YmdHis'), intval($row['iPicID']), bin2hex(random_bytes(4)));
                            $fpath = $queueDir . DIRECTORY_SEPARATOR . $fname;
                            file_put_contents($fpath, json_encode($job, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));

                            echo "⏳ Enqueued embedding job to $fpath\n";
                        } catch (Exception $e) {
                            echo "⚠️ Failed to enqueue embedding job: " . $e->getMessage() . "\n";
                        }
                    } else {
                        echo "❌ Failed to update database for " . $row['vPic'] . ": " . $stmt->error . "\n";
                    }
                    
                    $stmt->close();
                } else {
                    echo "❌ Analysis failed for " . $row['vPic'] . ": " . ($analysis['error'] ?? 'Unknown error') . "\n";
                }
            } else {
                echo "❌ Image file not found: $imagePath\n";
            }
            
            echo "---\n";
        }
    } else {
        echo "No records found with NULL tImage_features\n";
    }
    
    $db->close();
    echo "Done!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
