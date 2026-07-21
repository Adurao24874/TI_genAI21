<?php
require_once('./includes/common.php');
require_once('./includes/thumbnail.php');

$PAGE_TITLE = 'Pictures';

if(!empty($_GET['property_id'])) $txtpropertyid = $_GET['property_id'];
else if(!empty($_POST['txtpropertyid'])) $txtpropertyid = $_POST['txtpropertyid'];
else $txtpropertyid = 0;

if(!empty($_GET['mode'])) $mode = $_GET['mode'];
else if(!empty($_POST['mode'])) $mode = $_POST['mode'];
else $mode = 'A';

JustID($txtpropertyid);

// $this_property_upload = PROPERTY_UPLOAD.$txtpropertyid;
// $dir_upload = $this_property_upload.'/pics/';
// $dir_path = PROPERTY_PATH.$txtpropertyid.'/pics/';

if(!isset($mode)) $mode = 'A';
$valid_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_modes, "A");

// if(!is_dir($this_property_upload))
// 	mkdir($this_property_upload, 0755);

// if(!is_dir($dir_upload))
// 	mkdir($dir_upload, 0755);

if($mode == 'A')
{
	$pic_arr = array();
 	$q = "select iPPicID, vPic from property_pics where iPropertyID=$txtpropertyid order by iPPicID";
	$r = sql_query($q,'PPIC_A.52');
	// while(list($x_id, $x_file) = sql_fetch_row($r))
	// 		$pic_arr[] = array('name'=>$x_file, 'size'=>filesize($dir_upload.$x_file), 'ref'=>'PPIC~'.$x_id);
}
else if($mode == 'I')
{
	$err_arr[] = MustID($txtpropertyid);

	if(!array_sum($err_arr))
	{
		$now = NOW;

		if (!empty($_FILES)) {     
			$tempFile = $_FILES['file']['tmp_name'];
			$txtname = $_FILES['file']['name'];
			$file_name = NormalizeFilename($txtpropertyid.'_'.$txtname);
			$tmp_name = 'tmp_'.$file_name;
			$size = $_FILES['file']['size'];
			$extension = substr($file_name, strrpos($file_name, '.') + 1);
			
			//$pic_name = $txtpropertyid . '_PROPERTY' . NOW3 . '.' . $extension;

			$txtid = NextID('iPPicID','property_pics');
		
			$pic_name = $txtid . '_PROPERTY_' . $txtpropertyid . '.' . $extension;

			StoreFileUpload('PROPERTY_PIC', $pic_name, $_FILES["file"]["tmp_name"]);
			$q = "insert into property_pics(iPPicID,iPropertyID, vName,vPic,cWebsiteDisplay, iRank, isFeatured,cStatus) values ($txtid, $txtpropertyid, '$txtname', '$pic_name', 'N','$txtid','N', 'A')";
		
			$r = sql_query($q, 'PPIC_A.40');
		}
		
		$q = "select iPPicID from property_pics where iPropertyID=$txtpropertyid order by iRank";
		$r = sql_query($q, 'PPIC_A.62');
		for($i=1; list($x_id) = sql_fetch_row($r); $i++)
		{
			$q1 = "update property_pics set iRank=$i where iPPicID=$x_id";
			$r1 = sql_query($q1, 'PPIC_A.66');
		}
		
		$_SESSION[PROJ_SESSION_ID]->success_info = "Property Picture(s) Successfully Inserted";
	}
	else
	{
		$_SESSION[PROJ_SESSION_ID]->error_info = "Property Details Missing";
	}
}
?>
<?php include_once("load.header.php"); ?>
<?php include_once("load.header.php"); ?>
      <link href="assets/js/dropzone/css/dropzone.css" rel="stylesheet" />
      <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.': "'.GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid").'"'; ?> </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="white-panel">
          <div class="panel-body">
            <form action="property_pics_add.php" class="dropzone" id="my-dropzone">
              <input type="hidden" name="txtpropertyid" value="<?php echo $txtpropertyid; ?>" />
              <input type="hidden" name="mode" id="mode" value="I" />
            </form>
          </div>
        </div>
      </div>
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript" src="assets/js/dropzone/dropzone.js"></script>
<script type="text/javascript">
Dropzone.options.myDropzone = {
    init: function() {
        thisDropzone = this;
		//var data = <?php //echo json_encode($pic_arr); ?>;
		$.each(data, function(key,value){
			var mockFile = { name: value.name, size: value.size, fid: value.ref};
			thisDropzone.options.addedfile.call(thisDropzone, mockFile);
			//thisDropzone.options.thumbnail.call(thisDropzone, mockFile, "<?php //echo $dir_path; ?>"+value.name);
		});		
    }
};
</script>
