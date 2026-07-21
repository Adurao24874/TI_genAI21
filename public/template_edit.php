<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Template';
if (isset($_GET["mode"]))
	$mode = $_GET["mode"];
else if (isset($_POST["mode"]))
	$mode = $_POST["mode"];
else
	$mode = "A";

if (isset($_GET["id"]))
	$txttemplateid = $_GET["id"];
else if (isset($_POST["txttemplateid"]))
	$txttemplateid = $_POST["txttemplateid"];
else
	$mode = "A";

$disp_url = "template_disp.php";
$edit_url = "template_edit.php";

$valid_modes = array("A", "I", "E", "U", "D", "DELFILE");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txttemplateid = '0';
	$txtname = '';
	$txtdesc = '';
	$txtfile = '';
	$rdstatus = 'A';

	$form_mode = "I";
	$code_flag = '0';
} else if ($mode == 'I') {
	$txttemplateid = NextID("iMailTemplateID", "mail_template");
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "insert into mail_template values($txttemplateid, '$txtname', '$txtdesc', '', '$rdstatus')";
	$r = sql_query($q, 'SRV_E.60');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Template Details Successfully Inserted";
} else if ($mode == 'E') {
	$q = "select * from mail_template where iMailTemplateID=$txttemplateid";
	$r = sql_query($q, 'SRV_E.55');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtname = db_output($o->vTitle);
	$txtdesc = db_output($o->vDesc);
	$txtfile = db_output($o->vFile);
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$code_flag = '1';
} else if ($mode == 'U') {
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "update mail_template set vTitle='$txtname', vDesc='$txtdesc', cStatus='$rdstatus' where iMailTemplateID=$txttemplateid";
	$r = sql_query($q, 'SRV_E.81');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Template Details Successfully Updated";
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	/*$q = "delete from mail_template where iMailTemplateID=$txttemplateid";
	   $r = sql_query($q, 'SRV_E.118');
	   $_SESSION[PROJ_SESSION_ID]->success_info = "Template Details Successfully Deleted";
	   $loc_str = $edit_url . "?mode=E&id=$txttemplateid";	*/

	$chk_arr['Mail'] = GetXFromYID("select count(*) from mail where iMailTemplateID=$txttemplateid");
	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if (!$chk) {
		$q = "delete from mail_template where iMailTemplateID=$txttemplateid";
		$r = sql_query($q, 'SRV_E.118');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Template Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtzoneid";
	} else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Template Could Not Be Deleted Because of Existing " . (CHK_ARR2Str($chk_arr)) . " Dependencies";


	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txttemplateid";	
	header("location:" . $loc_str);
	exit;
} elseif ($mode == "DELFILE") {
	$file_image = GetXFromYID("select vFile from mail_template where iMailTemplateID=$txttemplateid");
	
	if (!empty($file_image) && StoreFileExist('MAIL_TEMPLATE', $file_image))
		StoreFileDelete('MAIL_TEMPLATE', $file_image);
	//DeleteFile($file_image, TEMPLATE_UPLOAD);

	$q = "update mail_template set vFile='' where iMailTemplateID=$txttemplateid";
	$r = sql_query($q, 'SLIDESHOW_E.101');

	$_SESSION[PROJ_SESSION_ID]->info = "Template Successfully Deleted";
	header("location:" . $edit_url . "?mode=E&id=$txttemplateid");
	exit;
}

if ($mode == "I" || $mode == "U") {
	$uploaded_file = $_FILES["txt_file"]["name"];
	if (is_uploaded_file($_FILES["txt_file"]["tmp_name"])) {
		// if ($mode == "U")	// if in update mode, delete the previous uploaded file...
		// {
		// 	$file = GetXFromYID("select vFile from mail_template where iMailTemplateID=$txttemplateid");
		// 	DeleteFile($file, TEMPLATE_UPLOAD);
		// }
		$txtname = $_FILES['txt_file']['name'];
		$file_name = NormalizeFilename($txttemplateid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['txt_file']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);
	
		$file = GetXFromYID("select vFile from mail_template where iMailTemplateID=$txttemplateid");
		if (!empty($file) && StoreFileExist('MAIL_TEMPLATE', $file))
		{
			StoreFileDelete('MAIL_TEMPLATE', $file);
			$q = "update mail_template set vFile='' where iMailTemplateID=$txttemplateid";
			$r = sql_query($q, 'TEMP_E.101');

		}
		$doc_name = $txttemplateid . 'MAIL_TEMPLATE' . NOW3 . '.' . $extension;
		StoreFileUpload('MAIL_TEMPLATE', $doc_name, $_FILES["txt_file"]["tmp_name"]);
		
		$q = "update mail_template set vFile='$doc_name', vTitle='$txtname' where iMailTemplateID=$txttemplateid";
		$r = sql_query($q, 'TEMP_E.129');
	}

	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;

	if ($add == "Y")
		$loc_str = $edit_url;
	else if ($mode == "I")
		$loc_str = $disp_url;
	else
		$loc_str = $edit_url . "?mode=E&id=$txttemplateid";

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
				<form name="frm_mail_template" id="frm_mail_template" class="cmxform form-horizontal style-form"
					enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post"
					onSubmit="return Validate(this);">
					<input type="hidden" name="add_mode" value="N" />
					<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
					<input type="hidden" name="txttemplateid" value="<?php echo $txttemplateid; ?>" />
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
						<div class="col-lg-10">
							<input type="text" name="txtname" class="form-control" id="txtname"
								value="<?php echo $txtname; ?>" required />
						</div>
					</div>
					<div class="form-group">
						<label for="txtdesc" class="col-sm-2 control-label lbl_txt">Description :</label>
						<div class="col-sm-9">
							<textarea name="txtdesc" id="txtdesc"
								class="form-control"><?php echo $txtdesc; ?></textarea>
						</div>
					</div>
					<div class="form-group">
						<label for="txtdesc" class="col-sm-2 control-label lbl_txt">File :</label>
						<div class="col-sm-9">
							<input type="file" name="txt_file" id="txt_file">
							<?php
							//if(IsExistFile($txtfile, TEMPLATE_UPLOAD))
							if (!empty($txtfile) && StoreFileExist('MAIL_TEMPLATE', $txtfile)) {

								$file_url = StoreFilePath('MAIL_TEMPLATE', $txtfile)[0]; 
								?>
								<a id="thumb" href="<?php echo $file_url; ?>" target="_blank">View</a>
								&nbsp;&nbsp;
								<span class="highslide-caption" id="caption1">
									<a href="#"
										onClick="ConfirmDelete('Template', 'template_edit.php?mode=DELFILE&id=<?php echo $txttemplateid; ?>'); return false;">Delete</a>
								</span>
								<?php
							}
							?>
						</div>
					</div>
					<div class="form-group">
						<label for="rdstatus_a" class="control-label col-lg-2 lbl_txt">Status :</label>
						<div class="col-lg-10"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?>
						</div>
					</div>
					<div class="form-group">
						<div class="col-lg-2">
							<button class="btn btn-theme01" type="button"
								onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
						</div>
						<div class="col-lg-10">
							<button class="btn btn-theme" type="submit">Save</button>
							<button class="btn btn-theme04"
								onClick="ConfirmDelete('Template', '<?php echo $edit_url . '?mode=D&id=' . $txttemplateid; ?>');"
								type="button">Delete</button>
						</div>
					</div>
				</form>
			</div>
		</div>
		<!-- /form-panel -->
	</div>
</div>
<?php include_once("load.footer.php"); ?>