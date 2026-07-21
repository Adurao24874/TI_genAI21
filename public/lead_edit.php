<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'New Enquiry';
if (isset($_GET["mode"])) $mode = $_GET["mode"];
else if (isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if (isset($_GET["id"])) $txtleadid = $_GET["id"];
else if (isset($_POST["txtleadid"])) $txtleadid = $_POST["txtleadid"];
else $mode = "A";

$disp_url = "lead_disp.php";
$edit_url = "lead_edit.php";
$cond_str = $match_str = '';
$valid_modes = array("A", "I", "E", "U", "D", 'N');
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$client_id = '0';
	if (!empty($_GET['client_id'])) $client_id = $_GET['client_id'];
	JustID($client_id);

	$txtleadid = '0';
	$txtclientid = $client_id;
	$txtleadsourceid = '0';
	$cmbpropclassid = '0';
	$cmblocid = '0';
	$cmbviewid = '0';
//	$cmbzoneid = '0';
$txtpropertyid ='0';
$txtpropertyname ='';
	$txtdtlead = NOW;
	$txtbudget_min = '0';
	$txtbudget_max = '0';
	$txtdetails = '';
	$txtnotes = '';
	$cmbleadstatusid = $LEADSTATUSID_NEW;
	$txttlastactivity = '';
	$txtuserid = $sess_user_id;
	$txtscore = '0';
	$txtleadsource = '';
	$rdstatus = 'A';

	$chkpropclass = $chklocation = $chkview = array();
	$form_mode = "I";
} else if ($mode == 'I') {
	$txtleadid = NextID("iLeadID", "leads");
	$txtclientid = db_input($_POST['txtclientid']);
	$txtclientname = db_input($_POST['txtclientname']);
	$txtleadsourceid = db_input($_POST['txtleadsourceid']);
	$cmbpropclassid = 0; // db_input($_POST['cmbpropclassid']);
	$cmblocid = 0; // db_input($_POST["cmblocid"]); 
	//$cmbzoneid = db_input($_POST["cmbzoneid"]);
	$txtpropertyid = db_input($_POST["txtpropertyid"]);
	$txtdtlead = NOW;
	$txtbudget_min = db_input($_POST['txtbudget_min']);
	$txtbudget_max = db_input($_POST['txtbudget_max']);
	$txtdetails = db_input($_POST['txtdetails']);
	$txtnotes = db_input($_POST["txtnotes"]);
	$cmbleadstatusid = db_input($_POST["cmbleadstatusid"]); // $LEADSTATUSID_NEW; // 
	$txtuserid = $sess_user_id;
	$txtscore = '0'; // db_input($_POST['txtscore']);
	$txtleadsource = db_input($_POST['txtleadsource']);
	//	$txttlastactivity = db_input($_POST["txttlastactivity"]);
	//	$rdstatus = db_input($_POST["rdstatus"]);

	if (empty($txtclientid) && trim($txtclientname) != '')
		$txtclientid = QuickAddClient($txtclientname);

	if ($txtclientid) {
		$q = "insert into leads(iLeadID,iClientID,iLeadSourceID,iPropClassID,iLocID,iViewID,dtLead,iBudget_min,iBudget_max,vDetails,vNotes,iLeadStatusID,iUID,dtLastActivity,iScore,vLeadSource,cStatus) values ($txtleadid, $txtclientid, $txtleadsourceid, '$cmbpropclassid', '$cmblocid', 0, '$txtdtlead', '$txtbudget_min', '$txtbudget_max', '$txtdetails', '$txtnotes', $cmbleadstatusid, $txtuserid, '" . NOW . "', $txtscore, '$txtleadsource', 'I')";
		$r = sql_query($q, 'LD_E.53');

		$ld_id = NextID("iLeadDatID", "lead_dat");
		$q = "insert into lead_dat(iLeadDatID,iLeadID,iUID,vDesc,vTask,iTaskID,dtTask,cDirection,cCommFlag,dtStart,dtEnd,iLeadStatusID,iLeadActivityID,iScore,cStatus,iPropertyID,cReaction) values
		($ld_id, '$txtleadid', '$txtuserid', 'New Lead','New Enquiry',5, '" . NOW . "', 'I', '0', '" . NOW . "', '" . NOW . "', $cmbleadstatusid, 0, 0, 'A', '$txtpropertyid', '0')";
		$r = sql_query($q, 'LDAT_E.57');

		$_SESSION[PROJ_SESSION_ID]->success_info = "Enquiry Details Successfully Inserted";
	} else
		$_SESSION[PROJ_SESSION_ID]->error_info = "Please enter the Client Details to continue...";
} else if ($mode == 'E') {
	$q = "select * from leads where iLeadID=$txtleadid";
	$r = sql_query($q, 'LD_E.83');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtclientid = $o->iClientID;
	$txtleadsourceid = $o->iLeadSourceID;
	$cmbpropclassid = $o->iPropClassID;
	$cmblocid = $o->iLocID;
	$cmbviewid = $o->iViewID;
	//$cmbzoneid = $o->iZoneID;
	$txtdtlead = $o->dtLead;
	$txtbudget_min = floatval($o->iBudget_min);
	$txtpropertyid = GetXFromYID("SELECT iPropertyID FROM lead_dat WHERE iLeadID=$txtleadid AND iTaskID=5");
	$txtpropertyid = !empty($txtpropertyid) ? $txtpropertyid : '0';
	$txtpropertyname = GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid");
	// echo $txtpropertyid;
	// exit;
	$txtbudget_max = floatval($o->iBudget_max);
	$txtdetails = $o->vDetails;
	$txtnotes = db_output2($o->vNotes);
	$cmbleadstatusid = db_output2($o->iLeadStatusID);
	$txtuserid = db_output2($o->iUID);
	$txttlastactivity = $o->dtLastActivity;
	$txtscore = db_output2($o->iScore);
	$txtleadsource = db_output2($o->vLeadSource);
	$rdstatus = db_output2($o->cStatus);

	$form_mode = "U";
	$chkpropclass = GetXArrFromYID("select iPropClassID from lead_propclass where iLeadID=$txtleadid");
	$chklocation = GetXArrFromYID("select iLocID from lead_locations where iLeadID=$txtleadid");
	$chkview = GetXArrFromYID("select iViewID from lead_views where iLeadID=$txtleadid");
} else if ($mode == 'U') {
	$txtclientid = db_input($_POST['txtclientid']);
	// $txtclientname = db_input($_POST['txtclientname']);
	$txtleadsourceid = db_input($_POST['txtleadsourceid']);
	$cmbpropclassid = 0; // db_input($_POST['cmbpropclassid']);
	$cmblocid = 0; // db_input($_POST["cmblocid"]); 
	//$cmbzoneid = db_input($_POST["cmbzoneid"]);
	$txtdtlead = NOW;
	$txtpropertyid = db_input($_POST["txtpropertyid"]) ?? 0;
	$txtbudget_min = db_input($_POST['txtbudget_min']);
	$txtbudget_max = db_input($_POST['txtbudget_max']);
	$txtdetails = db_input($_POST['txtdetails']);
	$txtnotes = db_input($_POST["txtnotes"]);
	$cmbleadstatusid = db_input($_POST["cmbleadstatusid"]); // $LEADSTATUSID_NEW; // 
	$txtuserid = $sess_user_id;
	$txtleadsource = db_input($_POST['txtleadsource']);

	if (!empty($txtclientid)) {
		// $txtclientid = QuickAddClient($txtclientname);
		$q = "update leads set iClientID=$txtclientid, iLeadSourceID=$txtleadsourceid, iPropClassID='$cmbpropclassid', iLocID='$cmblocid',  iBudget_min='$txtbudget_min', iBudget_max='$txtbudget_max', vDetails='$txtdetails', vNotes='$txtnotes', iLeadStatusID=$cmbleadstatusid, iUID='$txtuserid', vLeadSource='$txtleadsource' where iLeadID=$txtleadid";
		$r = sql_query($q, 'LD_E.98');
		$q1=sql_query("update lead_dat set iPropertyID=$txtpropertyid WHERE iLeadID=$txtleadid AND iTaskID=5");
		$_SESSION[PROJ_SESSION_ID]->success_info = "Enquiry Details Successfully Updated";
	}
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if (!$chk) {
		$q = "delete from lead_dat where iLeadID=$txtleadid";
		$r = sql_query($q, 'LD_E.112');

		$q = "delete from leads where iLeadID=$txtleadid";
		$r = sql_query($q, 'LD_E.115');

		$_SESSION[PROJ_SESSION_ID]->success_info = "Enquiry Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtleadid";
	} else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Enquiry Details Could Not Be Deleted Because of Existing " . (CHK_ARR2Str($chk_arr)) . " Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtleadid";	
	header("location:" . $loc_str);
	exit;
}

if ($mode == "I" || $mode == "U") {
	/*	if(!empty($txtclientid) && !empty($old_clientid) && $old_clientid==$txtclientid)
	{
		$q = "update client set vLandline='$txtclient_phone', vMobile='$txtclient_mobile', vEmail='$txtclient_email' where iClientID=$txtclientid";
		$r = sql_query($q, 'L_E.242');
	}	// */

	$old_clientid = 0; // ($mode=='I')? '0': GetXFromYID("select iClientID from lead where iLeadID=$txtleadid");
	$txtclient_name = isset($_POST['txtclientname']) ? db_input($_POST['txtclientname']) : '';
	$txtclient_phone = $_POST['txtclient_phone'];
	$txtclient_mobile = $_POST['txtclient_mobile'];
	$txtclient_email = $_POST['txtclient_email'];
	LogClientChanges($txtclientid, $old_clientid, $txtclient_name, $txtclient_phone, $txtclient_mobile, $txtclient_email);

	// prop_class
	$q = "delete from lead_propclass where iLeadID=$txtleadid";
	$r = sql_query($q, 'L_E.171');

	$chkpropclass = $chklocation = $chkview = array();
	if (isset($_POST['chkpropclass'])) {
		$chkpropclass = $_POST['chkpropclass'];

		$q_str = '';
		foreach ($chkpropclass as $_id)
			$q_str .= ", ($txtleadid, $_id)";

		$q = "insert into lead_propclass values " . substr($q_str, 1);
		$r = sql_query($q, 'L_E.185');
	}

	$q = "delete from lead_locations where iLeadID=$txtleadid";
	$r = sql_query($q, 'L_E.189');

	if (isset($_POST['chklocation'])) {
		$chklocation = $_POST['chklocation'];

		$q_str = '';
		foreach ($chklocation as $_id)
			$q_str .= ", ($txtleadid, $_id)";

		$q = "insert into lead_locations values " . substr($q_str, 1);
		$r = sql_query($q, 'L_E.198');
	}

	$q = "delete from lead_views where iLeadID=$txtleadid";
	$r = sql_query($q, 'L_E.202');

	if (isset($_POST['chkview'])) {
		$chkview = $_POST['chkview'];

		$q_str = '';
		foreach ($chkview as $_id)
			$q_str .= ", ($txtleadid, $_id)";

		$q = "insert into lead_views values " . substr($q_str, 1);
		$r = sql_query($q, 'L_E.213');
	}

	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;

	header("location:" . $edit_url . "?mode=E&id=$txtleadid");
	exit;
}

$txtcontactname = $txtclientname = $txtclient_phone = $txtclient_phone = $txtclient_mobile = $txtclient_email = $txtclient_contact = '';
if (!empty($txtclientid)) {
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
	$r = sql_query($q, 'L_E.276');
	if (sql_num_rows($r))
		list($txtclientname, $txtclient_phone, $txtclient_mobile, $txtclient_email) = sql_fetch_row($r);
}

$chk_propclass_arr = $chk_location_arr = $chk_view_arr = array();
foreach ($PROPCLASS_ARR as $_id => $A)	$chk_propclass_arr[$_id] = $A['name'];
foreach ($LOC_ARR as $_id => $A)	$chk_location_arr[$_id] = $A['name'];
foreach ($VIEW_ARR as $_id => $A)	$chk_view_arr[$_id] = $A['text'];

$lp_data = $lp_pid_arr = $p_data = array();
$lead_dat_count = 0;
if ($mode == 'E') {
	// $q = "select pl.iUID_list, pl.dtList, pl.iUID_visit, pl.dVisit, pl.cReaction, pl.vNotes,
	// 		p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
	// 		p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
	// 		p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName 
	// 		from lead_property as pl left join property as p on pl.iPropertyID=p.iPropertyID left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where pl.iLeadID=$txtleadid 
	// 		order by p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";

	$q = "SELECT pl.iUID_list,
       p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
       p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
       p.iRank / DATEDIFF('" . TODAY . "', p.dDor) AS iRank, p.cStatus,
       (SELECT pp.vPic FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vPic,
       (SELECT pp.vName FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vName
		FROM lead_property AS pl
		LEFT JOIN property AS p ON pl.iPropertyID = p.iPropertyID
		WHERE pl.iLeadID = $txtleadid
		ORDER BY iRank, p.iPriceListed DESC";

	$r = sql_query($q, 'LEAD_E.198');
	$lp_data = sql_get_data($r);

	foreach ($lp_data as $o)
		$lp_pid_arr[] = $o->iPropertyID;

	$keywords_str = $param_str = $cond_str = $match_str = '';

	if (count($chkpropclass)) {
		$param_str .= " OR p.iPropClassID in (" . implode(', ', $chkpropclass) . ")";
		foreach ($chkpropclass as $propclass_id)	if (isset($PROPCLASS_ARR[$propclass_id])) $keywords_str .= ', type:' . $PROPCLASS_ARR[$propclass_id]['text'];
	}

	if (count($chklocation)) {
		$param_str .= " OR p.iLocID in (" . implode(', ', $chklocation) . ")";
		foreach ($chklocation as $loc_id)	if (isset($LOC_ARR[$loc_id])) $keywords_str .= ', location:' . $LOC_ARR[$loc_id]['text'];
	}

	if (count($chkview)) {
		$param_str .= " OR p.iPropertyID in (select distinct(iPropertyID) from property_views where iViewID in (" . implode(', ', $chkview) . "))";
		foreach ($chkview as $view_id)	if (isset($VIEW_ARR[$view_id])) $keywords_str .= ', view:' . $VIEW_ARR[$view_id]['text'];
	}

	// if (isset($ZONE_ARR[$cmbzoneid])) {
	// 	$param_str .= " OR p.iZoneID=$cmbzoneid";
	// 	$keywords_str .= ', zone:' . $ZONE_ARR[$cmbzoneid]['text'];
	// }

	if ($param_str != '') $param_str = " and (" . substr($param_str, 3) . ")";

	if ($keywords_str != '') {
		$keywords_str = trim(substr($keywords_str, 1));
		list($cond_str, $match_str) = ParseKeywordSearch($keywords_str);

		$cond_str = $param_str;
		if (count($lp_pid_arr)) $cond_str .= " and p.iPropertyID not in (" . implode(', ', $lp_pid_arr) . ")";
	}

	if ($match_str == '') $match_str = '000';

	if ($txtbudget_min > 0) $cond_str .= " and iPrice >= " . ($txtbudget_min - ($txtbudget_min * 0.1));
	if ($txtbudget_max > 0) $cond_str .= " and iPrice <= " . ($txtbudget_max + ($txtbudget_min * 0.1));

	// $q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
	// 		p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
	// 		p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName, sum(i.iValue * match(i.vContent) against ('$match_str'))+1 as index_i 
	// 		from property as p left join sys_index as i on p.iPropertyID=i.iRefID and i.cRefType='P' left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 
	// 		where 1 $cond_str group by p.iPropertyID order by index_i desc, p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
	$q = "SELECT p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, 
       p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
       p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, 
       p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
       p.iRank / DATEDIFF('" . TODAY . "', p.dDor) AS iRank, p.cStatus,
       (SELECT pp.vPic FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vPic,
       (SELECT pp.vName FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vName,
       SUM(i.iValue * MATCH(i.vContent) AGAINST ('$match_str')) + 1 AS index_i
		FROM property AS p
		LEFT JOIN sys_index AS i ON p.iPropertyID = i.iRefID AND i.cRefType = 'P'
		WHERE 1 $cond_str
		GROUP BY p.iPropertyID
		ORDER BY index_i DESC, iRank, p.iPriceListed DESC";

	$r = sql_query($q, 'LEAD_E.215');
	$p_data = sql_get_data($r);
}

$lead_dat_count = GetXFromYID("select count(*) from lead_dat where iLeadID=$txtleadid");

$lp_data_len = count($lp_data);
$p_data_len = count($p_data);

$PAGE_SUB_TITLE = '';
if ($mode == 'E') {
	$PAGE_TITLE = $txtclientname; // '#'.$txtleadid.' - '.$txtclientname;

	$propclass_name_str = $loc_name_str = $zone_name = $view_name_str = $budget_str = '';

	foreach ($PROPCLASS_ARR as $_id => $A)
		if (isset($chkpropclass[$_id]))
			$propclass_name_str .= ', ' . $A['name'];

	foreach ($LOC_ARR as $_id => $A)
		if (isset($chklocation[$_id]))
			$loc_name_str .= ', ' . $A['name'];

	foreach ($VIEW_ARR as $_id => $A)
		if (isset($chkview[$_id]))
			$view_name_str .= ', ' . $A['text'];

	$budget_str = SetRangeStr($txtbudget_min, $txtbudget_max, ' Cr');

	$PAGE_TITLE_TMP = '';
	//if (!empty($zone_name))		$PAGE_TITLE_TMP .= ', ' . $zone_name;
	if ($budget_str)			$PAGE_TITLE_TMP .= ', ' . $budget_str;

	if ($PAGE_TITLE_TMP != '')		$PAGE_TITLE .= ' - ' . substr(strtolower($PAGE_TITLE_TMP), 2);

	$PAGE_SUB_TITLE = '';
	if ($propclass_name_str != '')	$PAGE_SUB_TITLE .= substr($propclass_name_str, 2) . ' | '; // ', '.implode(', ', $view_name_arr);
	if ($loc_name_str != '')	$PAGE_SUB_TITLE .= substr($loc_name_str, 2) . ' | '; // ', '.implode(', ', $view_name_arr);
	if ($view_name_str != '')	$PAGE_SUB_TITLE .= substr($view_name_str, 2) . ' | '; // ', '.implode(', ', $view_name_arr);
	if ($txtdetails != '')		$PAGE_SUB_TITLE .= '<em>' . $txtdetails . '</em>'; // ', '.implode(', ', $view_name_arr);

	if ($PAGE_SUB_TITLE != '') $PAGE_SUB_TITLE = $PAGE_SUB_TITLE;
}
?>
<?php include_once("load.header.php"); ?>
<link type="text/css" href="assets/js/raty/jquery.raty.css" />
<script type="text/javascript">
	function Validate(frm) {
		return true;
	}
</script>
<h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?>
	<div class="pull-right">
		<button class="btn btn-theme" type="button" onClick="SubmitForm(document.getElementById('frm_lead'));">Save</button>
		<?php
		if ($mode == 'E' && $txtleadid) {
		?>
			<button class="btn btn-theme04" onClick="ConfirmDelete('Lead', '<?php echo $edit_url . '?mode=D&id=' . $txtleadid; ?>');" type="button">Delete</button>
		<?php
		}

		if ($txtclientid) {
		?>
			<a href="client_edit.php?mode=E&id=<?php echo $txtclientid; ?>">
				<button class="btn btn-sm btn-primary"> <i class="fa fa-search"></i> View Client</button>
			</a>
			<?php
		}

		if ($mode == 'E' && $txtleadid) {
			$is_this_lead_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L'][$txtleadid])) ? true : false;

			// deal_load.php?lead_id=< ? php echo $txtleadid; ?// >&is_popup=1

			$lead_deal_id = GetXFromYID("select iDealID from deal where iLeadID=$txtleadid");
			if (empty($lead_deal_id)) {
			?>
				<a href="#div_deal" name="quick_inline" iframe_width="40%" iframe_height="40%" title="Close This Lead">
					<button class="btn btn-sm btn-warning"> <i class="fa fa-plus"></i> Close This Deal!</button>
				</a>
			<?php
			} else {
			?>
				<a href="deal_edit.php?mode=E&id=<?php echo $lead_deal_id; ?>">
					<button class="btn btn-sm btn-warning"> <i class="fa fa-search"></i> View Deal</button>
				</a>
			<?php
			}
			?>
			
			<a href="lead_dat_edit.php?lead_id=<?php echo $txtleadid; ?>&is_popup=1" title="Add New Interaction" name="quick_popup" iframe_width="90%" iframe_height="80%">
				<button class="btn btn-sm btn-info"> <i class="fa fa-plus"></i> Activity</button>
			</a>
			<a href="enquiry_pdf.php?id=<?php echo $txtleadid; ?>" target="_blank">
          <button class="btn btn-success btn-sm"> <i class="fa fa-print"></i> Generate PDF </button>
          </a>
			<button class="btn <?php echo ($is_this_lead_in_cart) ? 'btn-danger' : 'btn-success'; ?>" title="<?php echo ($is_this_lead_in_cart) ? 'Remove From List' : 'Add To List'; ?>" onClick="ShortList(this, 'L', <?php echo $txtleadid; ?>);"> <i class="fa fa-shopping-cart"></i> </button>
		<?php
		}
		?>
	</div>
</h3>
<h5><?php echo $PAGE_SUB_TITLE; ?>
	<div class="div_score pull-right" data-score="<?php echo $txtscore; ?>"></div>
</h5>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-lg-12 mt">
		<div class="row content-panel">
			<div class="panel-heading">
				<ul class="nav nav-tabs nav-justified">
					<?php
					$tab_1 = true;
					$tab_2 = $tab_3 = false;

					if (!empty($_GET['tab']) && is_numeric($_GET['tab'])) {
						$tab_1 = $tab_2 = $tab_3 = false;
						${'tab_' . $_GET['tab']} = true;

						if (!$tab_1 && !$tab_2 && !$tab_3)	$tab_1 = true;
					}
					?>
					<li <?php if ($tab_1) echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead">Details</a> </li>
					<?php
if($mode == 'E'){
					?>
					<li <?php if ($tab_2) echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead_dat_disp"><?php echo $lead_dat_count; ?> Activities</a> </li>
					<!-- <li <?php //if ($tab_3) echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead_property"><?php //echo $lp_data_len; ?>/ <?php //echo $p_data_len; ?> Properties</a> </li> -->
					<li <?php if ($tab_3) echo 'class="active"'; ?>><a data-toggle="tab" href="#div_lead_property" data-tab="properties" data-leadid="<?php echo $txtleadid ?>" data-match_str="<?php echo $match_str ?>" data-cond_str="<?php echo $cond_str ?>"><?php echo $lp_data_len; ?>/<?php echo $p_data_len; ?> Properties</a></li>
<?php
}
?>					
				</ul>
				<!--/panel-heading -->
				<div class="tab-content" style="margin-top:0px;padding-top:0px;">
					<div id="div_lead" class="tab-pane <?php if ($tab_1) echo 'active'; ?>">
						<div class="content-panel" id="div_edit" <?php if ($mode == 'E') { ?>style="display:none;" <?php } ?>>
							<div class="form">
								<form name="frm_lead" id="frm_lead" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
									<input type="hidden" name="add_mode" value="N" />
									<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
									<input type="hidden" name="txtsubmit" id="txtsubmit" value="0" />
									<input type="hidden" name="txtleadid" id="txtleadid" value="<?php echo $txtleadid; ?>">
										<input type="hidden" name="txtleadid" id="txtleadid" value="<?php echo $txtleadid; ?>">
									<input type="hidden" name="txtpropertyid" class="form-control" id="txtpropertyid" value="<?php echo isset($txtpropertyid) ? $txtpropertyid : ''; ?>" />
									<div class="form-group">
										<label for="txtclientname" class="control-label col-sm-1 lbl_txt">Client :</label>
										<div class="col-sm-5">
											<input type="hidden" name="txtclientid" class="form-control" id="txtclientid" value="<?php echo $txtclientid; ?>" />
											<input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" <?php echo ($mode == 'A') ? 'opt_auto_src="auto_client" required' : 'disabled'; ?> onblur="FetchClientDetails();" />
										</div>

										<label for="txtleadsourceid" class="col-sm-1 control-label lbl_txt">By :</label>
										<div class="col-sm-2"><?php echo FillData($txtleadsourceid, 'txtleadsourceid', 'COMBO2', 'Y', 'iLeadSourceID, vName', 'gen_leadsource', 'N', 'iRank, vName'); ?></div>
										<div class="col-sm-2"><input type="text" name="txtleadsource" id="txtleadsource" class="form-control" value="<?php echo $txtleadsource; ?>" placeholder="referral details..." /></div>
										<div class="col-md-1" align="center"> <a href="#" onClick="SwitchTabs('div_edit', 'div_view'); return false;">display</a> </div>
									</div>
									<div class="form-group">
										<label for="txtclient_phone" class="col-sm-1 control-label lbl_txt">Phone :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_phone" class="form-control" id="txtclient_phone" value="<?php echo $txtclient_phone; ?>" />
										</div>
										<label for="txtclient_mobile" class="col-sm-1 control-label lbl_txt">Mobile :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_mobile" class="form-control" id="txtclient_mobile" value="<?php echo $txtclient_mobile; ?>" />
										</div>
										<label for="txtclient_email" class="col-sm-1 control-label lbl_txt">E-mail :</label>
										<div class="col-sm-4">
											<input type="text" name="txtclient_email" class="form-control" id="txtclient_email" value="<?php echo $txtclient_email; ?>" />
										</div>
										
								
									</div>
									<div class="form-group">
										<label for="cmbleadstatusid" class="col-sm-1 control-label lbl_txt">Stage :</label>
										<div class="col-sm-3"> <?php echo FillData($cmbleadstatusid, 'cmbleadstatusid', 'COMBO2', 'Y', 'iLeadStatusID, vName', 'lead_status', 'N', 'iRank, vName'); ?> </div>
										<label for="txtbudget_min" class="col-sm-1 control-label lbl_txt">Budget (Cr):</label>
										<div class="col-sm-1">
											<input type="text" name="txtbudget_min" class="form-control txtnum" id="txtbudget_min" value="<?php echo $txtbudget_min; ?>" />
										</div>
										<div class="col-sm-1">
											<input type="text" name="txtbudget_max" class="form-control txtnum" id="txtbudget_max" value="<?php echo $txtbudget_max; ?>" />
										</div>
									
											<label for="txtpropertyname" class="col-sm-1 control-label lbl_txt">Property:</label>
                    <div class="col-sm-3">
											<!-- <input type="text" name="txtpropertyname" id="txtpropertyname" class="form-control opt_auto" opt_auto_src="auto_property" opt_id="txtpropertyid" value="<?php //echo GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid"); ?>" placeholder="Property Code" /> -->
                  <input type="text" name="txtpropertyname" id="txtpropertyname" class="form-control opt_auto" opt_auto_src="auto_property" opt_id="txtpropertyid" value="<?php echo $txtpropertyname; ?>" placeholder="Property Code" />
										</div>
										<!-- <label for="cmbzoneid" class="control-label col-sm-1 lbl_txt">Zone :</label>
										<div class="col-sm-3"> <?php //echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); ?> </div> -->
									</div>
									<!-- div class="form-group">
                          <label for="cmbpropclassid" class="col-sm-1 control-label lbl_txt">Type :</label>
                          <div class="col-sm-3"> <?php // echo FillCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO2', '0', $PROPCLASS_ARR); 
													?> </div>
                          <label for="cmblocid" class="control-label col-sm-1 lbl_txt">Location :</label>
                          <div class="col-sm-3"> <?php // echo FillCombo($cmblocid, 'cmblocid', 'COMBO2', '0', $LOC_ARR); 
													?> </div>
                          <label for="cmbzoneid" class="control-label col-sm-1 lbl_txt">Zone :</label>
                          <div class="col-sm-3"> <?php // echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); 
													?> </div>
                        </div -->
									<div class="form-group">
										<label class="col-sm-1 control-label lbl_txt">Type(s) :</label>
										<div class="col-sm-10"> <?php echo FillCheckboxList($chkpropclass, 'chkpropclass[]', $chk_propclass_arr); ?></div>
									</div>
									<div class="form-group">
										<label class="col-sm-1 control-label lbl_txt">Location(s) :</label>
										<div class="col-sm-10"> <?php echo FillCheckboxList($chklocation, 'chklocation[]', $chk_location_arr); ?></div>
									</div>
									<div class="form-group">
										<label class="col-sm-1 control-label lbl_txt">View(s) :</label>
										<div class="col-sm-10"> <?php echo FillCheckboxList($chkview, 'chkview[]', $chk_view_arr); ?></div>
									</div>
									<div class="form-group">
										<label for="txtdetails" class="col-sm-2 control-label lbl_txt">Detailed Requirement(s) :</label>
										<div class="col-sm-9">
											<textarea name="txtdetails" id="txtdetails" class="form-control"><?php echo $txtdetails; ?></textarea>
										</div>
									</div>
									<div class="form-group">
										<label for="txtnotes" class="col-sm-2 control-label lbl_txt">Our Note(s) :</label>
										<div class="col-sm-9">
											<textarea name="txtnotes" id="txtnotes" class="form-control"><?php echo $txtnotes; ?></textarea>
										</div>
									</div>
									<div class="form-group">
										<div class="col-sm-2">
											<button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
										</div>
										<div class="col-sm-7">
											<button class="btn btn-theme" type="submit">Save</button>
											<?php
											if ($mode == 'E') {
											?>
												<button class="btn btn-theme04" onClick="ConfirmDelete('Lead', '<?php echo $edit_url . '?mode=D&id=' . $txtleadid; ?>');" type="button">Delete</button>
											<?php
											}
											?>
										</div>
										<label class="control-label col-sm-3"><strong>Initiated By:</strong> <?php echo $USER_ARR[$txtuserid]['name']; ?> @ <?php echo FormatDateForIMS($txtdtlead); ?></label>
									</div>
								</form>
							</div>
						</div>
						<!--/OVERVIEW -->
						<?php
						if ($mode == 'E') {
						?>
							<div class="content-panel" id="div_view">
								<div class="row">
									<div class="col-md-12">
										<table class="table table-striped table-hover">
											<tbody>
												<tr>
													<td width="17%" align="right"><strong>Stage :</strong></td>
													<td><?php echo GetXFromYID("select vName from lead_status where iLeadStatusID=$cmbleadstatusid"); ?>
														<div class="pull-right" align="center"> <a href="#" onClick="SwitchTabs('div_view', 'div_edit'); return false;">edit view</a> </div>
													</td>
												</tr>
												<?php
												if (!empty($txtclientid)) {
												?>
													<tr>
														<td align="right"><strong>Client :</strong></td>
														<td><?php echo $txtclientname; ?> (phone: <?php echo $txtclient_phone; ?>, mobile: <?php echo $txtclient_mobile; ?>, email: <?php echo $txtclient_email; ?>)</td>
													</tr>
												<?php
												}

												if ($budget_str) {
												?>
													<tr>
														<td align="right"><strong>Budget :</strong></td>
														<td><?php echo $budget_str; ?></td>
													</tr>
												<?php
												}

												//if (!empty($zone_name)) {
												?>
													<!-- <tr>
														<td align="right"><strong>Zone :</strong></td>
														<td><?php //echo $zone_name; ?></td>
													</tr> -->
												<?php
											//	}

												if (!empty($propclass_name_str)) {
												?>
													<tr>
														<td align="right"><strong>Type(s) :</strong></td>
														<td><?php echo substr($propclass_name_str, 2); ?></td>
													</tr>
												<?php
												}

												if (!empty($loc_name_str)) {
												?>
													<tr>
														<td align="right"><strong>Location(s) :</strong></td>
														<td><?php echo substr($loc_name_str, 2); ?></td>
													</tr>
												<?php
												}

												if ($view_name_str != '') {
												?>
													<tr>
														<td align="right"><strong>View(s) :</strong></td>
														<td><?php echo substr($view_name_str, 2); ?></td>
													</tr>
												<?php
												}

												if ($txtdetails != '') {
												?>
													<tr>
														<td align="right"><strong>Requirements :</strong></td>
														<td><?php echo $txtdetails; ?></td>
													</tr>
												<?php
												}

												if ($txtnotes != '') {
												?>
													<tr>
														<td align="right"><strong>Notes :</strong></td>
														<td><?php echo $txtnotes; ?></td>
													</tr>
												<?php
												}
												?>
												<tr>
													<td align="right"><strong>Last Activity :</strong></td>
													<td><?php echo FormatDateForIMS($txttlastactivity); ?></td>
												</tr>
												<tr>
													<td align="right"><strong>Initiated :</strong></td>
													<td><?php echo  $USER_ARR[$txtuserid]['name']; ?> @ <?php echo FormatDateForIMS($txtdtlead); ?></td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						<?php
						}
						?>
					</div>
					<!--/tab-pane -->
					<?php
					if ($mode == 'E') {
						$is_lead_dat_widget = true;
						$lead_dat_widget_lead_id = $txtleadid;
					?>
						<div id="div_lead_dat_disp" class="tab-pane <?php if ($tab_2) echo 'active'; ?>">
							<div class="row">
								<div class="col-md-12">
									<?php require_once("lead_dat_list.php"); ?>
								</div>
							</div>
						</div>
						<!--/tab-pane -->
						<div id="div_lead_property" class="tab-pane <?php if ($tab_3) echo 'active'; ?>">																		
					
						</div>
					<?php
					}
					?>
				</div>
			</div>
		</div>
	</div>
	<!-- -->
	<?php
	if ($mode == 'E') {
	?>
		<div style="display:none;">
			<div id="div_deal" align="center">
				<div class="col-md-12">
					<table class="table table-striped table-hover" align="center" width="90%" border="0">
						<tbody>
							<tr>
								<th colspan="2">Closing This Lead And Initiating A Deal SOP!</th>
							</tr>
							<tr>
								<td width="50%" align="center"><a href="deal_edit.php?lead_id=<?php echo $txtleadid; ?>&app=I">
										<button class="btn btn-sm btn-primary"> <i class="fa fa-add"></i> Load Checklist For "Indian National".</button>
									</a></td>
								<td width="50%" align="center"><a href="deal_edit.php?lead_id=<?php echo $txtleadid; ?>&app=P">
										<button class="btn btn-sm btn-primary"> <i class="fa fa-plus"></i> Load Checklist "PIO/ OCI".</button>
									</a></td>
							</tr>
							<tr>
								<td colspan="2">&nbsp;</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	<?php
	}
	?>
</div>
<?php include_once("load.footer.php"); ?>
<script type="text/javascript">
	function FetchClientDetails() {
		var clientId = document.getElementById('txtclientid').value;
		if (clientId) {
			//alert(clientId)
			$.ajax({
				url: '_ajax_fetch_client_details.php',
				type: 'GET',
				data: { client_id: clientId },
				success: function(response) {
					if (response) {
						
						var clientDetails = JSON.parse(response);
		
						if (clientDetails.mobile) {
							document.getElementById('txtclient_mobile').value = clientDetails.mobile;
						}
						if (clientDetails.email) {
							document.getElementById('txtclient_email').value = clientDetails.email;
						}
					}
				},
				error: function(xhr, status, error) {
					alert("error");
					console.error('Error fetching client details:', error);
				}
			});
		}
	}
</script>
<script type="text/javascript">
	//$(document).ready(function() {
		// $.fn.raty.defaults.path = '../lib/images';
		//	$.fn.raty.defaults.path = 'assets/js/raty/images';
		//	$('.div_score').each(function () {
		//		$(this).raty({targetScore : '#txtscore', score: $(this).attr('data-score'), readOnly: true,  space: false});
		//	});

		// $('.div_score').raty({cancel : true, target : '#txtscore'});
		// $('#cmbleadstatusid').click(function () { $(this).attr('style', ''); });
	//});


	function AddFeedback(btn_obj, property_id) {
		//alert("1");
		var lead_id = $('#txtleadid').val();

		$.get(ajax_url, {
			response: 'TOGGLE_LEAD_PROPERTY_ASSOC',
			lead_id: lead_id,
			property_id: property_id
		}, function(result) {
			// alert(result);
			//		alert('divfeedback_'+property_id);
			//		alert(document.getElementById('divfeedback_'+property_id).outerHTML);
			if (result == '1') // just added shift up
			{
				//alert("2");
				$(btn_obj).addClass('btn-danger').removeClass('btn-success');
				$('#tbody_assoc').append(btn_obj.parentNode.parentNode.parentNode.outerHTML);
			} else // just removed, drop down
			{
				//alert("3");
				$(btn_obj).addClass('btn-success').removeClass('btn-danger');
				$('#tbody_match').append(btn_obj.parentNode.parentNode.parentNode.outerHTML);
			} // */
		}).error(function(err) {
			alert('error ' + err.responseText);
		});

		RemoveRowByObj(btn_obj.parentNode.parentNode.parentNode);
		// alert(document.getElementById('divfeedback_'+property_id).outerHTML);
	}

	function AddNewVisit() {
		var property_id = $('#txtnewpropertyid').val();

		if (!IsEmpty(property_id)) {
			if (document.getElementById('btnfeedback_' + property_id)) {
				var is_already_visited = $('#btnfeedback_' + property_id).hasClass('btn-danger');

				if (!is_already_visited) {
					var btn_obj = document.getElementById('btnfeedback_' + property_id);
					AddFeedback(btn_obj, property_id);
				}
			} else {
				var lead_id = $('#txtleadid').val();

				$.get(ajax_url, {
					response: 'TOGGLE_LEAD_PROPERTY_ASSOC',
					lead_id: lead_id,
					property_id: property_id,
					adhoc_flag: true
				}, function(result) {
					// alert(result);
					$('#tbody_assoc').append(result);
				}).error(function(err) {
					alert('error ' + err.responseText);
				});
			}

			document.getElementById('txtnewpropertyid').value = '0';
			document.getElementById('txtnewpropertycode').value = '';
		}
	}
	// 
	$(document).ready(function() {
    $('a[data-tab="properties"]').on('shown.bs.tab', function(e) {
        const contentContainer = $('#div_lead_property'); 
        const leadid = $(this).data('leadid'); 
		const match_str = $(this).data('match_str'); 
		const cond_str = $(this).data('cond_str'); 
		
        if (!contentContainer.data('loaded')) { 
            $.ajax({
                url: 'ajax_fetch_property.php', 
                type: 'GET',
                data: {
                    tab: 'properties',
                    id: leadid, 
					match_str:match_str,
					cond_str:cond_str
                },
                beforeSend: function() {
                    contentContainer.html('<div>Loading properties...</div>'); // loading spinner
                },
                success: function(data) {
                   // console.log("AJAX response:", data); 
                    contentContainer.html(data); // Populate tab content
                    contentContainer.data('loaded', true); // Mark as loaded
                },
                error: function(xhr, status, error) {
                    console.log("AJAX error:", error);
                    contentContainer.html('<div>Error loading properties. Please try again.</div>');
                }
            });
        }
    });
});


</script>