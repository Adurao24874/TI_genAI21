<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Property Document';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "E";

if(isset($_GET["id"])) $txtpdocid = $_GET["id"];
else if(isset($_POST["txtpdocid"])) $txtpdocid = $_POST["txtpdocid"];
else $mode = "E";

$disp_url = "property_docs_disp.php";
$edit_url = "property_docs_edit.php";

$valid_modes = array("A", "I", "E", "U", "DEL_D", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");

$txtpropertyid = GetXFromYID("select iPropertyID from property_docs where iPDocID=$txtpdocid");


if($mode == 'E')
{
	$q = "select * from property_docs where iPDocID=$txtpdocid";
	$r = sql_query($q, 'PDOC_E.55');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtpropertyid = db_output($o->iPropertyID);
	$txtname = db_output($o->vName);
	$file_doc = $o->vDoc;	
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$code_flag = '1';
}
// else if($mode == 'U')
// {
// 	$txtpropertyid = db_input($_POST["txtpropertyid"]);
// 	$txtname = db_input($_POST["txtname"]);
// 	$rdstatus = db_input( $_POST["rdstatus"]);
// 	$q_str = (is_uploaded_file($_FILES['file_doc']['tmp_name']))? ", vDoc='".$_FILES['file_doc']['name']."'": '';
	
// 	$err_arr[] = MustString($txtname);

// 	$q = "update property_docs set iPropertyID=$txtpropertyid, vName='$txtname', cStatus='$rdstatus' $q_str where iPDocID=$txtpdocid";
// 	$r = sql_query($q, 'PDOC_E.81');
// 	$_SESSION[PROJ_SESSION_ID]->success_info = "Document Details Successfully Updated";
// }
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	// $chk_arr['Property'] = GetXFromYID("select count(*) from property where iPDocID=$txtpdocid");
	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if(!$chk)
	{
		$txtpropertyid = $file_doc = 0;
		$q = "select iPropertyID, vDoc from property_docs where iPDocID=$txtpdocid";
		$r = sql_query($q, 'PDOC_E.83');
		if(sql_num_rows($r))
			list($txtpropertyid, $file_doc) = sql_fetch_row($r);

		//DeleteFile($file_doc, PROPERTY_DOCS_UPLOAD);
		$doc_name = GetXFromYID("select vDoc from property_docs where iPDocID=" . $txtpdocid);
		if (!empty($doc_name) && StoreFileExist('PROPERTY_DOCS', $doc_name))
			StoreFileDelete('PROPERTY_DOCS', $doc_name);

		$q = "delete from property_docs where iPDocID=$txtpdocid";
		$r = sql_query($q, 'PDOC_E.118');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Document Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtpdocid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Document Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = 'property_edit.php?mode=E&id='.$txtpropertyid;//$edit_url . "?mode=E&id=$txtid";	

	//$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
}
elseif($mode == "DEL_D")
{
	$txtpropertyid = $file_doc = 0;
	$q = "select iPropertyID, vDoc from property_docs where iPDocID=$txtpdocid";
	$r = sql_query($q, 'PDOC_E.112');
	if(sql_num_rows($r))
		list($txtpropertyid, $file_doc) = sql_fetch_row($r);

//	DeleteFile($file_doc, $dir_upload);
$doc_name = GetXFromYID("select vDoc from property_docs where iPDocID=" . $txtpdocid);
		if (!empty($doc_name) && StoreFileExist('PROPERTY_DOCS', $doc_name))
		StoreFileDelete('PROPERTY_DOCS', $doc_name);

	$q = "update property_docs set vDoc='' where iPDocID=$txtpdocid";
	$r = sql_query($q, 'PDOC_E.119');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Document Details Successfully Deleted";
	
	header("location:" . $edit_url . "?mode=E&id=$txtpdocid");
	exit;
}

if($mode == "I" || $mode == "U")
{
	$txtpropertyid = GetXFromYID("select iPropertyID from property_docs where iPDocID=$txtpdocid");
	
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;

	if(is_uploaded_file($_FILES['file_doc']['tmp_name']))
	{
		$tempFile = $_FILES['file_doc']['tmp_name'];
		$txtname = $_FILES['file_doc']['name'];
		$file_name = NormalizeFilename($txtpropertyid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['file_doc']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);
	

		$doc_name = GetXFromYID("select vDoc from property_docs where iPDocID=" . $txtpdocid);
		if (!empty($doc_name) && StoreFileExist('PROPERTY_DOCS', $doc_name))
			StoreFileDelete('PROPERTY_DOCS', $doc_name);

		$doc_name = $txtpropertyid . '_PROPERTYDOC' . NOW3 . '.' . $extension;

		//$txtid = NextID('iPDocID', 'property_docs');
		StoreFileUpload('PROPERTY_DOCS', $doc_name, $_FILES["file_doc"]["tmp_name"]);
		$q = "update property_docs set vDoc='$doc_name', vName='$txtname' where iPDocID=$txtpdocid";
		$r = sql_query($q, 'GL_E.64');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Document Details Successfully Updated";
	}
	
	if($add=="Y") $loc_str = $edit_url;
	else if($mode=="I") $loc_str = $disp_url;
	else $loc_str = $edit_url."?mode=E&id=$txtpdocid";

	header("location:" . $loc_str);
	exit;
}
?>
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.': "'.GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid").'"'; ?></h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12">
          <!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
          <div class="form-panel">
            <div class="form">
              <form name="frm_property_docs" id="frm_property_docs" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txtpdocid" id="txtpdocid" value="<?php echo $txtpdocid; ?>" />
                <input type="hidden" name="txtpropertyid" id="txtpropertyid" value="<?php echo $txtpropertyid; ?>" />
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
                  </div>
                </div>
				<div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">File :</label>
                  <div class="col-lg-10">
                    <input type="file" name="file_doc" id="file_doc" <?php if($file_doc=='') echo 'required'; ?> />
					 <?php 
						//if(IsExistFile($file_doc, $dir_upload))
						if (!empty($file_doc) && StoreFileExist('PROPERTY_DOCS', $file_doc)) 
							
						{
							?>
							<!-- <a href="<?php //echo $dir_path . $file_doc; ?>" >view</a> -->
							<a href="#" onClick="ConfirmDelete('Document', '<?php echo $edit_url?>?mode=DEL_D&id=<?php echo $txtpdocid; ?>'); return false;">delete</a> 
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
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('property_edit.php?mode=E&id=<?php echo $txtpropertyid;?>');">Back</button>
                  </div>
                  <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('Document', '<?php echo $edit_url.'?mode=D&id='.$txtpdocid; ?>');" type="button">Delete</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <!-- /form-panel -->
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
