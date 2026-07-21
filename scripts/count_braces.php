<?php
$s = file_get_contents(__DIR__ . '/../public/includes/generic.inc.php');
echo "open:{".substr_count($s,'{')." close:".substr_count($s,'}')."\n";
?>
