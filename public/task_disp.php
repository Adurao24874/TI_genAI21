<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Tasks';
$MEMORY_TAG = 'GEN_TAGS';
$USER_ARR = GetXArrFromYID("select iUID,vName from gen_user where cStatus='A'", 3);
$TASK_STATUS = array('U' => 'UnSeen', 'S' => 'Seen', 'P' => 'Pending', 'C' => 'Complete');
$disp_url = "task_disp.php";
$edit_url = "task_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$txtfrmdate = '';
$txttodate = '';
$txtfrmcrdate = '';
$txttocrdate = '';
$cmbtask_frm = '';
$cmbtask_to = $sess_user_id;
$cmbstatus = 'P';
$record_count = 0;

if (isset($_POST['srch_mode']) && $_POST['srch_mode'] == 'SUBMIT') {
	$txtkeyword = $_POST['txtkeyword'];
	$cmbstatus = $_POST['cmbstatus'];
	$txtfrmdate = $_POST['txtfrmdate'];
	$txttodate = $_POST['txttodate'];
	$cmbtask_frm = $_POST['cmbtask_frm'];
	$cmbtask_to = $_POST['cmbtask_to'];
	$txtfrmcrdate = $_POST['txtfrmcrdate'];
	$txttocrdate = $_POST['txttocrdate'];

	$params = '&keyword=' . $txtkeyword . '&txtfrmdate=' . $txtfrmdate . '&txttodate=' . $txttodate . '&cmbtask_frm=' . $cmbtask_frm . '&cmbtask_to=' . $cmbtask_to . '&txtfrmcrdate=' . $txtfrmcrdate . '&txttocrdate=' . $txttocrdate . '&status=' . $cmbstatus;
	header('location: ' . $disp_url . '?srch_mode=QUERY' . $params);
} else if (isset($_GET['srch_mode']) && $_GET['srch_mode'] == 'QUERY') {
	$is_query = true;

	if (!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
	if (!empty($_GET['txtfrmdate'])) $txtfrmdate = $_GET['txtfrmdate'];
	if (!empty($_GET['txttodate'])) $txttodate = $_GET['txttodate'];
	if (!empty($_GET['cmbtask_frm'])) $cmbtask_frm = $_GET['cmbtask_frm'];
	if (isset($_GET['cmbtask_to'])) $cmbtask_to = $_GET['cmbtask_to'];
	if (!empty($_GET['txtfrmcrdate'])) $txtfrmcrdate = $_GET['txtfrmcrdate'];
	if (!empty($_GET['txttocrdate'])) $txttocrdate = $_GET['txttocrdate'];
	if (isset($_GET['status'])) $cmbstatus = $_GET['status'];
} else if (isset($_GET['srch_mode']) && $_GET['srch_mode'] == 'MEMORY') {
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

$srch_style = $criteria = $cond = '';

if (!empty($txtkeyword)) {
	$execute_query = true;
	$cond .= " and (vTitle like '%$txtkeyword%' or vDesc like '%$txtkeyword%')";
	$criteria .= ", Keyword: '$txtkeyword'";
}
if (!empty($txtfrmdate) || !empty($txttodate)) {
	$execute_query = true;
	$regfrom = ConvertFromDMYToYMD($txtfrmdate);
	$regto = ConvertFromDMYToYMD($txttodate);

	if (!empty($regfrom) && empty($regto)) {
		$cond .= " and dtDeadline >= '$regfrom'";
		$criteria .= ", Keyword: '$txtfrmdate'";
	} elseif (!empty($regto) && empty($regfrom)) {
		$cond .= " and dtDeadline >= '$regto'";
		$criteria .= ", Keyword: '$txttodate'";
	} else {
		$cond .= " and dtDeadline between '$regfrom' and '$regto'";
		$criteria .= ", Keyword: '$txtfrmdate - $txttodate'";
	}
}

if (!empty($txtfrmcrdate) || !empty($txttocrdate)) {
	$execute_query = true;
	$regfrom = ConvertFromDMYToYMD($txtfrmcrdate);
	$regto = ConvertFromDMYToYMD($txttocrdate);

	if (!empty($regfrom) && empty($regto)) {
		$cond .= " and dtCreate >= '$regfrom'";
		$criteria .= ", Keyword: '$txtfrmcrdate'";
	} elseif (!empty($regto) && empty($regfrom)) {
		$cond .= " and dtCreate >= '$regto'";
		$criteria .= ", Keyword: '$txttocrdate'";
	} else {
		$cond .= " and dtCreate between '$regfrom' and '$regto'";
		$criteria .= ", Keyword: '$txtfrmcrdate - $txttocrdate'";
	}
}

if (!empty($cmbtask_frm) && $cmbstatus != '0') {
	$execute_query = true;
	$cond .= " and (iUID_from = $cmbtask_frm) ";
	//$criteria .= ", Keyword: '$txtkeyword'" ;
}
if (!empty($cmbtask_to) && $cmbstatus != '0') {
	$execute_query = true;
	$cond .= " and (iUID_to = $cmbtask_to) ";
	//$criteria .= ", Keyword: '$txtkeyword'" ;
}

if (!empty($cmbstatus)) {
	$execute_query = true;
	if ($cmbstatus == 'P' || $cmbstatus == 'U')
		$stat = 'N';
	elseif ($cmbstatus == 'C' || $cmbstatus == 'S')
		$stat = 'Y';

	if ($cmbstatus == 'P' || $cmbstatus == 'C')
		$cond .= " and cComplete = '$stat' ";
	elseif ($cmbstatus == 'U' || $cmbstatus == 'S')
		$cond .= " and cSeen = '$stat' ";
	else
		$cond .= " and cStatus = '$cmbstatus' ";

	$criteria .= ', Status: ' . $TASK_STATUS[$cmbstatus];
}

if ($execute_query) {
	$criteria = substr($criteria, 1);
	if ($is_query) $srch_style = 'display:none;';
} else
	$criteria = 'Search Filters:';

$q = "select * from task where 1 $cond order by iRank, vTitle";
$r = sql_query($q, 'SRV_D.60');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
<h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
	<div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
			<button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button>
		</a> </div>
</h3>
<form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
	<input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
	<input type="hidden" name="cmbsourceid" id="cmbsourceid" value="0" />

	<div class="content-panel" style="padding-left:10px;padding-right:10px;">


		<div class="row mt task-div">
			<div class="col-md-3">


				<div class="form-group w-100">
					<br>
					<input type="text" class="form-control opt_auto_multi w-100" id="txtkeyword" name="txtkeyword" placeholder="Text Search" value="<?php echo $txtkeyword; ?>" />
				</div>
			</div>
			<div class="col-md-3">
				<div class="form-group w-100">
					<label class="lbl_txt" for="txtfrmdate">Completion Date from: </label><br>
					<div class="d-flex">
						<input id="txtfrmdate" class="datepicker form-control w-100" value="<?php echo FormatDate($txtfrmdate, "U"); ?>" name="txtfrmdate" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
						<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtfrmdate"><i class="fa fa-remove"></i></button>
				    </div>
				</div>
			</div>
			<div class="col-md-3">

				<div class="form-group w-100">
					<label class="lbl_txt" for="txttodate">Completion Date to: </label><br>
					<div class="d-flex">
						<input id="txttodate" class="datepicker form-control w-100" value="<?php echo FormatDate($txttodate, "U"); ?>" name="txttodate" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
						<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txttodate"><i class="fa fa-remove"></i></button>
				    </div>
				</div>

			</div>


			<div class="col-md-3">
				<div class="form-group w-100">
					<label class="lbl_txt" for="txtfrmcrdate">Creation Date from: </label>
					<div class="d-flex">
						<input id="txtfrmcrdate" class="datepicker form-control w-100" value="<?php echo FormatDate($txtfrmcrdate, "U"); ?>" name="txtfrmcrdate" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
						<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtfrmcrdate"><i class="fa fa-remove"></i></button>
				    </div>
				</div>
			</div>



			<div class="col-md-3">

				<div class="form-group w-100">
					<label class="lbl_txt" for="txttocrdate">Creation Date to: </label><br>
					<div class="d-flex">
						<input id="txttocrdate" class="datepicker form-control w-100" value="<?php echo FormatDate($txttocrdate, "U"); ?>" name="txttocrdate" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014" />
						<button type="button" class="btn btn-theme04 datepickerclr" opt_for="txttocrdate"><i class="fa fa-remove"></i></button>
			        </div>
				</div>
			</div>


			<div class="col-md-3">
				<div class="form-group w-100">
					<label class="lbl_txt" for="txttodate">From: </label><br>
					<?php echo FillCombo($cmbtask_frm, 'cmbtask_frm', 'COMBO', 'Y', $USER_ARR); ?>
				</div>

			</div>

			<?php if ($sess_user_level != 3) { ?>
				<div class="col-md-3">
					<div class="form-group w-100">
						<label class="lbl_txt" for="txttodate">To: </label><br>
						<?php echo FillCombo($cmbtask_to, 'cmbtask_to', 'COMBO', 'Y', $USER_ARR); ?>
					</div>
				</div>
			<?php } else { ?>
				<div class="col-md-3">
					<div class="form-group w-100">
						<label class="lbl_txt" for="txttodate">To: </label><br>
						<select class="form-control" name="cmbtask_to" id="cmbtask_to" disabled>
							<?php foreach ($USER_ARR as $key => $value) { ?>

								<option value="<?php echo $key; ?>" <?php echo ($key == $cmbtask_to) ? 'selected' : ''; ?>>
									<?php echo $value; ?>
								</option>
							<?php } ?>
						</select>
						<input type="hidden" name="cmbtask_to" value="<?php echo $cmbtask_to; ?>">
					</div>
				</div>
			<?php } ?>
			<div class="col-md-3">
					<div class="form-group w-100">
			<label class="lbl_txt" for="cmbpropclassid">Status: </label>
			

			<div class="d-flex">
				<?php echo FillCombo($cmbstatus, 'cmbstatus', 'COMBO', '0', $TASK_STATUS); ?>
				<button type="submit" class="btn btn-theme"><i class="fa fa-search"></i></button>
				<button type="button" class="btn btn-danger" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
			</div>

			</div>
			</div>

		</div>

		<!--<a href="#" class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></a>-->
	</div>
	</div>
	</div>
</form>
<br>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-md-12">
		<div class="content-panel">
			<!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr -->
			<table id="tblshowcase" class="table table-striped table-hover">
				<thead>
					<tr>
						<th width="1%">#</th>
						<th><?php echo $record_count; ?> Records</th>
						<th width="10%">Deadline</th>
						<th width="5%">Complete</th>
						<th width="5%">Seen</th>
						<!--<th width="5%">Status</th>-->
					</tr>
				</thead>
				<tbody>
					<?php
					if ($record_count) {
						for ($i = 1; $o = sql_fetch_object($r); $i++) {
							$x_id = db_output2($o->iTaskID);
							$x_name = db_output2($o->vTitle);
							$txtcomplete = db_output2($o->cComplete);
							$txtdesc = db_output2($o->vDesc);
							$txtseen = db_output2($o->cSeen);
							$deadline = db_output2($o->dtDeadline);
							$x_stat = db_output2($o->cStatus);

							$seen = ($txtseen == 'Y') ? 'Seen' : 'Not Seen';
							$complete = ($txtcomplete == 'Y') ? 'Complete' : 'Not Complete';

							if ($x_name == '') $x_name = '- undefined -';
							$x_seen_str = GetStatusImageString3('SEEN_TASK', $txtseen, $x_id);
							$x_complete_str = GetStatusImageString3('COMP_TASK', $txtcomplete, $x_id);
							$x_name_str = ($is_manager) ? '<a href="' . $edit_url . '?mode=E&id=' . $x_id . '">' . $x_name . '</a>' : $x_name;
					?>
							<tr>
								<td align="right"><?php echo $i; ?>.
									<input type="hidden" name="txtrankid[]" value="<?php echo $x_id; ?>">
								</td>
								<td><?php echo $x_name_str; ?><br>
									<em><?php echo $txtdesc; ?></em>
								</td>
								<td><?php echo FormatDate($deadline, 'F'); ?></td>
								<td><?php echo $x_complete_str; ?></td>
								<td><?php echo $x_seen_str; ?></td>
								<!--<td align="center" id="status_<?php //echo $x_id; 
																	?>"><?php //echo $x_stat_str; 
																							?></td>-->
							</tr>
					<?php
						}
					}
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
		var id_str = '';
		$("#tblshowcase tbody").sortable({
			opacity: 0.6,
			cursor: 'move',
			update: function(ev, ui) {
				$('input[name="txtrankid[]"]').each(function() {
					id_str += jQuery(this).val() + ',';
				});
				$.get("includes/ajax.inc.php", {
					response: "UPDATE_SORT",
					mode: 'GEN_TAGS',
					id_str: id_str
				}, function(records) {
					//alert(records); 
				});
			},
		});
	});
</script>