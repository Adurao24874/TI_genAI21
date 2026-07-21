<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Website Sliders';
$MEMORY_TAG='WEB_SLIDER';

$disp_url = "website_slider_disp.php";
$edit_url = "website_slider_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtname = '';
//$cmbstatus = 'A';
$record_count=0;
$srch_style = $criteria = $cond = '';

// if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
// {
// 	$txtname = $_POST['txtname'];
// 	$cmbstatus = $_POST['cmbstatus'];

// 	$params = '&tname='.$txtname.'&status='.$cmbstatus;
// 	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
// }
// else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
// {
// 	$is_query = true;
	
// 	if(!empty($_GET['name'])) $txtname = $_GET['name'];
// 	if(isset($_GET['status'])) $cmbstatus = $_GET['status'];
// }
// else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
// {
// 	SearchFromMemory($MEMORY_TAG, $disp_url);
// }

// if(!empty($txtname))
// {
// 	$execute_query = true;
// 	$cond .= " and (vTitle like '%$txtname%') ";
// 	$criteria .= ", Keyword: '$txtname'" ;
// }

// if(!empty($cmbstatus))
// {
// 	$execute_query = true;
// 	$cond .= " and cStatus = '$cmbstatus' ";
// 	$criteria .= ', Status: '.$STATUS_ARR[$cmbstatus];
// }

// if($execute_query)
// {
// 	$criteria = substr($criteria, 1);
// 	$srch_style = 'display:none;';
// }
// else
// 	$criteria = 'Search Filters:';

$q = "select * from website_slider where 1 $cond order by iRank";
$r = sql_query($q, 'WB_S.64');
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
		$x_id = $o->iSliderID;
		$x_name = $o->vTitle ;
		$x_stat = $o->cStatus;
		
		$x_stat_str = GetStatusImageString('WEB_SLIDERS', $x_stat, $x_id);
    $url = $edit_url.'?mode=E&id='.$x_id;
		//$x_name_str =  '<a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.GenerateSpace($x_level,'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;').$x_name.'</a>';
?>
                <tr>
                  <td align="right"><?php echo $i; ?>.</td>
                  <!-- <td align="left"><?php //echo $x_name_str; ?></td> -->
                  <td align="left"><a href="<?php echo $url; ?>"><?php echo $x_name; ?></a></td>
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
