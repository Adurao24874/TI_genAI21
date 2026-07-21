<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Lead Activities';
$MEMORY_TAG = 'LEAD_DAT';

if(!empty($_GET['is_lead_dat_widget'])) $is_lead_dat_widget = $_GET['is_lead_dat_widget'];
if(empty($is_lead_dat_widget)) $is_lead_dat_widget = false; // triggers widget-mode

if(!$is_lead_dat_widget)
{
	$disp_url = "lead_dat_disp.php";
	$edit_url = "lead_dat_edit.php";
	
	/////////////////////////////////////////////////////////
	$execute_query = $is_query = false;
	$txtname = '';
	$cmbstatus = '';
	$record_count=0;

	if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
	{
		$txtname = $_POST['txtname'];
		$cmbstatus = $_POST['cmbstatus'];
		
		$params = '&txtname='.$txtname.'&cmbstatus='.$cmbstatus;
		header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
	}
	else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
	{
		$is_query = true;
		
		if(!empty($_GET['txtname'])) $txtname = $_GET['txtname'];
		if(!empty($_GET['cmbstatus'])) $cmbstatus = $_GET['cmbstatus'];
	}
	else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
	{
		SearchFromMemory($MEMORY_TAG, $disp_url);
	}
	
	$srch_style = $criteria = $cond = '';
	
	if(!empty($txtname))
	{
		$execute_query = true;
		$cond .= " and (vName like '%$txtname%') ";
		$criteria .= ", Keyword: '$txtname'" ;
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

	$q = "select * from lead_dat where 1 $cond order by dtTask desc, iLeadDatID desc";
}
else
{
	if(!empty($_GET['lead_dat_widget_lead_id']))	$lead_dat_widget_lead_id = $_GET['lead_dat_widget_lead_id'];
	if(empty($lead_dat_widget_lead_id)) $lead_dat_widget_lead_id = 0;
	JustID($lead_dat_widget_lead_id);

	$cond = ' and iLeadID='.$lead_dat_widget_lead_id;
	$q = "select * from lead_dat where 1 $cond order by dtTask desc, iLeadDatID desc";
}

$r = sql_query($q, 'SRV_STD_D.60');
$record_count = sql_num_rows($r);

if(!$is_lead_dat_widget)
{
	$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <?php
} // if(!$is_lead_dat_widget)
?>
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr -->
            <table id="tblshowcase" class="table table-striped table-hover">
              <thead>
                <tr>
                  <th width="2%">#</th>
                  <th width="10%">Date</th>
                  <th width="12%">Stage</th>
                  <th>Activity</th>
                  <th width="8%">&nbsp;</th>
                  <th width="10%">Date Entry</th>
                </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
{
	$LEAD_STATUS_ARR = GetXArrFromYID("select iLeadStatusID, vName from lead_status", '3');
//	$LEAD_MEET_USER_ARR = GetLeadMeetingUserArr();
	
	for($i=1, $last=''; $o = sql_fetch_object($r); $i++)
	{			
		$x_id = db_output($o->iLeadDatID);
		$x_dt = FormatDateForIMS($o->dtTask);
		$x_direction = $o->cDirection;
		$x_task = db_output($o->vTask);
		$x_desc = db_output($o->vDesc);
		$x_dtdeadline = FormatDateForIMS($o->dtDeadline);
		$x_stat = db_output($o->cStatus);

		$lead_id = $o->iLeadID;
		$u_name = (isset($USER_ARR[$o->iUID]))? $USER_ARR[$o->iUID]: 'Not Set';

		$ls_id = $o->iLeadStatusID;
		$ls_name = (isset($LEAD_STATUS_ARR[$ls_id]))? $LEAD_STATUS_ARR[$ls_id]: 'NA';
		$ls_icon = GetLeadStatusIcon($ls_id);
		$x_stat_str = GetStatusImageString('FLEAD_DAT', $x_stat, $x_id);
		
		$lmu_arr = GetXArrFromYID("select distinct(vName) from lead_meeting_users where iLeadDatID=$x_id");
		$lmu_str = (count($lmu_arr))? '('.implode(', ', $lmu_arr).')': '';
		// &is_popup=1" name="quick_popup" iframe_width="80%" iframe_height="80%
?>
                <tr>
                  <td align="right"><?php echo $i; ?>.</td>
                  <td><?php echo $x_dtdeadline; ?></td>
                  <td><?php echo $ls_name; ?></td>
                  <td><a href="lead_dat_edit.php?mode=E&id=<?php echo $x_id; ?>"><?php echo $x_task; ?></a> <?php echo $lmu_str; ?>
                    <div><em><b>my comments:</b> <?php echo $x_desc; ?></em></div></td>
                  <td align="center"><?php echo GetLeadDatDirectionStr($x_direction); ?></td>
                  <td><?php echo $x_dt; ?></td>
                </tr>
                <?php
	}
}
?>
              </tbody>
            </table>
            <?php
if(!$is_lead_dat_widget)
{
?>
          </div>
          <!-- /content-panel -->
        </div>
        <!-- /col-md-12 -->
      </div>
      <?php include_once("load.footer.php"); ?>
<?php
} // if(!$is_lead_dat_widget)
?>
