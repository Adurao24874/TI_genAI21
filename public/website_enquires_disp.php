<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'WEB ENQUIRIES';
$MEMORY_TAG = 'WEB_ENQUIRIES';

$disp_url = "website_enquires_disp.php";
//$edit_url = "website_enquires_view.php";
///////////////////////////////////////////////////////////////

$q = 'select * from website_enquires ORDER BY dtAdded desc';
$r = sql_query($q, 'WE_D.60');
$record_count = sql_num_rows($r);




// $PROP_ARR = GetXARRFromYID("select iPropertyID,cCode from property where cStatus='A'",3);
 //$CLIENT_ARR = GetXARRFromYID("select iClientID,vName from client where cStatus='A'",3);

// $FRANCHISEE_ARR = GetXArrFromYID("select iFranchiseeID, vName from franchisee", '3');
//$LEAD_STATUS_ARR = GetXArrfromYID("select iLeadStatusID,vName from lead_status where cStatus='A'",3);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
<h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
    <div class="pull-right"> </div>
</h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<br>

<div class="row">
    <div class="col-md-12">
        <div class="content-panel">
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr -->
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th width="3%">#</th>
                        <th width="8%">Date</th>
                        <th><?php echo $record_count; ?> Enquires</th>
                        <th width="8%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($record_count)
                        for ($i = 1; $o = sql_fetch_object($r); $i++) {
                            $x_id = $o->iWebsiteEnquiresID;
                            $date_added = $o->dtAdded;
                            $x_name = $o->vName;
                            $x_stat=$o->cStatus;
                            $status = (($x_stat == 'Y') ? 'Lead' : 'New Request');


                           // $x_stat_str = GetStatusImageString('CLIENT', $x_stat, $x_id);
                    ?>
                        <tr>
                            <td width="3%"><?php echo $i; ?></td>
                            <td width="8%"><?php echo FormatDate($date_added,"B"); ?></td>
                            <td><a href="website_enquires_view.php?id=<?php echo $x_id; ?>"><?php echo $x_name; ?></a><br>
                                <!-- <?php //echo GetPropertyName($propertyid); ?></td> -->
                            <td width="8%"><?php echo $status; ?></td>
                        </tr>
                    <?php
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
    // $(function() {
    //     $('.show_tab').click(function() {});

    //     $("#slider-price-range").slider({
    //         range: true,
    //         min: 0,
    //         max: <?php //echo $max_price; ?>,
    //         values: [<?php //echo $min_price_chosen; ?>, <?php //echo $max_price_chosen; ?>],
    //         slide: function(event, ui) {
    //             $("#txtpricerange").val("" + ui.values[0] + " Cr - " + ui.values[1] + " Cr");
    //         }
    //     });
    //     $("#txtpricerange").val($("#slider-price-range").slider("values", 0) + "Cr - " + $("#slider-price-range").slider("values", 1) + " Cr");

    //     $("#slider-rating-range").slider({
    //         range: true,
    //         min: 0,
    //         max: 5,
    //         values: [<?php //echo $min_rating_chosen; ?>, <?php //echo $max_rating_chosen; ?>],
    //         slide: function(event, ui) {
    //             $("#txtratingrange").val("" + ui.values[0] + " - " + ui.values[1] + " ");
    //         }
    //     });
    //     $("#txtratingrange").val($("#slider-rating-range").slider("values", 0) + " - " + $("#slider-rating-range").slider("values", 1));
    // });
</script>