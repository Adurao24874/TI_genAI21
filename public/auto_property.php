<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	// $q_str = " and LOWER(cCode) like '".strtolower($name_str)."%' ";
	$q_str = '';
		
	$q = "select p.iPropertyID, p.cCode, p.iPriceListed, p.vComplexName, p.cStatus, pc.vName, l.vName
			from property as p left outer join gen_propclass as pc on p.iPropClassID=pc.iPropClassID
			left outer join gen_location as l on p.iLocID=l.iLocID
			where 1 $q_str order by cCode, iPropertyID";
	$r = sql_query($q, 'AUT.12');
	
	while(list($id, $code, $price, $complex, $status, $prop_class, $location) = sql_fetch_row($r))
	{
		$name = '#'.$code;

		if(!empty($prop_class))	$name .= ', '.$prop_class;
		if(!empty($location))	$name .= ', '.$location;
		if($complex!='')	$name .= ' "'.$complex.'"';
		if($price>0)	$name .= ' ('.floatval($price).' Cr)';
		
		if(strpos(strtolower($name), strtolower($name_str))===false) continue;

		$arr[] = array('value'=>$name, 'id'=>$id, 'status'=>$status);
	}
}

// $arr[] = $_GET;

echo json_encode($arr);
?>
