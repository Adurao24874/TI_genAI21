<?php
require_once('./includes/common.php');

header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Content-type: application/csv");
header("Content-Disposition: attachment; filename=SOP_Checklist_Export[".time()."].csv");

$txtdealid = $_GET['id'] ?? $_POST['txtdealid'] ?? 0;
$applicability = GetXFromYID("SELECT cApplicability FROM deal WHERE iDealID = $txtdealid");

$q = "SELECT s.vName as stage_name, sc.vName as subtask_name
      FROM sop_stage AS s, sop_checklist AS sc, deal_checklist AS dc
      WHERE s.iSOPID = dc.iSOPID 
        AND sc.iSOPCLID = dc.iSOPCLID 
        AND s.cApplicability IN ('A','$applicability') 
        AND dc.iDealID = $txtdealid
      ORDER BY s.iRank, sc.iRank";

$r = sql_query($q, 'SOP_CSV');
echo "Stage Name,Subtask\n";

$last_stage = '';
while (list($stage_name, $subtask_name) = sql_fetch_row($r)) {
    if ($stage_name !== $last_stage) {
        echo "\"$stage_name\",\n";
        $last_stage = $stage_name;
    }
    echo ",\"$subtask_name\"\n";
}
?>
