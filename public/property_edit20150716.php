<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Property';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtpropertyid = $_GET["id"];
else if(isset($_POST["txtpropertyid"])) $txtpropertyid = $_POST["txtpropertyid"];
else $mode = "A";

$is_popup = (!empty($_GET['is_popup']))? $_GET['is_popup']: false; // triggers widget-mode

$disp_url = "property_disp.php";
$edit_url = "property_edit.php";

// $LOC_ARR  = GetXARRFromYID("select iLocID,vName from gen_location where cStatus='A'",3);
$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtpropertyid = '0';
	$txtcode = ''; // GetUniqueCode($txtpropertyid, $txtname, 'iPropertyID', 'cCode', 'property');
	$txtclientid = '0';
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

	$form_mode = "I";
	$chkview = array();
}
else if($mode == 'I')
{
	$txtpropertyid = NextID("iPropertyID", "property");
	$txtcode = db_input($_POST['txtcode']);
	$txtclientid = db_input($_POST['txtclientid']);
	$txtclientname = db_input($_POST['txtclientname']);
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
	$rddevelstatus = db_output($_POST['rddevelstatus']);
	$txtdpossession = ConvertFromDMYToYMD($_POST['txtdpossession']);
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
	$txtsold = db_input($_POST['txtsold']);
	$txtdsold = ConvertFromDMYToYMD($_POST['txtdsold']);
	$txtclientid_buyer = db_input($_POST['txtclientid_buyer']);
	$rdfeat = db_input($_POST['rdfeat']);
	$txtlisted = '0';
	$txtdlastlist = '';
	$txtvisited = '0';
	$txtdlastvisit = '';
	$txtrank = 0;
	$rdstatus = db_input($_POST["rdstatus"]);
	
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
	
	$q = "insert into property values($txtpropertyid, '$txtcode', $txtclientid, $cmbpropclassid, $cmbzoneid, $cmblocid, '$txtlocation', '$txtlatitude', '$txtlongitude', '$txtdor', $txtarea, $txtareabuiltup, $txtprice, $txtpricelisted, '$txtcomplex', '$rddevelstatus', '$txtdpossession', '$txtlayout', '$txtoverview', '$txtbrokerageperc', '$txtamenities', '$rdcleartitle', '$rdliabilities', '$txtliabilities', '$txttags', $cmbuid_entry, $cmbuid_inspect, '$txtdinspect', '$txtsold', '$txtdsold', $txtclientid_buyer, '$txtamt_sold', '$rdfeat', $txtlisted, '$txtdlastlist', $txtvisited, '$txtdlastvisit', $txtrank, '$rdstatus')";
	$r = sql_query($q, 'P_E.63');

	LogThis('property', $txtpropertyid, 'P', 'New Property Listed! '.$txtcode);
	$_SESSION[PROJ_SESSION_ID]->success_info = "Property Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from property where iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'P_E.64');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url?is_popup=$is_popup");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtcode = db_output($o->cCode);
	$txtclientid = db_output($o->iClientID);
	$cmbpropclassid = db_output($o->iPropClassID);
	$cmbzoneid = db_output($o->iZoneID);
	$cmblocid = db_output($o->iLocID);
	$txtlocation = db_output($o->vLocation);
	$txtlatitude = db_output($o->vLatitude);
	$txtlongitude = db_output($o->vLongitude);
	$txtdor = ConvertFromYMDToDMY($o->dDor); 
	$txtarea = db_output($o->iArea);
	$txtareabuiltup = db_output($o->iAreaBuiltUp);
	$txtprice = db_output($o->iPrice);
	$txtpricelisted = db_output($o->iPriceListed);
	$txtcomplex = db_output($o->vComplexName);
	$rddevelstatus = db_output($o->cDevelStatus);
	$txtdpossession = ConvertFromYMDToDMY($o->dPossessionDate); 
	$txtlayout = db_output($o->vLayout);
	$txtoverview = db_output($o->vOverview);
	$txtbrokerageperc = db_output($o->fBrokeragePerc);
	$txtamenities = db_output($o->vAmenities);
	$rdcleartitle = db_output($o->cClearTitle);
	$rdliabilities = db_output($o->cLiabilities);
	$txtliabilities = db_output($o->vLiabilitiesDesc);
	$txttags = db_output($o->vTags);
	$cmbuid_entry = db_output($o->iUID_entry);
	$cmbuid_inspect = db_output($o->iUID_Inspected);
	$txtdinspect = ConvertFromYMDToDMY($o->dInspection); 
	$txtsold = db_output($o->cSold);
	$txtdsold = ConvertFromYMDToDMY($o->dSold);
	$txtclientid_buyer = db_output($o->iClientID_Buyer);
	$txtamt_sold = db_output($o->fAmtSold);
	$rdfeat = db_output($o->cFeature);
	$txtlisted = db_output($o->iListed);
	$txtdlastlist = db_output($o->dLastList);
	$txtvisited = db_output($o->iVisited);
	$txtdlastvisit = db_output($o->dLastVisit);
	$txtrank = $o->iRank;
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$chkview = GetXArrFromYID("select iViewID from property_views where iPropertyID=$txtpropertyid");
}
else if($mode == 'U')
{
	$txtclientid = db_input($_POST['txtclientid']);
	$txtclientname = db_input($_POST['txtclientname']);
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
	$txtsold = db_input($_POST['txtsold']);
	$txtdsold = ConvertFromDMYToYMD($_POST['txtdsold']);
	$txtclientid_buyer = db_input($_POST['txtclientid_buyer']);
	$txtamt_sold = db_input($_POST['txtamt_sold']);
	$rdfeat = db_output($_POST['rdfeat']);
	$rdstatus = db_input( $_POST["rdstatus"]);

	$old_clientid = $txtclientid;
	$old_pricelisted = $txtpricelisted;
	$q = "select iClientID, iPriceListed from property where iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'P_E.202');
	if(sql_num_rows($r))
	{
		$o = sql_fetch_object($r);
		$old_clientid = $o->iClientID;
		$old_pricelisted = $o->iPriceListed;
	}
	
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
	 	
	$q = "update property set iClientID=$txtclientid, iPropClassID=$cmbpropclassid, iZoneID=$cmbzoneid, iLocID=$cmblocid, vLocation='$txtlocation', vLatitude='$txtlatitude', vLongitude='$txtlongitude', dDor='$txtdor', iArea=$txtarea, iAreaBuiltUp=$txtareabuiltup, iPrice=$txtprice, iPriceListed=$txtpricelisted, vComplexName='$txtcomplex', cDevelStatus='$rddevelstatus', dPossessionDate='$txtdpossession', vLayout='$txtlayout', vOverview='$txtoverview', fBrokeragePerc=$txtbrokerageperc, vAmenities='$txtamenities', cClearTitle='$rdcleartitle', cLiabilities='$rdliabilities', vLiabilitiesDesc='$txtliabilities', vTags='$txttags', iUID_Inspected=$cmbuid_inspect, dInspection='$txtdinspect', cSold='$txtsold', dSold='$txtdsold', iClientID_Buyer=$txtclientid_buyer, fAmtSold=$txtamt_sold, cFeature='$rdfeat', cStatus='$rdstatus' $q_str where iPropertyID=$txtpropertyid"; // , iUID_entry=$cmbuid_entry
	$r = sql_query($q, 'P_E.115');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Property Details Successfully Updated";

	if(!empty($txtclientid) && !empty($old_clientid) && $old_clientid==$txtclientid)
	{
		$txtname_old = $txtlandline_old = $txtmobile_old = $txtemail_old = '';
		$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
		$r = sql_query($q, 'CL_E.112');
		if(sql_num_rows($r))
			list($txtname_old, $txtlandline_old, $txtmobile_old, $txtemail_old) = sql_fetch_row($r);

		$txtclient_phone = $_POST['txtclient_phone'];
		$txtclient_mobile = $_POST['txtclient_mobile'];
		$txtclient_email = $_POST['txtclient_email'];
		$q = "update client set vLandline='$txtclient_phone', vMobile='$txtclient_mobile', vEmail='$txtclient_email' where iClientID=$txtclientid";
		$r = sql_query($q, 'P_E.242');

		
		if(trim($txtname_old) != trim($txtname))
			LogThis('client', $txtclientid, 'C', $txtname_old.' is now '.$txtname);
		
		if(trim($txtlandline_old) != trim($txtlandline))
			LogThis('client', $txtclientid, 'C', $txtname.'\'s landline no changed '.$txtlandline_old.' to '.$txtlandline);
		
		if(trim($txtmobile_old) != trim($txtmobile))
			LogThis('client', $txtclientid, 'C', $txtname.'\'s landline no changed '.$txtmobile_old.' to '.$txtmobile);
		
		if(trim($txtemail_old) != trim($txtemail))
			LogThis('client', $txtclientid, 'C', $txtname.'\'s email changed '.$txtemail_old.' to '.$txtemail);
	}
	
	if(floatval($old_pricelisted) != floatval($txtpricelisted))
	{
		$desc = ($old_pricelisted < $txtpricelisted)? 'Listed Price INCREASED to '.$txtpricelisted.' Cr': 'Listed Price DECREASED to '.$txtpricelisted.' Cr';
		LogThis('property', $txtpropertyid, 'P', $desc);
	}
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;
	
	$chk_arr['List'] = GetXFromYID("select count(*) from lead_property where iPropertyID=$txtpropertyid");
//	$chk_arr['Order'] = GetXFromYID("select count(*) from orders where iPropertyID=$txtpropertyid");
//	$chk_arr['Quote'] = GetXFromYID("select count(*) from quote where iPropertyID=$txtpropertyid");
	
	if(!array_sum($chk_arr))
	{
		$q = "delete from property where iPropertyID=$txtpropertyid";
		$r = sql_query($q, 'P_E.142');

		$_SESSION[PROJ_SESSION_ID]->success_info = "Property Details Successfully Deleted";

		if($is_popup)
		{
			require_once("load.quickjs.php");
?>
<script type="text/javascript">F5(true);</script>
<?php
			exit;
		}

		$loc_str = $edit_url . "?mode=E&id=$txtpropertyid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Property Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtpropertyid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
	
	SetPropertyIndex();
	
	$q = "delete from property_views where iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'P_E.238');
	
	$chkview = array();
	if(isset($_POST['chkview']))
	{
		$chkview = $_POST['chkview'];
		
		$q_str = '';
		foreach($chkview as $view_id)
			$q_str .= ", ($txtpropertyid, $view_id)";
			
		$q = "insert into property_views values ".substr($q_str, 1);
		$r = sql_query($q, 'P_E.247');
	}
	
	SetPropertyStats($txtpropertyid);

	if($is_popup)
	{
		require_once("load.quickjs.php");
?>
<script type="text/javascript">F5(true);</script>
<?php
		exit;
	}
	
	if($add=="Y") $loc_str = $edit_url;
	else if($mode=="I") $loc_str = $disp_url;
	else $loc_str = $edit_url."?mode=E&id=$txtpropertyid";

	header("location:" . $loc_str);
	exit;
}

$txtclientname = $txtclient_phone = $txtclient_phone = $txtclient_mobile = $txtclient_email = $txtclient_contact = '';
// $txtclientname = (!empty($txtclientid))? GetXFromYID("select vName from client where iClientID=$txtclientid"): '';
if(!empty($txtclientid))
{
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
	$r = sql_query($q, 'P_E.276');
	if(sql_num_rows($r))
		list($txtclientname, $txtclient_phone, $txtclient_mobile, $txtclient_email) = sql_fetch_row($r);
}

$txtclientname_buyer = (!empty($txtclientid_buyer))? GetXFromYID("select vName from client where iClientID=$txtclientid_buyer"): '';
$chk_view_arr = array();
foreach($VIEW_ARR as $view_id=>$V)
	$chk_view_arr[$view_id] = $V['text'];

$PAGE_TITLE = '#'.$txtcode;
if(isset($PROPCLASS_ARR[$cmbpropclassid])) $PAGE_TITLE .= ' - '.$PROPCLASS_ARR[$cmbpropclassid]['name'];
if(!empty($txtpricelisted)) $PAGE_TITLE .= ' ('.$txtpricelisted.' Cr)';

$PAGE_SUB_TITLE = '';
if(isset($LOC_ARR[$cmblocid])) $PAGE_SUB_TITLE .= ', '.$LOC_ARR[$cmblocid]['name'];
if($txtlocation!='')	$PAGE_SUB_TITLE .= ', '.$txtlocation;
if(isset($ZONE_ARR[$cmbzoneid])) $PAGE_SUB_TITLE .= ', ('.$ZONE_ARR[$cmbzoneid]['name'].')';
if($PAGE_SUB_TITLE!='') $PAGE_SUB_TITLE = substr($PAGE_SUB_TITLE, 2);

$lpid_arr = $lp_data = $lead_data = array();
if($mode=='E')
{
	$qx = "select pl.iUID_list, pl.dtList, pl.iUID_visit, pl.dVisit, pl.cReaction, pl.vNotes as PL_NOTES, l.*, c.vName, c.vLocation, c.vAddress
			from lead_property as pl, lead as l, client as c where pl.iLeadID=l.iLeadID and pl.iPropertyID=$txtpropertyid and l.iClientID=c.iClientID
			order by dVisit desc, dtList desc";
	$rx = sql_query($qx, 'P_E.353');
	$lp_data = sql_get_data($rx);
	
	foreach($lp_data as $tmp)
		$lpid_arr[$tmp->iLeadID] = $tmp->iLeadID;

	$q_str = '';
	
	if($cmbpropclassid) $q_str .= " or iPropClassID=$cmbpropclassid";
	if($cmblocid) $q_str .= " or iLocID=$cmblocid";
	if($cmbzoneid) $q_str .= " or iZoneID=$cmbzoneid";
	if($txtpricelisted>0) $q_str .= " or iBudget<=$txtpricelisted";
	if(count($chkview))
	{
		$lead_view_id_arr = GetXArrFromYID("select distinct(iLeadID) from lead_views where lead_views.iLeadID=l.iLeadID and iViewID in (".implode(', ', $chkview).")");
		if(count($lead_view_id_arr)) $q_str .= " or iLeadID in (".implode(',', $lead_view_id_arr).")";
	}
	
	if($q_str!='')
	{
		$q_str2 = (count($lpid_arr))? " and l.iLeadID not in (".implode(', ', $lpid_arr).")": "";
		$qx = "select l.*, c.vName, c.vLocation, c.vAddress from lead as l, client as c where l.iClientID=c.iClientID and (".substr($q_str, 3).") $q_str2 order by dtLead desc";
		$rx = sql_query($qx, 'P_E.353');
		$lead_data = sql_get_data($rx);
	}
}
$lp_data_len = count($lp_data);
$lead_data_len = count($lead_data);

$is_property_docs_widget = $is_property_pics_widget = true;
$property_docs_widget_property_id = $property_pics_widget_property_id = $txtpropertyid;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <?php
if($mode=='E')
{
	$is_this_property_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P'][$txtpropertyid]))? true: false;
?>
        <div class="pull-right">
          <button class="btn <?php echo ($is_this_property_in_cart)? 'btn-danger': 'btn-success'; ?>" title="<?php echo ($is_this_property_in_cart)? 'Remove From List': 'Add To List'; ?>" onclick="ShortList(this, 'P', <?php echo $txtpropertyid; ?>);"> <i class="fa fa-shopping-cart"></i> </button>
        </div>
        <?php
}
?>
      </h3>
	  <h5><?php echo $PAGE_SUB_TITLE; ?></h5>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12 mt">
          <div class="row content-panel">
            <?php
$pdoc_count = $ppic_count = 0;
if($mode=='E')
{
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
              </ul>
            </div>
            <?php
}
?>
            <!--/panel-heading -->
            <div class="panel-body">
              <div class="tab-content">
                <div id="overview" class="tab-pane active">
                  <div class="form-panel">
                    <div class="form">
                      <form name="frm_property" id="frm_property" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                        <input type="hidden" name="add_mode" value="N" />
                        <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                        <input type="hidden" name="txtpropertyid" id="txtpropertyid" value="<?php echo $txtpropertyid; ?>">
                        <input type="hidden" name="txtlatitude" id="txtlatitude" value="<?php echo $txtlatitude; ?>">
                        <input type="hidden" name="txtlongitude" id="txtlongitude" value="<?php echo $txtlongitude; ?>">
                        <input type="hidden" name="rdfeat" id="rdfeat" value="<?php echo $rdfeat; ?>">
                        <input type="hidden" name="rdstatus" id="rdstatus" value="<?php echo $rdstatus; ?>">
                        <div class="form-group">
                          <label for="txtcode" class="col-lg-2 control-label lbl_txt">Code :</label>
                          <div class="col-lg-4">
                            <input type="text" name="txtcode" class="form-control" id="txtcode" value="<?php echo $txtcode; ?>" required />
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="cmblocid" class="col-lg-2 control-label lbl_txt">Location :</label>
                          <div class="col-lg-4"><?php echo FillTreeCombo($cmblocid, 'cmblocid', 'COMBO', '0', $LOC_ARR); ?></div>
                          <label for="txtlocation" class="col-lg-2 control-label lbl_txt">Area/ Waddo :</label>
                          <div class="col-lg-4">
                            <input type="text" name="txtlocation" class="form-control" id="txtlocation" value="<?php echo $txtlocation; ?>" />
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="cmbpropclassid" class="col-lg-2 control-label lbl_txt">Type :</label>
                          <div class="col-lg-4"><?php echo FillTreeCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO', '0', $PROPCLASS_ARR); ?></div>
                          <label for="cmbzoneid" class="col-lg-2 control-label lbl_txt">Zone :</label>
                          <div class="col-lg-4"> <?php echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); ?> </div>
                        </div>
                        <div class="form-group">
                          <label for="txtclientname" class="col-lg-2 control-label lbl_txt">Owner's Name :</label>
                          <div class="col-lg-4">
                            <input type="hidden" name="txtclientid" id="txtclientid" value="<?php echo $txtclientid; ?>">
                            <input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" opt_auto_src="auto_client" required />
                          </div>
                          <label for="txtbrokerageperc" class="col-lg-2 control-label lbl_txt">Brokerage Fee :</label>
                          <div class="col-lg-1">
                            <div class="input-group">
                              <input type="text" name="txtbrokerageperc" class="form-control txtnum" id="txtbrokerageperc" value="<?php echo $txtbrokerageperc; ?>" />
                              <label for="txtpricelisted" class="input-group-addon">%</label>
                            </div>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtclient_phone" class="col-lg-2 control-label lbl_txt">Phone :</label>
                          <div class="col-lg-2">
                            <input type="text" name="txtclient_phone" class="form-control" id="txtclient_phone" value="<?php echo $txtclient_phone; ?>" />
                          </div>
                          <label for="txtclient_mobile" class="col-lg-2 control-label lbl_txt">Mobile :</label>
                          <div class="col-lg-2">
                            <input type="text" name="txtclient_mobile" class="form-control" id="txtclient_mobile" value="<?php echo $txtclient_mobile; ?>" />
                          </div>
                          <label for="txtclient_email" class="col-lg-2 control-label lbl_txt">E-mail :</label>
                          <div class="col-lg-2">
                            <input type="text" name="txtclient_email" class="form-control" id="txtclient_email" value="<?php echo $txtclient_email; ?>" />
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtclient_contact" class="col-lg-2 control-label lbl_txt">Contact Person :</label>
                          <div class="col-lg-4">
                            <input type="text" name="txtclient_contact" class="form-control" id="txtclient_contact" value="<?php echo $txtclient_contact; ?>" />
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtarea" class="col-lg-2 control-label lbl_txt">Area of Plot:</label>
                          <div class="col-lg-1">
                            <div class="input-group">
                              <input type="text" name="txtarea" class="form-control txtnum" id="txtarea" value="<?php echo $txtarea; ?>" />
                              <label for="txtarea" class="input-group-addon">m<sup>2</sup></label>
                            </div>
                          </div>
                          <label for="txtareabuiltup" class="col-lg-2 control-label lbl_txt">Built Up Area :</label>
                          <div class="col-lg-1">
                            <div class="input-group">
                              <input type="text" name="txtareabuiltup" class="form-control txtnum" id="txtareabuiltup" value="<?php echo $txtareabuiltup; ?>" />
                              <label for="txtarea" class="input-group-addon">m<sup>2</sup></label>
                            </div>
                          </div>
                          <label for="txtprice" class="col-lg-2 control-label lbl_txt">Price :</label>
                          <div class="col-lg-1">
                            <div class="input-group">
                              <input type="text" name="txtprice" class="form-control txtnum" id="txtprice" value="<?php echo $txtprice; ?>" />
                              <label for="txtprice" class="input-group-addon">Cr</label>
                            </div>
                          </div>
                          <label for="txtpricelisted" class="col-lg-2 control-label lbl_txt">Listed Price :</label>
                          <div class="col-lg-1">
                            <div class="input-group">
                              <input type="text" name="txtpricelisted" class="form-control txtnum" id="txtpricelisted" value="<?php echo $txtpricelisted; ?>" />
                              <label for="txtprice" class="input-group-addon">Cr</label>
                            </div>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtcomplex" class="col-lg-2 control-label lbl_txt">Complex Name:</label>
                          <div class="col-lg-8">
                            <input type="text" name="txtcomplex" id="txtcomplex" class="form-control" value="<?php echo $txtcomplex; ?>"  />
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="rddevelstatus" class="col-lg-2 control-label lbl_txt">Development :</label>
                          <div class="col-lg-4"><?php echo FillRadios($rddevelstatus, 'rddevelstatus', $PROP_DEVPT_ARR, '', 'B'); ?></div>
                          <label for="txtdpossession" class="col-lg-2 control-label lbl_txt">Completion/ Possession Date :</label>
                          <div class="col-lg-2">
                            <div class="input-group">
                              <input id="txtdpossession" class="datepicker form-control"  value="<?php echo $txtdpossession; ?>" name="txtdpossession" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="years" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdpossession"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-lg-2 control-label lbl_txt">Views/ Surroundings:</label>
                          <div class="col-lg-8"> <?php echo FillCheckboxList($chkview, 'chkview[]', $chk_view_arr); ?> </div>
                        </div>
                        <div class="form-group">
                          <label for="txtlayout" class="col-lg-2 control-label lbl_txt">Layout :</label>
                          <div class="col-lg-10">
                            <textarea name="txtlayout" id="txtlayout" class="form-control"><?php echo $txtlayout; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtoverview" class="col-lg-2 control-label lbl_txt">Overview :</label>
                          <div class="col-lg-10">
                            <textarea name="txtoverview" id="txtoverview" class="form-control"><?php echo $txtoverview; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtamenities" class="col-lg-2 control-label lbl_txt">Amenities :</label>
                          <div class="col-lg-10">
                            <textarea name="txtamenities" id="txtamenities" class="form-control"><?php echo $txtamenities; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="rdcleartitle" class="col-lg-2 control-label lbl_txt">Property Title Clear :</label>
                          <div class="col-lg-4"><?php echo FillRadios($rdcleartitle, 'rdcleartitle', $YN_ARR, '', 'B'); ?></div>
                          <label for="rdliabilities" class="col-lg-2 control-label lbl_txt">Liabilities/ Encumbrances :</label>
                          <div class="col-lg-4"><?php echo FillRadios($rdliabilities, 'rdliabilities', $YN_ARR, '', 'B'); ?></div>
                        </div>
                        <div class="form-group">
                          <label for="txtliabilities" class="col-lg-2 control-label lbl_txt">Liabilities :</label>
                          <div class="col-lg-10">
                            <textarea name="txtliabilities" id="txtliabilities" class="form-control"><?php echo $txtliabilities; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtdor" class="col-lg-2 control-label lbl_txt">Data Entry On :</label>
                          <div class="col-lg-2">
                            <div class="input-group">
                              <input id="txtdor" class="datepicker form-control"  value="<?php echo $txtdor; ?>" name="txtdor" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="years" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdor"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                          <label class="col-lg-2 control-label"><strong>By </strong><?php echo (isset($USER_ARR[$cmbuid_entry]))? $USER_ARR[$cmbuid_entry]['name']: NA; ?></label>
                          <label for="txtdinspect" class="col-lg-2 control-label lbl_txt">Inspected On :</label>
                          <div class="col-lg-2">
                            <div class="input-group">
                              <input id="txtdinspect" class="datepicker form-control"  value="<?php echo $txtdinspect; ?>" name="txtdinspect" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="years" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdinspect"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                          <div class="col-lg-2"><?php echo FillCombo($cmbuid_inspect, 'cmbuid_inspect', 'COMBO2', '0', $USER_ARR); ?></div>
                        </div>
                        <div class="form-group">
                          <label for="txtdinspect" class="col-lg-2 control-label lbl_txt">Tags :</label>
                          <div class="col-lg-8">
                            <input id="txttags" class="form-control opt_auto_multi"  value="<?php echo $txttags; ?>" name="txttags" type="text" opt_auto_src="auto_tags" />
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtsold" class="col-lg-2 control-label lbl_txt">Sale Details :</label>
                          <div class="col-lg-2"><?php echo FillRadios($txtsold, 'txtsold', $YN_ARR, '', 'B'); ?></div>
                          <label for="txtamt_sold" class="col-lg-1 control-label lbl_txt">Amount :</label>
                          <div class="col-lg-2">
                            <div class="input-group">
                              <input type="text" name="txtamt_sold" class="form-control txtnum" id="txtamt_sold" value="<?php echo $txtamt_sold; ?>" />
                              <label for="txtamt_sold" class="input-group-addon">Cr</label>
                            </div>
                          </div>
                          <label for="txtdsold" class="col-lg-1 control-label lbl_txt">On :</label>
                          <div class="col-lg-3">
                            <div class="input-group">
                              <input id="txtdsold" class="datepicker form-control"  value="<?php echo $txtdsold; ?>" name="txtdsold" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="years" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdsold"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtalias" class="col-lg-2 control-label lbl_txt">Buyer :</label>
                          <div class="col-lg-4">
                            <input type="hidden" name="txtclientid_buyer" id="txtclientid_buyer" value="<?php echo $txtclientid_buyer; ?>">
                            <input type="text" name="txtclientname_buyer" class="form-control opt_auto" id="txtclientid_buyer" value="<?php echo $txtclientname_buyer; ?>" opt_id="txtclientid_buyer" opt_auto_src="auto_client" />
                          </div>
                        </div>
                        <div class="form-group">
                          <div class="col-lg-2">
                            <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                          </div>
                          <div class="col-lg-10">
                            <button class="btn btn-theme" type="submit">Save</button>
                            <button class="btn btn-theme04" onClick="ConfirmDelete('View', '<?php echo $edit_url.'?mode=D&id='.$txtviewid; ?>');" type="button">Delete</button>
                          </div>
                        </div>
                      </form>
                    </div>
                  </div>
                  <!--/OVERVIEW -->
                </div>
                <!--/tab-pane -->
                <?php
if($mode=='E')
{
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
	if($lp_data_len)
	{
		foreach($lp_data as $i=>$o)
		{
			$lead_id = $o->iLeadID;
			$x_key = $lead_id.'.'.$txtpropertyid;

			$x_dt = FormatDateForIMS($o->dtLead);
			$x_details = db_output($o->vDetails);
			$x_notes = db_output($o->vNotes);
			$x_dtlast = FormatDateForIMS($o->dtLastActivity);		
			$x_stat = db_output($o->cStatus);
			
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
			if($pl_reaction=='Y') $pl_reaction_str = '<label class="btn btn-sm btn-success"><i class="fa fa-thumbs-up"></i></label>';
			else if($pl_reaction=='N') $pl_reaction_str = '<label class="btn btn-sm btn-danger"><i class="fa fa-thumbs-down"></i></label>';
			
			if($pl_visit_dt!='0000-00-00')
				$pl_visit_str = '<strong>visited with </strong> '.$USER_ARR[$pl_visit_uid]['text'].' <strong>on</strong> '.FormatDate($pl_visit_dt);

			$is_this_lead_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L'][$x_id]))? true: false;
?>
                          <tr valign="top">
                            <td width="50%"><span class="pull-right"><?php echo GetShortlistIcon($is_this_lead_in_cart, 'L', $lead_id, true); ?></span> <?php echo ($i+1); ?>. <a href="lead_edit.php?mode=E&id=<?php echo $lead_id; ?>"><?php echo $c_name; ?></a> @ <?php echo $c_location; ?> <br />
                              <?php echo $x_dt; ?>
                              <div><?php echo $x_details; ?></div></td>
                            <td><span class="pull-right"> &nbsp;<a href="lead_property_notes.php?lead_id=<?php echo $lead_id; ?>&property_id=<?php echo $txtpropertyid; ?>&is_popup=1" name="quick_popup" iframe_width="80%" iframe_height="80%" id="btnedit_<?php echo $lead_id; ?>" class="btn btn-xs btn-default"><i class="fa fa-edit"></i> edit</a></span>
                              <div id="divfeedback_<?php echo $lead_id; ?>-<?php echo $txtpropertyid; ?>">
                                <div> <?php echo $pl_reaction_str; ?> <?php echo $pl_visit_str; ?> </div>
                                <div><strong>Notes: </strong><?php echo ($pl_notes=='')? NA: $pl_notes; ?></div>
                                <div><strong>added to list by</strong> <?php echo $USER_ARR[$pl_list_uid]['text']; ?> <strong>on</strong> <?php echo FormatDateForIMS($pl_list_dt); ?></div>
                              </div></td>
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
	if($lead_data_len)
	{
		foreach($lead_data as $i=>$o)
		{
			echo BuildLeadRow(($i+1), $o, 'property');
		}
	}
?>
                        </tbody>
                      </table>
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
      <?php
if($mode=='E')
{

}
?>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript">
$(function() {
 	var id_str='';
	$("#tblshowcase tbody").sortable({
		opacity: 0.6, cursor: 'move',
		update: function(ev, ui) {
			$('input[name="txtrankid[]"]').each(function(){
				id_str+=jQuery(this).val()+',';
			}); 
 			$.get("includes/ajax.inc.php", {response:"UPDATE_SORT",mode:'PROPERTY_DOCS',ref_id:<?php echo 1; ?>,id_str:id_str}, function(records) {
				//alert(records); 
			});
		},
	});
});
</script>
<?php
function SetPropertyStats($property_id)
{
	$rank = $list_ctr = $visit_ctr = 0;
	$list_dt = $visit_dt = $list_start_dt = '';
	
	$q = "select count(*), DATE_FORMAT('%Y-%m-%d', max(dtList)), DATE_FORMAT('%Y-%m-%d', min(dtList)) from lead_property where iPropertyID=$property_id";
	$r = sql_query($q, 'P_E.617');
	if(sql_num_rows($r))
		list($list_ctr, $list_dt, $list_start_dt) = sql_fetch_row($r);
	
	if($list_ctr)
	{
		$q = "select count(*), DATE_FORMAT('%Y-%m-%d', max(dVisit)) from list_property where iPropertyID=$property_id and dVisit!='0000-00-00'";
		$r = sql_query($q, 'P_E.622');
		if(sql_num_rows($r))
			list($visit_ctr, $visit_dt) = sql_fetch_row($r);
		
		$rank_arr = GetXArrFromYID("select cReaction, count(*) from list_property where iPropertyID=$property_id and cReaction!='0' group by cReaction", '3');
		
		$visit_yes = (isset($rank_arr['Y']))? $rank_arr['Y']: 0;
		$visit_no = (isset($rank_arr['N']))? $rank_arr['N']: 0;
				
		$duration_months = DateDiff($list_start_dt, $list_dt) / 30;
		if(empty($duration_months)) $duration_months = 1;
		
		$rank = $visit_ctr + ($visit_yes - $visit_no); // round(($visit_ctr + ($visit_yes - $visit_no))/ $duration_months, 2);
	}
	
	$q = "update property set iListed=$list_ctr, dLastList='$list_dt', iVisited=$visit_ctr, dLastVisit='$visit_dt', iRank=$rank where iPropertyID=$property_id";
	$r = sql_fetch_row($r);
}

function SetPropertyIndex()
{
	global $USER_ARR, $VIEW_ARR, $ZONE_ARR, $SPREQ_ARR, $LOC_ARR, $PROPCLASS_ARR;
	global $txtpropertyid, $txtcode, $txtclientid, $cmbpropclassid, $cmbzoneid, $cmblocid, $txtcomplex, $rddevelstatus, $txtlayout, $txtoverview, $txtamenities, $rdcleartitle, $rdliabilities, $txtliabilities, $txttags, $txtdinspect, $txtsold, $txtdsold, $txtclientid_buyer, $txtlisted, $txtvisited, $rdstatus, $chkview;
	// $txtlatitude, $txtlongitude, $txtdor, $txtarea, $txtareabuiltup, $txtprice, $txtpricelisted, $txtdpossession, $txtbrokerageperc, $cmbuid_entry, $cmbuid_inspect, $txtamt_sold, $rdfeat, $txtdlastlist, $txtdlastvisit, $txtrank, 
	
	$data = array();
	$data[] = array($txtcode, 0, 0, 9);
	
	if(!empty($txtclientid))
		$data[] = array(GetXFromYID("select vName from client where iClientID=$txtclientid"), 'C', $txtclientid, 2);
	
	if(isset($PROPCLASS_ARR[$cmbpropclassid]))
		$data[] = array($PROPCLASS_ARR[$cmbpropclassid]['text'], 'PC', $txtclientid, 2);
	
	if(isset($ZONE_ARR[$cmbzoneid]))
		$data[] = array($ZONE_ARR[$cmbzoneid]['text'], 'Z', $cmbzoneid, 2);
	
	if(isset($LOC_ARR[$cmblocid]))
		$data[] = array($LOC_ARR[$cmblocid]['text'], 'L', $cmblocid, 2);
	
	if($txtcomplex!='')
		$data[] = array($txtcomplex, 0, 0, 2);
	
	if(isset($PROP_DEVPT_ARR[$rddevelstatus]))
		$data[] = array($PROP_DEVPT_ARR[$rddevelstatus]['text'], 0, 0, 2);
	
	if($txtlayout!='')
		$data[] = array($txtlayout, 0, 0, 1);
	
	if($txtoverview!='')
		$data[] = array($txtoverview, 0, 0, 1);
	
	if($txtamenities!='')
		$data[] = array($txtamenities, 0, 0, 1);
	
	if($rdcleartitle=='Y')
		$data[] = array('Clear Title', 0, 0, 1);
	
	if($rdliabilities=='Y')
		$data[] = array('Liabilities', 0, 0, 1);

	if($txtliabilities!='')
		$data[] = array($txtliabilities, 0, 0, 1);

	if($txttags!='')
		$data[] = array($txttags, 0, 0, 4);
		
	if(!empty($txtdinspect) && $txtdinspect!='0000-00-00')
		$data[] = array('Inspected', 0, 0, 1);
	
	if($txtsold=='Y')
		$data[] = array('Sold', 0, 0, 1);
	
	if(!empty($txtclientid_buyer))
		$data[] = array(GetXFromYID("select vName from client where iClientID=$txtclientid_buyer"), 'C', $txtclientid, 2);

	if(!empty($txtlisted))
		$data[] = array('Listed', 0, 0, 1);

	if(!empty($txtvisited))
		$data[] = array('Visited', 0, 0, 1);

	foreach($chkview as $view_id)
		if(isset($VIEW_ARR[$view_id]))
			$data[] = array($VIEW_ARR[$view_id]['text'], 'V', $view_id, 2);
	
	SetSysIndex('P', $txtpropertyid, $data);
}
?>
