<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Users';
$MEMORY_TAG='GEN_USER_DISP';

$disp_url = "gen_user_disp.php";
$edit_url = "gen_user_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtname = '';
$cmbstatus = '';
$record_count=0;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtname = $_POST['txtname'];
	$cmbstatus = $_POST['cmbstatus'];
	
	$params = '&name='.$txtname.'&status='.$cmbstatus;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['name'])) $txtname = $_GET['name'];
	if(isset($_GET['status'])) $cmbstatus = $_GET['status'];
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

$q = "select * from gen_user where 1 $cond order by iLevel, vName";
$r = sql_query($q, 'USR_D.63');
$record_count = sql_num_rows($r);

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
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr -->
            <table class="table table-striped table-hover">
              <thead>
                <tr>
                  <th width="3%">#</th>
                  <th width="10%">Designation</th>
                  <th>Login</th>
                  <th><?php echo $record_count; ?> Record(s)</th>
                  <th>Contact Details</th>
                  <th width="15%">Last Login</th>
                  <th width="5%">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{			
		$x_id = db_output($o->iUID);
		$x_desg = $USER_LEVEL_ARR[$o->iLevel];
		$x_name = db_output($o->vName);
		$x_code = db_output($o->cCode) ;
		$x_email = db_output($o->vEmailID) ;
		$x_phone = db_output($o->vPhone) ;
		$x_lastupdate = ConvertFromYMDtoDMY(db_output($o->dtLastLogin),true);
		$x_stat = db_output($o->cStatus);

		$x_contact = ContactDetails($x_phone, $x_email, '');
		
		if($x_name=='') $x_name = '- undefined -';
		$x_stat_str = GetStatusImageString('GEN_USER', $x_stat, $x_id, $x_id);
		
		$x_name_str = ($is_admin || $sess_user_id==$x_id)? '<a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.$x_name.'</a>': $x_name;
?>
                <tr>
                  <td align="right"><?php echo $i; ?>.</td>
                  <td align="center"><?php echo $x_desg; ?></td>
                  <td align="center"><?php echo $x_code; ?></td>
                  <td><?php echo $x_name_str; ?></td>
                  <td><?php echo $x_contact; ?></td>
                  <td align="center"><?php echo $x_lastupdate; ?></td>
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
