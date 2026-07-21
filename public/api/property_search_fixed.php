<?php
/**
 * Natural Language Property Search API
 * Uses CLIP embeddings and cosine similarity to find properties matching user queries
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Handle input
$input = json_decode(file_get_contents('php://input'), true);
$query = $input['query'] ?? $_GET['query'] ?? $_POST['query'] ?? '';
$limit = intval($input['limit'] ?? $_GET['limit'] ?? $_POST['limit'] ?? 10);

if (empty($query)) {
    http_response_code(400);
    echo json_encode(['error' => 'Query parameter is required']);
    exit;
}

/**
 * Generate CLIP text embedding for search query
 */
function generateQueryEmbedding($query) {
    $pythonScript = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'compute_clip_text_embedding.py';
    
    $descriptorspec = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w')
    );
    
    $process = proc_open("python \"$pythonScript\"", $descriptorspec, $pipes);
    
    if (is_resource($process)) {
        fwrite($pipes[0], $query);
        fclose($pipes[0]);
        
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        
        $return_value = proc_close($process);
        
        if ($return_value === 0 && !empty($output)) {
            $result = json_decode($output, true);
            return $result['embedding'] ?? null;
        } else {
            error_log("CLIP embedding error: $error");
            return null;
        }
    }
    
    return null;
}

/**
 * Calculate cosine similarity between two vectors
 */
function cosineSimilarity($vectorA, $vectorB) {
    if (count($vectorA) !== count($vectorB)) {
        return 0;
    }
    
    $dotProduct = 0;
    $normA = 0;
    $normB = 0;
    
    for ($i = 0; $i < count($vectorA); $i++) {
        $dotProduct += $vectorA[$i] * $vectorB[$i];
        $normA += $vectorA[$i] * $vectorA[$i];
        $normB += $vectorB[$i] * $vectorB[$i];
    }
    
    if ($normA == 0 || $normB == 0) {
        return 0;
    }
    
    return $dotProduct / (sqrt($normA) * sqrt($normB));
}

// Generate embedding for search query
$queryEmbedding = generateQueryEmbedding($query);

if (!$queryEmbedding) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to generate query embedding']);
    exit;
}

// Search for similar properties
$conn = new mysqli('localhost', 'root', '', 'pmg');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Get all images with embeddings and their property info
$sql = "SELECT 
    ip.iPicID,
    ip.iPropertyID,
    ip.vName as image_name,
    ip.bImage_embedding,
    ip.tImage_features
FROM inspection_pics ip
WHERE ip.bImage_embedding IS NOT NULL
ORDER BY ip.iPropertyID, ip.iPicID";

$result = $conn->query($sql);
$similarities = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $imageEmbedding = json_decode($row['bImage_embedding'], true);
        
        if ($imageEmbedding) {
            $similarity = cosineSimilarity($queryEmbedding, $imageEmbedding);
            
            $similarities[] = [
                'property_id' => $row['iPropertyID'],
                'image_id' => $row['iPicID'],
                'image_name' => $row['image_name'],
                'similarity' => $similarity,
                'image_features' => $row['tImage_features']
            ];
        }
    }
}

// Sort by similarity (highest first) and group by property
usort($similarities, function($a, $b) {
    return $b['similarity'] <=> $a['similarity'];
});

// Group by property and get best match per property
$propertyMatches = [];
foreach ($similarities as $match) {
    $propId = $match['property_id'];
    if (!isset($propertyMatches[$propId]) || $match['similarity'] > $propertyMatches[$propId]['similarity']) {
        $propertyMatches[$propId] = $match;
    }
}

// Get top N properties
$topProperties = array_slice(array_values($propertyMatches), 0, $limit);

// Add additional info and format results
foreach ($topProperties as &$property) {
    $property['image_url'] = '/internship/pmg_crm_stage/public/uploads/inspection_images/' . $property['image_name'];
    $property['similarity_percentage'] = round($property['similarity'] * 100, 2);
    $property['address'] = 'Address not available';
    $property['city'] = '';
    $property['state'] = '';
    $property['price'] = null;
    $property['description'] = '';
}

$conn->close();

// Return results
echo json_encode([
    'query' => $query,
    'total_results' => count($topProperties),
    'properties' => $topProperties
], JSON_PRETTY_PRINT);
?>
