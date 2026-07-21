<?php
// Quick test: insert an inspection_pics row with plain multiline tImage_features
// and print the stored value to verify formatting.


// Show errors for debugging
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/common.php';

global $CON;
if(!isset($CON) || !$CON){
    echo "DB connection not available.\n";
    exit(1);
}

$propertyId = 15; // test property
$filename = 'test_plain_insert.jpg';

// Craft a simple analysis array
$analysis = [
    'room_type' => 'interior',
    'walls' => 'painted drywall',
    'features' => ['balcony','open plan layout'],
    'objects_detected' => ['sofa','coffee table']
];

// Build a plain multiline feature block (simple builder matching desired style)
$lines = [];
if(!empty($analysis['room_type'])) $lines[] = 'ROOM TYPE: ' . $analysis['room_type'];
if(!empty($analysis['walls'])) $lines[] = 'WALLS: ' . $analysis['walls'];
if(!empty($analysis['features']) && is_array($analysis['features'])){
    $lines[] = 'FEATURES DETECTED:';
    foreach($analysis['features'] as $it) $lines[] = '- ' . $it;
}
if(!empty($analysis['objects_detected']) && is_array($analysis['objects_detected'])){
    $lines[] = 'OBJECTS/FURNITURE:';
    foreach($analysis['objects_detected'] as $it) $lines[] = '- ' . $it;
}

$plain = implode("\n", $lines);

// Insert into inspection_pics using available columns
$tbl = 'inspection_pics';
$safe_plain = mysqli_real_escape_string($CON, $plain);
$safe_fname = mysqli_real_escape_string($CON, $filename);
$sql = "INSERT INTO $tbl (iPropertyID,vName,vPic,iRank,cStatus,tImage_features,dAnalysis_date) VALUES (" . intval($propertyId) . ", '" . $safe_fname . "', '" . $safe_fname . "', 0, 'A', '" . $safe_plain . "', NOW())";


// Execute and debug
echo "SQL: $sql\n";
$ok = mysqli_query($CON, $sql);
if(!$ok){
    echo "Insert failed: " . mysqli_error($CON) . "\n";
    exit(1);
}

$id = intval(mysqli_insert_id($CON));
echo "Inserted iPicID=$id\n";

$rs = mysqli_query($CON, "SELECT iPicID, iPropertyID, vPic, tImage_features FROM $tbl WHERE iPicID=$id LIMIT 1");
if($rs && $row = mysqli_fetch_assoc($rs)){
    echo "Stored tImage_features:\n";
    echo $row['tImage_features'] . "\n";
} else {
    echo "Failed to fetch inserted row.\n";
}

// Done
?>
