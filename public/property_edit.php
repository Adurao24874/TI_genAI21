<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Property';
if (isset($_GET["mode"])) $mode = $_GET["mode"];
else if (isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if (isset($_GET["id"])) $txtpropertyid = $_GET["id"];
else if (isset($_POST["txtpropertyid"])) $txtpropertyid = $_POST["txtpropertyid"];
else $mode = "A";

$is_popup = (!empty($_GET['is_popup'])) ? $_GET['is_popup'] : false; // triggers widget-mode

$disp_url = "property_disp.php";
$edit_url = "property_edit.php";
//DFA($_POST);
// $LOC_ARR  = GetXARRFromYID("select iLocID,vName from gen_location where cStatus='A'",3);
$AMENITY_ARR = array();
$AMENITY_ARR  = GetXARRFromYID("select iAmenityID,vTitle from gen_amenities where cStatus='A'", 3);


$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtpropertyid = '0';
	$txtcode = NextID("iPropertyID", "property"); // GetUniqueCode($txtpropertyid, $txtname, 'iPropertyID', 'cCode', 'property');
	$txtclientid = '0';
	$txtclientid_contact = '0';
	$cmbpropclassid = '0';
	$cmbzoneid = '0';
	$cmblocid = '0';
	$txtlocation = '';
	$txtlatitude = '';
	$txtlongitude = '';
	$txtdor = TODAY2;
	$txtarea = '0';
	$txtareabuiltup = '0';
	$txtprice = '0';
	$txtpricelisted = '0';
	$txtcomplex = '';
	$rddevelstatus = 'Y';
	$txtdpossession = '';
	$txtlayout = '';
	$txtoverview = '';
	$txtbrokerageperc = 2;
	$txtamenities = '';
	$rdcleartitle = 'Y';
	$rdliabilities = 'N';
	$txtliabilities = '';
	$txttags = '';
	$cmbuid_entry = $sess_user_id;
	$cmbuid_inspect = $sess_user_id;
	$txtdinspect = '';
	$txtsold = 'N';
	$txtdsold = '';
	$txtclientid_buyer = '0';
	$txtamt_sold = '0';
	$rdfeat = 'N';
	$txtlisted = '0';
	$txtdlastlist = '';
	$txtvisited = '0';
	$txtdlastvisit = '';
	$txtrank = 0;
	$rdstatus = 'A';
	$txtlandrate = '0';
	$txtnotes = '';
	$rdwebdisplay ='N';

	$form_mode = "I";
	$chkview = array();
} else if ($mode == 'I') {
	$txtpropertyid = NextID("iPropertyID", "property");
	$txtcode = db_input($_POST['txtcode']);
	$txtclientid = db_input($_POST['txtclientid']);
	$txtclientid_contact = db_input($_POST['txtclientid_contact']);
	$txtclientname = db_input($_POST['txtclientname']);
	$txtclientname_contact = db_input($_POST['txtclientname_contact']);
	$cmbpropclassid = db_input($_POST['cmbpropclassid']);
	$cmbzoneid = db_input($_POST['cmbzoneid']);
	$cmblocid = db_input($_POST['cmblocid']);
	$txtlocation = db_input($_POST['txtlocation']);
	$txtlatitude = db_input($_POST['txtlatitude']);
	$txtlongitude = db_input($_POST['txtlongitude']);
	$txtdor = ConvertFromDMYToYMD($_POST['txtdor']);
	$txtarea = db_input($_POST['txtarea']);
	$txtareabuiltup = db_input($_POST['txtareabuiltup']);
	$txtprice = db_input($_POST['txtprice']);
	$txtpricelisted = db_input($_POST['txtpricelisted']);
	$txtcomplex = db_input($_POST['txtcomplex']);
	$rddevelstatus = db_output2($_POST['rddevelstatus']);

	$txtdpossession = ConvertFromDMYToYMD($_POST['txtdpossession']);
	$txtdpossession = (!empty($txtdpossession) ? "'$txtdpossession'" : 'NULL');

	$txtlayout = db_input($_POST['txtlayout']);
	$txtoverview = db_input($_POST['txtoverview']);
	$txtbrokerageperc = db_input($_POST['txtbrokerageperc']);
	$txtamenities = db_input($_POST['txtamenities']);
	$rdcleartitle = db_input($_POST['rdcleartitle']);
	$rdliabilities = db_input($_POST['rdliabilities']);
	$txtliabilities = db_input($_POST['txtliabilities']);
	$txttags = db_input($_POST['txttags']);
	$cmbuid_entry = $sess_user_id; // db_input($_POST['cmbuid_entry']);
	$cmbuid_inspect = db_input($_POST['cmbuid_inspect']);

	$txtdinspect = ConvertFromDMYToYMD($_POST['txtdinspect']);
	$txtdinspect = (!empty($txtdinspect) ? "'$txtdinspect'" : 'NULL');

	$txtsold = db_input($_POST['txtsold']);
	$txtdsold = ConvertFromDMYToYMD($_POST['txtdsold']);
	$txtdsold = (!empty($txtdsold) ? "'$txtdsold'" : 'NULL');

	$txtclientid_buyer = db_input($_POST['txtclientid_buyer']);
	$rdfeat = db_input($_POST['rdfeat']);
	$txtamt_sold = db_input($_POST['txtamt_sold']);
	$txtlisted = '0';
	$txtdlastlist = empty($txtdlastlist) ? "NULL" : "'$txtdlastlist'";
	$txtvisited = '0';
	//$txtdlastvisit = "NULL";
	$txtdlastvisit = empty($txtdlastvisit) ? "NULL" : "'$txtdlastvisit'";
	$txtrank = 0;
	$rdstatus = db_input($_POST["rdstatus"]);
	$rdwebdisplay = db_input($_POST["rdwebdisplay"]) ?? 'N';
	$txtlandrate = db_input($_POST['txtlandrate']);
	$txtnotes = db_input($_POST['txtnotes']);

	if (empty($txtcode))
		$txtcode = $txtpropertyid;

	$flag = IsUniqueEntry('iPropertyID', 0, 'cCode', $txtcode, 'property');
	if (!$flag)
		$txtcode = $txtpropertyid;

	$txtclientid = QuickAddClient($txtclientname, 'S');					// if(empty($txtclientid))		
	$txtclientid_contact = QuickAddClient($txtclientname_contact, 'S');	// if(empty($txtclientid_contact))	

	$q = "insert into property values($txtpropertyid, '$txtcode', $txtclientid, $txtclientid_contact, $cmbpropclassid, $cmbzoneid, $cmblocid, '$txtlocation', '$txtlatitude', '$txtlongitude', '$txtdor', $txtarea, $txtareabuiltup, $txtprice, $txtpricelisted, '$txtcomplex', '$rddevelstatus', $txtdpossession, '$txtlayout', '$txtoverview', '$txtbrokerageperc', '$txtamenities', '$rdcleartitle', '$rdliabilities', '$txtliabilities', '$txttags', $cmbuid_entry, $cmbuid_inspect, $txtdinspect, '$txtsold', $txtdsold, $txtclientid_buyer, '$txtamt_sold', '$rdfeat', $txtlisted, $txtdlastlist, $txtvisited, $txtdlastvisit, $txtpropertyid, '$rdstatus', $txtlandrate, '$txtnotes','$rdwebdisplay')";
	$r = sql_query($q, 'P_E.63');

	LogThis(0, $txtpropertyid, 'P', 'New Property Listed! ' . $txtcode);
	$_SESSION[PROJ_SESSION_ID]->success_info = "Property Details Successfully Inserted";
} else if ($mode == 'E') {
	$q = "select * from property where iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'P_E.64');
	if (!sql_num_rows($r)) {
		header("location: $edit_url?is_popup=$is_popup");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtcode = db_output2($o->cCode);
	$txtclientid = db_output2($o->iClientID);
	$txtclientid_contact = db_output2($o->iClientID_contact);
	$cmbpropclassid = db_output2($o->iPropClassID);
	$cmbzoneid = db_output2($o->iZoneID);
	$cmblocid = db_output2($o->iLocID);
	$txtlocation = db_output2($o->vLocation);
	$txtlatitude = db_output2($o->vLatitude);
	$txtlongitude = db_output2($o->vLongitude);
	$txtdor = ConvertFromYMDToDMY($o->dDor);
	$txtarea = db_output2($o->iArea);
	$txtareabuiltup = db_output2($o->iAreaBuiltUp);
	$txtprice = db_output2($o->iPrice);
	$txtpricelisted = db_output2($o->iPriceListed);
	$txtcomplex = db_output2($o->vComplexName);
	$rddevelstatus = db_output2($o->cDevelStatus);
	$txtdpossession = ConvertFromYMDToDMY($o->dPossessionDate);
	$txtlayout = db_output2($o->vLayout);
	$txtoverview = db_output2($o->vOverview);
	$txtbrokerageperc = db_output2($o->fBrokeragePerc);
	$txtamenities = db_output2($o->vAmenities);
	$rdcleartitle = db_output2($o->cClearTitle);
	$rdliabilities = db_output2($o->cLiabilities);
	$txtliabilities = db_output2($o->vLiabilitiesDesc);
	$txttags = db_output2($o->vTags);
	$cmbuid_entry = db_output2($o->iUID_entry);
	$cmbuid_inspect = db_output2($o->iUID_Inspected);
	$txtdinspect = ConvertFromYMDToDMY($o->dInspection);
	$txtsold = db_output2($o->cSold);
	$txtdsold = ConvertFromYMDToDMY($o->dSold);
	$txtclientid_buyer = db_output2($o->iClientID_Buyer);
	$txtamt_sold = db_output2($o->fAmtSold);
	$rdfeat = db_output2($o->cFeature);
	$txtlisted = db_output2($o->iListed);
	$txtdlastlist = db_output2($o->dLastList);
	$txtvisited = db_output2($o->iVisited);
	$txtdlastvisit = db_output2($o->dLastVisit);
	$txtrank = $o->iRank;
	$rdstatus = $o->cStatus;
	$rdwebdisplay = $o->cWebsiteDisplay;
	$txtlandrate = db_output2($o->fLandRate);
	$txtnotes = db_output2($o->vNotes);

	$form_mode = "U";
	$chkview = GetXArrFromYID("select iViewID from property_views where iPropertyID=$txtpropertyid");
} else if ($mode == 'U') {
	$txtclientid = db_input($_POST['txtclientid']);
	$txtclientid_contact = db_input($_POST['txtclientid_contact']);
	$txtclientname = db_input($_POST['txtclientname']);
	$txtclientname_contact = db_input($_POST['txtclientname_contact']);
	$txtcode = db_input($_POST['txtcode']);
	$cmbpropclassid = db_input($_POST['cmbpropclassid']);
	$cmbzoneid = db_input($_POST['cmbzoneid']);
	$cmblocid = db_input($_POST['cmblocid']);
	$txtlocation = db_input($_POST['txtlocation']);
	$txtlatitude = db_input($_POST['txtlatitude']);
	$txtlongitude = db_input($_POST['txtlongitude']);
	$txtdor = ConvertFromDMYToYMD($_POST['txtdor']);
	$txtarea = db_input($_POST['txtarea']);
	$txtareabuiltup = db_input($_POST['txtareabuiltup']);
	$txtprice = db_input($_POST['txtprice']);
	$txtpricelisted = db_input($_POST['txtpricelisted']);
	$txtcomplex = db_input($_POST['txtcomplex']);
	$rddevelstatus = db_input($_POST['rddevelstatus']);
	$txtdpossession = ConvertFromDMYToYMD($_POST['txtdpossession']);
	$txtdpossession = (!empty($txtdpossession) ? "'$txtdpossession'" : 'NULL');
	$txtlayout = db_input($_POST['txtlayout']);
	$txtoverview = db_input($_POST['txtoverview']);
	$txtbrokerageperc = db_input($_POST['txtbrokerageperc']);
	$txtamenities = db_input($_POST['txtamenities']);
	$rdcleartitle = db_input($_POST['rdcleartitle']);
	$rdliabilities = db_input($_POST['rdliabilities']);
	$txtliabilities = db_input($_POST['txtliabilities']);
	$txttags = db_input($_POST['txttags']);
	// $cmbuid_entry = db_input($_POST['cmbuid_entry']);
	$cmbuid_inspect = db_input($_POST['cmbuid_inspect']);
	$txtdinspect = ConvertFromDMYToYMD($_POST['txtdinspect']);
	$txtdinspect = (!empty($txtdinspect) ? "'$txtdinspect'" : 'NULL');
	$txtsold = db_input($_POST['txtsold']);
	$txtdsold = ConvertFromDMYToYMD($_POST['txtdsold']);
	$txtdsold = (!empty($txtdsold) ? "'$txtdsold'" : 'NULL');
	$txtclientid_buyer = db_input($_POST['txtclientid_buyer']);
	$txtamt_sold = db_input($_POST['txtamt_sold']);
	$rdfeat = db_output2($_POST['rdfeat']);
	$rdstatus = db_input($_POST["rdstatus"]);
	$rdwebdisplay = db_input($_POST["rdwebdisplay"]) ?? 'N';
	$txtlandrate = db_input($_POST['txtlandrate']);
	$txtnotes = db_input($_POST['txtnotes']);

	$old_clientid = $txtclientid;
	$old_clientid_contact = $txtclientid_contact;
	$old_pricelisted = $txtpricelisted;
	$q = "select iClientID, iPriceListed from property where iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'P_E.202');
	if (sql_num_rows($r)) {
		$o = sql_fetch_object($r);
		$old_clientid = $o->iClientID;
		$old_pricelisted = $o->iPriceListed;
	}

	$txtclientid = QuickAddClient($txtclientname, 'S');					// if(empty($txtclientid))		
	$txtclientid_contact = QuickAddClient($txtclientname_contact, 'S');	// if(empty($txtclientid_contact))	


	// tracking client changes
	$txtclient_name = db_input($_POST['txtclientname']);
	$txtclient_phone = db_input($_POST['txtclient_phone']);
	$txtclient_mobile = db_input($_POST['txtclient_mobile']);
	$txtclient_email = db_input($_POST['txtclient_email']);
	LogClientChanges($txtclientid, $old_clientid, $txtclient_name, $txtclient_phone, $txtclient_mobile, $txtclient_email);

	// tracking client_contact changes
	$txtclient_name = db_input($_POST['txtclientname_contact']);
	$txtclient_phone = db_input($_POST['txtclient_phone_contact']);
	$txtclient_mobile = db_input($_POST['txtclient_mobile_contact']);
	$txtclient_email = db_input($_POST['txtclient_email_contact']);
	LogClientChanges($txtclientid_contact, $old_clientid_contact, $txtclient_name, $txtclient_phone, $txtclient_mobile, $txtclient_email);

	$flag = IsUniqueEntry('iPropertyID', $txtpropertyid, 'cCode', $txtcode, 'property');
	if (!$flag)
		$txtcode = $txtpropertyid;

	$q = "update property set iClientID=$txtclientid,cCode = '$txtcode', iClientID_contact=$txtclientid_contact, iPropClassID=$cmbpropclassid, iZoneID=$cmbzoneid, iLocID=$cmblocid, vLocation='$txtlocation', vLatitude='$txtlatitude', vLongitude='$txtlongitude', dDor='$txtdor', iArea=$txtarea, iAreaBuiltUp=$txtareabuiltup, iPrice=$txtprice, iPriceListed=$txtpricelisted, vComplexName='$txtcomplex', cDevelStatus='$rddevelstatus', dPossessionDate=$txtdpossession, vLayout='$txtlayout', vOverview='$txtoverview', fBrokeragePerc=$txtbrokerageperc, vAmenities='$txtamenities', cClearTitle='$rdcleartitle', cLiabilities='$rdliabilities', vLiabilitiesDesc='$txtliabilities', vTags='$txttags', iUID_Inspected=$cmbuid_inspect, dInspection=$txtdinspect, cSold='$txtsold', dSold=$txtdsold, iClientID_Buyer=$txtclientid_buyer, fAmtSold=$txtamt_sold, cFeature='$rdfeat', cStatus='$rdstatus', fLandRate=$txtlandrate, vNotes='$txtnotes', cWebsiteDisplay='$rdwebdisplay' where iPropertyID=$txtpropertyid"; // , iUID_entry=$cmbuid_entry
	$r = sql_query($q, 'P_E.115');

	if ($flag == 1 || $flag == 2)
		$_SESSION[PROJ_SESSION_ID]->success_info = "Property Details Successfully Updated";
	else
		$_SESSION[PROJ_SESSION_ID]->error_info = "Code Already In Use!";

	if (floatval($old_pricelisted) != floatval($txtpricelisted)) {
		$desc = ($old_pricelisted < $txtpricelisted) ? 'Listed Price INCREASED to ' . floatval($txtpricelisted) . ' Cr' : 'Listed Price DECREASED to ' . floatval($txtpricelisted) . ' Cr';
		LogThis(0, $txtpropertyid, 'P', $desc);
	}
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$chk_arr['List'] = GetXFromYID("select count(*) from lead_property where iPropertyID=$txtpropertyid");
	//	$chk_arr['Order'] = GetXFromYID("select count(*) from orders where iPropertyID=$txtpropertyid");
	//	$chk_arr['Quote'] = GetXFromYID("select count(*) from quote where iPropertyID=$txtpropertyid");

	if (!array_sum($chk_arr)) {
		$q = "delete from property_pics where iPropertyID=$txtpropertyid";
		$r = sql_query($q, 'P_E.142');

		$q = "delete from property_docs where iPropertyID=$txtpropertyid";
		$r = sql_query($q, 'P_E.142');

		$q = "delete from property where iPropertyID=$txtpropertyid";
		$r = sql_query($q, 'P_E.142');

		//		$q = "delete from property where iPropertyID=$txtpropertyid";
		//		$r = sql_query($q, 'P_E.142');

		$_SESSION[PROJ_SESSION_ID]->success_info = "Property Details Successfully Deleted";

		if ($is_popup) {
			require_once("load.quickjs.php");
?>
			<script type="text/javascript">
				F5(true);
			</script>
		<?php
			exit;
		}

		$loc_str = $edit_url . "?mode=E&id=$txtpropertyid";
	} else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Property Details Could Not Be Deleted Because of Existing " . (CHK_ARR2Str($chk_arr)) . " Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtpropertyid";	
	header("location:" . $loc_str);
	exit;
}

if ($mode == "I" || $mode == "U") {
	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;

	SetPropertyIndex();

	$q = "delete from property_views where iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'P_E.238');

	$chkview = array();
	if (isset($_POST['chkview'])) {
		$chkview = $_POST['chkview'];

		$q_str = '';
		foreach ($chkview as $view_id)
			$q_str .= ", ($txtpropertyid, $view_id)";

		$q = "insert into property_views values " . substr($q_str, 1);
		$r = sql_query($q, 'P_E.247');
	}

	SetPropertyStats($txtpropertyid);

	if ($is_popup) {
		require_once("load.quickjs.php");
		?>
		<script type="text/javascript">
			F5(true);
		</script>
<?php
		exit;
	}

	if ($add == "Y") $loc_str = $edit_url;
	else if ($mode == "I") $loc_str = $disp_url;
	else $loc_str = $edit_url . "?mode=E&id=$txtpropertyid";

	header("location:" .  $edit_url . "?mode=E&id=$txtpropertyid");
	exit;
}

$txtclientname = $txtclient_phone = $txtclient_mobile = $txtclient_email = '';
if (!empty($txtclientid)) {
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
	$r = sql_query($q, 'P_E.276');
	if (sql_num_rows($r))
		list($txtclientname, $txtclient_phone, $txtclient_mobile, $txtclient_email) = sql_fetch_row($r);
}

$txtclientname_contact = $txtclient_phone_contact = $txtclient_mobile_contact = $txtclient_email_contact = '';
if (!empty($txtclientid_contact)) {
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid_contact";
	$r = sql_query($q, 'P_E.276');
	if (sql_num_rows($r))
		list($txtclientname_contact, $txtclient_phone_contact, $txtclient_mobile_contact, $txtclient_email_contact) = sql_fetch_row($r);
}

$propclass_name = $loc_name = $zone_name = $view_name_str = '';
$chk_view_arr = array();

if (isset($PROPCLASS_ARR[$cmbpropclassid])) $propclass_name = $PROPCLASS_ARR[$cmbpropclassid]['name'];
if (isset($LOC_ARR[$cmblocid])) $loc_name = $LOC_ARR[$cmblocid]['name'];
if (isset($ZONE_ARR[$cmbzoneid])) $zone_name = $ZONE_ARR[$cmbzoneid]['name'];

foreach ($VIEW_ARR as $view_id => $V) {
	$chk_view_arr[$view_id] = $V['text'];

	if (isset($chkview[$view_id]))
		$view_name_str .= ', ' . $V['text'];
}

$txtclientname_buyer = (!empty($txtclientid_buyer)) ? GetXFromYID("select vName from client where iClientID=$txtclientid_buyer") : '';

$PAGE_TITLE = '#' . $txtcode;
$PAGE_TITLE_TMP = '';

if (!empty($propclass_name)) $PAGE_TITLE .= ' - ' . $propclass_name;
if ($txtlocation != '')		$PAGE_TITLE .= ', ' . $txtlocation;

if (!empty($txtpricelisted)) $PAGE_TITLE_TMP .= ' | Price: ' . floatval($txtpricelisted) . ' Cr';
if (!empty($txtarea)) 		$PAGE_TITLE_TMP .= ' | Area: ' . FormatNumber($txtarea) . ' m<sup>2</sup>';
if (!empty($txtareabuiltup)) $PAGE_TITLE_TMP .= ' | BUA: ' . FormatNumber($txtareabuiltup) . ' m<sup>2</sup>';
if ($PAGE_TITLE_TMP != '')		$PAGE_TITLE .= ' (' . substr($PAGE_TITLE_TMP, 2) . ')';

$PAGE_SUB_TITLE = '';
if (!empty($loc_name))	$PAGE_SUB_TITLE .= ' - ' . $loc_name;
if (!empty($zone_name))	$PAGE_SUB_TITLE .= ' - ' . $zone_name;
if ($view_name_str != '')	$PAGE_SUB_TITLE .= $view_name_str; // ', '.implode(', ', $view_name_arr);
if ($PAGE_SUB_TITLE != '') $PAGE_SUB_TITLE = substr($PAGE_SUB_TITLE, 2);

$lpid_arr = $lp_data = $lead_data = array();
if ($mode == 'E') {
	$qx = "select pl.iUID_list, pl.dtList, pl.iUID_visit, pl.dVisit, pl.cReaction, pl.vNotes as PL_NOTES, l.*, c.vName, c.vLocation, c.vAddress
			from lead_property as pl, leads as l, client as c where pl.iLeadID=l.iLeadID and pl.iPropertyID=$txtpropertyid and l.iClientID=c.iClientID
			order by dVisit desc, dtList desc";
	$rx = sql_query($qx, 'P_E.353');
	$lp_data = sql_get_data($rx);

	foreach ($lp_data as $tmp)
		$lpid_arr[$tmp->iLeadID] = $tmp->iLeadID;

	$q_str = '';
	// if($cmbpropclassid) $q_str .= " or iPropClassID=$cmbpropclassid";
	// if($cmblocid) $q_str .= " or iLocID=$cmblocid";

	//	if($cmbpropclassid)	$q_str .= " or l.iLeadID in (select distinct(iLeadID) from lead_propclass where iPropClassID=$cmbpropclassid)";
	//	if($cmblocid) 		$q_str .= " or l.iLeadID in (select distinct(iLeadID) from lead_locations where iLocID=$cmblocid)";
	if ($cmbzoneid) $q_str .= " or iZoneID in ($cmbzoneid, 0) ";
	//	if($q_str != '') $q_str = " or (".substr($q_str, 3).") ";

	if ($txtpricelisted > 0) $q_str .= "and ((iBudget_min=0 or iBudget_min<=$txtpricelisted) and (iBudget_max=0 or iBudget_max>=$txtpricelisted))";

	//	if(count($chkview))
	//	{
	//		$lead_view_id_arr = GetXArrFromYID("select distinct(iLeadID) from lead_views where iViewID in (".implode(', ', $chkview).")");
	//		if(count($lead_view_id_arr)) $q_str .= " or iLeadID in (".implode(',', $lead_view_id_arr).")";
	//	}
	// var_dump($cmbpropclassid);	
	if (true || $q_str != '') {
		$q_str2 = (count($lpid_arr)) ? " and l.iLeadID not in (" . implode(', ', $lpid_arr) . ")" : "";
		// $qx = "select l.*, c.vName, c.vLocation, c.vAddress, c.vLandline, c.vMobile, c.vEmail from lead as l, client as c where l.iClientID=c.iClientID and (".substr($q_str, 3).") $q_str2 order by dtLead desc";
		$qx = "select l.*, c.vName, c.vLocation, c.vAddress, c.vLandline, c.vMobile, c.vEmail 
			from leads as l left join client as c on l.iClientID=c.iClientID";

		if (!empty($cmbpropclassid))	$qx .= " left outer join lead_propclass as l_p on l.iLeadID=l_p.iLeadID and l_p.iPropClassID=$cmbpropclassid ";
		if (!empty($cmblocid))		$qx .= " left outer join lead_locations as l_l on l.iLeadID=l_l.iLeadID and l_l.iLocID=$cmblocid ";
		//		if(count($chkview))	$qx .= " left outer join lead_view as l_v on l.iLeadID=l_v.iLeadID and l_v.iViewID in (".implode(', ', $chkview).") ";

		$qx .= " where 1 " . ($q_str != '' ? 'and (' . substr($q_str, 3) . ')' : '') . " $q_str2 order by dtLead desc";
		$rx = sql_query($qx, 'P_E.453');
		$lead_data = sql_get_data($rx);
	}
}
$lp_data_len = count($lp_data);
$lead_data_len = count($lead_data);

$is_property_docs_widget = $is_property_pics_widget =  $is_property_wesite_widget = true;
$property_docs_widget_property_id = $property_pics_widget_property_id= $property_wesite_widget_property_id = $txtpropertyid;
?>
<?php include_once("load.header.php"); ?>
<link rel="stylesheet" href="assets/js/flex-slider/flexslider.css" type="text/css" media="screen" />

<script src="assets/js/flex-slider/modernizr.js"></script>
<h3 <?php if ($txtsold == 'Y') echo 'style="text-decoration:line-through;"'; ?>>&nbsp;<?php echo ($rdfeat == 'Y') ? '<span title="Hot Property" class="btn btn-sm btn-warning"><i class="fa fa-fire"></i></span>' : '<i class="fa fa-angle-right"></i>'; ?> <?php echo $PAGE_TITLE; ?>
	<?php
	if ($mode == 'E') {
		$is_this_property_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P'][$txtpropertyid])) ? true : false;
	?>
		<div class="pull-right">
			<button class="btn btn-sm <?php echo ($is_this_property_in_cart) ? 'btn-danger' : 'btn-success'; ?>" title="<?php echo ($is_this_property_in_cart) ? 'Remove From List' : 'Add To List'; ?>" onclick="ShortList(this, 'P', <?php echo $txtpropertyid; ?>);"> <i class="fa fa-shopping-cart"></i> </button>
			<a href="lead_dat_edit.php?property_id=<?php echo $txtpropertyid; ?>&is_popup=1" name="quick_popup" iframe_width="80%" iframe_height="80%" class="btn btn-sm btn-success"><i class="fa fa-plus"></i> Add To Lead</a>

			<?php
			if ($txtclientid) {
			?>
				<a href="client_edit.php?mode=E&id=<?php echo $txtclientid; ?>" class="btn btn-sm btn-primary"> <i class="fa fa-search"></i> View Owner</a>
			<?php
			}

			if ($txtclientid_contact) {
			?>
				<a href="client_edit.php?mode=E&id=<?php echo $txtclientid_contact; ?>" class="btn btn-sm btn-primary"> <i class="fa fa-search"></i> View Contact</a>
			<?php
			}
			?>
		</div>
	<?php
	}
	?>
</h3>
<script type="text/javascript">
	function AutoCheck() {
		id = document.getElementById('txtcode').value;

		jQuery.get("includes/ajax.inc.php", {
			response: 'CHECK_THIS',
			id: id,
			rand: parseInt(Math.random() * 99999999)
		}, function(results) {
			if (results == 1)
				jQuery(document.getElementById('txtcode')).addClass('btn-danger').switchClass('btn-danger', '', 5000);
			else if (results == 2)
				jQuery(document.getElementById('txtcode')).addClass('btn-success').switchClass('btn-success', '', 5000);
		});
	}
</script>
<h5><?php echo $PAGE_SUB_TITLE; ?></h5>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-lg-12 mt">
		<div class="row content-panel">
			<?php
			$pdoc_count = $ppic_count = 0;
			if ($mode == 'E') {
				$pdoc_count = GetXFromYID("select count(*) from property_docs where iPropertyID=$txtpropertyid");
				$ppic_count = GetXFromYID("select count(*) from property_pics where iPropertyID=$txtpropertyid");
			?>
				<div class="panel-heading">
					<ul class="nav nav-tabs nav-justified">
						<li class="active"> <a data-toggle="tab" href="#overview">Details</a> </li>
						<li> <a data-toggle="tab" href="#div_property_pics"><?php echo $ppic_count; ?> Pictures</a> </li>
						<li> <a data-toggle="tab" href="#div_property_docs"><?php echo $pdoc_count; ?> Documents</a> </li>
						<li> <a data-toggle="tab" href="#div_visits"><?php echo $lp_data_len; ?> Site Visits</a> </li>
						<li> <a data-toggle="tab" href="#div_lead_matches"><?php echo $lead_data_len; ?> Matching Leads</a> </li>
						<?php
						//if($rdwebdisplay=='Y'){	
						?>
						<li> <a data-toggle="tab" href="#div_website_details">Website Details</a> </li>
					<?php //} ?>
					</ul>
				<?php
			}
				?>
				<!--/panel-heading -->
				<div class="tab-content" style="margin-top:0px;padding-top:0px;">
					<div id="overview" class="tab-pane active">
						<div class="content-panel" id="div_edit" <?php if ($mode == 'E') { ?>style="display:none;" <?php } ?>>
							<div class="form">
								<form name="frm_property" id="frm_property" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
									<input type="hidden" name="add_mode" value="N" />
									<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
									<input type="hidden" name="txtpropertyid" id="txtpropertyid" value="<?php echo $txtpropertyid; ?>">
									<input type="hidden" name="txtlatitude" id="txtlatitude" value="<?php echo $txtlatitude; ?>">
									<input type="hidden" name="txtlongitude" id="txtlongitude" value="<?php echo $txtlongitude; ?>">
									<div class="form-group">
										<label for="txtcode" class="col-sm-2 control-label lbl_txt">Code :</label>
										<div class="col-sm-4">
											<!--<input type="text" name="txtcode" class="form-control" id="txtcode" value="<?php echo $txtcode; ?>" required />-->
											<input type="text" name="txtcode" id="txtcode" class="form-control opt_auto" opt_auto_src="auto_check" opt_id="txtcode" value="<?php echo $txtcode; ?>" onblur="AutoCheck(this)" required />
										</div>
										<label for="txtsold" class="col-sm-2 control-label lbl_txt">Hot Property :</label>
										<div class="col-sm-2"><?php echo FillRadios($rdfeat, 'rdfeat', $YN_ARR, '', 'B'); ?></div>
										<div class="col-sm-1 col-sm-offset-1" align="center"> <a href="#" onClick="SwitchTabs('div_edit', 'div_view'); return false;">display view</a> </div>
									</div>
									<div class="form-group">
										<label for="cmblocid" class="col-sm-2 control-label lbl_txt">Location :</label>
										<div class="col-sm-4"><?php echo FillTreeCombo($cmblocid, 'cmblocid', 'COMBO', '0', $LOC_ARR); ?></div>
										<label for="txtlocation" class="col-sm-2 control-label lbl_txt">Area/ Waddo :</label>
										<div class="col-sm-4">
											<input type="text" name="txtlocation" class="form-control" id="txtlocation" value="<?php echo $txtlocation; ?>" />
										</div>
									</div>
									<div class="form-group">
										<label for="cmbpropclassid" class="col-sm-2 control-label lbl_txt">Type :</label>
										<div class="col-sm-4"><?php echo FillTreeCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO', '0', $PROPCLASS_ARR); ?></div>
										<label for="cmbzoneid" class="col-sm-2 control-label lbl_txt">Zone :</label>
										<div class="col-sm-4"> <?php echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); ?> </div>
									</div>
									<div class="form-group">
										<label for="txtclientname" class="col-sm-2 control-label lbl_txt">Owner's Name :</label>
										<div class="col-sm-4">
											<input type="hidden" name="txtclientid" id="txtclientid" value="<?php echo $txtclientid; ?>">
											<input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" opt_auto_src="auto_client" />
										</div>
										<label for="txtbrokerageperc" class="col-sm-2 control-label lbl_txt">Brokerage Fee :</label>
										<div class="col-sm-2">
											<div class="input-group">
												<input type="text" name="txtbrokerageperc" class="form-control txtnum" id="txtbrokerageperc" value="<?php echo $txtbrokerageperc; ?>" />
												<label for="txtbrokerageperc" class="input-group-addon">%</label>
											</div>
										</div>
									</div>
									<div class="form-group">
										<label for="txtclient_phone" class="col-sm-2 control-label lbl_txt">Phone :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_phone" class="form-control" id="txtclient_phone" value="<?php echo $txtclient_phone; ?>" />
										</div>
										<label for="txtclient_mobile" class="col-sm-2 control-label lbl_txt">Mobile :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_mobile" class="form-control" id="txtclient_mobile" value="<?php echo $txtclient_mobile; ?>" />
										</div>
										<label for="txtclient_email" class="col-sm-2 control-label lbl_txt">E-mail :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_email" class="form-control" id="txtclient_email" value="<?php echo $txtclient_email; ?>" />
										</div>
									</div>
									<div class="form-group">
										<label for="txtclientname_contact" class="col-sm-2 control-label lbl_txt">Contact Person :</label>
										<div class="col-sm-4">
											<input type="hidden" name="txtclientid_contact" id="txtclientid_contact" value="<?php echo $txtclientid_contact; ?>">
											<input type="text" name="txtclientname_contact" class="form-control opt_auto" id="txtclientname_contact" value="<?php echo $txtclientname_contact; ?>" opt_id="txtclientid_contact" opt_auto_src="auto_client" />
										</div>
									</div>
									<div class="form-group">
										<label for="txtclient_phone_contact" class="col-sm-2 control-label lbl_txt">Phone :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_phone_contact" class="form-control" id="txtclient_phone_contact" value="<?php echo $txtclient_phone_contact; ?>" />
										</div>
										<label for="txtclient_mobile_contact" class="col-sm-2 control-label lbl_txt">Mobile :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_mobile_contact" class="form-control" id="txtclient_mobile_contact" value="<?php echo $txtclient_mobile_contact; ?>" />
										</div>
										<label for="txtclient_email_contact" class="col-sm-2 control-label lbl_txt">E-mail :</label>
										<div class="col-sm-2">
											<input type="text" name="txtclient_email_contact" class="form-control" id="txtclient_email_contact" value="<?php echo $txtclient_email_contact; ?>" />
										</div>
									</div>
									<div class="form-group">
										<label for="txtarea" class="col-sm-2 control-label lbl_txt">Plot/ Land Area (m<sup>2</sup>):</label>
										<div class="col-sm-1">
											<input type="text" name="txtarea" class="form-control txtnum" id="txtarea" value="<?php echo $txtarea; ?>" />
										</div>
										<label for="txtareabuiltup" class="col-sm-2 control-label lbl_txt">Built Up Area (m<sup>2</sup>):</label>
										<div class="col-sm-1">
											<input type="text" name="txtareabuiltup" class="form-control txtnum" id="txtareabuiltup" value="<?php echo $txtareabuiltup; ?>" />
										</div>
									</div>
									<div class="form-group">
										<label for="txtprice" class="col-sm-2 control-label lbl_txt">Price (Cr):</label>
										<div class="col-sm-1">
											<input type="text" name="txtprice" class="form-control txtnum" id="txtprice" value="<?php echo floatval($txtprice); ?>" />
										</div>
										<label for="txtpricelisted" class="col-sm-2 control-label lbl_txt">Listed Price (Cr):</label>
										<div class="col-sm-1">
											<input type="text" name="txtpricelisted" class="form-control txtnum" id="txtpricelisted" value="<?php echo floatval($txtpricelisted); ?>" />
										</div>
										<label for="txtlandrate" class="col-sm-2 control-label lbl_txt">Land Rate (INR/ m<sup>2</sup>):</label>
										<div class="col-sm-1">
											<input type="text" name="txtlandrate" class="form-control txtnum" id="txtlandrate" value="<?php echo floatval($txtlandrate); ?>" />
										</div>
									</div>
									<div class="form-group">
										<label for="txtnotes" class="col-sm-2 control-label lbl_txt">Notes:</label>
										<div class="col-sm-9">
											<textarea name="txtnotes" id="txtnotes" class="form-control"><?php echo $txtnotes; ?></textarea>
										</div>
									</div>
									<div class="form-group">
										<label for="txtcomplex" class="col-sm-2 control-label lbl_txt">Complex Name:</label>
										<div class="col-sm-8">
											<input type="text" name="txtcomplex" id="txtcomplex" class="form-control" value="<?php echo $txtcomplex; ?>" />
										</div>
									</div>
									<div class="form-group">
										<label for="rddevelstatus" class="col-sm-2 control-label lbl_txt">Development :</label>
										<div class="col-sm-4"><?php echo FillRadios($rddevelstatus, 'rddevelstatus', $PROP_DEVPT_ARR, '', 'B'); ?></div>
										<label for="txtdpossession" class="col-sm-2 control-label lbl_txt">Completion/ Possession Date :</label>
										<div class="col-sm-2">
											<div class="input-group">
												<input id="txtdpossession" class="datepicker form-control" value="<?php echo $txtdpossession; ?>" name="txtdpossession" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="months" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
												<div class="input-group-btn">
													<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdpossession"><i class="fa fa-remove"></i></button>
												</div>
											</div>
										</div>
									</div>
									<div class="form-group">
										<label class="col-sm-2 control-label lbl_txt">Views/ Surroundings:</label>
										<div class="col-sm-8"> <?php echo FillCheckboxList($chkview, 'chkview[]', $chk_view_arr); ?> </div>
									</div>
									<div class="form-group">
										<label for="txtlayout" class="col-sm-2 control-label lbl_txt">Layout :</label>
										<div class="col-sm-10">
											<textarea name="txtlayout" id="txtlayout" class="form-control"><?php echo $txtlayout; ?></textarea>
										</div>
									</div>
									<div class="form-group">
										<label for="txtoverview" class="col-sm-2 control-label lbl_txt">Overview :</label>
										<div class="col-sm-10">
											<textarea name="txtoverview" id="txtoverview" class="form-control"><?php echo $txtoverview; ?></textarea>
										</div>
									</div>
									<div class="form-group">
										<label for="txtamenities" class="col-sm-2 control-label lbl_txt">Amenities :</label>
										<div class="col-sm-10">
											<textarea name="txtamenities" id="txtamenities" class="form-control"><?php echo $txtamenities; ?></textarea>
										</div>
									</div>
									<div class="form-group">
										<label for="rdcleartitle" class="col-sm-2 control-label lbl_txt">Title Certified :</label>
										<div class="col-sm-4"><?php echo FillRadios($rdcleartitle, 'rdcleartitle', $YN_ARR, '', 'B'); ?></div>
										<label for="rdliabilities" class="col-sm-2 control-label lbl_txt">Liabilities/ Encumbrances :</label>
										<div class="col-sm-4"><?php echo FillRadios($rdliabilities, 'rdliabilities', $YN_ARR, '', 'B'); ?></div>
									</div>
									<div class="form-group">
										<label for="txtliabilities" class="col-sm-2 control-label lbl_txt">Liabilities :</label>
										<div class="col-sm-10">
											<textarea name="txtliabilities" id="txtliabilities" class="form-control"><?php echo $txtliabilities; ?></textarea>
										</div>
									</div>
									<div class="form-group">
										<label for="txtdor" class="col-sm-2 control-label lbl_txt">Data Entry On :</label>
										<div class="col-sm-2">
											<div class="input-group">
												<input id="txtdor" class="datepicker form-control" value="<?php echo $txtdor; ?>" name="txtdor" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
												<div class="input-group-btn">
													<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdor"><i class="fa fa-remove"></i></button>
												</div>
											</div>
										</div>
										<label class="col-sm-2 control-label"><strong>By </strong><?php echo (isset($USER_ARR[$cmbuid_entry])) ? $USER_ARR[$cmbuid_entry]['name'] : NA; ?></label>
										<label for="txtdinspect" class="col-sm-2 control-label lbl_txt">Inspected On :</label>
										<div class="col-sm-2">
											<div class="input-group">
												<input id="txtdinspect" class="datepicker form-control" value="<?php echo $txtdinspect; ?>" name="txtdinspect" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
												<div class="input-group-btn">
													<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdinspect"><i class="fa fa-remove"></i></button>
												</div>
											</div>
										</div>
										<div class="col-sm-2"><?php echo FillCombo($cmbuid_inspect, 'cmbuid_inspect', 'COMBO2', '0', $USER_ARR); ?></div>
									</div>
									<div class="form-group">
										<label for="txtdinspect" class="col-sm-2 control-label lbl_txt">Tags :</label>
										<div class="col-sm-8">
											<input id="txttags" class="form-control opt_auto_multi" value="<?php echo $txttags; ?>" name="txttags" type="text" opt_auto_src="auto_tags" />
										</div>
									</div>
									<div class="form-group">
										<label for="txtsold" class="col-sm-2 control-label lbl_txt">Property Status :</label>
										<div class="col-sm-2"><?php echo FillRadios($rdstatus, 'rdstatus', $PROPERTY_STATUS_ARR, '', 'B'); ?></div>
									</div>
									<div class="form-group">
										<label for="txtsold" class="col-sm-2 control-label lbl_txt">Sale Details :</label>
										<div class="col-sm-2"><?php echo FillRadios($txtsold, 'txtsold', $YN_ARR, '', 'B'); ?></div>


										<label for="txtamt_sold" class="col-sm-1 control-label lbl_txt">Amount :</label>
										<div class="col-sm-2">
											<div class="input-group">
												<input type="text" name="txtamt_sold" class="form-control txtnum" id="txtamt_sold" value="<?php echo $txtamt_sold; ?>" />
												<label for="txtamt_sold" class="input-group-addon">Cr</label>
											</div>
										</div>



										<label for="txtdsold" class="col-sm-1 control-label lbl_txt">On :</label>
										<div class="col-sm-3">
											<div class="input-group">
												<input id="txtdsold" class="datepicker form-control" value="<?php echo $txtdsold; ?>" name="txtdsold" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="months" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
												<div class="input-group-btn">
													<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdsold"><i class="fa fa-remove"></i></button>
												</div>
											</div>
										</div>
									</div>
									<div class="form-group">
										<label for="txtalias" class="col-sm-2 control-label lbl_txt">Buyer :</label>
										<div class="col-sm-4">
											<input type="hidden" name="txtclientid_buyer" id="txtclientid_buyer" value="<?php echo $txtclientid_buyer; ?>">
											<input type="text" name="txtclientname_buyer" class="form-control opt_auto" id="txtclientid_buyer" value="<?php echo $txtclientname_buyer; ?>" opt_id="txtclientid_buyer" opt_auto_src="auto_client" />
										</div>
										 <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#quickAddModal">Quick Add</button>
									</div>
									
									
									<div class="form-group">
						<label for="rdwebdisplay" class="control-label col-lg-2 lbl_txt">Diplay this property on website?</label>
						<div class="col-lg-10"> <?php echo FillRadios($rdwebdisplay, 'rdwebdisplay', $WEB_DISPLAY, '', 'B'); ?> </div>
					</div>
									<div class="form-group">
										<div class="col-sm-2">
											<button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
										</div>
										<div class="col-sm-10">
											<button class="btn btn-theme" type="submit">Save</button>
											<button class="btn btn-theme04" onClick="ConfirmDelete('Property', '<?php echo $edit_url . '?mode=D&id=' . $txtpropertyid; ?>');" type="button">Delete</button>
										</div>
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
													<td width="17%" align="right"><strong>Code :</strong></td>
													<td><?php echo $txtcode; ?>
														<div class="pull-right" align="center"> <a href="#" onClick="SwitchTabs('div_view', 'div_edit'); return false;">edit view</a> </div>
													</td>
												</tr>
												<?php
												if (!empty($propclass_name)) {
												?>
													<tr>
														<td align="right"><strong>Type :</strong></td>
														<td><?php echo $propclass_name; ?></td>
													</tr>
												<?php
												}

												if ($txtarea > 0 || $txtareabuiltup > 0) {
												?>
													<tr>
														<td align="right"><strong>Land/ Plot Area :</strong></td>
														<td><?php if ($txtarea > 0) {
																echo FormatNumber($txtarea); ?> m<sup>2</sup>/ <?php echo FormatNumber(CalcSQMetersToSQFeet($txtarea)); ?> ft<sup>2</sup><?php } ?>
															<?php if ($txtareabuiltup > 0) {
																echo ' (B.U.A. ' . FormatNumber($txtareabuiltup) . ' m<sup>2</sup>/ ' . FormatNumber(CalcSQMetersToSQFeet($txtareabuiltup)) . ' ft<sup>2</sup>)';
															} ?></td>
													</tr>
												<?php
												}

												if ($txtpricelisted > 0) {
												?>
													<tr>
														<td align="right"><strong>Price :</strong></td>
														<td><?php echo floatval($txtpricelisted); ?> Cr</td>
													</tr>
												<?php
												}

												if ($txtlandrate > 0) {
												?>
													<tr>
														<td align="right"><strong>Land Rate :</strong></td>
														<td><?php echo FormatNumber($txtlandrate); ?> / m<sup>2</sup></td>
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

												if ($txtlocation != '') {
												?>
													<tr>
														<td align="right"><strong>Area :</strong></td>
														<td><?php echo $txtlocation; ?></td>
													</tr>
												<?php
												}

												if (!empty($loc_name)) {
												?>
													<tr>
														<td align="right"><strong>Location :</strong></td>
														<td><?php echo $loc_name; ?></td>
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

												if (!empty($zone_name)) {
												?>
													<tr>
														<td align="right"><strong>Zone :</strong></td>
														<td><?php echo $zone_name; ?></td>
													</tr>
												<?php
												}

												if ($txtcomplex != '') {
												?>
													<tr>
														<td align="right"><strong>Property/ Complex Name :</strong></td>
														<td><?php echo $txtcomplex; ?></td>
													</tr>
												<?php
												}

												if (!empty($rddevelstatus) && isset($PROP_DEVPT_ARR[$rddevelstatus])) {
												?>
													<tr>
														<td align="right"><strong>Development Status :</strong></td>
														<td><?php echo $PROP_DEVPT_ARR[$rddevelstatus]; ?></td>
													</tr>
												<?php
												}

												if (!empty($txtdpossession) && $txtdpossession != '0000-00-00') {
												?>
													<tr>
														<td align="right"><strong>Possession Date :</strong></td>
														<td><?php echo FormatDate($txtdpossession, 'K'); ?></td>
													</tr>
												<?php
												}

												if ($txtoverview != '') {
												?>
													<tr>
														<td align="right"><strong>Overview :</strong></td>
														<td><?php echo $txtoverview; ?></td>
													</tr>
												<?php
												}

												if ($txtlayout != '') {
												?>
													<tr>
														<td align="right"><strong>Layout :</strong></td>
														<td><?php echo $txtlayout; ?></td>
													</tr>
												<?php
												}

												if ($txtamenities != '') {
												?>
													<tr>
														<td align="right"><strong>Amenities :</strong></td>
														<td><?php echo $txtamenities; ?></td>
													</tr>
												<?php
												}

												if ($txtliabilities != '') {
												?>
													<tr>
														<td align="right"><strong>Liabilities :</strong></td>
														<td><?php echo $txtliabilities; ?></td>
													</tr>
												<?php
												}
												?>
											</tbody>
										</table>
									</div>
								</div>
								<?php
								$pic_arr = array();
								// $dir_upload = PROPERTY_UPLOAD.$txtpropertyid.'/pics/';
								// $dir_path = PROPERTY_PATH.$txtpropertyid.'/pics/';

								$q = "select iPPicID, vPic, vName from property_pics where iPropertyID=$txtpropertyid and cStatus='A' order by iRank, iPPicID";
								$r = sql_query($q, 'PPIC_G.28');
								while (list($x_id, $x_file, $x_name) = sql_fetch_row($r))
									if (!empty($x_file) && StoreFileExist('PROPERTY_PIC', $x_file))
										//if(IsExistFile($x_file, $dir_upload))
										//$pic_arr[] = array('name'=>$x_name, 'file'=>$x_file, 'size'=>filesize($dir_upload.$x_file), 'ref'=>'PPIC~'.$x_id);
										//$pic_arr[] = StoreFilePath('PROPERTY_PIC', $x_file);
										$fileDetails = [];
								$fileDetails = StoreFilePath('PROPERTY_PIC', $x_file);
								$pic_arr[] = array(
									'name' => $x_name,
									'file' => $fileDetails[0], // URL path to the file
									'size' => $fileDetails[1], // File size
									'ref'  => 'PPIC~' . $x_id
								);

								$is_one_pic = (count($pic_arr) == 1) ? true : false;
								$pic_str = $tmb_str = '';
								foreach ($pic_arr as $pic) {
									// 	$pic_str .= '<li><img src="' . $dir_path . $pic['file'] . '" /><div class="flex-caption"><span>' . $pic['name'] . '</span></div></li>' . NEWLINE;
									// 	$tmb_str .= '<li><img src="' . $dir_path . $pic['file'] . '" /></li>' . NEWLINE;
									$picname = (!empty($pic['name']))?htmlspecialchars($pic['name']):"";
									$pic_str .= '<li><img src="' . $pic['file'] . '" /><div class="flex-caption"><span>' .$picname. '</span></div></li>' . NEWLINE;
									$tmb_str .= '<li><img src="' . $pic['file'] . '" /></li>' . NEWLINE;
								}
								?>
								<div class="row">
									<div class="col-md-12">
										<div class="col-sm-3"></div>
										<div class="col-sm-6">
											<section class="slider">

												<div id="carousel" class="flexslider">
													<ul class="slides" <?php if ($is_one_pic) echo 'style="display:none;"'; ?>>
														<?php echo $tmb_str; ?>
													</ul>
												</div>
												<br />
												<div id="slider" class="flexslider">
													<ul class="slides">
														<?php echo $pic_str; ?>
													</ul>
												</div>

											</section>
										</div>
										<div class="col-sm-3"></div>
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
					?>
						<div id="div_property_pics" class="tab-pane">
							<div class="row">
								<div class="col-md-12">
									<?php require_once("property_pics_disp.php"); ?>
								</div>
							</div>
						</div>
						<!--/tab-pane -->
						<div id="div_property_docs" class="tab-pane">
							<div class="row">
								<div class="col-md-12">
									<?php require_once("property_docs_disp.php"); ?>
								</div>
							</div>
						</div>
						<div id="div_visits" class="tab-pane">
							<div class="row">
								<div class="col-md-12">
									<table class="table table-striped table-hover">
										<thead>
											<tr>
												<th colspan="2"><?php echo $lp_data_len; ?> Visits</th>
											</tr>
										</thead>
										<tbody id="tbody_assoc">
											<?php
											if ($lp_data_len) {
												foreach ($lp_data as $i => $o) {
													$lead_id = $o->iLeadID;
													$x_key = $lead_id . '.' . $txtpropertyid;

													$x_dt = FormatDateForIMS($o->dtLead);
												
													$x_details = db_output2($o->vDetails);
													$x_notes = db_output2($o->vNotes);
													$x_dtlast = FormatDateForIMS($o->dtLastActivity);
													$x_stat = db_output2($o->cStatus);

													$c_id = $o->iClientID;
													$c_name = $o->vName;
													$c_location = $o->vLocation;
													$c_address = $o->vAddress;

													$pl_list_uid = $o->iUID_list;
													$pl_list_dt = $o->dtList;
													$pl_visit_uid = $o->iUID_visit;
													$pl_visit_dt = $o->dVisit;
													$pl_reaction = $o->cReaction;
													$pl_notes = $o->PL_NOTES;

													$pl_reaction_str = $pl_visit_str = '';
													if ($pl_reaction == 'Y') $pl_reaction_str = '<label class="btn btn-sm btn-success"><i class="fa fa-thumbs-up"></i></label>';
													else if ($pl_reaction == 'N') $pl_reaction_str = '<label class="btn btn-sm btn-danger"><i class="fa fa-thumbs-down"></i></label>';

													if ($pl_visit_dt != '0000-00-00')
														$pl_visit_str = '<strong>visited with </strong> ' . $USER_ARR[$pl_visit_uid]['text'] . ' <strong>on</strong> ' . FormatDate($pl_visit_dt);

													$is_this_lead_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L'][$x_id])) ? true : false;
											?>
													<tr valign="top">
														<td width="50%"><span class="pull-right"><?php echo GetShortlistIcon($is_this_lead_in_cart, 'L', $lead_id, true); ?></span> <?php echo ($i + 1); ?>. <a href="lead_edit.php?mode=E&id=<?php echo $lead_id; ?>"><?php echo $c_name; ?></a> @ <?php echo $c_location; ?> <br />
															<?php echo $x_dt; ?>
															<div><?php echo $x_details; ?></div>
														</td>
														<td><span class="pull-right"> &nbsp;<a href="lead_property_notes.php?lead_id=<?php echo $lead_id; ?>&property_id=<?php echo $txtpropertyid; ?>&is_popup=1" name="quick_popup" iframe_width="80%" iframe_height="80%" id="btnedit_<?php echo $lead_id; ?>" class="btn btn-xs btn-default"><i class="fa fa-edit"></i> edit</a></span>
															<div id="divfeedback_<?php echo $lead_id; ?>-<?php echo $txtpropertyid; ?>">
																<div> <?php echo $pl_reaction_str; ?> <?php echo $pl_visit_str; ?> </div>
																<div><strong>Notes: </strong><?php echo ($pl_notes == '') ? NA : $pl_notes; ?></div>
																<div><strong>added to list by</strong> <?php echo $USER_ARR[$pl_list_uid]['text']; ?> <strong>on</strong> <?php echo FormatDateForIMS($pl_list_dt); ?></div>
															</div>
														</td>
													</tr>
											<?php
												}
											}
											?>
										</tbody>
									</table>
								</div>
							</div>
						</div>
						<div id="div_lead_matches" class="tab-pane">
							<div class="row">
								<div class="col-md-12">
									<table class="table table-striped table-hover">
										<thead>
											<tr>
												<th width="3%">#</th>
												<th width="8%">Date</th>
												<th><?php echo $lead_data_len; ?> Matching Lead Details</th>
												<th width="8%">Last Activity</th>
												<th width="8%">Stage</th>
											</tr>
										</thead>
										<tbody id="tbody_assoc">
											<?php
											if ($lead_data_len) {
												foreach ($lead_data as $i => $o) {
													echo BuildLeadRow(($i + 1), $o, 'property');
												}
											}
											?>
										</tbody>
									</table>
								</div>
							</div>
						</div>
						<?php

?>
						<div id="div_website_details" class="tab-pane">
							<div class="row">
								<div class="col-md-12">
									<!-- <h2>Web details</h2> -->
									
									<?php require_once("website_details_tab.php"); ?>
								
								</div>
							</div>

						</div>
					<?php
					}
					?>
				</div>
				</div>
		</div>
	</div>
	<!-- -->
</div>
<div class="modal fade" id="quickAddModal" tabindex="-1" role="dialog" aria-labelledby="quickAddModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickAddModalLabel">Quick Add Client</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="quickAddForm">
                    <div class="form-group">
                        <label for="txtclientName">Name:</label>
                        <input type="text" class="form-control" id="txtclientName" name="txtclientName" required>
                    </div>
                    <div class="form-group">
                        <label for="txtclientCity">Location:</label>
                        <input type="text" class="form-control" id="txtclientCity" name="txtclientCity" required>
                    </div>
                    <div id="quickAddMessage" class="text-success"></div>
                    <button type="submit" class="btn btn-success">Add Client</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include_once("load.footer.php"); ?>
<script defer src="assets/js/flex-slider/jquery.flexslider.js"></script>
<script>
    $(document).ready(function () {
        $('#quickAddForm').submit(function (e) {
            e.preventDefault();

            const clientName = $('#txtclientName').val();
            const clientCity = $('#txtclientCity').val();

            $.ajax({
                url: '_add_client.php',  // Backend script
                type: 'POST',
                data: {
                    clientName: clientName,  // Fixed variable names
                    clientCity: clientCity
                },
                success: function (response) {
                    try {
                        const res = JSON.parse(response);
                        
                        if (res.status === 'success') {
                            $('#quickAddMessage').text('Client added successfully!').css('color', 'green');
                            $('#quickAddForm')[0].reset();

                            // Append new client to the dropdown (if needed)
                            $('#txtclientid_buyer').append(new Option(clientName, res.client_id));
                        } else {
                            $('#quickAddMessage').text('Failed to add client.').css('color', 'red');
                        }
                    } catch (error) {
                        console.error('Invalid JSON response:', response);
                        $('#quickAddMessage').text('Unexpected error.').css('color', 'red');
                    }
                },
                error: function () {
                    $('#quickAddMessage').text('AJAX request failed.').css('color', 'red');
                }
            });
        });
    });
</script>


<script type="text/javascript">
	$(function() {
		var id_str = '';
		$("#tblshowcase tbody").sortable({
			opacity: 0.6,
			cursor: 'move',
			update: function(ev, ui) {
				$('input[name="txtrankid[]"]').each(function() {
					id_str += jQuery(this).val() + ',';
				});
				$.get("includes/ajax.inc.php", {
					response: "UPDATE_SORT",
					mode: 'PROPERTY_DOCS',
					ref_id: <?php echo $txtpropertyid; ?>,
					id_str: id_str
				}, function(records) {
					//alert(records); 
				});
			},
		});

		var id_str = '';
		$("#tblshowcase_pics tbody").sortable({
			opacity: 0.6,
			cursor: 'move',
			update: function(ev, ui) {
				$('input[name="txtrankid[]"]').each(function() {
					id_str += jQuery(this).val() + ',';
				});
				$.get("includes/ajax.inc.php", {
					response: "UPDATE_SORT",
					mode: 'PROPERTY_PICS',
					ref_id: <?php echo $txtpropertyid; ?>,
					id_str: id_str
				}, function(records) {
					//alert(records); 
				});
			},
		});


		$('#carousel').flexslider({
			animation: "slide",
			controlNav: true,
			animationLoop: false,
			slideshow: false,
			itemWidth: 120,
			itemMargin: 5,
			asNavFor: '#slider'
		});

		$('#slider').flexslider({
			animation: "slide",
			controlNav: true,
			animationLoop: false,
			slideshow: false,
			sync: "#carousel",
			start: function(slider) {
				$('body').removeClass('loading');
			}
		});
	});
</script>
<?php
function SetPropertyIndex()
{
	global $USER_ARR, $VIEW_ARR, $ZONE_ARR, $SPREQ_ARR, $LOC_ARR, $PROPCLASS_ARR;
	global $txtpropertyid, $txtcode, $txtclientid, $cmbpropclassid, $cmbzoneid, $cmblocid, $txtlocation, $txtcomplex, $rddevelstatus, $txtlayout, $txtoverview, $txtamenities, $rdcleartitle, $rdliabilities, $txtliabilities, $txttags, $txtdinspect, $txtsold, $txtdsold, $txtclientid_buyer, $txtlisted, $txtvisited, $rdstatus, $chkview;
	// $txtlatitude, $txtlongitude, $txtdor, $txtarea, $txtareabuiltup, $txtprice, $txtpricelisted, $txtdpossession, $txtbrokerageperc, $cmbuid_entry, $cmbuid_inspect, $txtamt_sold, $rdfeat, $txtdlastlist, $txtdlastvisit, $txtrank, 

	$data = array();
	$data[] = array($txtcode, 0, 0, 9);

	if (!empty($txtclientid))
		$data[] = array(GetXFromYID("select vName from client where iClientID=$txtclientid"), 'C', $txtclientid, 2);

	if (isset($PROPCLASS_ARR[$cmbpropclassid]))
		$data[] = array($PROPCLASS_ARR[$cmbpropclassid]['text'], 'PC', $txtclientid, 2);

	if (isset($ZONE_ARR[$cmbzoneid]))
		$data[] = array($ZONE_ARR[$cmbzoneid]['text'], 'Z', $cmbzoneid, 2);

	if (isset($LOC_ARR[$cmblocid]))
		$data[] = array($LOC_ARR[$cmblocid]['text'], 'L', $cmblocid, 2);

	if ($txtlocation != '')
		$data[] = array($txtlocation, 0, 0, 3);

	if ($txtcomplex != '')
		$data[] = array($txtcomplex, 0, 0, 2);

	// if(isset($PROP_DEVPT_ARR[$rddevelstatus]))
	// 	$data[] = array($PROP_DEVPT_ARR[$rddevelstatus]['text'], 0, 0, 2);

	if ($txtlayout != '')
		$data[] = array($txtlayout, 0, 0, 1);

	if ($txtoverview != '')
		$data[] = array($txtoverview, 0, 0, 1);

	if ($txtamenities != '')
		$data[] = array($txtamenities, 0, 0, 1);

	if ($rdcleartitle == 'Y')
		$data[] = array('Clear Title', 0, 0, 1);

	if ($rdliabilities == 'Y')
		$data[] = array('Liabilities', 0, 0, 1);

	if ($txtliabilities != '')
		$data[] = array($txtliabilities, 0, 0, 1);

	if ($txttags != '')
		$data[] = array($txttags, 0, 0, 4);

	if (!empty($txtdinspect) && $txtdinspect != '0000-00-00')
		$data[] = array('Inspected', 0, 0, 1);

	if ($txtsold == 'Y')
		$data[] = array('Sold', 0, 0, 1);

	if (!empty($txtclientid_buyer))
		$data[] = array(GetXFromYID("select vName from client where iClientID=$txtclientid_buyer"), 'C', $txtclientid, 2);

	if (!empty($txtlisted))
		$data[] = array('Listed', 0, 0, 1);

	if (!empty($txtvisited))
		$data[] = array('Visited', 0, 0, 1);

	if (!empty($chkview) && is_array($chkview))
		foreach ($chkview as $view_id)
			if (isset($VIEW_ARR[$view_id]))
				$data[] = array($VIEW_ARR[$view_id]['text'], 'V', $view_id, 2);

	SetSysIndex('P', $txtpropertyid, $data);
}
?>
