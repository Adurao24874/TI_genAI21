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
$q = "select s.iSOPID,sc.iSOPCLID,s.vName, s.vDesc, s.iULevel_resp, s.iUlevel_verify, s.cVerifyReqd, s.cProgressCritical, s.cApplicability, s.iOffsetDDay, s.cOffsetDDay, sc.vName, sc.vDesc, sc.iULevel_resp, sc.iUlevel_verify, sc.cVerifyReqd, sc.cProgressCritical, sc.cApplicability,dc.iDealCheckListID,dc.vNotes,dc.dtDone,dc.dtVerified,dc.cDone,dc.cStatus from sop_stage as s, sop_checklist as sc, deal_checklist as dc where s.iSOPID = dc.iSOPID and sc.iSOPCLID = dc.iSOPCLID and s.cApplicability in ('A','$applicability') and dc.iDealID = $txtdealid ";//
$r = sql_query($q, 'VIEW_D.60');
//echo $q;
$record_count = sql_num_rows($r);
$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
<h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
  <!-- <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button>-->
  </a>
  </div>
</h3>
<div id="LBL_INFO">
  <?php //echo $sess_info_str; ?>
</div>
<div class="row">
  <div class="col-md-12">
    <div class="content-panel">
      <table id="tblshowcase" class="table table-hover">
        <thead>
          <tr>
            <th width="1%">#</th>
            <th><?php //echo $record_count; ?>
              Name</th>
            <th width="5%">Done</th>
            <th width="5%">Verify</th>
          </tr>
        </thead>
        <tbody>
          <?php	
$i=1;
$j=1;
$disabled = false;
$disabled2 = false;
$last = '';

$is_disabled = false;
if($record_count)
{
	while(list($s_id,$sc_id,$s_name,$s_desc,$s_ulevel_resp,$s_ulevel_verify,$s_verify,$s_critcal,$s_aplicable,$s_day,$s_cday,$sc_name,$sc_desc,$sc_ulevel_resp,$sc_ulevel_verify,$sc_verify,$sc_critcal,$sc_aplicable,$dc_id,$dc_notes,$dc_done_date,$dc_verify,$dc_done,$dc_stat) = sql_fetch_row($r))
	{
		
		//$x_stat_str = GetStatusImageString2('CHK_APPROVAL', $dc_stat, $dc_id);	
		
		//$x_verify_str = GetStatusImageString2('CHK_VERIFY', $dc_stat, $dc_id);	

		if($sc_critcal == 'Y' && $dc_stat!='A')
			$is_disabled = true;

		$td_css = ($sc_critcal == 'Y')? 'danger err': '';


		if($sc_critcal == 'Y' || $s_critcal == 'Y')
		{
//			$is_disabled = true;
		//
			$disabled = true;
			$css = '  bgcolor="#FF6600"';
		}
		else
			$css='';
			
		if( $dc_stat == 'I' && $sc_verify == 'N'  && $sc_critcal == 'N' && $s_critcal == 'N')
		{
			$x_verify_str = '';//GetStatusImageString2('CHK_VERIFY', $dc_stat, $dc_id);	
			$x_stat_str = GetStatusImageString2('CHK_VERIFY', $dc_stat, $dc_id).'1';
		}	
		elseif( $dc_stat == 'I' && $sc_verify == 'Y'  && $sc_critcal == 'Y' && $s_critcal == 'Y')
		{
			$x_verify_str = GetStatusImageString2('CHK_VERIFY', $dc_stat, $dc_id).'2';	
			$x_stat_str = GetStatusImageString2('CHK_APPROVAL', $dc_done, $dc_id).'2';
		}	
		elseif( $dc_stat == 'A' && $sc_verify == 'N'  && $sc_critcal == 'N' && $s_critcal == 'N')
		{
			$x_verify_str = '';//GetStatusImageString2('CHK_VERIFY', $dc_stat, $dc_id);	
			$x_stat_str = GetStatusImageString2('CHK_APPROVAL', $dc_stat, $dc_id).'3';
		}	
		elseif( $dc_stat == 'A' && $sc_verify == 'Y'  && $sc_critcal == 'Y' && $s_critcal == 'Y')
		{
			$x_verify_str = GetStatusImageString2('CHK_VERIFY', $dc_stat, $dc_id).'4';	
			$x_stat_str = GetStatusImageString2('CHK_APPROVAL', $dc_stat, $dc_id).'4';
		}	
		
		if($last!=$s_id)
		{
?>
          <tr bgcolor="#CCCCCC">
            <td align="right"><?php echo $j;?></td>
            <td title=""><?php echo $s_name; ?><br>
              <?php echo $s_desc; ?> </td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
          </tr>
          <?php
			$last=$s_id;
			$i=1;
			$j++;
		}
		?>
          <tr>
            <td class="<?php echo $td_css; ?>"><?php echo $dc_id.' '.$sc_critcal.' '.$s_critcal.'&nbsp;';//echo $i;?></td>
            <td class="<?php echo $td_css; ?>"><?php echo $sc_name; ?><br>
              <?php echo $sc_desc; ?></td>
            <td class="<?php echo $td_css; ?>" title="<?php echo FormatDate($dc_done_date,'U'); ?>"><?php echo ($is_disabled)? '[n/a]': $x_stat_str;
/*				  if($disabled==true && $i==1 )
				  	echo $x_stat_str;
				  else if($disabled!=true)
				  	echo $x_stat_str;
				  elseif($disabled!=true)
				  	echo 'ff'; */
					
					?></td>
            <td class="<?php echo $td_css; ?>" title="<?php echo 'Verified On '.FormatDate($dc_verify,'U'); ?>"><?php 
				  if($disabled==true && $i==1)
					  echo $x_verify_str;
				  else if($disabled!=true)
				  	echo $x_verify_str;
				  else
				  	echo '';?></td>
          </tr>
          <?php	
	$i++;			
	}
}
    ?>
        </tbody>
      </table>
    </div>
    <!-- /content-panel -->
  </div>
  <!-- /col-md-12 -->
</div>
<?php // include_once("load.footer.php"); ?>
