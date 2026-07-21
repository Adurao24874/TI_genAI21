<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'New Deal';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtdealid = $_GET["id"];
else if(isset($_POST["txtdealid"])) $txtdealid = $_POST["txtdealid"];
else $mode = "A";

$disp_url = "deal_disp.php";
$edit_url = "deal_edit.php";

$PAGE_SUB_TITLE='';
// $CLIENT_ARR = GetXARRFromYID("select iClientID,vName from client where cStatus='A'",3);


$valid_modes = array("A", "I", "E", "U", "D", 'N');
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtdealid = '0';
	$txtleadid = '0';
	$txtclientid = '0'; 
	$txtpropertyid = '0';
	$txtdconfirm = TODAY2;
	$txtregdate = '';
	$txtamt_gross = '0';
	$txtamt_net = '0';
	$txtamt_brokerage = '0';
	$txtdetails = '';
	$txtnotes = '';
	$txtcomplscore = 0;
	$chkbrokerage_recd = 'N';
	$txtdop = '';
	$cmbpaymode = '0';
	$txtpaynotes= '';
	$txtapplicable = (isset($_GET['app']))? $_GET['app']: 'I';
	$rdstatus = 'A';

	$txtleadname = '';
	
	if(!empty($_GET['lead_id']))	$txtleadid = $_GET['lead_id'];
	JustID($txtleadid);
	
	if($txtleadid)
	{
		$txtclientid = GetXFromYID("select iClientID from leads where iLeadID=$txtleadid");
		JustID($txtclientid);
	}		

	$form_mode = "I";
}
else if($mode == 'I')
{
	$txtdealid = NextID("iDealID", "deal");
	$txtleadid = $_POST['txtleadid'];
	$txtclientid = db_input($_POST['txtclientid']);
	$txtpropertyid = db_input($_POST['txtpropertyid']);
	$txtdconfirm = ConvertFromDMYToYMD(db_input($_POST['txtdconfirm']));
  $txtdconfirm = (!empty($txtdconfirm) ? "'$txtdconfirm'" : 'NULL');

	$txtregdate = ConvertFromDMYToYMD(db_input($_POST['txtregdate']));
  $txtregdate = (!empty($txtregdate) ? "'$txtregdate'" : 'NULL');

	$txtamt_gross = db_input($_POST['txtamt_gross']);
	$txtamt_net = db_input($_POST['txtamt_net']);
	$txtamt_brokerage = db_input($_POST['txtamt_brokerage']);
	$txtdetails = db_input($_POST['txtdetails']);
	$txtnotes= db_input($_POST['txtnotes']);

	$chkbrokerage_recd = (!empty($_POST['chkbrokerage_recd']))? $_POST['chkbrokerage_recd']:'N';
	$cmbpaymode = db_input($_POST['cmbpaymode']);
	$txtdop = ConvertFromDMYToYMD(db_input($_POST['txtdop']));
  $txtdop = (!empty($txtdop) ? "'$txtdop'" : 'NULL');

	$txtpaynotes= db_input($_POST['txtpaynotes']);
	$txtapplicable = db_input($_POST['txtapplicable']);
	$rdstatus = 'I'; // db_input($_POST["rdstatus"]);
	
	JustID($txtclientid);
	
  $q = "insert into deal(iDealID, iLeadID, iClientID, iPropertyID, dConfirmation, dRegistrationDate, fConsiderationGrossAmt, fConsiderationNetAmt, fBrokerageAmt, vDetails, vNotes, cBrokerageRecd, cPayMode, dDop, vPaymentNotes, cApplicability, cStatus, dtLastActivity, iComplScore)
  values($txtdealid, $txtleadid, $txtclientid, $txtpropertyid, $txtdconfirm, $txtregdate, $txtamt_gross, $txtamt_net, $txtamt_brokerage, '$txtdetails', '$txtnotes', '$chkbrokerage_recd', '$cmbpaymode', $txtdop, '$txtpaynotes', '$txtapplicable', 'I', '".NOW."', 0)";
  $r = sql_query($q, 'DL_E.74');
	
	$is_reg_dt = IsDate($txtregdate);
	
	// $q = "select * from sop_checklist where cApplicability in ('$txtapplicable', 'A')";
	$q = "select a.iSOPID, a.iOffsetDDay, a.cOffsetDDay, b.iSOPCLID from sop_stage as a, sop_checklist as b where a.iSOPID=b.iSOPID and a.cApplicability in ('$txtapplicable', 'A') order by a.iRank, a.iSOPID, b.iRank, b.iSOPCLID";
	$r = sql_query($q, 'DL_E.77');
	for($i=0;list($sop_id, $sop_offset_day, $sop_offset_flag, $sop_clid) = sql_fetch_row($r); $i++)
	{			
		$txtdealclid = NextID("iDealCheckListID", "deal_checklist");
    $d_alert = (!empty($sop_offset_flag) && $sop_offset_flag == 'Y' && $is_reg_dt)
    ? DateTimeAdd($txtregdate, ($sop_offset_day * -1), 0, 0, 0, 0, 0, 'Y-m-d')
    : null;

$d_alert_sql = is_null($d_alert) ? "NULL" : "'" . $d_alert . "'";

$q1 = "INSERT INTO deal_checklist(iDealCheckListID, iDealID, iSOPID, iSOPCLID, dAlert, cDone, vNotes, cStatus) VALUES (
    $txtdealclid, $txtdealid, $sop_id, $sop_clid, $d_alert_sql, 'A', '', 'I')";

    
    $r1 = sql_query($q1, 'DL_E.88');
	}
	
	$_SESSION[PROJ_SESSION_ID]->success_info = "Deal Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from deal where iDealID=$txtdealid";
	$r = sql_query($q, 'DL_E.83');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtleadid = $o->iLeadID;
	$txtclientid = $o->iClientID;
	$txtpropertyid = $o->iPropertyID;
	$txtdconfirm = $o->dConfirmation;
	$txtregdate = $o->dRegistrationDate;
	$txtamt_gross = $o->fConsiderationGrossAmt;
	$txtamt_net = $o->fConsiderationNetAmt;
	$txtamt_brokerage = $o->fBrokerageAmt;
	$txtdetails = $o->vDetails;
	$txtnotes = $o->vNotes;
	
	$txtcomplscore = $o->iComplScore;
	$chkbrokerage_recd = $o->cBrokerageRecd;
	$txtdop = $o->dDop;
	$cmbpaymode = $o->cPayMode;
	$txtpaynotes= $o->vPaymentNotes;
	$txtapplicable = $o->cApplicability;
	$rdstatus = db_output2($o->cStatus);
	$PAGE_SUB_TITLE = GetPropertyName($txtpropertyid);

	$form_mode = "U";


	//$txtclientname = GetXFromYID("select vName  from client where iClientID=$txtclientid");
}
else if($mode == 'U'){ 
  
 //DFA($_POST);
  // exit;
	// $_POST['txtleadid'];
	//list($a,$b)= split('.',$_POST['txtleadid'],2);
  $leadid_parts = explode('.', $_POST['txtleadid'], 2);
  $a = $leadid_parts[0];
  $b = isset($leadid_parts[1]) ? $leadid_parts[1] : '';
  $txtleadid = (!empty($b) ? "'$b'" : 0);
	$txtclientid = db_input($_POST['txtclientid']);
	$txtdconfirm = ConvertFromDMYToYMD(db_input($_POST['txtdconfirm']));
	$txtdconfirm = (!empty($txtdconfirm) ? "'$txtdconfirm'" : 'NULL');
 
	$txtregdate = ConvertFromDMYToYMD(db_input($_POST['txtregdate']));
	$txtregdate = (!empty($txtregdate) ? "'$txtregdate'" : 'NULL');


	$txtapplicable = db_input($_POST['txtapplicable']);
	$txtamt_net = db_input($_POST['txtamt_net']);
	$txtamt_brokerage = db_input($_POST['txtamt_brokerage']);
	$txtamt_gross = db_input($_POST['txtamt_gross']);
	$txtdetails = db_input($_POST['txtdetails']);
	$chkbrokerage_recd = (!empty($_POST['chkbrokerage_recd']))? $_POST['chkbrokerage_recd']:'N';
	$txtpaynotes= db_input($_POST['txtpaynotes']);
	$txtdop = ConvertFromDMYToYMD(db_input($_POST['txtdop']));
  $txtdop = (!empty($txtdop) ? "'$txtdop'" : 'NULL');
$txtpropertyid = db_input($_POST['txtpropertyid']);
	$cmbpaymode = db_input($_POST['cmbpaymode']);
	$txtnotes= db_input($_POST['txtnotes']);
	$txtpaynotes= db_input($_POST['txtpaynotes']);
	//$rdstatus = db_input($_POST["rdstatus"]);
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
		
	$old_clientid = GetXFromYID("select iClientID from deal where iDealID=$txtdealid");
	
	$q = "update deal set iClientID=$txtclientid, iLeadID=$txtleadid, iPropertyID=$txtpropertyid, dConfirmation=$txtdconfirm, dRegistrationDate=$txtregdate, fConsiderationGrossAmt=$txtamt_gross, fConsiderationNetAmt=$txtamt_net, fBrokerageAmt=$txtamt_brokerage, vDetails='$txtdetails', vNotes='$txtnotes',  cBrokerageRecd='$chkbrokerage_recd', cPayMode='$cmbpaymode', dDop=$txtdop, vPaymentNotes='$txtpaynotes', cApplicability='$txtapplicable' where iDealID=$txtdealid";
	//echo $q;exit;
	$r = sql_query($q, 'DL_E.98');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Deal Details Successfully Updated";
}
elseif($mode == "D")
{
  //DFA($_POST);

	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;
  $txtpropertyid =0;
   $txtpropertyid = GetXFromYID("Select iPropertyID from deal WHERE iDealID=$txtdealid");
	$q = "delete from deal_checklist where iDealID=$txtdealid";
	$r = sql_query($q, 'DL_E.112');

	$q = "delete from deal where iDealID=$txtdealid";
	$r = sql_query($q, 'DL_E.115');
 
  if (!empty($txtpropertyid) && $txtpropertyid != 0) {
    $propDeal = sql_query("UPDATE property SET cSold='', dSold='NULL', iClientID_Buyer='', fAmtSold='' WHERE iPropertyID=$txtpropertyid", "Deal.PDD.123");
  }

	$_SESSION[PROJ_SESSION_ID]->success_info = "Deal Details Successfully Deleted";
	$loc_str = $edit_url . "?mode=E&id=$txtdealid";	

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtdealid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
// echo $txtregdate;
// echo $txtclientid;
// echo $txtamt_gross;

// echo "UPDATE property SET cSold='Y', dSold=$txtregdate, iClientID_Buyer=$txtclientid, fAmtSold=$txtamt_net WHERE iPropertyID=$txtpropertyid";
//  exit;

$propUpdate=sql_query("UPDATE property SET cSold='Y', dSold=$txtregdate, iClientID_Buyer=$txtclientid, fAmtSold=$txtamt_net WHERE iPropertyID=$txtpropertyid","Deal.PE.123");
	
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
		
	header("location:" . $edit_url."?mode=E&id=$txtdealid");
	exit;
}

$txtpropertyname = (!empty($txtpropertyid))? GetPropertyName($txtpropertyid): '';

$txtcontactname = $txtclientname = $txtclient_phone = $txtclient_phone = $txtclient_mobile = $txtclient_email = $txtclient_contact = '';
if(!empty($txtclientid))
{
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
	$r = sql_query($q, 'L_E.276');
	if(sql_num_rows($r))
		list($txtclientname, $txtclient_phone, $txtclient_mobile, $txtclient_email) = sql_fetch_row($r);
}

$PAGE_TITLE = '#'.$txtdealid.': '.$txtclientname;
if($txtregdate!='0000-00-00') $PAGE_SUB_TITLE .= ' | REG DT: '.FormatDateForIMS($txtregdate);
if($txtamt_net>0) $PAGE_SUB_TITLE .= ' | Net Amt: '.$txtamt_net.' Cr';

?>
<?php include_once("load.header.php"); ?>
<script type="text/javascript">
function Validate(frm)
{
	return true;
}
</script>
<link type="text/css" href="assets/js/raty/jquery.raty.css" />
      <h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?> 
<div class="pull-right">
          <?php
if($txtleadid)
{
?>
          <a href="lead_edit.php?mode=E&id=<?php echo $txtleadid; ?>">
          <button class="btn btn-sm btn-warning"> <i class="fa fa-search"></i> View Lead</button>
          </a>
          <?php
}
?>
        </div>
		</h3>
      <h5><?php echo $PAGE_SUB_TITLE; ?></h5>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12 mt">
          <div class="row content-panel">
            <div class="panel-heading">
              <ul class="nav nav-tabs nav-justified">
                <li <?php if($mode=='A') echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead">Details</a> </li>
                <li <?php if($mode=='E') echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead_dat_disp"> Checklist</a> </li>
                <!--<li> <a data-toggle="tab" href="#div_lead_property"><?php //echo $lp_data_len; ?>/ <?php //echo $p_data_len; ?> Properties</a> </li>-->
              </ul>
              <!--/panel-heading -->
              <div class="tab-content" style="margin-top:0px;padding-top:0px;">
                <div id="div_lead" class="tab-pane <?php if($mode=='A') echo 'active'; ?>">
                  <div class="content-panel" id="div_edit" <?php if($mode=='E') {?>style="display:none;"<?php } ?>>
                    <div class="form">
                      <form name="frm_lead" id="frm_lead" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                        <input type="hidden" name="add_mode" value="N" />
                        <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                        <input type="hidden" name="txtdealid" id="txtdealid" value="<?php echo $txtdealid; ?>">
                        <input type="hidden" name="txtleadid" id="txtleadid" value="<?php echo $txtleadid; ?>">
                        <input type="hidden" name="txtclientid" id="txtclientid" value="<?php echo $txtclientid; ?>" />
                        <input type="hidden" name="txtpropertyid" id="txtpropertyid" value="<?php echo $txtpropertyid; ?>" />
                        <input type="hidden" name="txtapplicable" id="txtapplicable" value="<?php echo $txtapplicable; ?>" />
                        <div class="form-group">
                          <label for="txtclientname" class="control-label col-sm-2 lbl_txt">Client :<span class="err">*</span></label>
                          <?php if($mode=='A' && !$txtclientid) {?><div class="col-sm-2 "><input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="" opt_id="txtclientid" opt_auto_src="auto_client" required />
                          </div><?php } else {?><label class="control-label col-sm-2"><?php echo $txtclientname; ?></label><?php } ?>
                          <label  class="col-sm-1 control-label lbl_txt">Confirmed On :</label>
                          <div class="col-sm-2">
                            <div class="input-group">
                              <input id="txtdconfirm" class="datepicker form-control"  value="<?php echo FormatDate($txtdconfirm, "U"); ?>" name="txtdconfirm" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdconfirm"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
						  <label  class="col-sm-1 control-label lbl_txt">Registration :</label>
						  <div class="col-sm-2">
                            <div class="input-group">
                              <input id="txtregdate" class="datepicker form-control"  value="<?php echo FormatDate($txtregdate, "U"); ?>" name="txtregdate" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014" readonly  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtregdate"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-2" align="center"> <a href="#" onClick="SwitchTabs('div_edit', 'div_view'); return false;">display</a> </div>
                        </div>
                                                  
                        <div class="form-group">
                          <label for="txtproperty" class="col-sm-2 control-label lbl_txt">Property :</label>
                          <div class="col-sm-4">
                          <?php if($mode=='E' && !empty($txtpropertyname)) { ?>
                            <input type="text" name="txtpropertyname" id="txtpropertyname" class="form-control" value="<?php echo $txtpropertyname; ?>" readonly />
                          <?php } else { ?>
                            <input type="text" name="txtpropertyname" id="txtpropertyname" class="form-control opt_auto" opt_auto_src="auto_property" opt_id="txtpropertyid" value="<?php echo $txtpropertyname; ?>" placeholder="Property Code" />
                          <?php } ?>
                          </div>						  
                        </div>
                        <div class="form-group">
                          <label class="col-sm-2 control-label lbl_txt">Consideration :</label>
                          <div class="col-sm-2">
                            <div>Net Amount (Cr)</div>
                            <input type="text" name="txtamt_net" class="form-control txtnum" id="txtamt_net" value="<?php echo $txtamt_net; ?>" />
                          </div>
                          <div class="col-sm-1" align="center">&nbsp;</div>
                          <div class="col-sm-2">
                            <div>Brokerage Fee (Cr)</div>
                            <input type="text" name="txtamt_brokerage" class="form-control txtnum" id="txtamt_brokerage" value="<?php echo $txtamt_brokerage; ?>" />
                          </div>
                          <div class="col-sm-1" align="center">&nbsp;</div>
                          <div class="col-sm-2">
                            <div>Brokerage Fee + GST (Cr)</div>
                            <input type="text" name="txtamt_gross" class="form-control txtnum" id="txtamt_gross" value="<?php echo $txtamt_gross; ?>" />
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-sm-2 control-label lbl_txt">Details :</label>
                          <div class="col-sm-9">
                            <textarea name="txtdetails" id="txtdetails" class="form-control"><?php echo $txtdetails; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-sm-2 control-label lbl_txt">Brokerage :</label>
                          <label class="col-sm-1 control-label">
                            <input id="chkbrokerage_recd" type="checkbox" value="Y" name="chkbrokerage_recd"> Received
							</label>
                          <label class="col-sm-1 control-label lbl_txt"> On :</label>
                          <div class="col-sm-2">
                            <div class="input-group">
                              <input id="txtdop" class="datepicker form-control"  value="<?php echo FormatDate($txtdop, "U"); ?>" name="txtdop" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdop"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                          <label class="col-sm-1 control-label lbl_txt">By :</label>
                          <div class="col-sm-2"> <?php echo FillCombo($cmbpaymode, 'cmbpaymode', 'COMBO', '0', $PAY_MODE_ARR); ?></div>
                        </div>
						<div class="form-group">
                          <label for="txtpaynotes" class="col-sm-2 control-label lbl_txt">Payment Details :</label>
                          <div class="col-sm-9">
                            <textarea name="txtpaynotes" id="txtpaynotes" class="form-control"><?php echo $txtpaynotes; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <label for="txtnotes" class="col-sm-2 control-label lbl_txt">PMG Notes :</label>
                          <div class="col-sm-9">
                            <textarea name="txtnotes" id="txtnotes" class="form-control"><?php echo $txtnotes; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <div class="col-sm-2" align="center">
                            <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                          </div>
                          <div class="col-sm-7">
                            <button class="btn btn-theme" type="submit">Save</button>
                            <?php
if($mode=='E')
{
?>
                            <button class="btn btn-theme04" onClick="ConfirmDelete('Lead', '<?php echo $edit_url.'?mode=D&id='.$txtdealid; ?>');" type="button">Delete</button>
                            <?php
}
?>
                          </div>
                          <div class="col-sm-2" align="center">
                          </div>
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
                            <?php
	if(!empty($txtclientid))
	{		
?>
                            <tr>
                              <td align="right"><strong>Client :</strong></td>
                              <td><?php echo $txtclientname; ?> (phone: <?php echo $txtclient_phone; ?>, mobile: <?php echo $txtclient_mobile; ?>, email: <?php echo $txtclient_email; ?>)
                                <div class="pull-right" align="center"> <a href="#" onClick="SwitchTabs('div_view', 'div_edit'); return false;">edit view</a> </div></td>
                            </tr>
                            <?php
	}
?>
                            <tr>
                              <td width="30%" align="right"><strong>Interested Property :</strong></td>
                              <td><?php echo $txtpropertyname; ?></td>
                            </tr>
                            <?php	
	if($txtregdate!='0000-00-00')
	{
?>
                            <tr>
                              <td align="right"><strong>Registration Date :</strong></td>
                              <td><?php echo FormatDateForIMS($txtregdate); ?></td>
                            </tr>
                            <?php
	}

	$txtleadid = $o->iLeadID;
	$txtclientid = $o->iClientID;
	$txtpropertyid = $o->iPropertyID;
	$txtdconfirm = $o->dConfirmation;
	$txtregdate = $o->dRegistrationDate;
	$txtamt_gross = $o->fConsiderationGrossAmt;
	$txtamt_net = $o->fConsiderationNetAmt;
	$txtamt_brokerage = $o->fBrokerageAmt;
	$txtdetails = $o->vDetails;
	$txtnotes = $o->vNotes;
	
	$chkbrokerage_recd = $o->cBrokerageRecd;
	$txtdop = $o->dDop;
	$cmbpaymode = $o->cPayMode;
	$txtpaynotes= $o->vPaymentNotes;
	$txtapplicable = $o->cApplicability;
	$rdstatus = db_output2($o->cStatus);
							
	if($txtamt_net>0)
	{
?>
                            <tr>
                              <td align="right"><strong>Net Amount :</strong></td>
                              <td> <?php echo $txtamt_net; ?></td>
                            </tr>
                            <?php
	}
							
	if($txtamt_brokerage>0)
	{
?>
                            <tr>
                              <td align="right"><strong>Brokerage Fee :</strong></td>
                              <td><?php echo $txtamt_brokerage; ?> Cr</td>
                            </tr>
                            <?php
	}
							
	if(!empty($txtamt_gross))
	{
?>
                            <tr>
                              <td align="right"><strong>Brokerage Fee + GST :</strong></td>
                              <td> <?php echo $txtamt_gross; ?> Cr</td>
                            </tr>
                            <?php
	}

	if(!empty($chkbrokerage_recd))
	{
?>
                            <tr>
                              <td align="right"><strong>Brokerage Fee Details :</strong></td>
                              <td><?php echo ($chkbrokerage_recd =='Y')?'Yes, On'.FormatDateForIMS($txtdop).' By'.$PAY_MODE_ARR[$cmbpaymode]:'Not Received'; ?></td>
                            </tr>
                            <?php
	}

	if($txtdetails!='')
	{
?>
                            <tr>
                              <td align="right"><strong>Details :</strong></td>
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
	$lead_dat_widget_lead_id = $txtdealid;
?>
                <div id="div_lead_dat_disp" class="tab-pane <?php if($mode=='E') echo 'active'; ?>">
                  <div class="row">
                    <div class="col-md-12">
                      <!-- <a href="deal_checklist_export.php?id=<?php //echo $txtdealid; ?>" class="btn btn-success">Export to Excel</a> -->

                      <?php require_once("deal_checklist_disp.php"); ?>
                  </div>
                </div>
              </div>
              <!--/tab-pane -->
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

<?php
// function GetLeadDetailsX($lead_id)
// {
// 	$c_id = 0;
// 	$lead_name = $c_name = '';	

// 	$q = "select a.iLeadID, b.iClientID, b.vName, a.iLeadStatusID, a.iPropClassID, a.cStatus 
// 			from leads as a right outer join client as b on a.iClientID=b.iClientID and a.cStatus='I' where b.iLeadID = $txtleadid";
// 	$r = sql_query($q, 'AUT.12');
// 	$PROPCLASS_ARR = GetPropClassDetails();
// 	while(list($id, $c_id, $c_name, $ls_id, $propclass_id, $status) = sql_fetch_row($r))
// 	{
// 		$lead_name = $c_name . ' [New Lead]';
// 		if(!empty($id))
// 		{
// 			$lead_name = $c_name;
			
// 			if(isset($PROPCLASS_ARR[$propclass_id]))
// 				$name .= ' ['.$PROPCLASS_ARR[$propclass_id]['name'].']';
// 		}
// 	}
	
// 	return array($lead_name, $c_id, $c_name);
// }
?>