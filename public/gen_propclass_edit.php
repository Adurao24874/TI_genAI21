<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Classification';

if (isset($_GET["mode"]))
	$mode = $_GET["mode"];
else if (isset($_POST["mode"]))
	$mode = $_POST["mode"];
else
	$mode = "A";

if (isset($_GET["id"]))
	$txtpropclassid = $_GET["id"];
else if (isset($_POST["txtpropclassid"]))
	$txtpropclassid = $_POST["txtpropclassid"];
else
	$mode = "A";

$disp_url = "gen_propclass_disp.php";
$edit_url = "gen_propclass_edit.php";

$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtpropclassid = '0';
	$txtname = '';
	$txtpic = '';
	$cmbparentid = '0';
	$rdwebdisplay = 'Y';
	$txturl = '';
	$txtmetatitle = '';
	$txtmetadesc = '';
	$txtmetakeyword = '';
	$rdstatus = 'A';
	$code_flag = '0';

	$form_mode = "I";
} else if ($mode == 'I') {
	$txtpropclassid = NextID("iPropClassID", "gen_propclass");
	$txtname = db_input($_POST["txtname"]);
	$cmbparentid = db_input($_POST["cmbparentid"]);
	$rdwebdisplay = db_input($_POST["rdwebdisplay"]);
	$txtmetatitle = db_input($_POST['txtmetatitle']);
	$txtmetadesc = db_input($_POST['txtmetadesc']);
	$txtmetakeyword = db_input($_POST['txtmetakeyword']);
	$rdstatus = db_input($_POST["rdstatus"]);
	$txturl = db_input($_POST["txturl"]);
	//$formattedUrl = '';
	list($ancestorid, $level) = GetPropClassTreeDetails($cmbparentid, $txtpropclassid);

	//$code_flag = IsUniqueEntry('iRMID', $txtid, 'cCode', $txtcode, 'rm') ? '1' :'0';
	$code_flag = IsUniqueEntry('iPropClassID', $txtpropclassid, 'vUrl', $txturl, 'gen_propclass');
	if (!$code_flag) $txturl = SetCode($txturl, '0');

	// if (empty($txturl)) {
	// 	$formattedUrl = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $txtname));
	// 	$formattedUrl = str_replace(' ', '-', $formattedUrl);
	// } else {
	// 	$formattedUrl = $txturl;
	// }
	$q = "insert into gen_propclass(iPropClassID, vName, iParentID, iAncestorID,iLevel,iRank,cWebsiteDisplay,vUrl,vMetaTitle,vMetaDesc,vMetaKeywords,cStatus) 
	values($txtpropclassid, '$txtname',  $cmbparentid, $ancestorid, $level,$txtpropclassid, '$rdwebdisplay','$txturl','$txtmetatitle','$txtmetadesc','$txtmetakeyword','$rdstatus')";
	$r = sql_query($q, 'GL_E.40');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Classification Details Successfully Inserted";
} else if ($mode == 'E') {
	$q = "select * from gen_propclass where iPropClassID=$txtpropclassid";
	$r = sql_query($q, 'GL_E.43');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtname = db_output2($o->vName);
	$cmbparentid = db_output2($o->iParentID);
	$txtpic = db_output2($o->vPic);
	$txturl = db_output2($o->vUrl);
	$rdwebdisplay = $o->cWebsiteDisplay;
	$txturl = db_output2($o->vUrl);
	$txtmetatitle = db_output2($o->vMetaTitle);
	$txtmetadesc = db_output2($o->vMetaDesc);
	$txtmetakeyword = db_output2($o->vMetaKeywords);
	$rdstatus = $o->cStatus;

	$code_flag = '1';
	$form_mode = "U";
} else if ($mode == 'U') {
	$txtpropclassid = $_POST["txtpropclassid"];

	$txtname = db_input($_POST["txtname"]);
	$cmbparentid = db_input($_POST["cmbparentid"]);
	$rdwebdisplay = db_input($_POST["rdwebdisplay"]);
	$txturl = db_input($_POST["txturl"]);
	$txtmetatitle = db_input($_POST['txtmetatitle']);
	$txtmetadesc = db_input($_POST['txtmetadesc']);
	$txtmetakeyword = db_input($_POST['txtmetakeyword']);
	$rdstatus = db_input($_POST["rdstatus"]);
	// if (empty($txturl)) {
	// 	$formattedUrl = $txturl;
	// 	if (empty($txturl)) {
	// 		$formattedUrl = preg_replace('/[^a-zA-Z0-9\s]/', '', $txtname); // Remove special characters
	// 		$formattedUrl = preg_replace('/\s+/', '-', trim($formattedUrl)); // Replace spaces with hyphens & remove extra spaces
	// 		$formattedUrl = strtolower($formattedUrl); // Convert to lowercase		
	// 	}
	// } else {
	// 	$formattedUrl = $txturl;
	// }

	$code_flag = IsUniqueEntry('iPropClassID', $txtpropclassid, 'vUrl', $txturl, 'gen_propclass');
	if (!$code_flag) $txturl = SetCode($txturl, '0');


	list($ancestorid, $level) = GetPropClassTreeDetails($cmbparentid, $txtpropclassid);

	$q = "update gen_propclass set vName='$txtname', iParentID=$cmbparentid, iAncestorID=$ancestorid,iLevel=$level, cWebsiteDisplay='$rdwebdisplay',vUrl='$txturl', vMetaTitle='$txtmetatitle',vMetaDesc='$txtmetadesc',vMetaKeywords='$txtmetakeyword',cStatus='$rdstatus' where iPropClassID=$txtpropclassid";
	$r = sql_query($q, 'GL_E.64');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Classification Details Successfully Updated";
} elseif ($mode == "DELPIC") {

	$pic_name = GetXFromYID("select vPic from gen_propclass where iPropClassID=" . $txtpropclassid);
	if (!empty($pic_name)) {
		if (!empty($pic_name) && StoreFileExist('PROP_CLASSIFICATION', $pic_name))
			StoreFileDelete('PROP_CLASSIFICATION', $pic_name);
	}

	$q = "update gen_propclass set vPic='' where iPropClassID=$txtpropclassid";
	$r = sql_query($q, 'GP_DELP.64');

	$_SESSION[PROJ_SESSION_ID]->success_info = "Image Successfully Deleted";
	header("location: $edit_url?mode=E&id=" . $txtpropclassid);
	exit;
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$chk = GetXFromYID("select count(*) from gen_propclass where iParentID=$txtpropclassid");
	if (!$chk) {
		$q = "delete from gen_propclass where iPropClassID=$txtpropclassid";
		$r = sql_query($q, 'GL_E.78');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Classification Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtpropclassid";
	} else
		$_SESSION[PROJ_SESSION_ID]->error_info = "Classification Details Could Not Be Deleted Because of Existing " . (CHK_ARR2Str($chk_arr)) . " Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
}

if ($mode == "I" || $mode == "U") {
	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;

	// update ancestor_id for all sub-locations...
	$arr = array();
	$arr = GetLocationArr("0", $txtpropclassid, $arr, '3');

	if (count($arr)) {
		$q = "update gen_propclass set iAncestorID=$ancestorid where iPropClassID in (" . implode(',', $arr) . ")";
		$r = sql_query($q, 'GL_E.110');
	}

	//SortLocationStruct();

	if (is_uploaded_file($_FILES['txtpic']['tmp_name'])) {
		$tempFile = $_FILES['txtpic']['tmp_name'];
		$txtname = $_FILES['txtpic']['name'];
		$file_name = NormalizeFilename($txtpropclassid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['txtpic']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);
		$pic_name = GetXFromYID('select vPic from gen_propclass where iPropClassID=' . $txtpropclassid);
		list($width, $height) = getimagesize($_FILES["txtpic"]["tmp_name"]);

		// Check if the image exceeds max width and height
		// $aspect_ratio = $width / $height;
		// if ($aspect_ratio != 4 / 5) {
		// 	$_SESSION[PROJ_SESSION_ID]->error_info = "Image dimensions should be in the ratio of 4:5.";
		// 	header("location: $edit_url?mode=E&id=$txtpropclassid"); // Redirect back to the form
		// 	exit; // Stop further execution
		// } else {
			if (!empty($pic_name) && StoreFileExist('PROP_CLASSIFICATION', $pic_name))
				StoreFileDelete('PROP_CLASSIFICATION', $pic_name);

			$pic_name = $txtpropclassid . '_Prop_Class' . NOW3 . '.' . $extension;

			StoreFileUpload('PROP_CLASSIFICATION', $pic_name, $_FILES["txtpic"]["tmp_name"]);
			$q = "update gen_propclass set vPic='$pic_name' where iPropClassID=$txtpropclassid";
			$r = sql_query($q, 'PROP_CLASSIFICATION.E.126');
			$_SESSION[PROJ_SESSION_ID]->success_info = "Successfully Updated";
		//}

	}

	if ($add == "Y")
		$loc_str = $edit_url;
	else if ($mode == "I")
		$loc_str = $disp_url;
	else
		$loc_str = $edit_url . "?mode=E&id=$txtpropclassid";
// echo $loc_str;
// exit;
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
				<form name="frm_gen_propclass" id="frm_gen_propclass" class="cmxform form-horizontal style-form"
					enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post"
					onSubmit="return Validate(this);">
					<input type="hidden" name="add_mode" value="N" />
					<!-- <input type="hidden" name="txturl" value="<?php //echo $txturl; ?>" /> -->
					<input type="hidden" name="txtpropclassid" value="<?php echo $txtpropclassid; ?>">
					<input type="hidden" name="code_flag" id="code_flag" value="<?php echo $code_flag; ?>">
					<input type="hidden" name="mode" id="mode" value="<?php echo $form_mode; ?>">

					
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Parent :</label>
						<div class="col-lg-10">
							<?php echo FillTreeData($cmbparentid, 'cmbparentid', 'COMBO2', '0', 'iPropClassID, vName', 'gen_propclass', 'N'); ?>
						</div>
					</div>
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
						<div class="col-lg-10">
							<input type="text" name="txtname" class="form-control" id="txtname"
								value="<?php echo $txtname; ?>" required />
						</div>
					</div>
					<div class="form-group">
						<label for="txtpic" class="control-label col-lg-2 lbl_txt"></label>
						<div class="col-lg-10">
							<input type="file" name="txtpic" id="txtpic" <?php if ($txtpic == '')
								; ?>>
							<?php
							//if(IsExistFile($txtpic, $dir_upload))
							if (!empty($txtpic) && StoreFileExist('PROP_CLASSIFICATION', $txtpic)) {
								?>
								<a href="#"
									onClick="ConfirmDelete('Image', '<?php echo $edit_url ?>?mode=DELPIC&id=<? echo $txtpropclassid; ?>'); return false;">Delete</a>
								<?php
							}
							?>
							
						</div>
					</div>

					<div class="form-group">
						<label for="rdwebdisplay" class="control-label col-lg-2 lbl_txt">Diplsy this classification on
							website?</label>
						<div class="col-lg-10">
							<?php echo FillRadios($rdwebdisplay, 'rdwebdisplay', $WEB_DISPLAY, '', 'B'); ?> </div>
					</div>
					<div class="form-group">
						<label for="txturl" class="control-label col-lg-2 lbl_txt">Url</label>
						<div class="col-lg-4">
							<!-- <input type="text" name="txturl" id="txturl" class="form-control" placeholder="" value="<?php //echo $txturl ?>"> -->
							<input name="txturl" id="txturl" onKeyUp="IsCodeUnique(<?php echo $txtpropclassid; ?>, this, 'Prop_Url');" onBlur="IsCodeUnique(<?php echo $txtpropclassid; ?>, this, 'Prop_Url');" type="text" value="<?php echo $txturl; ?>" class="form-control form-control-sm">
												
						</div>
					</div>
					<div class="form-group">
						<label for="txtmetatitle" class="control-label col-lg-2 lbl_txt">Meta Title</label>
						<div class="col-lg-4">
							<input type="text" name="txtmetatitle" id="txtmetatitle" class="form-control" placeholder=""
								value="<?php echo $txtmetatitle ?>">
						</div>
					</div>
					<div class="form-group">
						<label for="txtmetadesc" class="control-label col-lg-2 lbl_txt">Meta Desc</label>
						<div class="col-lg-4">
							<input type="text" name="txtmetadesc" id="txtmetadesc" class="form-control" placeholder=""
								value="<?php echo $txtmetadesc ?>">
						</div>
					</div>
					<div class="form-group">
						<label for="txtmetakeyword" class="control-label col-lg-2 lbl_txt">Meta Keyword</label>
						<div class="col-lg-4">
							<input type="text" name="txtmetakeyword" id="txtmetakeyword" class="form-control"
								placeholder="" value="<?php echo $txtmetakeyword ?>">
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
								onClick="ConfirmDelete('Classification', '<?php echo $edit_url . '?mode=D&id=' . $txtpropclassid; ?>');"
								type="button">Delete</button>
						</div>
					</div>
				</form>
			</div>
		</div>
		<!-- /form-panel -->
	</div>
	<div class="col-lg-3">
		<!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
		<div class="form">
			<div class="form-group">
				<div class="col-lg-8">
					
					<?php
							$src = '';

							if (!empty($txtpic) && StoreFileExist('PROP_CLASSIFICATION', $txtpic)) {
								list($FilePath, $FileSize, $FileType) = StoreFilePath('PROP_CLASSIFICATION', $txtpic);
								$src = $FilePath;
								?>
								<!-- <img src="<?php //echo $dir_path . $txtpic; 
									?>" width="190px"> -->
								<img id="imgDiv" src="<?php echo $src; ?>" style="width:750px" alt="Avatar">
								<?php
							}
							?>
				</div>
			</div>

			</form>
		</div>
		<!-- /form-panel -->
	</div>
</div>
<?php include_once("load.footer.php"); ?>
<?php
function GetPropClassTreeDetails($parent_id, $loc_id)
{
	$ancestorid = $loc_id;
	$level = 0;

	if (!empty($parent_id)) {
		$q = "select iAncestorID, iLevel from gen_propclass where iPropClassID=$parent_id";
		$r = sql_query($q, 'GL_E.250');
		if (sql_num_rows($r)) {
			list($ancestorid, $level) = sql_fetch_row($r);

			if (empty($ancestorid))
				$ancestorid = $loc_id;
			$level++;
		}
	}

	return array($ancestorid, $level);
}

function SortLocationStruct()
{
	$arr = array();
	$arr = GetTreeArr('iPropClassID', 'gen_propclass', -1, 0, $arr); // GetLocationArr(-1, "0", $arr);

	$i = 0;
	foreach ($arr as $id => $a) {
		$level = $a['level'];

		$q = "update gen_propclass set iRank=" . (++$i) . ", iLevel=$level where iPropClassID=$id;";
		$r = sql_query($q, 'GL_E.272');
	}
}
?>
<script type="text/javascript">
$(document).ready(function() {
	$("#frm_gen_propclass").submit(function() {
		let err = 0;
		let err_arr = [];
		let ret_val = true;

		const md = "<?php echo $mode ?>";
		const txturl = $(this).find('#txturl');
		const code = $(this).find('#code_flag');
		//alert(code.val());

		if (code.val() === '0') {
			//ShowError(txturl, "Url already taken, <br>Please select another code");
			alert("Url already taken, Please select another url");
			err_arr[err] = txturl;
			err++;
		} else {
			HideError(txturl);
		}

		if (err > 0) {
			err_arr[0].focus();
			ret_val = false;
		}

		return ret_val;
	});
});
</script>
