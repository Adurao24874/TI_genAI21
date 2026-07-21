<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Documents';

if(!empty($_GET['property_id'])) $txtpropertyid = $_GET['property_id'];
else if(!empty($_POST['txtpropertyid'])) $txtpropertyid = $_POST['txtpropertyid'];
else $txtpropertyid = 0;


if(!empty($_GET['mode'])) $mode = $_GET['mode'];
else if(!empty($_POST['mode'])) $mode = $_POST['mode'];
else $mode = 'A';

JustID($txtpropertyid);

if(!isset($mode)) $mode = 'A';
$valid_doc_modes = array("A", "I", "E", "U", "D");
$mode = EnsureValidMode($mode, $valid_doc_modes, "A");

if($mode == 'A')
{
 	$q = "select iPDocID, vDoc from property_docs where iPropertyID=$txtpropertyid order by iRank, iPDocID";
	$r = sql_query($q,'PDOC_A.52');
}
else if($mode == 'I')
{
	$err_arr[] = MustID($txtpropertyid);

	if(!array_sum($err_arr))
	{
		//$now = NOW;

		if (!empty($_FILES)) {     
			//$tempFile = $_FILES['file']['tmp_name'];
			$txtname = $_FILES['file']['name'];
			$file_name = NormalizeFilename($txtpropertyid.'_'.$txtname);
			$tmp_name = 'tmp_'.$file_name;
			$size = $_FILES['file']['size'];
			$extension = substr($file_name, strrpos($file_name, '.') + 1);

			$doc_name = $txtpropertyid . '_PROPERTY_DOCS' . NOW3 . '.' . $extension;

			$txtid = NextID('iPDocID','property_docs');
			StoreFileUpload('PROPERTY_DOCS', $doc_name, $_FILES["file"]["tmp_name"]);
			$q = "insert into property_docs values ($txtid, $txtpropertyid, '$txtname', '$doc_name', $txtid, 'A')";
			$r = sql_query($q, 'PDOC_A.40');
		
		}
		
		$q = "select iPDocID  from property_docs where iPropertyID=$txtpropertyid order by iRank";
		$r = sql_query($q, 'PDOC_A.62');
		for($i=1; list($x_id) = sql_fetch_row($r); $i++)
		{
			$q1 = "update property_docs set iRank=$i where iPDocID=$x_id";
			$r1 = sql_query($q1, 'PDOC_A.66');
		}
		
		$_SESSION[PROJ_SESSION_ID]->success_info = "Property Document(s) Successfully Inserted";
	}
	else
	{
		$_SESSION[PROJ_SESSION_ID]->error_info = "Property Details Missing";
	}
	
	exit;
}
?>
<?php include_once("load.header.php"); ?>
<?php include_once("load.header.php"); ?>
      <link href="assets/js/dropzone/css/dropzone.css" rel="stylesheet" />
	  <h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE.': "'.GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid").'"'; ?>
      </h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
      <div class="row">
        <div class="white-panel">
          <div class="panel-body">
            <form action="property_docs_add.php" class="dropzone" id="my-dropzone">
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
		//var data = <?php //echo json_encode($doc_arr); ?>;
		$.each(data, function(key,value){
			var mockFile = { name: value.name, size: value.size, fid: value.ref};
			thisDropzone.options.addedfile.call(thisDropzone, mockFile);
			//thisDropzone.options.thumbnail.call(thisDropzone, mockFile, "<?php //echo PROPERTY_PATH; ?>1/docs/"+value.name);
		});		
    }
};
// Dropzone.options.myDropzone = {
//     autoProcessQueue: true,
//     init: function() {
//         this.on("sending", function(file, xhr, formData) {
//             formData.append("txtpropertyid", "<?php //echo $txtpropertyid; ?>");
//             formData.append("mode", "I");
//         });
//     }
// };

</script>