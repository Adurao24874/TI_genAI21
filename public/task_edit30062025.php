<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Tasks';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txttaskid = $_GET["id"];
else if(isset($_POST["txttaskid"])) $txttaskid = $_POST["txttaskid"];
else $mode = "A";

$disp_url = "task_disp.php";
$edit_url = "task_edit.php";

$USER_ARR = GetXArrFromYID("select iUID,vName from gen_user where cStatus='A'",3);
$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txttaskid = '0';
	$txtname = '';
	$txtdtdeadline = '';
	$txtdesc = '';
	$txttask_frm = $sess_user_id;
	$txtdtcreation = NOW;
	$txttask_to = '';
	$txtseen = 'N';
	$txtdtseen = '';
	$txtcomplete = '';
	$txtdtcomplete = '';
	$txttime = '';	
	
	$rdstatus = 'A';

	$form_mode = "I";
	$code_flag = '0';
}
else if($mode == 'I')
{
	$txttaskid = NextID("iTaskID", "task");
	$txtname = db_input($_POST["txtname"]);
	$txttime = db_input($_POST["txttime"]); 
	$txtdtdeadline = ConvertFromDMYToYMD(db_input($_POST['txtdtdeadline']));
	$txtdtdeadline = (!empty($txtdtdeadline) ? "'$txtdtdeadline'" : 'NULL');
	$txtdesc = db_input($_POST["txtdesc"]);
	$txttask_frm = $sess_user_id;
	$txtdtcreation = NOW;
	$txttask_to = db_input($_POST["txttask_to"]);
	$txtseen = 'N';
	$txtdtseen = '';
	$txtcomplete = 'N';
	$txtdtcomplete = NULL;
	$rdstatus = 'A';
	//$rdstatus = db_input( $_POST["rdstatus"]);
	
	$err_arr[] = MustString($txtname);
	
	//$q = "insert into task values($txttaskid,0,0,'$txtname',$txtdtdeadline,'$txtdesc','$txttask_frm','$txtdtcreation','$txttask_to','N','NULL','N','NULL','','', '$rdstatus')";
	$q = "INSERT INTO task VALUES ($txttaskid, 0, 0, '$txtname', $txtdtdeadline, '$txtdesc', '$txttask_frm', '$txtdtcreation', '$txttask_to', 'N', NULL, 'N', NULL, 0, 0, '$rdstatus')";

	
	$r = sql_query($q, 'SRV_E.60');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Task Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from task where iTaskID=$txttaskid";
	$r = sql_query($q, 'SRV_E.55');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtname = db_output($o->vTitle);
	$txtdtdeadline = db_output($o->dtDeadline);
	$txttime = date('h:i A', strtotime($txtdtdeadline));
	$txtdesc = db_output($o->vDesc);
	$txttask_frm = db_output($o->iUID_from);
//	$txtdtcreation = db_output($o->dtCreate);
	$txttask_to = db_output($o->iUID_to);
	$txtseen = db_output($o->cSeen);
	$txtdtseen = db_output($o->dtSeen);
	$txtcomplete = db_output($o->cComplete);
	$txtdtcomplete = db_output($o->dtComplete);
	//$rdstatus = $o->cStatus;
	
	if($txtseen!='Y' && $sess_user_id==$txttask_to)
	{
		$q = "update task set dtSeen='".NOW."', cSeen='Y' where iTaskID=$txttaskid";
		$r = sql_query($q, 'SRV_E.81');
	}
	
	$form_mode = "U";
	$code_flag = '1';
}
else if($mode == 'U')
{
	$txtname = db_input($_POST["txtname"]);
	$txttime = db_input($_POST["txttime"]); 
	$txtdtdeadline = ConvertFromDMYToYMD(db_input($_POST['txtdtdeadline']));
	
	$txtdtdeadline = date('Y-m-d H:i:s', strtotime($txtdtdeadline.' '.$txttime));
	$txtdtdeadline = (!empty($txtdtdeadline) ? "'$txtdtdeadline'" : 'NULL');
	$txtdesc = db_input($_POST["txtdesc"]);
	$txttask_to = db_input($_POST["txttask_to"]);
	//$rdstatus = db_input( $_POST["rdstatus"]);
	$rdstatus = 'A';
	
	$err_arr[] = MustString($txtname);

	$q = "update task set vTitle='$txtname',vDesc='$txtdesc',iUID_to = '$txttask_to',dtDeadline=$txtdtdeadline, cStatus='$rdstatus' where iTaskID=$txttaskid";
	
	$r = sql_query($q, 'SRV_E.81');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Task Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	// $chk_arr['Property'] = GetXFromYID("select count(*) from property where iTagID=$txttaskid");
	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if(!$chk)
	{
		$q = "delete from task where iTaskID=$txttaskid";
		$r = sql_query($q, 'SRV_E.118');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Task Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txttaskid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Task Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txttaskid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
	
	if($add=="Y") $loc_str = $edit_url;
	else if($mode=="I") $loc_str = $disp_url;
	else $loc_str = $edit_url."?mode=E&id=$txttaskid";

	header("location:" . $loc_str);
	exit;
}
?>
<script type="text/javascript">
function MarkComplete()
{
	val = document.getElementById('txtcomplete').value;
 	var myRandom=parseInt(Math.random()*99999999);  // cache buster
	$.get(ajax_url, {response:val, tsk_id:<?php echo $txttaskid;?>, rand:myRandom }, function(result) {
		F5(true);
	}).error(function() {
		alert('error');
	});
}
function MarkInComplete()
{
 	var myRandom=parseInt(Math.random()*99999999);  // cache buster
	$.get(ajax_url, {response:"TASK_INCOMPLETE", tsk_id:<?php echo $txttaskid;?>, rand:myRandom }, function(result) {  
		F5(true);
	}).error(function() {
		alert('error');
	});
}
</script>
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?></h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12">
          <!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
          <div class="form-panel">
            <div class="form">
              <form name="frm_task" id="frm_task" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txttaskid" value="<?php echo $txttaskid; ?>" />
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Description :</label>
                  <div class="col-lg-10">
                    <textarea name="txtdesc" id="txtdesc" class="form-control"><?php echo $txtdesc; ?></textarea>
                  </div>
                </div>
                <div class="form-group">
                  <label  class="control-label col-lg-2 lbl_txt">Deadline :</label>
                  <div class="col-sm-2"><div class="input-group">
                    <input id="txtdtdeadline" class="datepicker form-control timepicker-24"  value="<?php echo FormatDate($txtdtdeadline, "U"); ?>" name="txtdtdeadline" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="2014-01-18T15:00:00Z"  />
                    <span class="input-group-btn">
                      <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdtdeadline"><i class="fa fa-remove"></i></button>
                    </span></div>
                  </div>
				<div class="col-sm-2">
                    <div class="input-group">
                      <input type="text" name="txttime" id="txttime" value="<?php echo $txttime; ?>" class="form-control timepicker" data-time="<?php echo $txttime; ?>" placeholder="hh:mm am" required readonly />
                      <span class="input-group-btn">
                      <button class="btn btn-theme04" type="button"><i class="fa fa-clock-o"></i></button>
                      </span> </div>
                  </div>
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Assigned To :</label>
                  <div class="col-sm-2"> <?php echo FillCombo($txttask_to, 'txttask_to', 'COMBO', 'Y', $USER_ARR); ?> </div>
                </div>
                <!--<div class="form-group">
                  <label for="rdstatus_a"  class="control-label col-lg-2 lbl_txt">Status :</label>
                  <div class="col-lg-10"> <?php //echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
                </div>-->
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('Task', '<?php echo $edit_url.'?mode=D&id='.$txttaskid; ?>');" type="button">Delete</button>
                    <?php
				  if(!empty($txttaskid))
				  {
					  ?>
                    <button class="btn btn-success pull-right" onClick="MarkComplete()" id="txtcomplete" name="txtcomplete" value="<?php echo($txtcomplete=='N')?'TASK_COMPLETE':'TASK_COMPLETE';?>" type="button" ><?php echo($txtcomplete=='N')?'Mark As Complete':'Mark As In Complete';?></button>
                    <?php
				  }
				?>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <!-- /form-panel -->
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
