<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Address Book';
$MEMORY_TAG = 'CLIENT';

$disp_url = "client_disp.php";
$edit_url = "client_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbsourceid = '0';
$cmbstatus = '';
$record_count=0;
$LEAD_SOURCE_ARR = GetLeadSourceDetails();

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtkeyword = $_POST['txtkeyword'];
	$sourceid = $_POST['cmbsourceid'];
	$cmbstatus = $_POST['cmbstatus'];
	
	$params = '&keyword='.$txtkeyword.'&status='.$cmbstatus.'&sourceid='.$sourceid;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
	if(!empty($_GET['sourceid'])) $cmbsourceid = $_GET['sourceid'];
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
	$cond .= " and (vName like '%$txtkeyword%' or vAlias like '%$txtkeyword%' or vAddress like '%$txtkeyword%' or vLocation like '%$txtkeyword%' or vLandline like '%$txtkeyword%' or vMobile like '%$txtkeyword%' or vEmail like '%$txtkeyword%') ";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(!empty($cmbsourceid) && isset($LEAD_SOURCE_ARR[$cmbsourceid]))
{
	$execute_query = true;
	$cond .= " and iLSID='$cmbsourceid'"; // " and iLeadSourceID='$cmbsourceid'";
	$criteria .= ', Source: '.$LEAD_SOURCE_ARR[$cmbsourceid]['text'];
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

$q = "select * from client where 1 $cond order by vName";
$r = sql_query($q, 'SRV_D.60');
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
	  <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <input type="hidden" name="cmbsourceid" id="cmbsourceid" value="0" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group">
                <input type="text" class="form-control opt_auto_multi" id="txtkeyword" name="txtkeyword" placeholder="Text Search" value="<?php echo $txtkeyword; ?>" />
              </div>
			  <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Status: </label>
                <?php echo FillCombo($cmbstatus, 'cmbstatus', 'COMBO', '0', $STATUS_ARR); ?> </div>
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
                      <th width="3%">#</th>
                      <th><?php echo $record_count; ?> Records </th>
                      <th width="30%">Contact Details</th>
                      <th width="5%">Status</th>
                    </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{			
		$x_id = db_output($o->iClientID);
		$x_code = db_output($o->cCode);
		$x_name = db_output($o->vName);
		$x_mobile = db_output($o->vMobile);
		$x_phone = db_output($o->vLandline);
		$x_email = db_output($o->vEmail);
		$x_stat = db_output($o->cStatus);
				
		$x_contact = ContactDetails($x_phone, $x_mobile, $x_email);
		
		$x_name_str = $x_code.' - <a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.$x_name.'</a>';
		$x_stat_str = GetStatusImageString('CLIENT', $x_stat, $x_id);		
?>
                    <tr>
                      <td align="right"><?php echo $i; ?>.</td>
                      <td><?php echo $x_name_str; ?></td>
                      <td><?php echo $x_contact; ?></td>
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

