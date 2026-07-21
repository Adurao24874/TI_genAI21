<?php
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Date in the past 
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // always modified 
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0"); // HTTP/1.1 
header("Pragma: no-cache"); // HTTP/1.0 
header("Content-type: application/csv");
header("Content-Disposition: attachment; filename=PROPERTY_REPORT[".time()."].csv");
require_once('./includes/common.php');

$disp_url = "rpt_property_csv.php";
$MEMORY_TAG = 'rpt_property';

$txtkeyword = '';
$cmbapplicable = 'A';
$record_count=0;
$cond='';

$txtkeywords = '';
$txtclientid = '0';
$txtclientname = '';
$cmblocid='';
$txtowner='0';
$txtownername='';
$txtdfrom=MONTH_START2;
$txtdto=TODAY2;
$txtpropid='0';
$txtpropname='';

$txtsiteinspfrom='';
$txtsiteinspto='';
$txtsitevisitfrom='';
$txtsitevisitto='';

if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keywords'])) $txtkeywords = $_GET['keywords'];
	if(!empty($_GET['clientid'])) $txtclientid = $_GET['clientid'];
	if(!empty($_GET['loc'])) $cmblocid = $_GET['loc'];
	if(!empty($_GET['owner'])) $txtowner = $_GET['owner'];
	if(!empty($_GET['dfrom'])) $txtdfrom = $_GET['dfrom'];
	if(!empty($_GET['dto'])) $txtto = $_GET['dto'];
	if(!empty($_GET['propid'])) $txtpropid = $_GET['propid'];
	if(!empty($_GET['siteinspfrm'])) $txtsiteinspfrom = $_GET['siteinspfrm'];
	if(!empty($_GET['siteinspto'])) $txtsiteinspto = $_GET['siteinspto'];
	if(!empty($_GET['sitevisitfrom'])) $txtsitevisitfrom = $_GET['sitevisitfrom'];
	if(!empty($_GET['sitevisitto'])) $txtsitevisitto = $_GET['sitevisitto'];
	
	
	
}

$srch_style = $criteria = $cond = $match_str = '';
$is_keywords = false;

if(!empty($txtkeywords))
{
	$execute_query = $is_keywords = true;

	$cond .= " and (p.vOverview like '%$txtkeywords%') "; //  or c.vName like '%$txtkeywords%' or c.vEmail like '%$txtkeywords%' or c.vLandline like '%$txtkeywords%' or c.vMobile like '%$txtkeywords%'
	$criteria .= ", Keyword: '$txtkeywords'" ;
}

if(!empty($txtowner))
{
	$execute_query = true;
	$cond .= " and p.iClientID=$txtowner";
	$txtownername=GetXFromYID("select vName from client where iClientID=$txtowner");
	$criteria .= ',Owner: '.$txtownername;
	
}

if(!empty($cmblocid))
{
	$execute_query = true;
	$cond .= " and p.iLocID=$cmblocid";
	$criteria .= ', Stage: '.$LOC_ARR[$cmblocid]['text'];
}

if(!empty($txtclientid))
{
	$execute_query = true;
	$cond .= " and lp.iClientID=$txtclientid";
	$txtclientname=GetXFromYID("select vName from client where iClientID=$txtclientid");
	$criteria .= ',Client: '.$txtclientname;
}

if($txtdfrom!='' || $txtdto!='')
{
	$execute_query = true;
	$criteria .= ", Duration: ";
	
	if($txtdfrom!='')
	{
		$txtdfrom_ymd=ConvertFromDMYToYMD($txtdfrom);
		$cond .= " and DATE_FORMAT(p.dDor, '%Y-%m-%d')>='$txtdfrom_ymd'";
		$criteria .= ' From '.FormatDate($txtdfrom_ymd);
	}
	
	if($txtdto!='')
	{
		$txtdto_ymd=ConvertFromDMYToYMD($txtdto);
		$cond .= " and DATE_FORMAT(p.dDor, '%Y-%m-%d') <='$txtdto_ymd'";
		$criteria .= ' To '.FormatDate($txtdto_ymd);
	}
}

if($txtsiteinspfrom!='' || $txtsiteinspto!='')
{
	if($txtsiteinspfrom!='')
	{
		$txtsiteinspfrom_ymd=ConvertFromDMYToYMD($txtsiteinspfrom);
		$cond .= " and DATE_FORMAT(p.dInspection, '%Y-%m-%d') >='$txtsiteinspfrom_ymd'";
		$criteria .= ' Site Inspection From: '.FormatDate($txtsiteinspfrom_ymd);
	}
	
	if($txtsiteinspto!='')
	{
		$txtsiteinspto_ymd=ConvertFromDMYToYMD($txtsiteinspto);
		$cond .= " and DATE_FORMAT(p.dInspection, '%Y-%m-%d') <='$txtsiteinspto_ymd'";
		$criteria .= ' Site Inspection To: '.FormatDate($txtsiteinspto_ymd);
	}
}

if($txtsitevisitfrom!='' || $txtsitevisitto!='')
{
	if($txtsitevisitfrom!='')
	{
		$txtsitevisitfrom_ymd=ConvertFromDMYToYMD($txtsitevisitfrom);
		$cond .= " and DATE_FORMAT(lp.dVisit, '%Y-%m-%d') >='$txtsitevisitfrom_ymd'";
		$criteria .= ' Site Visit From: '.FormatDate($txtsitevisitfrom_ymd);
	}
	
	if($txtsitevisitto!='')
	{
		$txtsitevisitto_ymd=ConvertFromDMYToYMD($txtsitevisitto);
		$cond .= " and DATE_FORMAT(lp.dVisit, '%Y-%m-%d') <='$txtsitevisitto_ymd'";
		$criteria .= ' Site Visit To: '.FormatDate($txtsitevisitto_ymd);
	}
}

if(!empty($txtpropid) )
{
	$execute_query = true;
	$cond .= " and p.iPropertyID=$txtpropid";
	$txtpropname=GetXFromYID("select cCode from property where iPropertyID=$txtpropid");
	$criteria .= ',Property: '.$txtpropname;
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select p.iPropertyID, p.dDor, p.cCode, p.iClientID as property_ownerid, p.iLocID, p.vOverview, p.iPropClassID, p.iZoneID, p.iLocID, p.vLocation, p.iUID_Inspected, p.dInspection,
		lp.iClientID as lead_property_clientid, lp.dVisit, c.vName as owner, c2.vName as client, lp.cReaction, lp.vNotes 
		from property as p left outer join client as c on p.iClientID=c.iClientID 
		left outer join lead_property as lp on lp.iPropertyID=p.iPropertyID 
		join client as c2 on lp.iClientID=c2.iClientID 
		where 1 $cond and p.cStatus='A'  ";//
$r = sql_query($q, 'VIEW_D.60');
$record_count = sql_num_rows($r);
$data_arr=sql_get_data($r);

$propertyid_arr=$property_views_arr=array();
foreach($data_arr as $data)
	$propertyid_arr[$data->iPropClassID]=$data->iPropClassID;

if(count($propertyid_arr))
{
	$propertyid_arr = implode(", ",$propertyid_arr);
	$q = "select pv.iPropertyID , pv.iViewID, gv.vName from property_views as pv join gen_view as gv on pv.iViewID=gv.iViewID where pv.iPropertyID in ($propertyid_arr)";
	$r = sql_query($q, 'VIEW_D.60');
	while(list($x_id, $y_id, $y_name) = sql_fetch_row($r))
		$property_views_arr[$x_id][$y_id] = $y_name;
}

echo "Date,Code,Name Of the Owner,Location of the property,Brief requirements,Detailed requirements,Inspection Date,Inspected By,Send Proposals to,Visit Date,Clients it was shown to,Follow-up/Feedback"."\n";


if($record_count)
{
	foreach($data_arr as $d)
	{	
		$brief_reqd_str = 'Zone:'.(isset($ZONE_ARR[$d->iZoneID])? $ZONE_ARR[$d->iZoneID]['text']: NA);
		$brief_reqd_str .= ' Class:'.(isset($PROPCLASS_ARR[$d->iPropClassID])? implode(', ', $PROPCLASS_ARR[$d->iPropClassID]): NA);
		$brief_reqd_str .= ' Location: '.(isset($d->vLocation)? $d->vLocation: NA);
		$brief_reqd_str .= ';  '.(isset($LOC_ARR[$d->iLocID])? $LOC_ARR[$d->iLocID]['text']: NA);
		
		$brief_reqd_str .= ' View: '.(isset($property_views_arr[$d->iPropertyID])? implode(', ', $property_views_arr[$d->iPropertyID]): NA);
		
		$follow_str = '';
		if(!empty($d->cReaction))
		{
			$follow_str = '['.$d->cReaction.']';
			if($d->vNotes!='')	$follow_str .= ' - '.$d->vNotes;
		}
		else
			$follow_str = 'NA';
				
		echo FormatDate($d->dDor)
		.','.$d->cCode
		.','.$d->owner
		.','.((isset($LOC_ARR[$d->iLocID]))? $LOC_ARR[$d->iLocID]['text']: NA)
		.',"'.$brief_reqd_str.'"'
		.',"'.$d->vOverview.'"'
		.','.$d->dInspection
		.','.(isset($USER_ARR[$d->iUID_Inspected])? $USER_ARR[$d->iUID_Inspected]['text']: NA)
		.',,'.$d->dVisit
		.',,'.$d->client
		.',"'.$follow_str.'"'
		."\n";
	}
}


?>