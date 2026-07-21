<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Amenities';

if (isset($_GET["mode"])) $mode = $_GET["mode"];
else if (isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if (isset($_GET["id"])) $txtid = $_GET["id"];
else if (isset($_POST["txtid"])) $txtid = $_POST["txtid"];
else $mode = "A";

$disp_url = "gen_amenities_disp.php";
$edit_url = "gen_amenities_edit.php";

$valid_modes = array("A", "I", "E", "U", "D", "DELPIC");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtid = '0';
	$txtname = '';
	$txtdesc = '';
	$txtlogo = '';
	$rdstatus = 'A';

	$form_mode = "I";
} else if ($mode == 'I') {
	$txtid = NextID("iAmenityID", "gen_amenities");
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "insert into gen_amenities(iAmenityID, vTitle, vDesc, iRank, cStatus) values($txtid, '$txtname',  '$txtdesc', $txtid, '$rdstatus')";
	$r = sql_query($q, 'GA_I.40');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Amenity Details Successfully Inserted";
} else if ($mode == 'E') {
	$q = "select * from gen_amenities where iAmenityID=$txtid";
	$r = sql_query($q, 'GL_E.43');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtname = db_output2($o->vTitle);
	$txtdesc = db_output2($o->vDesc);
	$txtlogo = db_output2($o->vLogo);
	$rdstatus = $o->cStatus;

	$form_mode = "U";
} else if ($mode == 'U') {
	$txtid = $_POST["txtid"];
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "update gen_amenities set vTitle='$txtname', vDesc='$txtdesc', cStatus='$rdstatus' where iAmenityID=$txtid";
	$r = sql_query($q, 'GL_U.64');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Amenity Details Successfully Updated";
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$q = "delete from gen_amenities where iAmenityID=$txtid";
	$r = sql_query($q, 'GL_D.78');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Amenity Details Successfully Deleted";
	$loc_str = $edit_url . "?mode=E&id=$txtid";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
} elseif ($mode == "DELPIC") {

	$pic_name = GetXFromYID("select vLogo from gen_amenities where iAmenityID=" . $txtid);
	if (!empty($pic_name)) {
		if (!empty($pic_name) && StoreFileExist('AMENITY_LOGO', $pic_name))
			StoreFileDelete('AMENITY_LOGO', $pic_name);
	}

	$q = "update gen_amenities set vLogo='' where iAmenityID=$txtid";
	$r = sql_query($q, 'GA_DELP.64');

	$_SESSION[PROJ_SESSION_ID]->success_info = "Logo Successfully Deleted";
	header("location: $edit_url?mode=E&id=" . $txtid);
	exit;
}

if ($mode == "I" || $mode == "U") {

	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;
	if (is_uploaded_file($_FILES['txtlogo']['tmp_name'])) {
		$tempFile = $_FILES['txtlogo']['tmp_name'];
		$txtname = $_FILES['txtlogo']['name'];
		$file_name = NormalizeFilename($txtid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['txtlogo']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);
		$pic_name = GetXFromYID('select vLogo from gen_amenities where iAmenityID=' . $txtid);

		if (!empty($pic_name) && StoreFileExist('AMENITY_LOGO', $pic_name))
			StoreFileDelete('AMENITY_LOGO', $pic_name);

		$pic_name = $txtid . '_AMENITY' . NOW3 . '.' . $extension;

		StoreFileUpload('AMENITY_LOGO', $pic_name, $_FILES["txtlogo"]["tmp_name"]);
		$q = "update gen_amenities set vLogo='$pic_name' where iAmenityID=$txtid";
		$r = sql_query($q, 'AMENITY_LOGO.E.126');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Amenity Successfully Updated";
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
						<label for="txtlogo" class="control-label col-lg-2 lbl_txt">Logo:</label>
						<div class="col-lg-10">
							<input type="file" name="txtlogo" id="txtlogo" <?php if ($txtlogo == '') echo 'required'; ?>>
							<?php
							//if(IsExistFile($txtlogo, $dir_upload))
							if (!empty($txtlogo) && StoreFileExist('AMENITY_LOGO', $txtlogo)) {
							?>
								<a href="#" onClick="ConfirmDelete('Logo', '<?php echo $edit_url ?>?mode=DELPIC&id=<? echo $txtid; ?>'); return false;">Delete</a>
							<?php
							}
							?>
						</div>
					</div>
					<div class="form-group">
						<div class="col-lg-8">
							<?php
							$src = '';
							//if(IsExistFile($txtlogo, $dir_upload))
							if (!empty($txtlogo) && StoreFileExist('AMENITY_LOGO', $txtlogo)) {
								list($FilePath, $FileSize, $FileType) = StoreFilePath('AMENITY_LOGO', $txtlogo);
								$src = $FilePath;
							?>
								<!-- <img src="<?php //echo $dir_path . $txtlogo; 
												?>" width="190px"> -->
								<img id="imgDiv" src="<?php echo $src; ?>" alt="Avatar">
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