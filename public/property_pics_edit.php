<?php
require_once('./includes/common.php');
require_once('./includes/thumbnail.php');

$PAGE_TITLE = 'Property Pic';

if (isset($_GET["mode"])) $mode = $_GET["mode"];
else if (isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "E";

if (isset($_GET["id"])) $txtid = $_GET["id"];
else if (isset($_POST["txtid"])) $txtid = $_POST["txtid"];
else $mode = "E";

$disp_url = "property_pics_disp.php";
$edit_url = "property_pics_edit.php";

$valid_modes = array("A", "I", "E", "U", "D", "DELPIC");
$mode = EnsureValidMode($mode, $valid_modes, "A");
//$txtpropertyid = GetXFromYID("select iPropertyID from property_pics where iPPicID=$txtid");

// $this_property_upload = PROPERTY_UPLOAD.$txtpropertyid;
// $dir_upload = $this_property_upload.'/pics/';
// $dir_path = PROPERTY_PATH.$txtpropertyid.'/pics/';

if ($mode == 'E') {
	$txtpropertyid = GetXFromYID("select iPropertyID from property_pics where iPPicID=$txtid");
	$q = "select * from property_pics where iPPicID=$txtid";
	$r = sql_query($q, 'GL_E.43');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtname = db_output($o->vName);
	$file_pic = $o->vPic;
	$thumbnail_pic = $o->vThumnailPic;
	$txtpropertyid = db_output($o->iPropertyID);
	$rdwebdisplay = $o->cWebsiteDisplay;
	$rdfeatured = $o->isFeatured;
	//$rdthumbnail = $o->cIsThumbnail;
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$code_flag = '1';
}
 else if ($mode == 'U') {
	//DFA($_POST);
	$txtid = $_POST["txtid"];
	$txtpropertyid = GetXFromYID("select iPropertyID from property_pics where iPPicID=$txtid");
	$txtname = db_input($_POST["txtname"]);
	//$cmbpropertytid = db_input($_POST["cmbpropertytid"]);
	$rdfeatured = db_input($_POST["rdfeatured"]);
	$rdwebdisplay = db_input($_POST["rdwebdisplay"]);
	//$rdthumbnail = db_input($_POST["rdthumbnail"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	// list($ancestorid, $level) = GetLocTreeDetails($cmbpropertytid, $txtid);
if($rdfeatured=='Y'){
	$q3 = "update property_pics set isFeatured='N' where iPropertyID=$txtpropertyid";
	$r3 = sql_query($q3, 'U_E.64');
}
	$q = "update property_pics set vName='$txtname', cWebsiteDisplay='$rdwebdisplay',isFeatured='$rdfeatured', cStatus='$rdstatus' where iPPicID=$txtid";
	$r = sql_query($q, 'GL_E.64');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Image Successfully Updated";
}
 elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;
	$txtpropertyid = GetXFromYID("select iPropertyID from property_pics where iPPicID=$txtid");
	$pic_name = GetXFromYID('select vPic from property_pics where iPPicID=' . $txtid);
			if (!empty($pic_name) && StoreFileExist('PROPERTY_PIC', $pic_name))
				StoreFileDelete('PROPERTY_PIC', $pic_name);

	$q = "delete from property_pics where iPPicID=$txtid";
	$r = sql_query($q, 'GL_E.78');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Image Successfully Deleted";
	$loc_str = 'property_edit.php?mode=E&id=' . $txtpropertyid; //$edit_url . "?mode=E&id=$txtid";	

	//$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
} elseif ($mode == "DELPIC") {
	$txtpropertyid = GetXFromYID("select iPropertyID from property_pics where iPPicID=$txtid");
	$pic_name = GetXFromYID("select vPic from property_pics where iPPicID=" . $txtid);
	if (!empty($pic_name)) {
		foreach ($PROPERTY_IMG_ARR as $G) {
			// list($width, $height, $prefix) = explode('x', $G);
			// DeleteFile($prefix.$pic_name, $dir_upload);

			if (!empty($pic_name) && StoreFileExist('PROPERTY_PIC', $pic_name))
				StoreFileDelete('PROPERTY_PIC', $pic_name);
		}
		//		DeleteFile($pic_name, $dir_upload);
	}

	$q = "update property_pics set vPic='' where iPPicID=$txtid";
	$r = sql_query($q, 'GL_E.64');

	$_SESSION[PROJ_SESSION_ID]->success_info = "Image Successfully Deleted";
	header("location: $edit_url?mode=E&id=" . $txtid);
	exit;
}

if ($mode == "I" || $mode == "U") {
    $txtpropertyid = GetXFromYID("select iPropertyID from property_pics where iPPicID=$txtid");
    $add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;
    if (is_uploaded_file($_FILES['file_pic']['tmp_name'])) {
        $tempFile = $_FILES['file_pic']['tmp_name'];
        $txtname = $_FILES['file_pic']['name'];
        $file_name = NormalizeFilename($txtpropertyid . '_' . $txtname);
        $tmp_name = 'tmp_' . $file_name;
        $size = $_FILES['file_pic']['size'];
        $extension = substr($file_name, strrpos($file_name, '.') + 1);
        $pic_name = GetXFromYID('select vPic from property_pics where iPPicID=' . $txtid);
        if (!empty($pic_name) && StoreFileExist('PROPERTY_PIC', $pic_name)) {
            StoreFileDelete('PROPERTY_PIC', $pic_name);
        }
        $pic_name = $txtpropertyid . '_PROPERTY' . NOW3 . '.' . $extension;
        StoreFileUpload('PROPERTY_PIC', $pic_name, $tempFile);
        $q = "update property_pics set vPic='$pic_name', vName='$txtname' where iPPicID=$txtid";
        $r = sql_query($q, 'PROPERTY_PIC.E.126');
        $_SESSION[PROJ_SESSION_ID]->success_info = "Picture Successfully Updated";
    }
        // $rdthumbnail = db_input($_POST["rdthumbnail"]);
        // if ($rdthumbnail == 'Y') {
		// 	$src='';
        //     $tempFile= GetXFromYID('select vPic from property_pics where iPPicID=' . $txtid);
        //     if (!empty($tempFile) && StoreFileExist('PROPERTY_PIC', $tempFile)) {
        //         list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $tempFile);
        //         $src = $FilePath;
        //     }
        //     $thumnailImgName = GetXFromYID('select vThumnailPic from property_pics where iPPicID=' . $txtid);
        //     if (!empty($thumnailImgName) && StoreFileExist('PROPERTY_THUMBNAIL_PIC', $thumnailImgName)) {
        //         StoreFileDelete('PROPERTY_THUMBNAIL_PIC', $thumnailImgName);
        //     }
        //     $thumnailImgName = $txtpropertyid . 'THUMBNAIL_PROPERTY' . NOW3 . '.' . $FileType;
        //     StoreFileUpload('PROPERTY_THUMBNAIL_PIC', $thumnailImgName, $src);
        //     list($docPATH, $docSIZE, $docTYPE) = FilePath('PROPERTY_THUMBNAIL_PIC', $thumnailImgName);

        //     ThumbnailImage1($src, $docPATH, 397, 245);
        //     $tp = "update property_pics set vThumnailPic='$thumnailImgName' where iPPicID=$txtid";
        //     $rtp = sql_query($tp, 'PROPERTY_THUMBNAIL_PIC.E.126');

			
        // }

		

		
    if ($add == "Y") {
        $loc_str = $edit_url;
    } else if ($mode == "I") {
        $loc_str = $disp_url;
    } else {
        $loc_str = $edit_url . "?mode=E&id=$txtid";
    }
    header("location:" . $loc_str);
    exit;
}
?>
<script type="text/javascript">
	function Validate(frm) {
		var err = 0;
		var err_str = "";
		var err_arr = new Array();

		if (frm.txtname.value == "") {
			alert("Please Enter The Title");
			frm.txtname.className = "errbox";
			err_arr[err] = frm.txtname;
			err++;
		} else
			frm.txtname.className = "box";

		if (err > 0) {
			//err_arr[0].focus();
			document.getElementById("LBL_ERR").innerHTML = "<div class='err'>" + err_str + "</div>";
			return false;
		}

		return true;
	}
</script>

<?php include_once("load.header.php"); 
$txtpropertyid = GetXFromYID("select iPropertyID from property_pics where iPPicID=$txtid");?>
<h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE . ' of : "' . GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid") . '"'; ?></h3>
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
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
						<div class="col-lg-10">
							<input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
						</div>
					</div>
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Picture :</label>
						<div class="col-lg-10">
							<input type="file" name="file_pic" id="file_pic" <?php if ($file_pic == '') echo 'required'; ?>>
							<?php
							//if(IsExistFile($file_pic, $dir_upload))
							if (!empty($file_pic) && StoreFileExist('PROPERTY_PIC', $file_pic)) {
							?>
								<a href="#" onClick="ConfirmDelete('Image', '<?php echo $edit_url ?>?mode=DELPIC&id=<? echo $txtid; ?>'); return false;">delete</a>
							<?php
							}
							?>


						</div>
					</div>
					<div class="form-group">
						<label for="rdwebdisplay" class="control-label col-lg-2 lbl_txt">Display this picture on website?</label>
						<div class="col-lg-10"> <?php echo FillRadios($rdwebdisplay, 'rdwebdisplay', $WEB_DISPLAY, '', 'B'); ?> </div>
					</div>
					<!-- <div class="form-group">
						<label for="rdthumbnail" class="control-label col-lg-2 lbl_txt">Thumbnail Image?</label>
						<div class="col-lg-10"> <?php //echo FillRadios($rdthumbnail, 'rdthumbnail', $YN_ARR, '', 'B'); ?> </div>
					</div> -->
					<div class="form-group">
						<label for="rdfeatured" class="control-label col-lg-2 lbl_txt">Display as featured image</label>
						<div class="col-lg-10"> <?php echo FillRadios($rdfeatured, 'rdfeatured', $YN_ARR, '', 'B'); ?> </div>
					</div>
					<div class="form-group">
						<label for="rdstatus_a" class="control-label col-lg-2 lbl_txt">Status :</label>
						<div class="col-lg-10"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
					</div>
					
					<div class="form-group">
						<div class="col-lg-2">
							<button class="btn btn-theme01" type="button" onClick="GoToPage('property_edit.php?mode=E&id=<?php echo $txtpropertyid; ?>');">Back</button>
						</div>
						<div class="col-lg-10">
							<button class="btn btn-theme" type="submit">Save</button>
							<button class="btn btn-theme04" onClick="ConfirmDelete('Image', '<?php echo $edit_url . '?mode=D&id=' . $txtid; ?>');" type="button">Delete</button>
						</div>
					</div>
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
					//if(IsExistFile($file_pic, $dir_upload))
					if (!empty($file_pic) && StoreFileExist('PROPERTY_PIC', $file_pic)) {
						list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $file_pic);
						$src = $FilePath;
					?>
						<!-- <img src="<?php //echo $dir_path . $file_pic; 
										?>" width="190px"> -->
						<img id="imgDiv" src="<?php echo $src; ?>" alt="Avatar" width="700px" height="400px">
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
function GetLocTreeDetails($parent_id, $loc_id)
{
	$ancestorid = $loc_id;
	$level = 0;

	if (!empty($parent_id)) {
		$q = "select iAncestorID, iLevel from property_pics where iPPicID=$parent_id";
		$r = sql_query($q, 'GL_E.250');
		if (sql_num_rows($r)) {
			list($ancestorid, $level) = sql_fetch_row($r);

			if (empty($ancestorid)) $ancestorid = $loc_id;
			$level++;
		}
	}

	return array($ancestorid, $level);
}

function SortLocationStruct()
{
	$arr = array();
	$arr = GetLocationArr(-1, "0", $arr);

	$i = 0;
	foreach ($arr as $id => $a) {
		$level = $a['level'];

		$q = "update property_pics set iRank=" . (++$i) . ", iLevel=$level where iPPicID=$id;";
		$r = sql_query($q, 'GL_E.272');
	}
}
?>