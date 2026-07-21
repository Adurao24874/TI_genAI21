<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Property Pictures';
$MEMORY_TAG = 'property_pics';

// triggers widget-mode
if(!empty($_GET['is_property_pics_widget'])) $is_property_pics_widget = $_GET['is_property_pics_widget'];
if(empty($is_property_pics_widget)) $is_property_pics_widget = false;

JustID($property_pics_widget_property_id);		

if(!$is_property_pics_widget)
{
	$disp_url = "property_pics_disp.php";
	$edit_url = "property_pics_edit.php";
	/////////////////////////////////////////////////////////
	$execute_query = $is_query = false;
	$txtkeyword = '';
	$cmbstatus = '';
	$record_count=0;
	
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
	
	if(!empty($txtkeyword))
	{
		$execute_query = true;
		$cond .= " and (vName like '%$txtkeyword%') ";
		$criteria .= ", Keyword: '$txtkeyword'" ;
	}
	
	if(!empty($cmbstatus))
	{
		$execute_query = true;
		$cond .= " and cStatus = '$cmbstatus' ";
		$criteria .= ', Status: '.$STATUS_ARR[$cmbstatus];
	}
	
	if($execute_query)
	{
		$criteria = substr($criteria, 1);
		if($is_query)$srch_style = 'display:none;';
	}
	else
		$criteria = 'Search Filters:';
}
else
{
	if(!empty($_GET['property_pics_widget_property_id']))	$property_pics_widget_property_id = $_GET['property_pics_widget_property_id'];
	if(empty($property_pics_widget_property_id)) $property_pics_widget_property_id = 0;
	JustID($property_pics_widget_property_id);

	$cond = ' and iPropertyID='.$property_pics_widget_property_id;
}

$q = "select * from property_pics where 1 $cond order by iPropertyID, iRank, vName";
$r = sql_query($q, 'SRV_D.60');
$record_count = sql_num_rows($r);

if(!$is_property_pics_widget)
{
	$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>
        <div class="pull-right"> <a href="<?php echo $edit_url; ?>" title="Add New Record">
          <button class="btn btn-success btn-xs"> <i class="fa fa-plus"></i></button>
          </a> </div>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="col-md-12">
          <div class="content-panel">
            <?php
}
?>
            <table id="tblshowcase_pics" class="table table-striped table-hover">
              <thead>
                <tr>
                  <th width="1%">#</th>
                  <th><?php echo $record_count; ?> Records <a href="property_pics_add.php?property_id=<?php echo $txtpropertyid; ?>&is_popup=1" class="btn btn-xs btn-success" title="Add New Pictures" name="quick_popup" iframe_width="80%" iframe_height="80%"><i class="fa fa-plus"></i> </a></th>
                  <th width="5%">Status</th>
                </tr>
              </thead>
			  <tbody>
				<?php	
if($record_count)
{
	for($i=1; $o = sql_fetch_object($r); $i++)
	{
		$x_id = db_output($o->iPPicID);
		$x_name = db_output($o->vName);
		$x_pic = db_output($o->vPic);
		$x_stat = db_output($o->cStatus);
		
		$src = '';
		if (!empty($x_pic) && StoreFileExist('PROPERTY_PIC', $x_pic)) {
			list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $x_pic);
			$src = $FilePath;
		}

		if($x_name=='') $x_name = '- undefined -';
		$x_stat_str = GetStatusImageString('PROPERTY_PICS', $x_stat, $x_id);		
		$x_name_str ='<a href="property_pics_edit.php?mode=E&id='.$x_id.'">'.$x_name.'</a>';
?>
				<tr>
				  <td align="right"><?php echo $i; ?>.
					<input type="hidden" name="txtrankid[]" value="<?php echo $x_id; ?>"></td>
				  <td>
					<?php if($src): ?>
					  <img src="<?php echo htmlspecialchars($src); ?>" alt="<?php echo htmlspecialchars($x_name); ?>" style="width:60px; height:60px; object-fit:cover; border:1px solid #ccc; margin-right:10px; vertical-align:middle;">
					<?php endif; ?>
					<?php echo $x_name_str; ?>
				  </td>
				  <td align="center" id="status_<?php echo $x_id; ?>"><?php echo $x_stat_str; ?></td>
				</tr>
				<?php
	}
}

?>
			  </tbody>
            </table>
            <?php
if(!$is_property_pics_widget)
{
?>
          </div>
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
<?php
}
?>
