<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Lead';
$MEMORY_TAG = 'LEAD';

$disp_url = "lead_disp.php";
$edit_url = "lead_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbclientid = '0';
$cmbfranchiseeid = '0';
$cmbdatetype = 'dtStart';
$txtdfrom = '';
$txtdto = '';
$cmbleadstatusid = '';
$cmbprospect = '0';
$record_count=0;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$keyword = $_POST['txtkeyword'];
	$cmbclientid = $_POST['cmbclientid'];
	$cmbfranchiseeid = $_POST['cmbfranchiseeid'];
	$txtdfrom = $_POST['txtdfrom'];
	$txtdto = $_POST['txtdto'];
	$cmbleadstatusid = $_POST['cmbleadstatusid'];
	$status = $_POST['cmbprospect'];
	
	$params = '&keyword='.$txtkeyword.'&franchiseeid='.$cmbfranchiseeid.'&dfrom='.$txtdfrom.'&dto='.$txtdto.'&leadstatusid='.$cmbleadstatusid.'&clientid='.$cmbclientid.'&status='.$cmbprospect;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
	if(!empty($_GET['clientid'])) $cmbclientid = $_GET['clientid'];
	if(!empty($_GET['franchiseeid'])) $cmbfranchiseeid = $_GET['franchiseeid'];
	if(!empty($_GET['dfrom'])) $txtdfrom = $_GET['dfrom'];
	if(!empty($_GET['dto'])) $txtdto = $_GET['dto'];
	if(isset($_GET['leadstatusid'])) $cmbleadstatusid = $_GET['leadstatusid'];
	if(isset($_GET['status'])) $cmbprospect = $_GET['status'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

$srch_style = $criteria = $cond = '';

if(!empty($txtkeyword))
{
	$execute_query = true;
	$cond .= " and (vNotes like '%$txtkeyword%' OR vRemarks like '%$txtkeyword%') ";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(!empty($cmbfranchiseeid))
{
	$execute_query = true;
	$cond .= " and iFranchiseeID = '$cmbfranchiseeid' ";
	$criteria .= ', Franchisee: '.GetXFromYID("select vName from franchisee where iFranchiseeID=$cmbfranchiseeid");
}

if($txtdfrom!='' || $txtdto!='')
{
	$execute_query = true;
	$cond .= " and (";
	$criteria .= ', Duration: ';

	if($txtdfrom!='')
	{
		$cond .= "DATE_FORMAT(dtLead, '%Y-%m-%d')>='".ConvertFromDMYToYMD($txtdfrom)."'";
		$criteria .= ' '.$txtdfrom;
	}
	
	if($txtdfrom!='' && $txtdto!='')
	{
		$cond .= " and ";
		$criteria .= " to ";
	}

	if($txtdto!='')
	{
		$cond .= "DATE_FORMAT(dtLead, '%Y-%m-%d')<='".ConvertFromDMYToYMD($txtdto)."'";
		$criteria .= ' '.$txtdto;
	}

	$cond .= ")";
}

if(!empty($cmbleadstatusid))
{
	$execute_query = true;
	$cond .= " and iLeadStatusID = '$cmbleadstatusid' ";
	$criteria .= ', Lead Status: '.GetXFromYID("select vName from lead_status where iLeadStatusID=$cmbleadstatusid");
}

if(!empty($FLEAD_PROSPECT_ARR[$cmbprospect]))
{
	$execute_query = true;
	$cond .= " and cProspect = '$cmbprospect' ";
	$criteria .= ', Prospect For: '.$FLEAD_PROSPECT_ARR[$cmbprospect];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select l.*, c.vName, c.vAddress from lead as l, client as c where l.iClientID=c.iClientID $cond order by dtLastActivity desc, dtLead desc, iLeadID desc";
$r = sql_query($q, 'LD_D.60');
$record_count = sql_num_rows($r);

// $FRANCHISEE_ARR = GetXArrFromYID("select iFranchiseeID, vName from franchisee", '3');
$LEAD_STATUS_ARR = GetXArrfromYID("select iLeadStatusID,vName from lead_status where cStatus='A'",3);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success"> <i class="fa fa-plus"></i></button>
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
	for($i=1; $o = sql_fetch_object($r); $i++)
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
                  <td class="<?php echo $x_css; ?>"> <span class="pull-right"><button class="btn <?php echo ($is_this_lead_in_cart)? 'btn-danger': 'btn-success'; ?>" title="<?php echo ($is_this_lead_in_cart)? 'Remove From List': 'Add To List'; ?>" onclick="ShortList(this, 'L', <?php echo $x_id; ?>);"> <i class="fa fa-shopping-cart"></i> </button></span><a href="<?php echo $edit_url.'?mode=E&id='.$x_id; ?>"><?php echo $c_name; ?></a> @ <em><?php echo $c_address; ?></em>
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
          <!-- /content-panel -->
        </div>
        <!-- /col-md-12 -->
      </div>
      <?php include_once("load.footer.php"); ?>
