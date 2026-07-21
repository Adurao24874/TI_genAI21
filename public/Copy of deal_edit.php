<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'New Deal';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtdealid = $_GET["id"];
else if(isset($_POST["txtdealid"])) $txtdealid = $_POST["txtdealid"];
else $mode = "A";

$disp_url = "deal_disp.php";
$edit_url = "deal_edit.php";

$PROP_ARR=GetXARRFromYID("select iPropertyID,cCode from property where cStatus='A'",3);

// $APPL_ARR = array('I'=>'Native','P'=>'Person Of Indian Origin');

$valid_modes = array("A", "I", "E", "U", "D", 'N');
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtdealid = '0';
	$txtleadid = '0';
	$txtclientid = '0'; 
	$txtpropertyid = '0';
	$txtconfrimdate = TODAY2;
	$txtgross = '0';
	$txtnet = '0';
	$txtbroker = '0';
	$txtdetails = '';
	$txtnotes= '';
	$chkbroker = '';
	$txtreceived = '';
	$cmbpaymode = '0';
	$txtpaynotes= '';
	$txtapplicable = '';
	$rdstatus = 'A';

	$form_mode = "I";
}
else if($mode == 'I')
{
	$txtdealid = NextID("iDealID", "deal");
	list($a,$b)= split('.',$_POST['txtleadid'],2);
	$txtleadid = $b;
	$txtclientid = db_input($_POST['txtclientid']);
	$txtapplicable = db_input($_POST['txtapplicable']);
	$txtconfrimdate = ConvertFromDMYToYMD(db_input($_POST['txtconfrimdate']));
	$txtpropertyid = db_input($_POST['txtpropertyid']);
	$txtnet = db_input($_POST['txtnet']);
	$txtbroker = db_input($_POST['txtbroker']);
	$txtgross = db_input($_POST['txtgross']);
	$txtdetails = db_input($_POST['txtdetails']);
	$chkbroker = (!empty($_POST['chkbroker']))? $_POST['chkbroker']:'N';
	$txtreceived = ConvertFromDMYToYMD(db_input($_POST['txtreceived']));
	$cmbpaymode = db_input($_POST['cmbpaymode']);
	$txtnotes= db_input($_POST['txtnotes']);
	$txtpaynotes= db_input($_POST['txtpaynotes']);
	
	$txtuserid = $sess_user_id;
	$txtscore = '0'; // db_input($_POST['txtscore']);
//	$txttlastactivity = db_input($_POST["txttlastactivity"]);
	$rdstatus = db_input($_POST["rdstatus"]);
	
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
	
	$q = "insert into deal values($txtdealid,$txtleadid, $txtclientid, $txtpropertyid, '$txtconfrimdate', '$txtgross', '$txtnet', '$txtbroker', '$txtdetails', '$txtnotes',1,'', '".TODAY."', '', '$txtamtrecvd', '$cmbpaymode','$chkbroker', '$txtnotes', '$txtapplicable', 'I')";
	$r = sql_query($q, 'DL_E.74');	
	
	$q = "select * from sop_checklist where cApplicability='A'";
	$r = sql_query($q, 'DL_E.77');	
	for($i=0;$o = sql_fetch_object($r); $i++)
	{
		$sopid = $o->iSOPID;
		$sopclid = $o->iSOPCLID;
			
		$txtdealclid = NextID("iDealCheckListID", "deal_checklist");
		$qry = "insert into deal_checklist values($txtdealclid,$txtdealid,$sopid,$sopclid,'','','0','','','0','','I')";
		$res = sql_query($qry, 'DL_E.85');		
	}
	
	$_SESSION[PROJ_SESSION_ID]->success_info = "Deal Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from deal where iDealID=$txtdealid";
	$r = sql_query($q, 'DL_E.83');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtclientid = $o->iClientID;
	
	$txtleadid = $o->iLeadID;
	$txtclientid = $o->iClientID;
	$txtconfrimdate = $o->dConfirmation;
	$txtapplicable = $o->cApplicability;
	$txtpropertyid = $o->iPropertyID;
	$txtnet = $o->fConsiderationNetAmt;
	$txtbroker = $o->fBrokerageAmt;
	$txtgross = $o->fConsiderationGrossAmt;
	$txtdetails = $o->vDetails;
	$chkbroker = $o->cBrokerageRecd;
	$txtreceived = $o->dDop;
	$cmbpaymode = $o->cPayMode;
	$txtnotes = $o->vNotes;
	$txtpaynotes= $o->vPaymentNotes;
	$txttlastactivity = $o->dtLastActivity; 
	$rdstatus = db_output($o->cStatus);

	$q = "select a.iLeadID, b.iClientID, b.vName, a.iLeadStatusID, a.iPropClassID, a.dtLastActivity, a.cStatus 
			from lead as a right outer join client as b on a.iClientID=b.iClientID and a.cStatus='I'
			where b.iClientID = $txtleadid";
	$r = sql_query($q, 'AUT.12');
	$PROPCLASS_ARR = GetPropClassDetails();
	while(list($id, $c_id, $c_name, $ls_id, $propclass_id, $dtlast, $status) = sql_fetch_row($r))
	{
		$name = $c_name . ' [New Lead]';
		if(!empty($id))
		{
			$name = $c_name; //  . ' [last edited '.FormatDateForIMS($dtlast).']'
			if(isset($PROPCLASS_ARR[$propclass_id]))
				$name .= ' ['.$PROPCLASS_ARR[$propclass_id]['name'].']';
		}
	}
	
	$form_mode = "U";
	//$txtclientname = GetXFromYID("select vName  from client where iClientID=$txtclientid");
}
else if($mode == 'U')
{ 	
//echo $_POST['txtleadid'];
	list($a,$b)= split('.',$_POST['txtleadid'],2);
	$txtleadid = $b;
	$txtclientid = db_input($_POST['txtclientid']);
	$txtconfrimdate = ConvertFromDMYToYMD(db_input($_POST['txtconfrimdate']));
	$txtpropertyid = db_input($_POST['txtpropertyid']);
	$txtapplicable = db_input($_POST['txtapplicable']);
	$txtnet = db_input($_POST['txtnet']);
	$txtbroker = db_input($_POST['txtbroker']);
	$txtgross = db_input($_POST['txtgross']);
	$txtdetails = db_input($_POST['txtdetails']);
	$chkbroker = (!empty($_POST['chkbroker']))? $_POST['chkbroker']:'N';
	$txtpaynotes= db_input($_POST['txtpaynotes']);
	$txtreceived = ConvertFromDMYToYMD(db_input($_POST['txtreceived']));
	$cmbpaymode = db_input($_POST['cmbpaymode']);
	$txtnotes= db_input($_POST['txtnotes']);
	$txtpaynotes= db_input($_POST['txtpaynotes']);
	$rdstatus = db_input($_POST["rdstatus"]);
	if(empty($txtclientid))
		$txtclientid = QuickAddClient($txtclientname);
		
	$old_clientid = GetXFromYID("select iClientID from deal where iDealID=$txtdealid");
	
	$q = "update deal set iClientID=$txtclientid, iLeadID=$txtleadid, iPropertyID='$txtpropertyid', dConfirmation='$txtconfrimdate', fConsiderationGrossAmt='$txtgross', fConsiderationNetAmt='$txtnet', fBrokerageAmt='$txtbroker', vDetails='$txtdetails', vNotes='$txtnotes',  cBrokerageRecd='$chkbroker', cPayMode='$cmbpaymode', dDop='$txtreceived', vPaymentNotes='$txtpaynotes', cApplicability='$txtapplicable', cStatus='$rdstatus' where iDealID=$txtdealid";
	//echo $q;exit;
	$r = sql_query($q, 'DL_E.98');
	$_SESSION[PROJ_SESSION_ID]->success_info = "Deal Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	$q = "delete from deal_checklist where iDealID=$txtdealid";
	$r = sql_query($q, 'DL_E.112');

	$q = "delete from deal where iDealID=$txtdealid";
	$r = sql_query($q, 'DL_E.115');

	$_SESSION[PROJ_SESSION_ID]->success_info = "Deal Details Successfully Deleted";
	$loc_str = $edit_url . "?mode=E&id=$txtdealid";	

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtdealid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;
		
	header("location:" . $edit_url."?mode=E&id=$txtdealid");
	exit;
}
$txtcontactname = $txtclientname = $txtclient_phone = $txtclient_phone = $txtclient_mobile = $txtclient_email = $txtclient_contact = '';
if(!empty($txtclientid))
{
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
	$r = sql_query($q, 'L_E.276');
	if(sql_num_rows($r))
		list($txtclientname, $txtclient_phone, $txtclient_mobile, $txtclient_email) = sql_fetch_row($r);
}

?>
<link type="text/css" href="assets/js/raty/jquery.raty.css" />
<?php include_once("load.header.php"); ?>
      <h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?> </h3>
      <h5><?php echo $PAGE_SUB_TITLE =''; ?>
        <!--<div class="div_score pull-right" data-score="<?php echo $txtscore; ?>"></div>-->
      </h5>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12 mt">
          <div class="row content-panel">
            <div class="panel-heading">
              <ul class="nav nav-tabs nav-justified">
                <li <?php if($mode=='A') echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead">Details</a> </li>
                <li <?php if($mode=='E') echo 'class="active"'; ?>> <a data-toggle="tab" href="#div_lead_dat_disp"> Checklist</a> </li>
                <!--<li> <a data-toggle="tab" href="#div_lead_property"><?php echo $lp_data_len; ?>/ <?php echo $p_data_len; ?> Properties</a> </li>-->
              </ul>
              <!--/panel-heading -->
              <div class="tab-content" style="margin-top:0px;padding-top:0px;">
                <div id="div_lead" class="tab-pane <?php if($mode=='A') echo 'active'; ?>">
                  <div class="content-panel" id="div_edit" <?php if($mode=='E') {?>style="display:none;"<?php } ?>>
                    <div class="form">
                      <form name="frm_lead" id="frm_lead" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                        <input type="hidden" name="add_mode" value="N" />
                        <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                        <input type="hidden" name="txtdealid" id="txtdealid" value="<?php echo $txtdealid; ?>">
                        <input type="hidden" name="txtleadid" id="txtleadid" value="<?php echo $txtleadid; ?>">
                        <input type="hidden" name="txtscore" class="form-control" id="txtscore" value="<?php echo $txtscore; ?>" />
                        <input type="hidden" name="txtpropertyid" id="txtpropertyid" value="<?php echo $txtpropertyid; ?>" />
                        <div class="form-group">
                          <label for="txtclientname" class="control-label col-sm-1 lbl_txt">Client :<span class="err">*</span></label>
                          <div class="col-sm-5">
                            <input type="hidden" name="txtclientid" class="form-control" id="txtclientid" value="<?php echo $txtclientid; ?>" />
                            <input type="text" name="txtclientname" class="form-control opt_auto" id="txtclientname" value="<?php echo $txtclientname; ?>" opt_id="txtclientid" opt_auto_src="auto_client" required />
                          </div>
                          <label for="txtconfrimdate" class="col-sm-1 control-label lbl_txt">Confirmed On :</label>
                          <div class="col-sm-2">
                            <div class="input-group">
                              <input id="txtconfrimdate" class="datepicker form-control"  value="<?php echo FormatDate($txtconfrimdate, "U"); ?>" name="txtconfrimdate" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtconfrimdate"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-1 col-md-offset-2" align="center"> <a href="#" onClick="SwitchTabs('div_edit', 'div_view'); return false;">display</a> </div>
                        </div>
                        <div class="form-group">
                          <label for="txtlead" class="col-sm-1 control-label lbl_txt">Lead :<span class="err">*</span></label>
                          <div class="col-sm-7">
                            <input type="text" name="txtlead" class="form-control opt_auto" id="txtlead" opt_id="txtleadid" opt_auto_src="auto_lead" value="<?php echo $name?>" required placeholder="Pick one..." />
                          </div>
                          </label>
                        </div>
                        <div class="form-group">
                          <label for="txtproperty" class="col-sm-1 control-label lbl_txt">Property :</label>
                          <div class="col-sm-4">
                            <input type="text" name="txtpropertyname" id="txtpropertyname" class="form-control opt_auto" opt_auto_src="auto_property" opt_id="txtpropertyid" value="<?php echo GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid"); ?>" placeholder="Property Code" />
                            <?php //echo FillCombo($txtproperty, 'txtproperty', 'COMBO', '0', $PROP_ARR); ?>
                          </div>
						  <label for="txtproperty" class="col-sm-1 control-label lbl_txt">Applicability :</label>
						  <div class="col-sm-4">
                            <?php echo FillCombo($txtapplicable, 'txtapplicable', 'COMBO', '0', $APPL_ARR); ?>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-sm-1 control-label lbl_txt">consideration :</label>
                          <div class="col-sm-2">
                            <label for="txtnet" class="col-sm-2 control-label lbl_txt">Net </label>
                            <input type="text" name="txtnet" class="form-control" id="txtnet" value="<?php echo $txtnet; ?>" />
                          </div>
                          <label for="txtclient_phone" class="col-sm-1 control-label lbl_txt">+</label>
                          <div class="col-sm-2">
                            <label for="txtbroker" class="col-sm-2 control-label lbl_txt">Brokerage</label>
                            <input type="text" name="txtbroker" class="form-control" id="txtbroker" value="<?php echo $txtbroker; ?>" />
                          </div>
                          <label for="txtbroker" class="col-sm-1 control-label lbl_txt">=</label>
                          <div class="col-sm-2">
                            <label for="txtgross" class="col-sm-2 control-label lbl_txt">Gross</label>
                            <input type="text" name="txtgross" class="form-control" id="txtgross" value="<?php echo $txtgross; ?>" />
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-sm-1 control-label lbl_txt">Details :</label>
                          <div class="col-sm-10">
                            <textarea name="txtdetails" id="txtdetails" class="form-control"><?php echo $txtdetails; ?></textarea>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-sm-1 control-label lbl_txt">Brokerage :</label>
                          <div class="col-sm-1">
                            <input id="chkbroker" type="checkbox" value="Y" name="chkbroker">
                          </div>
                          <label class="col-sm-1 control-label lbl_txt">Received on :</label>
                          <div class="col-sm-2">
                            <div class="input-group">
                              <input id="txtreceived" class="datepicker form-control"  value="<?php echo FormatDate($txtreceived, "U"); ?>" name="txtreceived" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                              <div class="input-group-btn">
                                <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtreceived"><i class="fa fa-remove"></i></button>
                              </div>
                            </div>
                          </div>
                          <label class="col-sm-1 control-label lbl_txt">Paymode :</label>
                          <div class="col-sm-4"> <?php echo FillCombo($cmbpaymode, 'cmbpaymode', 'COMBO2', '0', $PAY_MODE_ARR); ?></div>
                        </div>
                        <div class="form-group">
                          <label for="txtnotes" class="col-sm-2 control-label lbl_txt">Our Note(s) :</label>
                          <div class="col-sm-9">
                            <textarea name="txtnotes" id="txtnotes" class="form-control"><?php echo $txtnotes; ?></textarea>
                          </div>
                        </div>
						<div class="form-group">
                          <label for="txtpaynotes" class="col-sm-2 control-label lbl_txt">Payment Notes :</label>
                          <div class="col-sm-9">
                            <textarea name="txtpaynotes" id="txtpaynotes" class="form-control"><?php echo $txtpaynotes; ?></textarea>
                          </div>
                        </div>
						<div class="form-group">
                          <label for="txtnotes" class="col-sm-2 control-label lbl_txt">Status :</label>
                          <div class="col-sm-9">
                            <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?>
                          </div>
                        </div>
                        <div class="form-group">
                          <div class="col-sm-2">
                            <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                          </div>
                          <div class="col-sm-7">
                            <button class="btn btn-theme" type="submit">Save</button>
                            <?php
if($mode=='E')
{
?>
                            <button class="btn btn-theme04" onClick="ConfirmDelete('Lead', '<?php echo $edit_url.'?mode=D&id='.$txtdealid; ?>');" type="button">Delete</button>
                            <?php
}
?>
                          </div>
                        </div>
                      </form>
                    </div>
                  </div>
                  <!--/OVERVIEW -->
                  <?php
if($mode=='E')
{
?>
                  <div class="content-panel" id="div_view">
                    <div class="row">
                      <div class="col-md-12">
                        <table class="table table-striped table-hover">
                          <tbody>
                            <?php
	if(!empty($txtclientid))
	{		
?>
                            <tr>
                              <td align="right"><strong>Client :</strong></td>
                              <td><?php echo $txtclientname; ?> (phone: <?php echo $txtclient_phone; ?>, mobile: <?php echo $txtclient_mobile; ?>, email: <?php echo $txtclient_email; ?>)
                                <div class="pull-right" align="center"> <a href="#" onClick="SwitchTabs('div_view', 'div_edit'); return false;">edit view</a> </div></td>
                            </tr>
                            <?php
	}
	
?>
                            <tr>
                              <td align="right"><strong>Interested Property :</strong></td>
                              <td><?php echo $PROP_ARR[$txtpropertyid]; ?></td>
                            </tr>
                            <?php

	if(!empty($zone_name))
	{
?>
                            <tr>
                              <td align="right"><strong>Zone :</strong></td>
                              <td><?php echo $zone_name; ?></td>
                            </tr>
                            <?php
	}

	if(!empty($propclass_name_str))
	{
?>
                            <tr>
                              <td align="right"><strong>Type(s) :</strong></td>
                              <td><?php echo substr($propclass_name_str, 2); ?></td>
                            </tr>
                            <?php
	}

	if(!empty($loc_name_str))
	{
?>
                            <tr>
                              <td align="right"><strong>Location(s) :</strong></td>
                              <td><?php echo substr($loc_name_str, 2); ?></td>
                            </tr>
                            <?php
	}
	if($txtdetails!='')
	{
?>
                            <tr>
                              <td align="right"><strong>Details :</strong></td>
                              <td><?php echo $txtdetails; ?></td>
                            </tr>
                            <?php
	}

	if($txtnotes!='')
	{
?>
                            <tr>
                              <td align="right"><strong>Notes :</strong></td>
                              <td><?php echo $txtnotes; ?></td>
                            </tr>
                            <?php
	}
?>
                            <tr>
                              <td align="right"><strong>Last Activity :</strong></td>
                              <td><?php echo FormatDateForIMS($txttlastactivity); ?></td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                  <?php
}
?>
                </div>
                <!--/tab-pane -->
                <?php
if($mode=='E')
{
	$is_lead_dat_widget = true;
	$lead_dat_widget_lead_id = $txtdealid;
?>
                <div id="div_lead_dat_disp" class="tab-pane <?php if($mode=='E') echo 'active'; ?>">
                  <div class="row">
                    <div class="col-md-12">
                      <?php require_once("deal_checklist_disp.php"); ?>
                  </div>
                </div>
              </div>
              <!--/tab-pane -->
              <?php
}
?>
            </div>
          </div>
        </div>
      </div>
      <!-- -->
      </div>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript">
$(document).ready(function(){
	// $.fn.raty.defaults.path = '../lib/images';
//	$.fn.raty.defaults.path = 'assets/js/raty/images';
//	$('.div_score').each(function () {
//		$(this).raty({targetScore : '#txtscore', score: $(this).attr('data-score'), readOnly: true,  space: false});
//	});
	
	// $('.div_score').raty({cancel : true, target : '#txtscore'});
	// $('#cmbleadstatusid').click(function () { $(this).attr('style', ''); });
});

function AddFeedback(btn_obj, property_id)
{
	var lead_id = $('#txtdealid').val();
	
	$.get(ajax_url, {response:'TOGGLE_LEAD_PROPERTY_ASSOC', lead_id:lead_id, property_id:property_id}, function(result) {  
		// alert(result);
	//		alert('divfeedback_'+property_id);
	//		alert(document.getElementById('divfeedback_'+property_id).outerHTML);
		if(result=='1') // just added shift up
		{
			$(btn_obj).addClass('btn-danger').removeClass('btn-success');
			$('#tbody_assoc').append(btn_obj.parentNode.parentNode.parentNode.outerHTML);
		}
		else	// just removed, drop down
		{
			$(btn_obj).addClass('btn-success').removeClass('btn-danger');
			$('#tbody_match').append(btn_obj.parentNode.parentNode.parentNode.outerHTML);
		}	// */
	}).error(function(err) {
		alert('error '+err.responseText);
	});
	
	RemoveRowByObj(btn_obj.parentNode.parentNode.parentNode);
	// alert(document.getElementById('divfeedback_'+property_id).outerHTML);
}
</script>
