<?php
/**
 * Detailed Embedding Analysis
 */

header('Content-Type: application/json');

try {
    // Database connection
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
    
    $connection = new mysqli(
        $config['DB_HOST'] ?? 'localhost',
        $config['DB_USERNAME'] ?? 'root',
        $config['DB_PASSWORD'] ?? '',
        $config['DB_NAME'] ?? 'pmg'
    );
    
    // Get one sample embedding and decode it fully
    $result = $connection->query("SELECT bImage_embedding FROM inspection_pics WHERE bImage_embedding IS NOT NULL LIMIT 1");
    $row = $result->fetch_assoc();
    $embedding_raw = $row['bImage_embedding'];
    
    // Prefer plain JSON text in bImage_embedding
    $json_data = @json_decode($embedding_raw, true);
    if (!is_array($json_data)) {
        // Fallback to legacy base64-encoded JSON
        $decoded = @base64_decode($embedding_raw);
        $json_data = $decoded !== false ? @json_decode($decoded, true) : null;
    }
    
    echo json_encode([
        'status' => 'success',
        'raw_length' => strlen($embedding_raw),
        'decoded_length' => strlen($decoded),
        'decoded_content' => $decoded,
        'json_parsed' => $json_data,
        'is_array' => is_array($json_data),
        'array_size' => is_array($json_data) ? count($json_data) : 0,
        'first_10_elements' => is_array($json_data) ? array_slice($json_data, 0, 10) : null
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
