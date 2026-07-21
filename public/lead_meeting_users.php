<?php
$is_include = false;
if(isset($_GET['mode']) && $_GET['mode'] == 'INCLUDE')
{
	$NO_PRELOAD;
	require_once('./includes/common.php');

	$txtleaddatid = $_GET['ld_id'];
	$is_include = true;
}

$q = "select iLeadMUID, cRefType, iRefID, vName from lead_meeting_users where iLeadDatID=$txtleaddatid order by vName";
$r = sql_query($q, 'LD_MT_U.10');
$record_count = sql_num_rows($r);

if(!$is_include)
{
?>
<div class="form-panel">
  <div class="form" id="div_lead_meeting_users">
    <table id="tbl_lead_meeting_users" class="table table-striped table-hover">
      <thead>
        <tr>
          <th><?php echo $record_count; ?> Attendees</th>
        </tr>
      </thead>
      <tbody id="tbody_lead_meeting_users">
      <?php	
}

if($record_count)
{
	for($i=1; list($x_id, $ref_type, $ref_id, $x_name) = sql_fetch_row($r); $i++)
	{
?>
        <tr>
          <td><?php echo $i; ?>. <?php echo $x_name; ?><button class="pull-right btn btn-danger btn-xs" onclick="DeleteLeadMeetingUser('<?php echo $x_id; ?>');"><i class="fa fa-remove"></i></button></td>
        </tr>
        <?php
	}
}
else
	echo '<tr><td>No Attendees Marked...</td></tr>';

if(!$is_include)
{
?>
      </tbody>
      <tfoot>
      <td><input type="hidden" name="txtlmurefid" id="txtlmurefid" value="0" />
          <input type="text" name="txtlmurefname" id="txtlmurefname" class="form-control opt_auto" opt_id="txtlmurefid" opt_auto_src="auto_users" placeholder="Add New..." style="width:75%;display:inline;" />
          <button name="btn_add_lmu" class="btn btn-info" onClick="AddLeadMeetingUser();"><i class="fa fa-plus"></i></button></td>
        </tfoot>
    </table>
  </div>
</div>
<?php
}
?>