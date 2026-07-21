<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Properties';
$MEMORY_TAG = 'PROPERTY_DISP';

$disp_url = "property_disp.php";
$edit_url = "property_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$cmbdate = 'R';
$txtdfrom = date('d-m-Y', strtotime("-6 months"));
$txtdto = TODAY2;

$txtkeywords = '';
$cmbviewid = '0';
$cmbzoneid = '0';
$cmblocid = '0';
$cmbpropclassid = '0';
$txtpricerange = '';
$txtpricefrom = '0';
$txtpriceto = '0';
$txtarearange = '';
$cmbsold = 'N';
$cmbsort = 'P';
$cmbstatus = 'A';
$cmbfeat = '0';
$DATE_TYPE_ARR = array('R'=>'Registered', 'D'=>'Discussed', 'V'=>'Visited', 'S'=>'Sold');
$SORT_ARR = array('P'=>'Price', 'V'=>'View', 'Z'=>'Zone', 'L'=>'Location', 'C'=>'Classification', 'R'=>'Registered', 'D'=>'Discussed', 'V'=>'Visited', 'S'=>'Sold');

$record_count=0;
// price range
// date range (registered, discussed, visited, not discussed, not visited)

// sort by: view, zone, location, propclass, price, registered-newest, registered-oldest, discussed-most, discussed-least, visited-most, visited-least

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtkeywords = $_POST['txtkeywords'];
	$viewid = $_POST['cmbviewid'];
	$zoneid = $_POST['cmbzoneid'];
	$locid = $_POST['cmblocid'];
	$propclassid = $_POST['cmbpropclassid'];
	$pricerange = $_POST['txtpricerange'];
	$arearange = $_POST['txtarearange'];
	$sold = $_POST['cmbsold'];
	$sort = $_POST['cmbsort'];
	$status = $_POST['cmbstatus'];
	$feat = $_POST['cmbfeat'];
	$params = '&keywords='.$txtkeywords.'&viewid='.$viewid.'&zoneid='.$zoneid.'&locid='.$locid.'&propclassid='.$propclassid.'&pricerange='.$pricerange.'&arearange='.$arearange.'&sort='.$sort.'&sold='.$sold.'&status='.$status.'&feat='.$feat;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keywords'])) $txtkeywords = $_GET['keywords'];
	if(!empty($_GET['viewid'])) $cmbviewid = $_GET['viewid'];
	if(!empty($_GET['zoneid'])) $cmbzoneid = $_GET['zoneid'];
	if(!empty($_GET['locid'])) $cmblocid = $_GET['locid'];
	if(!empty($_GET['propclassid'])) $cmbpropclassid = $_GET['propclassid'];
	if(!empty($_GET['pricerange'])) $txtpricerange = $_GET['pricerange'];
	if(!empty($_GET['arearange'])) $txtarearange = $_GET['arearange'];
	if(!empty($_GET['sold'])) $cmbsold = $_GET['sold'];
	if(!empty($_GET['sort'])) $cmbsort = $_GET['sort'];
	if(!empty($_GET['status'])) $cmbstatus = $_GET['status'];
	if(!empty($_GET['feat'])) $cmbfeat = $_GET['feat'];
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
	
	list($cond_str, $match_str) = ParseKeywordSearch($txtkeywords);
	$cond .= $cond_str;
//	$cond .= " and (vComplexName like '%$txtkeywords%' or vLayout like '%$txtkeywords%' or vOverview like '%$txtkeywords%' or vAmenities like '%$txtkeywords%' or vLiabilitiesDesc like '%$txtkeywords%') ";
	$criteria .= ", Keyword: '$txtkeywords'" ;
}

if(!empty($cmbviewid) && isset($VIEW_ARR[$cmbviewid]))
{
	$execute_query = true;
	$cond .= " and p.iPropertyID in (select distinct(iPropertyID) from property_views where iViewID='$cmbviewid')";
	$criteria .= ', View: '.$VIEW_ARR[$cmbviewid]['text'];
}

if(!empty($cmbzoneid) && isset($ZONE_ARR[$cmbzoneid]))
{
	$execute_query = true;
	$cond .= " and p.iZoneID='$cmbzoneid'";
	$criteria .= ', Zone: '.$ZONE_ARR[$cmbzoneid]['text'];
}

if(!empty($cmblocid) && isset($LOC_ARR[$cmblocid]))
{
	$execute_query = true;
	$cond .= " and p.iLocID in (".implode(', ', GetRelevantLocationIdArr($cmblocid)).")";
	$criteria .= ', Location: '.$LOC_ARR[$cmblocid]['text'];
}

if(!empty($cmbpropclassid) && isset($PROPCLASS_ARR[$cmbpropclassid]))
{
	$execute_query = true;
//	$cond .= " and p.iPropClassID='$cmbpropclassid'";
	$cond .= " and p.iPropClassID in (".implode(', ', GetRelevantPropClassIdArr($cmbpropclassid)).")";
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
			
			$cond .= " and p.iPriceListed>='$price_from' and p.iPriceListed<='$price_to'";
			$criteria .= ', Price Range: '.$txtpricerange;
		}
	}
}

if(!empty($txtarearange))
{
	if(strpos($txtarearange, '-'))
	{
		$arearange = str_replace('sq.m', '', $txtarearange);
		list($area_from, $area_to) = explode('-', $arearange);
		JustNumeric($area_from);
		JustNumeric($area_to);
		
		$execute_query = true;
		if(!empty($area_from) || !empty($area_to))
		{
			$min_area_chosen = $area_from;
			$max_area_chosen = $area_to;
			
			$cond .= " and p.iArea>='$area_from' and p.iArea<='$area_to'";
			$criteria .= ', Area: '.$txtarearange;
		}
	}
}

if(isset($YN_ARR[$cmbsold]))
{
	$execute_query = true;
	$cond .= " and p.cSold = '$cmbsold' ";
	$criteria .= ', Sold: '.$YN_ARR[$cmbsold];
}

if(isset($PROPERTY_STATUS_ARR[$cmbstatus]))
{
	$execute_query = true;
	$cond .= " and p.cStatus = '$cmbstatus' ";
	$criteria .= ', Status: '.$PROPERTY_STATUS_ARR[$cmbstatus];
}

if(isset($YN_ARR[$cmbfeat]))
{
	$execute_query = true;
	$cond .= " and p.cFeature = '$cmbfeat' ";
	$criteria .= ', Hot Property: '.$YN_ARR[$cmbfeat];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = ': ';

if($is_keywords)
{
	$q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.iLocID, p.vLocation, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
			p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
			p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName, sum(i.iValue * match(i.vContent) against ('$match_str'))+1 as index_i 
			from property as p left join sys_index as i on p.iPropertyID=i.iRefID and i.cRefType='P' left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 
			where 1 $cond group by p.iPropertyID order by index_i desc, p.cFeature desc, p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
}
else
{
	$q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.iLocID, p.vLocation, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
			p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
			p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName 
			from property as p left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where 1 $cond order by p.cFeature desc, p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
}

$r = sql_query($q, 'CL_D.63');
$record_count = sql_num_rows($r);
$data_arr = sql_get_data($r);

$max_price = $max_area = 0;
$qx = "select max(iPriceListed), max(iArea) from property";
$rx = sql_query($qx, 'P_D.188');
if(sql_num_rows($rx))
	list($max_price, $max_area) = sql_fetch_row($rx);

$max_price = ceil($max_price/ 5)*5;
$max_area = ceil($max_area/ 100)*100;

if(empty($min_price_chosen) || !is_numeric($min_price_chosen)) $min_price_chosen = 0;
if(empty($max_price_chosen) || !is_numeric($max_price_chosen)) $max_price_chosen = $max_price;

if(empty($min_area_chosen) || !is_numeric($min_area_chosen))	$min_area_chosen = 0;
if(empty($max_area_chosen) || !is_numeric($max_area_chosen)) 	$max_area_chosen = $max_area;

$clientid_arr = data_get_field_arr($data_arr, 'iClientID');
$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
//DFA($_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG]);
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.$criteria; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success"> <i class="fa fa-plus"></i></button>
          </a>
        </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group" style="width:80%;">
                <input type="text" class="form-control opt_auto_multi" id="txtkeywords" name="txtkeywords" placeholder="Enter Location/ View/ Zone/ Classification/ Tags" value="<?php echo $txtkeywords; ?>" style="width:100%" opt_auto_src="auto_search" />
              </div>
              <button type="submit" class="btn btn-theme" title="Search Now!"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" title="Reset Search" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
			  <a href="#" class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></a>
            </div>
          </div>
        </div>
        <div id="div_search" class="row" style="display:none;">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group">
                <label class="lbl_txt" for="cmbviewid">View: </label>
                <?php echo FillCombo($cmbviewid, 'cmbviewid', 'COMBO2', '0', $VIEW_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbzoneid">Zone: </label>
                <?php echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmblocid">Location: </label>
                <?php echo FillCombo($cmblocid, 'cmblocid', 'COMBO2', '0', $LOC_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Type: </label>
                <?php echo FillCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO2', '0', $PROPCLASS_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbstatus">Status: </label>
                <?php echo FillCombo($cmbstatus, 'cmbstatus', 'COMBO', '0', $PROPERTY_STATUS_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbfeat">Hot Property: </label>
                <?php echo FillCombo($cmbfeat, 'cmbfeat', 'COMBO', '0', $YN_ARR); ?> </div>
				<div class="form-group">
                <label class="lbl_txt" for="cmbsold">Sold: </label>
                <?php echo FillCombo($cmbsold, 'cmbsold', 'COMBO', '0', $YN_ARR); ?> </div>
				<br clear="all" />
              <div class="form-group" style="display:none;">
                <label class="lbl_txt" for="cmbsort">Sort By: </label>
                <?php echo FillCombo($cmbsort, 'cmbsort', 'COMBO', '0', $SORT_ARR); ?> </div>
			  <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtpricerange">Price Range: </label>
                <input type="text" id="txtpricerange" name="txtpricerange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-range"></div>
              </div>
			  <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtarearange">Area : </label>
                <input type="text" id="txtarearange" name="txtarearange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-range-area"></div>
              </div>
            </div>
          </div>
        </div>
      </form>
      <br>
	<div class="row" id="property-list">
	  <?php
	  $properties_per_page = 8;
	  if ($record_count) {
		foreach ($data_arr as $i => $o) {
			if ($i >= $properties_per_page) break;
			echo BuildPropertyPanel($i + 1, $o, 'shortlist');
		}
	  }
	  ?>
	</div>
	<?php if ($record_count > $properties_per_page): ?>
	<div class="row">
	  <div class="col-md-12 text-center">
		<button id="load-more" class="btn btn-primary">Load More</button>
	  </div>
	</div>

	<script type="text/javascript">
	  let currentPage = 1;
	  const propertiesPerPage = <?php echo $properties_per_page; ?>;
	  const totalProperties = <?php echo $record_count; ?>;
	  const propertyList = document.getElementById('property-list');

	  // Pre-render all property panels in PHP
	  const panels = [
	    <?php
	      for ($i = 0; $i < $record_count; $i++) {
	          echo json_encode(BuildPropertyPanel($i + 1, $data_arr[$i], 'shortlist')) . ',';
	      }
	    ?>
	  ];

	  document.getElementById('load-more').addEventListener('click', function () {
		const start = currentPage * propertiesPerPage;
		const end = start + propertiesPerPage;

		for (let i = start; i < end && i < totalProperties; i++) {
			const tempDiv = document.createElement('div');
			tempDiv.innerHTML = panels[i];
			propertyList.appendChild(tempDiv.firstChild);
		}

		currentPage++;

		// Hide button if all properties are loaded
		if (currentPage * propertiesPerPage >= totalProperties) {
			this.style.display = 'none';
		}
	  });
	</script>
<?php endif; ?>

        <!-- /col-md-12 -->
      </div>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript">
$(function() {

	$('.show_tab').click(function () {		
		
		var this_obj = $(this);
		
		if(this_obj.hasClass('tab_active'))
		{
			this_obj.removeClass('tab_active');
			$('#'+this_obj.attr('id')+'_text').hide();
		}
		else
		{
			
			$('.tab_active').each(function (index) {
				$(this).removeClass('tab_active');
				$('#'+$(this).attr('id')+'_text').hide();
			});
			
			this_obj.addClass('tab_active');
			$('#'+this_obj.attr('id')+'_text').show();
		}
	});

	$( "#slider-range" ).slider({
		range: true,
		min: 0,
		max: <?php echo $max_price; ?>,
		values: [ <?php echo $min_price_chosen; ?>, <?php echo $max_price_chosen; ?> ],
		slide: function( event, ui ) {
			$( "#txtpricerange" ).val( "" + ui.values[ 0 ] + " Cr - " + ui.values[ 1 ] + " Cr" );
		}
	});

	$( "#slider-range-area" ).slider({
		range: true,
		min: 0,
		max: <?php echo $max_area; ?>,
		values: [ <?php echo $min_area_chosen ?>, <?php echo $max_area_chosen; ?> ],
		slide: function( event, ui ) {
			$( "#txtarearange" ).val( "" + ui.values[ 0 ] + " sq.m - " + ui.values[ 1 ] + " sq.m" );
		}
	});

	$( "#txtpricerange" ).val(  $( "#slider-range" ).slider( "values", 0 ) +
		"Cr - " + $( "#slider-range" ).slider( "values", 1 ) + " Cr");

	$( "#txtarearange" ).val(  $( "#slider-range-area" ).slider( "values", 0 ) +
		"sq.m - " + $( "#slider-range-area" ).slider( "values", 1 ) + " sq.m");
});
</script>
<?php
