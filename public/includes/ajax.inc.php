<?php
$NO_PRELOAD = true;
require_once("common.php");

if(isset($_POST["response"])) $response = $_POST["response"];
else if(isset($_GET["response"])) $response = $_GET["response"];
else $response = "";

$result = 'false'; //0~0~0~0";

if($response == "UNIQUE_CODE")
{
	if(isset($_GET["id"]) && isset($_GET['val']) && isset($_GET['mode']))
	{
		$id = $_GET["id"];
		$val = trim($_GET["val"]);
		$mode = $_GET['mode'];
		
		if($mode == 'GEN_STAFF')
		{  
			$pk_fld = 'iUID';
			$code_fld = 'cCode';
			$tbl = 'gen_user';
		}
		else if($mode == 'ITEM_CODE')
		{
			$pk_fld = 'iItemID';
			$code_fld = 'cCode';
			$tbl = 'gen_user';
		}
		elseif($mode == 'URL')
		{  
			$pk_fld = 'iPropertyID';
			$code_fld = 'vUrl';
			$tbl = 'property_website_details';
		}
		elseif($mode == 'Prop_Url')
		{  
			$pk_fld = 'iPropClassID';
			$code_fld = 'vUrl';
			$tbl = 'gen_propclass';
		}

		
		$flag = IsUniqueEntry($pk_fld, $id, $code_fld, $val, $tbl);
		$result = ($flag=='0')? '0': '1';
	}
}
else if($response == 'UPDATE_STATUS')
{
	if(isset($_GET["mode"]) && isset($_GET["status"]) && isset($_GET["id"]))
	{
		$mode = $_GET["mode"];
		$status = $_GET["status"];
		$id = $_GET["id"];

		if($mode == 'ITEM' && $status=='I' && IsActiveBatches($id)) // cannot deactivate if ITEM has non-zero batches
		{
			$result = '0';
			$mode = 'ITEM0';
		}

		// $valid_modes = array('ITEM', 'GEN_USER', 'SERVICE', 'SERVICE_STANDARD', 'SERVICE_FLOW', 'SERVICE_LEVEL', 'CUST_DEMAND_STATUS', 'CUSTOMER', 'CLIENT', 'FRANCHISEE', 'CERT_AGENCY', 'CONTACT', 'GEN_STAF_CHT', 'GEN_STAFF_DESI', 'GEN_PAYROLL_HEAD', 'HOLIDAY_DISP', 'ORDERS', 'ORDERS_FLOW', 'ORDERS_DAT', 'ORDERS_PAYSCHEDULE', 'QUOTE', 'LEAD', 'LEAD_DAT', 'LOCATION', 'CONTACT_CAT', 'ACCT_CHART', 'ACCT_ACCOUNTS', 'ORDERS_FOLLOWUP', 'ORDERS_LOG_DAT');
		$valid_modes = array('GEN_ZONE', 'GEN_VIEW', 'GEN_APPROVAL', 'GEN_LEADSOURCE', 'GEN_SPECIALREQ', 'LOCATION', 'PROPCLASS', 'GEN_USER', 'GEN_TAGS', 'CLIENT', 'PROPERTY_DOCS', 'PROPERTY_PICS', 'LIST','GEN_TASK','CHK_LIST','CHK_SOP','AMENITIES','WEB_SLIDERS','WEB_TESTIMONIALS');
		if(in_array($mode, $valid_modes))
		{
			$desc = '';
			
			if($mode == 'GEN_ZONE')
			{
				$pk_fld = 'iZoneID';
				$tbl = 'gen_zone';
				$msg = 'Zone';
			}
			else if($mode == 'GEN_VIEW')
			{
				$pk_fld = 'iViewID';
				$tbl = 'gen_view';
				$msg = 'View';
			}
			else if($mode == 'GEN_APPROVAL')
			{
				$pk_fld = 'iApprovalID';
				$tbl = 'gen_approval';
				$msg = 'Approval';
			}
			else if($mode == 'GEN_LEADSOURCE')
			{
				$pk_fld = 'iLeadSourceID';
				$tbl = 'gen_leadsource';
				$msg = 'Lead Source';
			}
			else if($mode == 'GEN_SPECIALREQ')
			{
				$pk_fld = 'iSpReqID';
				$tbl = 'gen_specialreq';
				$msg = 'Special Requirement';
			}
			else if($mode == 'PROPCLASS')
			{
				$pk_fld = 'iPropClassID';
				$tbl = 'gen_propclass';
				$msg = 'Classification';
			}
			else if($mode == 'LOCATION')
			{
				$pk_fld = 'iLocID';
				$tbl = 'gen_location';
				$msg = 'Location';
			}
			else if($mode == 'GEN_USER')
			{
				$pk_fld = 'iUID';
				$tbl = 'gen_user';
				$msg = 'User';
			}
			else if($mode=='GEN_TAGS')
			{
				$pk_fld = 'iTagID';
				$tbl = 'gen_tags';
				$msg = 'Tags';
			}
			else if($mode=='CLIENT')
			{
				$pk_fld = 'iClientID';
				$tbl = 'client';
				$msg = 'Client';
			}
			else if($mode=='PROPERTY_DOCS')
			{
				$pk_fld = 'iPDocID';
				$tbl = 'property_docs';
				$msg = 'Property Document';
			}
			else if($mode=='PROPERTY_PICS')
			{
				$pk_fld = 'iPPicID';
				$tbl = 'property_pics';
				$msg = 'Property Pic';
			}
			else if($mode=='GEN_TASK')
			{
				$pk_fld = 'iTaskID';
				$tbl = 'task';
				$msg = 'Task';
			}
			else if($mode=='LIST')
			{
				$pk_fld = 'iListID';
				$tbl = 'list';
				$msg = 'List';
			}
			else if($mode=='CHK_LIST')
			{
				$pk_fld = 'iSOPCLID';
				$tbl = 'sop_checklist';
				$msg = 'SOP Checklist';
			}
			else if($mode=='CHK_SOP')
			{
				$pk_fld = 'iSOPID';
				$tbl = 'sop_stage';
				$msg = 'SOP Stage';
			}
			else if($mode=='AMENITIES')
			{
				$pk_fld = 'iAmenityID';
				$tbl = 'gen_amenities';
				$msg = 'Amenity';
			}
			else if($mode=='WEB_SLIDERS')
			{
				$pk_fld = 'iSliderID';
				$tbl = 'website_slider';
				$msg = 'Slider';
			}
			
			else if($mode=='WEB_TESTIMONIALS')
			{
				$pk_fld = 'iSliderID';
				$tbl = 'website_slider';
				$msg = 'Slider';
			}
			
			$q = "update ".$tbl." set cStatus='$status' where ".$pk_fld."=".$id;
			$r = sql_query($q, 'AJX.136');
	
			if(sql_affected_rows())
			{
				$curr_file_module = GetFileModule($tbl.'_disp.php');
				
				if(empty($status_flag)) $status_flag = '';
				$status_arr = (isset(${'STATUS_DESC_ARR'.$status_flag}))? ${'STATUS_DESC_ARR'.$status_flag}: $STATUS_DESC_ARR;
				
				$desc = $msg.' '.$status_arr[$status].' by '.$sess_user_code;
				// LogThis($curr_file_module, $id, $tbl, $desc);
				
				$str = GetStatusImageString($mode, $status, $id);
				$result = "$str~$msg Status Has Been Changed";
			}	// */
		}
	}
}
else if($response == 'SET_LHS_MENU')
{
	$_SESSION[PROJ_SESSION_ID]->lhs_menu = (!empty($sess_lhs_menu))? false: true;
	$sess_lhs_menu = $_SESSION[PROJ_SESSION_ID]->lhs_menu;
	sleep(1);
	// Delay();
	$result = ($sess_lhs_menu)? 'Y': 'N';	 // */
}
else if($response == "GENERATE_UNIQUE_CODE")
{
	if(isset($_GET["id"]) && isset($_GET['val']) && isset($_GET['mode']))
	{
		$id = $_GET["id"];
		$val = trim($_GET["val"]);
		$mode = $_GET['mode'];
		$result = '0';

		if($mode == 'ITEM')
			$result = GetUniqueItemCode($id, $val);
		else if($mode == 'VENDOR')
			$result = GetUniqueCode($id, $val, 'iVendorID', 'cCode', 'vendor');
	}
}
else if($response == 'TOGGLE_LEAD_DAT_COMPLETE')
{
	if(!empty($_GET["ld_id"]))
	{
		$url = AJAX_INC_URL.'?response='.$response;
		$ld_id = $_GET["ld_id"];
		
		$q = "select iLeadID, cStatus from lead_dat where iLeadDatID=$ld_id";
		$r = sql_query($q, 'AJX.531');
		
		if(sql_num_rows($r))
		{
			list($l_id, $ld_status) = sql_fetch_row($r);

			$ld_status = ($ld_status=='A')? 'I': 'A';
			$q = "update lead_dat set cStatus='$ld_status' where iLeadDatID=$ld_id";
			$r = sql_query($q, 'AJX.540');
			
			$lead_status_id = GetXFromYID("select iLeadStatusID from lead_dat where cStatus='P' and iLeadID=$l_id order by dtTask limit 1");
			if(!$lead_status_id)
				$lead_status_id = GetXFromYID("select iLeadStatusID from lead_dat where iLeadID=$l_id order by dtTask desc limit 1");
				
			if(empty($lead_status_id))	$lead_status_id = 0;

			$q = "update leads set iLeadStatusID=$lead_status_id, dtLastActivity='".NOW."' where iLeadID=$l_id";
			$r = sql_query($q, 'AJX.555');
			
			$result = $ld_status;
		}
	}
}
else if($response == 'CALENDAR_EVENTS')
{
	if(isset($_GET['start']) && isset($_GET['end']))
	{
		$start_dt = new DateTime('@' . $_GET['start']);
		$end_dt = new DateTime('@' . $_GET['end']);

			$start_dt = $start_dt->format('Y-m-d H:i:s');
			$end_dt = $end_dt->format('Y-m-d H:i:s');

		// $start_dt = date('Y-m-d', $_GET['start']);
		// $end_dt = date('Y-m-d', $_GET['end']);
	
		$order_id = (!empty($_GET['cal_orderid']))? $_GET['cal_orderid']: false;
		//$user_id = (!empty($_GET['cal_userid']))? $_GET['cal_userid']: false;
		if(isset($sess_user_level) && ($sess_user_level ==3)){
			$user_id = (!empty($_GET['cal_userid']))? $_GET['cal_userid']: (isset($sess_user_id) ? $sess_user_id : false);
		}
		else{
			$user_id = (!empty($_GET['cal_userid']))? $_GET['cal_userid']: false;
			}
		$client_id = (!empty($_GET['cal_clientid']))? $_GET['cal_clientid']: false;
		$cal_options = (!empty($_GET['cal_options']))? $_GET['cal_options']: '0';
		//$date_diff = DateDiff($start_dt, $end_dt);
		
		$date_diff = DateDiff(FormatDate($start_dt,"H"),FormatDate($end_dt,"H") );

		$cal_view = 'D';
		if($date_diff == '42') $cal_view = 'M';
		else if($date_diff == '7') $cal_view = 'W';
		
		JustID($order_id);
		JustID($client_id);

		list($cal_allday, $cal_events) = GetCalendarEvents(FormatDate($start_dt,"H"), FormatDate($end_dt,"H"), $cal_options, $order_id, $client_id, $user_id);
		// if($cal_view=='M') $cal_events = array();
	;
		$calendar_events = PrepCalendarEventArr4JSon($cal_allday, $cal_events);
		// DFA($cal_events);
		// exit;
		$result = json_encode($calendar_events);
	}
}
else if($response == 'UPDATE_EVENT')
{
	if(isset($_GET['key']) && isset($_GET['d']) && isset($_GET['m']) && isset($_GET['mode']))
	{
		$key = $_GET['key'];
		$day_offset = $_GET['d'];
		$min_offset = $_GET['m'];
		$mode = $_GET['mode']; // D: Drop, R: Resize..
		
		list($key, $id) = explode('.', $key);
		
		$q_str = '';

		if($key=='SCH')
		{
			$pk_fld = 'iSchedID';
			$dfrom_fld = 'dtStart';
			$dto_fld = 'dtEnd';
			$tbl = 'scheduler';
		}
		else if($key=='LD')
		{
			$pk_fld = 'iLeadDatID';
			$dfrom_fld = 'dtStart';
			$dto_fld = 'dtEnd';
			$tbl = 'lead_dat';
		}
		else
		{
			echo '1~Change Timings by clicking on the event';

			exit;
		}

		if($day_offset)
		{
			// $q_str .= ", ".$dfrom_fld."=DATE_ADD(".$dfrom_fld.", INTERVAL $day_offset DAY), ".$dto_fld."=DATE_ADD(".$dto_fld.", INTERVAL $day_offset DAY)";
			if($mode == 'D') $q_str .= ", ".$dfrom_fld."=DATE_ADD(".$dfrom_fld.", INTERVAL $day_offset DAY) ";				
			$q_str .= ", ".$dto_fld."=DATE_ADD(".$dto_fld.", INTERVAL $day_offset DAY) ";
		}
		
		if($min_offset) 
		{
			if($mode == 'D') $q_str .= ", ".$dfrom_fld."=DATE_ADD(".$dfrom_fld.", INTERVAL $min_offset MINUTE) ";				
			$q_str .= ", ".$dto_fld."=DATE_ADD(".$dto_fld.", INTERVAL $min_offset MINUTE) ";
		}
		
		$q_str = substr($q_str, 1);

		$q = "update $tbl set $q_str where $pk_fld=$id";
		$r = sql_query($q, 'AJX.932');	
	}
}
else if($response == 'TEST_UPDATE_EVENT')
{
	if(isset($_GET['key']) && isset($_GET['d']) && isset($_GET['m']) && isset($_GET['mode']))
	{
		$key = $_GET['key'];
		$day_offset = $_GET['d'];
		$min_offset = $_GET['m'];
		$mode = $_GET['mode']; // D: Drop, R: Resize..

		list($key, $id) = explode('.', $key);
		
		$q_str = '';

		if($key=='SCH')
		{
			$pk_fld = 'iSchedID';
			$dfrom_fld = 'dtStart';
			$dto_fld = 'dtEnd';
			$tbl = 'scheduler';
		}
		else if($key=='OFLW')
		{
			$pk_fld = 'iOrderFlowID';
			$dfrom_fld = 'dFrom';
			$dto_fld = 'dTo';
			$tbl = 'orders_flow';
		}
		else
		{
			echo '1~Change Timings by clicking on the event';

			exit;
		}

		if($day_offset)
		{
			// $q_str .= ", ".$dfrom_fld."=DATE_ADD(".$dfrom_fld.", INTERVAL $day_offset DAY), ".$dto_fld."=DATE_ADD(".$dto_fld.", INTERVAL $day_offset DAY)";
			if($mode == 'D') $q_str .= ", ".$dfrom_fld."=DATE_ADD(".$dfrom_fld.", INTERVAL $day_offset DAY) ";				
			$q_str .= ", ".$dto_fld."=DATE_ADD(".$dto_fld.", INTERVAL $day_offset DAY) ";
		}
		
		if($min_offset) 
		{
			if($mode == 'D') $q_str .= ", ".$dfrom_fld."=DATE_ADD(".$dfrom_fld.", INTERVAL $min_offset MINUTE) ";				
			$q_str .= ", ".$dto_fld."=DATE_ADD(".$dto_fld.", INTERVAL $min_offset MINUTE) ";
		}
		
		$q_str = substr($q_str, 1);

		$q = "update $tbl set $q_str where $pk_fld=$id";
		$r = sql_query($q, 'AJX.932');	
		$result = '1~'.$q;
	}
}
else if($response == 'READ_LOG')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		
		if(strpos($id, '.'))
			list($a, $id) = explode('.', $id);
			
		JustID($id);
		
		if($id)
		{
			$q = "update log_notifications set dtSeen='".NOW."', cSeen='Y' where iUID=$sess_user_id and iLogOID=$id";
			$r = sql_query($q, 'AJX.1087');
			
			$result = 1;
		}
	}
}
else if($response == 'ENLIVENX')
{
	$TIME_LIMIT = date('Y-m-d H:i:s', strtotime('+30 minutes'));
	$old_ctr = GetXFromYID("select count(*) from scheduler where iUserID=$sess_user_id and cStatus='A' and cAlert='Y' and dtStart<'".NOW."'");
	$new_arr = GetXArrFromYID("select iSchedID, vTitle from scheduler where iUserID=$sess_user_id and cStatus='A' and cAlert='Y' and dtStart<='".$TIME_LIMIT."'", '3');
	$new_ctr = count($new_arr);
	
	$str = $url = '';
	if($new_ctr)	$str .= $new_ctr.' Upcoming Task(s)'.NEWLINE.implode(NEWLINE, $new_arr);
	if($new_ctr && $old_ctr)	$str .= NEWLINE.NEWLINE;
	if($old_ctr)	$str .= $old_ctr.' Task(s) Still Pending';

	$next_id = 0;
	if($new_ctr)
	{
		foreach($new_arr as $x_id=>$x_title)
		{
			if(!$next_id) $next_id = $x_id;
			LogThis($_file_module, $x_id, 'scheduler', 'schedule notified to '.$sess_user_code);
		}
	}
	
	if($new_ctr==1)
	{
		$url = 'scheduler_edit.php?mode=E&is_popup=1&id='.$next_id;
		$str .= NEWLINE.NEWLINE.'View Now?';
	}
	else
	{
		$url = 'scheduler_disp.php?srch_mode=QUERY&userid='.$sess_user_id.'&notify=Y&dto='.ConvertFromYMDToDMY($TIME_LIMIT, true);
		$str .= NEWLINE.NEWLINE.'View List?';
	}
	
	$result = ($str=='')? '1': $new_ctr.'~'.$str.'~'.$url;
}
// else if($response == 'ENLIVEN')
// {
// 	$id_arr = (!empty($_GET['ids']))? explode(',', $_GET['ids']): array();

// 	$str = $ids = '';
// 	$this_minute = date('Y-m-d H:i');
// 	$q = "select * from scheduler where iUserID=$sess_user_id and cStatus='A' and cAlert='Y' and DATE_FORMAT(dtStart, '%Y-%m-%d')<='".TODAY."' and DATE_FORMAT(dtStart, '%Y-%m-%d %H:%i')<='$this_minute' order by dtStart desc";
// 	$r = sql_query($q, 'AJX.1172');
// 	if(sql_num_rows($r))
// 	{
// 		$is_new = 0;
		
// 		while($o = sql_fetch_object($r))
// 		{
// 			$x_id = $o->iSchedID;
// 			$x_text = $o->vTitle;
// 			$x_tstart = FormatDateForIMS($o->dtStart);
// 			$x_tend = FormatDateForIMS($o->dtEnd);
// 			$flag = 'old';
// 			if(date('Y-m-d H:i', strtotime($o->dtStart))==$this_minute)
// 			{
// 				$flag = 'new';
// 				$is_new = 1;
// 			}
			
// 			if(in_array($x_id.'.scheduler', $id_arr)) continue;
			
// 			$ids .= ','.$x_id.'.scheduler';
// 		//	$x_text .= ' '.NOW.' _'.implode(',', $id_arr).'_';
// 			$str .= BuildTopAlerts($x_id, 'scheduler', $x_tstart.' - '.$x_tend, $x_text, $flag);
// 		}
		
// 		if($str!='')
// 			$str = $is_new.'~'.$ids.'~'.$str;
// 	}
// 	else
// 		$str .= '<div class="col-xs-6 col-sm-12"><a href="#" class="shortcut-tiles tiles-grape"><div class="tiles-footer"> No Alerts Found... </div></a></div>';
	
// 	$result = $str;
// }
else if($response=='NEW_ORDER_LOG_DAT')
{}
else if($response=='SNOOZE_ALERT')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		$result = 0;

		if(strpos($id, '.'))
		{
			list($prefix, $ref_id, $ref_type) = explode('.', $id);
			$q = '';
			
			if($ref_type=='scheduler')
				$q = "update scheduler set dtStart = DATE_ADD(dtStart, INTERVAL $sett_snooze_mins MINUTE), dtEnd = DATE_ADD(dtStart, INTERVAL $sett_snooze_mins MINUTE) where iSchedID=$ref_id";
			
			if(!empty($q))
			{
				$r = sql_query($q, 'AJX.1259');
				$result = $q;
			}
		}
	}
}
else if($response=='CANCEL_ALERT')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		$result = 0;
		DFA($_GET);
		if(strpos($id, '.'))
		{
			list($prefix, $ref_id, $ref_type) = explode('.', $id);
			$q = '';
			
			if($ref_type=='scheduler')
				$q = "update scheduler set cAlert='N' where iSchedID=$ref_id";
			
			if(!empty($q))
			{
				$r = sql_query($q, 'AJX.1284');
				$result = $q;
			}
		}
	}
}

else if($response=='CHK_APPROVAL')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		$status = $_GET["status"];
		
		$q = "update deal_checklist set dtDone='".NOW."', cDone='$status', iUID_resp=$sess_user_id where iDealCheckListID=$id";	// cStatus = '$status', 
		$r = sql_query($q, 'AJX.494');
		
		$did = GetXFromYID("SELECT iDealID from deal_checklist  where iDealCheckListID=$id");
		UpdateSOPStage($did);

		$str = GetStatusImageString2('CHK_APPROVAL', $status, $id);
		$result = "$str~ Status Has Been Changed";
	}
}

else if($response=='CHK_VERIFY')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		$status = $_GET["status"];

		$q = "update deal_checklist set cVerified='$status', dtVerified='".NOW."', iUID_resp=$sess_user_id where iDealCheckListID=$id";		
		$r = sql_query($q, 'AJX.512');
		
		$did = GetXFromYID("SELECT iDealID from deal_checklist where iDealCheckListID=$id");
		UpdateSOPStage($did);
		
		$str = GetStatusImageString2('CHK_VERIFY', $status, $id);
		$result = "$str~ Status Has Been Changed";
	}
}
else if($response=='UPDATE_CHK_LIST')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		$notes = $_GET["val"];

		$q = "update deal_checklist set vNotes='".$notes."' where iDealCheckListID=$id";
		$r = sql_query($q, 'AJX.529');
		
		$result = "1";
	}
}
else if($response=='UPDATE_DATE')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		$date = ConvertFromDMYToYMD($_GET["date"]);
		$new_date =  FormatDate($date);
		$q = "update deal_checklist set  dAlert='".$date."' where iDealCheckListID=$id";
		$r = sql_query($q, 'AJX.529');
		//echo $q;
		$result = $new_date;
	}
}
else if($response=='CHECK_THIS')
{
	if(!empty($_GET['id']))
	{
		$id = $_GET['id'];
		
		$did = GetXFromYID("SELECT iPropertyID from property  where cCode='$id'");

		if($did)
			$result = "1";
		elseif(empty($did))
			$result = '2';
	}
}
else if($response=='ADD_LEAD_MEETING_USERS')
{	
	if(!empty($_GET['ld_id']) && isset($_GET['ref_id']) && !empty($_GET['ref_nm']))
	{
		$ld_id = $_GET['ld_id'];
		$ref_id = $_GET['ref_id'];
		$ref_nm = $_GET['ref_nm'];
		$ref_type = 0;

		if(strpos($ref_id, '.')!==false)
			list($ref_type, $ref_id) = explode('.', $ref_id);
			
		JustID($ld_id);
		JustID($ref_id);

		if(!empty($ref_id) && !empty($ref_type))
		{
			if($ref_type=='U') $ref_nm = GetXFromYID("select vName from gen_user where iUID=$ref_id"); // $USER_ARR[$ref_id]['name'];
			else if($ref_type=='C') $ref_nm = GetXFromYID("select vName from client where iClientID=$ref_id");
			else	$ref_id = $ref_type = 0;
		}
		
		$l_id = GetXFromYID("select iLeadID from lead_dat where iLeadDatID=$ld_id");
		$lmu_id = NextID('iLeadMUID', 'lead_meeting_users');
		$q = "insert into lead_meeting_users values ($lmu_id, $ld_id, $l_id, '$ref_type', '$ref_id', '$ref_nm')";
		$r = sql_query($q, 'AJX.615');
		
		header("location:../lead_meeting_users.php?mode=INCLUDE&ld_id=$ld_id"); //$result = 1;
		exit;
	}
}
else if($response=='DELETE_LEAD_MEETING_USERS')
{	
	if(!empty($_GET['ld_id']) && !empty($_GET['id']))
	{
		$ld_id = $_GET['ld_id'];
		$lmu_id = $_GET['id'];

		$q = "delete from lead_meeting_users where iLeadMUID=$lmu_id";
		$r = sql_query($q, 'AJX.630');
		
		header("location:../lead_meeting_users.php?mode=INCLUDE&ld_id=$ld_id"); //$result = 1;
		exit;
	}
}
else if($response=='UPDATE_SORT')
{
	if(isset($_GET["mode"]) && isset($_GET['id_str']))
	{
		$mode = $_GET["mode"];
		$id_str = $_GET['id_str'];
		$ref_id = (!empty($_GET["ref_id"]))? $_GET["ref_id"]: 0;

		$valid_modes = array('GEN_ZONE', 'GEN_VIEW', 'GEN_APPROVAL', 'GEN_LEADSOURCE', 'GEN_SPECIALREQ', 'GEN_TAGS', 'PROPERTY_DOCS', 'PROPERTY_PICS','SOP_CHKLIST','SOP_LIST','WEB_TESTIMONIALS','WEB_PROPERTIES', 'PROPERY_CLASS','STATIC_PLIST');
		if(strpos($id_str,',') && in_array($mode, $valid_modes))
		{
			$qref_str = '';
			
			if($mode == 'GEN_ZONE')
			{
				$pk_fld = 'iZoneID';
				$tbl = 'gen_zone';
				$msg = 'Zone';
			}
			else if($mode == 'GEN_VIEW')
			{
				$pk_fld = 'iViewID';
				$tbl = 'gen_view';
				$msg = 'View';
			}
			else if($mode == 'GEN_APPROVAL')
			{
				$pk_fld = 'iApprovalID';
				$tbl = 'gen_approval';
				$msg = 'Approval';
			}
			else if($mode == 'GEN_LEADSOURCE')
			{
				$pk_fld = 'iLeadSourceID';
				$tbl = 'gen_leadsource';
				$msg = 'Lead Source';
			}
			else if($mode == 'GEN_SPECIALREQ')
			{
				$pk_fld = 'iSpReqID';
				$tbl = 'gen_specialreq';
				$msg = 'Special Requirement';
			}
			else if($mode=='GEN_TAGS')
			{
				$pk_fld = 'iTagID';
				$tbl = 'gen_tags';
				$msg = 'Tags';
			}
			else if($mode=='PROPERTY_DOCS')
			{
				$pk_fld = 'iPDocID';
				$tbl = 'property_docs';
				$msg = 'Property Document';
				
				$qref_str = ' and iPropertyID='.$ref_id;
			}
			else if($mode=='PROPERTY_PICS')
			{
				$pk_fld = 'iPPicID';
				$tbl = 'property_pics';
				$msg = 'Property Pic';
				
				$qref_str = ' and iPropertyID='.$ref_id;
			}
			else if($mode=='SOP_CHKLIST')
			{
				$pk_fld = 'iSOPCLID';
				$tbl = 'sop_checklist';
				$msg = 'SOP checklist';
			}
			else if($mode=='SOP_LIST')
			{
				$pk_fld = 'iSOPID';
				$tbl = 'sop_stage';
				$msg = 'SOP Stage';
			}
			else if($mode=='WEB_TESTIMONIALS')
			{
				$pk_fld = 'iTestimonialsID';
				$tbl = 'website_testimonials';
				$msg = 'Testimonials';
			}
			else if($mode=='WEB_PROPERTIES')
			{
				$pk_fld = 'iPropertyID';
				$tbl = 'property';
				$msg = 'Property';
			}
				else if($mode=='PROPERY_CLASS')
			{
				$pk_fld = 'iPropClassID';
				$tbl = 'gen_propclass';
				$msg = 'Property Class';
			}

				else if($mode=='STATIC_PLIST')
			{
				$pk_fld = 'iListID';
				$tbl = 'list_dat';
				$msg = 'Property List';
			}

			$i=0;
			$id_arr=explode(",",$id_str);
			foreach($id_arr as $id)
			{
				JustID($id);
				if(empty($id)) continue;
				
				$q = "UPDATE ".$tbl." SET iRank= '".(++$i)."' WHERE ".$pk_fld."=".$id.$qref_str;
			echo $q.NEWLINE;
				$r = sql_query($q, 'AJX.619');
			}

	        $result = 1;
		}
	}
}
else if($response=='STATIC_PLIST_SORT')
{
if(isset($_GET["mode"]) && isset($_GET['id_str']))
	{
		$mode = $_GET["mode"];
		$id_str = $_GET['id_str'];
		$ref_id = (!empty($_GET["ref_id"]))? $_GET["ref_id"]: 0;

		$valid_modes = array('STATIC_PLIST');
		if(strpos($id_str,',') && in_array($mode, $valid_modes))
		{
			$qref_str = '';
			
			 if($mode=='STATIC_PLIST')
			{
				$pk_fld = 'iRefID';
				$tbl = 'list_dat';
				$msg = 'Property List';
			}

			$i=0;
			$id_arr=explode(",",$id_str);
			foreach($id_arr as $id)
			{
				JustID($id);
				if(empty($id)) continue;
				
				$q = "UPDATE ".$tbl." SET iRank= '".(++$i)."' WHERE ".$pk_fld."=".$id.$qref_str;
			echo $q.NEWLINE;
				$r = sql_query($q, 'AJX.619');
			}

	        $result = 1;
		}
	}
}
else if($response=='GEN_LOCATION_SORT')
{
	if(isset($_GET['id_str']))
	{
		$id_str = $_GET['id_str'];
 		$id_arr=explode(",",$id_str);
		$i=1;
 		foreach($id_arr as $id)
		{
			if(empty($id)) continue;
			$q = "UPDATE gen_location SET iRank= '$i' WHERE iLocID=$id;";
			$r = sql_query($q, 'AJX.1363');
			
			$i++;
		}

        $result = 1;
	}
}
else if($response=='GEN_PROPCLASS_SORT')
{
	if(isset($_GET['id_str']))
	{
		$id_str = $_GET['id_str'];
 		$id_arr=explode(",",$id_str);
		$i=1;
 		foreach($id_arr as $id)
		{
			if(empty($id)) continue;
			$q = "UPDATE gen_propclass SET iRank= '$i' WHERE iPropClassID=$id;";
			$r = sql_query($q, 'AJX.1363');
			
			$i++;
		}

        $result = 1;
	}
}
else if($response=='DELETE_FILE')
{
	if(!empty($_GET['ref_type']) && !empty($_GET['ref_id']))
	{
		$ref_type = $_GET['ref_type'];
		$ref_id = $_GET['ref_id'];
		
		JustID($ref_id);
		
		$valid_modes = array('PDOC', 'PPIC');
		if(in_array($ref_type, $valid_modes))
		{
			if($ref_type == 'PDOC')
			{
				$q = "select iPropertyID, vDoc from property_docs where iPDocID=$ref_id";
				$r = sql_query($q, 'AJX.685');
				if(sql_num_rows($r))
				{
					list($property_id, $x_file) = sql_fetch_row($r);
					DeleteFile($x_file, PROPERTY_UPLOAD.$property_id.'/docs/');
					
					$q = "delete from property_docs where iPDocID=$ref_id";
					$r = sql_query($q, 'AJX.692');
				}
			}
			else if($ref_type == 'PPIC')
			{
				$q = "select iPropertyID, vPic from property_pics where iPPicID=$ref_id";
				$r = sql_query($q, 'AJX.685');
				if(sql_num_rows($r))
				{
					list($property_id, $x_file) = sql_fetch_row($r);
					
					foreach($PROPERTY_IMG_ARR as $G)
					{
						list($width, $height, $prefix) = explode('x', $G);
						DeleteFile($prefix.$x_file, PROPERTY_UPLOAD.$property_id.'/pics/');
					}
					
					$q = "delete from property_pics where iPPicID=$ref_id";
					$r = sql_query($q, 'AJX.705');
				}
			}
		}

        $result = 1;
	}
}
else if($response=='TOGGLE_SHORTLIST')
{
	if(!empty($_GET['ref_id']) && !empty($_GET['ref_type']))
	{
		$ref_id = $_GET['ref_id'];
		$ref_type = $_GET['ref_type'];
		JustID($ref_id);
		
		if($ref_id)
		{
			if(isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr[$ref_type][$ref_id]))
			{
				$done = 0;
				unset($_SESSION[PROJ_SESSION_ID]->list_cart_arr[$ref_type][$ref_id]);
				unset($_SESSION[PROJ_SESSION_ID]->list_pics_arr[$ref_type][$ref_id]);
			}
			else
			{
				$done = 1;
				$_SESSION[PROJ_SESSION_ID]->list_cart_arr[$ref_type][$ref_id] = $ref_id;
			}
			
			Delay(1000);
			
	        $result = $done.'~'.GetHUDCart();
		}
	}
}
else if($response=='TOGGLE_SHORTLIST_PIC')
{
	if(!empty($_GET['ref_id']) && !empty($_GET['ref_type']) && !empty($_GET['pic_id']))
	{
		$ref_id = $_GET['ref_id'];
		$ref_type = $_GET['ref_type'];
		$pic_id = $_GET['pic_id'];

		JustID($ref_id);
		JustID($pic_id);
		
		if($ref_id)
		{
			if(isset($_SESSION[PROJ_SESSION_ID]->list_pics_arr[$ref_type][$ref_id][$pic_id]))
			{
				$done = 0;
				unset($_SESSION[PROJ_SESSION_ID]->list_pics_arr[$ref_type][$ref_id][$pic_id]);
			}
			else
			{
				$done = 1;
				$_SESSION[PROJ_SESSION_ID]->list_pics_arr[$ref_type][$ref_id][$pic_id] = $pic_id;
			}
			
			Delay(1000);
			
	        $result = $done;
		}
	}
}
else if($response=='LIST_SEARCH')
{
	if(!empty($_GET['list_id']) && !empty($_GET['list_cond']))
	{
		$list_id = $_GET['list_id'];
		$list_cond = stripslashes($_GET['list_cond']);
		$dat_ids = (isset($_GET['dat_ids']))? $_GET['dat_ids']: '0';

		JustID($list_id);
		$str = '';
		
		if($list_id)
		{
			$list_type = false;
			
			$q = "select cType from list where iListID=$list_id and cStatus='A'";
			$r = sql_query($q, 'AJX.763');
			if(sql_num_rows($r))
			{
				list($list_type) = sql_fetch_row($r);
				
				if($list_type=='L')
					$list_cond = "($list_cond) and iLeadID not in($dat_ids)";
				else if($list_type=='P')
					$list_cond = "($list_cond) and p.iPropertyID not in($dat_ids)";				
				
				$dat_arr = ListResults($list_type, $list_cond);
								
				if(count($dat_arr))
					foreach($dat_arr as $i=>$o)
					{
						if($list_type=='P')
							$str .= BuildPropertyRow(($i+1), $o, 'list_add');
						else if($list_type=='L')
							$str .= BuildLeadRow(($i+1), $o, 'list_add');
					}
			}	
			
	        $result = $str;
		}
	}
}
else if($response=='TOGGLE_LEAD_PROPERTY_ASSOC')
{
	if(!empty($_GET['lead_id']) && !empty($_GET['property_id']))
	{
		$lead_id = $_GET['lead_id'];
		$property_id = $_GET['property_id'];
		$adhoc_flag = (!empty($_GET['adhoc_flag']))? $_GET['adhoc_flag']: false;

		JustID($lead_id);
		JustID($property_id);
		
		$is_exist = GetXFromYID("select count(*) from lead_property where iLeadID=$lead_id and iPropertyID=$property_id");
		
		if(!$is_exist)
		{
			$now = NOW;
			$q = "insert into lead_property values ($lead_id, $property_id, 0, $sess_user_id, '$now', 0, '', '0', '')";
			$r = sql_query($q, 'AJX.807');
			$result = 1;
			
			if($adhoc_flag) // used in lead_edit.php
			{
				$q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
						p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
						p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName
						from property as p left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 
						where p.iPropertyID=$property_id group by p.iPropertyID";
				$r = sql_query($q, 'AJX.892');
				$o = sql_fetch_object($r);
			
				$i = GetXFromYID("select count(*) from lead_property where iLeadID=$lead_id");
				$result = '<tr valign="top">
                        <td>'.BuildPropertyRow(($i+1), $o, 'lead', false).'</td>
                        <td align="center"><span class="pull-right">
                          <label id="btnfeedback_'.$property_id.'" onClick="AddFeedback(this, '.$property_id.');" class="opt_feedback btn btn-xs btn-danger"><i class="fa fa-plus"></i> Feedback</label>
                          </span></td>
                      </tr>';
			}
		}
		else
		{			
			$q = "delete from lead_property where iLeadID=$lead_id and iPropertyID=$property_id";
			$r = sql_query($q, 'AJX.812');
			$result = 0;
		}
			
		SetPropertyStats($property_id);
		
		$q = "update lead, lead_property set lead_property.iClientID=lead.iClientID where lead.iLeadID=lead_property.iLeadID and lead.iLeadID=$lead_id";
		$r = sql_query($q, 'AJX.816');
	}
}
else if($response=='RELOAD_LEAD_PROPERTY_ASSOC')
{
	if(!empty($_GET['lead_id']) && !empty($_GET['property_id']))
	{
		$lead_id = $_GET['lead_id'];
		$property_id = $_GET['property_id'];
		$result = 0;

		JustID($lead_id);
		JustID($property_id);
		
		$q = "select * from lead_property where iLeadID=$lead_id and iPropertyID=$property_id";
		$r = sql_query($q, 'AJX.832');
		
		if(sql_num_rows($r))
		{			
			$o = sql_fetch_object($r);
			$pl_list_uid = $o->iUID_list;
			$pl_list_dt = $o->dtList;
			$pl_visit_uid = $o->iUID_visit;
			$pl_visit_dt = $o->dVisit;
			$pl_reaction = $o->cReaction;
			$pl_notes = $o->vNotes;			

			$USER_ARR = GetUserDetails();
			
			$pl_reaction_str = $pl_visit_str = '';
			if($pl_reaction=='Y') $pl_reaction_str = '<label class="btn btn-sm btn-success"><i class="fa fa-thumbs-up"></i></label>';
			else if($pl_reaction=='N') $pl_reaction_str = '<label class="btn btn-sm btn-danger"><i class="fa fa-thumbs-down"></i></label>';
			
			if($pl_visit_dt!='0000-00-00')
				$pl_visit_str = '<div><strong>visited with </strong> '.$USER_ARR[$pl_visit_uid]['text'].' <strong>on</strong> '.FormatDate($pl_visit_dt).'</div>';
				
			$result = '<div>'.$pl_reaction_str.'</div>'.$pl_visit_str.'<div><strong>Notes: </strong>'.(($pl_notes=='')? NA: $pl_notes).'</div><div><strong>added to list by</strong> '.$USER_ARR[$pl_list_uid]['text'].' <strong>on</strong> '.FormatDateForIMS($pl_list_dt).'</div>';
		}
	}
}
if($response=='LOAD_SOP_TO_LEAD')
{
	if(!empty($_GET['lead_id']) && !empty($_GET['sop_id']))
	{
		$lead_id = $_GET['lead_id'];
		$sop_id = $_GET['sop_id'];
		$result = 0;

		JustID($lead_id);
		JustID($sop_id);
		
		$q = "select b.vName, b.iOffset from sop as a, sop_dat as b where a.iSOPID=b.iSOPID and a.iSOPID=$sop_id and a.cStatus='A' and b.cStatus='A' order by b.iRank, b.vName";
		$r = sql_query($q, 'AJX.832');
		
		if(sql_num_rows($r))
		{
			$qx = "select iLeadStatusID, iScore from lead where iLeadID=$lead_id";
			$rx = sql_query($qx, 'AJX.875');
			list($leadstatus_id, $lead_score) = sql_fetch_row($rx);
			$dtstart = TODAY;
			while(list($sop_name, $sop_offset) = sql_fetch_row($r))
			{
				$ld_id = NextID("iLeadDatID", "lead_dat");
				
				$dtstart = DateTimeAdd($dtstart, $sop_offset, 0, 0, 9, 0, 0);
				$dtend = DateTimeAdd($dtstart, 0, 0, 0, 1, 0, 0);
				$q1 = "insert into lead_dat values($ld_id, '$lead_id', '$sess_user_id', '$sop_name', '', '".NOW."', '0', '0', '', '$dtstart', '$dtend', $leadstatus_id, 0, '$lead_score', 'I')";				
				$r1 = sql_query($q1, 'AJX.880');
			}
			
			$q = "update leads set iUID=$sess_user_id, dtLastActivity='".NOW."' where iLeadID=$lead_id";
			$r = sql_query($q, 'AJX.884');
			
			$result = 1;
		}
	}
}
/* else if($response=='ADD_TO_CART')
{
	if(!empty($_GET['ref_id']) && !empty($_GET['ref_type']))
	{
		$ref_id = $_GET['ref_id'];
		$ref_type = $_GET['ref_type'];
		JustID($ref_id);
		
		if($ref_id)
			$_SESSION[PROJ_SESSION_ID]->list_cart_arr[$ref_type][$ref_id] = $ref_id;
	}
}
else if($response=='DELETE_FROM_CART')
{
	if(!empty($_GET['ref_id']) && !empty($_GET['ref_type']))
	{
		$ref_id = $_GET['ref_id'];
		$ref_type = $_GET['ref_type'];
		JustID($ref_id);
		
		if($ref_id)
			unset($_SESSION[PROJ_SESSION_ID]->list_cart_arr[$ref_type][$ref_id]);
		
        $result = GetHUDCart();
	}
}	// */

else if($response=='TASK_COMPLETE')
{
	if(isset($_GET['tsk_id']))
	{
		$tsk_id = $_GET['tsk_id'];
		$q = "UPDATE task SET cComplete= 'Y' ,dtComplete = '".NOW."' WHERE iTaskID=$tsk_id;";
		$r = sql_query($q, 'AJX.1363');
			

        $result = '1';
	}
}
else if($response=='SEEN_TASK')
{
	$mode = $_GET["mode"];
	$status = $_GET["status"];
	if(isset($_GET['id']))
	{
		$id = $_GET['id'];
		$q = "UPDATE task SET cSeen= '$status'  WHERE iTaskID=$id";
		$r = sql_query($q, 'AJX.1363');
			
		$str = GetStatusImageString3($mode, $status, $id);
		
		if($status=='Y')
		$str2='Has Been Marked Seen';
		else
		$str2='Has Been Marked UnSeen';
		
		$result = "$str~ $str2";
        //$result = '1';
	}
}
else if($response=='COMP_TASK')
{
	$mode = $_GET["mode"];
	$status = $_GET["status"];
	if(isset($_GET['id']))
	{
		$id = $_GET['id'];
		$q = "UPDATE task SET cComplete= '$status' ,dtComplete = '".NOW."' WHERE iTaskID=$id";
		$r = sql_query($q, 'AJX.1363');
			
		$str = GetStatusImageString3($mode, $status, $id);

		if($status=='Y')
		$str2='Has Been Marked Complete';
		else
		$str2='Has Been Marked Pending';
		
		$result = "$str~ $str2";

		//$result = "$str~ Status Has Been Changed";
        //$result = '1';
	}
}
else if($response=='TASK_INCOMPLETE')
{
	if(isset($_GET['tsk_id']))
	{
		$tsk_id = $_GET['tsk_id'];
		$q = "UPDATE task SET cComplete= 'N' ,dtComplete = '".NOW."' WHERE iTaskID=$tsk_id;";
		$r = sql_query($q, 'AJX.1363');
			

        $result = '1';
	}
}
/* else if($response == 'TOGGLE_LEAD_DAT_COMPLETE')
{
	if(!empty($_GET["ld_id"]))
	{
		$url = AJAX_INC_URL.'?response='.$response;
		$ld_id = $_GET["ld_id"];
		
		$q = "select iLeadID, cStatus from lead_dat where iLeadDatID=$ld_id";
		$r = sql_query($q, 'AJX.531');
		
		if(sql_num_rows($r))
		{
			list($l_id, $ld_status) = sql_fetch_row($r);
			
			$ld_status = ($ld_status=='A')? 'I': 'A';
			$q = "update lead_dat set cStatus='$ld_status' where iLeadDatID=$ld_id";
			$r = sql_query($q, 'AJX.540');
			
			$lead_status_id = GetXFromYID("select iLeadStatusID from lead_dat where cStatus='P' and iLeadID=$l_id order by dtTask limit 1");
			if(!$lead_status_id)
				$lead_status_id = GetXFromYID("select iLeadStatusID from lead_dat where iLeadID=$l_id order by dtTask desc limit 1");
				
			if(empty($lead_status_id))	$lead_status_id = 0;

			$q = "update leads set iLeadStatusID=$lead_status_id, dtLastActivity='".NOW."' where iLeadID=$l_id";
			$r = sql_query($q, 'AJX.555');
			
			$result = $ld_status;
		}
	}
}	// */

echo $result;
exit;
?>
