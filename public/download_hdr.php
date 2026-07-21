<?php
if(!isset($file_name)) $file_name = 'temp.txt';

$file = explode('.', $file_name);
$file_name = NormalizeFilename($file[0].'_'.date('ymdHis').'.'.$file[1]);
// echo $file_name; exit;

header("Pragma: public");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Content-Type: application/force-download");
header("Content-Type: application/octet-stream");
header("Content-Type: application/download");
header("Content-Disposition: attachment; filename=".$file_name);
header("Content-Transfer-Encoding: binary");
?>