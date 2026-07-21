<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['q']))? $_GET['q']: '';
$arr = array();
$str = '';
if($name_str != '')
{
	// $q_str = " and LOWER(CONCAT('#',cCode,' ',vName)) like '%".strtolower($name_str)."%' ";
	$q_str = " and LOWER(vName) like '%".strtolower($name_str)."%' ";
		
	$q = "select iClientID, vName, vEmail from client where 1 $q_str order by vName, iClientID";
	$r = sql_query($q, 'AUT.12');
	
	//while(list($id, $name, $status) = sql_fetch_row($r))
		//$arr[] = array('value'=>$name, 'id'=>$id, 'status'=>$status);
		
		
	while(list($id,$name,$email) = mysqli_fetch_row($r))
		$str .= ',{"name":"'.$name.'","id":"'.$id.'","email":"'.$email.'","company":"test"}';
		
	$str = substr($str, 1);
}

// $arr[] = $_GET;
echo '['.$str.']';

//echo json_encode($arr);
?>
