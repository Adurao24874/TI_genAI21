<?php
require_once('./includes/common.php');
include_once("GoogleCalendar.php");
// echo "<pre>";
// print_r($_SESSION);
// exit;

$PAGE_TITLE = 'Tasks';
if (isset($_GET["mode"]))
	$mode = $_GET["mode"];
else if (isset($_POST["mode"]))
	$mode = $_POST["mode"];
else
	$mode = "A";

if (isset($_GET["id"]))
	$txttaskid = $_GET["id"];
else if (isset($_POST["txttaskid"]))
	$txttaskid = $_POST["txttaskid"];
else
	$mode = "A";

$disp_url = "task_disp.php";
$edit_url = "task_edit.php";

$USER_ARR = GetXArrFromYID("select iUID,vName from gen_user where cStatus='A'", 3);
$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
$client_id = 'YOUR_GOOGLE_OAUTH_CLIENT_ID';
$client_secret = 'YOUR_GOOGLE_OAUTH_CLIENT_SECRET';
function ConvertFromYMDToYMDOnly($ymd)
{
	return date('Y-m-d', strtotime($ymd));
}

if ($mode == 'A') {
	$txttaskid = '0';
	$txtname = '';
	$txtdtdeadline = '';
	$txtdesc = '';
	$txttask_frm = $sess_user_id;
	$txtdtcreation = NOW;
	$txttask_to = '';
	$txtseen = 'N';
	$txtdtseen = '';
	$txtcomplete = '';
	$txtdtcomplete = '';
	$txttime = '';

	$rdstatus = 'A';
	$eventId = '';
	$form_mode = "I";
	$code_flag = '0';
}
else if ($mode == 'I') {
	$txtname = db_input($_POST["txtname"]);
	$txttime = db_input($_POST["txttime"]);
	$txtdtdeadline = ConvertFromDMYToYMD(db_input($_POST['txtdtdeadline']));
	$txtdtdeadlineFull = date('Y-m-d H:i:s', strtotime($txtdtdeadline . ' ' . $txttime));
	$txtdesc = db_input($_POST["txtdesc"]);
	$txttask_frm = $sess_user_id;
	$txttask_to = db_input($_POST["txttask_to"]);
	$txtdtcreation = NOW;
	$rdstatus = 'A';

	// Step 1: Check recipient's Google auth first
	$user_row = sql_get_data(sql_query("SELECT vEmailID, vGoogleToken, dtTokenExpiry, vGoogleId FROM gen_user WHERE iUID = $txttask_to"));
	$to_user_email = $user_row[0]->vEmailID ?? '';
	$google_token = $user_row[0]->vGoogleToken ?? '';
	$token_expiry = $user_row[0]->dtTokenExpiry ?? '';
	$google_uid = $user_row[0]->vGoogleId ?? '';

	if (empty($google_token) || empty($google_uid) || empty($token_expiry)) {
		// User not yet authorized
		$_SESSION['redirect_param'] = $edit_url . "?mode=I"; // or pass original form values via session if needed
		header("Location: " . SITE_ADDRESS . "oauth2_start.php?uid=$txttask_to");
		exit;
	}

	$expiry_time = strtotime($token_expiry);
	if (time() >= $expiry_time - 60) {
		// Token expired – need re-auth
		$_SESSION['redirect_param'] = $edit_url . "?mode=I";
		header("Location: " . SITE_ADDRESS . "oauth2_start.php?uid=$txttask_to");
		exit;
	}

	// ✅ Authorized → now insert task
	$txttaskid = NextID("iTaskID", "task");

	$q = "INSERT INTO task (
			iTaskID, iUID_from, iUID_to, vTitle, dtDeadline, vDesc, dtCreate, cStatus
		) VALUES (
			$txttaskid, $txttask_frm, $txttask_to, '$txtname',
			" . (!empty($txtdtdeadlineFull) ? "'$txtdtdeadlineFull'" : "NULL") . ",
			'$txtdesc', '$txtdtcreation', '$rdstatus'
		)";
	$r = sql_query($q, 'SRV_E.60');

	if (!$r) {
		$_SESSION[PROJ_SESSION_ID]->error_info = "Task could not be saved.";
		header("location: $edit_url?mode=I");
		exit;
	}

	// Prepare task data for calendar
	$startTime = date('H:i', strtotime($txttime));
	$taskData = [
		'subject' => $txtname,
		'description' => $txtdesc,
		'task_date' => ConvertFromYMDToYMDOnly($txtdtdeadline),
		'task_time' => $startTime,
		'attendees' => [$to_user_email]
	];

	// ⚠️ You still need an access token here to call Calendar API
	// You should get it and store it during oauth2_start.php
	$access_token = ''; // get from vGoogleAccessToken or elsewhere
	$calendar = new GoogleCalendar($access_token);
	$eventId = $calendar->createEvent($taskData);

	if ($eventId) {
		sql_query("UPDATE task SET vGoogleEventID = '$eventId' WHERE iTaskID = $txttaskid", 'SRV_E.70');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Task saved and calendar event created.";
	} else {
		$_SESSION[PROJ_SESSION_ID]->error_info = "Task saved, but calendar event creation failed.";
	}

	header("location: $edit_url?mode=E&id=$txttaskid");
	exit;
}


 else if ($mode == 'E') {
	$q = "select * from task where iTaskID=$txttaskid";
	$r = sql_query($q, 'SRV_E.55');
	if (!sql_num_rows($r)) {
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r);

	$txtname = db_output2($o->vTitle);
	$txtdtdeadline = db_output2($o->dtDeadline);
	$txttime = date('h:i A', strtotime($txtdtdeadline));
	$txtdesc = db_output2($o->vDesc);
	$txttask_frm = db_output2($o->iUID_from);
	$txttask_to = db_output2($o->iUID_to);
	$txtseen = db_output2($o->cSeen);
	$txtdtseen = db_output2($o->dtSeen);
	$txtcomplete = db_output2($o->cComplete);
	$txtdtcomplete = db_output2($o->dtComplete);
	$eventId = db_output2($o->vGoogleEventID);
	if ($txtseen != 'Y' && $sess_user_id == $txttask_to) {
		$q = "update task set dtSeen='" . NOW . "', cSeen='Y' where iTaskID=$txttaskid";
		$r = sql_query($q, 'SRV_E.81');
	}

	$form_mode = "U";
	$code_flag = '1';
} else if ($mode == 'U') {
	$txttaskid = db_input($_POST["txttaskid"]); // Make sure you have this!
	$txtname = db_input($_POST["txtname"]);
	$txttime = db_input($_POST["txttime"]);
	$txtdtdeadline = ConvertFromDMYToYMD(db_input($_POST['txtdtdeadline']));
	$txtdtdeadlineFull = date('Y-m-d H:i:s', strtotime($txtdtdeadline . ' ' . $txttime));
	$txtdesc = db_input($_POST["txtdesc"]);
	$txttask_to = db_input($_POST["txttask_to"]);
	$eventId = db_input($_POST["eventId"]);
	$rdstatus = 'A';

	$txtdtdeadlineSQL = (!empty($txtdtdeadlineFull) ? "'$txtdtdeadlineFull'" : 'NULL');
	$err_arr[] = MustString($txtname);

	$q = "UPDATE task SET vTitle='$txtname', vDesc='$txtdesc', iUID_to='$txttask_to', dtDeadline=$txtdtdeadlineSQL, cStatus='$rdstatus' WHERE iTaskID=$txttaskid";
	$r = sql_query($q, 'SRV_E.81');

	if ($r) {
		$to_user_email = GetXFromYID("SELECT vEmailID FROM gen_user WHERE iUID= $txttask_to");
		if (!empty($to_user_email) && !empty($eventId)) {
			$taskData = [
				'subject' => $txtname,
				'description' => $txtdesc,
				'task_date' => ConvertFromYMDToYMDOnly($txtdtdeadline),
				'task_time' => date('H:i', strtotime($txttime)),
				'attendees' => [$to_user_email]
			];

			// Get Google Token for iUID_to
			$google_token = sql_get_data(sql_query("SELECT * FROM user_google_tokens WHERE iUID = $txttask_to"));
			if (!empty($google_token)) {
				$google_token = $google_token[0];
				$accessToken = null;
				$created_time = strtotime($google_token->token_created);
				$expires_in = intval($google_token->expires_in);

				if (time() < ($created_time + $expires_in - 60)) {
					$accessToken = $google_token->access_token;
				} else {
					// Refresh token
					$fields = [
						'client_id' => $client_id,
						'client_secret' => $client_secret,
						'refresh_token' => $google_token->refresh_token,
						'grant_type' => 'refresh_token'
					];

					$ch = curl_init('https://oauth2.googleapis.com/token');
					curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
					$response = curl_exec($ch);
					curl_close($ch);

					$data = json_decode($response, true);

					if (!empty($data['access_token'])) {
						$accessToken = $data['access_token'];
						$new_expires_in = $data['expires_in'];
						$now = date('Y-m-d H:i:s');

						sql_query("UPDATE user_google_tokens SET access_token = '$accessToken', token_created = '$now', expires_in = $new_expires_in WHERE iUID = $txttask_to", 'TOK_REFRESH');
					}
				}

				if (!empty($accessToken)) {
					$calendar = new GoogleCalendar($accessToken);
					$updated = $calendar->updateEvent($eventId, $taskData);

					if ($updated) {
						$_SESSION[PROJ_SESSION_ID]->success_info = "Task and Calendar Event Successfully Updated";
					} else {
						$_SESSION[PROJ_SESSION_ID]->error_info = "Task updated, but event could not be updated in Google Calendar.";
					}
				} else {
					$_SESSION[PROJ_SESSION_ID]->error_info = "Task updated, but Google access token not found.";
				}
			} else {
				$_SESSION[PROJ_SESSION_ID]->error_info = "Task updated, but user has not authorized Google Calendar access.";
			}
		}
	} else {
		if (!empty($to_user_email)) {
			// Try to create a new event
			$taskData = [
				'subject' => $txtname,
				'description' => $txtdesc,
				'task_date' => ConvertFromYMDToYMDOnly($txtdtdeadline),
				'task_time' => date('H:i', strtotime($txttime)),
				'txttask_to' => $txttask_to,
				'attendees' => [$to_user_email]
			];

			// Get token for recipient (iUID_to)
			$google_token = sql_get_data(sql_query("SELECT * FROM user_google_tokens WHERE iUID = $txttask_to"));
			if (!empty($google_token)) {
				$google_token = $google_token[0];
				$accessToken = null;

				$created_time = strtotime($google_token->token_created);
				$expires_in = intval($google_token->expires_in);

				if (time() < ($created_time + $expires_in - 60)) {
					$accessToken = $google_token->access_token;
				} else {
					// Refresh token
					$fields = [
						'client_id' => $client_id,
						'client_secret' => $client_secret,
						'refresh_token' => $google_token->refresh_token,
						'grant_type' => 'refresh_token'
					];

					$ch = curl_init('https://oauth2.googleapis.com/token');
					curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
					$response = curl_exec($ch);
					curl_close($ch);

					$data = json_decode($response, true);
					if (!empty($data['access_token'])) {
						$accessToken = $data['access_token'];
						$new_expires_in = $data['expires_in'];
						$now = date('Y-m-d H:i:s');

						sql_query("UPDATE user_google_tokens SET access_token = '$accessToken', token_created = '$now', expires_in = $new_expires_in WHERE iUID = $txttask_to", 'TOK_REFRESH');
					}
				}

				if (!empty($accessToken)) {
				
					$calendar = new GoogleCalendar($accessToken);
					$newEventId = $calendar->createEvent($taskData);
					if ($newEventId) {
						sql_query("UPDATE task SET vGoogleEventID = '$newEventId' WHERE iTaskID = $txttaskid", 'SRV_E.83');
						$_SESSION[PROJ_SESSION_ID]->success_info = "Task updated and new event created in Google Calendar.";
					} else {
						$_SESSION[PROJ_SESSION_ID]->error_info = "Task updated, but failed to create new event in Google Calendar.";
					}
				} else {
					$_SESSION[PROJ_SESSION_ID]->error_info = "Task updated, but no valid Google access token.";
				}
			} else {
				$_SESSION[PROJ_SESSION_ID]->error_info = "Task updated, but user has not authorized Google Calendar access.";
			}
		} else {
			$_SESSION[PROJ_SESSION_ID]->success_info = "Task updated (no recipient email to create event).";
		}

	}

	$add = isset($_POST["add_mode"]) ? $_POST["add_mode"] : 0;
	if ($add == "Y")
		$loc_str = $edit_url;
	else
		$loc_str = $edit_url . "?mode=E&id=$txttaskid";

	header("location:" . $loc_str);
	exit;
} elseif ($mode == "D") {
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"] == "Y") ? true : false;
	$loc_str = $disp_url;

	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if (!$chk) {
		// 1. Fetch eventId and user ID from task
		$task_row = sql_get_data(sql_query("SELECT vGoogleEventID, iUID_to FROM task WHERE iTaskID = $txttaskid"));
		if (!empty($task_row)) {
			$eventId = $task_row[0]->vGoogleEventID;
			$task_to_uid = $task_row[0]->iUID_to;

			if (!empty($eventId)) {
				// 2. Get Google token
				$google_token = sql_get_data(sql_query("SELECT * FROM user_google_tokens WHERE iUID = $task_to_uid"));
				if (!empty($google_token)) {
					$google_token = $google_token[0];
					$accessToken = null;

					$created_time = strtotime($google_token->token_created);
					$expires_in = intval($google_token->expires_in);

					if (time() < ($created_time + $expires_in - 60)) {
						$accessToken = $google_token->access_token;
					} else {
						// Refresh token
						$fields = [
							'client_id' => $client_id,
							'client_secret' => $client_secret,
							'refresh_token' => $google_token->refresh_token,
							'grant_type' => 'refresh_token'
						];

						$ch = curl_init('https://oauth2.googleapis.com/token');
						curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
						curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
						$response = curl_exec($ch);
						curl_close($ch);

						$data = json_decode($response, true);

						if (!empty($data['access_token'])) {
							$accessToken = $data['access_token'];
							$new_expires_in = $data['expires_in'];
							$now = date('Y-m-d H:i:s');

							sql_query("UPDATE user_google_tokens SET access_token = '$accessToken', token_created = '$now', expires_in = $new_expires_in WHERE iUID = $task_to_uid", 'TOK_REFRESH');
						}
					}

					if (!empty($accessToken)) {
						$calendar = new GoogleCalendar($accessToken);
						$deleted = $calendar->deleteEvent($eventId);

						if (!$deleted) {
							$_SESSION[PROJ_SESSION_ID]->error_info = "Google Calendar event could not be deleted.";
						}
					}
				}
			}
		}

		// 3. Delete from DB
		$q = "DELETE FROM task WHERE iTaskID=$txttaskid";
		$r = sql_query($q, 'SRV_E.118');
		$_SESSION[PROJ_SESSION_ID]->success_info = "Task Details Successfully Deleted";
	} else {
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Task Details Could Not Be Deleted Because of Existing " . (CHK_ARR2Str($chk_arr)) . " Dependencies";
	}

	header("location:" . $loc_str);
	exit;
}

?>
<script type="text/javascript">
	function MarkComplete() {
		val = document.getElementById('txtcomplete').value;
		var myRandom = parseInt(Math.random() * 99999999);  // cache buster
		$.get(ajax_url, { response: val, tsk_id: <?php echo $txttaskid; ?>, rand: myRandom }, function (result) {
			F5(true);
		}).error(function () {
			alert('error');
		});
	}
	function MarkInComplete() {
		var myRandom = parseInt(Math.random() * 99999999);  // cache buster
		$.get(ajax_url, { response: "TASK_INCOMPLETE", tsk_id: <?php echo $txttaskid; ?>, rand: myRandom }, function (result) {
			F5(true);
		}).error(function () {
			alert('error');
		});
	}
</script>
<?php include_once("load.header.php"); ?>
<h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?></h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-lg-12">
		<!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
		<div class="form-panel">
			<div class="form">
				<form name="frm_task" id="frm_task" class="cmxform form-horizontal style-form"
					enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post"
					onSubmit="return Validate(this);">
					<input type="hidden" name="add_mode" value="N" />
					<input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
					<input type="hidden" name="txttaskid" value="<?php echo $txttaskid; ?>" />
					<input type="hidden" name="eventId" value="<?php echo $eventId; ?>" />


					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
						<div class="col-lg-10">
							<input type="text" name="txtname" class="form-control" id="txtname"
								value="<?php echo $txtname; ?>" required />
						</div>
					</div>
					<div class="form-group">
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Description :</label>
						<div class="col-lg-10">
							<textarea name="txtdesc" id="txtdesc"
								class="form-control"><?php echo $txtdesc; ?></textarea>
						</div>
					</div>
					<div class="form-group">
						<label class="control-label col-lg-2 lbl_txt">Deadline :</label>
						<div class="col-sm-2">
							<div class="input-group">
								<input id="txtdtdeadline" class="datepicker form-control timepicker-24"
									value="<?php echo FormatDate($txtdtdeadline, "U"); ?>" name="txtdtdeadline"
									type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days"
									data-date-format="dd-mm-yyyy" data-date="2014-01-18T15:00:00Z" />
								<span class="input-group-btn">
									<button type="button" class="btn btn-theme04 datepickerclr"
										opt_for="txtdtdeadline"><i class="fa fa-remove"></i></button>
								</span>
							</div>
						</div>
						<div class="col-sm-2">
							<div class="input-group">
								<input type="text" name="txttime" id="txttime" value="<?php echo $txttime; ?>"
									class="form-control timepicker" data-time="<?php echo $txttime; ?>"
									placeholder="hh:mm am" required readonly />
								<span class="input-group-btn">
									<button class="btn btn-theme04" type="button"><i class="fa fa-clock-o"></i></button>
								</span>
							</div>
						</div>
						<label for="txtname" class="control-label col-lg-2 lbl_txt">Assigned To :</label>
						<div class="col-sm-2">
							<?php echo FillCombo($txttask_to, 'txttask_to', 'COMBO', 'Y', $USER_ARR); ?>
						</div>
					</div>
					<div class="form-group">
						<div class="col-lg-2">
							<button class="btn btn-theme01" type="button"
								onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
						</div>
						<div class="col-lg-10">
							<button class="btn btn-theme" type="submit">Save</button>
							<button class="btn btn-theme04"
								onClick="ConfirmDelete('Task', '<?php echo $edit_url . '?mode=D&id=' . $txttaskid; ?>');"
								type="button">Delete</button>
							<?php
							if (!empty($txttaskid)) {
								?>
								<button class="btn btn-success pull-right" onClick="MarkComplete()" id="txtcomplete"
									name="txtcomplete"
									value="<?php echo ($txtcomplete == 'N') ? 'TASK_COMPLETE' : 'TASK_COMPLETE'; ?>"
									type="button"><?php echo ($txtcomplete == 'N') ? 'Mark As Complete' : 'Mark As In Complete'; ?></button>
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
<?php include_once("load.footer.php"); ?>