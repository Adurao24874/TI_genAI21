<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'List';
if(isset($_GET["mode"])) $mode = $_GET["mode"];
else if(isset($_POST["mode"])) $mode = $_POST["mode"];
else $mode = "A";

if(isset($_GET["id"])) $txtlistid = $_GET["id"];
else if(isset($_POST["txtlistid"])) $txtlistid = $_POST["txtlistid"];
else $txtlistid = "0";

$disp_url = "list_disp.php";
$edit_url = "list_edit.php";

$valid_modes = array("A", "S", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");
if($mode == 'A')
{
	$txtlistid = '0';
	$txttype = (!empty($_GET['type']))? $_GET['type']: 'P';
	$txtname = '';
	$txtdesc = '';
	$txtsqlcond = '';
	$txtdtinit = NOW;
	$txtuid_init = $sess_user_id;
	$txtdtedit = NOW;
	$txtuid_edit = $sess_user_id;
	$rdflag = (!empty($_GET['flag']))? $_GET['flag']: 'S';
	$rdfeat = 'N';
	$rdstatus = 'A';

	if(!isset($LIST_TYPE_ARR[$txttype])) $txttype = 'P';
	if(!isset($LIST_FLAG_ARR[$rdflag])) $rdflag = 'S';
	$form_mode = "I";
}
else if($mode=='S')
{
	$txtlistid = NextID("iListID", "list");
	$txttype = (!empty($_GET['type']))? $_GET['type']: 'P';
	$txtname = 'New List';
	$txtdesc = '';
	$txtsqlcond = '';
	$txtdtinit = NOW;
	$txtuid_init = $sess_user_id;
	$txtdtedit = NOW;
	$txtuid_edit = $sess_user_id;
	$rdflag = 'S';
	$rdfeat = 'N';
	$rdstatus = 'A';

	if(!isset($LIST_TYPE_ARR[$txttype])) $txttype = 'P';
	if(!isset($LIST_FLAG_ARR[$rdflag])) $rdflag = 'S';

	$q = "INSERT INTO list values ($txtlistid, '$txttype', '$txtname', '$txtdesc', '$txtsqlcond', '$txtdtinit', '$txtuid_init', '$txtdtedit', '$txtuid_edit', '$rdflag', '$rdfeat', '$rdstatus')";
	$r = sql_query($q, 'LIST_E.44');
		
	if(isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr[$txttype]))
	{
		$q_str = $q_str2 = '';
		foreach($_SESSION[PROJ_SESSION_ID]->list_cart_arr[$txttype] as $ref_id)
		{
			$q_str .= ", ($txtlistid, '$txttype', $ref_id)";
			
			if(isset($_SESSION[PROJ_SESSION_ID]->list_pics_arr[$txttype][$ref_id]))
			{
				$i = 0;
				foreach($_SESSION[PROJ_SESSION_ID]->list_pics_arr[$txttype][$ref_id] as $pic_id)
					$q_str2 .= ", ($txtlistid, '$txttype', '$ref_id', '$pic_id', ".(++$i).")";
			}
		}
		
		if($q_str!='')
		{
			$q = 'insert into list_dat values '.substr($q_str, 1);
			$r = sql_query($q, 'LIST_E.64');
		}
		
		if($q_str2!='')
		{
			$q = 'insert into list_dat_pics values '.substr($q_str2, 1);
			$r = sql_query($q, 'LIST_E.67');
		}
	}

	unset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P']);
	unset($_SESSION[PROJ_SESSION_ID]->list_pics_arr['P']);
	
	header("location:".$edit_url."?mode=E&id=".$txtlistid);
	exit;
}
else if($mode == 'I')
{

	$txtlistid = NextID("iListID", "list");
	$txtname = db_input($_POST["txtname"]);
	$txttype = db_input($_POST['txttype']);
	$txtdesc = db_input($_POST["txtdesc"]);
	$txtsqlcond = ''; // db_input($_POST['txtsqlcond']);
	$txtdtinit = NOW;
	$txtuid_init = $sess_user_id;
	$txtdtedit = NOW;
	$txtuid_edit = $sess_user_id;
	$rdflag = db_input( $_POST["rdflag"]);
	$rdfeat = db_input( $_POST["rdfeat"]);
	$rdstatus = db_input( $_POST["rdstatus"]);
	
	if($rdflag == 'S') $txtsqlcond = '';
	$err_arr[] = MustString($txtname);
	
	$q = "INSERT INTO list values ($txtlistid, '$txttype', '$txtname', '$txtdesc', '$txtsqlcond', '$txtdtinit', '$txtuid_init', '$txtdtedit', '$txtuid_edit', '$rdflag', '$rdfeat', '$rdstatus')";
	$r = sql_query($q, 'LIST_E.106');
	$_SESSION[PROJ_SESSION_ID]->success_info = "List Details Successfully Inserted";
}
else if($mode == 'E')
{
	$q = "select * from list l JOIN list_dat ld where l.iListID=ld.iListID AND l.iListID=$txtlistid ORDER BY ld.iRank";
	$r = sql_query($q, 'LIST_E.55');
	if(!sql_num_rows($r))
	{
		header("location: $edit_url");
		exit;
	}
	$o = sql_fetch_object($r); 

	$txttype = db_output2($o->cType);
	$txtname = db_output2($o->vName);
	$txtdesc = db_output2($o->vDesc);
	$txtsqlcond = stripslashes($o->vSQLCond);
	$txtdtinit = $o->dtInit;
	$txtuid_init = $o->iUID_init;
	$txtdtedit = $o->dtEdit;
	$txtuid_edit = $o->iUID_edit;
	$rdflag = db_output2($o->cFlag);
	$rdfeat = db_output2($o->cFeat);
	$rdstatus = db_output2($o->cStatus);

	$form_mode = "U";
}
else if($mode == 'U')
{
	// DFA($_POST);
	$txtname = db_input($_POST["txtname"]);
	$txttype = db_input($_POST['txttype']);
	$txtdesc = db_input($_POST["txtdesc"]);
	$txtsqlcond = db_input($_POST['txtsqlcond']);
	$txtdtedit = NOW;
	$txtuid_edit = $sess_user_id;
	$rdflag = db_input( $_POST["rdflag"]);
	$rdfeat = db_input( $_POST["rdfeat"]);
	$rdstatus = db_input( $_POST["rdstatus"]);
	
	if($rdflag == 'S') $txtsqlcond = '';
	$err_arr[] = MustString($txtname);

	$q = "update list set vName='$txtname', vDesc='$txtdesc', vSQLCond='$txtsqlcond', dtEdit='$txtdtedit', iUID_edit=$txtuid_edit, cFlag='$rdflag', cFeat='$rdfeat', cStatus='$rdstatus' where iListID=$txtlistid";

	$r = sql_query($q, 'LIST_E.148');
	$_SESSION[PROJ_SESSION_ID]->success_info = "List Details Successfully Updated";
	
	$txtsqlcond = stripslashes($txtsqlcond);
}
elseif($mode == "D")
{
	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;
	$loc_str = $disp_url;

	// $chk_arr['Property'] = GetXFromYID("select count(*) from property where iListID=$txtlistid");
	$chk_arr = array();
	$chk = array_sum($chk_arr);

	if(!$chk)
	{
		$q = "delete from list_dat_pics where iListID=$txtlistid";
		$r = sql_query($q, 'LIST_E.163');

		$q = "delete from list_dat where iListID=$txtlistid";
		$r = sql_query($q, 'LIST_E.166');

		$q = "delete from list where iListID=$txtlistid";
		$r = sql_query($q, 'LIST_E.118');
		$_SESSION[PROJ_SESSION_ID]->success_info = "List Details Successfully Deleted";
		$loc_str = $edit_url . "?mode=E&id=$txtlistid";	
	}
	else
		$_SESSION[PROJ_SESSION_ID]->alert_info = "List Details Could Not Be Deleted Because of Existing ".(CHK_ARR2Str($chk_arr))." Dependencies";

	$loc_str = $disp_url; //($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$txtlistid";	
	header("location:" . $loc_str);
	exit;
}

if($mode == "I" || $mode == "U")
{
	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;

	$q = "delete from list_dat_pics where iListID=$txtlistid";
	$r = sql_query($q, 'LIST_E.190');

	$q = "delete from list_dat where iListID=$txtlistid";
	$r = sql_query($q, 'LIST_E.193');

	$q = "delete from list_param_assoc where iListID=$txtlistid";
	$r = sql_query($q, 'LIST_E.199');

	//echo $txtsqlcond;
	$dat_arr = array();
	if($rdflag=='S' && isset($_POST['chkdat'])) $dat_arr = $_POST['chkdat'];
	else if($rdflag=='D' && $txtsqlcond!='')	$dat_arr = ListResults($txttype, stripslashes($txtsqlcond));

	if(count($dat_arr))
	{
		$q_str = '';
		
		foreach($dat_arr as $d)
		{
			$ref_id = ($rdflag=='S')? $d: (($txttype=='L')? $d->iLeadID: $d->iPropertyID);
			
			$q_str .= ", ($txtlistid, '$txttype', $ref_id)";
		}
		
		if($q_str!='')
		{
			$q = "insert into list_dat values ".substr($q_str, 1);
			$r = sql_query($q, 'LIST_E.211');
		}
	}

	if(isset($_POST['chkparam']))
	{
		$q_str = '';
		
		foreach($_POST['chkparam'] as $ref_id)
			$q_str .= ", ($txtlistid, $ref_id)";

		if($q_str!='')
		{
			$q = "insert into list_param_assoc values ".substr($q_str, 1);
			$r = sql_query($q, 'LIST_E.225');
		}
	}

 	header("location:".$edit_url."?mode=E&id=$txtlistid");
	exit;
}

if($txttype=='L')
{
	$LEAD_SOURCE_ARR = GetLeadSourceDetails();
	$LEAD_STATUS_ARR = GetLeadStatusDetails();
	$STAFF_ARR = GetStaffDetails();
}

$id_arr = GetXArrFromYID("select iRefID from list_dat where iListID=$txtlistid and cType='$txttype' ORDER BY iRank");
//DFA($id_arr);
//  exit;
$id_str = count($id_arr)? implode(', ', $id_arr): '0';

$list_cond = ($txttype=='L')? ' iLeadID in ('.$id_str.')': ' p.iPropertyID in ('.$id_str.')';
// echo $list_cond;
// exit;
$dat_arr = ListResults($txttype, $list_cond);
$dat_len = count($dat_arr);
$dat_ids = $dat_pic_id_arr = array();

if($dat_len)
{
	$q = "select iRefID, iPicID from list_dat_pics where iListID=$txtlistid and cType='$txttype'";
	$r = sql_query($q, 'LIST_E.193');
	while(list($ref_id, $pic_id) = sql_fetch_row($r))
		$dat_pic_id_arr[$ref_id][$pic_id] = $pic_id;
}

$PAGE_TITLE = $LIST_TYPE_ARR[$txttype] . ' ' . $PAGE_TITLE;
?>
<?php include_once("load.header.php"); ?>
      <link href="./assets/js/query-builder/query-builder.default.min.css" rel="stylesheet">
      <h3><i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?>
        <div class="pull-right">
          <?php
if($txttype=='P')
{
?>
          <a href="list_pdf.php?id=<?php echo $txtlistid; ?>" target="_blank">
          <button class="btn btn-success btn-sm"> <i class="fa fa-print"></i> Generate PDF </button>
          </a>
          <?php
}
else if($txttype=='L')
{

?>
          <a href="list_csv.php?id=<?php echo $txtlistid; ?>" target="_blank">
          <button class="btn btn-success btn-sm"> <i class="fa fa-print"></i> Export CSV </button>
          </a> <a href="mail_edit.php?mode=L&list_id=<?php echo $txtlistid; ?>" target="_blank">
          <button class="btn btn-success btn-sm"> <i class="fa fa-print"></i> Email</button>
          </a>
          <?php
}
?>
        </div>
		
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-lg-12">
          <!-- h4><i class="fa fa-angle-right"></i> Advanced Form Validations</h4 -->
          <div class="form-panel">
            <div class="form">
              <form name="frm_list" id="frm_list" class="cmxform form-horizontal style-form" enctype="multipart/form-data" action="<?php echo $edit_url; ?>" method="post">
                <!--  onSubmit="return Validate(this);" -->
                <input type="hidden" name="add_mode" value="N" />
                <input type="hidden" name="mode" value="<?php echo $form_mode; ?>" />
                <input type="hidden" name="txtlistid" id="txtlistid" value="<?php echo $txtlistid; ?>" />
                <input type="hidden" name="txttype" id="txttype" value="<?php echo $txttype; ?>" />
                <div class="form-group">
                  <label for="txtname" class="control-label col-lg-1 lbl_txt">Name :</label>
                  <div class="col-lg-7">
                    <input type="text" name="txtname" class="form-control" id="txtname" value="<?php echo $txtname; ?>" required />
                  </div>
                  <label for="rdfeat_y" class="control-label col-lg-1 lbl_txt">Featured :</label>
                  <div class="col-lg-3"> <?php echo FillRadios($rdfeat, 'rdfeat', $YN_ARR); ?> </div>
                </div>
                <div class="form-group">
                  <label for="txtdesc" class="control-label col-lg-1 lbl_txt">Details :</label>
                  <div class="col-lg-7">
                    <input type="text" name="txtdesc" class="form-control" id="txtdesc" value="<?php echo $txtdesc; ?>" />
                  </div>
                  <label for="rdflag_s" class="control-label col-lg-1 lbl_txt">Type :</label>
                  <div class="col-lg-3"> <?php echo FillRadios($rdflag, 'rdflag', $LIST_FLAG_ARR); ?> </div>
                </div>
                <div class="form-group">
                  <label for="rdstatus_a" class="control-label col-lg-1 lbl_txt">Status :</label>
                  <div class="col-lg-5"> <?php echo FillRadios($rdstatus, 'rdstatus', $STATUS_ARR, '', 'B'); ?> </div>
                  <div class="col-lg-3"><strong>Created By:</strong> <?php echo $USER_ARR[$txtuid_init]['text'] . ' ('.FormatDateForIMS($txtdtinit).')'; ?></div>
                  <div class="col-lg-3"><strong>Edited By:</strong> <?php echo $USER_ARR[$txtuid_edit]['text'] . ' ('.FormatDateForIMS($txtdtedit).')'; ?></div>
                </div>
                <?php
if($form_mode=='U')
{
?>
                <div class="form-group" <?php if($txttype=='L') echo 'style="display:none;"'; ?>>
                  <label for="txtname" class="control-label col-lg-1 lbl_txt">Display Fields :</label>
                  <div class="col-lg-11">
                    <?php 
				  $param_arr = GetXArrFromYID("select iParamID, vName from gen_param where cType='$txttype' and cStatus='A' order by iRank, vName", '3');
				  //DFA($param_arr);
				  $list_param_arr = GetXArrFromYID("select iParamID from list_param_assoc where iListID=$txtlistid");
				  //DFA($list_param_arr);
				  echo FillCheckboxList($list_param_arr, 'chkparam[]', $param_arr); ?>
                  </div>
                </div>
                <?php
}
?>
                <div class="form-group" style="display:none;">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <?php
if($form_mode=='U')
{
?>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('List', '<?php echo $edit_url.'?mode=D&id='.$txtlistid; ?>');" type="button">Delete</button>
                    <?php
}
?>
                  </div>
                </div>
                <!-- -->
                <?php
if($form_mode=='U')
{
?>
                <div class="form-group">
                  <?php
	if($rdflag=='S') // show only for STATIC LISTS
	{
?>
                  <div class="col-lg-12">
                    <table border="0" class="table table-striped table-hover" id="sortableTable">
                      <thead>
                        <tr>
                          <?php
		if($txttype=='L')
		{
?>
                          <th width="3%">#</th>
                          <th width="8%">Date</th>
                          <th>Lead Details</th>
                          <th width="8%">Last Activity</th>
                          <th width="8%">Stage</th>
                          <?php
		}
		else
		{
?>
                          <th><?php echo $dat_len; ?> Records</th>
                          <?php
		}
?>
                        </tr>
                      </thead>
                      <tbody id="tbody_main">
                        <?php
						// DFA($dat_arr);
						// exit;
						
						
		foreach($dat_arr as $i=>$o)
		{
			$dat_ids = '0';
			if($txttype=='P')
			{
				echo BuildPropertyRow(($i+1), $o, 'list_rmv');
				$dat_ids .= ','.$o->iPropertyID;
			}
			else if($txttype=='L')
			{
				echo BuildLeadRow(($i+1), $o, 'list_rmv');
				$dat_ids .= ','.$o->iLeadID;
			}
		}
?>
                      </tbody>
                    </table>
                  </div>
                  <?php
	} // if($rdflag=='S')
?>
                  <div class="col-lg-12">
                    <input type="hidden" name="txtsqlcond" id="txtsqlcond" class="form-control" value="<?php echo $txtsqlcond; ?>" />
                    <div id="builder-import_export"></div>
                    <!-- span class="btn btn-primary parse-sqlx" data-target="import_export" data-stmt="false">SQL</span>
					<span id="btn-set-sql" class="btn btn-primary parse-sqlx" data-target="import_export" data-stmt="false">GET</span -->
                    <span id="btn-search-sql" class="btn btn-primary" data-stmt="false">SEARCH</span> </div>
                  <div class="col-lg-12">
                    <table class="table table-striped table-hover">
                      <thead>
                        <tr>
                          <?php
		if($txttype=='L')
		{
?>
                          <th width="3%">#</th>
                          <th width="8%">Date</th>
                          <th>Additional Lead Details</th>
                          <th width="8%">Last Activity</th>
                          <th width="8%">Stage</th>
                          <?php
		}
		else
		{
?>
                          <th>Additional Search</th>
                          <?php
		}
?>
                        </tr>
                      </thead>
                      <tbody id="tbody_search">
                        <?php
?>
                      </tbody>
                    </table>
                  </div>
                </div>
                <?php
} // if($form_mode=='U')
?>
                <!-- -->
                <div class="form-group">
                  <div class="col-lg-2">
                    <button class="btn btn-theme01" type="button" onClick="GoToPage('<?php echo $disp_url; ?>?srch_mode=MEMORY');">Back</button>
                  </div>
                  <div class="col-lg-10">
                    <button class="btn btn-theme" type="submit">Save</button>
                    <?php
if($form_mode=='U')
{
?>
                    <button class="btn btn-theme04" onClick="ConfirmDelete('List', '<?php echo $edit_url.'?mode=D&id='.$txtlistid; ?>');" type="button">Delete</button>
                    <?php
}
?>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <!-- /form-panel -->
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
<?php
?>
<link href="./assets/js/query-builder/query-builder.default.min.css" rel="stylesheet">
<script src="./assets/js/query-builder/sql-parser.js"></script>
<script src="./assets/js/query-builder/query-builder.standalone.min.js"></script>
<script>
$(document).ready(function () {
  const $sortableBody = $('#tbody_main');

  if ($sortableBody.length) {
    $sortableBody.find('tr').each(function () {
      const $row = $(this);

      // Try to find the property ID from the edit link
      let id = null;
      const link = $row.find('a[href*="property_edit.php?mode=E&id="]').attr('href');
      if (link) {
        const match = link.match(/id=(\d+)/);
        if (match) {
          id = match[1];
        }
      }

      // Inject hidden input if not already present
	if (id && $row.find('input[name="txtrankid[]"]').length === 0) {
	  $row.prepend(`<td style="display:none;"><input type="hidden" name="txtrankid[]" value="${id}" data-rank="${$row.index()+1}"></td>`);
	}
    });

    // Enable sorting
    $sortableBody.sortable({
      opacity: 0.6,
      cursor: 'move',
      update: function () {
        let id_str = '';
        $('input[name="txtrankid[]"]').each(function () {
          id_str += $(this).val() + ',';
        });
        id_str = id_str.replace(/,$/, '');

        $.get("includes/ajax.inc.php", {
          response: "STATIC_PLIST_SORT",
          mode: 'STATIC_PLIST',
          id_str: id_str
        }, function (res) {
           console.log('Sorted order saved:', res);
        });
      }
    });
  }
});
</script>

<script type="text/javascript">

	
var sql_import_export = "<?php echo $txtsqlcond; ?>";
// var sql_import_export = "cCode LIKE('%100%') AND iPropClassID = '2' AND ( iLocID = '2' OR iLocID = '1' ) ";

$('#builder-import_export').queryBuilder({ filters: <?php echo GetSysParamsJSON($txttype); ?> });

if($('#txtsqlcond').val()!='')
  var result = $('#builder-import_export').queryBuilder('setRulesFromSQL', sql_import_export);


$('#btn-set-sql').on('click', function() {
  $('#builder-import_export').queryBuilder('setRulesFromSQL', sql_import_export);
});

$('.parse-sqlx').on('click', function() {
  var target = $(this).data('target');
  var result = $('#builder-'+target).queryBuilder('getSQL', $(this).data('stmt'));
  
  if (result.sql.length) {
  $('#txtsqlcond').val(result.sql + (result.params ? JSON.stringify(result.params, null, 2) : ''));
  
    bootbox.alert({
      title: $(this).text(),
      message: '<pre class="code-popup">' + result.sql + (result.params ? '\n\n' + JSON.stringify(result.params, null, 2) : '') + '</pre>'
    });
  }
});

$('#btn-search-sql').click(function () {
	var result = $('#builder-import_export').queryBuilder('getSQL', false);	
	
	if (result.sql.length)
		$('#txtsqlcond').val(result.sql + (result.params ? JSON.stringify(result.params, null, 2) : ''));	// */
	
	var list_id = $('#txtlistid').val();
	var list_cond = $('#txtsqlcond').val();
	
	var dat_str = '0';
	$('.opt_chk:checked').each(function() {
		dat_str += ','+$(this).val();
	});
	
	$.get(ajax_url, {response:'LIST_SEARCH', list_id:list_id, list_cond:list_cond, dat_ids:dat_str}, function(result) {  
		 $('#tbody_search').html(result);
	}).error(function(err) {
		alert('error '+err.responseText);
	});	// */
});

$(function() {
	$('.show_tab').click(function () {		
		var this_obj = $(this);
		
		$('.tab_active').each(function (index) {
			$(this).removeClass('tab_active');
			$('#'+$(this).attr('id')+'_text').hide();
		});
	
		this_obj.addClass('tab_active');
		$('#'+this_obj.attr('id')+'_text').show();
	});
});
</script>
<?php
function GetSysParamsJSON($type='P')
{
	$arr = array();
	
	$q = "select vField, vName, cDataType, vRange from sys_search_params where cType='$type' and cStatus='A' order by iRank, vName, iSysParamID";
	$r = sql_query($q, 'LIST_E.516');
	while(list($x_field, $x_name, $x_datatype, $x_range) = sql_fetch_row($r))
	{
		$range_arr = array('NA');
		
		if(!empty($x_range))
		{
			if(!isset(${$x_range}))
				global ${$x_range};
			
			if(is_array(${$x_range}))
			{
				foreach(${$x_range} as $key=>$val)
					$range_arr[$key] = (is_array($val))? $val['text']: $val;
			}
			else
			{
				echo $x_range;
				DFA(${$x_range});
				exit;
			}
//				$range_arr[$key] = (isset($val['text']))? $val['text']: $val;
		}

		if($x_datatype=='D')
			$arr[] = array('id'=>$x_field, 'label'=>$x_name, 'type'=>'date');  
		else if($x_datatype=='I')
			$arr[] = array('id'=>$x_field, 'label'=>$x_name, 'type'=>'double', 'validation'=>array('min'=>0, 'step'=>1), 'operators'=>array('less_or_equal', 'equal', 'greater_or_equal'));
		else if($x_datatype=='R' && count($range_arr))
			$arr[] = array('id'=>$x_field, 'label'=>$x_name, 'type'=>'string', 'input'=>'select', 'values'=>$range_arr, 'operators'=>array('equal'));
		else // datatype=='C'
			$arr[] = array('id'=>$x_field, 'label'=>$x_name, 'type'=>'string', 'operators'=>array('contains', 'equal', 'begins_with'));
	}
	/* equal, not_equal, in, not_in, less, less_or_equal, greater, greater_or_equal, etween, begins_with, not_begins_with, contains, not_contains, ends_with, not_ends_with, is_empty, is_not_empty, is_null, is_not_null */
	
	return json_encode($arr);
}

?>
