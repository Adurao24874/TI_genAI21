<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'WEB ENLIST';
$MEMORY_TAG = 'WEB_ENLIST';

$disp_url = "website_enlist_disp.php";
$edit_url = "website_enlist_view.php";
///////////////////////////////////////////////////////////////

$q = 'select iWEPID,vOwnerName,dtAdded from website_enlist_property ORDER BY iRank desc';
$r = sql_query($q, 'WEP_D.60');
$record_count = sql_num_rows($r);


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
                        <th><?php //echo $record_count; ?> Owner's Name</th>
                        <!-- <th width="8%">Status</th> -->
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($record_count)
                        for ($i = 1; $o = sql_fetch_object($r); $i++) {
                            $x_id = $o->iWEPID;
                            $date_added = !empty($o->dtAdded) ? $o->dtAdded : "N/A";
                            $x_name = $o->vOwnerName;
                            //$x_stat=$o->cStatus;
                            //$status = (($x_stat == 'Y') ? 'Lead' : 'New Request');


                           // $x_stat_str = GetStatusImageString('CLIENT', $x_stat, $x_id);
                    ?>
                        <tr>
                            <td width="3%"><?php echo $i; ?></td>
                            <td width="8%"><?php echo FormatDate($date_added,"B"); ?></td>
                            <td><a href="<?php echo $edit_url ?>?id=<?php echo $x_id; ?>"><?php echo $x_name; ?></a><br>
                                <!-- <?php //echo GetPropertyName($propertyid); ?></td> -->
                            <!-- <td width="8%"><?php echo $status; ?></td> -->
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
