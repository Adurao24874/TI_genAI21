<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Property Report';
$MEMORY_TAG = 'rpt_property';

$disp_url = "rpt_property.php";

/////////////////////////////////////////////////////////
$execute_query = $is_query = false;
$txtkeyword = '';
$cmbapplicable = 'A';
$record_count=0;
$cond='';

$txtkeywords = '';
$txtclientid = '0';
$txtclientname = '';
$cmblocid='';
$txtowner='0';
$txtownername='';
$txtdfrom=MONTH_START2;
$txtdto=TODAY2;
$txtpropid='0';
$txtpropname='';
$txtsiteinspfrom='';
$txtsiteinspto='';
$txtsitevisitfrom='';
$txtsitevisitto='';
$chkcols = array();
$COLS_ARR=array('Date','Code','Name Of the Owner','Location of the property','Brief requirements','Detailed requirements','Inspection Date','Inspected By','Send Proposals to','Visit Date','Clients it was shown to','Follow-up/Feedback');

if(isset($_POST['srch_mode']) && $_POST['srch_mode']=='SUBMIT')
{
	$keywords = $_POST['txtkeywords'];
	$clientid = $_POST['txtclientid'];
	$loc = $_POST['cmblocid'];
	$owner = $_POST['txtowner'];
	$propid = $_POST['txtpropid'];
	$dfrom = $_POST['txtdfrom'];
	$dto = $_POST['txtdto'];
	$siteinspfrm = $_POST['txtsiteinspfrom'];
	$siteinspto = $_POST['txtsiteinspto'];
	$sitevisitfrom = $_POST['txtsitevisitfrom'];
	$sitevisitto = $_POST['txtsitevisitto'];
	$cols = (isset($_POST['chkcols']))? implode(',',$_POST['chkcols']): 0;
	
	$params = '&keywords='.$keywords.'&clientid='.$clientid.'&loc='.$loc.'&owner='.$owner.'&dfrom='.$dfrom.'&dto='.$dto.'&propid='.$propid.'&cols='.$cols.'&siteinspfrm='.$siteinspfrm.'&sitevisitfrom='.$sitevisitfrom.'&siteinspto='.$siteinspto.'&sitevisitto='.$sitevisitto;
	header('location: '.$disp_url.'?srch_mode=QUERY'.$params);
}
else if(isset($_GET['srch_mode']) && $_GET['srch_mode']=='QUERY')
{
	$is_query = true;
	
	if(!empty($_GET['keywords'])) $txtkeywords = $_GET['keywords'];
	if(!empty($_GET['clientid'])) $txtclientid = $_GET['clientid'];
	if(!empty($_GET['loc'])) $cmblocid = $_GET['loc'];
	if(!empty($_GET['owner'])) $txtowner = $_GET['owner'];
	if(!empty($_GET['dfrom'])) $txtdfrom = $_GET['dfrom'];
	if(!empty($_GET['dto'])) $txtto = $_GET['dto'];
	if(!empty($_GET['propid'])) $txtpropid = $_GET['propid'];
	if(!empty($_GET['siteinspfrm'])) $txtsiteinspfrom = $_GET['siteinspfrm'];
	if(!empty($_GET['siteinspto'])) $txtsiteinspto = $_GET['siteinspto'];
	if(!empty($_GET['sitevisitfrom'])) $txtsitevisitfrom = $_GET['sitevisitfrom'];
	if(!empty($_GET['sitevisitto'])) $txtsitevisitto = $_GET['sitevisitto'];
	if(!empty($_GET['cols'])) $chkcols = explode(',', $_GET['cols']);
}

$srch_style = $criteria = $cond = $match_str = '';
$is_keywords = false;

if(!empty($txtkeywords))
{
	$execute_query = $is_keywords = true;

	$cond .= " and (p.vOverview like '%$txtkeywords%') "; //  or c.vName like '%$txtkeywords%' or c.vEmail like '%$txtkeywords%' or c.vLandline like '%$txtkeywords%' or c.vMobile like '%$txtkeywords%'
	$criteria .= ", Keyword: '$txtkeywords'" ;
}

if(!empty($txtowner))
{
	$execute_query = true;
	$cond .= " and p.iClientID=$txtowner";
	$txtownername=GetXFromYID("select vName from client where iClientID=$txtowner");
	$criteria .= ', Owner: '.$txtownername;
}

if(!empty($cmblocid))
{
	$execute_query = true;
	$cond .= " and p.iLocID=$cmblocid";
	$criteria .= ', Stage: '.$LOC_ARR[$cmblocid]['text'];
}

if(!empty($txtclientid))
{
	$execute_query = true;
	$cond .= " and lp.iClientID=$txtclientid";
	$txtclientname=GetXFromYID("select vName from client where iClientID=$txtclientid");
	//$criteria .= ', User: '.$USER_ARR[$cmbuid]['text'];
	$criteria .= ', Client: '.$txtclientname;
}

if($txtdfrom!='' || $txtdto!='')
{
	$execute_query = true;
	$criteria .= ", Duration: ";
	
	if($txtdfrom!='')
	{
		$txtdfrom_ymd=ConvertFromDMYToYMD($txtdfrom);
		$cond .= " and DATE_FORMAT(p.dDor, '%Y-%m-%d')>='$txtdfrom_ymd'";
		$criteria .= ' From '.FormatDate($txtdfrom_ymd);
	}
	
	if($txtdto!='')
	{
		$txtdto_ymd=ConvertFromDMYToYMD($txtdto);
		$cond .= " and DATE_FORMAT(p.dDor, '%Y-%m-%d') <='$txtdto_ymd'";
		$criteria .= ' To '.FormatDate($txtdto_ymd);
	}
}

if($txtsiteinspfrom!='' || $txtsiteinspto!='')
{
	if($txtsiteinspfrom!='')
	{
		$txtsiteinspfrom_ymd=ConvertFromDMYToYMD($txtsiteinspfrom);
		$cond .= " and DATE_FORMAT(p.dInspection, '%Y-%m-%d') >='$txtsiteinspfrom_ymd'";
		$criteria .= ' Site Inspection From: '.FormatDate($txtsiteinspfrom_ymd);
	}
	
	if($txtsiteinspto!='')
	{
		$txtsiteinspto_ymd=ConvertFromDMYToYMD($txtsiteinspto);
		$cond .= " and DATE_FORMAT(p.dInspection, '%Y-%m-%d') <='$txtsiteinspto_ymd'";
		$criteria .= ' Site Inspection To: '.FormatDate($txtsiteinspto_ymd);
	}
}

if($txtsitevisitfrom!='' || $txtsitevisitto!='')
{
	if($txtsitevisitfrom!='')
	{
		$txtsitevisitfrom_ymd=ConvertFromDMYToYMD($txtsitevisitfrom);
		$cond .= " and DATE_FORMAT(lp.dVisit, '%Y-%m-%d') >='$txtsitevisitfrom_ymd'";
		$criteria .= ' Site Visit From: '.FormatDate($txtsitevisitfrom_ymd);
	}
	
	if($txtsitevisitto!='')
	{
		$txtsitevisitto_ymd=ConvertFromDMYToYMD($txtsitevisitto);
		$cond .= " and DATE_FORMAT(lp.dVisit, '%Y-%m-%d') <='$txtsitevisitto_ymd'";
		$criteria .= ' Site Visit To: '.FormatDate($txtsitevisitto_ymd);
	}
}

if(!empty($txtpropid) )
{
	$execute_query = true;
	$cond .= " and p.iPropertyID=$txtpropid";
	$txtpropname = GetXFromYID("select cCode from property where iPropertyID=$txtpropid");
	$criteria .= ', Property: '.$txtpropname;
}
if(!count($chkcols)) $chkcols = array_keys($COLS_ARR);
if($execute_query)
{
	$criteria = substr($criteria, 1);
	if($is_query)$srch_style = 'display:none;';
}
else
	$criteria = 'Search Filters:';

 $q = "select p.iPropertyID, p.dDor, p.cCode, p.iClientID as property_ownerid, p.iLocID, p.vOverview, p.iPropClassID, p.iZoneID, p.iLocID, p.vLocation, p.iUID_Inspected, p.dInspection,
		lp.iClientID as lead_property_clientid, lp.dVisit, c.vName as owner, c2.vName as client, lp.cReaction, lp.vNotes 
		from property as p left outer join client as c on p.iClientID=c.iClientID 
		left outer join lead_property as lp on lp.iPropertyID=p.iPropertyID 
		join client as c2 on lp.iClientID=c2.iClientID 
		where 1 $cond and p.cStatus='A'  ";//
$r = sql_query($q, 'VIEW_D.60');
$record_count = sql_num_rows($r);
$data_arr=sql_get_data($r);

$propertyid_arr=$property_views_arr=array();
foreach($data_arr as $data)
	$propertyid_arr[$data->iPropClassID]=$data->iPropClassID;

if(count($propertyid_arr))
{
	$propertyid_arr = implode(", ",$propertyid_arr);
	$q = "select pv.iPropertyID , pv.iViewID, gv.vName from property_views as pv join gen_view as gv on pv.iViewID=gv.iViewID where pv.iPropertyID in ($propertyid_arr)";
	$r = sql_query($q, 'VIEW_D.60');
	while(list($x_id, $y_id, $y_name) = sql_fetch_row($r))
		$property_views_arr[$x_id][$y_id] = $y_name;
}

// keywords (c.vName, c.vLandline, c.vMobile, c.vEmail, l.vDetails, lp.vNotes), date duration (from - to), client, source, stage, rating, budget, property

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
//DFA($_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG]);
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.$criteria; ?>
        <div class="pull-right">
          <button type="button" class="btn btn-success" title="CSV" onClick="GoToPage('<?php echo "rpt_property_csv.php?srch_mode=MEMORY"; ?>');">CSV</button>
          </a> </div>
      </h3>
      <form role="form" class="form-inline" name="frm_search" id="frm_search" method="post" action="<?php echo $disp_url; ?>">
        <input type="hidden" name="srch_mode" id="srch_mode" value="SUBMIT" />
        <div class="row mt">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group" style="width:80%;">
                <input type="text" class="form-control opt_auto_multi" id="txtkeywords" name="txtkeywords" placeholder="Text Search" value="<?php echo $txtkeywords; ?>" style="width:100%" opt_auto_src="auto_search" />
              </div>
              <button type="submit" class="btn btn-theme" title="Search Now!"><i class="fa fa-search"></i></button>
              <button type="button" class="btn btn-danger" title="Reset Search" onClick="GoToPage('<?php echo $disp_url; ?>');"><i class="fa fa-remove"></i></button>
              <a href="#" class="btn btn-success" title="Advanced Search" onClick="ToggleVisibility('div_search');"> <i class="fa fa-search"></i></a> </div>
          </div>
        </div>
        <div id="div_search" class="row" style="display:none;">
          <div class="col-md-12">
            <div class="content-panel" style="padding-left:10px;padding-right:10px;">
              <div class="form-group">
                <label class="lbl_txt" for="cmbviewid">Client: </label>
                <input type="hidden" name="txtclientid" class="form-control" id="txtclientid" value="<?php echo $txtclientid; ?>" />
                <input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" opt_auto_src="auto_client" />
              </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbzoneid">Location: </label>
                <?php echo FillCombo($cmblocid, 'cmblocid', 'COMBO2', '0', $LOC_ARR); ?> </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbviewid">Owner: </label>
                <input type="hidden" name="txtowner" class="form-control" id="txtowner" value="<?php echo $txtowner; ?>" />
                <input type="text" name="txtownername" class="form-control opt_auto" id="txtownername" value="<?php echo $txtownername; ?>" opt_id="txtowner" opt_auto_src="auto_client" />
              </div>
              <div class="form-group">
                <label class="lbl_txt" for="cmbviewid">Property: </label>
                <input type="hidden" name="txtpropid" class="form-control" id="txtpropid" value="<?php echo $txtpropid; ?>" />
                <input type="text" name="txtpropname" class="form-control opt_auto" id="txtpropname" value="<?php echo $txtpropname; ?>" opt_id="txtpropid" opt_auto_src="auto_property" />
              </div>
              <div class="form-group">
                <label  class="lbl_txt">From :</label>
                <input id="txtdfrom" class="datepicker form-control"  value="<?php echo $txtdfrom; ?>" name="txtdfrom" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdfrom"><i class="fa fa-remove"></i></button>
              </div>
              <div class="form-group">
                <label  class="lbl_txt">To :</label>
                <input id="txtdto" class="datepicker form-control"  value="<?php echo FormatDate($txtdto, "U"); ?>" name="txtdto" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdto"><i class="fa fa-remove"></i></button>
              </div>
			  <div class="form-group">
                <label  class="lbl_txt">Site Inspection From:</label>
                <input id="txtsiteinspfrom" class="datepicker form-control"  value="<?php echo FormatDate($txtsiteinspfrom, "U"); ?>" name="txtsiteinspfrom" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtsiteinspfrom"><i class="fa fa-remove"></i></button>
              </div>
			  <div class="form-group">
                <label  class="lbl_txt">Site Inspection To :</label>
                <input id="txtsiteinspto" class="datepicker form-control"  value="<?php echo FormatDate($txtsiteinspto, "U"); ?>" name="txtsiteinspto" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtsiteinspto"><i class="fa fa-remove"></i></button>
              </div>
			  <div class="form-group">
                <label  class="lbl_txt">Site Visit From :</label>
                <input id="txtsitevisitfrom" class="datepicker form-control"  value="<?php echo FormatDate($txtsitevisitfrom, "U"); ?>" name="txtsitevisitfrom" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtsitevisitfrom"><i class="fa fa-remove"></i></button>
              </div>
			  <div class="form-group">
                <label  class="lbl_txt">Site Visit To :</label>
                <input id="txtsitevisitto" class="datepicker form-control"  value="<?php echo FormatDate($txtsitevisitto, "U"); ?>" name="txtsitevisitto" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtsitevisitto"><i class="fa fa-remove"></i></button>
              </div>
              <br>
              <div class="form-group">
                <label class="lbl_txt">Columns: </label>
                <?php echo FillCheckboxList($chkcols, 'chkcols[]', $COLS_ARR, '2'); ?> </div>
            </div>
          </div>
        </div>
        </div>
      </form>
      <br>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <table id="tblshowcase" class="table table-striped table-hover">
              <thead>
                <tr>
                  <?php
foreach($chkcols as $col_index)
{
	if(!isset($COLS_ARR[$col_index])) continue;
?>
                  <th><?php echo $COLS_ARR[$col_index]; ?></th>
                  <?php
}
?>
                </tr>
              </thead>
              <?php if($record_count)
{
	?>
              <tbody>
                <?php
	foreach($data_arr as $d)
	{	
		$brief_reqd_str = '<strong>Zone:</strong> '.(isset($ZONE_ARR[$d->iZoneID])? $ZONE_ARR[$d->iZoneID]['text']: NA);
		$brief_reqd_str .= '; <strong>Class:</strong> '.(isset($PROPCLASS_ARR[$d->iPropClassID])? implode(', ', $PROPCLASS_ARR[$d->iPropClassID]): NA);
		$brief_reqd_str .= '; <strong>Location:</strong> '.(isset($d->vLocation)? $d->vLocation: NA);
		$brief_reqd_str .= ';  '.(isset($LOC_ARR[$d->iLocID])? $LOC_ARR[$d->iLocID]['text']: NA);		
		$brief_reqd_str .= '; <strong>View:</strong> '.(isset($property_views_arr[$d->iPropertyID])? implode(', ', $property_views_arr[$d->iPropertyID]): NA);
		
		$follow_str = '';
		if(!empty($d->cReaction))
		{
			$follow_str = '['.$d->cReaction.']';
			if($d->vNotes!='')	$follow_str .= ' - '.$d->vNotes;
		}
		else
			$follow_str = '&nbsp;';
				?>
                <tr>
                  <?php	if(in_array(0, $chkcols)) { ?><td><?php echo FormatDate($d->dDor);?></td><?php } ?>
                  <?php	if(in_array(1, $chkcols)) { ?><td><?php echo $d->cCode;?></td><?php } ?>
                  <?php	if(in_array(2, $chkcols)) { ?><td><?php echo $d->owner;?></td><?php } ?>
                  <?php	if(in_array(3, $chkcols)) { ?><td><?php echo (isset($LOC_ARR[$d->iLocID]))? $LOC_ARR[$d->iLocID]['text']: NA;?></td><?php } ?>
                  <?php	if(in_array(4, $chkcols)) { ?><td><?php echo $brief_reqd_str;?></td><?php } ?>
                  <?php	if(in_array(5, $chkcols)) { ?><td><?php echo $d->vOverview;?></td><?php } ?>
                  <?php	if(in_array(6, $chkcols)) { ?><td><?php echo FormatDate($d->dInspection);?></td><?php } ?>
                  <?php	if(in_array(7, $chkcols)) { ?><td><?php echo (isset($USER_ARR[$d->iUID_Inspected])? $USER_ARR[$d->iUID_Inspected]['text']: NA);?></td><?php } ?>
                  <?php	if(in_array(8, $chkcols)) { ?><td>&nbsp;</td><?php } ?>
                  <?php	if(in_array(9, $chkcols)) { ?><td><?php echo FormatDate($d->dVisit);?></td><?php } ?>
                  <?php	if(in_array(10, $chkcols)) { ?><td><?php echo $d->client; ?></td><?php } ?>
                  <?php	if(in_array(11, $chkcols)) { ?><td><?php echo $follow_str; ?></td><?php } ?>
                </tr>
                <?php
	}
	?>
              </tbody>
              <?php
}?>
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
