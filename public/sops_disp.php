<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'SOP STAGE';
$MEMORY_TAG = 'GEN_VIEW';

$disp_url = "sops_disp.php";
$edit_url = "sops_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbapplicable = 'A';
$record_count=0;
$USER_ARR = GetXArrFromYID("select iUID,vName from gen_user where cStatus='A'",3);
if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtkeyword = $_POST['txtkeyword'];
	$cmbapplicable = $_POST['cmbapplicable'];
	$cmbstatus = $_POST['cmbstatus'];
	
	$params = '&keyword='.$txtkeyword.'&cmbapplicable='.$cmbapplicable;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
	if(isset($_GET['cmbapplicable'])) $cmbapplicable = $_GET['cmbapplicable'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

$srch_style = $criteria = $cond = '';

if(!empty($txtkeyword))
{
	$execute_query = true;
	$cond .= " and s.vName like '%$txtkeyword%' or s.vDesc like '%$txtkeyword%' or sc.vName like '%$txtkeyword%' or sc.vDesc like '%$txtkeyword%' ";
	//$cond .= " and m.vSubject like '%$txtsearch%' or m.vContent like '%$txtsearch%' or md.vName like '%$txtsearch%' or md.vEmail like '%$txtsearch%'";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(!empty($cmbapplicable))
{
	$execute_query = true;
	$cond .= " and s.cApplicability = '$cmbapplicable' and sc.cApplicability = '$cmbapplicable' ";
	$criteria .= ', Applicability: '.$applicability_arr[$cmbapplicable];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select s.iSOPID, sc.iSOPCLID, s.vName, s.vDesc, s.iULevel_resp, s.iUlevel_verify, s.cVerifyReqd, s.cProgressCritical, s.cApplicability, s.iOffsetDDay, s.cOffsetDDay,s.cStatus, sc.vName, sc.vDesc, sc.iULevel_resp, sc.iUlevel_verify, sc.cVerifyReqd, sc.cProgressCritical, sc.cApplicability, sc.cStatus from sop_stage as s, sop_checklist as sc where s.iSOPID = sc.iSOPID $cond order by s.iRank,sc.iRank";//
$r = sql_query($q, 'VIEW_D.60');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> 
          <a href="sops_chklist_edit.php" class="btn btn-info"> <i class="fa fa-plus"></i> Add Checklist</a>
          <a href="sops_stage_edit.php" class="btn btn-info"> <i class="fa fa-plus"></i> Add Stage</a>
        </div>
		  
		   </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
	  <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group" style="width:30%;">
                <input type="text" class="form-control" id="txtkeyword" name="txtkeyword" placeholder="Enter Keyword/ Name/ Email/ Subject" value="<?php echo $txtkeyword; ?>" style="width:100%"/>
              </div>
				<div class="form-group">
                <label class="lbl_txt" for="cmbsort">Applicability: </label>
                <?php echo FillCombo($cmbapplicable, 'cmbapplicable', 'COMBO', '0', $applicability_arr); ?> </div>
              <button type="submit" class="btn btn-theme" title="Search Now!"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" title="Reset Search" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
            </div>
          </div>
        </div>
      </form>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr --> 
              	<!--<a href="#" onClick="ChangeRank2('STAGE','iSOPID',''); return false;"  class="addrst">Change Stage Ranking</a>-->
          <table id="tblshowcase" class="table table-striped table-hover"> 
              <thead>
                <tr>
                  <th width="1%">#</th>
                  <th><?php //echo $record_count; ?> Description <a href="sops_lists.php"><i class="fa fa-sort fa-3"></i></a></th>
                  <th width="5%">Applicability</th>
				  <th width="10%">Level Resp</th>
				  <th width="10%">Level Verify</th>
				 <!-- <th width="5%">Critical</th>-->
				  <th width="5%">&nbsp;</th> 
				  <th width="5%">Status</th>
                </tr>
              </thead>
             
                 <?php	
$last = '';
$is_disabled = false;
if($record_count)
{
	for($i=1, $j='A'; list($s_id,$sc_id,$s_name,$s_desc,$s_ulevel_resp,$s_ulevel_verify,$s_verify,$s_critcal,$s_aplicable,$s_day,$s_status,$s_cday,$sc_name,$sc_desc,$sc_ulevel_resp,$sc_ulevel_verify,$sc_verify,$sc_critcal,$sc_aplicable,$sc_status) = sql_fetch_row($r); $i++)
	{
		if($s_name=='') $s_name = '- undefined -';
		$x_stat_str = GetStatusImageString('CHK_SOP', $s_status, $s_id);
		$x_name_str = ($is_manager)? '<a href="sops_stage_edit.php?mode=E&id='.$s_id.'">'.$s_name.'</a>': $s_name;
				
		$hide = (empty($dc_notes))?'none':'block';
		if($last!=$s_id)
		{
?>
                <tr>
                  <td  class="info" align="right"><?php echo $j++; ?>.</td>
                  <td class="info"><?php echo $x_name_str; ?><span style="float:right"><a href="sops_chk_list.php?id=<?php echo $s_id;?>" class="addrst"><i class="fa fa-sort"></i></a></span></td>
				  <td class="info"><?php echo $applicability_arr[$s_aplicable]; ?></td>
				  <td class="info"><?php echo $USER_LEVEL_ARR[$s_ulevel_resp]; ?></td>
				  <td class="info"><?php 
				  if(isset($x_verify)=='Y')
				 	 echo $USER_ARR[$s_ulevel_verify]; 
				  else
				  	 echo '';
					 ?>
				  </td>
				  <td class="info"><?php 
				  if($s_day=='Y')
				  	echo $x_off_day_num; ?>
				  </td>				  
                  <td class="info" align="center" id="status_<?php echo $s_id; ?>"><?php echo $x_stat_str; ?></td>
                </tr>
				<?php
			$last=$s_id;
			$i=1;
		}
						if($sc_name=='') $sc_name = '- undefined -';
						$x_chstat_str = GetStatusImageString('CHK_LIST', $sc_status, $sc_id);
						$x_chname_str = ($is_manager)? '<a href="sops_chklist_edit.php?mode=E&id='.$sc_id.'">'.$sc_name.'</a>': $sc_name;
				  ?>
					<tr>
					<td align="right"></td>
					  <td align="left"><?php echo $i; ?>.
						<input type="hidden" name="txtchrankid[]" value="<?php echo $sc_id; ?>"><?php echo $x_chname_str; ?></td>
					  <td><?php echo $applicability_arr[$sc_aplicable]; ?></td>
					  <td><?php echo $USER_LEVEL_ARR[$sc_ulevel_resp]; ?></td>
					  <td><?php 
					  if($s_verify=='Y')
						 echo $USER_LEVEL_ARR[$sc_ulevel_verify];//$x_level_verify; ?>
					  </td>
					  <td>&nbsp;
					  </td>		
					  <td align="center" id="status_<?php echo $sc_id; ?>"><?php echo $x_chstat_str; ?></td>
					</tr>
                <?php
	}
 }
?>
              </tbody>
            </table>
			</tr>
          </div>
          <!-- /content-panel -->
        </div>
        <!-- /col-md-12 -->
      </div>
      <?php include_once("load.footer.php"); ?>
<!--<script type="text/javascript">
$(function() {
 	var id_str='';
	$("#tblshowcase tbody").sortable({
		opacity: 0.6, cursor: 'move',
		update: function(ev, ui) {
			$('input[name="txtrankid[]"]').each(function(){
				id_str+=jQuery(this).val()+',';
			});
			
 			$.get("includes/ajax.inc.php", {response:"UPDATE_SORT",mode:'GEN_VIEW',id_str:id_str}, function(records) {
				// alert(records); 
			}).error(function(err) {
				alert('Error! '+err.responseText);
			});
		},
	});
});
</script>-->
<script>
function ChangeRank2(mode, fld, fld_val)
{
	var str = "";

	if(fld != "" && fld_val != "")
		str = "&fld=" + fld + "&fld_val=" + fld_val;

	var file = "rank-update2.php?mode="+mode+str;
	//alert(file);
	win = window.open(file,'ChangeRank','width=900,height=600,scrollbars=1,resizable=1');
	WindowPosition(900,600,win);
}
</script>
