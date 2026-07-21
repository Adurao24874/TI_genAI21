<?php
require_once("./includes/common.php");

if(!isset($_GET["file"]) || !isset($_GET["mode"]))
{
	echo "Expected Parameter Not Found. Script Terminated.";
	exit;
}

$mode = $_GET["mode"];
$file_name = $_GET["file"];

if($mode == 'EXPORT')
{
	$UPLOAD = EXPORT_UPLOAD;
	$PATH = EXPORT_PATH;
}
else if($mode == 'PRINT')
{
	$UPLOAD = PRINT_UPLOAD;
	$PATH = PRINT_PATH;
}
else if($mode == 'BARCODE')
{
	$UPLOAD = BARCODE_UPLOAD;
	$PATH = BARCODE_PATH;
}
else if($mode == 'BACKUP')
{
	DeleteDIRFiles(BACKUP_UPLOAD);
	system("mysqldump -uroot -p fortius_loc | gzip > ".BACKUP_UPLOAD.$file_name,$done);
	$UPLOAD = BACKUP_UPLOAD;
	$PATH = BACKUP_PATH;
}

if(!IsExistFile($file_name, $UPLOAD))
{
	echo "Improper File Access. Script Terminated.";
	exit;
}

header("Pragma: public");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Content-Type: application/force-download");
header("Content-Type: application/octet-stream");
header("Content-Type: application/download");
header("Content-Disposition: attachment; filename=".basename($PATH.$file_name).";");
header("Content-Transfer-Encoding: binary");
header("Content-Length: ".filesize($UPLOAD.$file_name));
readfile($PATH.$file_name);
exit();
?>