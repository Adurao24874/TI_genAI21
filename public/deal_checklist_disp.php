<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Checklist';
$MEMORY_TAG = 'GEN_VIEW';

$disp_url = "sops_disp.php";
$edit_url = "sops_edit.php";

if(isset($_GET["id"])) $txtdealid = $_GET["id"];
else if(isset($_POST["txtdealid"])) $txtdealid = $_POST["txtdealid"];

/////////////////////////////////////////////////////////
$applicability = GetXFromYID("select cApplicability from deal where iDealID = $txtdealid");
$q = "select s.iSOPID, sc.iSOPCLID, s.vName, s.vDesc, s.iULevel_resp, s.iUlevel_verify, s.cVerifyReqd, s.cProgressCritical, s.cApplicability, s.iOffsetDDay, s.cOffsetDDay, sc.vName, sc.vDesc, sc.iULevel_resp, sc.iUlevel_verify, sc.cVerifyReqd, sc.cProgressCritical, sc.cApplicability, dc.iDealCheckListID, dc.vNotes, dc.dAlert, dc.dtDone, dc.dtVerified, dc.cDone, dc.cVerified, dc.cStatus 
		from sop_stage as s, sop_checklist as sc, deal_checklist as dc 
		where s.iSOPID = dc.iSOPID and sc.iSOPCLID = dc.iSOPCLID and s.cApplicability in ('A','$applicability') and dc.iDealID=$txtdealid order by s.iRank, sc.iRank";//
$r = sql_query($q, 'VIEW_D.60');
//echo $q;
$record_count = sql_num_rows($r);
$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
<script type="text/javascript">
function SubmitRow(id)
{
	val = document.getElementById(id).value;
jQuery.get("includes/ajax.inc.php", {response:'UPDATE_CHK_LIST', val:val,id:id, rand:parseInt(Math.random()*99999999)}, function(results) {
//alert(results);
		jQuery(document.getElementById(id)).addClass('btn-success').switchClass('btn-success','',5000);
	});
}

function SubmitDate(id)
{
	date = document.getElementById('ctrl'+id).value;
jQuery.get("includes/ajax.inc.php", {response:'UPDATE_DATE', date:date,id:id, rand:parseInt(Math.random()*99999999)}, function(results) {
//alert(results);
		jQuery(document.getElementById('ctrl'+id)).addClass('btn-success').switchClass('btn-success','',5000);
		jQuery(document.getElementById('div_txt'+id).style.display='');
		jQuery(document.getElementById('div_txt'+id).innerHTML =results);
		jQuery(document.getElementById('ctrl'+id).style.display='none');
	});
}
//$('.date').mask("99-99-9999").val("dd-mm-yyyy");
</script>
<div class="row">
  <div class="col-md-12">
    <div class="content-panel">
      <table id="tblshowcase" class="table table-hover" border="0">
        <thead>
          <tr>
            <th width="3%">#</th>
            <th><?php echo $record_count; ?> Checklist Records</th>
            <th width="12%" align="center">Alert</th>
            <th width="6%" align="center">Done</th>
            <th width="6%">Verified</th>
          </tr>
        </thead>
        <tbody>
          <?php	
$last = '';
$is_disabled = false;
if($record_count)
{
	for($i=1, $j='A'; list($s_id, $sc_id, $s_name, $s_desc, $s_ulevel_resp, $s_ulevel_verify, $s_verify, $s_critcal, $s_aplicable, $s_day, $s_cday, $sc_name, $sc_desc, $sc_ulevel_resp, $sc_ulevel_verify, $sc_verify, $sc_critcal, $sc_aplicable, $dc_id, $dc_notes, $dc_alert, $dc_done_date, $dc_verify, $dc_done, $dc_verified, $dc_stat) = sql_fetch_row($r); $i++)
	{
		$td_css = ($sc_critcal == 'Y')? 'danger err': '';
		
		$x_verify_str = $x_stat_str = '&nbsp;';		
		if(!$is_disabled)
		{
			$x_stat_str = GetStatusImageString2('CHK_APPROVAL', $dc_done, $dc_id);
		
			if($sc_verify=='Y')
				$x_verify_str = GetStatusImageString2('CHK_VERIFY', $dc_verified, $dc_id);
		}
				
		$hide = (empty($dc_notes))?'none':'block';
		if($last!=$s_id)
		{
?>
          <tr>
            <th class="info" align="center"><?php echo $j++; ?>.</th>
            <th class="info" colspan="4"><?php echo $s_name; ?><br>
              <?php echo $s_desc; ?> </th>
          </tr>
          <?php
			$last=$s_id;
			$i=1;
		}
		?>
          <tr id="trdcid_<?php echo $dc_id; ?>">
            <td class="<?php echo $td_css; ?>" align="right"><?php echo $i; ?>.</td>
            <td class="<?php echo $td_css; ?>"><i class="fa fa-pencil" style="cursor:pointer;" onClick="ToggleVisibility(<?php echo $dc_id;?>)"></i><?php echo $sc_name; ?> <br>
              <textarea id="<?php echo $dc_id;?>" name="<?php echo $dc_id;?>" style="display:<?php echo $hide;?>;max-height: 300px" class="form-control" onBlur="SubmitRow('<?php echo $dc_id;?>')" rows="1"><?php echo $dc_notes; ?></textarea>
            </td>
            <td align="center" class="<?php echo $td_css; ?>"><div id="div_txt<?php echo $dc_id;?>" onClick="ToggleVisibilityDate('ctrl<?php echo $dc_id;?>',<?php echo $dc_id;?>);"><?php echo ($dc_alert=='0000-00-00')? NA:FormatDate($dc_alert); ?></div>
              <div id="dic_ctrl<?php echo $dc_id;?>"><input id="ctrl<?php echo $dc_id;?>" name="ctrl<?php echo $dc_id;?>" style="display:none;" onBlur="SubmitDate('<?php echo $dc_id;?>')" placeholder="dd-mm-yyyy"  class="form-control date" value="<?php echo ConvertFromYMDToDMY($dc_alert); ?>"></div></td>
            <td align="center" class="<?php echo $td_css; ?>" title="<?php echo FormatDate($dc_done_date,'U'); ?>"><?php echo $x_stat_str; ?></td>
            <td align="center" class="<?php echo $td_css; ?>" title="<?php echo 'Verified On '.FormatDate($dc_verify,'U'); ?>"><?php echo $x_verify_str; ?></td>
          </tr>
          <?php	
		if($sc_critcal == 'Y' && $dc_stat!='A')
			$is_disabled = true;
	}
}
?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="assets/js/autosize-master/dist/autosize.js"></script>
<script type="text/javascript">
	autosize(document.querySelectorAll('textarea'));
</script>
<?php // include_once("load.footer.php"); ?>
