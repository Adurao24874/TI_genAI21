<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'SOP CHECKLIST';
$MEMORY_TAG = 'GEN_VIEW';
if(isset($_GET["id"])) $txtsid = $_GET["id"];
else if(isset($_POST["txtsid"])) $txtsid = $_POST["txtsid"];

$disp_url = "sops_disp.php";
$edit_url = "sops_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbapplicable = 'A';
$record_count=0;
$USER_ARR = GetXArrFromYID("select iUID,vName from gen_user where cStatus='A'",3);

$q = "select s.iSOPID, sc.iSOPCLID, s.vName, s.vDesc, s.iULevel_resp, s.iUlevel_verify, s.cVerifyReqd, s.cProgressCritical, s.cApplicability, s.iOffsetDDay, s.cOffsetDDay,s.cStatus, sc.vName, sc.vDesc, sc.iULevel_resp, sc.iUlevel_verify, sc.cVerifyReqd, sc.cProgressCritical, sc.cApplicability, sc.cStatus from sop_stage as s, sop_checklist as sc where s.iSOPID =  sc.iSOPID and s.iSOPID = $txtsid order by sc.iRank";//
$r = sql_query($q, 'VIEW_D.60');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.' - '.GetXFromYID("select vName from sop_stage where iSOPID=$txtsid"); ?>
        
		  
		   </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
	  
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr --> 
          <table id="tblshowcase" class="table table-striped table-hover"> 
              <thead>
                <tr>
                  <th width="1%">#</th>
                  <th><?php //echo $record_count; ?> Description [<a href="sops_disp.php">Back</a>]</th>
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
		$x_stat_str = GetStatusImageString('CHK_LIST', $s_status, $s_id);
		$x_name_str = ($is_manager)? '<a href="sops_stage_edit.php?mode=E&id='.$s_id.'">'.$s_name.'</a>': $s_name;
				
		$hide = (empty($dc_notes))?'none':'block';
		if($last!=$s_id)
		{
?>
               <!-- <tr>
                  <td  class="info" align="right"><?php echo $j++; ?>.</td>
                  <td class="info"><?php echo $x_name_str; ?><span style="float:right"><a href="#" class="addrst"><i class="fa fa-sort"></i></a></span></td>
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
                </tr>-->
				<?php
			$last=$s_id;
			$i=1;
		}
						if($sc_name=='') $sc_name = '- undefined -';
						$x_chstat_str = GetStatusImageString('VIEW', $sc_status, $sc_id);
						$x_chname_str = ($is_manager)? '<a href="sops_chklist_edit.php?mode=E&id='.$sc_id.'">'.$sc_name.'</a>': $sc_name;
				  ?>
					<tr>
					<td align="right"></td>
					  <td align="left"><?php echo $i; ?>.
						<input type="hidden" name="txtrankid[]" value="<?php echo $sc_id; ?>"><?php echo $x_chname_str; ?></td>
					  <td><?php echo $applicability_arr[$sc_aplicable]; ?></td>
					  <td><?php echo $USER_LEVEL_ARR[$sc_ulevel_resp]; ?></td>
					  <td><?php 
					  if($s_verify=='Y')
						 echo $USER_LEVEL_ARR[$sc_ulevel_verify];//$x_level_verify; ?>
					  </td>
					  <td>&nbsp;
					  </td>		
					  <td align="center" id="status_<?php echo $sc_id; ?>"><?php echo $x_stat_str; ?></td>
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
<script type="text/javascript">
$(function() {
 	var id_str='';
	$("#tblshowcase tbody").sortable({
		opacity: 0.6, cursor: 'move',
		update: function(ev, ui) {
			$('input[name="txtrankid[]"]').each(function(){
				id_str+=jQuery(this).val()+',';
			});
			
 			$.get("includes/ajax.inc.php", {response:"UPDATE_SORT",mode:'SOP_CHKLIST',id_str:id_str}, function(records) {
				// alert(records); 
			}).error(function(err) {
				alert('Error! '+err.responseText);
			});
		},
	});
});
</script>
