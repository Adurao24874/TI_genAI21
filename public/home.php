<?php
require_once('./includes/common.php');

// $hot_properties = GetXFromYID("select count(*) from property where cStatus='A' and cSold!='Y' and cFeature='Y'");
// $top_leads = GetXFromYID("select count(*) from lead where cStatus='I' and iScore>=4");
// $total_users = GetXFromYID("select count(*) from gen_user where cStatus='A'");

$PAGE_TITLE = 'Dashboard';
?>
<?php include_once("load.header.php"); ?>
<link rel="stylesheet" href="assets/css/to-do.css">
<link rel="stylesheet" href="assets/css/fullcalendar.css">
<div class="row">
    <!-- **********************************************************************************************************************************************************
      RIGHT SIDEBAR CONTENT
      *********************************************************************************************************************************************************** -->
    <div class="col-lg-4">
        <!-- div class="row mtbox" style="margin-top:30px !important;">
            <div class="col-md-4 col-sm-4 col-md-offset-2 box0"> <a href="property_disp.php?srch_mode=QUERY&feat=Y">
              <div class="box1"> <span class="fa fa-fire"></span>
                <h3><?php // echo $hot_properties; ?></h3>
              </div>
              <p><?php // echo $hot_properties; ?> Hot Properties.</p>
              </a> </div>
            <div class="col-md-4 col-sm-4 box0"> <a href="lead_disp.php?srch_mode=QUERY&ratingrange=4 - 5 &status=A">
              <div class="box1"> <span class="fa fa-star"></span>
                <h3><?php // echo $top_leads; ?></h3>
              </div>
              <p><?php // echo $top_leads; ?> Star Leads.</p>
              </a> </div>
          </div -->
        <!-- -->
        <?php
        $q = "select d.iDealID, d.iLeadID, d.iClientID, d.iPropertyID, d.dConfirmation, d.dRegistrationDate, d.fConsiderationNetAmt, d.iSOPStageID, d.dtLastActivity, d.iComplScore, d.cApplicability, c.vName
		from deal as d, client as c
		where d.iClientID=c.iClientID and d.cStatus='I' order by iComplScore desc";
        $r = sql_query($q, 'HOM.76');
        if (sql_num_rows($r)) {
            ?>
            <div class="row mt mb">
                <div class="col-md-12">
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
                                    while (list($x_id, $l_id, $c_id, $p_id, $x_dt, $x_dreg, $x_net_amt, $sop_stage_id, $x_dtactivity, $x_compl_score, $x_appl, $c_name) = sql_fetch_row($r)) {
                                        $y_str = '';

                                        $q0 = "select b.vName, b.cVerifyReqd, a.dAlert from deal_checklist as a, sop_checklist as b, sop_stage as c where a.iSOPCLID=b.iSOPCLID and b.iSOPID=c.iSOPID and a.iDealID=$x_id and a.cStatus!='A' order by c.iRank, b.iRank, a.iSOPCLID limit 1";
                                        $r0 = sql_query($q0, 'HOM.59');
                                        $next_pending_checklist = sql_num_rows($r0);
                                        ?>
                                        <li class="list-danger" style="padding-left:0px;">
                                            <div class="task-title"> <a
                                                    href="deal_edit.php?mode=E&id=<?php echo $x_id; ?>"><strong><u>DEAL
                                                            #<?php echo $x_id; ?>:</u></strong></a> <span
                                                    class="badge bg-warning"><?php echo FormatDateForIMS($x_dt); ?></span> <span
                                                    class="task-title-sp"><strong><?php echo $c_name; ?>:</strong>
                                                    <?php echo $x_compl_score; ?>% <span class="badge bg-error pull-right"
                                                        title="Registration Date"><?php echo (empty_date($x_dreg)) ? '- n/a -' : FormatDateForIMS($x_dreg); ?></span>
                                                    <br><?php echo ($p_id) ? GetPropertyName($p_id) : 'property not selected'; ?></span>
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
                                    }
                                    ?>
                                </ul>
                            </div>
                            <div class="add-task-row" style="display:none;"> <a class="btn btn-success btn-sm pull-left"
                                    href="todo_list.html#">Add New Tasks</a> <a class="btn btn-default btn-sm pull-right"
                                    href="todo_list.html#">See All Tasks</a> </div>
                        </div>
                    </section>
                </div>
            </div>
            <?php
        }

        $q = "select a.iLeadID, a.iClientID, b.iLeadDatID, b.dtStart, b.vTask, c.vName from leads as a, lead_dat as b, client as c where a.iLeadID=b.iLeadID and a.iClientID=c.iClientID and b.iUID=$sess_user_id and b.cStatus='I' order by dtStart";
        $r = sql_query($q, 'HOM.76');
        if (sql_num_rows($r)) {
            ?>
            <div class="row mt mb">
                <div class="col-md-12">
                    <section class="task-panel tasks-widget">
                        <div class="panel-heading">
                            <div class="pull-left">
                                <h5><i class="fa fa-tasks"></i> Todo List</h5>
                            </div>
                            <br>
                        </div>
                        <div class="panel-body">
                            <div class="task-content">
                                <ul class="task-list">
                                    <?php
                                    while (list($x_id, $c_id, $y_id, $y_dt, $y_str, $c_name) = sql_fetch_row($r)) {
                                        ?>
                                        <li class="list-danger" style="padding-left:0px;">
                                            <div class="task-title"> <a
                                                    href="lead_edit.php?mode=E&id=<?php echo $x_id; ?>"><strong><u>LEAD
                                                            #<?php echo $x_id; ?>:</u></strong></a> <span
                                                    class="badge bg-warning"><?php echo FormatDateForIMS($y_dt); ?></span> <span
                                                    class="task-title-sp"><strong><?php echo $c_name; ?>:</strong>
                                                    <?php echo $y_str; ?></span>
                                            </div>
                                        </li>
                                        <?php
                                    }
                                    ?>
                                </ul>
                            </div>
                            <div class="add-task-row" style="display:none;"> <a class="btn btn-success btn-sm pull-left"
                                    href="todo_list.html#">Add New Tasks</a> <a class="btn btn-default btn-sm pull-right"
                                    href="todo_list.html#">See All Tasks</a> </div>
                        </div>
                    </section>
                </div>
            </div>
            <?php
        }

        $q = "select a.iLeadID, a.iClientID, b.iLeadDatID, b.dtStart, b.vTask, c.vName, b.iUID from leads as a, lead_dat as b, client as c, lead_meeting_users as d 
		where a.iLeadID=b.iLeadID and a.iClientID=c.iClientID and b.iLeadDatID=d.iLeadDatID and b.iUID!=$sess_user_id and b.cStatus='I' and d.iRefID=$sess_user_id and d.cRefType='U' order by dtStart";
        $r = sql_query($q, 'HOM.76');
        if (sql_num_rows($r)) {
            ?>
            <div class="row mt mb">
                <div class="col-md-12">
                    <section class="task-panel tasks-widget">
                        <div class="panel-heading">
                            <div class="pull-left">
                                <h5><i class="fa fa-tasks"></i> Meeting List</h5>
                            </div>
                            <br>
                        </div>
                        <div class="panel-body">
                            <div class="task-content">
                                <ul class="task-list">
                                    <?php
                                    while (list($x_id, $c_id, $y_id, $y_dt, $y_str, $c_name, $u_id) = sql_fetch_row($r)) {
                                        ?>
                                        <li class="list-danger" style="padding-left:0px;">
                                            <div class="task-title"> <a
                                                    href="lead_edit.php?mode=E&id=<?php echo $x_id; ?>"><strong><u>LEAD
                                                            #<?php echo $x_id; ?>:</u></strong></a> <span
                                                    class="badge bg-warning"><?php echo FormatDateForIMS($y_dt); ?></span> <span
                                                    class="task-title-sp"><strong><?php echo '<u>' . $USER_ARR[$u_id]['text'] . '</u>, ' . $c_name; ?>:</strong>
                                                    <?php echo $y_str; ?></span>
                                            </div>
                                        </li>
                                        <?php
                                    }
                                    ?>
                                </ul>
                            </div>
                            <div class="add-task-row" style="display:none;"> <a class="btn btn-success btn-sm pull-left"
                                    href="todo_list.html#">Add New Tasks</a> <a class="btn btn-default btn-sm pull-right"
                                    href="todo_list.html#">See All Tasks</a> </div>
                        </div>
                    </section>
                </div>
            </div>
            <?php
        }

        $q = "select iTaskID,vTitle,dtDeadline from task where iUID_to=$sess_user_id and cComplete!='Y' order by dtDeadline, dtCreate";
        $r = sql_query($q, 'HOM.76');
        if (sql_num_rows($r)) {
            ?>
            <div class="row mt mb">
                <div class="col-md-12">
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
                                            <div class="task-title"> <a
                                                    href="task_edit.php?mode=E&id=<?php echo $x_id; ?>"><strong><u>Task
                                                            #<?php echo $x_id; ?>:</u></strong></a> <span
                                                    class="badge bg-warning"><?php echo FormatDateForIMS($dt_dead); ?></span>
                                                <span class="task-title-sp"><strong><?php echo $c_name; ?>:</strong>
                                                    <?php echo $y_str; ?></span>
                                            </div>
                                        </li>
                                        <?php
                                    }
                                    ?>
                                </ul>
                            </div>
                            <div class="add-task-row" style="display:none;"> <a class="btn btn-success btn-sm pull-left"
                                    href="todo_list.html#">Add New Tasks</a> <a class="btn btn-default btn-sm pull-right"
                                    href="todo_list.html#">See All Tasks</a> </div>
                        </div>
                    </section>
                </div>
            </div>
            <?php
        }
        ?>
        <!-- -->
        <!-- div class="row mt">
            <div class="border-head">
              <h3>Total Leads (By Source)</h3>
            </div>
            <div class="custom-bar-chart">
              <ul class="y-axis">
                <li><span>10</span></li>
                <li><span>8</span></li>
                <li><span>6</span></li>
                <li><span>4</span></li>
                <li><span>2</span></li>
                <li><span>0</span></li>
              </ul>
              <?php
              $q = "select a.iLeadSourceID, a.vName, count(b.iLeadID) from gen_leadsource as a left outer join leads as b on a.iLeadSourceID=b.iLeadSourceID group by a.iLeadSourceID";
              // $r = sql_query($q, 'HOM.401');
              if (false) {
                  while (list($x_id, $x_name, $x_ctr) = sql_fetch_row($r)) {
                      $x_perc = $x_ctr / 10 * 100;
                      ?>
              <div class="bar">
                <div class="title"><?php echo $x_name; ?></div>
                <div class="value tooltips" data-original-title="<?php echo $x_ctr; ?>" data-toggle="tooltip" data-placement="top"><?php echo $x_perc; ?>%</div>
              </div>
              <?php
                  }
              }
              ?>
            </div>
          </div -->
        <!-- -->
        <!-- CALENDAR-->
        <div id="calendar" class="mb" style="display:none;">
            <div class="panel green-panel no-margin">
                <div class="panel-body">
                    <div id="date-popover" class="popover top"
                        style="cursor: pointer; disadding: block; margin-left: 33%; margin-top: -50px; width: 175px;">
                        <div class="arrow"></div>
                        <h3 class="popover-title" style="disadding: none;"></h3>
                        <div id="date-popover-content" class="popover-content"></div>
                    </div>
                    <div id="my-calendar"></div>
                </div>
            </div>
        </div>
        <!-- / calendar -->
    </div>
    <!-- /col-lg-3 -->
    <?php
    ?>
    <div class="col-lg-8">
        <div class="row mt mb">
            <aside class="col-lg-12 mt">
                <section class="panel">
                    <div class="panel-body">
                        <div id="calendar" class="calendar-draw" opt_active="yes"></div>
                    </div>
                </section>
            </aside>
        </div>
        <!-- /row -->
        <!-- -->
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