<?php
##	GETCONNECTED	###################################################################################
$CON = GetConnected();
// $PAYROLL_HEAD_ID_BASIC = '1';
##	DYNAMIC DEFINES	###################################################################################
/* $q = "select iDashAlertPeriod, iSnoozeMins from settings";
$r = sql_query($q, 'DYN.07');
list($sett_alert_period, $sett_snooze_mins) = sql_fetch_row($r);	// */

/* $q = "select iLocID, vLocName, vLocTitle, cLocType, vLocAddress, vLocDescBill, cBatchDeactivationAge from sys_config";
$r = sql_query($q, 'DYN11');
list($sys_locid, $sys_locnm, $sys_loctitle, $sys_loctype, $sys_locaddr, $sys_locdescbill, $sys_batch_deactivation) = sql_fetch_row($r);
define('SYS_LOCID', $sys_locid);
define('SYS_LOCNAME', $sys_locnm);
define('SYS_LOCTITLE', $sys_loctitle);
define('SYS_LOCTYPE', $sys_loctype);
define('SYS_LOCADDRESS', $sys_locaddr);

define('BATCH_DEACTIVATION_DURATION',$sys_batch_deactivation); // no of days

define('SYS_LOCPHONE', '(0832) 2400000');
define('SYS_LOCEMAIL', 'info@ajays.com');
define('SYS_TINNO', '01234567890');
define('SYS_LSTNO', '1234 dt 1/1/80');
define('SYS_CSTNO', '2132 dt 1/1/80');

$IS_WAREHOUSE = $IS_OUTLET = false;
if(SYS_LOCTYPE=='W')	$IS_WAREHOUSE = true;
elseif(SYS_LOCTYPE=='O')	$IS_OUTLET = true;

$DEFAULT_LOCID = 1;	// */

define('SYS_LOCNAME', 'Goa');
define('SYS_LOCID', '1');

$LEADSTATUSID_NEW = 1;
$LEADSTATUSID_FOLLOWUP = 2;
$LEADSTATUSID_NEGOTIATION = 3;
$LEADSTATUSID_LEGAL = 4;
$LEADSTATUSID_SALE = 5;
$LEADSTATUSID_LOST = 6;
$LEADSTATUSID_COLD = 7;

$DEFAULT_STATEID = 1;
$DEFAULT_COUNTRYID = 1;
$DEFAULT_ACCGRPID = 1;

// $NEW_ITEM_CATID = 1;
// $NEW_ITEM_BRANDID = 1;
$GEN_TAX_VAT = 1;
$GEN_TAX_CST = 2;
$GEN_TAX_ARR = array('0'=>'None', '1'=>'VAT', '2'=>'CST');

 $PAYMODE_CASH = 1;
 $PAYMODE_DEBIT = 2;
// $PAYMODE_SODEXHO = 3;
 $PAYMODE_CREDIT = 4;
 $PAYMODE_CHEQUE = 5;
// $PAYMODE_TICKET = 6;
// $PAYMODE_ADVANCES = 7;

// $GENERAL_CUSTOMER = 1;
$UBOUND_VAL = 99999;

$ACCT_TRANSTYPE_DEBIT = 1;
$ACCT_TRANSTYPE_CREDIT = 2;

// $DAYCLOSE_TIME_DIFF_LIMIT = 5; // in mins

/*
// MAPUSA
$ACCTID_CASH_ACCOUNT = 34;
$ACCTID_PUR_ADJ = 414;
$ACCTID_HDFC_BANK = 453;
$ACCTID_COIN_ADJ = 416;
$ACCTID_DISCOUNT_AC = 420;	// */

// CnC Mapusa
// $ACCTID_CASH_ACCOUNT = 10014;

$ACCTYPE_PERSONAL = 1;
$ACCTYPE_ASSETS = 2;
$ACCTYPE_PROFIT_LOSS = 3;

$VIRTUAL_LOC_ARR = array(7);
$WORKING_HOURS_ARR = array(6=>'6 am', 7=>'7 am', 8=>'8 am', 9=>'9 am', 10=>'10 am', 11=>'11 am', 12=>'12 am', 13=>'1 pm', 14=>'2 pm', 15=>'3 pm', 16=>'4 pm', 17=>'5 pm', 18=>'6 pm', 19=>'7 pm', 20=>'8 pm', 21=>'9 pm', 22=>'10 pm', 23=>'11 pm', 24=>'12 pm');
$WORKING_HOURS_ARR = array(8=>'8 am', 9=>'9 am', 10=>'10 am', 11=>'11 am', 12=>'12 am', 13=>'1 pm', 14=>'2 pm', 15=>'3 pm', 16=>'4 pm', 17=>'5 pm', 18=>'6 pm', 19=>'7 pm', 20=>'8 pm', 21=>'9 pm');

// $PAYMODE_CHARGE_ARR = array('4'=>'2'); // 4 => Credit/Debit Cards Service Charge %

$USER_LEVEL_SUPER = '0';
$USER_LEVEL_ADMIN = '1';
$USER_LEVEL_SPECIAL = '2';
$USER_LEVEL_MANAGER = '3';
$USER_LEVEL_STAFF = '4';
$USER_ID_OWNER = 3;

/* $q = "select iDashDuration, iStockIndentCalcDuration, iStockIndentSuggestDuration from gen_settings";
$r = sql_query($q, 'DYN.11');
list($set_dash_duration, $si_calc_duration, $si_suggest_duration) = sql_fetch_row($r);
// define('DASH_DURATION_DAYS', $set_dash_duration);
define('DASH_DURATION', date('Y-m-d', strtotime('-'.$set_dash_duration.' days')));
define('SI_CALC_DURATION', $si_calc_duration);
define('SI_SUGGEST_DURATION', $si_suggest_duration);	// */

##	USER SESSION VARIABLES	###################################################################################
$logged = 0;
$is_sys_admin = $is_super_admin = $is_admin = $is_special = $is_manager = $is_staff = false;
$sess_info_str = '';

if(isset($_SESSION[PROJ_SESSION_ID]->log_stat)) // if the session variable has been set...
{	
	if($_SESSION[PROJ_SESSION_ID]->log_stat == "A")
	{
		$logged = 1;
		$sess_user_id = $_SESSION[PROJ_SESSION_ID]->user_id;
		$sess_user_name = $_SESSION[PROJ_SESSION_ID]->user_name;
		$sess_user_code = $_SESSION[PROJ_SESSION_ID]->user_code;
		$sess_user_level = $_SESSION[PROJ_SESSION_ID]->user_level;
		$sess_user_locid = $_SESSION[PROJ_SESSION_ID]->user_franchiseeid;
		$sess_user_sess = $_SESSION[PROJ_SESSION_ID]->sess;
		$sess_login_time = FormatDate($_SESSION[PROJ_SESSION_ID]->log_time, "B", 1);
		
		$sess_lhs_menu = $_SESSION[PROJ_SESSION_ID]->lhs_menu;

		switch($sess_user_level)
		{
			case $USER_LEVEL_SUPER: $is_super_admin = true;
			case $USER_LEVEL_ADMIN: $is_admin = true;
			case $USER_LEVEL_SPECIAL: $is_special = true;
			case $USER_LEVEL_MANAGER: $is_manager = true;
			case $USER_LEVEL_STAFF: $is_staff = true;
		}
		
		if($is_super_admin && !$sess_user_id) $is_sys_admin = true;
		if($is_super_admin && $sess_user_locid) $is_super_admin = false;
	}
	// $is_sys_admin = $is_super_admin = false;

	// echo "$is_super_admin = $is_admin = $is_manager";
	// $sess_user_access = GetUserPermissionArr($sess_user_id, $sess_user_level); // discarding this mech. upgrading to use just MENU_ARR [;D]
	$sess_user_access = true;
	$msg_unread_count = 0; // GetXFromYID("select count(*) from msg_dat where iRecipientID=$sess_user_id and cVisibility in ('B','R') and cStatus='P'");

//	$user_locid_cond = (!empty($sess_user_locid))? 'and iLocID='.$sess_user_locid: '';
	$GEN_LOC_ARR0 = $GEN_LOC_ARR = $GEN_LOCID_ARR = $GEN_LOC_ARR2 = array();
	
/*	$q = "select iLocID, vName from gen_location order by vName"; //  where 1 $user_locid_cond
	$r = sql_query($q, 'DYN.62');
	while(list($loc_id, $loc_name) = sql_fetch_row($r))
	{		
		$GEN_LOC_ARR0[$loc_id] = $loc_name;
		
		if(!$sess_user_locid || $sess_user_locid == $loc_id)
		{
			$GEN_LOC_ARR[$loc_id] = $loc_name;
			$GEN_LOCID_ARR[$loc_id] = $loc_id;
		}
		
		if(in_array($loc_id, $VIRTUAL_LOC_ARR))
			continue;

		$GEN_LOC_ARR2[$loc_id] = $loc_name;
	}
	
	$GEN_LOC_STR = 'All Locations';
	$GEN_LOCID_STR = '';
	
	if($sess_user_locid)
	{
		$GEN_LOC_STR = implode(', ', $GEN_LOC_ARR);
		$GEN_LOCID_STR = 'iLocID in ('.implode(', ', $GEN_LOCID_ARR).')';
	} // */
	
	$GEN_LOC_COUNT = count($GEN_LOC_ARR);
}

/*
.dropdown-menu.notifications li .notification-info i{background-color:#2bbce0}
.dropdown-menu.notifications li .notification-inverse i{background-color:#4f5259}
.dropdown-menu.notifications li .notification-brown i{background-color:#c0392b}
.dropdown-menu.notifications li .notification-indigo i{background-color:#8e44ad}
.dropdown-menu.notifications li .notification-orange i{background-color:#f39c12}
.dropdown-menu.notifications li .notification-sky i{background-color:#76c4ed}
.dropdown-menu.notifications li .notification-midnightblue i{background-color:#2c3e50}
.dropdown-menu.notifications li .notification-magenta i{background-color:#e73c68}
.dropdown-menu.notifications li .notification-green i{background-color:#16a085}
.dropdown-menu.notifications li .notification-purple i{background-color:#e044ab}
.dropdown-menu.notifications li .notification-grape i{background-color:#7a869c}
.dropdown-menu.notifications li .notification-gray i{background-color:#f7f8fa}
*/

##	SYS_SETTINGS	###################################################################################
$q = "select cType, vCode, cData, vValue from sys_settings where cStatus='A'";
$r = sql_query($q, 'DYN.30');
while(list($sys_type, $sys_code, $sys_data, $sys_value) = sql_fetch_row($r))
{
	if($sys_data=='I')
		$sys_value = intval($sys_value);
	else if($sys_data=='N')
		$sys_value = floatval($sys_value);
	else if($sys_data=='B')
		$sys_value = boolval($sys_value);
	else
		$sys_value = strval($sys_value); // C, D

	if($sys_type=='D') // define
		define($sys_code, $sys_value);
	else if($sys_type=='V') // variable
		${$sys_code} = $sys_value;
	else if($sys_type=='A') // arrays
	{
		$x = json_decode($sys_value);

		foreach($x as $key=>$val)
			${$sys_code}[$key] = $val;
	}
}






















##	DEFINED MENU ARRAYs	###################################################################################
$MENU_ARR[0] = array('TEXT'=>'Dashboard', 'HREF'=>'home.php', 'ICON'=>'fa fa-home', 'ICON_COLOR'=>'inverse', 'IS_SUB'=>false);
$MENU_ARR[1] = array('TEXT'=>'Enquiries', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-calendar', 'ICON_COLOR'=>'brown', 'IS_SUB'=>true); // icon-phone
// $MENU_ARR[2] = array('TEXT'=>'Leads &amp; Deals', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-hand-o-right', 'ICON_COLOR'=>'indigo', 'IS_SUB'=>true); // icon-envelope
$MENU_ARR[7] = array('TEXT'=>'Deals', 'HREF'=>'deal_disp.php', 'ICON'=>'fa fa-usd', 'ICON_COLOR'=>'magenta', 'IS_SUB'=>false);
$MENU_ARR[6] = array('TEXT'=>'Properties', 'HREF'=>'property_disp.php', 'ICON'=>'fa fa-building', 'ICON_COLOR'=>'magenta', 'IS_SUB'=>true);
$MENU_ARR[12] = array('TEXT'=>'Website Properties', 'HREF'=>'website_properties_disp.php', 'ICON'=>'fa fa-building', 'ICON_COLOR'=>'magenta', 'IS_SUB'=>false);
$MENU_ARR[3] = array('TEXT'=>'Lists', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-list', 'ICON_COLOR'=>'orange', 'IS_SUB'=>true); // icon-tasks
$MENU_ARR[10] = array('TEXT'=>'Mail', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-envelope', 'ICON_COLOR'=>'grape', 'IS_SUB'=>true);
$MENU_ARR[11] = array('TEXT'=>'Tasks', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-tasks', 'ICON_COLOR'=>'grape', 'IS_SUB'=>true);
$MENU_ARR[4] = array('TEXT'=>'Address Book', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-user', 'ICON_COLOR'=>'sky', 'IS_SUB'=>true); // icon-group
$MENU_ARR[5] = array('TEXT'=>'MIS', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-bar-chart-o', 'ICON_COLOR'=>'magenta', 'IS_SUB'=>true);
$MENU_ARR[8] = array('TEXT'=>'Masters', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-bookmark', 'ICON_COLOR'=>'purple', 'IS_SUB'=>true); // icon-list-ol
$MENU_ARR[9] = array('TEXT'=>'Settings', 'HREF'=>'javascript:;', 'ICON'=>'fa fa-cog', 'ICON_COLOR'=>'grape', 'IS_SUB'=>true); // icon-cogs
// DFA($MENU_ARR);

$MENU_ARR[0]['SUB'][0] = array('HREF'=>'auth.php');
$MENU_ARR[0]['SUB'][1] = array('HREF'=>'ajax.inc.php');
$MENU_ARR[0]['SUB'][2] = array('HREF'=>'auto_client.php');
$MENU_ARR[0]['SUB'][3] = array('HREF'=>'auto_lead.php');
$MENU_ARR[0]['SUB'][4] = array('HREF'=>'just_srch_fields.php');
$MENU_ARR[0]['SUB'][5] = array('HREF'=>'just2.php');
$MENU_ARR[0]['SUB'][6] = array('HREF'=>'index.php');
$MENU_ARR[0]['SUB'][7] = array('HREF'=>'auto_property.php');
$MENU_ARR[0]['SUB'][8] = array('HREF'=>'auto_search.php');
$MENU_ARR[0]['SUB'][9] = array('HREF'=>'auto_tags.php');
$MENU_ARR[0]['SUB'][10] = array('HREF'=>'auto_users.php');
$MENU_ARR[0]['SUB'][17] = array('HREF'=>'log_operations.php');
$MENU_ARR[0]['SUB'][18] = array('HREF'=>'deal_checklist_disp.php');
$MENU_ARR[0]['SUB'][0] = array('HREF'=>'auth_google.php');

$MENU_ARR[1]['SUB'][0] = array('TEXT'=>'Ongoing Enquiries', 'HREF'=>'lead_disp.php');
$MENU_ARR[1]['SUB'][0]['SUB'][1] = array('HREF'=>'lead_dat_disp.php');
$MENU_ARR[1]['SUB'][0]['SUB'][2] = array('HREF'=>'lead_dat_edit.php');
$MENU_ARR[6]['SUB'][1] = array('TEXT'=>'Hot Enquiries', 'HREF'=>'lead_disp.php?srch_mode=QUERY&ratingrange=4 - 5');
$MENU_ARR[1]['SUB'][1] = array('TEXT'=>'Create New', 'HREF'=>'lead_edit.php');
if(isset($sess_user_level) && $sess_user_level != 3)
{
$MENU_ARR[1]['SUB'][2] = array('TEXT'=>'Website Enquiries', 'HREF'=>'website_enquires_disp.php');
$MENU_ARR[1]['SUB'][2]['SUB'][2] = array('HREF'=>'website_enquires_view.php');
}


// $MENU_ARR[1]['SUB'][2] = array('TEXT'=>'Static Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=L&flag=S');
// $MENU_ARR[1]['SUB'][3] = array('TEXT'=>'Dynamic Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=L&flag=D');
// $MENU_ARR[1]['SUB'][4] = array('TEXT'=>'SOPs', 'HREF'=>'sop_disp.php');
// $MENU_ARR[1]['SUB'][4]['SUB'][0] = array('HREF'=>'sop_edit.php');

$MENU_ARR[4]['SUB'][1] = array('TEXT'=>'View All', 'HREF'=>'client_disp.php');
$MENU_ARR[4]['SUB'][0] = array('TEXT'=>'Create New', 'HREF'=>'client_edit.php');

$MENU_ARR[5]['SUB'][0] = array('TEXT'=>'Enquiry Report', 'HREF'=>'rpt_lead.php');
$MENU_ARR[5]['SUB'][2] = array('TEXT'=>'Enquiry List', 'HREF'=>'rpt_lead_list.php');
$MENU_ARR[5]['SUB'][3] = array('TEXT'=>'Property Report', 'HREF'=>'rpt_property.php');
$MENU_ARR[5]['SUB'][4] = array('TEXT'=>'Property List', 'HREF'=>'rpt_property_list.php');

$MENU_ARR[6]['SUB'][0] = array('TEXT'=>'View All', 'HREF'=>'property_disp.php');
$MENU_ARR[6]['SUB'][1] = array('TEXT'=>'Hot Properties', 'HREF'=>'property_disp.php?srch_mode=QUERY&feat=Y');
$MENU_ARR[6]['SUB'][2] = array('TEXT'=>'Create New', 'HREF'=>'property_edit.php');
$MENU_ARR[6]['SUB'][3] = array('HREF'=>'property_pics_add.php');
$MENU_ARR[6]['SUB'][4] = array('HREF'=>'property_pics_disp.php');
$MENU_ARR[6]['SUB'][5] = array('HREF'=>'property_pics_edit.php');
$MENU_ARR[6]['SUB'][6] = array('HREF'=>'property_pics_gallery.php');
$MENU_ARR[6]['SUB'][7] = array('HREF'=>'property_docs_add.php');
$MENU_ARR[6]['SUB'][8] = array('HREF'=>'property_docs_disp.php');
$MENU_ARR[6]['SUB'][9] = array('HREF'=>'property_docs_edit.php');

// $MENU_ARR[6]['SUB'][2] = array('TEXT'=>'Static Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=P&flag=S');
// $MENU_ARR[6]['SUB'][3] = array('TEXT'=>'Dynamic Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=P&flag=D');

$MENU_ARR[3]['SUB'][0]['SUB'][0] = array('HREF'=>'list_disp.php');
$MENU_ARR[3]['SUB'][0]['SUB'][1] = array('HREF'=>'list_edit.php');
$MENU_ARR[3]['SUB'][0]['SUB'][2] = array('HREF'=>'list_pdf.php');
$MENU_ARR[3]['SUB'][0]['SUB'][3] = array('HREF'=>'list_csv.php');
$MENU_ARR[3]['SUB'][1] = array('TEXT'=>'Static Enquiry Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=L&flag=S');
$MENU_ARR[3]['SUB'][2] = array('TEXT'=>'Dynamic Enquiry Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=L&flag=D');
$MENU_ARR[3]['SUB'][3] = array('TEXT'=>'Static Property Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=P&flag=S');
$MENU_ARR[3]['SUB'][4] = array('TEXT'=>'Dynamic Property Lists', 'HREF'=>'list_disp.php?srch_mode=QUERY&type=P&flag=D');

$MENU_ARR[8]['SUB'][0] = array('TEXT'=>'Special Requests', 'HREF'=>'gen_specialreq_disp.php');
$MENU_ARR[8]['SUB'][0]['SUB'][0] = array('HREF'=>'gen_specialreq_edit.php');
$MENU_ARR[8]['SUB'][1] = array('TEXT'=>'Property Classification', 'HREF'=>'gen_propclass_disp.php');
$MENU_ARR[8]['SUB'][1]['SUB'][0] = array('HREF'=>'gen_propclass_edit.php');
$MENU_ARR[8]['SUB'][2] = array('TEXT'=>'Approvals', 'HREF'=>'gen_approval_disp.php');
$MENU_ARR[8]['SUB'][2]['SUB'][0] = array('HREF'=>'gen_approval_edit.php');
$MENU_ARR[8]['SUB'][3] = array('TEXT'=>' Zones', 'HREF'=>'gen_zone_disp.php');
$MENU_ARR[8]['SUB'][3]['SUB'][0] = array('HREF'=>'gen_zone_edit.php');
$MENU_ARR[8]['SUB'][4] = array('TEXT'=>' Lead Sources', 'HREF'=>'gen_leadsource_disp.php');
$MENU_ARR[8]['SUB'][4]['SUB'][0] = array('HREF'=>'gen_leadsource_edit.php');
$MENU_ARR[8]['SUB'][5] = array('TEXT'=>' Views', 'HREF'=>'gen_view_disp.php');
$MENU_ARR[8]['SUB'][5]['SUB'][0] = array('HREF'=>'gen_view_edit.php');
$MENU_ARR[8]['SUB'][6] = array('TEXT'=>' Locations', 'HREF'=>'gen_location_disp.php');
$MENU_ARR[8]['SUB'][6]['SUB'][0] = array('HREF'=>'gen_location_edit.php');
$MENU_ARR[8]['SUB'][7] = array('TEXT'=>'Tags', 'HREF'=>"gen_tags_disp.php");
$MENU_ARR[8]['SUB'][7]['SUB'][0] = array('HREF'=>"gen_tags_edit.php");
$MENU_ARR[8]['SUB'][8] = array('TEXT'=>'SOP', 'HREF'=>"sops_disp.php");
$MENU_ARR[8]['SUB'][8]['SUB'][0] = array('HREF'=>"sops_edit.php");
$MENU_ARR[8]['SUB'][9] = array('TEXT'=>'Templates', 'HREF'=>"template_disp.php");
$MENU_ARR[8]['SUB'][9]['SUB'][0] = array('HREF'=>"template_edit.php");
$MENU_ARR[8]['SUB'][10] = array('TEXT'=>'Amenities', 'HREF'=>"gen_amenities_disp.php");
$MENU_ARR[8]['SUB'][10]['SUB'][0] = array('HREF'=>"gen_amenities_edit.php");
$MENU_ARR[8]['SUB'][11] = array('TEXT'=>'Sliders', 'HREF'=>"website_slider_disp.php");
$MENU_ARR[8]['SUB'][11]['SUB'][0] = array('HREF'=>"website_slider_edit.php");
$MENU_ARR[8]['SUB'][12] = array('TEXT'=>'Testimonials', 'HREF'=>"testimonials_disp.php");
$MENU_ARR[8]['SUB'][12]['SUB'][0] = array('HREF'=>"testimonials_edit.php");

$MENU_ARR[9]['SUB'][0] = array('TEXT'=>'Users', 'HREF'=>'gen_user_disp.php');
$MENU_ARR[9]['SUB'][0]['SUB'][0] = array('HREF'=>'gen_user_edit.php');
$MENU_ARR[9]['SUB'][1] = array('TEXT'=>'Configuration', 'HREF'=>"javascript:;"); // settings_edit.php
//$MENU_ARR[9]['SUB'][2] = array('TEXT'=>'Verify Accounts', 'HREF'=>"util_verify_accounts.php");
$MENU_ARR[9]['SUB'][3] = array('TEXT'=>'Database Health', 'HREF'=>"javascript:;"); // util_checkdb.php
// $MENU_ARR[9]['SUB'][4] = array('TEXT'=>'Account Mapping', 'HREF'=>"acct_mapping_disp.php");
// $MENU_ARR[9]['SUB'][4]['SUB'][0] = array('HREF'=>"acct_mapping_edit.php");

$MENU_ARR[10]['SUB'][0] = array('TEXT'=>'View All', 'HREF'=>'mail_disp.php');
// $MENU_ARR[10]['SUB'][1] = array('TEXT'=>'Sent List', 'HREF'=>'mail_disp.php');
$MENU_ARR[10]['SUB'][2] = array('TEXT'=>'Create New', 'HREF'=>'mail_edit.php');
$MENU_ARR[10]['SUB'][3] = array('TEXT'=>'View Templates', 'HREF'=>'template_disp.php');
$MENU_ARR[10]['SUB'][4] = array('HREF'=>'template_edit.php');

$MENU_ARR[11]['SUB'][0] = array('TEXT'=>'View All', 'HREF'=>'task_disp.php');
$MENU_ARR[11]['SUB'][2] = array('TEXT'=>'Create New', 'HREF'=>'task_edit.php');

if($is_sys_admin)
{
//	$MENU_ARR[6]['SUB'][4] = array('TEXT'=>'Just Scripts', 'HREF'=>'#', 'IS_SUB'=>true);
	$MENU_ARR[6]['SUB'][4]['SUB'][10] = array('TEXT'=>'* Query', 'HREF'=>'just_query.php');
	$MENU_ARR[6]['SUB'][4]['SUB'][12] = array('TEXT'=>'* Verify Accounts', 'HREF'=>'util_verify_accounts.php');
	$MENU_ARR[6]['SUB'][4]['SUB'][13] = array('HREF'=>'just_checkdb.php');
	$MENU_ARR[6]['SUB'][4]['SUB'][14] = array('HREF'=>'just_verify_stock.php');
	$MENU_ARR[6]['SUB'][4]['SUB'][15] = array('HREF'=>'just_verify_accounts.php');
}

$QUICK_LINK_MENU = array();
$QUICK_LINK_MENU[0] = array('HREF'=>"item_disp.php", 'TEXT'=>'Item Search');
$QUICK_LINK_MENU[1] = array('HREF'=>"acct_dayclosing_disp.php", 'TEXT'=>'Day Closing');
if($is_manager)
	$QUICK_LINK_MENU[2] = array('HREF'=>"sale_disp.php", 'TEXT'=>'Sales Register');
$QUICK_LINK_MENU[3] = array('HREF'=>"pur_gr_disp.php", 'TEXT'=>'Goods Receipts');
$QUICK_LINK_MENU[4] = array('HREF'=>"pur_po_disp.php", 'TEXT'=>'&nbsp; - New PO');
$QUICK_LINK_MENU[5] = array('HREF'=>"pur_gr_edit.php", 'TEXT'=>'&nbsp;- New GR');
$QUICK_LINK_MENU[6] = array('HREF'=>"stock_transfer_disp.php", 'TEXT'=>'Stock Transfers');
$QUICK_LINK_MENU[7] = array('HREF'=>"stock_transfer_edit.php?type=S", 'TEXT'=>'&nbsp;- Send Transfer');
$QUICK_LINK_MENU[8] = array('HREF'=>"ledger_disp.php", 'TEXT'=>'Ledgers');
$QUICK_LINK_MENU[9] = array('HREF'=>"acct_trans_edit.php?type=VP", 'TEXT'=>'&nbsp;- New Payment');
$QUICK_LINK_MENU[10] = array('HREF'=>"acct_trans_edit.php?type=VR", 'TEXT'=>'&nbsp;- New Receipt');


if($is_sys_admin)
{
	array_push($QUICK_LINK_MENU, array('TEXT'=>'* Just Query', 'HREF'=>'just_query.php'));
	array_push($QUICK_LINK_MENU, array('TEXT'=>'* Verify Stock', 'HREF'=>'just_verify_stock.php'));
	array_push($QUICK_LINK_MENU, array('TEXT'=>'* Verify Accounts', 'HREF'=>'just_verify_accounts.php'));
	array_push($QUICK_LINK_MENU, array('TEXT'=>'* Verify Database', 'HREF'=>'just_checkdb.php'));
}

##	USER ACCESS		###################################################################################
$_file_name = basename($_SERVER["SCRIPT_NAME"]);
$_file_module = GetFileModule($_file_name);

$LOGIN_EXCEPTION_ARR = array('index.php', 'auth.php','auth_google.php', 'logout.php', 'image_ai.php');

if(!in_array($_file_name, $LOGIN_EXCEPTION_ARR) && (!$logged)) // not found in menu -> (!$logged || $_file_module=='-1')
{
	// echo "<h1>$_file_name, $_file_module, $logged</h1>";
	ForceOut(9);
	exit;
}
##	SESSION->INFO	###################################################################################
$lbl_display = 'none'; // used for LBL_ERR
if($logged)
{
	$sess_info = (isset($_SESSION[PROJ_SESSION_ID]->info))? NotifyThis($_SESSION[PROJ_SESSION_ID]->info, 'info'): '';
	$sess_success_info = (isset($_SESSION[PROJ_SESSION_ID]->success_info))? NotifyThis($_SESSION[PROJ_SESSION_ID]->success_info, 'success'): '';
	$sess_error_info = (isset($_SESSION[PROJ_SESSION_ID]->error_info))? NotifyThis($_SESSION[PROJ_SESSION_ID]->error_info, 'error'): '';
	$sess_alert_info = (isset($_SESSION[PROJ_SESSION_ID]->alert_info))? NotifyThis($_SESSION[PROJ_SESSION_ID]->alert_info, 'alert'): '';

	$sess_info_str = $sess_info . $sess_success_info . $sess_error_info . $sess_alert_info;

	$lbl_display = ($sess_info!="")? '': 'none';
	$_SESSION[PROJ_SESSION_ID]->info="";
	$_SESSION[PROJ_SESSION_ID]->success_info="";
	$_SESSION[PROJ_SESSION_ID]->error_info="";
	$_SESSION[PROJ_SESSION_ID]->alert_info="";	// */
}
$PAGE_OPTION_STR = '';

if(empty($NO_PRELOAD))
{
	if(!isset($USER_ARR)) $USER_ARR = GetUserDetails();
	if(!isset($VIEW_ARR)) $VIEW_ARR = GetViewDetails();
	if(!isset($ZONE_ARR)) $ZONE_ARR = GetZoneDetails();
	if(!isset($SPREQ_ARR)) $SPREQ_ARR = GetSpecialReqDetails();
	if(!isset($LOC_ARR)) $LOC_ARR = GetLocationDetails();
	if(!isset($PROPCLASS_ARR)) $PROPCLASS_ARR = GetPropClassDetails();
	if(!isset($SOURCE_ARR)) $SOURCE_ARR = GetSourceDetails();
}

if(isset($sess_user_id))
	$sess_user_pic = (!empty($USER_ARR[$sess_user_id]['pic']) && IsExistFile($USER_ARR[$sess_user_id]['pic'], USER_UPLOAD))? USER_PATH.$USER_ARR[$sess_user_id]['pic']: false;

#######################################################################################################
function GetFileModule($_file_name)
{
	global $MENU_ARR;
	$str = '-1';
	$is_this_url = false;
	
	if(isset($MENU_ARR))
	{
		foreach($MENU_ARR as $M_CODE=>$M)
		{
			if(IsInThisMenuLevel($M, $_file_name))
			{
				$str = $M_CODE;
				break;
			}
		}
	}

	return strval($str);
}

function IsInThisMenuLevel($M, $_file_name)
{
	global $MENU_ARR;
	$x = false;
	
	if(isset($M['HREF']) && $M['HREF']==$_file_name)
	{
		$x = true;
	}
	else if(isset($M['SUB']) && is_array($M['SUB']))
	{
		foreach($M['SUB'] as $N_CODE=>$N)
		{
			$x = IsInThisMenuLevel($N, $_file_name);
			
			if($x)
				break;
		}
	}
	
	return $x; 
}

function NotifyThis($text, $mode='alert')
{
	if($mode == 'success') $mode_str = 'msgsuccess';
	else if($mode == 'error') $mode_str = 'msgerror';
	else if($mode == 'alert') $mode_str = 'msginfo';
	else $mode_str = 'msgalert';
	
	$text = trim($text);
	// return ($text!='')? '<div class="notification '.$mode_str.'"><a class="close"></a><p>'.$text.'</p></div>': '';
	
	return ($text!='')? '<div class="alert alert-info">'.$text.'<button type="button" class="close" data-dismiss="alert">&times;</button></div>': '';
}
// echo ($sess_lhs_menu)? 'show lhs': 'hide lhs';
// echo '<hr>';

// DFA($USER_ARR);
?>
