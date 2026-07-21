<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	$name_str = strtolower(trim($name_str));
	// $q_str = " and LOWER(vName) like '%".strtolower($name_str)."%' ";
		
	$q = "select 'T' as ref_type, iTagID as ref_id, CONCAT('tag:',vName) as vName from gen_tags where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
			union
			select 'V' as ref_type, iViewID as ref_id, CONCAT('view:',vName) as vName from gen_view where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
			union 
			select 'L' as ref_type, iLocID as ref_id, CONCAT('location:',vName) as vName from gen_location where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
			union
			select 'Z' as ref_type, iZoneID as ref_id, CONCAT('zone:',vName) as vName from gen_zone where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
			union
			select 'PC' as ref_type, iPropClassID as ref_id, CONCAT('type:',vName) as vName from gen_propclass where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
			union 
			select 'P' as ref_type, iPropertyID as ref_id, CONCAT('prop:',cCode) as vName from property where cStatus='A' and LOWER(cCode) like '%".strtolower($name_str)."%' order by vName, ref_id";
	$r = sql_query($q, 'AUT.12');
	
	while(list($type, $id, $name) = sql_fetch_row($r))
		$arr[] = array('value'=>$name, 'id'=>$type.'.'.$id, 'status'=>'A');
}

echo json_encode($arr);
// $q = "select 'T' as ref_type, iTagID as ref_id, CONCAT('tag:',vName) as vName from gen_tags where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
// 			union
// 			select 'V' as ref_type, iViewID as ref_id, CONCAT('view:',vName) as vName from gen_view where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
// 			union 
// 			select 'L' as ref_type, iLocID as ref_id, CONCAT('location:',vName) as vName from gen_location where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
// 			union
// 			select 'Z' as ref_type, iZoneID as ref_id, CONCAT('zone:',vName) as vName from gen_zone where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
// 			union
// 			select 'PC' as ref_type, iPropClassID as ref_id, CONCAT('type:',vName) as vName from gen_propclass where cStatus='A' and LOWER(vName) like '%".strtolower($name_str)."%'
// 			union 
// 			select 'AR' as ref_type, iPropClassID as ref_id, CONCAT('area:', vLocation) as vLocation from property where cStatus='A' and LOWER(vLocation) like '%".strtolower($name_str)."%'
// 			group by vLocation
// 			union 
// 			select 'P' as ref_type, iPropertyID as ref_id, CONCAT('prop:',cCode) as vName from property where cStatus='A' and LOWER(cCode) like '%".strtolower($name_str)."%' order by vName, ref_id";
?>