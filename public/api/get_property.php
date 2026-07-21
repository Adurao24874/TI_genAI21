<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Basic validation
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    echo json_encode(['success' => false, 'error' => 'Invalid property id']);
    exit;
}

// Load DB credentials from credentials.env (same approach as chatbot_api.php)
$credentialsPath = dirname(dirname(__DIR__)) . '/credentials.env';
if (file_exists($credentialsPath)) {
    $lines = file($credentialsPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), ';') === 0) continue; // Skip comments
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, "'\"\r\n");
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'pmg';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT iPropertyID AS property_id, cCode AS property_code, vLocation AS location, iPriceListed AS price, vLayout AS layout, vOverview AS overview, vAmenities AS amenities, iArea AS plot_area_sqm, iAreaBuiltUp AS built_up_area_sqm FROM property WHERE iPropertyID = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $prop = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prop) {
        echo json_encode(['success' => false, 'error' => 'Property not found']);
        exit;
    }

    // Get primary image
    $stmt2 = $pdo->prepare("SELECT vPic AS pic FROM property_pics WHERE iPropertyID = :id AND iRank = 1 LIMIT 1");
    $stmt2->execute([':id' => $id]);
    $picRow = $stmt2->fetch(PDO::FETCH_ASSOC);

    $thumbnail = $picRow && !empty($picRow['pic']) ? $picRow['pic'] : 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1200&h=800&fit=crop';

    // Format response
    $response = [
        'success' => true,
        'data' => [
            'property_id' => intval($prop['property_id']),
            'property_code' => $prop['property_code'],
            'location' => $prop['location'],
            'price' => $prop['price'] !== null ? floatval($prop['price']) : null,
            'price_formatted' => $prop['price'] !== null ? '₹' . number_format(floatval($prop['price']), 2) . ' Cr' : 'Price on request',
            'layout' => $prop['layout'],
            'overview' => $prop['overview'],
            'amenities' => $prop['amenities'],
            'plot_area_sqm' => $prop['plot_area_sqm'],
            'built_up_area_sqm' => $prop['built_up_area_sqm'],
            'thumbnail' => $thumbnail
        ]
    ];

    echo json_encode($response);
    exit;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Unexpected error']);
    exit;
}
