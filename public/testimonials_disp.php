<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Website Testimonials';
$MEMORY_TAG = 'Website_Testimonials';

$disp_url = "testimonials_disp.php";
$edit_url = "testimonials_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbstatus = '';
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

$srch_style = $criteria = $cond = '';

if(!empty($txtkeyword))
{
	$execute_query = true;
	$cond .= " and (vName like '%$txtkeyword%' or cCode like '%$txtkeyword%') ";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(!empty($cmbstatus))
{
	$execute_query = true;
	$cond .= " and cStatus = '$cmbstatus' ";
	$criteria .= ', Status: '.$STATUS_ARR[$cmbstatus];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select * from website_testimonials where 1 $cond order by iRank, vName";
$r = sql_query($q, 'WT_D.60');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
          <h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button>
          </a> </div>
      </h3>
          <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
          <div class="row">
        <div class="col-md-12">
              <div class="content-panel">
            <table id="tblshowcase" class="table table-striped table-hover">
                  <thead>
                <tr>
                      <th width="1%">#</th>
                      <th><?php //echo $record_count; ?> Name</th>
                      <th><?php //echo $record_count; ?> Short Text</th>
                      <th width="5%">Status</th>
                    </tr>
              </thead>
                  <tbody>
                <?php
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{
		$x_id = db_output2($o->iTestimonialsID);
		$x_name = db_output2($o->vName);
        $x_text = db_output2($o->vTestShort);
		$x_stat = db_output2($o->cStatus);
		
		if($x_name=='') $x_name = '- undefined -';
		$x_stat_str = GetStatusImageString('WEB_TESTIMONIALS', $x_stat, $x_id);
		$x_name_str = ($is_manager)? '<a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.$x_name.'</a>': $x_name;
		?>
                <tr>
                      <td align="right"><?php echo $i; ?>.
                    <input type="hidden" name="txtrankid[]" value="<?php echo $x_id; ?>"></td>
                      <td><?php echo $x_name_str; ?></td>
                      <td><?php echo $x_text; ?></td>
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
var id_str='';
$("#tblshowcase tbody").sortable({
	opacity: 0.6, cursor: 'move',
	update: function(ev, ui) {
		$('input[name="txtrankid[]"]').each(function(){
			id_str+=jQuery(this).val()+',';
		});
		$.get("includes/ajax.inc.php", {response:"UPDATE_SORT",mode:'WEB_TESTIMONIALS',id_str:id_str}, function(records) {
			//alert(records);
		});
	},
});
</script>	