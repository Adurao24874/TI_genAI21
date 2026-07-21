<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'ShortList';
$MEMORY_TAG = 'GEN_VIEW';

$disp_url = "list_disp.php";
$edit_url = "list_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txttype = (!empty($_GET['type']))? $_GET['type']: 'P';
$txtkeyword = '';
$cmbstatus = '';
$record_count=0;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txttype = $_POST['txttype'];
	$txtkeyword = $_POST['txtkeyword'];
	$cmbstatus = $_POST['cmbstatus'];
	
	$params = '&type='.$txttype.'&keyword='.$txtkeyword.'&status='.$cmbstatus;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['type'])) $txttype = $_GET['type'];
	if(!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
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
	$cond .= " and (cType='$txttype') ";
	$criteria .= ", '".$LIST_TYPE_ARR[$txttype]."'" ;
}

if(!empty($txtkeyword))
{
	$execute_query = true;
	$cond .= " and (vName like '%$txtkeyword%') ";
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

$id_str = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr[$txttype]))? implode(', ', $_SESSION[PROJ_SESSION_ID]->list_cart_arr[$txttype]): 0;
// $q = "select l.*, c.vName, c.vAddress from lead as l, client as c where l.iClientID=c.iClientID and iLeadID in ($id_str) order by dtLastActivity desc, dtLead desc, iLeadID desc";
if($txttype=='L')
	$q = "select l.*, c.vName, c.vAddress, c.vLocation, c.vLandline, c.vMobile, c.vEmail, d.iDealID from lead as l left join client as c on l.iClientID=c.iClientID left outer join deal as d on l.iLeadID=d.iLeadID where l.iLeadID in ($id_str) order by dtLastActivity desc, dtLead desc, iLeadID desc";
else if($txttype=='P')
	$q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.iLocID, p.vLocation, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
			p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
			p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName 
			from property as p left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where p.iPropertyID in ($id_str) order by p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";

$r = sql_query($q, 'LIST_S.75');
$record_count = sql_num_rows($r);
$data_arr = sql_get_data($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> <a href="#">
          <button class="btn btn-info"> <i class="fa fa-plus"></i> Create PDF</button>
          </a> <a href="<?php echo $edit_url; ?>?mode=S&type=<?php echo $txttype; ?>" title="Add New Record">
          <button class="btn btn-success"> <i class="fa fa-plus"></i> New List</button>
          </a><a href="list_disp.php?type=<?php echo $txttype; ?>" title="View Lists">
          <button class="btn btn-default"> <i class="fa fa-plus"></i> View Lists</button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12 mt">
          <div class="row content-panel">
            <?php
$plist_count = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P']))? count($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P']): 0;
$llist_count = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L']))? count($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L']): 0;
?>
            <div class="panel-heading">
              <ul class="nav nav-tabs nav-justified">
                <li class="<?php if($txttype=='P') echo 'active'; ?>"> <a href="list_shortlist.php?type=P"><?php echo $plist_count; ?> Properties</a> </li>
                <li class="<?php if($txttype=='L') echo 'active'; ?>"> <a  href="list_shortlist.php?type=L"><?php echo $llist_count; ?> Leads</a> </li>
              </ul>
            </div>
            <!--/panel-heading -->
            <div class="panel-body">
              <div class="tab-content">
                <?php
if($txttype=='P')
{
?>
                <div id="property_list" class="tab-pane active">
                  <table class="table table-striped table-hover">
                    <thead>
                      <tr>
                        <th><?php echo $record_count; ?> Records</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php	
	if($record_count)
	{
		foreach($data_arr as $i=>$o)
			echo BuildPropertyRow($i+1, $o, 'shortlisted');
	}
?>
                    </tbody>
                  </table>
                </div>
                <?php
}

if($txttype=='L')
{
?>
                <div id="lead_list" class="tab-pane active">
                  <div class="row">
                    <table id="tblshowcase" class="table table-striped table-hover">
                      <thead>
                        <tr>
                          <th width="3%">#</th>
                          <th width="8%">Date</th>
                          <th>Lead Details</th>
                          <th width="8%">Last Activity</th>
                          <th width="8%">Stage</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php	
	if($record_count)
	{
		foreach($data_arr as $i=>$o)
		{			
			$x_id = $o->iLeadID;
			$x_dt = FormatDateForIMS($o->dtLead);
			$x_notes = db_output($o->vNotes);
			$x_dtlast = FormatDateForIMS($o->dtLastActivity);		
			$x_stat = db_output($o->cStatus);
			
			$c_id = $o->iClientID;
			$c_name = $o->vName;
			$c_address = $o->vAddress;
			
			$ls_id = $o->iLeadStatusID;
			$ls_name = (isset($LEAD_STATUS_ARR[$ls_id]))? $LEAD_STATUS_ARR[$ls_id]: 'NA';
			// $x_stat_str = GetLeadStatusIcon($ls_id, $ls_name);
	
			$x_css = ($x_stat!='A')? 'warning': 'success';
			$is_this_lead_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L'][$x_id]))? true: false;
	?>
                        <tr>
                          <td class="<?php echo $x_css; ?>" align="right"><?php echo $i; ?>.</td>
                          <td class="<?php echo $x_css; ?>"><?php echo $x_dt; ?></td>
                          <td class="<?php echo $x_css; ?>"><span class="pull-right">
                            <button class="btn btn-xs <?php echo ($is_this_lead_in_cart)? 'btn-danger': 'btn-success'; ?>" title="<?php echo ($is_this_lead_in_cart)? 'Remove From List': 'Add To List'; ?>" onclick="ShortList(this, 'L', <?php echo $x_id; ?>);"> <i class="fa fa-shopping-cart"></i> </button>
                            </span><a href="<?php echo 'lead_edit.php?mode=E&id='.$x_id; ?>"><?php echo $c_name; ?></a> @ <em><?php echo $c_address; ?></em>
                            <div><?php echo $x_notes; ?></div></td>
                          <td class="<?php echo $x_css; ?>"><?php echo $x_dtlast; ?></td>
                          <td class="<?php echo $x_css; ?>"><?php echo $ls_name; ?></td>
                        </tr>
                        <?php
		}
	}
?>
                      </tbody>
                    </table>
                  </div>
                </div>
                <?php
}
?>
              </div>
            </div>
          </div>
        </div>
        <!-- -->
      </div>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript">
$(function() {
	$('.show_tab').click(function () {		
		var this_obj = $(this);
		
		$('.tab_active').each(function (index) {
			$(this).removeClass('tab_active');
			$('#'+$(this).attr('id')+'_text').hide();
		});
	
		this_obj.addClass('tab_active');
		$('#'+this_obj.attr('id')+'_text').show();
	});
});
</script>
