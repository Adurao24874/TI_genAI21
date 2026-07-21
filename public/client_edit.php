<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Contact';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtclientid = $_GET["id"];
else if(isset($_POST["txtclientid"])) $txtclientid = $_POST["txtclientid"];
else $mode = "A";

$disp_url = "client_disp.php";
$edit_url = "client_edit.php";

$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtclientid = '0';
	$txtname = 'New';
	$txtcode = GetUniqueCode($txtclientid, $txtname, 'iClientID', 'cCode', 'client');
	$txtalias = '';
	$txtaddress = '';
	$txtlocation = '';
	$txtpincode = '';
	$txtlandline = '';
	$txtmobile = '';
	$txtemail = ''; 
	$txtleadsourceid = '0';
	$txtnotes = '';
	$txtdregister = TODAY2; 
	$rdflag = 'B';
	$rdstatus = 'A';

	$form_mode = "I";
	$code_flag = '0';
}
else if($mode == 'I')
{
	$txtclientid = NextID("iClientID", "client");
	$txtalias = db_input($_POST["txtalias"]);
	$txtname = db_input($_POST["txtname"]);
	$txtaddress = db_input($_POST["txtaddress"]);
	$txtlocation = db_input($_POST["txtlocation"]);
	$txtpincode = db_input($_POST["txtpincode"]);
	$txtlandline = db_input($_POST["txtlandline"]);
	$txtmobile = db_input($_POST["txtmobile"]);
	$txtemail = db_input($_POST["txtemail"]); 
	$txtleadsourceid = db_input($_POST["txtleadsourceid"]); 
	$txtnotes = db_input($_POST["txtnotes"]);
	$txtdregister = ConvertFromDMYToYMD(db_input($_POST["txtdregister"])); 
	$txtdregister = (!empty($txtdregister) ? "'$txtdregister'" : 'NULL');
	$rdflag = db_input( $_POST["rdflag"]);
	$rdstatus = db_input( $_POST["rdstatus"]);
	
	$txtcode = GetUniqueCode($txtclientid, $txtname, 'iClientID', 'cCode', 'client');
	$chk_alias = IsUniqueEntry('iClientID', $txtclientid, 'vAlias', $txtalias, 'client');
	if(!$chk_alias) $txtalias = '';
	
	$q = "insert into client values($txtclientid, '$txtcode', '$txtalias', '$txtname', '$txtaddress', '$txtlocation', '$txtpincode', '$txtlandline' ,'$txtmobile', '$txtemail', $txtleadsourceid, '$txtnotes', $txtdregister, '$rdflag', '$rdstatus')";
	$r = sql_query($q, 'CL_E.63');
	
	LogThis(0, $txtclientid, 'C', 'New Contact Listed! '.$txtname.', '.$txtlocation);
	$_SESSION[PROJ_SESSION_ID]->success_info = "Contact Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from client where iClientID=$txtclientid";
	$r = sql_query($q, 'CL_E.64');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url?is_popup=$is_popup");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txtname = $o->vName;
	$txtcode = $o->cCode;
	$txtalias = $o->vAlias;
	$txtaddress = $o->vAddress;
	$txtlocation = $o->vLocation;
	$txtpincode = $o->vPINCode;
	$txtlandline = $o->vLandline;
	$txtmobile = $o->vMobile;
	$txtemail = $o->vEmail; 
	$txtleadsourceid = $o->iLSID; 
	$txtnotes = $o->vNote;
	$txtdregister = ConvertFromYMDToDMY($o->dReg); 
	$rdflag = $o->cFlag;
	$rdstatus = $o->cStatus;

	$form_mode = "U";
	$code_flag = '1';
}
else if($mode == 'U')
{
	$txtname = db_input($_POST["txtname"]);
	$txtalias = db_input($_POST["txtalias"]);
	$txtaddress = db_input($_POST["txtaddress"]);
	$txtlocation = db_input($_POST["txtlocation"]);
	$txtpincode = db_input($_POST["txtpincode"]);
	$txtlandline = db_input($_POST["txtlandline"]);
	$txtmobile = db_input($_POST["txtmobile"]);
	$txtemail = db_input($_POST["txtemail"]); 
	$txtleadsourceid = db_input($_POST["txtleadsourceid"]); 
	$txtnotes = db_input($_POST["txtnotes"]);
	$txtdregister = ConvertFromDMYToYMD(db_input($_POST["txtdregister"])); 
	$txtdregister = (!empty($txtdregister) ? "'$txtdregister'" : 'NULL');
	$rdflag = db_input( $_POST["rdflag"]);
	$rdstatus = db_input( $_POST["rdstatus"]);

	$txtname_old = $txtlandline_old = $txtmobile_old = $txtemail_old = '';
	$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$txtclientid";
	$r = sql_query($q, 'CL_E.112');
	if(sql_num_rows($r))
		list($txtname_old, $txtlandline_old, $txtmobile_old, $txtemail_old) = sql_fetch_row($r);

	$q_str = (!IsSameCode4Name($txtname, $txtname_old, 1))? ", cCode='".GetUniqueCode($txtclientid, $txtname, 'iClientID', 'cCode', 'client')."'": '';
	 	
	$q = "update client set vName='$txtname', vAlias='$txtalias', vAddress='$txtaddress', vLocation='$txtlocation', vPINCode='$txtpincode', vLandline='$txtlandline', vMobile='$txtmobile', vEmail='$txtemail', iLSID=$txtleadsourceid, vNote='$txtnotes', dReg=$txtdregister, cFlag='$rdflag', cStatus='$rdstatus' $q_str where iClientID=$txtclientid";
	$r = sql_query($q, 'CL_E.115');
	
	if(trim($txtname_old) != trim($txtname))
		LogThis(0, $txtclientid, 'C', $txtname_old.' is now '.$txtname);
	
	if(trim($txtlandline_old) != trim($txtlandline))
		LogThis(0, $txtclientid, 'C', $txtname.'\'s landline no changed '.$txtlandline_old.' to '.$txtlandline);
	
	if(trim($txtmobile_old) != trim($txtmobile))
		LogThis(0, $txtclientid, 'C', $txtname.'\'s landline no changed '.$txtmobile_old.' to '.$txtmobile);
	
	if(trim($txtemail_old) != trim($txtemail))
		LogThis(0, $txtclientid, 'C', $txtname.'\'s email changed '.$txtemail_old.' to '.$txtemail);

	$_SESSION[PROJ_SESSION_ID]->success_info = "Contact Details Successfully Updated";
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;
	
//	$chk_arr['Invoice'] = GetXFromYID("select count(*) from invoice where iClientID=$txtclientid");
	$chk_arr['Lead'] = GetXFromYID("select count(*) from leads where iClientID=$txtclientid");
//	$chk_arr['Order'] = GetXFromYID("select count(*) from orders where iClientID=$txtclientid");
//	$chk_arr['Quote'] = GetXFromYID("select count(*) from quote where iClientID=$txtclientid");
	
//	$account_id = GetAccountID($txtclientid, 'CLI');
//	if($account_id)
//		$chk_arr['Accounts'] = GetXFromYID("select count(*) from acct_trans where iAccountID=$account_id");

	if(!array_sum($chk_arr))
	{
//		$q = "delete from acct_accounts where iRefID='$txtclientid' and cRefType='CLI'";
//		$r = sql_query($q, 'CL_E.147');

		$q = "delete from client where iClientID=$txtclientid";
		$r = sql_query($q, 'CL_E.142');

		$_SESSION[PROJ_SESSION_ID]->success_info = "Contact Details Successfully Deleted";
		
		if($is_popup)
		{
			require_once("load.quickjs.php");
?>
<script type="text/javascript">F5(true);</script>
<?php
			exit;
		}

		$loc_str = $edit_url . "?mode=E&id=$txtclientid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "Contact Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtclientid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;

	if($is_popup)
	{
		require_once("load.quickjs.php");
?>
<script type="text/javascript">F5(true);</script>
<?php
		exit;
	}
	
	if($add=="Y") $loc_str = $edit_url;
	else if($mode=="I") $loc_str = $disp_url;
	$loc_str = $edit_url."?mode=E&id=$txtclientid";

	header("location:" . $loc_str);
	exit;
}
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> <a href="lead_edit.php?client_id=<?php echo $txtclientid; ?>" title="New Lead">
          <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i> New Lead</button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-6">
          <div class="form-panel">
            <div class="form">
              <form name="frm_client" id="frm_client" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post" onSubmit="return Validate(this);">
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txtclientid" value="<?php echo $txtclientid; ?>" />
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-2 lbl_txt">Name :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
                  </div>
                </div>
                <div class="form-group" style="display:none;">
                  <label for="txtalias" class="col-lg-2 control-label lbl_txt">Alias :</label>
                  <div class="col-lg-4">
                    <input type="text" name="txtalias" class="form-control" id="txtalias" value="<?php echo $txtalias; ?>" />
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtaddress" class="col-lg-2 control-label lbl_txt">Address :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtaddress" class="form-control" id="txtaddress" value="<?php echo $txtaddress; ?>" />
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtlocation" class="col-lg-2 control-label lbl_txt">Location :</label>
                  <div class="col-lg-10">
                    <input type="text" name="txtlocation" id="txtlocation" class="form-control" value="<?php echo $txtlocation; ?>" />
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtpincode" class="col-lg-2 control-label lbl_txt">Pin Code :</label>
                  <div class="col-lg-4">
                    <input type="text" name="txtpincode" class="form-control" id="txtpincode" value="<?php echo $txtpincode; ?>" />
                  </div>
                  <label for="txtlandline" class="col-lg-2 control-label lbl_txt">Phone :</label>
                  <div class="col-lg-4">
                    <input type="tel" name="txtlandline" id="txtlandline" class="form-control" value="<?php echo $txtlandline; ?>" />
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtmobile" class="col-lg-2 control-label lbl_txt">Mobile :</label>
                  <div class="col-lg-4">
                    <input type="tel" name="txtmobile" id="txtmobile" class="form-control" value="<?php echo $txtmobile; ?>"  />
                  </div>
                  <label for="txtemail" class="col-lg-2 control-label lbl_txt">Email :</label>
                  <div class="col-lg-4">
                    <input type="email" name="txtemail" id="txtemail" class="form-control" value="<?php echo $txtemail; ?>" />
                  </div>
                </div>
                <div class="form-group">
                  <label for="cmblocid" class="col-lg-2 control-label lbl_txt">Reference :</label>
                  <div class="col-lg-4"><?php echo FillData($txtleadsourceid, 'txtleadsourceid', 'COMBO2', 'Y', 'iLeadSourceID, vName', 'gen_leadsource', 'N', 'iRank, vName'); ?></div>
                  <label for="txtdregister" class="col-lg-2 control-label lbl_txt">Reg. Dt :</label>
                  <div class="col-lg-4">
                    <div class="input-group">
                      <input id="txtdregister" class="datepicker form-control"  value="<?php echo $txtdregister; ?>" name="txtdregister" type="text" placeholder="dd-mm-yyyy" data-date-viewmode="days" data-date-format="dd-mm-yyyy" data-date="01-01-2014"  />
                      <div class="input-group-btn">
                        <button type="button" class="btn btn-theme04 datepickerclr" opt_for="txtdregister"><i class="fa fa-remove"></i></button>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="form-group">
                  <label for="txtnotes" class="col-lg-2 control-label lbl_txt">Remarks :</label>
                  <div class="col-lg-10">
                    <textarea name="txtnotes" id="txtnotes" class="form-control"><?php echo $txtnotes; ?></textarea>
                  </div>
                </div>
                <div class="form-group">
                  <label for="rdstatus_a" class="control-label col-lg-2 lbl_txt">Status :</label>
                  <div class="col-lg-4"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
                  <label for="rdstatus_a" class="control-label col-lg-2 lbl_txt">Type :</label>
                  <div class="col-lg-4"> <?php echo FillRadios($rdflag, 'rdflag', $CLIENT_TYPE_ARR, '', 'B'); ?> </div>
                </div>
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('Client', '<?php echo $edit_url.'?mode=D&id='.$txtclientid; ?>');" type="button">Delete</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <?php
if($mode=='E')
{
}
?>
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript">
$('#txtname').select();
</script>