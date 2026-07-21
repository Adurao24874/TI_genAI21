<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Lists';
$MEMORY_TAG = 'LIST';

$disp_url = "list_disp.php";
$edit_url = "list_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txttype = (!empty($_GET['type']))? $_GET['type']: 'P';
$txtkeyword = '';
$cmbflag = '';
$cmbstatus = 'A';
$record_count=0;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txttype = $_POST['txttype'];
	$txtkeyword = $_POST['txtkeyword'];
	$cmbflag = $_POST['cmbflag'];
	$cmbstatus = $_POST['cmbstatus'];
	
	$params = '&type='.$txttype.'&keyword='.$txtkeyword.'&flag='.$cmbflag.'&status='.$cmbstatus;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['type'])) $txttype = $_GET['type'];
	if(!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
	if(isset($_GET['flag'])) $cmbflag = $_GET['flag'];
	if(isset($_GET['status'])) $cmbstatus = $_GET['status'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

if(!isset($LIST_TYPE_ARR[$txttype]))	$txttype = 'P';

$srch_style = $criteria = $cond = '';

if(isset($LIST_TYPE_ARR[$txttype]))
{
	$execute_query = true;
	$cond .= " and (a.cType='$txttype') ";
	$criteria .= ", '".$LIST_TYPE_ARR[$txttype]."'" ;
}

if(!empty($txtkeyword))
{
	$execute_query = true;
	$cond .= " and (vName like '%$txtkeyword%' OR vDesc like '%$txtkeyword%') ";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(isset($LIST_FLAG_ARR[$cmbflag]))
{
	$execute_query = true;
	$cond .= " and cFlag = '$cmbflag' ";
	$criteria .= ', Type: '.$LIST_FLAG_ARR[$cmbflag];
}

if(isset($STATUS_ARR[$cmbstatus]))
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

$PAGE_TITLE = $LIST_TYPE_ARR[$txttype] . ' ' . $PAGE_TITLE;

$q = "select a.iListID, a.cType, a.vName, a.vDesc, a.dtInit, a.iUID_init, a.dtEdit, a.iUID_edit, a.cFlag, a.cFeat, a.cStatus, count(b.iRefID) as ctr
		from list as a left outer join list_dat as b on a.iListID=b.iListID where 1 $cond group by a.iListID order by cFeat desc, vName";
$r = sql_query($q, 'LIST_S.60');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> 
		<a href="<?php echo $disp_url; ?>?srch_mode=QUERY&type=<?php echo ($txttype=='P'? 'L': 'P'); ?>&flag=<?php echo $cmbflag; ?>" title="Switch">
          <button class="btn btn-default btn-sm"> <i class="fa fa-plus"></i> Switch To <?php echo ($txttype=='P'? $LIST_TYPE_ARR['L']: $LIST_TYPE_ARR['P']); ?> Lists</button>
          </a>
		<a href="<?php echo $edit_url; ?>?type=<?php echo $txttype; ?>&flag=S" title="Add New Record">
          <button class="btn btn-success btn-sm"> <i class="fa fa-plus"></i> Static List</button>
          </a> <a href="<?php echo $edit_url; ?>?type=<?php echo $txttype; ?>&flag=D" title="Add New Record">
          <button class="btn btn-success btn-sm"> <i class="fa fa-plus"></i> Dynamic List </button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <input type="hidden" name="txttype" id="txttype" value="<?php echo $txttype; ?>" />
        <div id="div_search" class="row" style="display:;">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group">
                <label class="lbl_txt" for="txtkeyword">Name/ Details: </label>
                <input type="text" name="txtkeyword" id="txtkeyword" class="form-control" value="<?php echo $txtkeyword; ?>" />
              </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbflag">Type: </label>
                <?php echo FillCombo($cmbflag, 'cmbflag', 'COMBO', '0', $LIST_FLAG_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbstatus">Status: </label>
                <?php echo FillCombo($cmbstatus, 'cmbstatus', 'COMBO', '0', $STATUS_ARR); ?> </div>
              <div class="form-group">
                <button type="submit" class="btn btn-theme"><i class="fa fa-search"></i></button>
                <button type="button" class="btn btn-danger" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
              </div>
            </div>
          </div>
        </div>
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
                  <th width="5%">Type</th>
                  <th><?php echo $record_count; ?> Records</th>
                  <th width="5%">Count</th>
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
		$x_id = db_output($o->iListID);
		$x_type = db_output($o->cType);
		$x_name = db_output($o->vName);
		$x_desc = db_output($o->vDesc);
		$x_dt_init = $o->dtInit;
		$u_id_init = $o->iUID_init;
		$x_dt_edit = $o->dtEdit;
		$u_id_edit = $o->iUID_edit;
		$x_flag = db_output($o->cFlag);
		$x_feat = db_output($o->cFeat);
		$x_stat = db_output($o->cStatus);
		$x_count = $o->ctr;

		if($x_name=='') $x_name = '- undefined -';
		$x_stat_str = GetStatusImageString('LIST', $x_stat, $x_id);		
		$x_name_str = ($is_manager)? '<a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.$x_name.'</a>': $x_name;
?>
                <tr>
                  <td align="right"><?php echo $i; ?>.</td>
                  <td><?php echo $LIST_FLAG_ARR[$x_flag]; ?></td>
                  <td><?php echo $x_name_str; ?> <em><?php echo $x_desc; ?></em></td>
                  <td><?php echo $x_count; ?> items</td>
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
