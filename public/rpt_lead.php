<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Enquiry Report';
$MEMORY_TAG = 'rpt_lead';

$disp_url = "rpt_lead.php";

/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbapplicable = 'A';
$record_count=0;

$txtkeywords = '';
$txtclientid = '0';
$txtclientname = '';
$cmbsrcid='';
$cmbstage='';
$cmbrating='';
$txtpropid='0';
$txtpropname='';
$txtratingrange = '';
$txtratingfrom = '0';
$txtratingto = '0';
$txtpricerange = '';
$txtpricefrom = '0';
$txtpriceto = '0';
$txtlastactivityfrom='';
$txtlastactivityto='';
$txtvisitfrom='';
$txtleadfrom='';
$txtleadto='';
$txtvisitto='';
$txtdfrom=MONTH_START2;
$txtdto=TODAY2;
$chkcols = array();


$LEADSOURCE_ARR = GetLeadSourceDetails();
$LEADSTATUS_ARR = GetLeadStatusDetails();
$SRC_ARR=GetLeadSource();
$STAGE_ARR=GetLeadStage();
$RATING_ARR=array(0,1,2,3,4,5);
$COLS_ARR = array('Date', 'Name Of the Client', 'Contact Number', 'Email', 'Source', 'Source Details', 'Current Stage', 'Interactions', 'Last Modified', 'Rating', 'Brief Requirements', 'Details Requirements', 'Budget', 'Property Visited', 'Visit Date', 'Follow Up');

$record_count=0;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$keywords = $_POST['txtkeywords'];
	$clientid = $_POST['txtclientid'];
	$srcid = $_POST['cmbsrcid'];
	$stage = $_POST['cmbstage'];
	$propid=$_POST['txtpropid'];
	$price = $_POST['txtpricerange'];
	$rating = $_POST['txtratingrange'];
	$dfrom=$_POST['txtdfrom'];
	$dto=$_POST['txtdto'];
	$lastacfrom=$_POST['txtlastactivityfrom'];
	$lastacto=$_POST['txtlastactivityto'];
	$visitfrom=$_POST['txtvisitfrom'];
	$visitto=$_POST['txtvisitto'];
	$leadfrom=$_POST['txtleadfrom'];
	$leadto=$_POST['txtleadto'];
	$cols = (isset($_POST['chkcols']))? implode(',',$_POST['chkcols']): 0;
	
	$params = '&keywords='.$keywords.'&clientid='.$clientid.'&srcid='.$srcid.'&stage='.$stage.'&propid='.$propid.'&propid='.$propid.'&price='.$price.'&rating='.$rating.'&dfrom='.$dfrom.'&dto='.$dto.'&cols='.$cols.'&lastacfrom='.$lastacfrom.'&visitfrom='.$visitfrom.'&leadfrom='.$leadfrom.'&leadto='.$leadto.'&lastacto='.$lastacto.'&visitto='.$visitto;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keywords'])) $txtkeywords = $_GET['keywords'];
	if(!empty($_GET['clientid'])) $txtclientid = $_GET['clientid'];
	if(!empty($_GET['srcid'])) $cmbsrcid = $_GET['srcid'];
	if(!empty($_GET['stage'])) $cmbstage = $_GET['stage'];
	if(!empty($_GET['propid'])) $txtpropid = $_GET['propid'];
	if(!empty($_GET['price'])) $txtpricerange = $_GET['price'];
	if(!empty($_GET['rating'])) $txtratingrange = $_GET['rating'];
	if(!empty($_GET['dfrom'])) $txtdfrom = $_GET['dfrom'];
	if(!empty($_GET['dto'])) $txtdto = $_GET['dto'];
	if(!empty($_GET['lastacfrom'])) $txtlastactivityfrom = $_GET['lastacfrom'];
	if(!empty($_GET['lastacto'])) $txtlastactivityto = $_GET['lastacto'];
	if(!empty($_GET['visitfrom'])) $txtvisitfrom = $_GET['visitfrom'];
	if(!empty($_GET['visitto'])) $txtvisitto = $_GET['visitto'];
	if(!empty($_GET['leadfrom'])) $txtleadfrom = $_GET['leadfrom'];
	if(!empty($_GET['leadto'])) $txtleadto = $_GET['leadto'];
	if(!empty($_GET['cols'])) $chkcols = explode(',', $_GET['cols']);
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
	$cond .= " and (l.vDetails like '%$txtkeywords%' or l.vNotes like '%$txtkeywords%' or c.vName like '%$txtkeywords%' or c.vEmail like '%$txtkeywords%' or c.vLandline like '%$txtkeywords%' or c.vMobile like '%$txtkeywords%') ";
	$criteria .= ", Keyword: '$txtkeywords'" ;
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

if($txtdfrom!='' || $txtdto!='')
{
	$execute_query = true;
	$criteria .= ", Leads Created : ";
	
	if($txtdfrom!='')
	{
		$txtdfrom_ymd=ConvertFromDMYToYMD($txtdfrom);
		$cond .= " and DATE_FORMAT(l.dtLead, '%Y-%m-%d')>='$txtdfrom_ymd'";
		$criteria .= ' From '.FormatDate($txtdfrom_ymd);
	}
	
	if($txtdto!='')
	{
		$txtdto_ymd=ConvertFromDMYToYMD($txtdto);
		$cond .= " and DATE_FORMAT(l.dtLead, '%Y-%m-%d') <='$txtdto_ymd'";
		$criteria .= ' To '.FormatDate($txtdto_ymd);
	}
}

if($txtlastactivityfrom!='' || $txtlastactivityto!='')
{
	if($txtlastactivityfrom!='')
	{
		$txtlastac_ymd=ConvertFromDMYToYMD($txtlastactivityfrom);
		$cond .= " and DATE_FORMAT(l.dtLastActivity, '%Y-%m-%d')>='$txtlastac_ymd'";
		$criteria .= ' Last Activity: '.FormatDate($txtlastac_ymd);
	}
	
	if($txtlastactivityto!='')
	{
		$txtlastacto_ymd=ConvertFromDMYToYMD($txtlastactivityto);
		$cond .= " and DATE_FORMAT(l.dtLastActivity, '%Y-%m-%d')<='$txtlastacto_ymd'";
		$criteria .= ' Last Activity: '.FormatDate($txtlastacto_ymd);
	}
}	

if($txtvisitfrom!='' || $txtvisitto!='')
{
	if($txtvisitfrom!='')
	{
		$txtvisitfrom_ymd=ConvertFromDMYToYMD($txtvisitfrom);
		$cond .= " and DATE_FORMAT(lp.dVisit, '%Y-%m-%d')>='$txtvisitfrom_ymd'";
		$criteria .= ' Visit From: '.FormatDate($txtvisitfrom_ymd);
	}
	
	if($txtvisitto!='')
	{
		$txtvisitto_ymd=ConvertFromDMYToYMD($txtvisitto);
		$cond .= " and DATE_FORMAT(lp.dVisit, '%Y-%m-%d')<='$txtvisitto_ymd'";
		$criteria .= ' Visit To: '.FormatDate($txtvisitto_ymd);
	}
}


if(!empty($txtclientid))
{
	$execute_query = true;
	$cond .= " and c.iClientID=$txtclientid";
	$txtclientname=GetXFromYID("select vName from client where iClientID=$txtclientid");
	$criteria .= ',Client: '.$txtclientname;
}
if(!empty($cmbstage))
{
	$execute_query = true;
	$cond .= " and l.iLeadStatusID=$cmbstage";
	$criteria .= ', Stage: '.$LEADSTATUS_ARR[$cmbstage]['text'];
}
if(!empty($cmbsrcid))
{
	$execute_query = true;
	$cond .= " and l.iLeadSourceID=$cmbsrcid";
	$criteria .= ', Source: '.GetXFromYID("select vName from gen_leadsource where iLeadSourceID=$txtpropid");
}

if(!empty($txtpropid))
{
	$execute_query = true;
	$cond .= " and lp.iPropertyID=$txtpropid";
	$txtpropname=GetXFromYID("select cCode from property where iPropertyID=$txtpropid");
	$criteria .= ', Property: '.$txtpropname;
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

if(!count($chkcols)) $chkcols = array_keys($COLS_ARR);

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$max_price = GetXFromYID("select max(iPriceListed) from property");
if(empty($max_price)) $max_price = 0;
$max_price = ceil($max_price/ 5)*5;

if(empty($min_price_chosen)) $min_price_chosen = 0;
if(empty($max_price_chosen)) $max_price_chosen = $max_price;

if(empty($min_rating_chosen)) $min_rating_chosen = 0;
if(empty($max_rating_chosen)) $max_rating_chosen = 5;

$q = "select l.iLeadID, l.dtLead,c.iClientID,c.vName, c.vLandline, c.vMobile, c.vEmail, l.iLeadSourceID, l.vLeadSource, l.iLeadStatusID, count(*) as ld_ctr, l.dtLastActivity, l.iScore, l.iZoneID, l.vDetails, l.iBudget_min, l.iBudget_max, 
		lp.iPropertyID, lp.cReaction, lp.vNotes, lp.dVisit, p.cCode 
		from lead_dat as ld join leads as l on l.iLeadID=ld.iLeadID 
		join client as c on c.iClientID=l.iClientID 
		left outer join lead_property as lp on lp.iLeadID=l.iLeadID 
		left outer join property as p on lp.iPropertyID=p.iPropertyID
		where 1 $cond
		group by l.iLeadID, lp.iPropertyID ";
$q = "select l.iLeadID, l.dtLead,c.iClientID,c.vName, c.vLandline, c.vMobile, c.vEmail, l.iLeadSourceID, l.vLeadSource, l.iLeadStatusID, count(*) as ld_ctr, l.dtLastActivity, l.iScore, l.iZoneID, l.vDetails, l.iBudget_min, l.iBudget_max, 
		lp.iPropertyID, lp.cReaction, lp.vNotes, lp.dVisit, p.cCode 
		from lead_dat as ld join leads as l on l.iLeadID=ld.iLeadID 
		join client as c on c.iClientID=l.iClientID 
		join lead_property as lp on lp.iLeadID=l.iLeadID 
		join property as p on lp.iPropertyID=p.iPropertyID
		where 1 $cond
		group by l.iLeadID, lp.iPropertyID ";
$r = sql_query($q, 'VIEW_D.60');
$record_count = sql_num_rows($r);
$data_arr=sql_get_data($r);

$leadid_arr = $lead_views_arr = $lead_propclass_arr = $lead_location_arr = array();
foreach($data_arr as $data)
	$leadid_arr[$data->iLeadID]=$data->iLeadID;

if(count($leadid_arr))
{
	$leadid_str = implode(", ",$leadid_arr);
	$q = "select lv.iLeadID as I, lv.iViewID, gv.vName from lead_views as lv join gen_view as gv on lv.iViewID=gv.iViewID where lv.iLeadID in ($leadid_str)";
	$r = sql_query($q, 'VIEW_D.60');
	while(list($x_id, $y_id, $y_name) = sql_fetch_row($r))
		$lead_views_arr[$x_id][$y_id] = $y_name;

	$q = "select lpc.iLeadID,lpc.iPropClassID,gpc.vName from lead_propclass as lpc join gen_propclass as gpc on lpc.iPropClassID=gpc.iPropClassID where lpc.iLeadID in ($leadid_str)";
	$r = sql_query($q, 'VIEW_D.60');
	while(list($x_id, $y_id, $y_name) = sql_fetch_row($r))
		$lead_propclass_arr[$x_id][$y_id] = $y_name;

	$q = "select ll.iLeadID,ll.iLocID,gl.vName from lead_locations as ll join gen_location as gl  on ll.iLocID=gl.iLocID where ll.iLeadID in ($leadid_str)";
	$r = sql_query($q, 'VIEW_D.60');
	while(list($x_id, $y_id, $y_name) = sql_fetch_row($r))
		$lead_location_arr[$x_id][$y_id] = $y_name;
}

// keywords (c.vName, c.vLandline, c.vMobile, c.vEmail, l.vDetails, lp.vNotes), date duration (from - to), client, source, stage, rating, budget, property
$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.$criteria; ?>
        <div class="pull-right">
          <button type="button" class="btn btn-success" title="CSV" onClick="GoToPage('<?php echo "rpt_lead_csv.php?srch_mode=MEMORY"; ?>');">CSV</button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group" style="width:80%;">
                <input type="text" class="form-control opt_auto_multi" id="txtkeywords" name="txtkeywords" placeholder="Text Search (client, landline, mobile, email, details, notes)" value="<?php echo $txtkeywords; ?>" style="width:100%" opt_auto_src="auto_search" />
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
                <label class="lbl_txt" for="cmbviewid">Client: </label>
                <input type="hidden" name="txtclientid" class="form-control" id="txtclientid" value="<?php echo $txtclientid; ?>" />
                <input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" opt_auto_src="auto_client" />
              </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbsrcid">Source: </label>
                <?php echo FillCombo($cmbsrcid, 'cmbsrcid', 'COMBO2', '0',$SRC_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbstage">Stage: </label>
                <?php echo FillCombo($cmbstage, 'cmbstage', 'COMBO2', '0', $LEADSTATUS_ARR); ?> </div>
              <div class="form-group">
                <label for="txtdfrom" class="lbl_txt">Lead Entry From :</label>
                <input id="txtdfrom" class="datepicker form-control"  value="<?php echo $txtdfrom; ?>" name="txtdfrom" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdfrom"><i class="fa fa-remove"></i></button>
              </div>
              <div class="form-group">
                <label for="txtdto" class="lbl_txt">To :</label>
                <input id="txtdto" class="datepicker form-control"  value="<?php echo FormatDate($txtdto, "U"); ?>" name="txtdto" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdto"><i class="fa fa-remove"></i></button>
              </div>
			  <div class="form-group" style="display:none;">
                <label for="txtleadfrom" class="lbl_txt">Lead Entry From:</label>
                <input id="txtleadfrom" class="datepicker form-control"  value="<?php echo FormatDate($txtleadfrom, "U"); ?>" name="txtleadfrom" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtleadfrom"><i class="fa fa-remove"></i></button>
                <label for="txtleadto" class="lbl_txt">Lead Entry To:</label>
                <input id="txtleadto" class="datepicker form-control"  value="<?php echo FormatDate($txtleadto, "U"); ?>" name="txtleadto" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtleadto"><i class="fa fa-remove"></i></button>
              </div>
			  <div class="form-group">
                <label for="txtlastactivityfrom" class="lbl_txt">Last Activity From :</label>
                <input id="txtlastactivityfrom" class="datepicker form-control"  value="<?php echo FormatDate($txtlastactivityfrom, "U"); ?>" name="txtlastactivityfrom" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtlastactivityfrom"><i class="fa fa-remove"></i></button>
                <label for="txtlastactivityto" class="lbl_txt"> To:</label>
                <input id="txtlastactivityto" class="datepicker form-control"  value="<?php echo FormatDate($txtlastactivityto, "U"); ?>" name="txtlastactivityto" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtlastactivityto"><i class="fa fa-remove"></i></button>
              </div>
			  <div class="form-group">
                <label for="txtvisitfrom" class="lbl_txt"> Visit From:</label>
                <input id="txtvisitfrom" class="datepicker form-control"  value="<?php echo FormatDate($txtvisitfrom, "U"); ?>" name="txtvisitfrom" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtvisitfrom"><i class="fa fa-remove"></i></button>
                <label for="txtvisitto" class="lbl_txt"> To:</label>
                <input id="txtvisitto" class="datepicker form-control"  value="<?php echo FormatDate($txtvisitto, "U"); ?>" name="txtvisitto" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtvisitto"><i class="fa fa-remove"></i></button>
              </div>
              <div class="form-group">
                <label class="lbl_txt" for="txtpropname">Property: </label>
                <input type="hidden" name="txtpropid" class="form-control" id="txtpropid" value="<?php echo $txtpropid; ?>" />
                <input type="text" name="txtpropname" class="form-control opt_auto" id="txtpropname" value="<?php echo $txtpropname; ?>" opt_id="txtpropid" opt_auto_src="auto_property" />
              </div>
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
              <br>
              <div class="form-group">
                <label class="lbl_txt">Columns: </label>
                <?php echo FillCheckboxList($chkcols, 'chkcols[]', $COLS_ARR, '2'); ?> </div>
            </div>
          </div>
        </div>
      </form>
      <br>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <table id="tblshowcase" class="table table-striped table-hover">
              <thead>
                <tr>
                  <?php
foreach($chkcols as $col_index)
{
	if(!isset($COLS_ARR[$col_index])) continue;
?>
                  <th><?php echo $COLS_ARR[$col_index]; ?></th>
                  <?php
}
?>
                </tr>
              </thead>
              <?php
if($record_count)
{
?>
              <tbody>
                <?php
	foreach($data_arr as $d)
	{
		$phone_arr = array();
		if($d->vLandline!='')	$phone_arr[] = $d->vLandline;
		if($d->vMobile!='')	$phone_arr[] = $d->vMobile;
		$phone_str = (count($phone_arr))? implode(', ', $phone_arr): '&nbsp;';
		
		$brief_reqd_str = '<strong>Zone:</strong> '.(isset($ZONE_ARR[$d->iZoneID])? $ZONE_ARR[$d->iZoneID]['text']: NA);
		$brief_reqd_str .= '; <strong>Class:</strong> '.(isset($lead_propclass_arr[$d->iLeadID])? implode(', ', $lead_propclass_arr[$d->iLeadID]): NA);
		$brief_reqd_str .= '; <strong>Location:</strong> '.(isset($lead_location_arr[$d->iLeadID])? implode(', ', $lead_location_arr[$d->iLeadID]): NA);
		$brief_reqd_str .= '; <strong>View:</strong> '.(isset($lead_view_arr[$d->iLeadID])? implode(', ', $lead_view_arr[$d->iLeadID]): NA);
		
		$follow_str = '';
		if(!empty($d->cReaction))
		{
			$follow_str = '['.$d->cReaction.']';
			if($d->vNotes!='')	$follow_str .= ' - '.$d->vNotes;
		}
		else
			$follow_str = '&nbsp;';
				?>
                <tr>
                  <?php	if(in_array(0, $chkcols)) { ?><td><?php echo FormatDate($d->dtLead);?></td><?php } ?>
                  <?php	if(in_array(1, $chkcols)) { ?><td><?php echo $d->vName;?></td><?php } ?>
                  <?php	if(in_array(2, $chkcols)) { ?><td><?php echo $phone_str;?></td><?php } ?>
                  <?php	if(in_array(3, $chkcols)) { ?><td><?php echo $d->vEmail;?></td><?php } ?>
                  <?php	if(in_array(4, $chkcols)) { ?><td><?php echo (isset($LEADSOURCE_ARR[$d->iLeadSourceID]))? $LEADSOURCE_ARR[$d->iLeadSourceID]['text']: NA;?></td><?php } ?>
                  <?php	if(in_array(5, $chkcols)) { ?><td><?php echo $d->vLeadSource;?></td><?php } ?>
                  <?php	if(in_array(6, $chkcols)) { ?><td><?php echo (isset($LEADSTATUS_ARR[$d->iLeadStatusID]))? $LEADSTATUS_ARR[$d->iLeadStatusID]['text']: NA;?></td><?php } ?>
                  <?php	if(in_array(7, $chkcols)) { ?><td><?php echo $d->ld_ctr;?></td><?php } ?>
                  <?php	if(in_array(8, $chkcols)) { ?><td><?php echo $d->dtLastActivity;?></td><?php } ?>
                  <?php	if(in_array(9, $chkcols)) { ?><td><?php echo $d->iScore;?></td><?php } ?>
                  <?php	if(in_array(10, $chkcols)) { ?><td><?php echo $brief_reqd_str;?></td><?php } ?>
                  <?php	if(in_array(11, $chkcols)) { ?><td><?php echo $d->vDetails;?></td><?php } ?>
                  <?php	if(in_array(12, $chkcols)) { ?><td><?php echo SetRangeStr($d->iBudget_min, $d->iBudget_max, ' Cr'); ?></td><?php } ?>
                  <?php	if(in_array(13, $chkcols)) { ?><td><a href="property_edit.php?mode=E&id=<?php echo $d->iPropertyID; ?>" target="_blank"><?php echo $d->cCode;?></a></td><?php } ?>
                  <?php	if(in_array(14, $chkcols)) { ?><td><?php echo FormatDate($d->dVisit); ?></td><?php } ?>
                  <?php	if(in_array(15, $chkcols)) { ?><td><?php echo $follow_str; ?></td><?php } ?>
                </tr>
                <?php
	}
?>
              </tbody>
              <?php
}
			?>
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
