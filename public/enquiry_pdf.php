<?php
require_once('./includes/common.php');
require 'includes/libs/vendor/autoload.php';

use Mpdf\Mpdf;

// Helper to format date in dd-mm-yyyy (Indian) format
function formatDateIndian($datetime) {
    if (!$datetime) return '';
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $datetime) ?: DateTime::createFromFormat('Y-m-d', $datetime);
    return $date ? $date->format('d-m-Y') : $datetime;
}


$txtleadid = $_GET["id"] ?? $_POST["txtleadid"] ?? "0";
$PROP_CLASS_ARR = GetXArrFromYID("SELECT iPropClassID, vName FROM gen_propclass WHERE cStatus='A'", "3");
$LOC_ARR = GetXArrFromYID("SELECT iLocID, vName FROM gen_location WHERE cStatus='A'", "3");

// === Fetch Lead Details ===
$q1 = "SELECT iClientID, dtLastActivity, iBudget_min, iBudget_max FROM leads WHERE iLeadID = $txtleadid";
$r1 = sql_query($q1, 'ENQUIRY_PDF.55');
if (!sql_num_rows($r1)) {
    header("location: $edit_url");
    exit;
}
$leadRes = sql_fetch_object($r1);

// === Fetch Lead Activities ===
$q2 = "SELECT iLeadDatID, vTask, dtTask FROM lead_dat WHERE iLeadID = $txtleadid";
$leadDatArr = sql_get_data(sql_query($q2, 'ENQUIRY_PDF.56'));

// === Fetch Client Info ===
$clientID = db_output2($leadRes->iClientID);
$lastActivity = formatDateIndian(db_output2($leadRes->dtLastActivity));
$minBudget = db_output2($leadRes->iBudget_min);
$maxBudget = db_output2($leadRes->iBudget_max);

$clientInfo = sql_query("SELECT vName, vMobile, vEmail FROM client WHERE iClientID = $clientID");
if (!sql_num_rows($clientInfo)) {
    header("location: $edit_url");
    exit;
}
$clientRes = sql_fetch_object($clientInfo);
$clientName = db_output2($clientRes->vName);
$clientMobile = db_output2($clientRes->vMobile);
$clientEmail = db_output2($clientRes->vEmail);

// === Fetch Visited Properties ===
$visited_prop = "SELECT p.iPropertyID, p.cCode, p.vLocation, p.iArea, p.iAreaBuiltUp, p.iPriceListed, p.iPropClassID, p.iLocID, p.vLayout, p.vOverview, p.vAmenities, p.vComplexName, p.dPossessionDate 
 FROM lead_property AS pl
 LEFT JOIN property AS p ON pl.iPropertyID = p.iPropertyID
 WHERE pl.iLeadID = $txtleadid
 ORDER BY p.iPriceListed DESC";
$r = sql_query($visited_prop, 'LEAD_PDF_E.198');
$lp_data = sql_get_data($r);

// === Start mPDF ===
$mpdf = new Mpdf();

// === Styles ===
$stylesheet = '
    body { font-family: sans-serif; font-size: 12px; color: #222; }
    h1, h2, h3 { color: #2a2a2a; font-size: 16px; margin-top: 20px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 12px; }
    th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
    th { background: #f0f0f0; }
    .property-block {
        border-bottom: 1px dashed #aaa;
        padding: 5px 0;
        margin-bottom: 10px;
        font-size: 12px;
    }
';
$mpdf->WriteHTML($stylesheet, \Mpdf\HTMLParserMode::HEADER_CSS);

// === Client Details ===
$mpdf->WriteHTML("
<h2>Client Details</h2>
<table>
    <tr><th>Name</th><td>{$clientName}</td></tr>
    <tr><th>Mobile</th><td>{$clientMobile}</td></tr>
    <tr><th>Email</th><td>{$clientEmail}</td></tr>
    <tr><th>Last Activity</th><td>{$lastActivity}</td></tr>
    <tr><th>Budget</th><td>₹{$minBudget} - ₹{$maxBudget}</td></tr>
</table>
");

// === Lead Activities ===
$mpdf->WriteHTML("<h2>Lead Activities</h2>");
if (!empty($leadDatArr)) {
    $mpdf->WriteHTML("<table>
        <tr><th>Date</th><th>Task</th></tr>");
    foreach ($leadDatArr as $activity) {
		$dtTask = formatDateIndian(db_output2($activity->dtTask)) . ' at ' . date('h:i A', strtotime($activity->dtTask));
        $task = db_output2($activity->vTask);
        $mpdf->WriteHTML("<tr><td>$dtTask</td><td>$task</td></tr>");
    }
    $mpdf->WriteHTML("</table>");
} else {
    $mpdf->WriteHTML("<p>No activities found.</p>");
}

// === Visited Properties ===
$mpdf->WriteHTML("<h2>Visited Properties</h2>");
if (!empty($lp_data)) {
    $counter = 1;
    foreach ($lp_data as $prop) {
        $pid = $prop->iPropertyID;
        $code = db_output2($prop->cCode);
        $loc = db_output2($prop->vLocation);
        $area = db_output2($prop->iArea);
        $barea = db_output2($prop->iAreaBuiltUp);
        $price = db_output2($prop->iPriceListed);
        //  $layout = db_output2($prop->vLayout);
        //  $overview = db_output2($prop->vOverview);
        //  $amenities = db_output2($prop->vAmenities);
        $locationName = $LOC_ARR[$prop->iLocID] ?? 'N/A';
        $propClass = $PROP_CLASS_ARR[$prop->iPropClassID] ?? 'N/A';

        $mpdf->WriteHTML("
        <div class='property-block'>
            <strong>{$counter}.</strong> <strong>Code:</strong> {$code} |
            <strong>Class:</strong> {$propClass} |
            <strong>Location:</strong> {$locationName} - {$loc} <br>
            <strong>Area:</strong> {$area} sqft |
            <strong>Built-up:</strong> {$barea} sqft |
            <strong>Price:</strong> ₹{$price}
        </div>
        ");
        $counter++;
    }
} else {
    $mpdf->WriteHTML("<p>No visited properties found.</p>");
}

// === Output PDF ===
$mpdf->Output("Client_Report_{$txtleadid}.pdf", "I");
