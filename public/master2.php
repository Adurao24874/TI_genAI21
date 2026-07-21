<?php
require_once("./includes/common.php");
getconnected();

// not to be used by sujjo, or for him or in any manner so that it might benefit him...

if(isset($_GET["tbl"])) $tbl = $_GET["tbl"];
else if(isset($_POST["tbl"])) $tbl = $_POST["tbl"];
else	$tbl = "sop_checklist";

$CTRL_ARR = array('text', 'hidden', 'password', 'date', 'textarea', 'checkbox', 'radio', 'combo', 'file', 'thumb', '_rank', '_today', '_now', 'integer', 'float');
sort($CTRL_ARR);

$PREFIX_ARR = array('text'=>'txt', 'hidden'=>'txt', 'password'=>'txt', 'date'=>'txtd', 'textarea'=>'txt', 'checkbox'=>'chk', 'radio'=>'rd', 'combo'=>'cmb', 'file'=>'file_', 'thumb'=>'file_', 'integer'=>'txt', 'float'=>'txt');

$SPECIAL_ARR = array('_rank'=>'rank', '_today'=>'today', '_now'=>'now');

if(!empty($_POST["mode"]))
{
	$str = '';
	$arr = array();
	$chk = $_POST['chk'];
	$primary_key = (isset($_POST["rdpk"]))? $_POST["rdpk"]: 0;
	$udat = "udat_" . $_POST["udat"];
	$err = $_POST['err'] . '_';
	$URL = strtolower($tbl);
	$DIR = strtoupper($tbl);
	$HDR = ucwords(str_replace("_", " ", $URL));
	
	echo '<h1>PHP</h1>';
	echo '<hr>';
	echo '<textarea name="txtcode" id="txtcode" cols="100" rows="20">';
	
	foreach($chk as $i)
	{
		// get data from form
		$field = $_POST["txtfield"][$i];
		$ctrl = $_POST["txtctrl"][$i];
		$type = $_POST["cmbtype"][$i];

		$ctrl = (isset($PREFIX_ARR[$type]))? $PREFIX_ARR[$type] . $ctrl: $SPECIAL_ARR[$type];
		$arr[$field] = array("FIELD"=>$field, "CTRL"=>$ctrl, "TYPE"=>$type);
		$type_arr[$type][$field] = array("FIELD"=>$field, "CTRL"=>$ctrl);
	}

	$arr_count = count($arr);
	
	$str .= 'require_once("./includes/common.php");'."\n";

	if(isset($type_arr['thumb']))
		$str .= 'require_once("./includes/thumbnail.php");'."\n";

//	$str .= 'require_once("../includes/userdat.php");'."\n";
//	$str .= 'getconnected();'."\n";

	$str .= ''."\n";
	$str .= '$logged = 0;'."\n";
	$str .= 'if(isset($_SESSION["'.$udat.'"]->logstat)) // if the session variable has been set...'."\n";
	$str .= '{'."\n";	
	$str .= '	// if the user is currently logged in & is an admin user...'."\n";
	$str .= '	if($_SESSION["'.$udat.'"]->logstat == "A")'."\n"; //  && $_SESSION["'.$udat.'"]->utype == "A"
	$str .= '	{'."\n";
	$str .= '		$logged = 1;'."\n";
	$str .= '		$user_name = $_SESSION["'.$udat.'"]->username;'."\n";
	$str .= '		$login_time = FormatDate($_SESSION["'.$udat.'"]->logtime, "B", 1);'."\n";
	$str .= '	}'."\n";
	$str .= '}'."\n";
	
	$str .= ''."\n";
	$str .= 'if(!$logged)'."\n";
	$str .= '{'."\n";
	$str .= '	header("location:index.php");'."\n";
	$str .= '	exit;'."\n";
	$str .= '}'."\n";

	$str .= ''."\n";
	$str .= 'if(isset($_GET["mode"])) $mode = $_GET["mode"];'."\n";
	$str .= 'else if(isset($_POST["mode"])) $mode = $_POST["mode"];'."\n";
	$str .= 'else $mode = "A";'."\n";

	$str .= ''."\n";
	$str .= 'if(isset($_GET["id"])) $'.$arr[$primary_key]["CTRL"].' = $_GET["id"];'."\n";
	$str .= 'else if(isset($_POST["'.$arr[$primary_key]["CTRL"].'"])) $'.$arr[$primary_key]["CTRL"].' = $_POST["'.$arr[$primary_key]["CTRL"].'"];'."\n";
	$str .= 'else $mode = "A";'."\n";

	$str .= ''."\n";
	$str .= '$disp_url = "'.$URL.'_disp.php";'."\n";
	$str .= '$edit_url = "'.$URL.'_edit.php";'."\n";

	$str .= ''."\n";
	$str .= '$valid_modes = array("A", "I", "E", "U", "D"';

	if(isset($type_arr['file']))
		foreach($type_arr['file'] as $a)
			$str .= ', "DEL'.(strtoupper(substr($a["FIELD"],1))).'" ';

	if(isset($type_arr['thumb']))
		foreach($type_arr['thumb'] as $a)
			$str .= ', "DEL'.(strtoupper(substr($a["FIELD"],1))).'" ';	
	$str .= ');'."\n";
	$str .= '$mode = EnsureValidMode($mode, $valid_modes, "A");'."\n";
	
	#######################################################
	$str .= 'if($mode == \'A\')'."\n";
	$str .= '{'."\n";
	
	foreach($arr as $a)
	{
		$str .= '	';
		
		if($a["TYPE"]=="date")
			$str .= '$'.$a["CTRL"] . ' = TODAY2;'."\n";
		else if($a["TYPE"]=="integer" || $a["TYPE"]=="float")
			$str .= '$'.$a["CTRL"] . ' = \'0\';'."\n";
		else
			$str .= '$'.$a["CTRL"] . ' = \'\';'."\n";
	}

	$str .= ''."\n";
	$str .= '	$form_mode = "I";'."\n";
	$str .= '}'."\n";

	#######################################################
	$str .= 'else if($mode == \'I\')'."\n";
	$str .= '{'."\n";
	
	foreach($arr as $a)
	{
		$str .= '	';
		
		if($primary_key && $primary_key == $a["FIELD"])
			$str .= '$'.$a["CTRL"] . ' = NextID("'.$a["FIELD"].'", "'.$tbl.'");'."\n";
		else if($a["TYPE"] == "checkbox")
			$str .= '$'.$a["CTRL"] . ' = (isset($_POST["'.$a["CTRL"].'"]))? "Y": "N";'."\n";
		else if($a["TYPE"] == "file" || $a["TYPE"] == "thumb")
			continue;
		else if($a["TYPE"]=="date")
			$str .= '$'.$a["CTRL"] . ' = ConvertFromDMYToYMD(db_input($_POST["'.$a["CTRL"].'"]));'."\n";
		else if($a["TYPE"]=="_rank")
			$str .= '$'.$a["CTRL"] . ' = $'.$arr[$primary_key]["CTRL"].';'."\n";
		else if($a["TYPE"]=="_today")
			$str .= '$'.$a["CTRL"] . ' = TODAY;'."\n";
		else if($a["TYPE"]=="_now")
			$str .= '$'.$a["CTRL"] . ' = NOW;'."\n";
		else
			$str .= '$'.$a["CTRL"] . ' = db_input($_POST["'.$a["CTRL"].'"]);'."\n";
	}

	$str .= ''."\n";
	$str .= '	$q = "insert into '.$tbl.' values(';
	
	$i=0;
	foreach($arr as $a)
	{
		$i++;

		if($a["TYPE"] == "file" || $a["TYPE"] == "thumb")
			$str .= '\'\'';
		else
			$str .= (IsQuotesReqd($a["FIELD"]))? '\'$' . $a["CTRL"] . '\'': '$' . $a["CTRL"];
		
		if($i < $arr_count)
			$str .= ', ';	
	}
	
	$str .= ')";'."\n";
	$ctr = substr_count($str, "\n");
	$str .= '	$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";
	// $str .= '	$r = mysql_query($q) or die("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";	
	$str .= '	$_SESSION["'.$udat.'"]->info = "'.$HDR.' Details Successfully Inserted";'."\n";
	$str .= '}'."\n";

	#######################################################
	$str .= 'else if($mode == \'E\')'."\n";
	$str .= '{'."\n";
	
	$str .= '	$q = "select * from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'";'."\n";
	// $str .= '	$r = mysql_query($q) or die("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";
	$ctr = substr_count($str, "\n");
	$str .= '	$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";

	$str .= '	if(!mysql_num_rows($r))'."\n";
	$str .= '	{'."\n";
	$str .= '		header("location: $edit_url");'."\n";
	$str .= '		exit;'."\n";
	$str .= '	}'."\n";

	$str .= '	$o = mysql_fetch_object($r);'."\n";
	$str .= ''."\n";
	foreach($arr as $a)
	{
		if($primary_key && $primary_key == $a["FIELD"])
			continue;
		else if($a["TYPE"]=="_rank" || $a["TYPE"]=="_today" || $a["TYPE"]=="_now")
			continue;
		else if($a["TYPE"]=="date")
			$str .= '	$'.$a["CTRL"] . ' = ConvertFromYMDtoDMY($o->'.$a["FIELD"].');'."\n";
		else if($a["TYPE"]=="text" || $a["TYPE"]=="textarea")
			$str .= '	$'.$a["CTRL"] . ' = db_output($o->'.$a["FIELD"].');'."\n";
		else
			$str .= '	$'.$a["CTRL"] . ' = db_output($o->'.$a["FIELD"].');'."\n";
	}

	$str .= ''."\n";
	$str .= '	$form_mode = "U";'."\n";	
	$str .= '}'."\n";

	#######################################################
	$str .= 'else if($mode == \'U\')'."\n";
	$str .= '{'."\n";
	
	foreach($arr as $a)
	{
		if($a["TYPE"] == "checkbox")
			$str .= '	$'.$a["CTRL"] . ' = (isset($_POST["'.$a["CTRL"].'"]))? "Y": "N";'."\n";
		else if($a["TYPE"] == "file" || $a["TYPE"] == "thumb")
			continue;
		else if($a["TYPE"]=="_rank" || $a["TYPE"]=="_today" || $a["TYPE"]=="_now")
			continue;
		else if($a["TYPE"]=="date")
			$str .= '	$'.$a["CTRL"] . ' = ConvertFromDMYToYMD(db_input($_POST["'.$a["CTRL"].'"]));'."\n";
		else
			$str .= '	$'.$a["CTRL"] . ' = db_input($_POST["'.$a["CTRL"].'"]);'."\n";
	}

	$str .= ''."\n";
	$str .= '	$q = "update '.$tbl.' set ';
	
	$i=0;
	foreach($arr as $a)
	{
		$i++;
		// dont mention the primary key/ file upload/ image upload/ rank/ auto-date/ auto-datetime fields
		if( ($primary_key && $primary_key == $a["FIELD"]) || ($a["TYPE"] == "file" || $a["TYPE"] == "thumb") || ($a["TYPE"]=="_rank" || $a["TYPE"]=="_today" || $a["TYPE"]=="_now") )
			continue;
			
		$str .= ' '.$a["FIELD"].'=';
		$str .= (IsQuotesReqd($a["FIELD"]))? '\'$' . $a["CTRL"] . '\'': '$' . $a["CTRL"];
		
		if($i < $arr_count)
			$str .= ',';
	}
	
	$str .= ' where '.$arr[$primary_key]['FIELD'].'=$'.$arr[$primary_key]["CTRL"].'";'."\n";
	// $str .= '	$r = mysql_query($q) or die("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";
	$ctr = substr_count($str, "\n");
	$str .= '	$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";

	$str .= '	$_SESSION["'.$udat.'"]->info = "'.$HDR.' Details Successfully Updated";'."\n";	
	$str .= '}'."\n";

	#######################################################
	$str .= 'elseif($mode == "D")'."\n";
	$str .= '{'."\n";
	$str .= '	$disp_flag = (isset($_GET["disp"]) && $_GET["disp"]=="Y")? true: false;'."\n";
	// file n img del
	if(isset($type_arr['file']))
	{
		foreach($type_arr['file'] as $a)
		{
			$str .= '	$'.$a["CTRL"].' = GetXFromYID("select '.$a["FIELD"].' from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= '	DeleteFile($'.$a["CTRL"].', '.$DIR.'_UPLOAD);'."\n";
		}
	}

	if(isset($type_arr['thumb']))
	{
		foreach($type_arr['thumb'] as $a)
		{
			$str .= '$'.$a["CTRL"].' = GetXFromYID("select '.$a["FIELD"].' from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= 'DeleteFile($'.$a["CTRL"].', '.$DIR.'_UPLOAD);'."\n";
		}
	}
	
	$str .= ''."\n";
	$str .= '	$q = "delete from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'";'."\n";
	// $str .= '	$r = mysql_query($q) or die("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";
	$ctr = substr_count($str, "\n");
	$str .= '	$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";
		
	$str .= ''."\n";
	$str .= '	$_SESSION["'.$udat.'"]->info = "'.$HDR.' Successfully Deleted";'."\n";
	
	$str .= ''."\n";
	$str .= '	$loc_str = ($disp_flag=="Y")? $disp_url: $edit_url . "?mode=E&id=$'.$arr[$primary_key]["CTRL"].'";	'."\n";
	$str .= '	header("location:" . $loc_str);'."\n";
	$str .= '	exit;'."\n";
	$str .= '}'."\n";
	$str .= ''."\n";
	
	#######################################################	// delete file 
	if(isset($type_arr['file']))
	{
		foreach($type_arr['file'] as $a)
		{
			$flag = substr(strtoupper($a["FIELD"]), 1);
			
			$str .= 'elseif($mode == "DEL'.$flag.'")'."\n";
			$str .= '{'."\n";
			$str .= '	$'.$a["CTRL"].' = GetXFromYID("select '.$a["FIELD"].' from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'='.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= '	DeleteFile($'.$a["CTRL"].', '.$DIR.'_UPLOAD);'."\n";

			$str .= ''."\n";
			$str .= '	$q = "update '.$tbl.' set '.$a["FIELD"].'=\'\' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'";'."\n";
			// $str .= '	$r = mysql_query($q) or die("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";
			$ctr = substr_count($str, "\n");
			$str .= '	$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";

			$str .= ''."\n";
			$str .= '	$_SESSION["'.$udat.'"]->info = "'.$HDR.' Successfully Deleted";'."\n";
			$str .= '	header("location:" . $edit_url . "?mode=E&id=$'.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= '	exit;'."\n";
			$str .= '}'."\n";
			$str .= ''."\n";
		}
	}

	#######################################################	// delete image 
	if(isset($type_arr['thumb']))
	{
		foreach($type_arr['thumb'] as $a)
		{
			$flag = substr(strtoupper($a["FIELD"]), 1);
			
			$str .= 'elseif($mode == "DEL'.$flag.'")'."\n";
			$str .= '{'."\n";
			$str .= '	$'.$a["CTRL"].' = GetXFromYID("select '.$a["FIELD"].' from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'='.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= '	DeleteFile($'.$a["CTRL"].', '.$DIR.'_UPLOAD);'."\n";

			$str .= ''."\n";
			$str .= '	$q = "update '.$tbl.' set '.$a["FIELD"].'=\'\' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'";'."\n";
			// $str .= '	$r = mysql_query($q) or die("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";
			$ctr = substr_count($str, "\n");
			$str .= '	$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";

			$str .= ''."\n";
			$str .= '	$_SESSION["'.$udat.'"]->info = "'.$HDR.' Successfully Deleted";'."\n";
			$str .= '	header("location:" . $edit_url . "?mode=E&id=$'.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= '	exit;'."\n";
			$str .= '}'."\n";
			$str .= ''."\n";
		}
	}

	#######################################################
	$str .= 'if($mode == "I" || $mode == "U")'."\n";
	$str .= '{'."\n";
	
	if(isset($type_arr['file']))
	{		
		foreach($type_arr['file'] as $a)
		{
			$flag = substr(strtolower($a["FIELD"]), 1);
			$str .= '	$uploaded_file = $_FILES["'.$a["CTRL"].'"]["name"];'."\n";
			
			$str .= '	if(is_uploaded_file($_FILES["'.$a["CTRL"].'"]["tmp_name"]))'."\n";
			$str .= '	{'."\n";
			$str .= '		if($mode=="U")	// if in update mode, delete the previous uploaded file...'."\n";
			$str .= '		{'."\n";
			$str .= '			$file_name = GetXFromYID("select '.$a["FIELD"].' from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= 	'		DeleteFile($file_name, '.$DIR.'_UPLOAD);'."\n";
			$str .= '		}'."\n";
			
			$str .= ''."\n";
			$str .= '		$file_name = $'.$arr[$primary_key]["CTRL"].' . "_'.$flag.'_" . NormalizeFilename($uploaded_file); // normalize the file name'."\n";
			
			$str .= ''."\n";
			$str .= '		$dir = opendir('.$DIR.'_UPLOAD);'."\n";			
			$str .= '		copy($_FILES["'.$a["CTRL"].'"]["tmp_name"], '.$DIR.'_UPLOAD . $file_name);'."\n";
			$str .= '		closedir($dir);		// close the directory'."\n";
			
			$str .= ''."\n";
			$str .= '		$q = "update '.$tbl.' set '.$a["FIELD"].'=\'$file_name\' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'";'."\n";
		//	$str .= '$r = mysql_query($q) or die ("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";
			$ctr = substr_count($str, "\n");
			$str .= '		$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";
			
			$str .= '	}'."\n";
			$str .= ''."\n";
		}
	}

	if(isset($type_arr['thumb']))
	{		
		foreach($type_arr['thumb'] as $a)
		{
			$flag = substr(strtolower($a["FIELD"]), 1);
			$str .= '	$uploaded_pic = $_FILES["'.$a["CTRL"].'"]["name"];'."\n";
			
			$str .= '	if(is_uploaded_file($_FILES["'.$a["CTRL"].'"]["tmp_name"]))'."\n";
			$str .= '	{'."\n";
			$str .= '		if($mode=="U")	// if in update mode, delete the previous uploaded file...'."\n";
			$str .= '		{'."\n";
			$str .= '			$pic_name = GetXFromYID("select '.$a["FIELD"].' from '.$tbl.' where '.$arr[$primary_key]["FIELD"].'= $'.$arr[$primary_key]["CTRL"].'");'."\n";
			$str .= '			DeleteFile($pic_name, '.$DIR.'_UPLOAD);'."\n";
			$str .= '		}'."\n";
			
			$str .= ''."\n";
			$str .= '		$newname = NormalizeFilename($uploaded_pic); // normalize the file name'."\n";
			$str .= '		$pic_name = $'.$arr[$primary_key]["CTRL"].' . "_'.$flag.'_" . $newname;'."\n";
			$str .= '		$tmp_name = "TMP_". $pic_name;'."\n";
			
			$str .= ''."\n";
			$str .= '		$dir = opendir('.$DIR.'_UPLOAD);'."\n";
			$str .= '		copy($_FILES["'.$a["CTRL"].'"]["tmp_name"], '.$DIR.'_UPLOAD . $tmp_name);'."\n";
			$str .= '		ThumbnailImage($tmp_name, $pic_name, '.$DIR.'_UPLOAD, 250, 188); // thumbnail'."\n";
			$str .= '		DeleteFile($tmp_name, '.$DIR.'_UPLOAD); //delete the tmp file'."\n";
			$str .= '		closedir($dir);		// close the directory'."\n";
			
			$str .= ''."\n";
			$str .= '		$q = "update '.$tbl.' set '.$a["FIELD"].'=\'$pic_name\' where '.$arr[$primary_key]["FIELD"].'=$'.$arr[$primary_key]["CTRL"].'";'."\n";
			// $str .= '$r = mysql_query($q) or die ("&lt;strong&gt;Error Code: ERR&lt;/strong&gt;");'."\n";
			$ctr = substr_count($str, "\n");
			$str .= '		$r = ExecQuery($q, \''.$err.$ctr.'\');'."\n";
			
			$str .= '	}'."\n";
			$str .= ''."\n";
		}
	}

	$str .= '	$add = (isset($_POST["add_mode"]))? $_POST["add_mode"]: 0;'."\n";
	
	$str .= ''."\n";
	$str .= '	if($add=="Y") $loc_str = $edit_url;'."\n";
	$str .= '	else $loc_str = $edit_url."?mode=E&id=$'.$arr[$primary_key]["CTRL"].'";'."\n";
		
	$str .= ''."\n";
	$str .= '	header("location:" . $loc_str);'."\n";
	$str .= '	exit;'."\n";
	$str .= '}'."\n";
	$str .= ''."\n";
	
	echo $str;
	echo '</textarea>';

	########################################################	JS REQD FOR HIGHSLIDE 
	
	echo '<h1>Javascript</h1>';
	echo '<hr>';
	echo '<textarea name="txtjs" id="txtjs" cols="100" rows="20">';
	
	$str = '';

	if(isset($type_arr['thumb']))
	{
		$str .= '&lt;link href="../css/high.css" rel="stylesheet" type="text/css"&gt;'."\n";
		$str .= '&lt;script type="text/javascript" src="../highslide/highslide.js"&gt;&lt;/script&gt;'."\n";
		$str .= '&lt;script type="text/javascript"&gt;'."\n";
		$str .= '// remove the registerOverlay call to disable the controlbar'."\n";
		$str .= 'hs.registerOverlay( '."\n";
		$str .= '	{'."\n";
		$str .= '		thumbnailId: null,'."\n";
		$str .= '		overlayId: \'controlbar\','."\n";
		$str .= '		position: \'top right\','."\n";
		$str .= '		hideOnMouseOut: true'."\n";
		$str .= '	}'."\n";
		$str .= '); '."\n";
		$str .= ''."\n";
		$str .= 'hs.graphicsDir = \'../highslide/graphics/\';'."\n";
		$str .= 'hs.outlineType = \'rounded-white\';'."\n";
		$str .= 'window.onload = function() {'."\n";
		$str .= '	hs.preloadImages(6);'."\n";
		$str .= '}'."\n";
		$str .= '&lt;/script&gt;'."\n";
		$str .= ''."\n";
	}
	
	####################################################### 	JAVASCRIPT
	$str .= "<hr>";
	$str .= '&lt;script type="text/javascript"&gt;'."\n";
	$str .= 'function Validate(frm)'."\n";
	$str .= '{'."\n";
	$str .= '	var err = 0;'."\n";
	$str .= '	var err_str = "";'."\n";
	$str .= '	var err_arr = new Array();'."\n";
	
	// $type_arr[$type][$field] = array("FIELD"=>$field, "CTRL"=>$ctrl);
	if(isset($type_arr['text']))
	{
		foreach($type_arr['text'] as $a)
		{
			$str .= '	if(str_trim(frm.'.$a["CTRL"].'.value)==\'\')'."\n";
			$str .= '	{'."\n";
			$str .= '		err_str += "Please Enter The SOMETEXT.&lt;br&gt;";'."\n";
			$str .= '		frm.'.$a["CTRL"].'.className="errbox";'."\n";
			$str .= '		err_arr[err] = frm.'.$a["CTRL"].';'."\n";
			$str .= '		err++;'."\n";
			$str .= '	}'."\n";
			$str .= '	else'."\n";
			$str .= '		frm.'.$a["CTRL"].'.className="box";'."\n";
			$str .= ''."\n";
		}
	}
	
	if(isset($type_arr['date']))
	{
		foreach($type_arr['date'] as $a)
		{
			$str .= '	if(str_trim(frm.'.$a["CTRL"].'.value)==\'\')'."\n";
			$str .= '	{'."\n";
			$str .= '		err_str += "Please Enter The SOMETEXT.&lt;br&gt;";'."\n";
			$str .= '		frm.'.$a["CTRL"].'.className="errbox";'."\n";
			$str .= '		err_arr[err] = frm.'.$a["CTRL"].';'."\n";
			$str .= '		err++;'."\n";
			$str .= '	}'."\n";
			$str .= '	else'."\n";
			$str .= '		frm.'.$a["CTRL"].'.className="box";'."\n";
			$str .= ''."\n";
		}
	}
	else if(isset($type_arr['combo']))
	{
		foreach($type_arr['combo'] as $a)
		{
			$str .= '	if(str_trim(frm.'.$a["CTRL"].'.value)==\'0\')'."\n";
			$str .= '	{'."\n";
			$str .= '		err_str += "Please Select The SOMETEXT.&lt;br&gt;";'."\n";
			$str .= '		err_arr[err] = frm.'.$a["CTRL"].';'."\n";
			$str .= '		err++;'."\n";
			$str .= '	}'."\n";
			$str .= ''."\n";
		}
	}
	
	$str .= ''."\n";
	$str .= '	if(err > 0)'."\n";
	$str .= '	{'."\n";
	$str .= '		document.getElementById("LBL_ERR").innerHTML = err_str;'."\n";
	$str .= '		err_arr[0].focus();'."\n";
	$str .= '		return false;'."\n";
	$str .= '	}'."\n";
	
	$str .= '	return true;'."\n";
	$str .= '}'."\n";
	$str .= '&lt;/script&gt;'."\n";
	
	echo $str;
	echo '</textarea>';
	
	####################################################### 	HTML
	echo '<h1>HTML</h1>';
	echo '<hr>';
	echo '<textarea name="txtjs" id="txthtml" cols="100" rows="20">';
	$str = '';

	foreach($arr as $a)
	{
		$str .= '&lt;tr&gt;'."\n";

		$str .= '&lt;td&gt;';
		if($a["TYPE"] != "hidden")
			$str .= '&lt;label for="'.$a["CTRL"].'"&gt;'.substr($a["FIELD"],1).' :&lt;/label&gt;';
		$str .= '&lt;/td&gt;'."\n";
					
		$str .= '&lt;td&gt;';
		if($a["TYPE"] == "hidden" || $a["TYPE"] == "text" || $a["TYPE"] == "hidden")
			$str .= '&lt;input type="'.$a["TYPE"].'" name="'.$a["CTRL"].'" id="'.$a["CTRL"].'" value="&lt;?php echo $'.$a["CTRL"].'; ?&gt;"&gt;';
		else if($a["TYPE"] == 'textarea')
			$str .= '&lt;textarea name="'.$a["CTRL"].'" id="'.$a["CTRL"].'"&gt;&lt;?php echo $'.$a["CTRL"].'; ?&gt;&lt;/textarea&gt;';
		else if($a["TYPE"] == 'radio' || $a["TYPE"] == 'checkbox')
			$str .= '&lt;input type="'.$a["TYPE"].'" name="'.$a["CTRL"].'" id="'.$a["CTRL"].'" value="Y" &lt;?php if($'.$a["CTRL"].'=="Y") echo "checked"; ?&gt;&gt;';
		else if($a["TYPE"] == 'file')
		{
			$del_mode = "DEL" . strtoupper(substr($a["FIELD"], 1));
			
			$str .= '&lt;input type="'.$a["TYPE"].'" name="'.$a["CTRL"].'" id="'.$a["CTRL"].'" &gt;'."\n";
			$str .= '&lt;?php'."\n";
			$str .= 'if(IsExistFile($'.$a["CTRL"].', '.$DIR.'_UPLOAD))'."\n";
			$str .= '{'."\n";
			$str .= '?&gt; '."\n";
			$str .= '&lt;a href="#" onClick="OpenPopup(\'&lt;?php $str .= '.$DIR.'_PATH . $'.$a["CTRL"].'; ?&gt;\'); return false;"&gt;view&lt;/a&gt; '."\n";
			$str .= '&lt;a href="#" onclick="ConfirmDelete(\''.$HDR.'\', \''.$URL.'_edit.php?mode='.$del_mode.'&id=&lt;?php echo $'.$arr[$primary_key]["CTRL"].'; ?&gt;\'); return false;"&gt;delete&lt;/a&gt; '."\n";
			$str .= '&lt;?php'."\n";
			$str .= '}'."\n";
			$str .= '?&gt;'."\n";
		}
		else if($a["TYPE"] == 'thumb')
		{
			$del_mode = "DEL" . strtoupper(substr($a["FIELD"], 1));

			$str .= '&lt;input type="file" name="'.$a["CTRL"].'" id="'.$a["CTRL"].'" &gt;';
			$str .= ''."\n";
			$str .= '&lt;?php'."\n";
			$str .= 'if(IsExistFile($'.$a["CTRL"].', '.$DIR.'_UPLOAD))'."\n";
			$str .= '{'."\n";
			$str .= '?&gt; '."\n";
			$str .= '&lt;a id="thumb" href="&lt;?php $str .= '.$DIR.'_PATH . $'.$a["CTRL"].'; ?&gt;" class="highslide" onclick="return hs.expand(this, {captionId: \'caption\'})"&gt;view&lt;/a&gt;';
			$str .= '&lt;div class="highslide-caption" id="caption1"&gt;';
			$str .= '&lt;a href="#" onclick="ConfirmDelete(\''.$HDR.'\', \''.$URL.'_edit.php?mode='.$del_mode.'&id=&lt;?php echo $'.$arr[$primary_key]["CTRL"].'; ?&gt;\'); return false;"&gt;delete&lt;/a&gt; &lt;/div&gt;';
			$str .= '&lt;?php'."\n";
			$str .= '}'."\n";
			$str .= '?&gt;'."\n";
		}
		else if($a["TYPE"]=='date')
		{
			$btn = str_replace("txt", "btn", $a["CTRL"]);
			$clr = str_replace("txt", "btn", $a["CTRL"]);

			$str .= '&lt;input type="text" name="'.$a["CTRL"].'" id="'.$a["CTRL"].'" value="&lt;?php echo $'.$a["CTRL"].'; ?&gt;" readonly&gt;';
			$str .= '&lt;input name="'.$btn.'" type="reset" id="'.$btn.'" value="..." class="button"&gt; '."\n";
			$str .= '&lt;script type="text/javascript"&gt;'."\n";
			$str .= 'Calendar.setup({'."\n";
			$str .= 'inputField	:   "'.$a["CTRL"].'",	// id of the input field'."\n";
			$str .= 'ifFormat : "%d-%m-%Y", // format of the input field  %I:%M %p'."\n";
			$str .= 'showsTime		:    false,	// will display a time selector'."\n";
			$str .= 'button		:    "'.$btn.'",	// trigger for the calendar (button ID)'."\n";
			$str .= 'singleClick	:    true,	// double-click mode'."\n";
			$str .= 'step			:    2	// show all years in drop-down boxes (instead of every other year as default)'."\n";
			$str .= '});'."\n";
			$str .= '&lt;/script&gt;';
			$str .= '&lt;input type="button" name="'.$clr.'" id="'.$clr.'" value="!" onclick="this.form.'.$a["CTRL"].'.value=\'\';" class="button"&gt;'."\n";
		}
		$str .= '&lt;/td&gt;'."\n";
		$str .= '&lt;/tr&gt;'."\n";
	}
	
	echo $str;
	echo '</textarea>';
	exit;
}
?>
<form action="master2.php" enctype="multipart/form-data" method="post">
  <input type="hidden" name="tbl" value="<? echo $tbl; ?>">
  <input type="hidden" name="mode" value="GENERATE">
  <table cellpadding="1" cellspacing="1" align="center" width="80%" border="1">
    <tr> 
      <td colspan="4">udat_
        <input type="text" name="udat" value="CAA">
        table: 
        <input type="text" name="tbl" value="<? echo $tbl; ?>">
		error code:
		<input type="text" name="err" value="W_E">
		</td>
    </tr>
    <tr> 
      <th width="10%">#</th>
      <th>Field Name</th>
      <th width="20%">ctrl name</th>
      <th width="20%">ctrl</th>
    </tr>
    <?
$q = "SHOW FIELDS FROM $tbl";
$r = sql_query($q) or die("<strong>Error Code: 14</strong>".mysql_error());
for($i=0; $o = sql_fetch_object($r); $i++)
{
	$x_nm = $o->Field;
	$ctrl_nm = GetCtrlName($o->Field);
?>
    <tr> 
      <td>&nbsp;<? echo $i; ?>
        <input type="checkbox" name="chk[]" value="<? echo $i; ?>" checked>
        <input type="radio" name="rdpk" value="<? echo $x_nm; ?>"></td>
      <td><input type="text" name="txtfield[]" value="<? echo $x_nm; ?>"></td>
      <td><input type="text" name="txtctrl[]" value="<? echo $ctrl_nm; ?>"></td>
      <td><? echo FillCombo("text", "cmbtype[]", "COMBO", "Y", $CTRL_ARR, '', '', 'KEY_IS_VALUE'); ?></td>
    </tr>
    <?
}
?>
    <tr> 
      <td colspan="5" align="center"><input type="submit" name="btnsubmit" value="submit"></td>
    </tr>
  </table>
</form>
<?
function GetCtrlName($field)
{
	return substr(strtolower($field), 1);
}

function IsQuotesReqd($field)
{
	$arr = array('i', 'f');
	$x = substr($field,0, 1);
	
	return (in_array($x, $arr))? false: true;
}
?>
