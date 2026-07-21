<?php
require_once("./includes/common.php");

/* DFA($_FILES);
 
if (!empty($_FILES)) {     
	$tempFile = $_FILES['file']['tmp_name'];
	move_uploaded_file($tempFile, PROPERTY_UPLOAD . $_FILES['file']['name']); //6
}	// */

$txtpropertyid = 1;

$this_property_upload = PROPERTY_UPLOAD.$txtpropertyid;
$dir_upload = $this_property_upload.'/docs/';

$doc_arr = array();
$q = "select vDoc from property_docs where iPropertyID=$txtpropertyid order by iRank, iPDocID";
$r = sql_query($q,'PDOC_A.52');
while(list($x_file) = sql_fetch_row($r))
	if(IsExistFile($x_file,$dir_upload))
	{
//		$doc_arr[] = array('name'=>$x_file, 'size'=>filesize($dir_upload.$x_file));
		$obj['name'] = $x_file;
		$obj['size'] = filesize($dir_upload.$x_file);
		$doc_arr[] = $obj;
	}

header('Content-type: text/json');
header('Content-type: application/json');
// echo json_encode($doc_arr);
?>[{"name":"image001jpg_3020150622.1840.JPG","size":11162},{"name":"tulipsjpg_320150425.1001.jpg","size":19160},{"name":"hydrangeasjpg_120150425.1000.jpg","size":17438},{"name":"jellyfishjpg_220150425.1000.jpg","size":11271},{"name":"13_final_arjpg_2720150622.1837.JPG","size":8031},{"name":"13_websit_arjpg_2820150622.1837.JPG","size":8214},{"name":"35habitsmostproductivepeopleinfographicjpg_2920150622.1837.jpg","size":20365}]