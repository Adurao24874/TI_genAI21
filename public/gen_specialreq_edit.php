<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Special Request';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtspreqid = $_GET["id"];
else if(isset($_POST["txtspreqid"])) $txtspreqid = $_POST["txtspreqid"];
else $mode = "A";

$disp_url = "gen_specialreq_disp.php";
$edit_url = "gen_specialreq_edit.php";

$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtspreqid = '0';
	$txtname = '';
	$rdstatus = 'A';

	$form_mode = "I";
	$code_flag = '0';
}
else if($mode == 'I')
{
	$txtspreqid = NextID("iSpReqID", "gen_specialreq");
	$txtname = db_input($_POST["txtname"]);
	$txtrank = $txtspreqid;
	$rdstatus = db_input( $_POST["rdstatus"]);
	
	$err_arr[] = MustString($txtname);
	
	$q = "insert into gen_specialreq values($txtspreqid, '$txtname', '$txtrank', '$rdstatus')";
	$r = sql_query($q, 'SRV_E.60');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Special Request Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from gen_specialreq where iSpReqID=$txtspreqid";
	$r = sql_query($q, 'SRV_E.55');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtname = db_output($o->vName);
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$code_flag = '1';
}
else if($mode == 'U')
{
	$txtname = db_input($_POST["txtname"]);
	$rdstatus = db_input( $_POST["rdstatus"]);
	
	$err_arr[] = MustString($txtname);

	$q = "update gen_specialreq set vName='$txtname', cStatus='$rdstatus' where iSpReqID=$txtspreqid";
	$r = sql_query($q, 'SRV_E.81');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Special Request Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	// $chk_arr['Property'] = GetXFromYID("select count(*) from property where iSpReqID=$txtspreqid");
	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if(!$chk)
	{
		$q = "delete from gen_specialreq where iSpReqID=$txtspreqid";
		$r = sql_query($q, 'SRV_E.118');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Special Request Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtspreqid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Special Request Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtspreqid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
	
	if($add=="Y") $loc_str = $edit_url;
	else if($mode=="I") $loc_str = $disp_url;
	else $loc_str = $edit_url."?mode=E&id=$txtspreqid";

	header("location:" . $loc_str);
	exit;
}
?>
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?></h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-6">
          <!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
          <div class="form-panel">
            <div class="form">
              <form name="frm_gen_specialreq" id="frm_gen_specialreq" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txtspreqid" value="<?php echo $txtspreqid; ?>" />
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
                  </div>
                </div>
                <div class="form-group">
                  <label for="rdstatus_a" class="control-label col-lg-2 lbl_txt">Status :</label>
                  <div class="col-lg-10"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
                </div>
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('Special Request', '<?php echo $edit_url.'?mode=D&id='.$txtspreqid; ?>');" type="button">Delete</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <!-- /form-panel -->
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
