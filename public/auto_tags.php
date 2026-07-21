<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	$q_str = " and LOWER(vName) like '%".strtolower($name_str)."%' ";
		
	$q = "select iTagID, vName, cStatus from gen_tags where cStatus='A' $q_str order by vName, iTagID";
	$r = sql_query($q, 'AUT.12');
	
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[] = array('value'=>$name, 'id'=>$id, 'status'=>$status);
}

echo json_encode($arr);
?>