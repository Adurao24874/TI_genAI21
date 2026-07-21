<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'website Slider';

if (isset($_GET["mode"])) $mode = $_GET["mode"];
else if (isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if (isset($_GET["id"])) $txtid = $_GET["id"];
else if (isset($_POST["txtid"])) $txtid = $_POST["txtid"];
else $mode = "A";

$disp_url = "website_slider_disp.php";
$edit_url = "website_slider_edit.php";

$valid_modes = array("A", "I", "E", "U", "D", "DELPIC");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtid = '0';
	$txtname = '';
    $txturl ='';
	$txtdesc = '';
	$txtpic = '';
	$txtpicmobile = '';
		$txtbutton = '';
    $txtrank = '';
	$rdstatus = 'A';

	$form_mode = "I";
} else if ($mode == 'I') {
	$txtid = NextID("iSliderID", "website_slider");
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
    $txturl = db_input($_POST["txturl"]);
	 $txtbutton = db_input($_POST["txtbutton"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "insert into website_slider(iSliderID, vTitle, vDesc, vUrl,vButtonText,iRank, cStatus) values($txtid, '$txtname', '$txtdesc','$txturl', '$txtbutton', $txtid, '$rdstatus')";
	$r = sql_query($q, 'WS_I.40');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Slider Details Successfully Inserted";
} else if ($mode == 'E') {
	$q = "select * from website_slider where iSliderID=$txtid";
	$r = sql_query($q, 'GL_E.43');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtname = db_output2($o->vTitle);
	$txtdesc = db_output2($o->vDesc);
	$txtbutton = db_output2($o->vButtonText);
    $txturl = db_output2($o->vUrl);
	$txtpic = db_output2($o->vPic);
	$txtpicmobile = db_output2($o->vPicMobile);
	$rdstatus = $o->cStatus;

	$form_mode = "U";
} else if ($mode == 'U') {
	$txtid = $_POST["txtid"];
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
    $txturl = db_input($_POST["txturl"]);
	    $txtbutton = db_input($_POST["txtbutton"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "update website_slider set vTitle='$txtname',vButtonText='$txtbutton', vDesc='$txtdesc', vUrl='$txturl',cStatus='$rdstatus' where iSliderID=$txtid";
	$r = sql_query($q, 'GL_U.64');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Slider Details Successfully Updated";
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;
	$pic_name = GetXFromYID("select vPic from website_slider where iSliderID=" . $txtid);
	if (!empty($pic_name)) {
		if (!empty($pic_name) && StoreFileExist('WEBSITE_SLIDER', $pic_name))
			StoreFileDelete('WEBSITE_SLIDER', $pic_name);
	}
	$pic_name_mobile = GetXFromYID("select vPicMobile from website_slider where iSliderID=" . $txtid);
	if (!empty($pic_name_mobile)) {
		if (!empty($pic_name_mobile) && StoreFileExist('WEBSITE_SLIDER_MOB', $pic_name_mobile))
			StoreFileDelete('WEBSITE_SLIDER_MOB', $pic_name_mobile);
	}

	$q = "delete from website_slider where iSliderID=$txtid";
	$r = sql_query($q, 'GL_D.78');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Slider Details Successfully Deleted";
	$loc_str = $edit_url . "?mode=E&id=$txtid";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
} elseif ($mode == "DELPIC") {

	$pic_name = GetXFromYID("select vPic from website_slider where iSliderID=" . $txtid);
	if (!empty($pic_name)) {
		if (!empty($pic_name) && StoreFileExist('WEBSITE_SLIDER', $pic_name))
			StoreFileDelete('WEBSITE_SLIDER', $pic_name);
	}

	$q = "update website_slider set vPic='' where iSliderID=$txtid";
	$r = sql_query($q, 'WS_I_DELP.64');

	$_SESSION[PROJ_SESSION_ID]->success_info = "Slider Picture Successfully Deleted";
	header("location: $edit_url?mode=E&id=" . $txtid);
	exit;
}

if ($mode == "I" || $mode == "U") {

	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;
	if (is_uploaded_file($_FILES['txtpic']['tmp_name'])) {
		$tempFile = $_FILES['txtpic']['tmp_name'];
		$txtname = $_FILES['txtpic']['name'];
		$file_name = NormalizeFilename($txtid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['txtpic']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);
		$pic_name = GetXFromYID('select vPic from website_slider where iSliderID=' . $txtid);

		if (!empty($pic_name) && StoreFileExist('WEBSITE_SLIDER', $pic_name))
			StoreFileDelete('WEBSITE_SLIDER', $pic_name);

		$pic_name = $txtid . '_SLIDER' . NOW3 . '.' . $extension;

		StoreFileUpload('WEBSITE_SLIDER', $pic_name, $_FILES["txtpic"]["tmp_name"]);
		$q = "update website_slider set vPic='$pic_name' where iSliderID=$txtid";
		$r = sql_query($q, 'WEBSITE_SLIDER.E.126');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Website Slider Successfully Updated";
	}
	if (is_uploaded_file($_FILES['txtpicmobile']['tmp_name'])) {
		$tempFile = $_FILES['txtpicmobile']['tmp_name'];
		$txtname = $_FILES['txtpicmobile']['name'];
		$file_name = NormalizeFilename($txtid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['txtpicmobile']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);
		$pic_name = GetXFromYID('select vPicMobile from website_slider where iSliderID=' . $txtid);

		if (!empty($pic_name) && StoreFileExist('WEBSITE_SLIDER_MOB', $pic_name))
			StoreFileDelete('WEBSITE_SLIDER_MOB', $pic_name);

		$pic_name = $txtid . '_SLIDER' . NOW3 . '.' . $extension;

		StoreFileUpload('WEBSITE_SLIDER_MOB', $pic_name, $_FILES["txtpicmobile"]["tmp_name"]);
		$q = "update website_slider set vPicMobile='$pic_name' where iSliderID=$txtid";
		$r = sql_query($q, 'WEBSITE_SLIDER_MOB.E.126');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Website Slider Successfully Updated";
	}

	if ($add == "Y") $loc_str = $edit_url;
	else if ($mode == "I") $loc_str = $disp_url;

	else $loc_str = $edit_url . "?mode=E&id=$txtid";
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
				<form name="frm_gen_approval" id="frm_gen_approval" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
					<input type="hidden" name="add_mode" value="N" />
					<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
					<input type="hidden" name="txtid" value="<?php echo $txtid; ?>">
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Title:</label>
						<div class="col-lg-10">
							<input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
						</div>
					</div>
					<div class="form-group">
						<label for="txtdesc" class="control-label col-lg-2 lbl_txt">Description:</label>
						<div class="col-lg-10">
							<input name="txtdesc" class="form-control" id="txtdesc" value="<?php echo $txtdesc; ?>" />
						</div>
					</div>
                    <div class="form-group">
						<label for="txturl" class="control-label col-lg-2 lbl_txt">Url:</label>
						<div class="col-lg-10">
							<input name="txturl" class="form-control" id="txturl" value="<?php echo $txturl; ?>" />
						</div>
					</div>
					   <div class="form-group">
						<label for="txtbutton" class="control-label col-lg-2 lbl_txt">Button Text:</label>
						<div class="col-lg-10">
							<input name="txtbutton" class="form-control" id="txtbutton" value="<?php echo $txtbutton; ?>" />
						</div>
					</div>
					<div class="form-group">
						<label for="txtpic" class="control-label col-lg-2 lbl_txt">Image:</label>
						<div class="col-lg-10">
							<input type="file" name="txtpic" id="txtpic" <?php if ($txtpic == '') echo 'required'; ?>>
							<?php
							//if(IsExistFile($txtpic, $dir_upload))
							if (!empty($txtpic) && StoreFileExist('WEBSITE_SLIDER', $txtpic)) {
							?>
								<a href="#" onClick="ConfirmDelete('Image', '<?php echo $edit_url ?>?mode=DELPIC&id=<?php echo $txtid; ?>'); return false;">Delete</a>
							<?php
							}
							?>
						</div>
					</div>
					<div class="form-group">
						<div class="col-lg-8">
							<?php
							$src = '';
							//if(IsExistFile($txtpic, $dir_upload))
							if (!empty($txtpic) && StoreFileExist('WEBSITE_SLIDER', $txtpic)) {
								list($FilePath, $FileSize, $FileType) = StoreFilePath('WEBSITE_SLIDER', $txtpic);
								$src = $FilePath;
							?>
								<!-- <img src="<?php //echo $dir_path . $txtpic; 
												?>" width="190px"> -->
								<img id="imgDiv" src="<?php echo $src; ?>" style="width:600px;height:350px" alt="Avatar">
							<?php
							}
							?>
						</div>
					</div>
					<div class="form-group" style="display: none;">
						<label for="txtpicmobile" class="control-label col-lg-2 lbl_txt">Mobile Image:</label>
						<div class="col-lg-10">
							<input type="file" name="txtpicmobile" id="txtpicmobile" <?php if ($txtpicmobile == ''); ?>>
							<?php
							//if(IsExistFile($txtpic, $dir_upload))
							if (!empty($txtpicmobile) && StoreFileExist('WEBSITE_SLIDER_MOB', $txtpicmobile)) {
							?>
							<?php
							}
							?>
						</div>
					</div>
					<div class="form-group" style="display: none;">
						<div class="col-lg-8">
							<?php
							$src1 = '';
							//if(IsExistFile($txtpic, $dir_upload))
							if (!empty($txtpicmobile) && StoreFileExist('WEBSITE_SLIDER_MOB', fileName: $txtpicmobile)) {
								list($FilePath, $FileSize, $FileType) = StoreFilePath('WEBSITE_SLIDER_MOB', $txtpicmobile);
								$src1 = $FilePath;
							?>
								<img id="imgDiv" src="<?php echo $src1; ?>" style="width:350px;height:600px" alt="Avatar">
							<?php
							}
							?>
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
							<button class="btn btn-theme04" onClick="ConfirmDelete('Amenities', '<?php echo $edit_url . '?mode=D&id=' . $txtid; ?>');" type="button">Delete</button>
						</div>
					</div>
					

				</form>
			</div>
		</div>
		<!-- /form-panel -->
	</div>
</div>
<?php include_once("load.footer.php"); ?>
<script>
	// function PreviewImage(input) {
	// 	console.log("PreviewImage called"); // Debugging
	// 	if (input.files && input.files[0]) {
	// 		console.log("File selected:", input.files[0].name); // Debugging
	// 		const reader = new FileReader();
	// 		reader.onload = function(e) {
	// 			console.log("Image preview:", e.target.result); // Debugging
	// 			document.getElementById('imgDiv').src = e.target.result;
	// 		};
	// 		reader.readAsDataURL(input.files[0]);
	// 	} else {
	// 		console.log("No file selected."); // Debugging
	// 	}
	// }
</script>