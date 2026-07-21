<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Enquiry Activity';
if (isset($_GET["mode"]))
	$mode = $_GET["mode"];
else if (isset($_POST["mode"]))
	$mode = $_POST["mode"];
else
	$mode = "A";

if (isset($_GET["id"]))
	$txtleaddatid = $_GET["id"];
else if (isset($_POST["txtleaddatid"]))
	$txtleaddatid = $_POST["txtleaddatid"];
else
	$mode = "A";
JustID($txtleaddatid);

$is_popup = (!empty($_GET['is_popup'])) ? $_GET['is_popup'] : false; // triggers widget-mode

$disp_url = "lead_dat_list.php";
$edit_url = "lead_dat_edit.php";
$ENQUIRY_ACTIVITIES_COMBO2 = [];
foreach ($ENQUIRY_ACTIVITIES as $key => $value) {
	$ENQUIRY_ACTIVITIES_COMBO2[$key] = ['text' => $value, 'status' => 'A'];
}
//DFA($ENQUIRY_ACTIVITIES_COMBO2);
$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if ($mode == 'A') {
	$txtleadid = (!empty($_GET['lead_id'])) ? $_GET['lead_id'] : '0';
	JustID($txtleadid);

	$txtleaddatid = '0';
	$txtuserid = $sess_user_id;
	$txttask = 0;
	$txttaskcontent = '';
	$txtdesc = '';
	$txtdttask = NOW;
	$rddirection = 'O';
	$rdcommflag = 'M';
	$txtvenue = '';
	$txtdate = TODAY2;
	$txttstart = date('h:i A');
	$txttend = DateTimeAdd(NOW, 0, 0, 0, 1, 0, 0, 'h:i A');
	$txtscore = 0; //GetXFromYID("select iScore from lead where iLeadID=$txtleadid");
	$cmbleadstatusid = 0; // GetNextLeadStatus($txtleadid);
	$cmbleadactivityid = 1;
	$txtuseridupdated ='';
	$txtdttaskupdated='';
	$txtstatus = 'I';
	$txtpropertyid = (!empty($_GET['property_id'])) ? $_GET['property_id'] : 0;
	$rdreaction = '0';
	$txtpropertyname = array();

	JustID($txtpropertyid);

	if ($txtleadid) {
		$q = "select iScore, iLeadStatusID from leads where iLeadID=$txtleadid";
		$r = sql_query($q, 'LDAT_E.45');
		if (sql_num_rows($r))
			list($txtscore, $cmbleadstatusid) = sql_fetch_row($r);
	} else {
		// [dtstart] => 2015-07-22 00:00:00
		// [dtend] => 2015-07-22 00:00:00

		if (!empty($_GET['dtstart'])) {
			$txtdtstart = $_GET['dtstart'];
			$txtdtend = (!empty($_GET['dtend'])) ? $_GET['dtend'] : $txtdtstart;

			$txtdate = date('d-m-Y', strtotime($txtdtstart));
			$txttstart = date('h:i A', strtotime($txtdtstart));
			$txttend = date('h:i A', strtotime($txtdtend));

			if ($txttstart == '12:00 AM')
				$txttstart = '09:00 AM';
			if ($txttend == '12:00 AM')
				$txttend = '09:15 AM';
		}
	}

	$txtlmurefname = '';
	JustID($txtscore);
	//	if(!empty($cmbleadstatusid))
//		$txttask = GetXFromYID('select vName from lead_status where iLeadStatusID='.$cmbleadstatusid).': ';

	$form_mode = "I";
}

else if ($mode == 'I') {
	//DFA($_POST);
//exit;

	// DFA($_POST['txtpropertyname']);
// exit;

	$txtleadid = db_input($_POST["txtleadid"]);
	$txtuserid = $sess_user_id;
$txttask = db_input($_POST["txttask"]);
$txttaskcontent = '';
if (isset($_POST["txttask"]) && isset($ENQUIRY_ACTIVITIES[$_POST["txttask"]])) {
	$txttaskcontent = $ENQUIRY_ACTIVITIES[$_POST["txttask"]];
}
// echo "<br/>";
// echo $txttaskcontent;
	$txtdesc = db_input($_POST["txtdesc"]);
	$txtdttask = NOW;
	$rddirection = '0'; // db_input($_POST["rddirection"]);
	$rdcommflag = '0'; // $_POST["rdcommflag"];
	$txtvenue = db_input($_POST["txtvenue"]);
	$txtdate = ConvertFromDMYToYMD($_POST['txtdate']);
	$txttstart = $_POST['txttstart'];
	$txttend = $_POST['txttend'];
	$txtscore = db_input($_POST['txtscore']);
	$cmbleadstatusid = db_input($_POST['cmbleadstatusid']);
	$cmbleadactivityid = db_input($_POST['cmbleadactivityid']);
	$property_ids = array();
	$property_ids = isset($_POST['txtpropertyname']) ? $_POST['txtpropertyname'] : [];  // array of property IDs
	$rdreaction = isset($_POST['rdreaction']) ? $_POST['rdreaction'] : 0;

	if ($txttstart == '')
		$txttstart = '09:00 AM';

	$txtdtstart = date('Y-m-d H:i:s', strtotime($txtdate . ' ' . $txttstart));
	$txtdtend = date('Y-m-d H:i:s', strtotime($txtdate . ' ' . $txttend));
	$txtclientid = 0;


	if (strpos($txtleadid, '.') !== false) { // from calendar quick-add
		list($txtleadid, $txtclientid) = explode('.', $txtleadid);
		JustID($txtclientid);

		if (!empty($txtclientid)) {
			if (empty($txtleadid)) {
				$txtleadid = NextID("iLeadID", "leads");
				$q = "INSERT INTO leads(iLeadID, iClientID, iLeadSourceID, iPropClassID, iLocID, iViewID, iZoneID, dtLead, iBudget_min, iBudget_max, vDetails, vNotes, iLeadStatusID, iUID, dtLastActivity, iScore, vLeadSource, cStatus)
				VALUES ($txtleadid, $txtclientid, 1, 0, 0, 0, 0, '" . NOW . "', 0, 0, '', '', 1, $sess_user_id, '" . NOW . "', $txtscore, '', 'I')";
				$r = sql_query($q, 'LD_E.53');
			} else {
				$q = "SELECT iLeadStatusID, iScore FROM leads WHERE iLeadID = $txtleadid";
				$r = sql_query($q, 'LD_E.109');
				list($cmbleadstatusid, $lead_score) = sql_fetch_row($r);

				if (empty($txtscore) && !empty($lead_score))
					$txtscore = $lead_score;
			}
		}
	} else { // from lead_edit
		$txtclientid = GetXFromYID("SELECT iClientID FROM leads WHERE iLeadID = $txtleadid");
	}

	if (!empty($txtleadid)) {
		if((is_array($property_ids)) && !empty(($property_ids))){
			// echo "1";
		foreach ($property_ids as $pid) {
			$txtleaddatid = NextID("iLeadDatID", "lead_dat");
			$pid = db_input($pid);

			$q = "INSERT INTO lead_dat (
				iLeadDatID, iLeadID, iUID, vTask, iTaskID, vDesc, dtTask, cDirection,cCommFlag, vVenue, dtStart, dtEnd, iLeadStatusID, iLeadActivityID,iScore, cStatus, iPropertyID, cReaction
			) VALUES (
				$txtleaddatid, $txtleadid, $txtuserid, '$txttaskcontent', '$txttask', '$txtdesc', '$txtdttask','$rddirection', '$rdcommflag', '$txtvenue', '$txtdtstart', '$txtdtend',
				'$cmbleadstatusid', '$cmbleadactivityid', $txtscore, 'I', $pid, '$rdreaction'
			)";

			// sql_query($q, 'LDAT_E.MULTI');
			$r = sql_query($q, 'LDAT_E.MULTI');
			if (!$r) {
				echo "Insert failed for property ID: $pid<br>";
			}
	}
		}else{
	// echo "2";
	$txtleaddatid = NextID("iLeadDatID", "lead_dat");
			$q = "INSERT INTO lead_dat (
				iLeadDatID, iLeadID, iUID, vTask, iTaskID, vDesc, dtTask, cDirection,cCommFlag, vVenue, dtStart, dtEnd, iLeadStatusID, iLeadActivityID,iScore, cStatus,iPropertyID, cReaction
			) VALUES (
				$txtleaddatid, $txtleadid, $txtuserid, '$txttaskcontent', '$txttask', '$txtdesc', '$txtdttask','$rddirection', '$rdcommflag', '$txtvenue', '$txtdtstart', '$txtdtend',
				'$cmbleadstatusid', '$cmbleadactivityid', $txtscore, 'I', 0, '$rdreaction'
			)";
	//echo $q;
				// sql_query($q, 'LDAT_E.MULTI');
			$r = sql_query($q, 'LDAT_E.MULTI');
			if (!$r) {
				echo "Insert failed for property ID: $pid<br>";
			}
		
		}
	// exit;


		$_SESSION[PROJ_SESSION_ID]->success_info = "Lead Activity Details Successfully Inserted for All Properties";
	} else {
		$_SESSION[PROJ_SESSION_ID]->error_info = "Lead Activity Details Could Not Be Successfully Inserted";
	}
} 
else if ($mode == 'E') {
	$q = "select * from lead_dat where iLeadDatID=$txtleaddatid";
	$r = sql_query($q, 'LDAT_E.63');
	if (!sql_num_rows($r)) {
		header("location: $edit_url?is_popup=$is_popup");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtleadid = db_output2($o->iLeadID);
	$txtuserid = db_output2($o->iUID);
	$txtuseridupdated = db_output2($o->iUID_Updated) ?? '';
	$txttaskcontent = db_output2($o->vTask);
	$txttask = db_output2($o->iTaskID);
	$txtdesc = db_output2($o->vDesc);
	$txtdttask = $o->dtTask;
	$txtdttaskupdated = $o->dtTask_Updated;
	$rddirection = db_output2($o->cDirection);
	$rdcommflag = db_output2($o->cCommFlag);
	$txtvenue = db_output2($o->vVenue);
	$txtdtstart = $o->dtStart;
	$txtdtend = $o->dtEnd;
	$cmbleadstatusid = db_output2($o->iLeadStatusID);
	$cmbleadactivityid = db_output2($o->iLeadActivityID);
	$txtscore = db_input($o->iScore);
	$txtstatus = $o->cStatus;
	$txtpropertyid = $o->iPropertyID;
	$rdreaction = $o->cReaction;

	$txtdate = date('d-m-Y', strtotime($txtdtstart));
	$txttstart = date('h:i A', strtotime($txtdtstart));
	$txttend = date('h:i A', strtotime($txtdtend));
// echo $txtuseridupdated;
// echo $txtdttaskupdated;
// exit;
	$form_mode = "U";
	$txtlmurefname_arr = GetXArrFromYID("select vName from lead_meeting_users where iLeadDatID=$txtleaddatid");
	$txtlmurefname = (count($txtlmurefname_arr)) ? implode(', ', $txtlmurefname_arr) : '';
} else if ($mode == 'U') {
//DFA($_POST);
//exit;

	$txtleadid = db_input($_POST["txtleadid"]);
	$txtuserid = $sess_user_id;
	//$txttask = db_input($_POST["txttask"]);
	$txttask = db_input($_POST["txttask"]);
	$txttaskcontent = '';
	if (isset($_POST["txttask"]) && isset($ENQUIRY_ACTIVITIES[$txttask])) {
		$txttaskcontent = $ENQUIRY_ACTIVITIES[$txttask];
	}
	$txtdesc = db_input($_POST["txtdesc"]);
	$txtdttaskupdated = NOW;
	$rddirection = '0'; // db_input($_POST["rddirection"]);
	$rdcommflag = '0'; // $_POST["rdcommflag"];
	$txtvenue = db_input($_POST["txtvenue"]);
	$txtdate = ConvertFromDMYToYMD($_POST['txtdate']);
	$txttstart = $_POST['txttstart'];
	$txttend = $_POST['txttend'];
	$cmbleadstatusid = db_input($_POST['cmbleadstatusid']);
	$cmbleadactivityid = db_input($_POST['cmbleadactivityid']);
	$txtscore = db_input($_POST['txtscore']);
	$txtpropertyid = db_input($_POST['txtpropertyid']);
	$rdreaction = isset($_POST['rdreaction']) ? $_POST['rdreaction'] : 0;

	if ($txttstart == '')
		$txttstart = '09:00 AM';
	$txtdtstart = date('Y-m-d H:i:s', strtotime($txtdate . ' ' . $txttstart));
	$txtdtend = date('Y-m-d H:i:s', strtotime($txtdate . ' ' . $txttend));

	$q = "update lead_dat set iLeadID=$txtleadid, iUID_Updated=$txtuserid, dtTask_Updated='$txtdttaskupdated',vTask='$txttaskcontent',iTaskID='$txttask', vDesc='$txtdesc', cDirection='$rddirection', cCommFlag='$rdcommflag', vVenue='$txtvenue', dtStart='$txtdtstart', dtEnd='$txtdtend', iLeadStatusID='$cmbleadstatusid', iLeadActivityID='$cmbleadactivityid', iScore='$txtscore', iPropertyID=$txtpropertyid, cReaction='$rdreaction' where iLeadDatID=$txtleaddatid";
	// echo $q;
	// exit;
	$r = sql_query($q, 'LDAT_E.81');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Lead Activity Details Successfully Updated";
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if (!$chk) {
		$txtleadid = GetXFromYID("select iLeadID from lead_dat where iLeadDatID=$txtleaddatid");

		$q = "delete from lead_dat where iLeadDatID=$txtleaddatid";
		$r = sql_query($q, 'LDAT_E.146');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Lead Activity Details Successfully Deleted";

		UpdateLeadStatus($txtleadid);

		if ($is_popup) {
			require_once("load.quickjs.php");
			?>
						<script type="text/javascript">
							F5Widget('<?php echo $disp_url; ?>', { is_lead_dat_widget: '1', lead_dat_widget_lead_id: '<?php echo $txtleadid; ?>' }, 'div_lead_dat_disp');
						</script>
				<?php
				exit;
		}

		$loc_str = $edit_url . "?mode=E&id=$txtleaddatid";
	} else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Lead Activity Details Could Not Be Deleted Because of Existing " . (CHK_ARR2Str($chk_arr)) . " Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtleaddatid";	
	header("location:" . $loc_str);
	exit;
}

if ($mode == "I" || $mode == "U") {
	$add = (isset($_POST["add_mode"])) ? $_POST["add_mode"] : 0;

	if (!empty($txtpropertyname)) {
		$property_names = explode(',', $txtpropertyname);
		foreach ($property_names as $prop_name_raw) {
			$prop_name = trim($prop_name_raw);
			if ($prop_name == '')
				continue;

			// Get iPropertyID from property name
			$property_id = GetXFromYID("SELECT iPropertyID FROM properties WHERE vName = '" . db_input($prop_name) . "'");

			if ($property_id) {
				$chk = GetXFromYID("SELECT COUNT(*) FROM lead_property WHERE iLeadID = $txtleadid AND iPropertyID = $property_id");

				if ($chk) {
					$q = "UPDATE lead_property SET cReaction = '$rdreaction', vNotes = '$txtdesc' WHERE iLeadID = $txtleadid AND iPropertyID = $property_id";
					$r = sql_query($q, 'LDAT_E.238');
				} else if (!empty($txtclientid)) {
					$q = "INSERT INTO lead_property VALUES ($txtleadid, $property_id, $txtclientid, $sess_user_id, '" . NOW . "', $sess_user_id, '" . NOW . "', '$rdreaction', '$txtdesc')";
					$r = sql_query($q, 'LDAT_E.241');
				}

				SetPropertyStats($property_id);
			}
		}
	}

	// Remove old meeting users
	$q = "DELETE FROM lead_meeting_users WHERE iLeadDatID = $txtleaddatid";
	$r = sql_query($q, 'LDAT_E.177');

	// Add meeting users
	$txtlmurefname = $_POST['txtlmurefname'];
	if ($txtlmurefname != '') {
		$lmu_arr = explode(',', $txtlmurefname);
		foreach ($lmu_arr as $lmu) {
			$lmu_name = db_input($lmu);
			if ($lmu_name == '')
				continue;

			$lmu_ref_id = $lmu_ref_type = 0;

			$q = "SELECT 'U' AS ref_type, iUID AS ref_id FROM gen_user WHERE cStatus='A' AND LOWER(vName)='" . strtolower($lmu_name) . "' 
				  UNION
				  SELECT 'C' AS ref_type, iClientID AS ref_id FROM client WHERE cStatus='A' AND LOWER(vName) LIKE '" . strtolower($lmu_name) . "' 
				  ORDER BY ref_type, ref_id";
			$r = sql_query($q, 'LDAT_E.192');
			if (sql_num_rows($r))
				list($lmu_ref_type, $lmu_ref_id) = sql_fetch_row($r);

			$lmu_id = NextID('iLeadMUID', 'lead_meeting_users');
			$q = "INSERT INTO lead_meeting_users VALUES ($lmu_id, $txtleaddatid, $txtleadid, '$lmu_ref_type', '$lmu_ref_id', '$lmu_name')";
			$r = sql_query($q, 'LDAT_E.198');
		}
	}

	UpdateLeadStatus($txtleadid);

	if ($add == "Y")
		$loc_str = $edit_url;
	else if ($mode == "I")
		$loc_str = $disp_url;
	$loc_str = $edit_url . "?mode=E&id=$txtleaddatid";

	if ($is_popup) {
		require_once("load.quickjs.php");
		?>
		<script type="text/javascript">
			F5Widget('<?php echo $disp_url; ?>', { is_lead_dat_widget: '1', lead_dat_widget_lead_id: '<?php echo $txtleadid; ?>' }, 'div_lead_dat_disp');
		</script>
		<?php
		exit;
	}
	//  exit;
	header("location:" . $loc_str);
	exit;
}


if ($txtleadid) {
	$q = "select a.iClientID, a.iLeadSourceID, a.iZoneID, a.iBudget_min, a.iBudget_max, b.vName from leads as a left outer join client as b on a.iClientID=b.iClientID where iLeadID=$txtleadid"; // a.iPropClassID, a.iLocID, 
	$r = sql_query($q, 'LDAT_E.236');
	if (sql_num_rows($r)) {
		list($client_id, $leadsource_id, $zone_id, $lead_budget_min, $lead_budget_max, $client_name) = sql_fetch_row($r); // $propclass_id, $loc_id, 
		$lead_budget_str = SetRangeStr($lead_budget_min, $lead_budget_max, 'Cr');

		$PAGE_TITLE = $client_name; // '#'.$txtleadid.' - '.$client_name;

		$PAGE_TITLE_TMP = '';
		//	if(isset($PROPCLASS_ARR[$propclass_id]))	$PAGE_TITLE_TMP .= ', '.$PROPCLASS_ARR[$propclass_id]['name'];
		//	if(isset($LOC_ARR[$loc_id])) 				$PAGE_TITLE_TMP .= ', '.$LOC_ARR[$loc_id]['name'];
		if (isset($ZONE_ARR[$zone_id]))
			$PAGE_TITLE_TMP .= ', ' . $ZONE_ARR[$zone_id]['name'];
		if ($lead_budget_str)
			$PAGE_TITLE_TMP .= ', ' . $lead_budget_str;
		if ($PAGE_TITLE_TMP != '')
			$PAGE_TITLE .= ' - ' . substr(strtolower($PAGE_TITLE_TMP), 2);
	}
}
?>
<?php include_once("load.header.php"); ?>

<link type="text/css" href="assets/js/raty/jquery.raty.css" />
<script type="text/javascript">
	function Validate(frm) {
		return true;
	}
</script>
<h3>&nbsp;<i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?>
	<div class="pull-right">
		<?php
		if ($txtleadid) {
			?>
			<a href="lead_edit.php?mode=E&id=<?php echo $txtleadid; ?>" target="_top" class="btn btn-primary"> <i
					class="fa fa-search"></i> Lead</a>
			<?php
			if (!empty($client_id)) {
				?>
				<a href="client_edit.php?mode=E&id=<?php echo $client_id; ?>" target="_top" class="btn btn-primary"> <i
						class="fa fa-search"></i> Client</a>
				<?php
			}
		}
		?>
		<a href="#" onclick="ToggleVisibility('div_visit'); return false;" class="btn btn-info"> <i
				class="fa fa-plus"></i> Visit Details</a>
		<a href="#" onclick="ToggleVisibility('div_notes'); return false;" class="btn btn-info"> <i
				class="fa fa-plus"></i> Notes</a>
	</div>
</h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-lg-12">
		<!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
		<div class="form-panel">
			<div class="form">
				<form name="frm_lead_dat" id="frm_lead_dat" class="cmxform form-horizontal style-form"
					enctype="multipart/form-data" action="<?php echo $edit_url; ?><?php if ($is_popup)
						   echo '?is_popup=1'; ?>" method="post" onSubmit="return Validate(this);">
					<input type="hidden" name="add_mode" value="N" />
					<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
					<input type="hidden" name="txtleaddatid" id="txtleaddatid" value="<?php echo $txtleaddatid; ?>" />
					<input type="hidden" name="txtstatus" id="txtstatus" value="<?php echo $txtstatus; ?>">
					<input type="hidden" name="cmbleadstatusid" id="cmbleadstatusid"
						value="<?php echo $cmbleadstatusid; ?>" />
					<input type="hidden" name="txtleadid" id="txtleadid" value="<?php echo $txtleadid; ?>">
					<input type="hidden" name="cmbleadactivityid" id="cmbleadactivityid"
						value="<?php echo $cmbleadactivityid; ?>" />
					<input type="hidden" name="txtpropertyid" id="txtpropertyid"
						value="<?php echo $txtpropertyid; ?>" />
					<?php
					if (!$txtleadid) {
						?>
						<div class="form-group">
							<label for="txtlead" class="col-sm-1 control-label lbl_txt">Lead :<span
									class="err">*</span></label>
							<div class="col-sm-7">
								<input type="text" name="txtlead" class="form-control opt_auto" id="txtlead"
									opt_id="txtleadid" opt_auto_src="auto_lead" value="" required
									placeholder="Pick one..." />
							</div>
							<label class="col-sm-2" align="right">
								<input type="hidden" name="txtscore" class="form-control" id="txtscore"
									value="<?php echo $txtscore; ?>" />
								<div id="div_score" class="pull-right" data-score="<?php echo $txtscore; ?>"></div>
							</label>
						</div>
						<?php
					}
					?>
					<div class="form-group">
						<label for="txttask" class="col-sm-1 control-label lbl_txt">What? :<span
								class="err">*</span></label>
						<div class="col-sm-3">
							<!-- <textarea name="txttask" id="txttask" class="form-control" placeholder="" required><?php //echo $txttask; ?></textarea> -->
							<?php echo FillCombo($txttask, 'txttask', 'COMBO2', '0', $ENQUIRY_ACTIVITIES_COMBO2); ?>
						</div>
						<label class="col-sm-2" align="right">
							<input type="hidden" name="txtscore" class="form-control" id="txtscore"
								value="<?php echo $txtscore; ?>" />
							<div id="div_score" class="pull-right" data-score="<?php echo $txtscore; ?>"></div>
						</label>
					</div>
					<div class="form-group">
						<label for="txtdtstart" class="col-sm-1 control-label lbl_txt">When? :<span
								class="err">*</span></label>
						<div class="col-sm-2">
							<div class="input-group">
								<input id="txtdate" class="datepicker form-control" value="<?php echo $txtdate; ?>"
									name="txtdate" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days"
									data-date-format="dd-mm-yyyy" data-date="<?php echo TODAY2; ?>" />
								<div class="input-group-btn">
									<!-- <button type="button" class="btn btn-theme04 datepickerbtn" opt_for="txtdate"><i
											class="fa fa-calendar"></i></button> -->
											<button type="button" class="btn btn-theme04"><i class="fa fa-calendar"></i></button>
								</div>
							</div>
						</div>
						<div class="col-sm-2">
							<div class="input-group">
								<input type="text" name="txttstart" id="txttstart" value="<?php echo $txttstart; ?>"
									class="form-control timepicker" data-time="<?php echo $txttstart; ?>"
									placeholder="hh:mm am" required readonly />
								<span class="input-group-btn">
									<button class="btn btn-theme04" type="button"><i class="fa fa-clock-o"></i></button>
								</span>
							</div>
						</div>
						<div class="col-sm-2">
							<div class="input-group">
								<input type="text" name="txttend" id="txttend" value="<?php echo $txttend; ?>"
									class="form-control timepicker" data-time="<?php echo $txttend; ?>"
									placeholder="hh:mm am" required readonly />
								<span class="input-group-btn">
									<button class="btn btn-theme04" type="button"><i class="fa fa-clock-o"></i></button>
								</span>
							</div>
						</div>
						<label class="col-sm-3 col-sm-offset-2"><strong>Entered By:
							</strong><?php echo GetUserName($txtuserid) . ' @ ' . FormatDate($txtdttask, 'C'); ?></label>
							<br>
							<?php
							if($txtuseridupdated !=NULL){
								?>
							
							<label class="col-sm-3 col-sm-offset-2"><strong>Updated By:
							</strong><?php echo GetUserName($txtuseridupdated) . ' @ ' . FormatDate($txtdttaskupdated, 'C'); ?></label>
							<?php
							}?>
					</div>
					<div class="form-group" style="display:none;">
						<label for="txtvenue" class="col-sm-1 control-label lbl_txt">Venue :</label>
						<div class="col-sm-6">
							<input type="text" name="txtvenue" class="form-control" id="txtvenue"
								value="<?php echo $txtvenue; ?>" />
						</div>
					</div>
					<div class="form-group">
						<label for="txtlmurefname" class="col-sm-1 control-label lbl_txt">Who? :</label>
						<div class="col-sm-10">
							<input type="text" name="txtlmurefname" id="txtlmurefname"
								class="form-control opt_auto_multi" opt_auto_src="auto_users"
								placeholder="Add Attendees..." value="<?php echo $txtlmurefname; ?>" />
						</div>
					</div>

					<div class="form-group" id="div_visit" <?php echo (!empty($txtpropertyid) || !empty($rdreaction)) ? '' : 'style="display:none;"'; ?>>
						<label for="txtpropertyname" class="col-sm-1 control-label lbl_txt">Visit Info :</label>
						<div class="col-sm-3">
							<select name="txtpropertyname[]" id="txtpropertyname" class="form-control"
								multiple="multiple" style="width: 100%" <?php if ($mode == 'E')
									echo 'disabled'; ?>>
								<?php
								$ids = array_filter(explode(',', $txtpropertyid)); // Filter out any empty values
								foreach ($ids as $id) {
									$code = GetXFromYID("select cCode from property where iPropertyID=$id");
									if (!empty($code)) { // Ensure the property code exists
										echo "<option value=\"$id\" selected>$code</option>";
									}
								}
								?>
							</select>
						</div>


						<label for="rdreaction" class="col-sm-1 control-label lbl_txt">Feedback :</label>
						<div class="col-sm-3">
							<?php echo FillRadios($rdreaction, 'rdreaction', $REACTION_ARR, '', 'B'); ?>
						</div>
						<div class="col-sm-3">
							<a href="lead_edit.php?mode=E&id=<?php echo $txtleadid; ?>&tab=3" target="_top"
								class="btn btn-info"> <i class="fa fa-search"></i> View All Visits</a>

						</div>
					</div>
					<div class="form-group" id="div_notes" <?php echo (trim($txtdesc) != '') ? '' : 'style="display:none;"'; ?>>
						<label for="txtdesc" class="col-sm-1 control-label lbl_txt">Notes :</label>
						<div class="col-sm-10">
							<textarea name="txtdesc" id="txtdesc"
								class="form-control"><?php echo $txtdesc; ?></textarea>
						</div>
					</div>
					<div class="form-group">
						<div class="col-sm-2">
							<!-- button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button -->
							<button class="btn btn-theme01" type="button" onClick="CloseColorbox();">Back</button>
						</div>
						<div class="col-sm-9">
							<button class="btn btn-theme" onclick="checkDuplicateAndSubmit('frm_lead_dat', '<?php echo $mode; ?>')" type="button">Save</button>

							<?php
							if ($mode == 'E') {
								?>
								<button class="btn btn-theme04"
									onClick="ConfirmDelete('Lead Activity', '<?php echo $edit_url . '?mode=D&id=' . $txtleaddatid; ?>&is_popup=<?php echo $is_popup; ?>');"
									type="button">Delete</button>
								<a class="btn <?php echo ($txtstatus != 'A') ? 'btn-success' : 'btn-danger'; ?> pull-right"
									onClick="ToggleLeadDatComplete(this, <?php echo $txtleaddatid; ?>);"><?php echo ($txtstatus != 'A') ? '<i class="fa fa-check"></i> done' : '<i class="fa fa-times"></i> undo'; ?></a>
								<?php
							}
							?>
						</div>
					</div>
				</form>
			</div>
		</div>
		<!-- /form-panel -->
	</div>
</div>
<!-- / row -->

<script>
	$('#txtpropertyname').select2({
		placeholder: "Select Properties",
		multiple: true,
		ajax: {
			url: '_ajax_property_search.php',
			type: 'POST',
			dataType: 'json',
			delay: 250,
			data: function (params) {
				return {
					search: params.term // search term entered by the user
				};
			},
			processResults: function (data) {
				// Assume your server returns a JSON array like: [{id: 1, text: "Property A"}, ...]
				return {
					results: data
				};
			},
			cache: true
		},
		minimumInputLength: 1
	});

</script>
<script type="text/javascript" src="assets/js/raty/jquery.raty.js"></script>
<script type="text/javascript">
	$(document).ready(function () {
		// $.fn.raty.defaults.path = '../lib/images';
		$.fn.raty.defaults.path = 'assets/js/raty/images';
		$('#div_score').raty({ targetScore: '#txtscore', score: <?php echo $txtscore; ?> });
		// $('.div_score').raty({cancel : true, target : '#txtscore'});
		// $('#cmbleadstatusid').click(function () { $(this).attr('style', ''); });
	});

	function MarkAsComplete(id, lid, stat) {
		var myRandom = parseInt(Math.random() * 99999999);  // cache buster
		$.get(ajax_url, { response: "MARK_LEAD_DAT_COMPLETE", ld_id: $('#txtleaddatid').val(), rand: myRandom }, function (result) {
			F5(true);
		}).error(function () {
			alert('error');
		});
	}
</script>
<script>
function checkDuplicateAndSubmit(formId, mode) {
	//alert(mode);
    if (mode !== 'A') {
        document.getElementById(formId).submit();
        return;
    }

    const form = document.getElementById(formId);
    let leadIdRaw = document.getElementById('txtleadid').value.trim();
//alert(leadIdRaw);
   
    const leadId = parseInt(leadIdRaw, 10);
	//  if (!/^\d+$/.test(leadIdRaw)) {
	// 	alert("lead");
    //     form.submit();
    //     return;
    // }

    const taskId = form.txttask.value;

    // const propertyElements = form.querySelectorAll('[name="txtpropertyname[]"]');
    // const propertyIds = Array.from(propertyElements).map(el => el.value);
	const selectElement = document.getElementById('txtpropertyname');
const propertyIds = Array.from(selectElement.selectedOptions).map(option => option.value).filter(v => v);

//alert(propertyIds.length);
    if (propertyIds.length === 0) {
	//	alert("1");
        form.submit();
        return;
    }
//alert("2");
    fetch('_check_property_visited.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ 
            leadId: leadId, 
            taskId: taskId,
            'propertyIds[]': propertyIds 
        })
    })
    .then(response => response.json())
    .then(visitedProperties => {
        if (visitedProperties.length > 0) {
            if (confirm(`The lead has already associated with property ID(s): ${visitedProperties.join(', ')} with the same task. Do you still want to continue?`)) {
                form.submit();
            } else {
                alert('Submission cancelled.');
            }
        } else {
            form.submit();
        }
    });
}
</script>




<?php include_once("load.footer.php"); ?>
<?php
function GetNextLeadStatus($id)
{
	$ls_id = GetXFromYID("select iLeadStatusID from leads where iLeadID=" . $id);
	$ls_id_next = GetXFromYID("select iLeadStatusID from lead_status where iRank>(select iRank from lead_status where iLeadStatusID=$ls_id) and cStatus='A' order by iRank limit 1");
	return (!empty($ls_id_next)) ? $ls_id_next : $ls_id;
}
?>