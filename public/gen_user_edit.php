<?php
require_once('./includes/common.php');
require_once('./includes/thumbnail.php');

$PAGE_TITLE = 'Users';
if (isset($_GET["mode"]))
	$mode = $_GET["mode"];
else if (isset($_POST["mode"]))
	$mode = $_POST["mode"];
else
	$mode = "A";

if (isset($_GET["id"]))
	$txtuserid = $_GET["id"];
else if (isset($_POST["txtuserid"]))
	$txtuserid = $_POST["txtuserid"];
else
	$mode = "A";

$disp_url = "gen_user_disp.php";
$edit_url = "gen_user_edit.php";

if (!$is_admin && $txtuserid != $sess_user_id) {
	header('location:' . $disp_url . '?srch_mode=MEMORY');
	exit;
}

$valid_modes = array("A", "I", "E", "U", "D", "DELPIC");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtuserid = '0';
	$txtcode = '';
	$txtname = '';
	$txtpass = '';
	$txtemail = '';
	$txtphone = '';
	$file_pic = '';
	$txtcolor = 'CECECE';
	$txtdob = '';
	$cmblevel = '4';
	$rdstatus = 'A';

	$form_mode = "I";
	$code_flag = '0';
} else if ($mode == 'I') {
	$txtuserid = NextID("iUID", "gen_user");
	$txtcode = db_input(strtoupper($_POST["txtcode"]));
	$txtname = db_input($_POST["txtname"]);
	$txtpass = db_input($_POST["txtpass"]);
	$txtemail = db_input($_POST["txtemail"]);
	$txtphone = db_input($_POST["txtphone"]);
	$txtcolor = db_input($_POST['txtcolor']);
	$txtdob = ConvertFromDMYToYMD(db_input($_POST["txtdob"]));
	$txtdob = (!empty($txtdob) ? "'$txtdob'" : 'NULL');
	$cmblevel = db_input($_POST["cmblevel"]);
	$rdstatus = db_input($_POST["rdstatus"]);
	$txtpass = md5($txtpass);

	$code_flag = IsUniqueEntry('iUID', $txtuserid, 'cCode', $txtcode, 'gen_user');
	if (!$code_flag)
		$txtcode = SetCode($txtname, 'B');

	//$file_name = (is_uploaded_file($_FILES['file_pic']['tmp_name']))? NormalizeFilename($txtuserid.'_'.$_FILES['file_pic']['name']): '';

	$q = "insert into gen_user(iUID, cCode, vName, vPassword, vEmailID, vPhone, vColor, dDoB, iLevel, cStatus) values($txtuserid, '$txtcode', '$txtname', '$txtpass', '$txtemail', '$txtphone', '$txtcolor', $txtdob, '$cmblevel', '$rdstatus')";
	$r = sql_query($q, 'GUSR_E.60');
	$_SESSION[PROJ_SESSION_ID]->success_info = "User Details Successfully Inserted";
} else if ($mode == 'E') {
	$q = "select * from gen_user where iUID=$txtuserid";
	$r = sql_query($q, 'GUSR_E.64');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtcode = db_output2($o->cCode);
	$txtname = db_output2($o->vName);
	$txtpass = '';//db_output2($o->vPassword);
	$txtemail = db_output2($o->vEmailID);
	$txtphone = db_output2($o->vPhone);
	$file_pic = $o->vPic;
	$txtcolor = db_output2($o->vColor);
	$txtdob = ConvertFromYMDtoDMY(db_output2($o->dDoB));
	$cmblevel = db_output2($o->iLevel);
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$code_flag = '1';
} else if ($mode == 'U') {
	$txtcode = db_input(strtoupper($_POST["txtcode"]));
	$txtname = db_input($_POST["txtname"]);
	$txtpass = db_input($_POST["txtpass"]);
	$txtemail = db_input($_POST["txtemail"]);
	$txtphone = db_input($_POST["txtphone"]);
	$txtcolor = db_input($_POST['txtcolor']);
	$txtdob = ConvertFromDMYToYMD(db_input($_POST["txtdob"]));
	$txtdob = (!empty($txtdob) ? $txtdob : NULL);

	$cmblevel = db_input($_POST["cmblevel"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q_str = "";

	if ($txtpass != '') {
		$txtpass = md5($txtpass);
		$q_str = "vPassword='$txtpass' ";
	}

	$code_flag = IsUniqueEntry('iUID', $txtuserid, 'cCode', $txtcode, 'gen_user');
	if (!$code_flag)
		$txtcode = SetCode($txtname, 'B');

	// if(is_uploaded_file($_FILES['file_pic']['tmp_name']))
	// 	$q_str .= " vPic='".NormalizeFilename($txtuserid.'_'.$_FILES['file_pic']['name'])."', ";

	$q = "update gen_user set vName='$txtname', cCode='$txtcode', vPhone='$txtphone', vEmailID='$txtemail', vColor='$txtcolor', dDoB='$txtdob', iLevel='$cmblevel', cStatus='$rdstatus' where iUID=$txtuserid";
	$r = sql_query($q, 'GUSR_E.98');
	if($q_str !== "")
	{
		$q1 = sql_query("update gen_user SET  $q_str WHERE iUID=$txtuserid");
	}

	
	$_SESSION[PROJ_SESSION_ID]->success_info = "Staff Details Successfully Updated";
} elseif ($mode == "DELPIC") {
	//DeleteUserPic($txtuserid);
	$pic_name = GetXFromYID("select vPic from gen_user where iUID=" . $txtuserid);
	if (!empty($pic_name) && StoreFileExist('USER', $pic_name))
		StoreFileDelete('USER', $pic_name);


	$q = "update gen_user set vPic='' where iUID=$txtuserid";
	$r = sql_query($q, 'GUSR_E.234');
	$_SESSION[PROJ_SESSION_ID]->info = "User Picture Successfully Deleted";

	header("location:" . $edit_url . "?mode=E&id=$txtuserid");
	exit;
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$chk_arr['Lead'] = (GetXFromYID("select count(*) from leads where iUID=$txtuserid") + GetXFromYID("select count(*) from lead_dat where iUID=$txtuserid"));
	//	$chk_arr['Orders'] = GetXFromYID("select count(*) from orders where iUID=$txtuserid");
//	$chk_arr['Payroll'] = (GetXFromYID("select count(*) from payroll_leave where iUID=$txtuserid") + GetXFromYID("select count(*) from payroll_process where iUID=$txtuserid") + GetXFromYID("select count(*) from staff where iUID=$txtuserid") + GetXFromYID("select count(*) from staff_docs where iUID=$txtuserid"));
//	$chk_arr['Quote'] = GetXFromYID("select count(*) from quote where iUID=$txtuserid");
	$chk = array_sum($chk_arr);

	if (!$chk) {
		//DeleteUserPic($txtuserid);
		$pic_name = GetXFromYID("select vPic from gen_user where iUID=" . $txtuserid);
		if (!empty($pic_name) && StoreFileExist('USER', $pic_name))
			StoreFileDelete('USER', $pic_name);


		$q = "delete from gen_user where iUID=$txtuserid";
		$r = sql_query($q, 'GUSR_E.136');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Staff Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtuserid";
	} else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Staff Details Could Not Be Deleted Because of Existing " . (CHK_ARR2Str($chk_arr)) . " Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
}

if ($mode == "I" || $mode == "U") {
	if (is_uploaded_file($_FILES['file_pic']['tmp_name'])) {
		$txtname = $_FILES['file_pic']['name'];
		$file_name = NormalizeFilename($txtuserid . '_' . $_FILES['file_pic']['name']);
		// $tmp_name = "TMP_".$file_name;

		// // copy the file to the folder...
		// $dir = opendir(USER_UPLOAD);
		// copy($_FILES["file_pic"]["tmp_name"], USER_UPLOAD.$tmp_name);

		// foreach($USER_SIZE_ARR as $G)
		// {
		// 	list($width, $height, $prefix) = explode('x', $G);
		// 	ThumbnailImage($tmp_name, $prefix.$file_name, USER_UPLOAD, $width, $height); // thumbnail
		// }

		// DeleteFile($tmp_name, USER_UPLOAD); //delete the tmp file
		// closedir($dir);

		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['file_pic']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);

		$file = GetXFromYID("select vPic from gen_user where iUID=$txtuserid");
		if (!empty($file) && StoreFileExist('USER', $file)) {
			StoreFileDelete('USER', $file);
			$q = "update gen_user set vPic='' where iUID=$txtuserid";
			$r = sql_query($q, 'USER_E.101');

		}
		$pic_name = $txtuserid . 'USER' . NOW3 . '.' . $extension;
		StoreFileUpload('USER', $pic_name, $_FILES["file_pic"]["tmp_name"]);

		$q = "update gen_user set vPic='$pic_name' where iUID=$txtuserid";
		$r = sql_query($q, 'USER_E.129');


	}

	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;

	header("location:" . $edit_url . "?mode=E&id=$txtuserid");
	exit;
}
?>
<?php include_once("load.header.php"); ?>
<link rel="stylesheet" href="assets/js/colorpicker/css/colorpicker.css" type="text/css" />
<h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?></h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-lg-12">
		<!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
		<div class="form-panel">
			<div class="form">
				<form name="frm_gen_user" id="frm_gen_user" class="cmxform form-horizontal style-form"
					enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post"
					onSubmit="return Validate(this);">
					<input type="hidden" name="add_mode" value="N" />
					<input type="hidden" name="mode" value="<?php echo $form_mode; ?>">
					<input type="hidden" name="txtuserid" value="<?php echo $txtuserid; ?>">
					<input type="hidden" name="code_flag" id="code_flag" value="<?php echo $code_flag; ?>">
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
						<div class="col-lg-4">
							<input type="text" name="txtname" class="form-control" id="txtname"
								value="<?php echo $txtname; ?>" required />
						</div>
						<label for="cmblevel" class="col-lg-2 control-label lbl_txt">Level :</label>
						<div class="col-lg-4">
							<?php echo FillCombo($cmblevel, 'cmblevel', 'COMBO', 'Y', $USER_LEVEL_ARR); ?>
						</div>
					</div>
					<div class="form-group">
						<label for="txtcode" class="control-label col-lg-2 lbl_txt">Login :</label>
						<div class="col-lg-4">
							<input type="text" name="txtcode" id="txtcode" class="form-control"
								value="<?php echo $txtcode; ?>"
								onkeyup="IsCodeUnique(<?php echo $txtuserid; ?>, this, 'USERS');"
								onBlur="IsCodeUnique(<?php echo $txtuserid; ?>, this, 'USERS');" required />
						</div>
						<label for="txtpass" class="col-lg-2 control-label lbl_txt">Password :</label>
						<div class="col-lg-4">
							<input type="text" name="txtpass" id="txtpass" class="form-control" value=""
								placeholder="Password" />
						</div>
					</div>
					<div class="form-group">
						<label for="txtemail" class="col-lg-2 control-label lbl_txt">Email ID :</label>
						<div class="col-lg-4">
							<input type="email" name="txtemail" id="txtemail" class="form-control"
								value="<?php echo $txtemail; ?>" />
						</div>
						<label for="txtphone" class="col-lg-2 control-label lbl_txt">Phone :</label>
						<div class="col-lg-4">
							<input type="text" maxlength="10" name="txtphone" id="txtphone" class="form-control"
								value="<?php echo $txtphone; ?>" />
						</div>
					</div>
					<div class="form-group">
						<label for="txtcolor" class="col-lg-2 control-label lbl_txt">Calendar Color :</label>
						<div class="col-lg-4">
							<input type="text" maxlength="6" name="txtcolor" id="txtcolor" class="form-control"
								value="<?php echo $txtcolor; ?>" readonly />
						</div>
						<label for="txtdob" class="col-lg-2 control-label lbl_txt">Birthday :</label>
						<div class="col-lg-3">
							<div class="input-group">
								<input id="txtdob" class="datepicker form-control" value="<?php echo $txtdob; ?>"
									name="txtdob" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days"
									data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
								<div class="input-group-btn">
									<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdob"><i
											class="fa fa-remove"></i></button>
								</div>
							</div>
						</div>
					</div>



					<div class="form-group">
						<label for="rdstatus" class="col-lg-2 control-label lbl_txt">Status :</label>
						<div class="col-lg-4"> <span
								name="radiox"><?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?></span>
						</div>
					</div>
					<!-- -->
					<div class="form-group last">
    <label class="control-label col-md-2 lbl_txt">Image Upload:</label>
    <div class="col-md-9">
        <div class="fileupload fileupload-new" data-provides="fileupload">
            <div class="fileupload-new thumbnail pull-left" style="width:80px; height:60px; margin-right:10px;">
                <?php
                $src = 'http://www.placehold.it/80x60/EFEFEF/AAAAAA&text=no+image'; // Default image placeholder
                if (!empty($file_pic) && StoreFileExist('USER', $file_pic)) {
                    list($FilePath, $FileSize, $FileType) = StoreFilePath('USER', $file_pic);
                    $src = !empty($FilePath) ? $FilePath : $src;
                }
                ?>
                <img id="imgDiv" src="<?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar">
            </div>
            <div class="fileupload-preview fileupload-exists thumbnail" style="max-width: 80px; max-height: 60px; line-height: 20px;"></div>
            <div>
                <span class="btn btn-theme02 btn-file">
                    <span class="fileupload-new"><i class="fa fa-paperclip"></i> Select image</span>
                    <span class="fileupload-exists"><i class="fa fa-undo"></i> Change</span>
                    <input name="file_pic" id="file_pic" type="file" class="default" />
                </span>
            </div>
        </div>
        <?php
        if (!empty($file_pic) && StoreFileExist('USER', $file_pic)) {
            ?>
            <button class="btn btn-theme04 fileupload-exists" 
                onClick="ConfirmDelete('User Picture', '<?php echo htmlspecialchars($edit_url . '?mode=DELPIC&id=' . $txtuserid, ENT_QUOTES, 'UTF-8'); ?>');" 
                type="button">
                <i class="fa fa-trash-o"></i> Delete
            </button>
            <?php
        }
        ?>
    </div>
</div>

<div class="form-group">
    <div class="col-lg-2">
        <button class="btn btn-theme01" type="button" 
            onClick="GoToPage('<?php echo htmlspecialchars($disp_url, ENT_QUOTES, 'UTF-8'); ?>?srch_mode=MEMORY');">Back</button>
    </div>
    <div class="col-lg-10">
        <button class="btn btn-theme" type="submit">Save</button>
        <?php
        if ($mode == 'E' && !empty($txtuserid)) {
            ?>
            <button class="btn btn-theme04" 
                onClick="ConfirmDelete('User', '<?php echo htmlspecialchars($edit_url . '?mode=D&id=' . $txtuserid, ENT_QUOTES, 'UTF-8'); ?>');" 
                type="button">Delete</button>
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
<script type="text/javascript" src="assets/js/colorpicker/js/colorpicker.js"></script>
<script type="text/javascript" src="assets/js/colorpicker/js/eye.js"></script>
<script type="text/javascript" src="assets/js/colorpicker/js/utils.js"></script>
<script type="text/javascript" src="assets/js/colorpicker/js/layout.js?ver=1.0.2"></script>
<!-- <script type="text/javascript">
	$('#txtcolor').ColorPicker({
		onSubmit: function (hsb, hex, rgb, el) {
			$(el).val(hex);
			$(el).ColorPickerHide();
		},
		onBeforeShow: function () {
			$(this).ColorPickerSetColor(this.value);
		}
	})
		.bind('keyup', function () {
			$(this).ColorPickerSetColor(this.value);
		});
</script> -->
<script type="text/javascript">
	$('#txtcolor').ColorPicker({
		onSubmit: function (hsb, hex, rgb, el) {
			$(el).val(hex);
			$(el).css('background-color', '#' + hex); // Update background color
			$(el).ColorPickerHide();
		},
		onBeforeShow: function () {
			$(this).ColorPickerSetColor(this.value);
		},
		onChange: function (hsb, hex, rgb) {
			$('#txtcolor').val(hex);
			$('#txtcolor').css('background-color', '#' + hex); // Update background color dynamically
		}
	})
		.bind('keyup', function () {
			$(this).ColorPickerSetColor(this.value);
			$(this).css('background-color', '#' + this.value); // Update background color on keyup
		});
</script>
<?php
function DeleteUserPic($user_id)
{
	global $USER_SIZE_ARR;

	$file_name = GetXFromYID("select vPic from gen_user where iUID=$user_id");

	foreach ($USER_SIZE_ARR as $G) {
		list($width, $height, $prefix) = explode('x', $G);
		DeleteFile($prefix . $file_name, USER_UPLOAD);
	}
}
?>