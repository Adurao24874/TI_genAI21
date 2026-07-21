<?php
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Date in the past 
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // always modified 
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0"); // HTTP/1.1 
header("Pragma: no-cache"); // HTTP/1.0 
header("Content-type: application/csv");
header("Content-Disposition: attachment; filename=LEAD_REPORT[".time()."].csv");
require_once('./includes/common.php');

$disp_url = "rpt_lead_csv.php";
$MEMORY_TAG = 'rpt_lead';
$cmbdate = 'R';
$txtdfrom = date('d-m-Y', strtotime("-6 months"));
$txtdto = TODAY2;

$txtkeywords = '';
$cmbviewid = '0';
$cmbzoneid = '0';
$cmblocid = '0';
$cmbuid = '0';
$cmbpropclassid = '0';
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
$cmbstatus = '';

$LEADSOURCE_ARR = GetLeadSourceDetails();
$LEADSTATUS_ARR = GetLeadStatusDetails();
$SRC_ARR=GetLeadSource();
$STAGE_ARR=GetLeadStage();
$RATING_ARR=array(0,1,2,3,4,5);
$COLS_ARR = array('Date', 'Name Of the Client', 'Contact Number', 'Email', 'Source', 'Source Details', 'Current Stage', 'Interactions', 'Last Modified', 'Rating', 'Brief Requirements', 'Details Requirements', 'Budget', 'Property Visited', 'Visit Date', 'Follow Up');

if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{	
	SearchFromMemory($MEMORY_TAG, $disp_url);
	
	DFA($_GET);exit;
	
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
if(!empty($cmbsrcid) && !empty($txtpropid))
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
$data_arr = sql_get_data($r);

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

echo "Date,Name Of the Client,Contact Number,Email,Source,Source Details,Current Stage,Interactions,Last Modified, Rating,Brief Requirements,Details Requirements,Budget,Property Proposed,Visit Date,Follow Up" ."\n";
if($record_count)
{
	foreach($data_arr as $d)
	{	
		$phone_arr = array();
		if($d->vLandline!='')	$phone_arr[] = $d->vLandline;
		if($d->vMobile!='')	$phone_arr[] = $d->vMobile;
		$phone_str = (count($phone_arr))? implode(' ', $phone_arr): 'NA';
		
		$brief_reqd_str = 'Zone:'.(isset($ZONE_ARR[$d->iZoneID])? $ZONE_ARR[$d->iZoneID]['text']: NA);
		$brief_reqd_str .= 'Class:'.(isset($lead_propclass_arr[$d->iLeadID])? implode(',', $lead_propclass_arr[$d->iLeadID]): NA);
		$brief_reqd_str .= 'Location:'.(isset($lead_location_arr[$d->iLeadID])? implode(',', $lead_location_arr[$d->iLeadID]): NA);
		$brief_reqd_str .= 'View:'.(isset($lead_view_arr[$d->iLeadID])? implode(',', $lead_view_arr[$d->iLeadID]): NA);
		$lead_source=(isset($LEADSOURCE_ARR[$d->iLeadSourceID]))? $LEADSOURCE_ARR[$d->iLeadSourceID]['text']: NA;
		$lead_status=(isset($LEADSTATUS_ARR[$d->iLeadStatusID]))? $LEADSTATUS_ARR[$d->iLeadStatusID]['text']: NA;
				
		$follow_str = '';
		if(!empty($d->cReaction))
		{
			$follow_str = '['.$d->cReaction.']';
			if($d->vNotes!='')	$follow_str .= ' - '.$d->vNotes;
		}
		else
			$follow_str = 'NA';
		
		echo FormatDate($d->dtLead)
			.','.$d->vName
			.','.$phone_str
			.','.$d->vEmail
			.','.$lead_source
			.','.$d->vLeadSource
			.','.$lead_status
			.','.$d->ld_ctr
			.','.$d->dtLastActivity
			.','.$d->iScore
			.',"'.$brief_reqd_str.'"'
			.',"'.$d->vDetails .'"' 
			.','.SetRangeStr($d->iBudget_min, $d->iBudget_max, ' Cr')
			.','.$d->cCode
			.','.$d->dVisit
			.','.$follow_str."\n";
	}
}
?>