<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	$name_str = strtolower(trim($name_str));
	// $q_str = " and LOWER(vName) like '%".strtolower($name_str)."%' ";
		
	$q = "select 'U' as ref_type, iUID as ref_id, vName from gen_user where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
			union
			select 'C' as ref_type, iClientID as ref_id, vName from client where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%' order by vName, ref_id";
	$r = sql_query($q, 'AUT.12');
	
	while(list($type, $id, $name) = sql_fetch_row($r))
		$arr[] = array('value'=>$name, 'id'=>$type.'.'.$id, 'status'=>'A');
}

echo json_encode($arr);
?>