<?php
require_once('./includes/common.php');
unset($USER_ARR[0]);
$PAGE_TITLE = 'Enquiries';
$MEMORY_TAG = 'LEAD';

$disp_url = "lead_disp.php";
$edit_url = "lead_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$cmbdate = 'R';
$txtdfrom = date('d-m-Y', strtotime("-6 months"));
$txtdto = TODAY2;
// $SOURCE_ARR=GetXArrFromYID("SELECT iLeadSourceID as id, vName as text from gen_leadsource WHERE cStatus='A'",3);

// DFA($SOURCE_ARR);
// exit;
$txtkeywords = '';
$cmbviewid = '0';
$cmbzoneid = '0';
$cmbsourceid = '0';
$cmblocid = '0';
$cmbuid = '0';
$cmbpropclassid = '0';
$txtratingrange = '';
$txtratingfrom = '0';
$txtratingto = '0';
$txtpricerange = '';
$txtpricefrom = '0';
$txtpriceto = '0';
$cmbstatus = '';
$DATE_TYPE_ARR = array('R'=>'Registered', 'D'=>'Discussed', 'V'=>'Visited', 'S'=>'Sold');
// $SORT_ARR = array('P'=>'Price', 'V'=>'View', 'Z'=>'Zone', 'L'=>'Location', 'C'=>'Classification', 'R'=>'Registered', 'D'=>'Discussed', 'V'=>'Visited', 'S'=>'Sold');

$record_count=0;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtkeywords = $_POST['txtkeywords'];
	$viewid = $_POST['cmbviewid'];
	$zoneid = $_POST['cmbzoneid'];
	$cmbsourceid = $_POST['cmbsourceid'];
	$locid = $_POST['cmblocid'];
	$uid = $_POST['cmbuid'];
	$propclassid = $_POST['cmbpropclassid'];
	$pricerange = $_POST['txtpricerange'];
	$ratingrange = $_POST['txtratingrange'];
	$cmbstatus = 'A'; // $_POST['cmbstatus'];
	$params = '&keywords='.$txtkeywords.'&viewid='.$viewid.'&zoneid='.$zoneid.'&cmbsourceid='.$cmbsourceid.'&locid='.$locid.'&uid='.$uid.'&propclassid='.$propclassid.'&pricerange='.$pricerange.'&ratingrange='.$ratingrange.'&status='.$cmbstatus;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keywords'])) $txtkeywords = $_GET['keywords'];
	if(!empty($_GET['viewid'])) $cmbviewid = $_GET['viewid'];
	if(!empty($_GET['zoneid'])) $cmbzoneid = $_GET['zoneid'];
	if(!empty($_GET['cmbsourceid'])) $cmbzoneid = $_GET['cmbsourceid'];
	if(!empty($_GET['locid'])) $cmblocid = $_GET['locid'];
	if(!empty($_GET['uid'])) $cmbuid = $_GET['uid'];
	if(!empty($_GET['propclassid'])) $cmbpropclassid = $_GET['propclassid'];
	if(!empty($_GET['pricerange'])) $txtpricerange = $_GET['pricerange'];
	if(!empty($_GET['ratingrange'])) $txtratingrange = $_GET['ratingrange'];
	if(!empty($_GET['status'])) $cmbstatus = $_GET['status'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

$srch_style = $criteria = $cond = $match_str = '';
$is_keywords = false;

if(!empty($txtkeywords))
{
	$execute_query = $is_keywords = true;
	
	//list($cond_str, $match_str) = ParseKeywordSearch($txtkeywords);
	//$cond .= $cond_str;
	$cond .= " and (l.vDetails like '%$txtkeywords%' or l.vNotes like '%$txtkeywords%' or c.vName like '%$txtkeywords%' or c.vEmail like '%$txtkeywords%' or c.vLandline like '%$txtkeywords%' or c.vMobile like '%$txtkeywords%') ";
	$criteria .= ", Keyword: '$txtkeywords'" ;
}

if(!empty($cmbviewid) && isset($VIEW_ARR[$cmbviewid]))
{
	$execute_query = true;
	$cond .= " and l.iViewID in (select distinct(iViewID) from lead_views where iViewID='$cmbviewid')";
	$criteria .= ', View: '.$VIEW_ARR[$cmbviewid]['text'];
}

if(!empty($cmbzoneid) && isset($ZONE_ARR[$cmbzoneid]))
{
	$execute_query = true;
	$cond .= " and l.iZoneID='$cmbzoneid'";
	$criteria .= ', Zone: '.$ZONE_ARR[$cmbzoneid]['text'];
}
if(!empty($cmbsourceid) && isset($SOURCE_ARR[$cmbsourceid]))
{
	$execute_query = true;
	$cond .= " and l.iLeadSourceID	='$cmbsourceid'";
	$criteria .= ', Source: '.$SOURCE_ARR[$cmbsourceid]['text'];
}
if(!empty($cmblocid) && isset($LOC_ARR[$cmblocid]))
{
	$execute_query = true;
	$cond .= " and l.iLocID in (".implode(', ', GetRelevantLocationIdArr($cmblocid)).")";
	$criteria .= ', Location: '.$LOC_ARR[$cmblocid]['text'];
}

if(!empty($cmbuid) && isset($USER_ARR[$cmbuid]))
{
	$execute_query = true;
	$cond .= " and l.iUID=$cmbuid";
	$criteria .= ', User: '.$USER_ARR[$cmbuid]['text'];
}

if(!empty($cmbpropclassid) && isset($PROPCLASS_ARR[$cmbpropclassid]))
{
	$execute_query = true;
//	$cond .= " and p.iPropClassID='$cmbpropclassid'";
	$cond .= " and l.iPropClassID in (".implode(', ', GetRelevantPropClassIdArr($cmbpropclassid)).")";
	$criteria .= ', Classification: '.$PROPCLASS_ARR[$cmbpropclassid]['text'];
}

if(!empty($txtpricerange))
{
	if(strpos($txtpricerange, '-'))
	{
		$pricerange = str_replace('Cr', '', $txtpricerange);
		list($price_from, $price_to) = explode('-', $pricerange);
		JustNumeric($price_from);
		JustNumeric($price_to);
		
		$execute_query = true;
		if(!empty($price_from) || !empty($price_to))
		{
			$min_price_chosen = $price_from;
			$max_price_chosen = $price_to;
			
			$cond .= " and l.iBudget_max>='$price_from' and l.iBudget_min<='$price_to'";
			$criteria .= ', Price Range: '.$txtpricerange;
		}
	}
}

if(!empty($txtratingrange))
{
	if(strpos($txtratingrange, '-'))
	{
		$ratingrange = str_replace('Cr', '', $txtratingrange);
		list($rating_from, $rating_to) = explode('-', $ratingrange);
		JustNumeric($rating_from);
		JustNumeric($rating_to);
		
		$execute_query = true;
		if(!empty($rating_from) || !empty($rating_to))
		{
			$min_rating_chosen = $rating_from;
			$max_rating_chosen = $rating_to;
			
			$cond .= " and l.iScore>='$rating_from' and l.iScore<='$rating_to'";
			$criteria .= ', Rating: '.$txtratingrange;
		}
	}
}

if(false && !empty($cmbstatus))
{
	$execute_query = true;
	$cond .= " and p.cStatus = '$cmbstatus' ";
	$criteria .= ', Status: '.$STATUS_ARR[$cmbstatus];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = ': ';

//$q = "select l.*, c.vName, c.vAddress, c.vLocation, c.vLandline, c.vMobile, c.vEmail from leads as l, client as c where l.iClientID=c.iClientID $cond order by dtLastActivity desc, dtLead desc, iLeadID desc";
$q = "select l.*, c.vName, c.vAddress, c.vLocation, c.vLandline, c.vMobile, c.vEmail, d.iDealID
		from leads as l left join client as c on l.iClientID=c.iClientID
		left outer join deal as d on l.iLeadID=d.iLeadID
		where 1 $cond order by dtLastActivity desc, dtLead desc, iLeadID desc";
$r = sql_query($q, 'LD_D.60');
$record_count = sql_num_rows($r);


$max_price = GetXFromYID("select max(iPriceListed) from property");
if(empty($max_price)) $max_price = 0;
$max_price = ceil($max_price/ 5)*5;

if(empty($min_price_chosen)) $min_price_chosen = 0;
if(empty($max_price_chosen)) $max_price_chosen = $max_price;


if(empty($min_rating_chosen)) $min_rating_chosen = 0;
if(empty($max_rating_chosen)) $max_rating_chosen = 5;

// $FRANCHISEE_ARR = GetXArrFromYID("select iFranchiseeID, vName from franchisee", '3');
$LEAD_STATUS_ARR = GetXArrfromYID("select iLeadStatusID,vName from lead_status where cStatus='A'",3);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
			<?php
// DFA($SOURCE_ARR);
// exit;
				?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.$criteria; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success"> <i class="fa fa-plus"></i></button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group" style="width:80%;">
                <input type="text" class="form-control opt_auto_multi" id="txtkeywords" name="txtkeywords" placeholder="Text Search" value="<?php echo $txtkeywords; ?>" style="width:100%" opt_auto_src="auto_search" />
              </div>
              <button type="submit" class="btn btn-theme" title="Search Now!"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" title="Reset Search" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
              <a href="#" class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></a> </div>
          </div>
        </div>
        <div id="div_search" class="row" style="display:none;">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group">
                <label class="lbl_txt" for="cmbviewid">View: </label>
                <?php echo FillCombo($cmbviewid, 'cmbviewid', 'COMBO2', '0', $VIEW_ARR); ?> </div>
              <div class="form-group"  style="display:none;">
	
                <label class="lbl_txt" for="cmbzoneid">Zone: </label>
                <?php echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); ?> </div>
				  <div class="form-group">
					<label class="lbl_txt" for="cmbsourceid">Source: </label>
					<?php echo FillCombo($cmbsourceid, 'cmbsourceid', 'COMBO2', '0', $SOURCE_ARR); ?>
				  </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmblocid">Location: </label>
                <?php echo FillCombo($cmblocid, 'cmblocid', 'COMBO2', '0', $LOC_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmblocid">Staff: </label>
                <?php echo FillCombo($cmbuid, 'cmbuid', 'COMBO2', '0', $USER_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Type: </label>
                <?php echo FillCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO2', '0', $PROPCLASS_ARR); ?> </div>
              <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtpricerange">Price Range: </label>
                <input type="text" id="txtpricerange" name="txtpricerange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-price-range"></div>
              </div>
              <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtratingrange">Rating Range: </label>
                <input type="text" id="txtratingrange" name="txtratingrange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-rating-range"></div>
              </div>
            </div>
          </div>
        </div>
      </form>
      <br>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr -->
			<div style="text-align: right;">
				<button type="button" class="btn btn-primary" onclick="bulkShortlist()">Add Selected to Cart</button>
			</div>

            <table class="table table-striped table-hover">
              <thead>
                <tr>
                  <!-- <th width="3%">#</th> -->
				 <th width="1%">
  <input type="checkbox" id="select_all" onclick="toggleAllLeads(this)" />
</th>

<th width="3%" style="text-align: right;">#</th>
                  <th width="3%">Date</th>
				
                  <th><?php echo $record_count; ?> Records</th>
                  <th width="20%">Staff</th>
                  <th width="8%">Last Activity</th>
                  <th width="8%">Stage</th>
                </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
	for($i=1; $o = sql_fetch_object($r); $i++)
		echo BuildLeadRow($i, $o, 'shortlist');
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
	$('.show_tab').click(function () {});

	$( "#slider-price-range" ).slider({
		range: true,
		min: 0,
		max: <?php echo $max_price; ?>,
		values: [ <?php echo $min_price_chosen; ?>, <?php echo $max_price_chosen; ?> ],
		slide: function( event, ui ) {
			$( "#txtpricerange" ).val( "" + ui.values[ 0 ] + " Cr - " + ui.values[ 1 ] + " Cr" );
		}
	});
	$( "#txtpricerange" ).val(  $( "#slider-price-range" ).slider( "values", 0 ) + "Cr - " + $( "#slider-price-range" ).slider( "values", 1 ) + " Cr");

	$( "#slider-rating-range" ).slider({
		range: true,
		min: 0,
		max: 5,
		values: [ <?php echo $min_rating_chosen; ?>, <?php echo $max_rating_chosen; ?> ],
		slide: function( event, ui ) {
			$( "#txtratingrange" ).val( "" + ui.values[ 0 ] + " - " + ui.values[ 1 ] + " " );
		}
	});
	$( "#txtratingrange" ).val(  $( "#slider-rating-range" ).slider( "values", 0 ) + " - " + $( "#slider-rating-range" ).slider( "values", 1 ));
});
</script>
<script>
function toggleAllLeads(source) {
  document.querySelectorAll('.lead_row_cb').forEach(cb => {
    cb.checked = source.checked;
  });
}

function bulkShortlist() {
  const selected = document.querySelectorAll('.lead_row_cb:checked');
  if (selected.length === 0) {
    alert('Please select at least one lead.');
    return;
  }

  selected.forEach(cb => {
    const leadId = cb.value;
    ShortList(null, 'L', leadId); // exactly like your cart button
  });

  alert('Selected leads added to shortlist.');
}

// Dynamically add checkboxes to each row (first column)
window.addEventListener('DOMContentLoaded', () => {
  const rows = document.querySelectorAll('table.table tbody tr');

  rows.forEach(row => {
    const leadLink = row.querySelector('a[href*="lead_edit.php?mode=E&id="]');
    if (leadLink) {
      const leadId = leadLink.href.split('id=')[1];

      const td = document.createElement('td');
      td.innerHTML = `<input type="checkbox" class="lead_row_cb" value="${leadId}" />`;
      row.insertBefore(td, row.firstChild);
    }
  });
});
</script>

