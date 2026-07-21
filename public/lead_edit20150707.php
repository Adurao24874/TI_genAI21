<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Lead';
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
	$txtleadid = '0';
	$txtclientid = '0';
	$txtleadsourceid = '0';
	$cmbpropclassid = '0';
	$cmblocid = '0';
	$cmbviewid = '0';
	$cmbzoneid = '0';
	$txtdtlead = NOW;
	$txtnotes = '';
	$txtleadstatusid = $LEADSTATUSID_NEW;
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
	$txtnotes = db_input($_POST["txtnotes"]);
	$txtleadstatusid = $LEADSTATUSID_NEW; // db_input($_POST["txtleadstatusid"]);
	$txtuserid = $sess_user_id;
	$txtscore = '0'; // db_input($_POST['txtscore']);
//	$txttlastactivity = db_input($_POST["txttlastactivity"]);
//	$rdstatus = db_input($_POST["rdstatus"]);
	
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
	
	$q = "insert into lead values($txtleadid, $txtclientid, $txtleadsourceid, '$cmbpropclassid', '$cmblocid', 0, '$cmbzoneid', '$txtdtlead', '$txtnotes', $txtleadstatusid, $txtuserid, '".NOW."', $txtscore, 'I')";
	$r = sql_query($q, 'LD_E.53');
	
	$ld_id = NextID("iLeadDatID", "lead_dat");
	$q = "insert into lead_dat values($ld_id, '$txtleadid', '$txtuserid', 'New Lead', '', '".NOW."', 'I', '0', '', '".NOW."', $txtleadstatusid, '0', 'A')";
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
	$txtnotes = db_output($o->vNotes);
	$txtleadstatusid = db_output($o->iLeadStatusID);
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
	$txtnotes = db_input($_POST["txtnotes"]);
	$txtleadstatusid = $LEADSTATUSID_NEW; // db_input($_POST["txtleadstatusid"]);
	$txtuserid = $sess_user_id;
	
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
		
	$old_clientid = GetXFromYID("select iClientID from lead where iLeadID=$txtleadid");
	
	$q = "update lead set iClientID=$txtclientid, iLeadSourceID=$txtleadsourceid, iPropClassID='$cmbpropclassid', iLocID='$cmblocid', iZoneID=$cmbzoneid, vNotes='$txtnotes', iUID='$txtuserid' where iLeadID=$txtleadid";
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
?>
<link type="text/css" href="assets/js/raty/jquery.raty.css" />
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; 
	  if($mode=='E') echo ': #'.$txtleadid.', <em>'.$txtclientname.'</em>'; ?>
        <?php
if($mode=='E' && $txtleadid)
{
	//  name="quick_popup" iframe_width="80%" iframe_height="80%"
?>
        <div class="pull-right"> <a href="lead_dat_edit.php?lead_id=<?php echo $txtleadid; ?>" title="Add New Record">
          <button class="btn btn-success "> <i class="fa fa-plus"></i></button>
          </a>
        </div>
        <?php
}
?>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12">
          <!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
          <div class="form-panel">
            <div class="form" id="div_lead" <?php if($mode=='E') echo 'style="display:;"'; ?>>
              <form name="frm_lead" id="frm_lead" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txtleadid" value="<?php echo $txtleadid; ?>">
                <div class="form-group">
                  <label for="txtclientname" class="control-label col-lg-1 lbl_txt">Client :</label>
                  <div class="col-lg-6">
                    <input type="hidden" name="txtclientid" class="form-control" id="txtclientid" value="<?php echo $txtclientid; ?>" />
                    <input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" opt_auto_src="auto_client" required />
                  </div>
                  <div class="col-lg-3"><?php echo FillData($txtleadsourceid, 'txtleadsourceid', 'COMBO2', 'Y', 'iLeadSourceID, vName', 'gen_leadsource', 'N', 'iRank, vName'); ?></div>
                  <label class="col-lg-2" align="right">
                  Rating:
                  <input type="hidden" name="txtscore" class="form-control" id="txtscore" value="<?php echo $txtscore; ?>" />
                  <div id="div_score" class="pull-right" data-score="<?php echo $txtscore; ?>"></div>
                  </label>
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
                  <label for="cmbpropclassid" class="col-lg-1 control-label lbl_txt">Property Type :</label>
                  <div class="col-sm-3"> <?php echo FillCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO2', '0', $PROPCLASS_ARR); ?> </div>
                  <label for="cmblocid" class="control-label col-lg-1 lbl_txt">Location :</label>
                  <div class="col-sm-3"> <?php echo FillCombo($cmblocid, 'cmblocid', 'COMBO2', '0', $LOC_ARR); ?> </div>
                  <label for="cmbzoneid" class="control-label col-lg-1 lbl_txt">Zone :</label>
                  <div class="col-sm-3"> <?php echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $LOC_ARR); ?> </div>
                </div>
                <div class="form-group">
                  <label class="col-lg-1 control-label lbl_txt">View(s) :</label>
                  <div class="col-sm-10"> <?php echo FillCheckboxList($chkview, 'chkview[]', $chk_view_arr); ?></div>
                </div>
                <div class="form-group">
                  <label for="txtnotes" class="col-lg-1 control-label lbl_txt">Note(s) :</label>
                  <div class="col-sm-10">
                    <textarea name="txtnotes" id="txtnotes" class="form-control"><?php echo $txtnotes; ?></textarea>
                  </div>
                </div>
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-7">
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
				  <label class="control-label col-lg-3"><strong>Initiated By:</strong> <?php echo GetXFromYID("select vName from gen_user where iUID=$txtuserid"); ?> @ <?php echo FormatDateForIMS($txtdtlead); ?></label>
                </div>
              </form>
            </div>
          </div>
          <!-- /form-panel -->
          <?php
if($mode=='E')
{
	$is_lead_dat_widget = true;
	$lead_dat_widget_lead_id = $txtleadid;
?>
          <div class="form-panel">
            <div id="div_lead_dat_disp">
              <?php include_once("lead_dat_disp.php"); ?>
            </div>
          </div>
          <?php
}
?>
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript" src="assets/js/raty/jquery.raty.js"></script>
<script type="text/javascript">
$(document).ready(function(){
	// $.fn.raty.defaults.path = '../lib/images';
	$.fn.raty.defaults.path = 'assets/js/raty/images';
	$('#div_score').raty({targetScore : '#txtscore', score: <?php echo $txtscore; ?>, readOnly: true});
	// $('.div_score').raty({cancel : true, target : '#txtscore'});
	// $('#cmbleadstatusid').click(function () { $(this).attr('style', ''); });
});
</script>