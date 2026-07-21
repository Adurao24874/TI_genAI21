<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'SOPs';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtsopid = $_GET["id"];
else if(isset($_POST["txtsopid"])) $txtsopid = $_POST["txtsopid"];
else $mode = "A";

$disp_url = "sop_disp.php";
$edit_url = "sop_edit.php";

$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtsopid = '0';
	$txtname = '';
	$txtdesc = '';
	$txtdtinit = NOW;
	$txtuid_init = $sess_user_id;
	$txtdtedit = NOW;
	$txtuid_edit = $sess_user_id;
	$rdstatus = 'A';

	$form_mode = "I";
	$code_flag = '0';
}
else if($mode == 'I')
{
	$txtsopid = NextID("iSOPID", "sop");
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$txtdtinit = NOW;
	$txtuid_init = $sess_user_id;
	$txtdtedit = NOW;
	$txtuid_edit = $sess_user_id;
	$txtrank = $txtsopid;
	$rdstatus = db_input( $_POST["rdstatus"]);
	
	$err_arr[] = MustString($txtname);
	
	$q = "insert into sop values($txtsopid, '$txtname', '$txtdesc', '$txtdtinit', '$txtuid_init', '$txtdtedit', '$txtuid_edit', '$txtrank', '$rdstatus')";
	$r = sql_query($q, 'SOP_E.60');
	$_SESSION[PROJ_SESSION_ID]->success_info = "SOP Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from sop where iSOPID=$txtsopid";
	$r = sql_query($q, 'SOP_E.55');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtname = db_output($o->vName);
	$txtdesc = db_output($o->vDesc);
	$txtdtinit = $o->dtInit;
	$txtuid_init = $o->iUID_init;
	$txtdtedit = $o->dtEdit;
	$txtuid_edit = $o->iUID_edit;
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$code_flag = '1';
}
else if($mode == 'U')
{
	$txtname = db_input($_POST["txtname"]);
	$txtdesc = db_input($_POST["txtdesc"]);
	$txtdtedit = NOW;
	$txtuid_edit = $sess_user_id;
	$rdstatus = db_input( $_POST["rdstatus"]);
	
	$err_arr[] = MustString($txtname);

	$q = "update sop set vName='$txtname', vDesc='$txtdesc', dtEdit='$txtdtedit', iUID_edit=$txtuid_edit, cStatus='$rdstatus' where iSOPID=$txtsopid";
	$r = sql_query($q, 'SOP_E.81');
	$_SESSION[PROJ_SESSION_ID]->success_info = "SOP Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	// $chk_arr['Property'] = GetXFromYID("select count(*) from property where iSOPID=$txtsopid");
	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if(!$chk)
	{
		$q = "delete from sop_dat where iSOPID=$txtsopid";
		$r = sql_query($q, 'SOP_E.118');

		$q = "delete from sop where iSOPID=$txtsopid";
		$r = sql_query($q, 'SOP_E.118');
		$_SESSION[PROJ_SESSION_ID]->success_info = "SOP Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtsopid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "SOP Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtsopid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;

	$q = "delete from sop_dat where iSOPID=$txtsopid";
	$r = sql_query($q, 'SOP_E.117');

	$txtdatcount = $_POST['txtdatcount'];
	
	if($txtdatcount)
	{
		$q_str = '';
		
		for($i=0; $i <= $txtdatcount; $i++)
		{	
			if(empty($_POST['txtdatname_'.$i]) || trim($_POST['txtdatname_'.$i])=='') continue; // 
			
			$dat_name = $_POST['txtdatname_'.$i];
			$dat_offset = $_POST['txtdatoffset_'.$i];
			$q_str .= ", ($txtsopid, '$dat_name', $dat_offset, ".($i+1).", 'A')";
		}
		
		if($q_str!='')
		{
			$q = "insert into sop_dat values ".substr($q_str, 1);
			$r = sql_query($q, 'SOP_E.136');
		}
	}
	
	header("location:".$edit_url."?mode=E&id=$txtsopid");
	exit;
}

$dat_arr = array();

if($mode=='E')
{
	$q = "select * from sop_dat where iSOPID=$txtsopid order by iRank";
	$r = sql_query($q, 'SOP_E.129');
	$dat_arr = sql_get_data($r);
}
$dat_count = count($dat_arr);
?>
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?></h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12">
          <!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
          <div class="form-panel">
            <div class="form">
              <form name="frm_list" id="frm_list" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post">
                <!--  onSubmit="return Validate(this);" -->
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txtsopid" id="txtsopid" value="<?php echo $txtsopid; ?>" />
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-1 lbl_txt">Name :</label>
                  <div class="col-lg-7">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
                  </div>
                  <div class="col-lg-4"><strong>Created By:</strong> <?php echo $USER_ARR[$txtuid_init]['text'] . ' ('.FormatDateForIMS($txtdtinit).')'; ?>, <strong>Edited By:</strong> <?php echo $USER_ARR[$txtuid_edit]['text'] . ' ('.FormatDateForIMS($txtdtedit).')'; ?></div>
                </div>
                <div class="form-group">
                  <label for="txtdesc" class="control-label col-lg-1 lbl_txt">Details :</label>
                  <div class="col-lg-7">
                    <textarea name="txtdesc" class="form-control" id="txtdesc"><?php echo $txtdesc; ?></textarea>
                  </div>
                  <label for="rdstatus_a" class="control-label col-lg-1 lbl_txt">Status :</label>
                  <div class="col-lg-3"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
                </div>
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <?php
if($form_mode=='U')
{
?>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('List', '<?php echo $edit_url.'?mode=D&id='.$txtsopid; ?>');" type="button">Delete</button>
                    <?php
}
?>
                  </div>
                </div>
                <div class="form-group">
                  <div class="col-lg-12">
                    <table class="table table-striped table-hover" id="tbl_dat">
                      <thead>
                        <tr>
                          <th width="3%">#</th>
                          <th><?php echo $dat_count; ?> records <span class="btn btn-xs btn-info" onClick="AddRow();"><i class="fa fa-plus"></i></span></th>
                          <th width="10%">Offset</th>
                          <th width="5%">Options</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
if($dat_count)
{
	foreach($dat_arr as $i=>$o)
	{
		$x_name = $o->vName;
		$x_offset = $o->iOffset;
		$txtdatname = 'txtdatname_'.$i;
		$txtdatoffset = 'txtdatoffset_'.$i;
?>
                        <tr id="tr_<?php echo $i; ?>">
                          <td align="right"><?php echo ($i+1); ?>.</td>
                          <td><input type="text" name="<?php echo $txtdatname; ?>" id="<?php echo $txtdatname; ?>" value="<?php echo $x_name; ?>" class="form-control" /></td>
                          <td><input type="number" name="<?php echo $txtdatoffset; ?>" id="<?php echo $txtdatoffset; ?>" value="<?php echo $x_offset; ?>" class="form-control txtnum" /></td>
                          <td align="center"><!-- span id="btnadd_<?php echo $i; ?>" onclick="AddRow();" class="btn btn-sm btn-info" style="display:none;"><i class="fa fa-plus"></i></span --> <span onclick="RmvRow(<?php echo $i; ?>);" id="btnrmv_<?php echo $i; ?>" class="btn btn-sm btn-danger"><i class="fa fa-times"></i></span></td>
                        </tr>
                        <?php
	}
}
else
{
		$x_name = '';
		$txtdatname = 'txtdatname_0';
?>
                        <tr id="tr_0">
                          <td align="right">1.</td>
                          <td><input type="text" name="<?php echo $txtdatname; ?>" id="<?php echo $txtdatname; ?>" value="<?php echo $x_name; ?>" class="form-control" /></td>
                          <td align="center"><span id="btnrmv_0" onclick="RmvRow(0);" class="btn btn-sm btn-danger" style="display:none;"><i class="fa fa-times"></i></span></td>
                        </tr>
                        <?php
}
?>
                      </tbody>
                    </table>
                    <input type="hidden" name="txtdatcount" id="txtdatcount" value="<?php echo $dat_count; ?>" />
                  </div>
                </div>
              </form>
            </div>
          </div>
          <!-- /form-panel -->
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript">
function AddRow()
{		
	var TABLE = document.getElementById("tbl_dat");

	var _i = parseInt(document.getElementById('txtdatcount').value);
	var i = _i+1;
	
	document.getElementById('txtdatcount').value=i;
	
	var TXT_ROW = TABLE.insertRow(TABLE.rows.length);
	TXT_ROW.id = 'tr_'+i;
	
	TXT_CELL = TXT_ROW.insertCell(0);
	TXT_CELL.align = 'right';
	TXT_CELL.innerHTML = i;
	
	TXT_CELL = TXT_ROW.insertCell(1);
	TXT_CELL.align = 'center';
	TXT_CELL.innerHTML = '<input type="text" name="txtdatname_'+i+'" id="txtdatname_'+i+'" value="" class="form-control" />';
	
	TXT_CELL = TXT_ROW.insertCell(2);
	TXT_CELL.align = 'center';
	TXT_CELL.innerHTML = '<input type="number" name="txtdatoffset_'+i+'" id="txtdatoffset_'+i+'" value="1" class="form-control txtnum" />';
	
	TXT_CELL = TXT_ROW.insertCell(3);
	TXT_CELL.align = 'center';
	TXT_CELL.innerHTML = '<span onclick="RmvRow('+i+');" id="btnrmv_'+i+'" class="btn btn-sm btn-danger" style="display:none;"><i class="fa fa-times"></i></span>';
	// <span onclick="AddRow();" id="btnadd_'+i+'" class="btn btn-sm btn-info"><i class="fa fa-plus"></i></span>
	
	document.getElementById('btnrmv_'+_i).style.display = '';
//	document.getElementById('btnadd_'+_i).style.display = 'none';
	document.getElementById('txtdatname_'+i).focus();
}

function RmvRow(i)
{
	RemoveRow('tr_'+i);
}
</script>
