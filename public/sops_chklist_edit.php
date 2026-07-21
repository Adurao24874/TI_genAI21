<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Stage Checklist';

if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtsopclid = $_GET["id"];
else if(isset($_POST["txtsopclid"])) $txtsopclid = $_POST["txtsopclid"];
else $mode = "A";
$SOP_ARR = GetXArrFromYID("select iSOPID,vName from sop_stage",3);
$USER_ARR = GetXArrFromYID("select iUID,vName from gen_user where cStatus='A'",3);
$disp_url = "sops_disp.php";
$edit_url = "sops_chklist_edit.php";
$applicability_arr = array('P'=>'Person of Indian origin','I'=>'Indian','A'=>'All');
$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtsopclid = '';
	$cmbsopid = '';
	$txtname = '';
	$txtdesc = '';
	$cmbulevel_resp = '';
	$chkulevel_verify = '';
	$chkverifyreqd = '';
	$chkprogresscritical = '';
	$cmbapplicability = '';
	$rdstatus = '';

	$form_mode = "I";
}
else if($mode == 'I')
{
	$txtsopclid = db_input($_POST["txtsopclid"]);
	$cmbsopid = db_input($_POST["cmbsopid"]);
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$cmbulevel_resp = db_input($_POST["cmbulevel_resp"]);
	$chkulevel_verify = ($_POST["chkulevel_verify"]);
	$chkverifyreqd = (isset($_POST["chkverifyreqd"]))? "Y": "N";
	$chkprogresscritical = (isset($_POST["chkprogresscritical"]))? "Y": "N";
	$cmbapplicability = db_input($_POST["cmbapplicability"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "insert into sop_checklist values($txtsopclid, $cmbsopid, '$txtname', '$txtdesc', $cmbulevel_resp, $chkulevel_verify, '$chkverifyreqd', '$chkprogresscritical', '$cmbapplicability', '$rdstatus')";
	$r = sql_query($q, 'W_E_62');
	$_SESSION[PROJ_SESSION_ID]->info = "Sop Checklist Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from sop_checklist where iSOPCLID=$txtsopclid";
	$r = sql_query($q, 'W_E_68');
	if(!mysqli_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = mysqli_fetch_object($r);

	$txtsopclid = db_output($o->iSOPCLID);
	$cmbsopid = db_output($o->iSOPID);
	$txtname = db_output($o->vName);
	$txtdesc = db_output($o->vDesc);
	$cmbulevel_resp = db_output($o->iULevel_resp);
	$chkulevel_verify = db_output($o->iUlevel_verify);
	$chkverifyreqd = db_output($o->cVerifyReqd);
	$chkprogresscritical = db_output($o->cProgressCritical);
	$cmbapplicability = db_output($o->cApplicability);
	$rdstatus = db_output($o->cStatus);

	$form_mode = "U";
}
else if($mode == 'U')
{
	$txtsopclid = db_input($_POST["txtsopclid"]);
	$cmbsopid = db_input($_POST["cmbsopid"]);
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$cmbulevel_resp = db_input($_POST["cmbulevel_resp"]);
	$chkulevel_verify =  db_input($_POST["chkulevel_verify"]);
	$chkverifyreqd = (isset($_POST["chkverifyreqd"]))? "Y": "N";
	$chkprogresscritical = (isset($_POST["chkprogresscritical"]))? "Y": "N";
	$cmbapplicability = db_input($_POST["cmbapplicability"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "update sop_checklist set  iSOPCLID=$txtsopclid, iSOPID=$cmbsopid, vName='$txtname', vDesc='$txtdesc', iULevel_resp=$cmbulevel_resp, iUlevel_verify=$chkulevel_verify, cVerifyReqd='$chkverifyreqd', cProgressCritical='$chkprogresscritical', cApplicability='$cmbapplicability', cStatus='$rdstatus' where  iSOPCLID=$txtsopclid";
	$r = sql_query($q, 'W_E_103');
	$_SESSION[PROJ_SESSION_ID]->info = "Sop Checklist Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;

	$q = "delete from sop_checklist where  iSOPCLID=$txtsopclid";
	$r = sql_query($q, 'W_E_111');

	$_SESSION[PROJ_SESSION_ID]->info = "Sop Checklist Successfully Deleted";

	$loc_str = ($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;

	if($add=="Y") $loc_str = $edit_url;
	else $loc_str = $edit_url."?mode=E&id=$txtsopclid";

	header("location:" . $loc_str);
	exit;
}

?>
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?></h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12">
          <!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
          <div class="form-panel">
            <div class="form">
              <form name="frm_gen_approval" id="frm_gen_approval" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txtsopclid" value="<?php echo $txtsopclid; ?>">
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">SOP Stage :</label>
                  <div class="col-lg-10"> <?php echo FillCombo($cmbsopid, 'cmbsopid', 'COMBO', 'Y', $SOP_ARR); ?> </div>
                </div>
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtdesc" class="control-label col-lg-2 lbl_txt">Description :</label>
                  <div class="col-lg-10">
                    <textarea name="txtdesc" id="txtdesc" class="form-control" ><?php echo $txtdesc; ?></textarea>
                  </div>
                </div>
                <div class="form-group">
                  <label for="cmbulevel_resp" class="control-label col-lg-2 lbl_txt">User Level :</label>
                  <div class="col-lg-4"> <?php echo FillCombo($cmbulevel_resp, 'cmbulevel_resp', 'COMBO', 'Y', $USER_LEVEL_ARR); ?> </div>
                  <label for="cmbulevel_resp" class="control-label col-lg-2 lbl_txt">User Verify :</label>
                  <div class="col-lg-4"> <?php echo FillCombo($chkulevel_verify, 'chkulevel_verify', 'COMBO', 'Y', $USER_LEVEL_ARR); ?> </div>
                </div>
                <div class="form-group">
                  <label for="cmbapplicability" class="control-label col-lg-2 lbl_txt">Applicability :</label>
                  <div class="col-lg-4"> <?php echo FillCombo($cmbapplicability, 'cmbapplicability', 'COMBO', 'Y', $applicability_arr); ?> </div>
                  <div class="col-lg-3">
                    <input type="checkbox" name="chkverifyreqd" id="chkverifyreqd" <?php if($chkverifyreqd == 'Y') echo 'checked';?> />
                    <label for="chkverifyreqd">Verify Required</label>
                  </div>
                  <div class="col-lg-3">
                    <input type="checkbox" name="chkprogresscritical" id="chkprogresscritical" <?php if($chkprogresscritical == 'Y') echo 'checked';?> />
                    <label for="chkprogresscritical">Progess Critical</label>
                  </div>
                </div>
                <div class="form-group">
                  <label for="rdstatus" class="control-label col-lg-2 lbl_txt">Status :</label>
                  <div class="col-lg-4"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
                </div>
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-4">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('Stage Checklist', '<?php echo $edit_url.'?mode=D&id='.$txtsopclid; ?>');" type="button">Delete</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <!-- /form-panel -->
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
<?php
function GetLocTreeDetails($parent_id, $loc_id)
{
	$ancestorid = $loc_id;
	$level = 0;

	if(!empty($parent_id))
	{
		$q = "select iAncestorID, iLevel from sop_checklist where iSOPID=$parent_id";
		$r = sql_query($q, 'GL_E.250');
		if(sql_num_rows($r))
		{
			list($ancestorid, $level) = sql_fetch_row($r);
			
			if(empty($ancestorid)) $ancestorid = $loc_id;
			$level++;
		}
	}

	return array($ancestorid, $level);
}

function SortLocationStruct()
{
	$arr = array();
	$arr = GetLocationArr(-1, "0", $arr);
	
	$i=0;
	foreach($arr as $id=>$a)
	{		
		$level = $a['level'];
		
		$q = "update sop_checklist set iRank=".(++$i).", iLevel=$level where iSOPID=$id;";
		$r = sql_query($q, 'GL_E.272');
	}
}
?>
