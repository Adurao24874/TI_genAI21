<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'SOPs';
$MEMORY_TAG = 'SOP';

$disp_url = "sop_disp.php";
$edit_url = "sop_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtleadid = (!empty($_GET['lead_id']))? $_GET['lead_id']: 0;
$txtkeyword = '';
$cmbstatus = ($txtleadid)? 'A': '';
$record_count=0;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtkeyword = $_POST['txtkeyword'];
	$cmbstatus = $_POST['cmbstatus'];
	
	$params = '&keyword='.$txtkeyword.'&status='.$cmbstatus;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
	if(isset($_GET['status'])) $cmbstatus = $_GET['status'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

JustID($txtleadid);

$srch_style = $criteria = $cond = '';

if(!empty($txtkeyword))
{
	$execute_query = true;
	$cond .= " and (vName like '%$txtkeyword%') ";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(!empty($cmbstatus))
{
	$execute_query = true;
	$cond .= " and a.cStatus = '$cmbstatus' ";
	$criteria .= ', Status: '.$STATUS_ARR[$cmbstatus];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select a.iSOPID, a.vName, a.vDesc, a.dtInit, a.iUID_init, a.dtEdit, a.iUID_edit, a.cStatus, count(b.iSOPID) as dat_count
		from sop as a left outer join sop_dat as b on a.iSOPID=b.iSOPID where 1 $cond group by a.iSOPID order by a.iRank, a.vName";
$r = sql_query($q, 'SOP_D.60');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> 
<?php
if(!$txtleadid)
{
?>
		<a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button>
          </a> 
<?php
}
?>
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
                  <th><?php echo $record_count; ?> Records</th>
                  <th width="10%">Item Count</th>
                  <th width="15%">Last Edited</th>
                  <th width="5%">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{
		$x_id = db_output($o->iSOPID);
		$x_name = db_output($o->vName);
		$x_desc = db_output($o->vDesc);
		$x_dt_init = $o->dtInit;
		$u_id_init = $o->iUID_init;
		$x_dt_edit = $o->dtEdit;
		$u_id_edit = $o->iUID_edit;
		$x_stat = db_output($o->cStatus);
		
		$x_ctr = $o->dat_count;

		if($x_name=='') $x_name = '- undefined -';
		$x_stat_str = GetStatusImageString('SOP', $x_stat, $x_id);
		$x_name_str = ($is_manager)? '<a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.$x_name.'</a>': $x_name;
		
		$lead_select_str = '';
		if($txtleadid)	$lead_select_str = '<span class="btn btn-xs btn-info" onclick="AddToLead('.$x_id.', '.$txtleadid.');"><i class="fa fa-plus"></i>Add To Lead</span>';
?>
                <tr>
                  <td align="right"><?php echo $i; ?>.
                    <input type="hidden" name="txtrankid[]" value="<?php echo $x_id; ?>"></td>
                  <td><?php echo $lead_select_str; ?> <?php echo $x_name_str; ?> <em><?php echo $x_desc; ?></em></td>
                  <td><?php echo $x_ctr; ?> items</td>
                  <td><?php echo $USER_ARR[$u_id_edit]['text']; ?> @ <?php echo FormatDateForIMS($x_dt_edit); ?></td>
                  <td align="center" id="status_<?php echo $x_id; ?>"><?php echo $x_stat_str; ?></td>
                </tr>
                <?php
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
			
 			$.get("includes/ajax.inc.php", {response:"UPDATE_SORT",mode:'GEN_VIEW',id_str:id_str}, function(records) {
				// alert(records); 
			}).error(function(err) {
				alert('Error! '+err.responseText);
			});
		},
	});
});

function AddToLead(sop_id, lead_id)
{
	if(!confirm('Importing the activities from this SOP. Continue?'))
		return false;
		
	$.get(ajax_url, {response:'LOAD_SOP_TO_LEAD', lead_id:lead_id, sop_id:sop_id}, function(result) {  
//	alert(result);
		F5(true);
	}).error(function(err) {
		alert('error '+err.responseText);
	});
}
</script>
