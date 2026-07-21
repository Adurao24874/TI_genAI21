<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Visit Feedback';

if(!empty($_GET['property_id'])) $txtpropertyid = $_GET['property_id'];
else if(!empty($_POST['txtpropertyid'])) $txtpropertyid = $_POST['txtpropertyid'];
else $txtpropertyid = 0;

if(!empty($_GET['lead_id'])) $txtleadid = $_GET['lead_id'];
else if(!empty($_POST['txtleadid'])) $txtleadid = $_POST['txtleadid'];
else $txtleadid = 0;

if(!empty($_GET['mode'])) $mode = $_GET['mode'];
else if(!empty($_POST['mode'])) $mode = $_POST['mode'];
else $mode = 'E';

JustID($txtpropertyid);
JustID($txtleadid);

if(empty($txtpropertyid) || empty($txtleadid))
{
	echo INVALID_PARAMETER;
	exit;
}

$valid_modes = array("E", "U");
$mode = EnsureValidMode($mode, $valid_modes, "A");

if($mode == 'E')
{
	$q = "select * from lead_property where iLeadID=$txtleadid and iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'LEAD_PN.34');
	
	if(!sql_num_rows($r))
	{
		echo INVALID_PARAMETER;
		exit;
	}
	
	$o = sql_fetch_object($r);
	$txtclientid = $o->iClientID;
	$txtuid_list = $o->iUID_list;
	$txtdtlist = $o->dtList;
	$cmbuid_visit = $o->iUID_visit;
	$txtdvisit = ConvertFromYMDToDMY($o->dVisit);
	$rdreaction = db_output($o->cReaction);
	$txtnotes = db_output($o->vNotes);
}
else if($mode == 'U')
{
	$cmbuid_visit = db_input($_POST['cmbuid_visit']);
	$txtdvisit = ConvertFromDMYToYMD($_POST['txtdvisit']);
	$rdreaction = db_input($_POST['rdreaction']);
	$txtnotes = db_input($_POST['txtnotes']);
	
	$q = "update lead_property set iUID_visit=$cmbuid_visit, dVisit='$txtdvisit', cReaction='$rdreaction', vNotes='$txtnotes' where iLeadID=$txtleadid and iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'LEAD_PN.60');
	
	$q = "update lead_dat set cReaction='$rdreaction', vDesc='$txtnotes' where iLeadID=$txtleadid and iPropertyID=$txtpropertyid";
	$r = sql_query($q, 'LEAD_PN.61');
	
	$q = "update leads, lead_property set lead_property.iClientID=leads.iClientID where leads.iLeadID=lead_property.iLeadID and leads.iLeadID=$txtleadid";
	$r = sql_query($q, 'LEAD_PN.63');
?>
<script type="text/javascript">
parent.ReloadFeedback(<?php echo $txtleadid; ?>, <?php echo $txtpropertyid; ?>);
parent.jQuery.fn.colorbox.close();
</script>
<?php
	exit;
}
else
{
		echo INVALID_PARAMETER;
		exit;
}
?>
<?php include_once("load.header.php"); ?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.': #'.$txtleadid.', <em>'.GetXFromYID("select vName from client where iClientID=$txtclientid").'</em>'; ?> </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
          <div class="form-panel">
            <div class="form">
              <form name="frm" id="frm" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="lead_property_notes.php" method="post"> <!--  onSubmit="return Validate(this);" -->
              <input type="hidden" name="txtleadid" value="<?php echo $txtleadid; ?>" />
              <input type="hidden" name="txtpropertyid" value="<?php echo $txtpropertyid; ?>" />
              <input type="hidden" name="mode" id="mode" value="U" />
			  <div class="form-group">
                <label for="rdreaction_a" class="control-label col-sm-2 lbl_txt">Feedback :</label>
                <div class="col-sm-3"> <?php echo FillRadios($rdreaction, 'rdreaction', $REACTION_ARR, '', 'B'); ?> </div>
                <label class="control-label col-sm-2 lbl_txt">Listed by :</label>
                <label class="control-label col-sm-4"><?php echo $USER_ARR[$txtuid_list]['text']; ?> on <?php echo FormatDateForIMS($txtdtlist); ?></label>
              </div>
			  <div class="form-group">
                <label for="txtdvisit" class="control-label col-sm-2 lbl_txt">Visit Details :</label>
                <div class="col-sm-3">
				<div class="input-group">
                      <input id="txtdvisit" class="datepicker form-control"  value="<?php echo $txtdvisit; ?>" name="txtdvisit" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                      <div class="input-group-btn">
                        <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdvisit"><i class="fa fa-remove"></i></button>
                      </div>
                    </div>
                </div>
                <label for="cmbuid_visit" class="control-label col-sm-2 lbl_txt">Accompanied By :</label>
                <div class="col-sm-2"><?php echo FillCombo($cmbuid_visit, 'cmbuid_visit', 'COMBO2', 'Y', $USER_ARR); ?>
                </div>
              </div>
			  <div class="form-group">
                <label for="txtnotes" class="control-label col-sm-2 lbl_txt">Notes :</label>
                <div class="col-sm-10">
				<textarea name="txtnotes" class="form-control" id="txtnotes"><?php echo $txtnotes; ?></textarea>
                </div>
              </div>
              
              <div class="form-group">
                <div class="col-sm-2">
                  <button style="display:none;" class="btn btn-theme01" type="button" onClick="GoToPage('<?php // echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                </div>
                <div class="col-sm-10">
                  <button class="btn btn-theme" type="submit">Save</button>
                  <button style="display:none;" class="btn btn-theme04" onClick="ConfirmDelete('View', '<?php // echo $edit_url.'?mode=D&id='.$txtviewid; ?>');" type="button">Delete</button>
                </div>
              </div>
            </form>
			</div>
			</div>
      </div>
      <?php include_once("load.footer.php"); ?>
