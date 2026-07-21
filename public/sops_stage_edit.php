<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Stage';

if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtstageid = $_GET["id"];
else if(isset($_POST["txtstageid"])) $txtstageid = $_POST["txtstageid"];
else $mode = "A";

$disp_url = "sops_disp.php";
$edit_url = "sops_stage_edit.php";

$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtstageid = '0';
	$txtname = '';
	$txtdesc = '';
	$cmbulevelresp = '';
	$cmbulevelverify = '';
	$chkverifyreqd = '';
	$chkcritical = '';
	$cmbapplicable = '';
	$txtoffday = '';
	$chkoffday = '';
	$txtrank = '';
	
	
	$cmbparentid = '0';
	$rdstatus = 'A';

	$form_mode = "I";
}
else if($mode == 'I')
{
	$txtstageid = NextID("iSOPID", "sop_stage");
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$cmbulevelresp = (isset($_POST["cmbulevelresp"]))? $_POST["cmbulevelresp"]: 0;
	$cmbulevelverify = db_input($_POST["cmbulevelverify"]);
	$chkverifyreqd = (isset($_POST["chkverifyreqd"]))? "Y": "N";
	$chkcritical = (isset($_POST["chkcritical"]))? "Y": "N";
	$cmbapplicable = db_input($_POST["cmbapplicable"]);
	$txtoffday = db_input($_POST["txtoffday"]);
	$chkoffday = (isset($_POST["chkoffday"]))? "Y": "N";
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "insert into sop_stage values($txtstageid, '$txtname', '$txtdesc',  '$cmbulevelresp', $cmbulevelverify, '$chkverifyreqd','$chkcritical','$cmbapplicable','$txtoffday','$chkoffday','$txtstageid', '$rdstatus')";
	$r = sql_query($q, 'GL_E.40');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Stage Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from sop_stage where iSOPID='$txtstageid'";
	$r = sql_query($q, 'GL_E.43');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtname = db_output($o->vName);
	$txtdesc = db_output($o->vDesc);
	$cmbulevelresp = db_output($o->iULevel_resp);
	$cmbulevelverify = db_output($o->iUlevel_verify);
	$chkverifyreqd = db_output($o->cVerifyReqd);
	$chkcritical = db_output($o->cProgressCritical);
	$cmbapplicable = db_output($o->cApplicability);
	$txtoffday = db_output($o->iOffsetDDay);
	$chkoffday = db_output($o->cOffsetDDay);
	$rdstatus = $o->cStatus;

	$form_mode = "U";
}
else if($mode == 'U')
{
	$txtstageid = $_POST["txtstageid"];
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$cmbulevelresp = (isset($_POST["cmbulevelresp"]))? $_POST["cmbulevelresp"]: 0;
	$cmbulevelverify = db_input($_POST["cmbulevelverify"]);
	$chkverifyreqd = (isset($_POST["chkverifyreqd"]))? "Y": "N";
	$chkcritical = (isset($_POST["chkcritical"]))? "Y": "N";
	$cmbapplicable = db_input($_POST["cmbapplicable"]);
	$txtoffday = db_input($_POST["txtoffday"]);
	$chkoffday = (isset($_POST["chkoffday"]))? "Y": "N";
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "update sop_stage set vName='$txtname', vDesc='$txtdesc', iULevel_resp='$cmbulevelresp', iUlevel_verify='$cmbulevelverify', cVerifyReqd='$chkverifyreqd', cProgressCritical='$chkcritical', cApplicability='$cmbapplicable', iOffsetDDay='$txtoffday', cOffsetDDay='$chkoffday', iRank='$txtstageid', cStatus='$rdstatus' where iSOPID=$txtstageid";
	$r = sql_query($q, 'GL_E.64');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Stage Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	
	$chk = GetXFromYID("select count(*) from sop_checklist where iSOPID=$txtstageid");
	if(!$chk)
	{
		$q = "delete from sop_stage where iSOPID=$txtstageid";
		$r = sql_query($q, 'GL_E.78');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Stage Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtstageid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->error_info = "Stage Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
	
	if($add=="Y") $loc_str = $edit_url;
	else if($mode=="I") $loc_str = $disp_url;
	else $loc_str = $edit_url."?mode=E&id=$txtstageid";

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
                <input type="hidden" name="txtstageid" value="<?php echo $txtstageid; ?>">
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
                  <label for="cmbulevelverify" class="control-label col-lg-2 lbl_txt">User Level :</label>
                  <div class="col-lg-4"> <?php echo FillCombo($cmbulevelverify, 'cmbulevelverify', 'COMBO', 'Y', $USER_LEVEL_ARR); ?> </div>
                  <div class="col-lg-2">
                    <input type="checkbox" name="chkverifyreqd" class="form-control" id="chkverifyreqd" <?php if($chkverifyreqd == 'Y') echo 'checked';?>   />
                  <label for="chkverifyreqd">Verify Required</label>
                  </div>
                  <div class="col-lg-2">
                    <input type="checkbox" name="chkcritical" class="form-control" id="chkcritical" <?php if($chkcritical == 'Y') echo 'checked';?>  />
                  <label for="chkcritical">Progess Critical</label>
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Applicability :</label>
                  <div class="col-lg-4"> <?php echo FillCombo($cmbapplicable, 'cmbapplicable', 'COMBO', 'Y', $applicability_arr); ?> </div>
                </div>
                <div class="form-group">
                  <label for="txtoffday" class="control-label col-lg-2 lbl_txt">Offset Days :</label>
                  <div class="col-lg-2">
                    <input type="text" name="txtoffday" class="form-control" id="txtoffday" value="<?php echo $txtoffday; ?>"  />
                  </div>
                  <div class="col-lg-4">
                    <input type="checkbox" name="chkoffday" class="form-control" id="chkoffday"  <?php if($chkoffday == 'Y') echo 'checked';?>  />
                  <label for="chkoffday">Offset Days Critical</label>
                  </div>
                </div>
                <div class="form-group">
                  <label for="rdstatus_a" class="control-label col-lg-2 lbl_txt">Status :</label>
                  <div class="col-lg-4"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
                </div>
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-4">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('Stage', '<?php echo $edit_url.'?mode=D&id='.$txtstageid; ?>');" type="button">Delete</button>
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
		$q = "select iAncestorID, iLevel from sop_stage where iSOPID=$parent_id";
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
		
		$q = "update sop_stage set iRank=".(++$i).", iLevel=$level where iSOPID=$id;";
		$r = sql_query($q, 'GL_E.272');
	}
}
?>
