<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Deals';
$MEMORY_TAG = 'LEAD';

$disp_url = "deal_disp.php";
$edit_url = "deal_edit.php";
/////////////////////////////////////////////////////////

if ($sess_user_level == 3) {
  $q = 'select d.* from deal d inner join deal_checklist dc on d.iDealID = dc.iDealID where 1 and dc.iUID_resp = ' . intval($sess_user_id);
} else {
  $q = 'select * from deal';
}
$r = sql_query($q, 'LD_D.60');
$record_count = sql_num_rows($r);


$PROP_ARR = GetXARRFromYID("select iPropertyID,cCode from property where cStatus='A'",3);
$CLIENT_ARR = GetXARRFromYID("select iClientID,vName from client where cStatus='A'",3);

// $FRANCHISEE_ARR = GetXArrFromYID("select iFranchiseeID, vName from franchisee", '3');
$LEAD_STATUS_ARR = GetXArrfromYID("select iLeadStatusID,vName from lead_status where cStatus='A'",3);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
	  <!--<form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php //echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group" style="width:80%;">
                <input type="text" class="form-control opt_auto_multi" id="txtkeywords" name="txtkeywords" placeholder="Text Search" value="<?php //echo $txtkeywords; ?>" style="width:100%" opt_auto_src="auto_search" />
              </div>
              <button type="submit" class="btn btn-theme" title="Search Now!"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" title="Reset Search" onClick="GoToPage('<?php //echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
			  <!--<a href="#" class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></a>
            </div>
          </div>
        </div>
        <div id="div_search" class="row" style="display:none;">
          <div class="col-md-12">
            <!--<div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group">
                <label class="lbl_txt" for="cmbviewid">View: </label>
                <?php //echo FillCombo($cmbviewid, 'cmbviewid', 'COMBO2', '0', $VIEW_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbzoneid">Zone: </label>
                <?php //echo FillCombo($cmbzoneid, 'cmbzoneid', 'COMBO2', '0', $ZONE_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmblocid">Location: </label>
                <?php //echo FillCombo($cmblocid, 'cmblocid', 'COMBO2', '0', $LOC_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Type: </label>
                <?php //echo FillCombo($cmbpropclassid, 'cmbpropclassid', 'COMBO2', '0', $PROPCLASS_ARR); ?> </div>
			  <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtpricerange">Price Range: </label>
                <input type="text" id="txtpricerange" name="txtpricerange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-price-range"></div>
              </div>
			  <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtratingrange">Rating Range: </label>
                <input type="text" id="txtratingrange" name="txtratingrange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-rating-range"></div>
              </div>
            </div>
          </div>
        </div>
      </form>--><br>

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
                  <th ><?php echo $record_count; ?> Client</th>
				  <th width="8%">Last Activity</th>
                  <th width="8%">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php	
if($record_count)
	for($i=1; $o = sql_fetch_object($r); $i++)
	{
		$x_id = $o->iDealID;
		$clientid = $o->iClientID;
		$Confimation = $o->dConfirmation;
		$last_activity = $o->dtLastActivity;
		//$details = $o->vDetails;
		$propertyid = $o->iPropertyID;
		$details = db_output2($o->vDetails);
		$x_stat = db_output2($o->cStatus);
		$status = (($x_stat == 'I')?'In Process':'Complete');
				
		
		$x_stat_str = GetStatusImageString('CLIENT', $x_stat, $x_id);		
	?>
                <tr>
                  <td width="3%"><?php echo $i;?></td>
                  <td width="8%"><?php echo FormatDateForIMS($Confimation);?></td>
                  <td><a href="deal_edit.php?mode=E&id=<?php echo $x_id;?>"><?php echo $CLIENT_ARR[$clientid];?></a><br>
<?php echo GetPropertyName($propertyid);?></td>
				  <td width="8%"><?php echo FormatDateForIMS($last_activity);?></td>
                  <td width="8%"><?php echo $status ;?></td>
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
// 	$('.show_tab').click(function () {});

// 	$( "#slider-price-range" ).slider({
// 		range: true,
// 		min: 0,
// 		max: <?php //echo $max_price; ?>,
// 		values: [ <?php //echo $min_price_chosen; ?>, <?php //echo $max_price_chosen; ?> ],
// 		slide: function( event, ui ) {
// 			$( "#txtpricerange" ).val( "" + ui.values[ 0 ] + " Cr - " + ui.values[ 1 ] + " Cr" );
// 		}
// 	});
// 	$( "#txtpricerange" ).val(  $( "#slider-price-range" ).slider( "values", 0 ) + "Cr - " + $( "#slider-price-range" ).slider( "values", 1 ) + " Cr");

// 	$( "#slider-rating-range" ).slider({
// 		range: true,
// 		min: 0,
// 		max: 5,
// 		values: [ <?php //echo $min_rating_chosen; ?>, <?php //echo $max_rating_chosen; ?> ],
// 		slide: function( event, ui ) {
// 			$( "#txtratingrange" ).val( "" + ui.values[ 0 ] + " - " + ui.values[ 1 ] + " " );
// 		}
// 	});
// 	$( "#txtratingrange" ).val(  $( "#slider-rating-range" ).slider( "values", 0 ) + " - " + $( "#slider-rating-range" ).slider( "values", 1 ));
// });
</script>

