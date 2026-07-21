<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	// $q_str = " and LOWER(CONCAT('#',cCode,' ',vName)) like '%".strtolower($name_str)."%' ";
	$q_str = " and LOWER(cCode) like '%".strtolower($name_str)."%' ";
		
	$q = "select iPropertyID from property where 1 $q_str ";
	$r = sql_query($q, 'AUT.12');
	
	while(list($id, ) = sql_fetch_row($r))
		$arr[] = array('value' => $id, 'status' => $status);
}

// $arr[] = $_GET;

echo json_encode($arr);
?>
