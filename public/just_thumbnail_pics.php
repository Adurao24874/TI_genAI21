<?php
require_once('./includes/common.php');
require_once('./includes/thumbnail.php');

$q = "select iPPicID, iPropertyID, vPic from property_pics where vPic!='' and iPropertyID>5 order by iPropertyID, iPPicID";
$r = sql_query($q, 'JTP.06');
for($i=0; list($x_id, $p_id, $x_pic) = sql_fetch_row($r); $i++)
{
		echo "$x_id, $p_id, $x_pic";
	$dir_upload = PROPERTY_UPLOAD.$p_id.'/pics/';
	$dir_path = PROPERTY_PATH.$p_id.'/pics/';


	if(file_exists($dir_upload.$x_pic))
	{
		echo ' <strong>:)</strong>';
		$dir = opendir($dir_upload);
		@chmod($dir_upload, 0777);
		
		$file_name = $x_pic;
		$tmp_name = 'tmp_'.$x_pic;
		copy($dir_upload.$file_name, $dir_upload.$tmp_name);
		
		foreach($PROPERTY_IMG_ARR as $G)
		{
			list($width, $height, $prefix) = explode('x', $G);
			if(file_exists($dir_upload . $prefix.$file_name))
				unlink($dir_upload . $prefix.$file_name);
			
			ThumbnailImage($tmp_name, $prefix.$file_name, $dir_upload, $width, $height); // thumbnail
		}
	
		DeleteFile($tmp_name, $dir_upload); //delete the tmp file
		@chmod($dir_upload, 0755);
		closedir($dir);	// */
	}
	
	echo '<br />';
}
?>