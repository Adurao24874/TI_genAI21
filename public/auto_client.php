<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	// $q_str = " and LOWER(CONCAT('#',cCode,' ',vName)) like '%".strtolower($name_str)."%' ";
	$q_str = " and LOWER(vName) like '%".strtolower($name_str)."%' ";
		
	$q = "select iClientID, vName, cStatus from client where 1 $q_str order by vName, iClientID";
	$r = sql_query($q, 'AUT.12');
	
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[] = array('value'=>$name, 'id'=>$id, 'status'=>$status);
}

// $arr[] = $_GET;

echo json_encode($arr);
?>
