<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Location';

if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtlocid = $_GET["id"];
else if(isset($_POST["txtlocid"])) $txtlocid = $_POST["txtlocid"];
else $mode = "A";

$disp_url = "gen_location_disp.php";
$edit_url = "gen_location_edit.php";

$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtlocid = '0';
	$txtname = '';

	$cmbparentid = '0';
	$rdstatus = 'A';

	$form_mode = "I";
}
else if($mode == 'I')
{
	$txtlocid = NextID("iLocID", "gen_location");
	$txtname = db_input($_POST["txtname"]);
	$cmbparentid = db_input($_POST["cmbparentid"]);
	$rdstatus = db_input($_POST["rdstatus"]);
	
	list($ancestorid, $level) = GetLocTreeDetails($cmbparentid, $txtlocid);
	
	$q = "insert into gen_location values($txtlocid, '$txtname',  $cmbparentid, $ancestorid, $level,$txtlocid, '$rdstatus')";
	$r = sql_query($q, 'GL_E.40');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Location Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from gen_location where iLocID=$txtlocid";
	$r = sql_query($q, 'GL_E.43');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtname = db_output2($o->vName);
	$cmbparentid = db_output2($o->iParentID);
	$rdstatus = $o->cStatus;

	$form_mode = "U";
}
else if($mode == 'U')
{
	$txtlocid = $_POST["txtlocid"];
	$txtname = db_input($_POST["txtname"]);
	$cmbparentid = db_input($_POST["cmbparentid"]);
	$rdstatus = db_input($_POST["rdstatus"]);

	list($ancestorid, $level) = GetLocTreeDetails($cmbparentid, $txtlocid);

	$q = "update gen_location set vName='$txtname', iParentID=$cmbparentid, iAncestorID=$ancestorid, iLevel=$level, cStatus='$rdstatus' where iLocID=$txtlocid";
	$r = sql_query($q, 'GL_E.64');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Location Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	
	$chk = GetXFromYID("select count(*) from gen_location where iParentID=$txtlocid");
	if(!$chk)
	{
		$q = "delete from gen_location where iLocID=$txtlocid";
		$r = sql_query($q, 'GL_E.78');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Location Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtlocid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->error_info = "Location Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtuserid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
	
	// update ancestor_id for all sub-locations...
	$arr = array();
	$arr = GetLocationArr("0", $txtlocid, $arr, '3');
	
	if(count($arr))
	{
		$q = "update gen_location set iAncestorID=$ancestorid where iLocID in (".implode(',', $arr).")";
		$r = sql_query($q, 'GL_E.110');
	}
	
	SortLocationStruct();
		
	if($add=="Y") $loc_str = $edit_url;
	else if($mode=="I") $loc_str = $disp_url;
	else $loc_str = $edit_url."?mode=E&id=$txtlocid";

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
                <input type="hidden" name="txtlocid" value="<?php echo $txtlocid; ?>">
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Parent :</label>
                  <div class="col-lg-10"> <?php echo FillTreeData($cmbparentid, 'cmbparentid', 'COMBO2', '0', 'iLocID, vName', 'gen_location', 'N'); ?> </div>
                </div>
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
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
                    <button class="btn btn-theme04" onClick="ConfirmDelete('Location', '<?php echo $edit_url.'?mode=D&id='.$txtlocid; ?>');" type="button">Delete</button>
                  </div>
                </div>
              </form>
            </div>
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

	if(!empty($parent_id))
	{
		$q = "select iAncestorID, iLevel from gen_location where iLocID=$parent_id";
		$r = sql_query($q, 'GL_E.250');
		if(sql_num_rows($r))
		{
			list($ancestorid, $level) = sql_fetch_row($r);
			
			if(empty($ancestorid)) $ancestorid = $loc_id;
			$level++;
		}
	}

	return array($ancestorid, $level);
}

function SortLocationStruct()
{
	$arr = array();
	$arr = GetLocationArr(-1, "0", $arr);
	
	$i=0;
	foreach($arr as $id=>$a)
	{		
		$level = $a['level'];
		
		$q = "update gen_location set iRank=".(++$i).", iLevel=$level where iLocID=$id;";
		$r = sql_query($q, 'GL_E.272');
	}
}
?>
