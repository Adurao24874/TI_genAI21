<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Website Properties';
$MEMORY_TAG = 'Website Properties';

$disp_url = "website_properties_disp.php";
$edit_url = "property_edit.php";
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbstatus = '';
$record_count=0;

$PROP_NAME_ARR = GetXArrFromYID("SELECT iPropertyID, vName FROM property_website_details", "3");
$PROP_CLASS_ARR = GetXArrFromYID("SELECT iPropClassID, vName FROM gen_propclass", "3");

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtkeyword = $_POST['txtkeyword'];
	$cmbstatus = $_POST['cmbstatus'];

	$params = '&keyword='.$txtkeyword.'&status='.$cmbstatus;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;

	if(!empty($_GET['keyword'])) $txtkeyword = $_GET['keyword'];
	if(isset($_GET['status'])) $cmbstatus = $_GET['status'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

$srch_style = $criteria = $cond = '';
$cond = "AND p.cStatus = 'A' AND p.cWebsiteDisplay = 'Y'";
if(!empty($txtkeyword))
{
	$execute_query = true;
    $cond .= " and (pw.vName like '%$txtkeyword%' or p.cCode like '%$txtkeyword%' ) ";
	$criteria .= ", Keyword: '$txtkeyword'" ;
}

if(!empty($cmbstatus))
{
	$execute_query = true;
	$cond .= " and p.cStatus = '$cmbstatus' ";
	$criteria .= ', Status: '.$STATUS_ARR[$cmbstatus];
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

$q = "select p.iPropertyID,p.iPropClassID,p.cCode from property p LEFT JOIN property_website_details pw ON pw.iPropertyID = p.iPropertyID where 1=1 $cond order by iRank";
// echo $q;
// exit;
$r = sql_query($q, 'WP_D.60');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
          <h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <!-- <div class="pull-right"> <a href="<?php //echo $edit_url; ?>" title="Add New Record"> -->
          <!-- <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button> -->
          </a> </div>
      </h3>
          <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
          <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <input type="hidden" name="cmbsourceid" id="cmbsourceid" value="0" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
                <div class="form-group" >
                <input type="text" class="form-control opt_auto_multi" id="txtkeyword" name="txtkeyword" placeholder="Search by Name or Code" value="<?php echo $txtkeyword; ?>" style="width: 270px;"  />
              </div>
			  <!-- <div class="form-group">
                <label class="lbl_txt" for="cmbpropclassid">Status: </label>
                <?php //echo FillCombo($cmbstatus, 'cmbstatus', 'COMBO', '0', $STATUS_ARR); ?> </div> -->
              <button type="submit" class="btn btn-theme"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
			  <!--<a href="#" class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></a>-->
            </div>
          </div>
        </div>
      </form>
          <div class="row">
        <div class="col-md-12">
              <div class="content-panel">
            <table id="tblshowcase" class="table table-striped table-hover">
                  <thead>
                <tr>
                      <th width="1%">#</th>
                      <th>Code</th>
                      <th>Name</th>
                      <th>Type</th>
                      <!-- <th width="5%">Status</th> -->
                    </tr>
              </thead>
                  <tbody>
                <?php
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{
		$x_id = db_output2($o->iPropertyID);
        $x_type_id = db_output2($o->iPropClassID);
        $x_code = db_output2($o->cCode);
        $x_name=isset($PROP_NAME_ARR[$x_id]) ? $PROP_NAME_ARR[intval($x_id)] : "";
        $x_type=isset($PROP_CLASS_ARR[$x_type_id]) ? $PROP_CLASS_ARR[intval($x_type_id)] : "";
		// $x_name = db_output2($o->vName);
        // $x_text = db_output2($o->vTestShort);
        $x_code ='<a href="'.$edit_url.'?mode=E&id='.$x_id.'">'.$x_code.'</a>';
	
		?>
                <tr>
                      <td align="right"><?php echo $i; ?>.
                    <input type="hidden" name="txtrankid[]" value="<?php echo $x_id; ?>"></td>
                      <td><?php echo $x_code; ?></td>
                      <td><?php echo $x_name; ?></td>
                      <td><?php echo $x_type; ?></td>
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
var id_str='';
$("#tblshowcase tbody").sortable({
	opacity: 0.6, cursor: 'move',
	update: function(ev, ui) {
		$('input[name="txtrankid[]"]').each(function(){
			id_str+=jQuery(this).val()+',';
		});
		$.get("includes/ajax.inc.php", {response:"UPDATE_SORT",mode:'WEB_PROPERTIES',id_str:id_str}, function(records) {
			//alert(records);
		});
	},
});
</script>	