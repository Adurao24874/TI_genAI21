<?php
$pdo = new PDO('mysql:host=localhost;dbname=pmg', 'root', '');
$stmt = $pdo->query("SELECT cCode, vLocation, iPrice, vOverview, vAmenities, vLayout, feature_summary, iArea, iAreaBuiltUp FROM property WHERE vLocation LIKE '%Assagao%' LIMIT 3");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
