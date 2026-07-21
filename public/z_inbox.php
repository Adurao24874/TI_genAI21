<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Properties';
$MEMORY_TAG = 'PROPERTY_DISP';
define('TODAY_DMY',date("d-m-Y"));
define('LAST_MONTH_DMY',date("d-m-Y", strtotime('-1 month')));

$disp_url = "mail_disp.php";
$edit_url = ".php";
/////////////////////////////////////////////////////////
$STATUS_MAIL_ARR = array("D"=>"Draft","I"=>"Despatched","A"=>"Ongoing");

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
	$cond .= " and vSubject like '%$txtsearch%'";
}

if(!empty ($cmbstat))
{
	$cond .= " and cStatus = '$cmbstat'";
}

if($txtdfrom!='' || $txtdto!='')
{
	$criteria .= ", ";
	if($txtdfrom!='')
	{
		$ymd_dfrom = ConvertFromDMYToYMD($txtdfrom);
		$cond .= " and DATE_FORMAT(dtDt,'%Y-%m-%d')>='".$ymd_dfrom."'";
		$criteria .= " From '$txtdfrom'";
	}

	if($txtdto!='')
	{
		$ymd_dto = ConvertFromDMYToYMD($txtdto);
		$cond .= " and DATE_FORMAT(dtDt,'%Y-%m-%d')<='".$ymd_dto."'";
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
	

$q = "select * from mail where 1 $cond  order by dtDt desc ";
//echo $q; 
$r = sql_query($q, 'MEMB_S.104');
$record_count = sql_num_rows($r);

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <!-- page start-->
      <div class="row mt">
        <div class="col-sm-3">
          <section class="panel">
            <div class="panel-body"> <a href=".php"  class="btn btn-compose"> <i class="fa fa-pencil"></i> Compose Mail </a>
              <ul class="nav nav-pills nav-stacked mail-nav">
                <li class="active"><a href="mail_disp.php"> <i class="fa fa-inbox"></i> Outbox <!--<span class="label label-theme pull-right inbox-notification">3</span>--></a></li>
              </ul>
            </div>
          </section>
        </div>
        <div class="col-sm-9">
          <section class="panel">
            <header class="panel-heading wht-bg">
              <h4 class="gen-case">Outbox
              </h4>
            </header>
            <div class="panel-body minimal">
              <div class="mail-option">
              <div class="table-inbox-wrap ">
                <table class="table table-inbox table-hover">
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
			
			//$x_dt = date('y/m/d', $x_dt);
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
				  <td class="view-message  text-right"><?php echo $x_dt;?></td>
				  <td class="inbox-small-cells" id="status_<?php echo $x_id; ?>"><?php echo $x_stat_str; ?><!--i class="fa fa-star"></i>--></td>
				  <td class="view-message  dont-show"><a href="<?php echo $x_edit_url; ?>"><?php echo $x_file_str ?></a></td>
				  <td class="view-message "><a href="<?php echo $x_edit_url; ?>"><?php echo $x_subject . " ($x_mdat_count sent)" . $x_bounce_str; ?></a></td>
				  <td class="view-message  inbox-small-cells"><?php echo (isset($x_file)?'<i class="fa fa-paperclip"></i>':'');?></td>
				  <td class="view-message  text-right"><?php echo $x_dt;?></td>
				</tr>
                <?php
		}
	}
	else
		echo '<tr><td colspan="6" class="err">No Records Found...</td></tr>';
?>
					
					<!--<tr class="unread">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message  dont-show"><a href="mail_view.html">Google Inc.</a></td>
                      <td class="view-message "><a href="mail_view.html">Your new account is ready.</a></td>
                      <td class="view-message  inbox-small-cells"><i class="fa fa-paperclip"></i></td>
                      <td class="view-message  text-right">08:10 AM</td>
                    </tr>
                    <tr class="unread">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show"><a href="mail_view.html">Mark Thompson</a></td>
                      <td class="view-message"><a href="mail_view.html">Last project updates</a></td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">March 15</td>
                    </tr>
                    <tr class="unread">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show"><a href="mail_view.html">Wonder Corp.</a></td>
                      <td class="view-message"><a href="mail_view.html">Thanks for your registration</a></td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">March 15</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show"><a href="mail_view.html">Facebook</a></td>
                      <td class="view-message"><a href="mail_view.html">New Friendship Request</a></td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">March 13</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star inbox-started"></i></td>
                      <td class="view-message dont-show"><a href="mail_view.html">Mark Webber <span class="label label-danger pull-right">urgent</span></a></td>
                      <td class="view-message"><a href="mail_view.html">The server is down</a></td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">March 09</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star inbox-started"></i></td>
                      <td class="view-message dont-show"><a href="mail_view.html">Facebook</a></td>
                      <td class="view-message"><a href="mail_view.html">New message from Patrick S.</a></td>
                      <td class="view-message inbox-small-cells"><i class="fa fa-paperclip"></i></td>
                      <td class="view-message text-right">March 08</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star inbox-started"></i></td>
                      <td class="view-message dont-show">Paypal inc.</td>
                      <td class="view-message">New payment received</td>
                      <td class="view-message inbox-small-cells"><i class="fa fa-paperclip"></i></td>
                      <td class="view-message text-right">March 04</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show">Andrea <span class="label label-success pull-right">girlfriend</span></td>
                      <td class="view-message view-message">Weekend plans</td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">March 04</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show">David Green</td>
                      <td class="view-message view-message">Soccer tickets</td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">February 22</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show">Evelyn <span class="label label-info pull-right">family</span></td>
                      <td class="view-message view-message">Surprise party</td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">February 19</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star inbox-started"></i></td>
                      <td class="view-message dont-show">Martin Moore</td>
                      <td class="view-message">Hey mate!</td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">February 17</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star inbox-started"></i></td>
                      <td class="dont-show">Facebook</td>
                      <td class="view-message">Paul published on your wall</td>
                      <td class="view-message inbox-small-cells"><i class="fa fa-paperclip"></i></td>
                      <td class="view-message text-right">February 14</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show">Steve Stoll</td>
                      <td class="view-message">Update developed</td>
                      <td class="view-message inbox-small-cells"><i class="fa fa-paperclip"></i></td>
                      <td class="view-message text-right">February 11</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="dont-show">Laura Anton</td>
                      <td class="view-message view-message">New subscription</td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">January 14</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show">Ryanair</td>
                      <td class="view-message">Your flight tickets</td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">January 07</td>
                    </tr>
                    <tr class="">
                      <td class="inbox-small-cells"><input type="checkbox" class="mail-checkbox">
                      </td>
                      <td class="inbox-small-cells"><i class="fa fa-star"></i></td>
                      <td class="view-message dont-show">Twitter</td>
                      <td class="view-message">Password reset</td>
                      <td class="view-message inbox-small-cells"></td>
                      <td class="view-message text-right">January 04</td>
                    </tr>-->
                  </tbody>
                </table>
              </div>
            </div>
          </section>
        </div>
      <?php include_once("load.footer.php"); ?>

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
