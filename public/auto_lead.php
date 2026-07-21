<?php
$NO_PRELOAD;
require_once("includes/common.php");

$name_str = (isset($_GET['term']))? $_GET['term']: '';
$arr = array();

if($name_str != '')
{
	$q = "select a.iLeadID, b.iClientID, b.vName, a.iLeadStatusID, a.iPropClassID, a.dtLastActivity, a.cStatus 
			from leads as a right outer join client as b on a.iClientID=b.iClientID and a.cStatus='I'
			where 1 and LOWER(b.vName) like '%".strtolower($name_str)."%' order by b.vName, a.iLeadID";
	$r = sql_query($q, 'AUT.12');
	if(sql_num_rows($r))
	{
		$PROPCLASS_ARR = GetPropClassDetails();
		while(list($id, $c_id, $c_name, $ls_id, $propclass_id, $dtlast, $status) = sql_fetch_row($r))
		{
			$name = $c_name . ' [New Lead]';
			
			if(!empty($id))
			{
				$name = $c_name; //  . ' [last edited '.FormatDateForIMS($dtlast).']'
				
				if(isset($PROPCLASS_ARR[$propclass_id]))
					$name .= ' ['.$PROPCLASS_ARR[$propclass_id]['name'].']';
			}

			$arr[] = array('value'=>$name, 'id'=>$id.'.'.$c_id, 'status'=>$status);
		}
	}
}

// $arr[] = $_GET;

echo json_encode($arr);
?>
