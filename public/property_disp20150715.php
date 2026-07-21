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
$cmbstatus = '';
$cmbsort = 'P';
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
	$sort = $_POST['cmbsort'];
	$cmbstatus = 'A'; // $_POST['cmbstatus'];
	$params = '&keywords='.$txtkeywords.'&viewid='.$viewid.'&zoneid='.$zoneid.'&locid='.$locid.'&propclassid='.$propclassid.'&pricerange='.$pricerange.'&sort='.$sort.'&status='.$cmbstatus;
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
	if(!empty($_GET['sort'])) $cmbsort = $_GET['sort'];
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
			$cond .= " and p.iPriceListed>='$price_from' and p.iPriceListed<='$price_to'";
			$criteria .= ', Price Range: '.$txtpricerange;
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

/* $q_eat = "select e.*, sum(i.iValue * match(i.vContent) against ('$match_str'))+1 as index_i 
from eatouts as e, sys_index as i 
where e.iEatID=i.iRefID and i.cRefType='EAT' and e.cStatus='A' and (match(i.vContent) against ('$match_str') or ($like_str)) $cond 
group by e.iEatID
order by index_i desc, iRating desc, iHits desc, vName, iEatID";	// */
if($is_keywords)
{
	$q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
			p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
			p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName, sum(i.iValue * match(i.vContent) against ('$match_str'))+1 as index_i 
			from property as p left join sys_index as i on p.iPropertyID=i.iRefID and i.cRefType='P' left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 
			where 1 $cond group by p.iPropertyID order by index_i desc, p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
}
else
{
	$q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
			p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
			p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName 
			from property as p left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where 1 $cond order by p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
}

$r = sql_query($q, 'CL_D.63');
$record_count = sql_num_rows($r);
$data_arr = sql_get_data($r);

$max_price = GetXFromYID("select max(iPriceListed) from property");
$max_price = ceil($max_price/ 100)*100;

$clientid_arr = data_get_field_arr($data_arr, 'iClientID');
$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.$criteria; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success"> <i class="fa fa-plus"></i></button>
          </a>
          <button class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></button>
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
              <button type="submit" class="btn btn-theme"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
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
                <label class="lbl_txt" for="txtpricefrom">Price Range: </label>
                <?php echo FillCombo($cmbsort, 'cmbsort', 'COMBO', '0', $SORT_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Sort By: </label>
                <?php echo FillCombo($cmbsort, 'cmbsort', 'COMBO', '0', $SORT_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Price Range: </label>
                <input type="text" id="txtpricerange" name="txtpricerange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-range"></div>
              </div>
            </div>
          </div>
        </div>
      </form>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <table class="table table-striped table-hover">
              <thead>
                <tr>
                  <th><?php echo $record_count; ?> Records</th>
                </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
	foreach($data_arr as $i=>$o)
		echo BuildPropertyRow($i+1, $o, 'shortlist');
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
	$('.show_tab').click(function () {		
		var this_obj = $(this);
		
		$('.tab_active').each(function (index) {
			$(this).removeClass('tab_active');
			$('#'+$(this).attr('id')+'_text').hide();
		});
	
		this_obj.addClass('tab_active');
		$('#'+this_obj.attr('id')+'_text').show();
	});

	$( "#slider-range" ).slider({
		range: true,
		min: 0,
		max: <?php echo $max_price; ?>,
		values: [ 0, <?php echo $max_price; ?> ],
		slide: function( event, ui ) {
			$( "#txtpricerange" ).val( "" + ui.values[ 0 ] + " Cr - " + ui.values[ 1 ] + " Cr" );
		}
	});
	$( "#txtpricerange" ).val(  $( "#slider-range" ).slider( "values", 0 ) +
		"Cr - " + $( "#slider-range" ).slider( "values", 1 ) + " Cr");
});
</script>
<?php
function BuildPropertyRowX($x_id, $x_)
{
	$str = '';
	
	$str .= '<img src="'.(IsExistFile($x_pic, PROPERTY_UPLOAD)? PROPERTY_PATH.$x_pic: PROPERTY_PATH.'0.jpg').'" width="10%" class="pull-left" style="border-radius:5px;">';
	$str .= '<div style="border: 0px solid #f00;margin-left:10%;padding-left:5px;">';
	$str .= '  <div class="pull-right">';
	$str .= '    <h3><span class="label label-default" style="display:none;">Score:'.$x_rank.'</span></h3>';
	$str .= '  </div>';
	$str .= '  ' . ($i+1) . '. ' . $x_code_str . $x_desc_str . '<br>by<em>' . $client_name . '</em>';

	$notes_len = count($notes_arr);
	if($notes_len)
	{
		$str .= '  <div>';
		$str .= '    <div>';

		$is_first = true;
		foreach($notes_arr as $a_key=>$a)
		{
			if(!$is_first) $str .= ' | ';
			$is_first = false;

			$str .= '      <a href="#" id="tab'.$x_id.'_'.$a_key.'" class="show_tab">'.$a['tabs'].'</a>';
		}
		
		$str .= '    </div>';
		$str .= '    <div>';
			
		foreach($notes_arr as $a_key=>$a)
			$str .= '      <div id="tab'.$x_id.'_'.$a_key.'_text" style="display:none;">'.$a['text'].'</div>';

		$str .= '    </div>';
		$str .= '  </div>';
	}
	$str .= '</div>';

	return $str;
}
?>
