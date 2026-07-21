<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Mailer';
$MEMORY_TAG = 'PROPERTY_DISP';

if (isset($_GET["mode"]))
	$mode = $_GET["mode"];
else if (isset($_POST["mode"]))
	$mode = $_POST["mode"];
else
	$mode = "A";

if (isset($_GET["id"]))
	$txtmailid = $_GET["id"];
else if (isset($_POST["txtmailid"]))
	$txtmailid = $_POST["txtmailid"];
else
	$txtmailid = "0";

$disp_url = "mail_disp.php";
$edit_url = "mail_edit.php";

$valid_modes = array("A", "I", "E", "U", "D", 'L', "DELFILE", "DELPIC");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtname = '';

	$txtmailid = "0";
	$cmbtemplate = '';
	$txtheader = '';
	$txtname_id = '0';
	$txtsubject = "";
	$txtcontent = "";
	$txtfile = "";
	$txtdt = FormatDate(TODAY, "D");
	$chktemplate = 'Y';
	$rdtype = "D";
	//$rdstat = "D";
	$rdstat = "D";
	$txtmdats = '';
	$form_mode = "I";
} else if ($mode == 'L') {
	$list_id = (!empty($_GET['list_id'])) ? $_GET['list_id'] : 0;
	$q = "select * from list where iListID=$list_id";
	$r = sql_query($q, 'MAE.42');

	if (!sql_num_rows($r)) {
		$_SESSION[PROJ_SESSION_ID]->warning_info = "Invalid List Selected.";
		header("location:mail_edit.php");
		exit;
	}

	$o = sql_fetch_object($r);
	$l_type = $o->cType;
	$l_name = $o->vName;
	$l_desc = $o->vDesc;
	$l_flag = $o->cFlag;
	$l_feat = $o->cFeat;

	if ($l_type == 'L') {
		$dat_arr = array();

		$q = "select c.iClientID, c.vName, c.vEmail from list_dat as ld, lead as l, client as c where ld.iRefID=l.iLeadID and l.iClientID=c.iClientID and ld.iListID=$list_id";
		$r = sql_query($q, 'MAE.60');
		while (list($c_id, $c_name, $c_email) = sql_fetch_row($r))
			if (trim($c_email) != '')
				$dat_arr[$c_id] = array($c_id, $c_name, $c_email);

		if (count($dat_arr)) {
			$m_id = NextID("iMailID", "mail");
			$q = "insert into mail values ($m_id, '','', '$l_name', '', '', '" . TODAY . "', 'N', 'D', 'D')";
			$r = sql_query($q, 'MAE73');

			$q = "delete from mail_dat where iMailID=$m_id";
			$r = sql_query($q, 'MAE76');

			foreach ($dat_arr as $a) {
				list($x_id, $x_name, $x_email) = $a;
				$x_name = addslashes($x_name);

				$md_id = NextID("iMDatID", "mail_dat");
				$q = "insert into mail_dat values ($md_id, $m_id, '$x_id', '', '$x_name', '$x_email', 'D')";
				$r = sql_query($q, 'MAE.85');
			}
		}
	}

	header("location:mail_edit.php?mode=E&id=$m_id");
	exit;
} else if ($mode == 'I') {
	$txtmailid = NextID("iMailID", "mail");
	$cmbtemplate = $_POST["cmbtemplate"];
	$txtname_id = $_POST["txtname_id"];
	$txtsubject = $_POST["txtsubject"];
	$txtcontent = db_input2($_POST["txtcontent"]);
	$chktemplate = (isset($_POST['chktemplate'])) ? $_POST['chktemplate'] : 'N';
	$rdtype = 'D';//$_POST["rdtype"];
	$rdstat = 'D';//$_POST["rdstat"];

	$sub_arr = explode(",", $txtname_id);
	$sub_arr = array_filter($sub_arr);
	$txtcount = count($sub_arr);

	$q = "insert into mail values ($txtmailid,'$cmbtemplate','', '$txtsubject', '$txtcontent', '', '" . TODAY . "', '$chktemplate', '$rdtype', '$rdstat')";
	$r = sql_query($q, 'MAE45');
} else if ($mode == 'E') {
	$q = "select * from mail where iMailID=$txtmailid";
	$r = sql_query($q, 'MAE53');
	$o = mysqli_fetch_object($r);

	$txtsubject = $o->vSubject;
	$cmbtemplate = $o->iMailTemplateID;
	$txtcontent = $o->vContent;
	$txtfile = $o->vFile;
	$txtheader = $o->vHeaderBanner ?? '';
	$txtdt = FormatDate($o->dtDt, "D");
	$chktemplate = $o->cTemplate;
	$rdtype = $o->cType;
	$rdstat = $o->cStatus;
	$txtname_id = GetIDString("select iToID from mail_dat where iMailID = $txtmailid ");
	$arr = explode("0,", $txtname_id);
	foreach ($arr as $a)
		$txtname_id = $a;

	$txtname = GetIDString("select vName from client where iClientID in ($txtname_id) ");
	$arr2 = explode("0,", $txtname);
	foreach ($arr2 as $a2)
		$txtname = $a2;

	$txtmdats = ($rdstat != 'I') ? GetMailDatStr($txtmailid) : '';

	$form_mode = "U";
} else if ($mode == 'U') {
	//DFA($_POST);
	$txtsubject = $_POST["txtsubject"];
	$cmbtemplate = $_POST["cmbtemplate"];
	$txtcontent = db_input2($_POST["txtcontent"]);
	$chktemplate = (isset($_POST['chktemplate'])) ? $_POST['chktemplate'] : 'N';
	$rdtype = 'D';//$_POST["rdtype"];
	$rdstat = 'D';//$_POST["rdstat"];

	JustID($cmbtemplate);

	$q = "update mail set vSubject='$txtsubject', iMailTemplateID='$cmbtemplate', vHeaderBanner='$txtheader',vContent='$txtcontent', cTemplate='$chktemplate', cType='$rdtype', cStatus='$rdstat' where iMailID=$txtmailid";
	$r = sql_query($q, 'MAE75');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Mail Details Successfully Updated";
} elseif ($mode == "DELFILE") {
	$file_name = GetXFromYID('select vFile from mail where iMailID=' . $txtmailid);
	if (!empty($file_name) && StoreFileExist('MAIL_FILE', $file_name))
		StoreFileDelete('MAIL_FILE', $file_name);

	//DeleteFile($file_name, UPLOAD_MAIL_ATTACH);

	$q = "update mail set vFile='' where iMailID=$txtmailid";
	$r = sql_query($q, 'MAE84');

	header("location: mailer_edit.php?mode=E&id=$txtmailid");
	exit;
} elseif ($mode == "DELPIC") {
	$file_name = GetXFromYID('select vHeaderBanner from mail where iMailID=' . $txtmailid);
	if (!empty($file_name) && StoreFileExist('MAIL_HEADER_BANNER', $file_name))
		StoreFileDelete('MAIL_HEADER_BANNER', $file_name);
	//DeleteFile($file_name, UPLOAD_MAIL_ATTACH);

	$q = "update mail set vHeaderBanner='' where iMailID=$txtmailid";
	$r = sql_query($q, 'MAE84');

	header("location: mailer_edit.php?mode=E&id=$txtmailid");
	exit;
} elseif ($mode == "D") {
	$file_name = GetXFromYID('select vFile from mail where iMailID=' . $txtmailid);
	if (!empty($file_name) && StoreFileExist('MAIL_FILE', $file_name))
		StoreFileDelete('MAIL_FILE', $file_name);
	//DeleteFile($file_name, UPLOAD_MAIL_ATTACH);

	$file_name = GetXFromYID('select vHeaderBanner from mail where iMailID=' . $txtmailid);
	if (!empty($file_name) && StoreFileExist('MAIL_HEADER_BANNER', $file_name))
		StoreFileDelete('MAIL_HEADER_BANNER', $file_name);
	//DeleteFile($file_name, UPLOAD_MAIL_ATTACH);

	$q = "delete from mail_dat where iMailID=$txtmailid";
	$r = sql_query($q, 'MAE98');

	$q = "delete from mail where iMailID=$txtmailid";
	$r = sql_query($q, 'MAE98');

	header("location: mail_disp.php");
	exit;
}

if ($mode == "I" || $mode == "U") {
	$txtname_id = $_POST["txtname_id"];
	$mail_dat_id = NextID("iMDatID", "mail_dat");
	$mem_arr = array();
	$arr0 = explode(",", $txtname_id);
	foreach ($arr0 as $a) {
		if ($a === '')
			continue;

		list($ref_type) = explode("~", $a);
		$mem_arr[$ref_type] = $ref_type;
	}

	$id_str = implode(",", array_filter($mem_arr));

	$txtname_id = $_POST["txtname_id"];
	$mail_dat_id = NextID("iMDatID", "mail_dat");

	$cond = '1';
	$cond = 'iClientID in (' . $id_str . ')';

	$q = 'select iClientID, vName, vEmail from client where  ' . $cond . ' and cStatus="A" ';
	$r = sql_query($q, 'MAIL_E.128');
	while (list($x_id, $x_name, $x_email) = sql_fetch_row($r))
		$array_result[] = array($x_id, $x_name, $x_email);

	$q = "delete from mail_dat where iMailID=$txtmailid and cStatus in ('D', 'A', 'X')";
	$r = sql_query($q, 'MAIL_E.158');

	$md_arr = GetXArrFromYID("select vEmail from mail_dat where iMailID=$txtmailid");

	foreach ($array_result as $a) {
		list($x_id, $x_name, $x_email) = $a;
		$x_name = addslashes($x_name);

		$x_status = ($x_id) ? $rdstat : 'X';

		$mail_dat_id = NextID("iMDatID", "mail_dat");
		$q = "insert into mail_dat values ($mail_dat_id, '$txtmailid', '$x_id','', '$x_name', '$x_email', '$x_status')";
		$r = sql_query($q, 'MAIL_E.171');
	}

	if (is_uploaded_file($_FILES['txtfile']['tmp_name'])) {
		// if($mode=="U")	// if in update mode, delete the previous uploaded pic...
		// {
		// 	$file_name = GetXFromYID('select vFile from mail where iMailID='.$txtmailid);
		// 	DeleteFile($file_name, UPLOAD_MAIL_ATTACH);
		// }

		// $newname = NormalizeFilename($txtmailid . "_attach_" . $txtfile_name);
		// $dir = opendir(UPLOAD_MAIL_ATTACH);
		// copy($_FILES['txtfile']['tmp_name'], UPLOAD_MAIL_ATTACH. $newname); 
		// closedir($dir);


		$txtname = $_FILES['txtfile']['name'];
		$file_name = NormalizeFilename($txtmailid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['txtfile']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);

		$file = GetXFromYID("select vFile from mail where iMailID=$txtmailid");
		if (!empty($file) && StoreFileExist('MAIL_FILE', $file)) {
			StoreFileDelete('MAIL_FILE', $file);
			$q = "update mail set vFile='' where iMailID=$txtmailid";
			$r = sql_query($q, 'MAE201');

		}
		$file_name = $txtmailid . 'MAIL_FILE' . NOW3 . '.' . $extension;
		StoreFileUpload('MAIL_FILE', $file_name, $_FILES["txtfile"]["tmp_name"]);

		$q = "update mail set vFile='$file_name' where iMailID=$txtmailid";
		$r = sql_query($q, 'MAE203');

		// $q = "update mail set vFile='$newname' where iMailID=$txtmailid";
		// $r = sql_query($q, 'MAE203');
	}

	if (is_uploaded_file($_FILES['txtheader']['tmp_name'])) { //$uploaded_pic = $_FILES["txtheader"]["name"];
		// if($mode=="U")	// if in update mode, delete the previous uploaded pic...
		// {
		// 	$file_name = GetXFromYID('select vHeaderBanner from mail where iMailID='.$txtmailid);
		// 	DeleteFile($file_name, UPLOAD_MAIL_ATTACH);
		// }

		// $newname = NormalizeFilename($txtmailid . "_header_" . $uploaded_pic);
		// $dir = opendir(UPLOAD_MAIL_ATTACH);
		// copy($_FILES['txtheader']['tmp_name'], UPLOAD_MAIL_ATTACH. $newname); 
		// closedir($dir);

		// $q = "update mail set vHeaderBanner='$newname' where iMailID=$txtmailid";
		// $r = sql_query($q, 'MAE203');


		$txtname = $_FILES['txtheader']['name'];
		$file_name = NormalizeFilename($txtmailid . '_' . $txtname);
		$tmp_name = 'tmp_' . $file_name;
		$size = $_FILES['txtheader']['size'];
		$extension = substr($file_name, strrpos($file_name, '.') + 1);

		$file = GetXFromYID("select vHeaderBanner from mail where iMailID=$txtmailid");
		if (!empty($file) && StoreFileExist('MAIL_HEADER_BANNER', $file)) {
			StoreFileDelete('MAIL_HEADER_BANNER', $file);
			$q = "update mail set vHeaderBanner='' where iMailID=$txtmailid";
			$r = sql_query($q, 'MAE204');

		}
		$file_name = $txtmailid . 'MAIL_HEADER_BANNER' . NOW3 . '.' . $extension;
		StoreFileUpload('MAIL_HEADER_BANNER', $file_name, $_FILES["txtheader"]["tmp_name"]);

		$q = "update mail set vHeaderBanner='$file_name' where iMailID=$txtmailid";
		$r = sql_query($q, 'MAE205');
	}

	header("location: mail_edit.php?mode=E&id=$txtmailid");
	exit;
}

$is_complete = ($rdstat == 'I') ? true : false;

include_once("load.header.php"); ?>
<!-- <script language="javascript" type="text/javascript" src="../tinymce/jscripts/tiny_mce/tiny_mce.js"></script>
<script language="javascript" type="text/javascript">
	tinyMCE.init({
		mode : "exact",
		remove_script_host : false,
		relative_urls : false,
		theme : "advanced",
		elements : "txtcontent",
		plugins : "table,advimage,advlink,insertdatetime,contextmenu,paste",
		theme_advanced_buttons1_add : "fontselect,fontsizeselect",
		theme_advanced_buttons2_add : "separator,insertdate,inserttime,separator,forecolor,backcolor",
		theme_advanced_buttons2_add_before: "cut,copy,paste,pastetext,pasteword,separator",
		theme_advanced_buttons3_add_before : "tablecontrols,separator",
		theme_advanced_toolbar_location : "top",
		theme_advanced_toolbar_align : "left",
		theme_advanced_statusbar_location : "bottom",
		//content_css : "example_word.css",
		content_css : "../css/editor.css",
		plugi2n_insertdate_dateFormat : "%Y-%m-%d",
		plugi2n_insertdate_timeFormat : "%H:%M:%S",
		file_browser_callback : "fileBrowserCallBack",
		paste_use_dialog : false,
		theme_advanced_resizing : true,
		theme_advanced_resize_horizontal : false,
		theme_advanced_link_targets : "_something=My somthing;_something2=My somthing2;_something3=My somthing3;",
		paste_auto_cleanup_on_paste : true,
		paste_convert_headers_to_strong : false,
		paste_strip_class_attributes : "none",
		paste_remove_spans : false,
		paste_remove_styles : true,
		paste_remove_styles_if_webkit: false,
		extended_valid_elements : "td[style|bgcolor|colspan|align|valign]"
	});

	function fileBrowserCallBack(field_name, url, type, win) {
		// This is where you insert your custom filebrowser logic
		//alert("Filebrowser callback: field_name: " + field_name + ", url: " + url + ", type: " + type);
		// Insert new URL, this would normaly be done in a popup
		//win.document.forms[0].elements[field_name].value = "someurl.htm";
	}
</script>
page start-->
<link rel="stylesheet" href="assets/css/token-input-facebook.css" type="text/css" />
<div class="row mt">
	<script type="text/javascript">
		function Validate(frm) {
			var err = 0;
			var err_str = "";
			var err_arr = new Array();
			var err_lbl_disp = 'none';
			var ret_val = true;

			if (str_trim(frm.cmbtemplate.value) == '0') {
				alert("Please Select The Template.");
				frm.txtname.focus();
				return false;
			}
		}
	</script>
	<div class="col-sm-12">
		<section class="panel">
			<div class="panel-body minimal">
				<div class="col-sm-12">
					<section class="panel">
						<?php
						if (!$is_complete) {
							?>
							<form name="frm" id="frm" enctype="multipart/form-data" action="<?php echo $edit_url; ?>"
								method="post" onSubmit="return Validate(this);">
								<input type="hidden" name="add_mode" value="N" />
								<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
								<input type="hidden" name="txtmailid" id="txtmailid" value="<?php echo $txtmailid; ?>" />
								<input type="hidden" name="txtmdats" id="txtmdats" value="<?php echo $txtmdats; ?>" />
								<input type="hidden" name="txtname_id" id="txtname_id"
									value="<?php //echo $txtname_id ?>" />
								<?php
						}
						?>
							<div class="panel-body">
								<div class="compose-mail">
									<div class="form-group">
										<label for="to" class="">To:</label>
										<?php
										if (!$is_complete) {
											?>
											<input type="text" name="txtname" id="txtname" class="form-control"
												value="<?php echo $txtname; ?>" opt_id="txtname_id"
												opt_auto_src="auto_client">
											<?php
										} else {
											echo GetMailDatStr($txtmailid, 'B');
										}
										?>
										<!--<div class="compose-options"> <a onClick="$(this).hide(); $('#cc').parent().removeClass('hidden'); $('#cc').focus();" href="javascript:;">Cc</a> <a onClick="$(this).hide(); $('#bcc').parent().removeClass('hidden'); $('#bcc').focus();" href="javascript:;">Bcc</a> </div>-->
									</div>
									<div class="form-group">
										<label for="subject" class="">Subject:</label>
										<?php
										if (!$is_complete) {
											?>
											<input type="text" name="txtsubject" id="txtsubject"
												value="<?php echo $txtsubject; ?>" class="form-control" />
											<?php
										} else
											echo $txtsubject;
										?>
									</div>
									<div class="form-group">
										<label for="cmbtemplate" class="">Template:</label>
										<?php
										if (!$is_complete) {
											?>
											<?php echo FillData($cmbtemplate, 'cmbtemplate', 'COMBO2', '', 'iMailTemplateID, vTitle', 'mail_template', 'N', ' vTitle'); ?>
											<?php
										} else
											echo $txtsubject;
										?>
									</div>
									<!-- <div class="form-group" style="display:none;">
										<label for="subject" class="">Header Pic</label>
										<input type="file" name="txtheader" id="txtheader" class="form-control" />
										<?php
										//if(IsExistFile($txtheader, UPLOAD_MAIL_ATTACH))
										// if (!empty($txtheader) && StoreFileExist('MAIL_HEADER_BANNER', $txtheader)) {
										// 	$file_url = StoreFilePath('MAIL_HEADER_BANNER', $txtheader)[0];
										?>
											<a id="thumb" href="<?php //echo $file_url . $txtheader; ?>" class="highslide"
												onClick="return hs.expand(this, {captionId: 'caption'})">View</a>&nbsp;&nbsp;<span
												class="highslide-caption" id="caption1"><a href="#"
													onClick="ConfirmDelete('Picture', 'mailer_edit.php?mode=DELPIC&id=<?php //echo $txtmailid; ?>'); return false;">Delete</a></span>
											<?php
											//}
											?>
									</div> -->
									<div class="form-group hidden">
										<label for="subject" class="">Header Pic</label>
										<input type="file" name="txtheader" id="txtheader" class="form-control" />
										<?php
										if (!empty($txtheader) && StoreFileExist('MAIL_HEADER_BANNER', $txtheader)) {
											$file_url = StoreFilePath('MAIL_HEADER_BANNER', $txtheader)[0];
											?>
											<a id="thumb" href="<?php echo $file_url; ?>" class="highslide"
												onClick="return hs.expand(this, {captionId: 'caption'})">View</a>
											&nbsp;&nbsp;
											<span class="highslide-caption" id="caption1">
												<a href="#"
													onClick="ConfirmDelete('Picture', 'mailer_edit.php?mode=DELPIC&id=<?php echo $txtmailid; ?>'); return false;">Delete</a>
											</span>
											<?php
										}
										?>
									</div>

									<div class="compose-editor">
										<?php
										if (!$is_complete) {
											?>
											<textarea name="txtcontent" id="txtcontent" class="wysihtml5 form-control"
												rows="9"><?php echo $txtcontent; ?></textarea>
											<?php
										} else
											echo $txtcontent . '&nbsp;';
										?>
										<!--   <input type="file" class="default">-->
									</div>
									<?php
									if (false && !$is_complete) {
										?>
										<div class="form-group">
											<label for="subject" class="">Content Pic</label>
											<!--<input type="button" name="btn_upload" value="Upload Pics" class="box" onClick="UploadContentPics('mailer');">-->
											<button class="btn btn-theme btn-sm"><i class="fa fa-check"
													onClick="UploadContentPics('mailer');"></i> Upload Pics</button>
										</div>
										<?php
									}
									?>
									<?php
									if (!$is_complete) {
										?>
										<div class="form-group ">
											<label for="subject" class="col-sm-4">Attached File</label>
											<input type="file" name="txtfile" id="txtfile" />
										</div>
										<?php
									}

									if (false) //  && IsExistFile($txtfile, UPLOAD_MAIL_ATTACH)
									{
										?>
										<a href="#"
											onclick="OpenPopup('<?php echo PATH_MAIL_ATTACH . $txtfile; ?>'); return false;">view</a>
										<a href="#"
											onclick="ConfirmDelete('Mail Attachement', 'mailer_edit.php?mode=DELFILE&id=<?php echo $txtmailid; ?>');">delete</a>
										<?php
									}
									?>
								</div>
							</div>
							<div class="compose-btn">
								<input type="button" class="btn btn-theme01" onClick="GoToPage('mail_disp.php');"
									value="Back">
								<?php
								if (!$is_complete) {
									?>
									<button type="submit" class="btn btn-theme btn-sm"> Save</button>
									<?php
									if ($form_mode == 'U' && $txtmailid) {
										?>
										<button type="button" onclick="send();" class="btn btn-sm btn-theme03"><i
												class="fa fa-check"></i> Send</button>
										<input type="button" class="btn btn-danger  btn-sm"
											onClick="ConfirmDelete('Mail', '<?php echo $edit_url . '?mode=D&id=' . $txtmailid; ?>');"
											value="Delete">
										<?php
									}
								}
								?>
								<!--<button class="btn btn-sm">Draft</button>-->
							</div>
							<?php
							if (!$is_complete) {
								?>
							</form>
							<?php
							}
							?>
					</section>
				</div>
			</div>
		</section>
	</div>
</div>
</section>
</div>
<?php include_once("load.footer.php"); ?>
<link href="assets/js/bootstrap-wysihtml5/bootstrap-wysihtml5.css" rel="stylesheet" />
<script type="text/javascript" src="assets/js/jquery.tokeninput.js"></script>
<script type="text/javascript" src="assets/js/bootstrap-wysihtml5/wysihtml5-0.3.0.js"></script>
<script type="text/javascript" src="assets/js/bootstrap-wysihtml5/bootstrap-wysihtml5.js"></script>
<script type="text/javascript">
	//wysihtml5 start

	$('.wysihtml5').wysihtml5();

	//wysihtml5 end
</script>
<script type="text/javascript">
	function send() {
		Validate(frm);
		var mail_id = document.getElementById('txtmailid').value;
		jQuery.get("send_mailgun.php", { id: mail_id, rand: parseInt(Math.random() * 99999999) }, function (results) {
			//alert(results);

			if (results == 1)
				jQuery(document.getElementById('txtcode')).addClass('btn-danger').switchClass('btn-danger', '', 5000);
			else if (results == 2)
				jQuery(document.getElementById('txtcode')).addClass('btn-success').switchClass('btn-success', '', 5000);
		});
	}




</script>

<?php
if (!$is_complete) {
	?>
	<script type="text/javascript">
		jQuery(document).ready(function () {
			jQuery("#txtname").tokenInput("auto_client2.php?", {
				theme: "facebook",
				propertyToSearch2: "email",
				onAdd: function (item) {
					var sid_str = jQuery("#txtname_id").val();
					jQuery("#txtname_id").val(sid_str + ',' + item.id);
				},
				onDelete: function (item) {
					var sid_str = jQuery("#txtname_id").val();
					var arr = sid_str.split(",");
					arr.splice(arr.indexOf(item.id), 1);//alert(arr)
					jQuery("#txtname_id").val(arr);
				},
				resultsFormatter: function (item) { return "<li>" + item[this.propertyToSearch] + " " + item[this.propertyToSearch2] + "</li>" }
			}).error(function (errores) { alert(errores.responseText); });

			InitSubscribers();
		});

		function addSubscriber(c_id, c_name) {
			// alert(c_id); alert(c_name);
			jQuery("#txtname").tokenInput("add", { id: c_id, name: c_name });
		}

		function InitSubscribers() {
			var mdats = document.getElementById('txtmdats').value;

			if (mdats != '') {
				var arr = mdats.split(',');

				var len = arr.length;

				for (var i = 0; i < len; i++) {
					var x = arr[i].split('|');
					var _key = x[0];
					var _name = x[1];

					addSubscriber(_key, _name);
				}
			}
		}
	</script>
	<?php
}
function GetMailDatStr($mail_id, $mode = 'A')
{
	$invalid_arr = $invalid_arrx = array();
	$invalid_str = $str = '';

	// Checking for All Individuals/ Institutions/ Researchers/ Grantees...
	$q = "select iToID, vName from mail_dat where iMailID=$mail_id and cStatus='X' and iToID=0 order by  vName";
	$r = sql_query($q, 'MAIL_E.449');
	while (list($x_id, $x_type, $x_name) = sql_fetch_row($r)) {
		if ($mode == 'B')
			$str .= ', ' . $x_name;
		else
			$str .= ',' . $x_id . '|' . $x_name;
		$invalid_arr[] = $x_type;
	}	// */

	// Checking for All Individuals/ Institutions/ Researchers/ Grantees For A Country...


	$q_str = '';
	if (count($invalid_arr))
		$q_str .= " and cToType not in ('" . implode("','", $invalid_arr) . "')";
	if (count($invalid_arrx))
		$q_str .= " and NOT (" . implode(" OR ", $invalid_arrx) . ")";
	// all individually selected recipients...
	$q = "select iToID, vName from mail_dat where iMailID=$mail_id $q_str order by cToType, vName";
	$r = sql_query($q, 'MAIL_E.662');
	while (list($x_id, $x_name) = sql_fetch_row($r)) {
		if ($mode == 'B')
			$str .= ', ' . $x_name;
		else
			$str .= ',' . $x_id . '|' . $x_name;
	}

	if ($str != '')
		$str = substr($str, 1);

	return $str;
}

function GetRecipientDetails($mdat_arr, $type, $title)
{
	$str = '<strong>' . $title . ': </strong> ';

	if (isset($mdat_arr[$type])) {

		$strx = '';
		if (isset($mdat_arr[$type]['I']))
			$strx .= ', ' . $mdat_arr[$type]['I'] . ' sent';
		if (isset($mdat_arr[$type]['A']))
			$strx .= ', ' . $mdat_arr[$type]['A'] . ' queued';
		if (isset($mdat_arr[$type]['D']))
			$strx .= ', ' . $mdat_arr[$type]['D'] . ' draft';
		if (isset($mdat_arr[$type]['X']))
			$strx .= ', ' . $mdat_arr[$type]['X'] . ' bounced';

		$str .= array_sum($mdat_arr[$type]) . ' (<em>' . substr($strx, 2) . '</em>)';
	} else
		$str .= 'n/a';

	return $str;
}
function GetMailStatusStr($status)
{
	$str = "";

	if ($status == "D")
		$str = "<span style='color: #cc0000;'>Draft</span>"; // still in creation
	elseif ($status == "A")
		$str = "<span style='color: #ff9f39;'>Queued</span>"; // created... now pending dispatch
	elseif ($status == "I")
		$str = "<span style='color: #0c0;'>Dispatched</span>";

	return $str;
}
/* function db_input2($string)
{
	//$string = trim($string);
	//return htmlspecialchars($string, ENT_QUOTES);
	$string = (!MAGIC_QUOTES)? addslashes($string): $string; //stripslashes($string);	
	return $string;
} */
function send_mailgun($email, $content, $sub)
{
	$config = array();
	$config['api_key'] = "YOUR_MAILGUN_API_KEY";
	$config['api_url'] = "https://api.mailgun.net/v3/sandboxe6229ce2292f4ef6b22bc612f303f55b.mailgun.org/messages";

	$message = array();
	$message['from'] = "PMG Goa <mailgun@sandboxe6229ce2292f4ef6b22bc612f303f55b.mailgun.org>";
	$message['to'] = $email;
	$message['h:Reply-To'] = "";
	$message['subject'] = $sub;
	$message['html'] = $content;// file_get_contents("http://www.domain.com/email/html");
	$message['o:tracking-opens'] = true;


	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $config['api_url']);
	curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
	curl_setopt($ch, CURLOPT_USERPWD, "api:{$config['api_key']}");
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $message);

	$result = curl_exec($ch);

	curl_close($ch);

	return $result;

}

?>