<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'New Enquiry';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtleadid = $_GET["id"];
else if(isset($_POST["txtleadid"])) $txtleadid = $_POST["txtleadid"];
else $mode = "A";

$disp_url = "lead_disp.php";
$edit_url = "lead_edit.php";

$valid_modes = array("A", "I", "E", "U", "D", 'N');
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$client_id = '0';
	if(!empty($_GET['client_id'])) $client_id = $_GET['client_id'];
	JustID($client_id);
	
	$txtleadid = '0';
	$txtclientid = $client_id;
	$txtleadsourceid = '0';
	$cmbpropclassid = '0';
	$cmblocid = '0';
	$cmbviewid = '0';
	$cmbzoneid = '0';
	$txtdtlead = NOW;
	$txtbudget = '0';
	$txtdetails = '';
	$txtnotes = '';
	$cmbleadstatusid = $LEADSTATUSID_NEW;
	$txttlastactivity = '';
	$txtuserid = $sess_user_id;
	$txtscore = '0';
	$rdstatus = 'A';
	
	$chkview = array();
	$form_mode = "I";
}
else if($mode == 'I')
{
	$txtleadid = NextID("iLeadID", "lead");
	$txtclientid = db_input($_POST['txtclientid']);
	$txtclientname = db_input($_POST['txtclientname']);
	$txtleadsourceid = db_input($_POST['txtleadsourceid']);
	$cmbpropclassid = db_input($_POST['cmbpropclassid']);
	$cmblocid = db_input($_POST["cmblocid"]); 
	$cmbzoneid = db_input($_POST["cmbzoneid"]); 
	$txtdtlead = NOW;
	$txtbudget = db_input($_POST['txtbudget']);
	$txtdetails = db_input($_POST['txtdetails']);
	$txtnotes = db_input($_POST["txtnotes"]);
	$cmbleadstatusid = db_input($_POST["cmbleadstatusid"]); // $LEADSTATUSID_NEW; // 
	$txtuserid = $sess_user_id;
	$txtscore = '0'; // db_input($_POST['txtscore']);
//	$txttlastactivity = db_input($_POST["txttlastactivity"]);
//	$rdstatus = db_input($_POST["rdstatus"]);
	
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
	
	$q = "insert into lead values($txtleadid, $txtclientid, $txtleadsourceid, '$cmbpropclassid', '$cmblocid', 0, '$cmbzoneid', '$txtdtlead', '$txtbudget', '$txtdetails', '$txtnotes', $cmbleadstatusid, $txtuserid, '".NOW."', $txtscore, 'I')";
	$r = sql_query($q, 'LD_E.53');
	
	$ld_id = NextID("iLeadDatID", "lead_dat");
	$q = "insert into lead_dat values($ld_id, '$txtleadid', '$txtuserid', 'New Lead', '', '".NOW."', 'I', '0', '', '".NOW."', '".NOW."', $cmbleadstatusid, '0', 'A', 0, '0')";
	$r = sql_query($q, 'LDAT_E.57');

	$_SESSION[PROJ_SESSION_ID]->success_info = "Lead Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from lead where iLeadID=$txtleadid";
	$r = sql_query($q, 'LD_E.83');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtclientid = $o->iClientID;
	$txtleadsourceid = $o->iLeadSourceID;
	$cmbpropclassid = $o->iPropClassID;
	$cmblocid = $o->iLocID;
	$cmbviewid = $o->iViewID;
	$cmbzoneid = $o->iZoneID;
	$txtdtlead = $o->dtLead;
	$txtbudget = $o->iBudget;
	$txtdetails = $o->vDetails;
	$txtnotes = db_output($o->vNotes);
	$cmbleadstatusid = db_output($o->iLeadStatusID);
	$txtuserid = db_output($o->iUID);
	$txttlastactivity = $o->dtLastActivity;
	$txtscore = db_output($o->iScore);
	$rdstatus = db_output($o->cStatus);

	$form_mode = "U";
	$chkview = GetXArrFromYID("select iViewID from lead_views where iLeadID=$txtleadid");
}
else if($mode == 'U')
{
	$txtclientid = db_input($_POST['txtclientid']);
	$txtclientname = db_input($_POST['txtclientname']);
	$txtleadsourceid = db_input($_POST['txtleadsourceid']);
	$cmbpropclassid = db_input($_POST['cmbpropclassid']);
	$cmblocid = db_input($_POST["cmblocid"]); 
	$cmbzoneid = db_input($_POST["cmbzoneid"]); 
	$txtdtlead = NOW;
	$txtbudget = db_input($_POST['txtbudget']);
	$txtdetails = db_input($_POST['txtdetails']);
	$txtnotes = db_input($_POST["txtnotes"]);
	$cmbleadstatusid = db_input($_POST["cmbleadstatusid"]); // $LEADSTATUSID_NEW; // 
	$txtuserid = $sess_user_id;
	
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
		
	$old_clientid = GetXFromYID("select iClientID from lead where iLeadID=$txtleadid");
	
	$q = "update lead set iClientID=$txtclientid, iLeadSourceID=$txtleadsourceid, iPropClassID='$cmbpropclassid', iLocID='$cmblocid', iZoneID=$cmbzoneid, iBudget='$txtbudget', vDetails='$txtdetails', vNotes='$txtnotes', iUID='$txtuserid' where iLeadID=$txtleadid";
	$r = sql_query($q, 'LD_E.98');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Lead Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if(!$chk)
	{
		$q = "delete from lead_dat where iLeadID=$txtleadid";
		$r = sql_query($q, 'LD_E.112');

		$q = "delete from lead where iLeadID=$txtleadid";
		$r = sql_query($q, 'LD_E.115');

		$_SESSION[PROJ_SESSION_ID]->success_info = "Lead Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtleadid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Lead Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtleadid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	if(!empty($txtclientid) && !empty($old_clientid) && $old_clientid==$txtclientid)
	{
		$txtclient_phone = $_POST['txtclient_phone'];
		$txtclient_mobile = $_POST['txtclient_mobile'];
		$txtclient_email = $_POST['txtclient_email'];
		$q = "update client set vLandline='$txtclient_phone', vMobile='$txtclient_mobile', vEmail='$txtclient_email' where iClientID=$txtclientid";
		$r = sql_query($q, 'P_E.242');
	}
	
	$q = "delete from lead_views where iLeadID=$txtleadid";
	$r = sql_query($q, 'P_E.238');
	
	$chkview = array();
	if(isset($_POST['chkview']))
	{
		$chkview = $_POST['chkview'];
		
		$q_str = '';
		foreach($chkview as $view_id)
			$q_str .= ", ($txtleadid, $view_id)";
			
		$q = "insert into lead_views values ".substr($q_str, 1);
		$r = sql_query($q, 'P_E.247');
	}

	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
		
	header("location:" . $edit_url."?mode=E&id=$txtleadid");
	exit;
}

$txtcontactname = $txtclientname = $txtclient_phone = $txtclient_phone = $txtclient_mobile = $txtclient_email = $txtclient_contact = '';
if(!empty($txtclientid))
{
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
	$r = sql_query($q, 'P_E.276');
	if(sql_num_rows($r))
		list($txtclientname, $txtclient_phone, $txtclient_mobile, $txtclient_email) = sql_fetch_row($r);
}

$chk_view_arr = array();
foreach($VIEW_ARR as $view_id=>$V)
	$chk_view_arr[$view_id] = $V['text'];
	
$lp_data = $lp_pid_arr = $p_data = array();
$lead_dat_count = 0;
if($mode=='E')
{
	$q = "select pl.iUID_list, pl.dtList, pl.iUID_visit, pl.dVisit, pl.cReaction, pl.vNotes,
			p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
			p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
			p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName 
			from lead_property as pl left join property as p on pl.iPropertyID=p.iPropertyID left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where pl.iLeadID=$txtleadid 
			order by p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
	$r = sql_query($q, 'LEAD_E.198');
	$lp_data = sql_get_data($r);
	
	foreach($lp_data as $o)
		$lp_pid_arr[] = $o->iPropertyID;
	
	$keywords_str = '';
	if(isset($PROPCLASS_ARR[$cmbpropclassid])) $keywords_str .= ', type:'.$PROPCLASS_ARR[$cmbpropclassid]['text'];
	foreach($chkview as $view_id)	if(isset($VIEW_ARR[$view_id])) $keywords_str .= ', view:'.$VIEW_ARR[$view_id]['text'];
	if(isset($LOC_ARR[$cmblocid])) $keywords_str .= ', location:'.$LOC_ARR[$cmblocid]['text'];
	if(isset($ZONE_ARR[$cmbzoneid])) $keywords_str .= ', zone:'.$ZONE_ARR[$cmbzoneid]['text'];
	
	if($keywords_str!='')
	{
		$keywords_str = trim(substr($keywords_str, 1));
		list($cond_str, $match_str) = ParseKeywordSearch($keywords_str);
		if(count($lp_pid_arr)) $cond_str .= " and p.iPropertyID not in (".implode(', ', $lp_pid_arr).")";
		
		if($txtbudget>0) $cond_str .= " and iPrice <= ".($txtbudget + ($txtbudget * 0.1));
		
		$q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
				p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
				p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName, sum(i.iValue * match(i.vContent) against ('$match_str'))+1 as index_i 
				from property as p left join sys_index as i on p.iPropertyID=i.iRefID and i.cRefType='P' left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 
				where 1 $cond_str group by p.iPropertyID order by index_i desc, p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
		$r = sql_query($q, 'LEAD_E.215');
		$p_data = sql_get_data($r);
	}
	
	$lead_dat_count = GetXFromYID("select count(*) from lead_dat where iLeadID=$txtleadid");
}

$lp_data_len = count($lp_data);
$p_data_len = count($p_data);

$PAGE_SUB_TITLE = '';
if($mode=='E')
{
	$PAGE_TITLE = $txtclientname; // '#'.$txtleadid.' - '.$txtclientname;
	
	$propclass_name = $loc_name = $zone_name = $view_name_str = '';
	// $chk_view_arr = array();
	
	if(isset($PROPCLASS_ARR[$cmbpropclassid])) $propclass_name = $PROPCLASS_ARR[$cmbpropclassid]['name'];
	if(isset($LOC_ARR[$cmblocid])) $loc_name = $LOC_ARR[$cmblocid]['name'];
	if(isset($ZONE_ARR[$cmbzoneid])) $zone_name = $ZONE_ARR[$cmbzoneid]['name'];

	foreach($VIEW_ARR as $view_id=>$V)
		if(isset($chkview[$view_id]))
			$view_name_str .= ', '.$V['text'];
	
	$PAGE_TITLE_TMP = '';
	if(!empty($propclass_name)) $PAGE_TITLE_TMP .= ', '.$propclass_name;
	if(!empty($loc_name))		$PAGE_TITLE_TMP .= ', '.$loc_name;
	if(!empty($zone_name))		$PAGE_TITLE_TMP .= ', '.$zone_name;
	if($txtbudget>0)			$PAGE_TITLE_TMP .= ', '.$txtbudget.' Cr';
	
//	if(!empty($txtpricelisted)) $PAGE_TITLE_TMP .= ' | Price: '.$txtpricelisted.' Cr';
	if($PAGE_TITLE_TMP!='')		$PAGE_TITLE .= ' - '.substr(strtolower($PAGE_TITLE_TMP), 2);
	
	$PAGE_SUB_TITLE = '';
	if($view_name_str!='')	$PAGE_SUB_TITLE .= $view_name_str; // ', '.implode(', ', $view_name_arr);
	if($txtdetails!='')		$PAGE_SUB_TITLE .= ', (<em>'.$txtdetails.'</em>)'; // ', '.implode(', ', $view_name_arr);
	if($PAGE_SUB_TITLE!='') $PAGE_SUB_TITLE = substr($PAGE_SUB_TITLE, 2);
}
?>
<link type="text/css" href="assets/js/raty/jquery.raty.css" />
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?>
        <div class="pull-right">
          <?php
if($txtclientid)
{
?>
          <a href="client_edit.php?mode=E&id=<?php echo $txtclientid; ?>">
          <button class="btn btn-sm btn-primary"> <i class="fa fa-search"></i> View Client</button>
          </a>
          <?php
}

if($mode=='E' && $txtleadid)
{
	$is_this_lead_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L'][$txtleadid]))? true: false;
?>
          <a href="sop_disp.php?lead_id=<?php echo $txtleadid; ?>&is_popup=1" name="quick_popup" iframe_width="80%" iframe_height="80%" title="Use Data">
          <button class="btn btn-sm btn-info"> <i class="fa fa-plus"></i> SOP</button>
          </a> <a href="lead_dat_edit.php?lead_id=<?php echo $txtleadid; ?>&is_popup=1" title="Add New Interaction" name="quick_popup" iframe_width="90%" iframe_height="80%">
          <button class="btn btn-sm btn-info"> <i class="fa fa-plus"></i> Activity</button>
          </a>
          <button class="btn <?php echo ($is_this_lead_in_cart)? 'btn-danger': 'btn-success'; ?>" title="<?php echo ($is_this_lead_in_cart)? 'Remove From List': 'Add To List'; ?>" onclick="ShortList(this, 'L', <?php echo $txtleadid; ?>);"> <i class="fa fa-shopping-cart"></i> </button>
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
                <li <?php if(true || $mode=='A') echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead">Details</a> </li>
                <li <?php if(false && $mode=='E') echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead_dat_disp"><?php echo $lead_dat_count; ?> Activites</a> </li>
                <li> <a data-toggle="tab" href="#div_lead_property"><?php echo $lp_data_len; ?>/ <?php echo $p_data_len; ?> Properties</a> </li>
              </ul>
              <!--/panel-heading -->
              <div class="tab-content" style="margin-top:0px;padding-top:0px;">
                <div id="div_lead" class="tab-pane <?php if(true || $mode=='A') echo 'active'; ?>">
                  <div class="content-panel" id="div_edit" <?php if($mode=='E') {?>style="display:none;"<?php } ?>>
                    <div class="form">
                      <form name="frm_lead" id="frm_lead" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                        <input type="hidden" name="add_mode" value="N" />
                        <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                        <input type="hidden" name="txtleadid" id="txtleadid" value="<?php echo $txtleadid; ?>">
                        <input type="hidden" name="txtscore" class="form-control" id="txtscore" value="<?php echo $txtscore; ?>" />
                        <div class="form-group">
                          <label for="txtclientname" class="control-label col-sm-1 lbl_txt">Client :</label>
                          <div class="col-sm-5">
                            <input type="hidden" name="txtclientid" class="form-control" id="txtclientid" value="<?php echo $txtclientid; ?>" />
                            <input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" opt_auto_src="auto_client" required />
                          </div>
                          <label for="txtleadsourceid" class="col-sm-1 control-label lbl_txt">By :</label>
                          <div class="col-sm-2"><?php echo FillData($txtleadsourceid, 'txtleadsourceid', 'COMBO2', 'Y', 'iLeadSourceID, vName', 'gen_leadsource', 'N', 'iRank, vName'); ?></div>
                          <div class="col-md-1 col-md-offset-2" align="center"> <a href="#" onClick="SwitchTabs('div_edit', 'div_view'); return false;">display</a> </div>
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
                          <label for="txtbudget" class="col-sm-1 control-label lbl_txt">Budget :</label>
                          <div class="col-sm-2">
                            <div class="input-group">
                              <input type="text" name="txtbudget" class="form-control txtnum" id="txtbudget" value="<?php echo $txtbudget; ?>" />
                              <label for="txtprice" class="input-group-addon">Cr</label>
                            </div>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="cmbpropclassid" class="col-sm-1 control-label lbl_txt">Type :</label>
                          <div class="col-sm-3"> <?php echo FillCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO2', '0', $PROPCLASS_ARR); ?> </div>
                          <label for="cmblocid" class="control-label col-sm-1 lbl_txt">Location :</label>
                          <div class="col-sm-3"> <?php echo FillCombo($cmblocid, 'cmblocid', 'COMBO2', '0', $LOC_ARR); ?> </div>
                          <label for="cmbzoneid" class="control-label col-sm-1 lbl_txt">Zone :</label>
                          <div class="col-sm-3"> <?php echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); ?> </div>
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
if($mode=='E')
{
?>
                            <button class="btn btn-theme04" onClick="ConfirmDelete('Lead', '<?php echo $edit_url.'?mode=D&id='.$txtleadid; ?>');" type="button">Delete</button>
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
if($mode=='E')
{
?>
                  <div class="content-panel" id="div_view">
                    <div class="row">
                      <div class="col-md-12">
                        <table class="table table-striped table-hover">
                          <tbody>
                            <tr>
                              <td width="17%" align="right"><strong>Stage :</strong></td>
                              <td><?php echo GetXFromYID("select vName from lead_status where iLeadStatusID=$cmbleadstatusid"); ?>
                                <div class="pull-right" align="center"> <a href="#" onClick="SwitchTabs('div_view', 'div_edit'); return false;">edit view</a> </div></td>
                            </tr>
                            <?php
	if(!empty($txtclientid))
	{		
?>
                            <tr>
                              <td align="right"><strong>Client :</strong></td>
                              <td><?php echo $txtclientname; ?> (phone: <?php echo $txtclient_phone; ?>, mobile: <?php echo $txtclient_mobile; ?>, email: <?php echo $txtclient_email; ?>)</td>
                            </tr>
                            <?php
	}

if(!empty($propclass_name))
	{
?>
                            <tr>
                              <td align="right"><strong>Type :</strong></td>
                              <td><?php echo $propclass_name; ?></td>
                            </tr>
                            <?php
	}
	
	if($txtbudget > 0)
	{
?>
                            <tr>
                              <td align="right"><strong>Budget :</strong></td>
                              <td><?php echo $txtbudget; ?> Cr</td>
                            </tr>
                            <?php
	}

	if(!empty($loc_name))
	{
?>
                            <tr>
                              <td align="right"><strong>Location :</strong></td>
                              <td><?php echo $loc_name; ?></td>
                            </tr>
                            <?php
	}

	if($view_name_str!='')
	{
?>
                            <tr>
                              <td align="right"><strong>View(s) :</strong></td>
                              <td><?php echo substr($view_name_str, 2); ?></td>
                            </tr>
                            <?php
	}

	if(!empty($zone_name))
	{
?>
                            <tr>
                              <td align="right"><strong>Zone :</strong></td>
                              <td><?php echo $zone_name; ?></td>
                            </tr>
                            <?php
	}

	if($txtdetails!='')
	{
?>
                            <tr>
                              <td align="right"><strong>Requirements :</strong></td>
                              <td><?php echo $txtdetails; ?></td>
                            </tr>
                            <?php
	}

	if($txtnotes!='')
	{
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
if($mode=='E')
{
	$is_lead_dat_widget = true;
	$lead_dat_widget_lead_id = $txtleadid;
?>
                <div id="div_lead_dat_disp" class="tab-pane <?php if(false && $mode=='E') echo 'active'; ?>">
                  <div class="row">
                    <div class="col-md-12">
                      <?php require_once("lead_dat_list.php"); ?>
                    </div>
                  </div>
                </div>
                <!--/tab-pane -->
                <div id="div_lead_property" class="tab-pane">
                  <table class="table table-striped table-hover">
                    <thead>
                      <tr>
                        <th><?php echo $lp_data_len; ?> Visited Properties</th>
                        <th width="40%">Feedback</th>
                      </tr>
                    </thead>
                    <tbody id="tbody_assoc">
                      <?php	
	if($lp_data_len)
	{
		foreach($lp_data as $i=>$o)
		{
			$property_id = $o->iPropertyID;
			$x_key = $txtleadid.'.'.$property_id;
			
			$pl_list_uid = $o->iUID_list;
			$pl_list_dt = $o->dtList;
			$pl_visit_uid = $o->iUID_visit;
			$pl_visit_dt = $o->dVisit;
			$pl_reaction = $o->cReaction;
			$pl_notes = $o->vNotes;			
			
			$pl_reaction_str = $pl_visit_str = '';
			if($pl_reaction=='Y') $pl_reaction_str = '<label class="btn btn-sm btn-success"><i class="fa fa-thumbs-up"></i></label>';
			else if($pl_reaction=='N') $pl_reaction_str = '<label class="btn btn-sm btn-danger"><i class="fa fa-thumbs-down"></i></label>';
			
			if($pl_visit_dt!='0000-00-00')
				$pl_visit_str = '<div><strong>visited with </strong> '.$USER_ARR[$pl_visit_uid]['text'].' <strong>on</strong> '.FormatDate($pl_visit_dt).'</div>';
?>
                      <tr valign="top">
                        <td><?php echo BuildPropertyRow(($i+1), $o, 'lead', false); ?></td>
                        <td><input type="checkbox" name="chk[]" id="chk_<?php echo $x_key; ?>" value="<?php echo $x_key; ?>" style="display:none;" />
                          <span class="pull-right"> &nbsp;<a href="lead_property_notes.php?lead_id=<?php echo $txtleadid; ?>&property_id=<?php echo $property_id; ?>&is_popup=1" name="quick_popup" iframe_width="80%" iframe_height="80%" id="btnedit_<?php echo $property_id; ?>" class="btn btn-xs btn-default"><i class="fa fa-edit"></i> edit</a>&nbsp;
                          <label id="btnfeedback_<?php echo $property_id; ?>" onClick="AddFeedback(this, <?php echo $property_id; ?>);" class="opt_feedback btn btn-xs btn-danger"><i class="fa fa-plus"></i> Feedback</label>
                          </span>
                          <div id="divfeedback_<?php echo $txtleadid; ?>-<?php echo $property_id; ?>">
                            <div> <?php echo $pl_reaction_str; ?> </div>
                            <?php echo $pl_visit_str; ?>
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
                  <!-- -->
                  <table class="table table-striped table-hover">
                    <thead>
                      <tr>
                        <th><?php echo $p_data_len; ?> Matching Properties</th>
                        <th width="40%">&nbsp;</th>
                      </tr>
                    </thead>
                    <tbody id="tbody_match">
                      <?php	
	if($p_data_len)
	{
		foreach($p_data as $i=>$o)
		{
			$property_id = $o->iPropertyID;
			$x_key = $txtleadid.'.'.$property_id;
?>
                      <tr valign="top">
                        <td><?php echo BuildPropertyRow(($i+1), $o, 'lead', false); ?></td>
                        <td align="center"><span class="pull-right">
                          <label id="btnfeedback_<?php echo $property_id; ?>" onClick="AddFeedback(this, <?php echo $property_id; ?>);" class="opt_feedback btn btn-xs btn-success"><i class="fa fa-plus"></i> Feedback</label>
                          </span></td>
                      </tr>
                      <?php
		}
	}
?>
                    </tbody>
                  </table>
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
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript">
$(document).ready(function(){
	// $.fn.raty.defaults.path = '../lib/images';
//	$.fn.raty.defaults.path = 'assets/js/raty/images';
//	$('.div_score').each(function () {
//		$(this).raty({targetScore : '#txtscore', score: $(this).attr('data-score'), readOnly: true,  space: false});
//	});
	
	// $('.div_score').raty({cancel : true, target : '#txtscore'});
	// $('#cmbleadstatusid').click(function () { $(this).attr('style', ''); });
});

function AddFeedback(btn_obj, property_id)
{
	var lead_id = $('#txtleadid').val();
	
	$.get(ajax_url, {response:'TOGGLE_LEAD_PROPERTY_ASSOC', lead_id:lead_id, property_id:property_id}, function(result) {  
		// alert(result);
	//		alert('divfeedback_'+property_id);
	//		alert(document.getElementById('divfeedback_'+property_id).outerHTML);
		if(result=='1') // just added shift up
		{
			$(btn_obj).addClass('btn-danger').removeClass('btn-success');
			$('#tbody_assoc').append(btn_obj.parentNode.parentNode.parentNode.outerHTML);
		}
		else	// just removed, drop down
		{
			$(btn_obj).addClass('btn-success').removeClass('btn-danger');
			$('#tbody_match').append(btn_obj.parentNode.parentNode.parentNode.outerHTML);
		}	// */
	}).error(function(err) {
		alert('error '+err.responseText);
	});
	
	RemoveRowByObj(btn_obj.parentNode.parentNode.parentNode);
	// alert(document.getElementById('divfeedback_'+property_id).outerHTML);
}
</script>
