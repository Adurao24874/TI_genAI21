<?php
require_once('./includes/common.php');


if (isset($_GET['tab']) && $_GET['tab'] === 'properties') {
    if (isset($_GET["id"])) $txtleadid = $_GET["id"];
    if (isset($_GET["match_str"])) $match_str = $_GET["match_str"];
    else  $match_str = '';
    if (isset($_GET["cond_str"])) $cond_str = $_GET["cond_str"];
    else  $cond_str = '';


    // Simulate fetching property data
    $q = "SELECT pl.iUID_list, pl.dtList, pl.iUID_visit, pl.dVisit, pl.cReaction, pl.vNotes,
       p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
       p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
       p.iRank / DATEDIFF('" . TODAY . "', p.dDor) AS iRank, p.cStatus,
       (SELECT pp.vPic FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vPic,
       (SELECT pp.vName FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vName
		FROM lead_property AS pl
		LEFT JOIN property AS p ON pl.iPropertyID = p.iPropertyID
		WHERE pl.iLeadID = $txtleadid
		ORDER BY iRank, p.iPriceListed DESC";

    $r = sql_query($q, 'LEAD_E.A198');
    $lp_data = sql_get_data($r);
    $lp_data_len = count($lp_data);


    $q = "SELECT p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, 
    p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
    p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, 
    p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
    p.iRank / DATEDIFF('" . TODAY . "', p.dDor) AS iRank, p.cStatus,
    (SELECT pp.vPic FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vPic,
    (SELECT pp.vName FROM property_pics AS pp WHERE pp.iPropertyID = p.iPropertyID AND pp.iRank = 1 LIMIT 1) AS vName,
    SUM(i.iValue * MATCH(i.vContent) AGAINST ('$match_str')) + 1 AS index_i
     FROM property AS p
     LEFT JOIN sys_index AS i ON p.iPropertyID = i.iRefID AND i.cRefType = 'P'
     WHERE 1 $cond_str
     GROUP BY p.iPropertyID
     ORDER BY index_i DESC, iRank, p.iPriceListed DESC";

    $r = sql_query($q, 'LEAD_E.A215');
    $p_data = sql_get_data($r);
    $p_data_len = count($p_data);

    ob_start();
?>
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th><?php echo $lp_data_len; ?> Visited Properties</th>
                <th width="40%">Feedback</th>
            </tr>
        </thead>
        <tbody id="tbody_assoc">
            <?php
            if ($lp_data_len) {
                foreach ($lp_data as $i => $o) {
                    $property_id = $o->iPropertyID;
                    $x_key = $txtleadid . '.' . $property_id;
            ?>
                    <tr valign="top">
                        <td><?php echo BuildPropertyRow(($i + 1), $o, 'lead', false); ?></td>
                        <td>
                            <label onClick="AddFeedback(this, <?php echo $property_id; ?>);" class="opt_feedback btn btn-xs btn-danger">
                                <i class="fa fa-plus"></i> Feedback
                            </label>
                        </td>
                    </tr>
            <?php
                }
            } else {
                echo "<tr><td colspan='2'>No properties available.</td></tr>";
            }
            ?>
        </tbody>
    </table>
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th><?php echo $p_data_len; ?> Matching Properties</th>
                <th width="40%">&nbsp;</th>
            </tr>
        </thead>
        <tbody id="tbody_match">
            <?php
            if ($p_data_len) {
                foreach ($p_data as $i => $o) {
                    $property_id = $o->iPropertyID;
                    $x_key = $txtleadid . '.' . $property_id;
            ?>
                    <tr valign="top">
                        <td><?php echo BuildPropertyRow(($i + 1), $o, 'lead', false); ?></td>
                        <td align="center"><span class="pull-right">
                                <label id="btnfeedback_<?php echo $property_id; ?>" onClick="AddFeedback(this, <?php echo $property_id; ?>);" class="opt_feedback btn btn-xs btn-success"><i class="fa fa-plus"></i> Feedback</label>
                            </span></td>
                    </tr>
            <?php
                }
            }
            ?>
        </tbody>
    </table>
<?php

    echo ob_get_clean();
} else {
    echo "Invalid request.";
}

?>
