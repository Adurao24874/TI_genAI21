<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	$q_str = " and LOWER(cCode) like '%".strtolower($name_str)."%' ";
		
	$q = "select iPropertyID, cCode, cStatus from property where 1 $q_str order by cCode, iPropertyID";
	$r = sql_query($q, 'AUT.12');
	
	while(list($id, $code, $status) = sql_fetch_row($r))
		$arr[] = array('value'=>$code, 'id'=>$id, 'status'=>$status);
}

echo json_encode($arr);
?>
