<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Mail';
$MEMORY_TAG = 'LEAD';

define('TODAY_DMY',date("d-m-Y"));
define('LAST_MONTH_DMY',date("d-m-Y", strtotime('-1 month')));
$disp_url = "mail_disp.php";
$edit_url = "mail_edit.php";
/////////////////////////////////////////////////////////
$STATUS_MAIL_ARR = array("D"=>"Draft","I"=>"Despatched","A"=>"Ongoing");
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$cmbdate = 'R';
$txtdfrom = date('d-m-Y', strtotime("-6 months"));
$txtdto = TODAY2;

$txtsearch = '';
$txtdfrom = '0';
$txtdto = '0';
/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtsearch = '';
$cmbstat = '0';

$record_count=0;

$txtdto = TODAY_DMY;
$txtdfrom = LAST_MONTH_DMY;

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$txtsearch = $_POST['txtsearch'];
	$cmbstat = $_POST['cmbstat'];
	$txtdfrom = $_POST['txtdfrom'];
	$txtdto = $_POST['txtdto'];
	
	//$txtdfrom = date('y-m-d', $txtdfrom);
	//$txtdto = date('y-m-d', $txtdto);
	
	$params = '&txtsearch='.$txtsearch.'&cmbstat='.$cmbstat.'&txtdfrom='.$txtdfrom.'&txtdto='.$txtdto;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
	exit;
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['txtsearch'])) $txtsearch = $_GET['txtsearch'];
	if(!empty($_GET['cmbstat'])) $cmbstat = $_GET['cmbstat'];
	if(!empty($_GET['txtdfrom'])) $txtdfrom = $_GET['txtdfrom'];
	if(!empty($_GET['txtdto'])) $txtdto = $_GET['txtdto'];
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='MEMORY')
{
	SearchFromMemory($MEMORY_TAG, $disp_url);
}

$srch_style = $criteria = $cond = '';

if(!empty($txtsearch))
{ 
	$cond .= " and m.vSubject like '%$txtsearch%' or m.vContent like '%$txtsearch%' or md.vName like '%$txtsearch%' or md.vEmail like '%$txtsearch%'";
}

if(!empty ($cmbstat))
{
	$cond .= " and m.cStatus = '$cmbstat'";
}
else
	$cmbstat='D';$cond .= " and m.cStatus = 'D'";

if($txtdfrom!='' || $txtdto!='')
{
	$criteria .= ", ";
	if($txtdfrom!='')
	{
		$ymd_dfrom = ConvertFromDMYToYMD($txtdfrom);
		$cond .= " and DATE_FORMAT(m.dtDt,'%Y-%m-%d')>='".$ymd_dfrom."'";
		$criteria .= " From '$txtdfrom'";
	}

	if($txtdto!='')
	{
		$ymd_dto = ConvertFromDMYToYMD($txtdto);
		$cond .= " and DATE_FORMAT(m.dtDt,'%Y-%m-%d')<='".$ymd_dto."'";
		$criteria .= " To '$txtdto'";
	}
}

if($execute_query)
{
	$criteria = substr($criteria, 1);
	$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';
	

/////////////////////////////////////////////////////////
$q = "select m.iMailID,m.vSubject,m.dtDt,m.vFile,m.cStatus from mail as m, mail_dat as md where 1 $cond group by m.iMailID order by dtDt desc ";//m.iMailID = md.iMailID
$r = sql_query($q, 'LD_D.60');
$record_count = sql_num_rows($r);


$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
	  <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group" style="width:30%;">
                <input type="text" class="form-control" id="txtsearch" name="txtsearch" placeholder="Enter Keyword/ Name/ Email/ Subject" value="<?php echo $txtsearch; ?>" style="width:100%"/>
              </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbviewid">Date From: </label>
                <input type="text" data-date-format="dd-mm-yyyy" data-date-viewmode="days" placeholder="dd-mm-yyyy" name="txtdfrom"  class="datepicker form-control" id="txtdfrom"> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbzoneid">Date To: </label>
                <input type="text" data-date-format="dd-mm-yyyy" data-date-viewmode="days" placeholder="dd-mm-yyyy" name="txtdto"  class="datepicker form-control" id="txtdto"> </div>
				<div class="form-group">
                <label class="lbl_txt" for="cmbsort">Sort By: </label>
                <?php echo FillCombo($cmbstat, 'cmbstat', 'COMBO', '0', $STATUS_MAIL_ARR); ?> </div>
              <button type="submit" class="btn btn-theme" title="Search Now!"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" title="Reset Search" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
            </div>
          </div>
        </div>
        <!--<div id="div_search" class="row">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              
			  
			  <div class="form-group" style="padding-left:20px;">
                <label class="lbl_txt" for="txtarearange">Area : </label>
                <input type="text" id="txtarearange" name="txtarearange" readonly style="border:0; color:#f6931f; font-weight:bold;">
                <div id="slider-range-area"></div>
              </div>
            </div>
          </div>
        </div>-->
      </form>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <!-- h4><i class="fa fa-angle-right"></i> Advanced Table</h4>
              <hr -->
            <table class="table table-striped table-hover">
              <thead>
                <tr>
                  <th width="3%">#</th>
                  <th width="15%">Date</th>
                  <th ><?php echo $record_count; ?> Records</th>
				  <!--<th width="8%">&nbsp;</th>-->
                  <th width="8%">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php	
		if($record_count)
		{	
			$mdat_ctr_arr = GetMailDatByStatus();
			for($i=1;$obj = sql_fetch_object($r);$i++)
			{
				$x_id = $obj->iMailID;
				$x_subject = $obj->vSubject;
				$x_dt = FormatDate($obj->dtDt, "M");
			
				$x_file = $obj->vFile;
				$x_stat = $obj->cStatus;
				
				$x_edit_url = $edit_url . "?mode=E&id=$x_id";
				
				// mail dat count
				$x_mdat_count = $x_mdat_done_count = $x_mdat_bounce_count = 0;
				if(isset($mdat_ctr_arr[$x_id]))
				{
					$x_mdat_count = array_sum($mdat_ctr_arr[$x_id]);
					
					if(isset($mdat_ctr_arr[$x_id]["I"]))
						$x_mdat_done_count = $mdat_ctr_arr[$x_id]["I"];
					
					if(isset($mdat_ctr_arr[$x_id]["X"]))
						$x_mdat_bounce_count = $mdat_ctr_arr[$x_id]["X"];
				}
				
				if($x_stat!='I') $x_mdat_count = $x_mdat_done_count . '/' . $x_mdat_count;
				
				$x_bounce_str = ($x_mdat_bounce_count)? ' (<a href="#" onclick="OpenPopup(\'mailer_d_bounced.php?id='.$x_id.'\'); return false;">'.$x_mdat_bounce_count.' bounced</a>)': '';
				
				$x_file_str = (IsExistFile($x_file, UPLOAD_MAIL_ATTACH))? "<a href='".PATH_MAIL_ATTACH.$x_file."' target='_blank'><strong>view</strong></a> ":"";
				$x_stat_str = GetMailStatusStr($x_stat);
				$x_edit_url = $edit_url . "?mode=E&id=$x_id";
				$x_del_url = $disp_url . "?mode=D&id=$x_id";
	
				$x_edit_str = GetEditImageString($x_edit_url);
				$x_del_str = GetDeleteImageString('Mail', $x_del_url);
				
				$x_edit_str = GetEditImageString($x_edit_url);
	?>
                <tr class="unread">
				<td width="3%"><?php echo $i;?></td>
				  <td class="view-message  text-left"><?php echo $x_dt;?></td>
				  <td class="view-message  dont-show"><a href="<?php echo $x_edit_url; ?>"><?php echo (!empty($x_subject)?$x_subject:'(no subject)');?> <?php echo (!empty($x_file)?'<i class="fa fa-paperclip"></i>':'');?><?php echo $x_file_str ?></a></td>
				  <!--<td class="view-message "><?php echo $x_bounce_str; ?></td>-->
				  <td class="view-message " id="status_<?php echo $x_id; ?>"><a href="<?php echo $x_edit_url; ?>"><?php echo $x_stat_str; ?> </a><!--i class="fa fa-star"></i>--></td>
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
$(function() {
	$('.show_tab').click(function () {});

	$( "#slider-price-range" ).slider({
		range: true,
		min: 0,
		max: <?php echo $max_price; ?>,
		values: [ <?php echo $min_price_chosen; ?>, <?php echo $max_price_chosen; ?> ],
		slide: function( event, ui ) {
			$( "#txtpricerange" ).val( "" + ui.values[ 0 ] + " Cr - " + ui.values[ 1 ] + " Cr" );
		}
	});
	$( "#txtpricerange" ).val(  $( "#slider-price-range" ).slider( "values", 0 ) + "Cr - " + $( "#slider-price-range" ).slider( "values", 1 ) + " Cr");

	$( "#slider-rating-range" ).slider({
		range: true,
		min: 0,
		max: 5,
		values: [ <?php echo $min_rating_chosen; ?>, <?php echo $max_rating_chosen; ?> ],
		slide: function( event, ui ) {
			$( "#txtratingrange" ).val( "" + ui.values[ 0 ] + " - " + ui.values[ 1 ] + " " );
		}
	});
	$( "#txtratingrange" ).val(  $( "#slider-rating-range" ).slider( "values", 0 ) + " - " + $( "#slider-rating-range" ).slider( "values", 1 ));
});
</script>
<?php
function GetMailDatByStatus($cond="")
{
	$arr = array();
	$q = "select iMailID, cStatus, count(*) from mail_dat where iMDatID is not null $cond group by iMailID, cStatus";
	$r = sql_query($q, 'MD237');
	while(list($id, $stat, $ctr) = mysqli_fetch_row($r))
		$arr[$id][$stat] = $ctr;
	
	return $arr;
}
function GetMailStatusStr($status)
{
	$str = "";
	
	if($status == "D")	$str = "<span style='color: #cc0000;'>Draft</span>"; // still in creation
	elseif($status == "A")	$str = "<span style='color: #ff9f39;'>Queued</span>"; // created... now pending dispatch
	elseif($status == "I")	$str = "<span style='color: #0c0;'>Dispatched</span>";
	
	return $str;
}
?>

