<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'SOP STAGE';
$MEMORY_TAG = 'GEN_VIEW';

$disp_url = "sops_disp.php";
$edit_url = "sops_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbapplicable = '';
$record_count=0;
$USER_ARR = GetXArrFromYID("select iUID,vName from gen_user where cStatus='A'",3);
if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtkeyword = $_POST['txtkeyword'];
	$cmbapplicable = $_POST['cmbapplicable'];
	$cmbstatus = $_POST['cmbstatus'];
	
	$params = '&keyword='.$txtkeyword.'&cmbapplicable'.$cmbapplicable;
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
	$cond .= " and (s.vName like '%$txtkeyword%') or (s.vDesc like '%$txtkeyword%') or (c.vName like '%$txtkeyword%') or (c.vName like '%$txtkeyword%') ";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(!empty($cmbapplicable))
{
	$execute_query = true;
	$cond .= " and s.cApplicability = '$cmbapplicable' of c.cApplicability = '$cmbapplicable' ";
	$criteria .= ', Applicability: '.$applicability_arr[$cmbapplicable];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

echo $q = "select * from sop_stage where 1 $cond order by iSOPID";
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
        <!--<div id="div_search" class="row">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              
			  
			  <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtarearange">Area : </label>
                <input type="text" id="txtarearange" name="txtarearange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-range-area"></div>
              </div>
            </div>
          </div>
        </div>-->
      </form>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr --> 
            <table id="tblshowcase" class="table table-striped table-hover"> 
              <thead>
                <tr>
                  <th width="1%">#</th>
                  <th><?php echo $record_count; ?> Name</th>
                  <th width="5%">Applicability</th>
				  <th width="5%">Level Resp</th>
				  <th width="5%">Level Verify</th>
				 <!-- <th width="5%">Critical</th>-->
				  <th width="5%">&nbsp;</th> 
				  <th width="5%">Status</th>
                </tr>
              </thead>
             
                <?php	
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{
		$x_id = db_output($o->iSOPID);
		$x_name = db_output($o->vName);
		$x_desc = db_output($o->vDesc);
		$x_level_resp = db_output($o->iULevel_resp);
		$x_level_verify = db_output($o->iUlevel_verify);
		$x_verify = db_output($o->cVerifyReqd);
		$x_critical = db_output($o->cProgressCritical);
		$x_applcability = db_output($o->cApplicability);
		$x_off_day_num = db_output($o->iOffsetDDay);
		$x_off_day = db_output($o->cOffsetDDay);
		$x_stat = db_output($o->cStatus);

		if($x_name=='') $x_name = '- undefined -';
		$x_stat_str = GetStatusImageString('VIEW', $x_stat, $x_id);
		$x_name_str = ($is_manager)? '<a href="sops_stage_edit.php?mode=E&id='.$x_id.'">'.$x_name.'</a>': $x_name;
		
		$hide = (empty($x_desc))?'none':'block';
?>
                <tr>
                  <td  class="info" align="right"><?php echo $i; ?>.
                    <input type="hidden" name="txtrankid[]" value="<?php echo $x_id; ?>"></td>
                  <td class="info"><?php echo $x_name_str; ?></td>
				  <td class="info"><?php echo $applicability_arr[$x_applcability]; ?></td>
				  <td class="info"><?php echo $USER_LEVEL_ARR[$x_level_resp]; ?></td>
				  <td class="info"><?php 
				  if(isset($x_verify)=='Y')
				 	 echo $USER_ARR[$x_level_verify]; 
				  else
				  	 echo '';
					 ?>
				  </td>
				  <td class="info"><?php 
				  if($x_off_day=='Y')
				  	echo $x_off_day_num; ?>
				  </td>				  
                  <td class="info" align="center" id="status_<?php echo $x_id; ?>"><?php echo $x_stat_str; ?></td>
                </tr>
				  <?php
				  $qq = "select * from sop_checklist where iSOPID = $x_id order by iSOPID";
				  $rr = sql_query($qq, 'VIEW_D.60');
					for($j=1; $oo = sql_fetch_object($rr); $j++)
					{
						$x_chid = db_output($oo->iSOPCLID);
						$x_chname = db_output($oo->vName);
						$x_chdesc = db_output($oo->vDesc);
						$x_chlevel_resp = db_output($oo->iULevel_resp);
						$x_chlevel_verify = db_output($oo->iUlevel_verify);
						//$x_chverify = db_output($oo->cVerify);
						$x_chcritical = db_output($oo->cProgressCritical);
						$x_chapplcability = db_output($oo->cApplicability);
						$x_chstat = db_output($oo->cStatus);
						
						if($x_chname=='') $x_chname = '- undefined -';
						$x_chstat_str = GetStatusImageString('VIEW', $x_chstat, $x_chid);
						$x_chname_str = ($is_manager)? '<a href="sops_chklist_edit.php?mode=E&id='.$x_chid.'">'.$x_chname.'</a>': $x_chname;
				  ?>
					<tr>
					<td align="right"></td>
					  <td align="left"><?php echo $j; ?>.
						<input type="hidden" name="txtchrankid[]" value="<?php echo $x_chid; ?>"><?php echo $x_chname_str; ?></td>
					  <td><?php echo $applicability_arr[$x_applcability]; ?></td>
					  <td><?php echo $USER_LEVEL_ARR[$x_chlevel_resp]; ?></td>
					  <td><?php 
					  if($x_verify=='Y')
						 echo $USER_LEVEL_ARR[$x_chlevel_verify];//$x_level_verify; ?>
					  </td>
					  
					  <td>&nbsp;
					  </td>		
					  		  
					  <td align="center" id="status_<?php echo $x_id; ?>"><?php echo $x_stat_str; ?></td>
					</tr>
                <?php
					}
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
