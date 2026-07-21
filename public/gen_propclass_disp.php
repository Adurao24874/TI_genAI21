<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Classifications';
$MEMORY_TAG='GEN_PROPCLASS';

$disp_url = "gen_propclass_disp.php";
$edit_url = "gen_propclass_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtname = '';
$cmbstatus = 'A';
$cmbweb = '';

$record_count=0;
// $params = '&tname='.$txtname.'&status='.$cmbstatus= '';
$params = '&tname='.$txtname.'&cmbweb='.$cmbweb='';
$srch_style = $criteria = $cond = '';

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtname = $_POST['txtname'];
	//$cmbstatus = $_POST['cmbstatus'];
  $cmbweb = isset($_POST['cmbweb']) ? $_POST['cmbweb'] : '';

	//$params = '&tname='.$txtname.'&status='.$cmbstatus;
  $params = '&tname='.$txtname.'&cmbweb='.$cmbweb;
	header('propclass: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['name'])) $txtname = $_GET['name'];
	// if(isset($_GET['status'])) $cmbstatus = $_GET['status'];
  if(isset($_GET['cmbweb'])) $cmbweb = $_GET['cmbweb'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

if(!empty($txtname))
{
	$execute_query = true;
	$cond .= " and (vName like '%$txtname%') ";
	$criteria .= ", Keyword: '$txtname'" ;
}

// if(!empty($cmbstatus))
// {
// 	$execute_query = true;
// 	$cond .= " and cStatus = '$cmbstatus' ";
// 	$criteria .= ', Status: '.$STATUS_ARR[$cmbstatus];
// }
if(!empty($cmbweb))
{
	$execute_query = true;
	$cond .= " and cWebsiteDisplay = '$cmbweb' ";
	$criteria .= ', Website: '.$WEB_DISPLAY[$cmbweb];
}
if($execute_query)
{
	$criteria = substr($criteria, 1);
	$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select * from gen_propclass where 1 $cond order by iRank";
$r = sql_query($q, 'GL_D.64');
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
      <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <input type="hidden" name="cmbsourceid" id="cmbsourceid" value="0" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group">
                <input type="text" class="form-control opt_auto_multi" id="txtname" name="txtname" placeholder="Text Search" value="<?php echo $txtname; ?>" />
              </div>
			  <!-- <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Status: </label>
                <?php //echo FillCombo($cmbstatus, 'cmbstatus', 'COMBO', '0', $STATUS_ARR); ?> </div> -->
                  <div class="form-group">
                <label class="lbl_txt" for="cmbweb">Website Display: </label>
                <?php echo FillCombo($cmbweb, 'cmbweb', 'COMBO', '0', $WEB_DISPLAY); ?> </div>
              <button type="submit" class="btn btn-theme"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
			  <!--<a href="#" class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></a>-->
            </div>
          </div>
        </div>
      </form><br>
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
                  <th width="5%">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{
		$x_id = $o->iPropClassID;
		$x_name = $o->vName;
		$x_pid = $o->iParentID;
		$x_level = $o->iLevel;
		$x_stat = $o->cStatus;
		
		$x_stat_str = GetStatusImageString('PROPCLASS', $x_stat, $x_id);
		$x_name_str =  '<a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.GenerateSpace($x_level,'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;').$x_name.'</a>';
?>
                <tr>
                  <td align="right"><?php echo $i; ?>.</td>
                    <input type="hidden" name="txtrankid[]" value="<?php echo $x_id; ?>"></td>
                  <td align="left"><?php echo $x_name_str; ?></td>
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
		$.get("includes/ajax.inc.php", {response:"UPDATE_SORT",mode:'PROPERY_CLASS',id_str:id_str}, function(records) {
			//alert(records);
		});
	},
});
</script>	