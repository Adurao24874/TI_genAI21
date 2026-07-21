<?php
// Direct DB test: avoid project includes to bypass environment checks
// Inserts a row with plain multiline tImage_features and prints stored value

$mysqli = new mysqli('localhost','root','','pmg');
if($mysqli->connect_error){ echo "DB connect failed: " . $mysqli->connect_error . "\n"; exit(1); }

$propertyId = 15;
$filename = 'test_direct_insert.jpg';

$analysis = [
    'room_type' => 'interior',
    'walls' => 'painted drywall',
    'features' => ['balcony','open plan layout'],
    'objects_detected' => ['sofa','coffee table']
];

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

$plain = $mysqli->real_escape_string(implode("\n", $lines));
$safe_fname = $mysqli->real_escape_string($filename);

$sql = "INSERT INTO inspection_pics (iPropertyID,vName,vPic,iRank,cStatus,tImage_features,dAnalysis_date) VALUES (" . intval($propertyId) . ", '" . $safe_fname . "', '" . $safe_fname . "', 0, 'A', '" . $plain . "', NOW())";
echo "SQL: $sql\n";
$res = $mysqli->query($sql);
if(!$res){ echo "Insert failed: " . $mysqli->error . "\n"; exit(1); }

$id = intval($mysqli->insert_id);
echo "Inserted iPicID=$id\n";

$rs = $mysqli->query("SELECT iPicID, iPropertyID, vPic, tImage_features FROM inspection_pics WHERE iPicID=$id LIMIT 1");
if($rs && $row = $rs->fetch_assoc()){
    echo "Stored tImage_features:\n";
    echo $row['tImage_features'] . "\n";
} else {
    echo "Failed to fetch inserted row.\n";
}

$mysqli->close();
?>
