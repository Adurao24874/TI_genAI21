<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'List';

if(isset($_GET["id"])) $txtlistid = $_GET["id"];
else if(isset($_POST["txtlistid"])) $txtlistid = $_POST["txtlistid"];
else $txtlistid = "0";

$q = "select * from list where iListID=$txtlistid";
$r = sql_query($q, 'LIST_E.55');
if(!sql_num_rows($r))
{
	header("location: $edit_url");
	exit;
}
$o = sql_fetch_object($r); 

$txttype = db_output($o->cType);
$txtname = db_output($o->vName);
$txtdesc = db_output($o->vDesc);
$txtsqlcond = stripslashes($o->vSQLCond);
$txtdtinit = $o->dtInit;
$txtuid_init = $o->iUID_init;
$txtdtedit = $o->dtEdit;
$txtuid_edit = $o->iUID_edit;
$rdflag = db_output($o->cFlag);
$rdfeat = db_output($o->cFeat);
$rdstatus = db_output($o->cStatus);

$id_arr = GetXArrFromYID("select iRefID from list_dat where iListID=$txtlistid and cType='$txttype'");
$id_str = count($id_arr)? implode(', ', $id_arr): '0';

$list_cond = ($txttype=='L')? ' iLeadID in ('.$id_str.')': ' p.iPropertyID in ('.$id_str.')';

$dat_arr = ListResults($txttype, $list_cond);
$dat_len = count($dat_arr);
$dat_ids = $dat_pic_id_arr = array();

if($dat_len)
{
	$q = "select iRefID, iPicID from list_dat_pics where iListID=$txtlistid and cType='$txttype'";
	$r = sql_query($q, 'LIST_E.193');
	while(list($ref_id, $pic_id) = sql_fetch_row($r))
		$dat_pic_id_arr[$ref_id][$pic_id] = $pic_id;
}

$list_param_arr = GetXArrFromYID("select b.vField, b.vName from list_param_assoc as a, gen_param as b where a.iParamID=b.iParamID and iListID=$txtlistid order by b.iRank", '3');

// data starts here...
if($txttype=='P')
{
	foreach($dat_arr as $i=>$o)
	{
		$x_id = db_output($o->iPropertyID);
		$x_code = db_output($o->cCode);

		$x_area = db_output($o->iArea);
		$x_bua = db_output($o->iAreaBuiltUp);

		$pp_name = db_output($o->vName);
		$pp_pic = db_output($o->vPic);

/*		$x_dor = db_output($o->dDor);
		$x_price = db_output($o->iPrice);
		$x_pricelisted = db_output($o->iPriceListed);
		$x_complexname = db_output($o->vComplexName);
		$x_develstatus = db_output($o->cDevelStatus);
	//	$ = db_output($o->dPossessionDate);
		$x_layout = db_output($o->vLayout);
		$x_overview = db_output($o->vOverview);
	//	$ = db_output($o->fBrokeragePerc);
		$x_amenities = db_output($o->vAmenities);
	//	$ = db_output($o->cClearTitle);
	//	$ = db_output($o->cLiabilities);
	//	$x_liabilites = db_output($o->vLiabilitiesDesc);
		$x_dinspect = db_output($o->dInspection);
		$x_sold = db_output($o->cSold);
	//	$ = db_output($o->dSold);
	//	$ = db_output($o->iClientID_Buyer);
	//	$ = db_output($o->fAmtSold);
	//	$ = db_output($o->cFeature);
	//	$x_listed = db_output($o->iListed);
	//	$ = db_output($o->dLastList);
	//	$x_visited = db_output($o->iVisited);
		$x_dlastvisit = db_output($o->dLastVisit);
		$x_rank = db_output($o->iRank);
		$x_stat = db_output($o->cStatus);
	
	
		$client_id = db_output($o->iClientID);
		$client_name = ($client_id)? GetXFromYID("select vName from client where iClientID=$client_id"): NA;
	
		$x_desc_arr = $notes_arr = array();
*/	
		$propclass_id = db_output($o->iPropClassID);
		$propclass_name = (isset($PROPCLASS_ARR[$propclass_id]))? $PROPCLASS_ARR[$propclass_id]['name']: NA;

		$zone_id = db_output($o->iZoneID);
		$zone_name = (isset($ZONE_ARR[$zone_id]))? $ZONE_ARR[$zone_id]['name']: false;
/*		
		
		$loc_id = db_output($o->iLocID);
		$loc_name = (isset($LOC_ARR[$loc_id]))? $LOC_ARR[$loc_id]['name']: false;
		if($loc_name) $x_desc_arr[] = $loc_name;
		
		$uid_entry = db_output($o->iUID_entry);
		$uid_inspect = db_output($o->iUID_Inspected);
		
		$x_desc_str = (count($x_desc_arr))? implode(', ', $x_desc_arr): '';
		$x_pics_listed = '';
*/
		$str = '<table cellpadding="2" cellspacing="0" border="1">
  <tr>
    <td><strong>#'.$x_code.'</strong><br>
	<strong>Type:</strong> '.$propclass_name.'<br>
	<strong>Zone:</strong> '.$zone_name.'<br>
	<strong>Area of Plot:</strong> '.number_format($x_area).' sq.m<br>
	<strong>Built Up Area:</strong> '.number_format($x_bua).' sq.m<br>';

		foreach($list_param_arr as $param_field=>$param_name)
		{
			$str .= '<strong>'.$param_name.':</strong> ';

			if($param_field=='iLocID')
				$str .= $LOC_ARR[$o->$param_field]['text'];
			else if($param_field=='fBrokeragePerc')
				$str .= floatval($o->$param_field).' %';
			else if($param_field=='VIEWS')
			{
				$views_arr = GetXArrFromYID("select iViewID from property_views where iPropertyID=$x_id");
				$views_str = '';
				foreach($views_arr as $view_id)
					if(isset($VIEW_ARR[$view_id]))
						$views_str .= ', '.$VIEW_ARR[$view_id]['text'];
						
				$str .= ($views_str=='')? NA: substr($views_str, 1);
			}
			else
				$str .= $o->$param_field;
			
			$str .= '<br>';
		}
		
		if(IsExistFile($pp_pic, PROPERTY_UPLOAD.$x_id.'/pics/'))
			$str .= '<div><img src="'.PROPERTY_PATH.$x_id.'/pics/'.$pp_pic.'"></div>';
			
		$str .= '	</td>
  </tr>
</table>';

		$pg_arr[] = $str;
	}
	
	DFA($pg_arr);
} // if($form_mode=='U')
?>
