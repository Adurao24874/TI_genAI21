<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Edit Website Testimonials';

if (isset($_GET["mode"])) $mode = $_GET["mode"];
else if (isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if (isset($_GET["id"])) $txtid = $_GET["id"];
else if (isset($_POST["txtid"])) $txtid = $_POST["txtid"];
else $mode = "A";

$disp_url = "testimonials_disp.php";
$edit_url = "testimonials_edit.php";

$valid_modes = array("A", "I", "E", "U", "D", "DELPIC");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtid = '0';
	$txtname = '';
    $txtshorttext ='';
	$txtmsg = '';
    $txtlocation = '';
	$rdfeatured = 'Y';
	$rdstatus = 'A';

	$form_mode = "I";
} else if ($mode == 'I') {
   
	$txtid = NextID("iTestimonialsID", "website_testimonials");
	$txtname = db_input($_POST["txtname"]);
	$txtshorttext = db_input($_POST["txtshorttext"]);
    $txtmsg = db_input($_POST["txtmsg"]);
    $rdfeatured = db_input($_POST["rdfeatured"]);
    $txtlocation = db_input($_POST["txtlocation"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "insert into website_testimonials(iTestimonialsID, vTestShort, vMessage, vName,vLocation,cFeatured, cStatus) values($txtid,'$txtshorttext','$txtmsg', '$txtname','$txtlocation', '$rdfeatured', '$rdstatus')";

    $r = sql_query($q, 'WR_I.40');
   
	$_SESSION[PROJ_SESSION_ID]->success_info = "Testimonial Details Successfully Inserted";

    $loc_str = $edit_url . "?mode=E&id=$txtid";
	header("location:" . $loc_str);
	exit;
} else if ($mode == 'E') {
	$q = "select * from website_testimonials where iTestimonialsID=$txtid";
	$r = sql_query($q, 'WT_E.43');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtshorttext = db_output2($o->vTestShort);
	$txtmsg = db_output2($o->vMessage);
    $txtname = db_output2($o->vName);
	$txtlocation = db_output2($o->vLocation);
    $rdfeatured = db_output2($o->cFeatured);
	$rdstatus = db_output2($o->cStatus);
	

	$form_mode = "U";
} else if ($mode == 'U') {
	$txtid = $_POST["txtid"];
	$txtname = db_input($_POST["txtname"]);
	$txtshorttext = db_input($_POST["txtshorttext"]);
    $txtmsg = db_input($_POST["txtmsg"]);
    $rdfeatured = db_input($_POST["rdfeatured"]);
    $txtlocation = db_input($_POST["txtlocation"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	$q = "update website_testimonials set vTestShort='$txtshorttext', vMessage='$txtmsg', vLocation='$txtlocation',vName='$txtname',cFeatured='$rdfeatured',cStatus='$rdstatus' where iTestimonialsID=$txtid";
	$r = sql_query($q, 'GL_U.64');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Testimonial Details Successfully Updated";
    if ($add == "Y") $loc_str = $edit_url;
	else if ($mode == "I") $loc_str = $disp_url;

	else $loc_str = $edit_url . "?mode=E&id=$txtid";
	header("location:" . $loc_str);
	exit;
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$q = "delete from website_testimonials where iTestimonialsID=$txtid";
	$r = sql_query($q, 'GL_D.78');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Testimonial Details Successfully Deleted";
	$loc_str = $edit_url . "?mode=E&id=$txtid";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
} 


?>
<?php include_once("load.header.php"); ?>
<h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?></h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-lg-8">
		<!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
		<div class="form-panel">
			<div class="form">
				<form name="frm_web_testimonials" id="frm_web_testimonials" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
					<input type="hidden" name="add_mode" value="N" />
					<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
					<input type="hidden" name="txtid" value="<?php echo $txtid; ?>">
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Name:</label>
						<div class="col-lg-10">
							<input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
						</div>
					</div>
					<div class="form-group">
						<label for="txtshorttext" class="control-label col-lg-2 lbl_txt">Short Text:</label>
						<div class="col-lg-10">
							<textarea name="txtshorttext" id="txtshorttext" class="form-control"><?php echo $txtshorttext; ?></textarea>
						</div>
					</div>
                    <div class="form-group">
						<label for="txtmsg" class="control-label col-lg-2 lbl_txt">Message:</label>
						<div class="col-lg-10">
                            <textarea name="txtmsg" id="txtmsg" class="form-control" style="height: 200px;"><?php echo $txtmsg; ?></textarea>
						</div>
					</div>
                    <div class="form-group">
						<label for="txtlocation" class="control-label col-lg-2 lbl_txt">Location / Desigination</label>
						<div class="col-lg-10">
							<input type="text" name="txtlocation" class="form-control" id="txtlocation" value="<?php echo $txtlocation; ?>" required />
						</div>
					</div>
					
					<div class="form-group">
						<label for="rdfeatured" class="control-label col-lg-2 lbl_txt">Feature:</label>
						<div class="col-lg-10"> <?php echo FillRadios($rdfeatured, 'rdfeatured', $YN_ARR, '', 'B'); ?> </div>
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
							<button class="btn btn-theme04" onClick="ConfirmDelete('Testimonial', '<?php echo $edit_url . '?mode=D&id=' . $txtid; ?>');" type="button">Delete</button>
						</div>
					</div>
					

				</form>
			</div>
		</div>
		<!-- /form-panel -->
	</div>
</div>
<?php include_once("load.footer.php"); ?>
