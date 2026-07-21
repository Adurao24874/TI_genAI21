<?php
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Date in the past 
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // always modified 
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0"); // HTTP/1.1 
header("Pragma: no-cache"); // HTTP/1.0 
header("Content-type: application/csv");
header("Content-Disposition: attachment; filename=PROPERTY_LIST_REPORT[".time()."].csv");
require_once('./includes/common.php');

$disp_url = "rpt_property_list_csv.php";
$MEMORY_TAG = 'rpt_property_list';

$execute_query = $is_query = false;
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

if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	 SearchFromMemory($MEMORY_TAG, $disp_url);
}
if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keywords'])) $txtkeywords = $_GET['keywords'];
	if(!empty($_GET['clientid'])) $txtclientid = $_GET['clientid'];
	if(!empty($_GET['loc'])) $cmblocid = $_GET['loc'];
	if(!empty($_GET['owner'])) $txtowner = $_GET['owner'];
	if(!empty($_GET['dfrom'])) $txtdfrom = $_GET['dfrom'];
	if(!empty($_GET['dto'])) $txtto = $_GET['dto'];
	if(!empty($_GET['propid'])) $txtpropid = $_GET['propid'];
	if(!empty($_GET['cols'])) $chkcols = explode(',', $_GET['cols']);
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
	$criteria .= ', Owner: '.$txtownername;
	
}

if(!empty($cmblocid))
{
	$execute_query = true;
	$cond .= " and p.iLocID=$cmblocid";
	$criteria .= ', Stage: '.$LOC_ARR[$cmblocid]['text'];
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
if(!empty($txtpropid) )
{
	$execute_query = true;
	$cond .= " and p.iPropertyID=$txtpropid";
	$txtpropname = GetXFromYID("select cCode from property where iPropertyID=$txtpropid");
	$criteria .= ', Property: '.$txtpropname;
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select p.iPropertyID, p.dDor, p.cCode, p.iClientID as property_ownerid, p.iLocID, p.vOverview, p.iPropClassID, p.iZoneID, p.iLocID, p.vLocation, p.iUID_Inspected, p.dInspection, c.vName as owner
		from property as p left outer join client as c on p.iClientID=c.iClientID 
		where 1 $cond and p.cStatus='A'  ";//
$r = sql_query($q, 'RPT_P2.122');
$record_count = sql_num_rows($r);
$data_arr=sql_get_data($r);
//DFA($data_arr);exit;
$propertyid_arr=$property_views_arr=array();
foreach($data_arr as $data)
	$propertyid_arr[$data->iPropClassID]=$data->iPropClassID;

if(count($propertyid_arr))
{
	$propertyid_arr = implode(", ",$propertyid_arr);
	$q = "select pv.iPropertyID , pv.iViewID, gv.vName from property_views as pv join gen_view as gv on pv.iViewID=gv.iViewID where pv.iPropertyID in ($propertyid_arr)";
	$r = sql_query($q, 'RPT_P2.134');
	while(list($x_id, $y_id, $y_name) = sql_fetch_row($r))
		$property_views_arr[$x_id][$y_id] = $y_name;
}


echo "Date,Code,Name Of the Owner,Location of the property,Brief details,Details,Inspection Date,Inspected By"."\n";


if($record_count)
{
	foreach($data_arr as $d)
	{	
		//DFA($d);//exit;
		$brief_reqd_str = 'Zone: '.(isset($ZONE_ARR[$d->iZoneID])? $ZONE_ARR[$d->iZoneID]['text']: NA);
		$brief_reqd_str .= ' Class: '.(isset($PROPCLASS_ARR[$d->iPropClassID])? implode(', ', $PROPCLASS_ARR[$d->iPropClassID]): NA);
		$brief_reqd_str .= ' Location:  '.(isset($d->vLocation)? $d->vLocation: NA);
		$brief_reqd_str .= ';  '.(isset($LOC_ARR[$d->iLocID])? $LOC_ARR[$d->iLocID]['text']: NA);		
		$brief_reqd_str .= ' View: '.(isset($property_views_arr[$d->iPropertyID])? implode(', ', $property_views_arr[$d->iPropertyID]): NA);
				
		echo FormatDate($d->dDor)
		.','.$d->cCode
		.','.$d->owner
		.','.(isset($LOC_ARR[$d->iLocID])? $LOC_ARR[$d->iLocID]['text']: NA)
		.',"'.$brief_reqd_str.'"'
		.',"'.$d->vOverview .'"'
		.','.FormatDate($d->dInspection)
		.','.(isset($USER_ARR[$d->iUID_Inspected])? $USER_ARR[$d->iUID_Inspected]['text']: NA)
		."\n";
	}
}


?>