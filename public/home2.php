<?php
require_once('./includes/common.php');
// echo $sess_user_level;
// exit;
$swcond="";
if($sess_user_level == 3) {
    $swcond=" AND l.iUID=$sess_user_id ";
} 

$swenquires = sql_query("SELECT l.*, c.vName, c.vAddress, c.vLocation, c.vMobile, c.vEmail, l.dtLastActivity
    FROM leads AS l
    LEFT JOIN client AS c ON l.iClientID = c.iClientID
    LEFT OUTER JOIN deal AS d ON l.iLeadID = d.iLeadID
    WHERE 1 $swcond 
    ORDER BY dtLastActivity DESC, dtLead DESC, iLeadID DESC
    LIMIT 10");

$swenquiresData = sql_get_data($swenquires);

// Build a final array using mobile number as a unique key
$finalEnquiries = [];

// First, insert all $swenquires (priority)
foreach ($swenquiresData as $entry) {
    if (!empty($entry->vMobile)) {
        $finalEnquiries[$entry->vMobile] = [
            'source' => 'lead',
            'data' => $entry,
            'datetime' => $entry->dtLastActivity
        ];
    }
}

// Only include web enquiries if $sess_user_level is not 3
if ($sess_user_level != 3) {
    $webenquiries = sql_query("SELECT iWebsiteEnquiresID, dtAdded, vName, vLocation, vMobile
        FROM website_enquires
        WHERE cStatus = 'A'
        ORDER BY dtAdded DESC
        LIMIT 10");

    $webenquiriesData = sql_get_data($webenquiries);

    // Now insert $webenquiries if mobile not already present
    foreach ($webenquiriesData as $entry) {
        if (!empty($entry->vMobile) && !isset($finalEnquiries[$entry->vMobile])) {
            $finalEnquiries[$entry->vMobile] = [
                'source' => 'web',
                'data' => $entry,
                'datetime' => $entry->dtAdded
            ];
        }
    }
}

// Convert to array and sort by datetime DESC
$finalEnquiries = array_values($finalEnquiries);
usort($finalEnquiries, function ($a, $b) {
    return strtotime($b['datetime']) - strtotime($a['datetime']);
});

// Slice top 5
$latestEnquiries = array_slice($finalEnquiries, 0, 10);

// DFA($latestEnquiries);
// exit;
$PAGE_TITLE = 'Dashboard';
?>
<?php include_once("load.header.php"); ?>
<link rel="stylesheet" href="assets/css/to-do.css">
<link rel="stylesheet" href="assets/css/fullcalendar.css">
<style>
.row {
    flex-wrap: wrap;
    display: flex;
}

.task-panel {
    height: 100%;
}

.mt-4{
    margin-top: 40px;
}


.mb-4{
    margin-bottom: 40px;
}
</style>
<div class="row mt-4 mb-4">
    <!-- Enquiries Section -->
    <div class="col-lg-4">


    <section class="task-panel tasks-widget" style="height: 100%;">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h5><i class="fa fa-tasks"></i> Enquiries</h5>
                        </div>
                        <br>
                    </div>
                    <div class="panel-body">
                        <div class="task-content">
                            <ul class="task-list">
                                <?php
                                foreach ($latestEnquiries as $enquiry) {
                                    $source = $enquiry['source'];
                                    $data = $enquiry['data'];

                                    if ($source == 'lead') {
                                        $href = "lead_edit.php?mode=E&id=" . $data->iLeadID;
                                        $id_display = "LEAD #" . $data->iLeadID;
                                        $name = $data->vName;
                                        $date = FormatDateForIMS($data->dtLastActivity);
                                        $location = $data->vLocation;
                                        $mobile = $data->vMobile;
                                    } else {
                                        $href = "website_enquiries_edit.php?id=" . $data->iWebsiteEnquiresID;
                                        $id_display = "WEB ENQ #" . $data->iWebsiteEnquiresID;
                                        $name = $data->vName;
                                        $date = FormatDateForIMS($data->dtAdded);
                                        $location = $data->vLocation;
                                        $mobile = $data->vMobile;
                                    }
                                    ?>
                                    <li class="list-danger" style="padding-left:0px;">
                                        <div class="task-title">
                                            <a href="<?php echo $href; ?>"><strong><u><?php echo $id_display; ?>:</u></strong></a>
                                            <span class="badge bg-warning"><?php echo $date; ?></span>
                                            <span class="task-title-sp">
                                                <strong><?php echo $name; ?>:</strong>
                                                <?php echo $mobile; ?>
                                                <br><?php echo $location; ?>
                                            </span>
                                        </div>
                                    </li>
                                    <?php
                                }
                                ?>
                            </ul>
                        </div>
                    </div>
                </section>


    </div>

    <!-- Ongoing Deals Section -->
    <div class="col-lg-4">
        <?php
        $q = "select d.iDealID, d.iLeadID, d.iClientID, d.iPropertyID, d.dConfirmation, d.dRegistrationDate, d.fConsiderationNetAmt, d.iSOPStageID, d.dtLastActivity, d.iComplScore, d.cApplicability, c.vName
        from deal as d, client as c
        where d.iClientID=c.iClientID and d.cStatus='I' order by iComplScore desc";
        $r = sql_query($q, 'HOM.76');
        if (sql_num_rows($r)) {
            ?>
                    <section class="task-panel tasks-widget">
                        <div class="panel-heading">
                            <div class="pull-left">
                                <h5><i class="fa fa-tasks"></i> Ongoing Deals</h5>
                            </div>
                            <br>
                        </div>
                        <div class="panel-body">
                            <div class="task-content">
                                <ul class="task-list">
                                    <?php
                                    $counter = 0;
                                    while (list($x_id, $l_id, $c_id, $p_id, $x_dt, $x_dreg, $x_net_amt, $sop_stage_id, $x_dtactivity, $x_compl_score, $x_appl, $c_name) = sql_fetch_row($r)) {
                                        if ($counter >= 5) break;
                                        $y_str = '';

                                        //$q0 = "select b.vName, b.cVerifyReqd, a.dAlert from deal_checklist as a, sop_checklist as b, sop_stage as c where a.iSOPCLID=b.iSOPCLID and b.iSOPID=c.iSOPID and a.iDealID=$x_id and a.cStatus!='A' order by c.iRank, b.iRank, a.iSOPCLID limit 1";
                                        if ($sess_user_level == 3) {
                                            $q0 = "select b.vName, b.cVerifyReqd, a.dAlert from deal_checklist as a, sop_checklist as b, sop_stage as c where a.iSOPCLID=b.iSOPCLID and b.iSOPID=c.iSOPID and a.iDealID=$x_id and a.cStatus!='A' and a.iUID_resp=$sess_user_id order by c.iRank, b.iRank, a.iSOPCLID limit 1";
                                          } else {
                                            $q0 = "select b.vName, b.cVerifyReqd, a.dAlert from deal_checklist as a, sop_checklist as b, sop_stage as c where a.iSOPCLID=b.iSOPCLID and b.iSOPID=c.iSOPID and a.iDealID=$x_id and a.cStatus!='A' order by c.iRank, b.iRank, a.iSOPCLID limit 1";
                                       
                                          }
                                        
                                        
                                        $r0 = sql_query($q0, 'HOM.59');
                                        $next_pending_checklist = sql_num_rows($r0);
                                        ?>
                                        <li class="list-danger" style="padding-left:0px;">
                                            <div class="task-title">
                                                <a href="deal_edit.php?mode=E&id=<?php echo $x_id; ?>"><strong><u>DEAL #<?php echo $x_id; ?>:</u></strong></a>
                                                <span class="badge bg-warning"><?php echo FormatDateForIMS($x_dt); ?></span>
                                                <span class="task-title-sp"><strong><?php echo db_output2($c_name); ?>:</strong>
                                                    <?php echo $x_compl_score; ?>%
                                                    <br><?php echo ($p_id) ? GetPropertyName($p_id) : 'property not selected'; ?>
                                                </span>
                                                <?php
                                                if ($next_pending_checklist) {
                                                    list($next_checklist_str, $next_checklist_critical, $next_dalert) = sql_fetch_row($r0);

                                                    $next_dalert_str = (IsDate($next_dalert)) ? '<span class="badge bg-info pull-right">' . FormatDateForIMS($next_dalert) . '</span>' : '';
                                                    ?>
                                                    <div
                                                        style="color:<?php echo ($next_checklist_critical == 'Y') ? '#FF0000' : '#0000FF'; ?>;">
                                                        <u>next step</u>: <?php echo $next_checklist_str . $next_dalert_str; ?>
                                                    </div>
                                                    <?php
                                                }
                                                ?>
                                            </div>
                                        </li>
                                        <?php
                                        $counter++;
                                    }
                                    ?>
                                </ul>
                            </div>
                        </div>
                    </section>
            <?php
        }
        ?>
    </div>

    <!-- Tasks List Section -->
    <div class="col-lg-4">
        <?php
      //  $TODAY=TODAY;
       $taskcond='';
      if($sess_user_level == 3) {
        $taskcond=" AND l.iUID=$sess_user_id ";
    } 
        $q = "select iTaskID,vTitle,dtDeadline from task where 1 and cComplete!='Y' $taskcond order by dtDeadline, dtCreate LIMIT 10";
        $r = sql_query($q, 'HOM.76');
        if (sql_num_rows($r)) {
            ?>
                   <section class="task-panel tasks-widget">
                        <div class="panel-heading">
                            <div class="pull-left">
                                <h5><i class="fa fa-tasks"></i> Tasks List</h5>
                            </div>
                            <br>
                        </div>
                        <div class="panel-body">
                            <div class="task-content">
                                <ul class="task-list">
                                    <?php
                                    while (list($x_id, $c_name, $dt_dead) = sql_fetch_row($r)) {
                                        ?>
                                        <li class="list-danger" style="padding-left:0px;">
                                            <div class="task-title">
                                                <a href="task_edit.php?mode=E&id=<?php echo $x_id; ?>"><strong><u>Task #<?php echo $x_id; ?>:</u></strong></a>
                                                <span class="badge bg-warning"><?php echo FormatDateForIMS($dt_dead); ?></span>
                                                <span class="task-title-sp"><strong><?php echo $c_name; ?>:</strong></span>
                                            </div>
                                        </li>
                                        <?php
                                    }
                                    ?>
                                </ul>
                            </div>
                        </div>
                    </section>
            <?php
        }
        ?>
    </div>
</div>
<!-- /col-lg-3 -->
<?php

?>
<div class="col-lg-12" >
    <div class="row mt mb">
        <aside class="col-lg-12 mt">
            <section class="panel">
                <div class="panel-body">
                    <div id="calendar" class="calendar-draw" opt_active="yes"></div>
                </div>
            </section>
        </aside>
    </div>
</div>
<!-- /col-lg-9 END SECTION MIDDLE -->
</div>
<?php include_once("load.footer.php"); ?>
<script type="text/javascript" src="assets/js/sparkline-chart.js"></script>
<!-- script type="text/javascript" src="assets/js/zabuto_cale ndar.js"></script -->
<script type="text/javascript">
    /*        $(document).ready(function () {
            var unique_id = $.gritter.add({
                // (string | mandatory) the heading of the notification
                title: 'Welcome to Dashgum!',
                // (string | mandatory) the text inside the notification
                text: 'Hover me to enable the Close Button. You can hide the left sidebar clicking on the button next to the logo. Developed by <a href="http://alvarez.is" target="_blank" style="color:#ffd777">Alvarez.is</a>.',
                // (string | optional) the image to display on the left
                image: 'assets/img/ui-sam.jpg',
                // (bool | optional) if you want it to fade out on its own or just sit there
                sticky: true,
                // (int | optional) the time you want it to be alive for before fading out
                time: '',
                // (string | optional) the class name you want to apply to that specific message
                class_name: 'my-sticky-class'
            });
    
            return false;
            });	// */

    $(document).ready(function () {
        $("#date-popover").popover({ html: true, trigger: "manual" });
        $("#date-popover").hide();
        $("#date-popover").click(function (e) {
            $(this).hide();
        });

        //	$("#my-calendar").zabuto_calendar({
        //		action: function () {
        //			return myDateFunction(this.id, false);
        //		},
        //		action_nav: function () {
        //			return myNavFunction(this.id);
        //		},
        //		ajax: {
        //			url: "show_data.php?action=1",
        //			modal: true
        //		},
        //		legend: [
        //			{type: "text", label: "Special event", badge: "00"},
        //			{type: "block", label: "Regular event", }
        //		]
        //	});

        /* $('.leaddat_done').click(function () {
            var t = $(this);
            $.get(ajax_url, {response:'LEADDAT_DONE', id:t.attr('id')}, function(results) {
                t.parent().parent().parent().hide();
            })
            .error(function(errores) { alert(errores.responseText); });
        });	// */
    });


    function myNavFunction(id) {
        $("#date-popover").hide();
        var nav = $("#" + id).data("navigation");
        var to = $("#" + id).data("to");
        console.log('nav ' + nav + ' to: ' + to.month + '/' + to.year);
    }

    function JustRemove(obj) {
        var tr_obj = obj.parentNode.parentNode.parentNode;
        tr_obj.parentNode.removeChild(tr_obj);
    }
</script>