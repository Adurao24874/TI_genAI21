<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'List';

if(isset($_GET["id"])) $txtlistid = $_GET["id"];
else if(isset($_POST["txtlistid"])) $txtlistid = $_POST["txtlistid"];
else $txtlistid = "0";

$PROPCLASS_ARR1=GetXArrFromYID("SELECT iPropClassID,vName from gen_propclass WHERE cStatus='A'","3");
$PROPVIEW_ARR=GetXArrFromYID("SELECT iViewID,vName from gen_view WHERE cStatus='A'","3");
$PROPLOC_ARR=GetXArrFromYID("SELECT iLocID,vName from gen_location WHERE cStatus='A'","3");

// DFA($PROPCLASS_ARR1);
// exit;
$q = "select * from list where iListID=$txtlistid";
$r = sql_query($q, 'LIST_E.55');
if(!sql_num_rows($r))
{
	header("location: $edit_url");
	exit;
}
$o = sql_fetch_object($r); 
//DFA($o);
//exit;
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

if(false && $dat_len)
{
	$q = "select iRefID, iPicID from list_dat_pics where iListID=$txtlistid and cType='$txttype'";
	$r = sql_query($q, 'LIST_E.193');
	while(list($ref_id, $pic_id) = sql_fetch_row($r))
		$dat_pic_id_arr[$ref_id][$pic_id] = $pic_id;
}

$list_param_arr = GetXArrFromYID("select b.vField, b.vName from list_param_assoc as a, gen_param as b where a.iParamID=b.iParamID and iListID=$txtlistid order by b.iRank", '3');

// data starts here...
$arr = array();

$file_name = 'lead_list.csv';
require_once("download_hdr.php");
$csv_str = '';

if($txttype=='L')
{
	$csv_str = 'Date of Enquiry, Name, Mobile Number, E-Mail ID, City/Place, Lead Source, Lead Stage, Property Type Interested, Views Interested,Locations Interested, Detailed Requirement, Budget, Notes, Attended By'.NEWLINE;
	
	$LEAD_SOURCE_ARR = GetLeadSourceDetails();
	$LEAD_STATUS_ARR = GetLeadStatusDetails();
	$STAFF_ARR = GetStaffDetails();
// DFA($dat_arr);
// exit;
	foreach($dat_arr as $i=>$o)
	{
		$x_id = $o->iLeadID;
		$x_dt = date('Y-m-d', strtotime($o->dtLead));
		$x_details = db_output($o->vDetails);
		$x_notes = db_output($o->vNotes);
		$x_dtlast = FormatDateForIMS($o->dtLastActivity);
		$x_stat = db_output($o->cStatus);

		$x_budget_min = floatval($o->iBudget_min);
		$x_budget_max = floatval($o->iBudget_max);
		$x_budget_str = SetRangeStr($x_budget_min, $x_budget_max, 'Cr');
		
		$u_id = $o->iUID;
		$u_name = (isset($USER_ARR[$u_id]))? $USER_ARR[$u_id]['text']: 'NA';
		
		$c_id = $o->iClientID;
		$c_name = $o->vName;
		$c_location = $o->vLocation;
		$c_mobile = $o->vMobile;
		$c_email = $o->vEmail;
		$c_address = $o->vAddress;
		
		$lead_src_id = $o->iLeadSourceID;
		$lead_src_name = (isset($LEAD_SOURCE_ARR[$lead_src_id]))? $LEAD_SOURCE_ARR[$lead_src_id]['text']: 'NA';
		$propclass_name = '';
		$propview_name= '';
		$proploc_name= '';

		//  $propclass_id = $o->iPropClassID;
		$propclass_ids = explode(',', $o->propClassIDs ?? '');
		$propclass_names = [];
		foreach ($propclass_ids as $id) {
			$id = trim($id);
			if ($id && isset($PROPCLASS_ARR1[$id])) {
				$propclass_names[] = $PROPCLASS_ARR1[$id];
			}
		}

		$propview_ids = explode(',', $o->propViewIDs ?? '');
		$propview_names = [];

		foreach ($propview_ids as $id) {
			$id = trim($id);
			if ($id && isset($PROPVIEW_ARR[$id])) {
				$propview_names[] = $PROPVIEW_ARR[$id];
			}
		}
		$propview_name = implode(', ', $propview_names);

		$proploc_ids = explode(',', $o->propLocIDs ?? '');
		$proploc_names = [];

		foreach ($proploc_ids as $id) {
			$id = trim($id);
			if ($id && isset($PROPVIEW_ARR[$id])) {
				$proploc_names[] = $PROPVIEW_ARR[$id];
			}
		}
		$proploc_name = implode(', ', $proploc_names);
// echo $propclass_name;
// exit;

		// $propclass_name = (isset($PROPCLASS_ARR1[$propclass_id]))? $PROPCLASS_ARR1[$propclass_id]['name']: NA;


		$ls_id = $o->iLeadStatusID;
		$ls_name = (isset($LEAD_STATUS_ARR[$ls_id]))? $LEAD_STATUS_ARR[$ls_id]['text']: 'NA';

		$srno = $i+1;
		
		// vLocation, c.vLandline, c.vMobile, c.vEmail, c.vAddress, c.iLeadSourceID
		
		
		$arr[] = $x_dt;
		$arr[] = $c_name;
		$arr[] = $c_mobile;
		$arr[] = $c_email;
		$arr[] = $c_location;
		$arr[] = $lead_src_name;
		$arr[] = $ls_name;
		$arr[] = $propclass_name;
		$arr[] = $propview_name;
		$arr[] = $proploc_name;
		$arr[] = $x_details;
		$arr[] = $x_budget_str;
		$arr[] = $x_notes;
		$arr[] = $u_name;
		
		$csv_str .= "$x_dt,\"$c_name\",\"$c_mobile\",\"$c_email\",\"$c_location\",\"$lead_src_name\",\"$ls_name\",\"$propclass_name\",\"$propview_name\",\"$proploc_name\",\"$x_details\", $x_budget_str,\"$x_notes\",\"$u_name\"".NEWLINE;
		// $csv_str .= $x_dt.', "'.$c_name.'", "'.$c_mobile.'", "'.$c_email.'", "'.$c_location.'", "'.$lead_src_name.'", "'.$ls_name.'", "'.$propclass_name.'", "'.$x_details.'", '.$x_budget.', "'.$x_notes.'", "'.$u_name.'"'.NEWLINE;
	}
} // if($form_mode=='U')

echo $csv_str;
exit;
?>
