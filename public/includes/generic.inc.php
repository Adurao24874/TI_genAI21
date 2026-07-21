<?php
function GetConnected()
{
    global $CON;
    $CON = mysqli_connect(DB_HOST, DB_USERNAME, DB_PASSWORD) 
        or die(mysqli_connect_error()."<strong>ERROR CODE : </strong> COM - 66");
    mysqli_select_db($CON, DB_NAME) 
        or die("<strong>ERROR CODE : </strong> NEW_COM - 67");
    return $CON; // optional, since $CON is now global
}

function NextID($f,$tbl, $base_num='0', $cond='')
{
	$cond_str = (trim($cond)!='')? ' where '.$cond: '';

	$query = "select max($f) from $tbl $cond_str";
	$result = sql_query($query, 'COM13'); 
	list($rid)=sql_fetch_row($result);

	if(!is_numeric ( $rid))
		$rid=0;

	$rid++;

	if(!empty($base_num))
	{
		$_id = GetXFromYID("select $base_num from sys_config");
		if($rid < $_id)
			$rid = $_id;
	}

	return $rid;			
}
function GetGRStatusString($gr_status)
{
	$str = '';
	
	if($gr_status == 'A')
		$str = '<button class="btn-primary btn">Finalised</button>'; // <div class="statcomplete">Finalised</div>';
	else if($gr_status == 'I')
		$str = '<button class="btn-danger btn">Draft</button>'; // <div class="statdraft">Draft</div>';
	
	return $str;
}
function GetXFromYID($q)
{
	$str = false;
	$result = sql_query($q, 'COM25'); 
	
	if(sql_num_rows($result))
		list($str) = sql_fetch_row($result);

	return $str;
}

function GetXArrFromYID($q, $mode="1")
{
	$arr = array();
	$r = sql_query($q, 'COM39');
	
	if(sql_num_rows($r))
	{
		if($mode == "2")
			for($i=0; list($x) = sql_fetch_row($r); $i++)
				$arr[$i] = $x;
		else if($mode == "3")
			for($i=0; list($x, $y) = sql_fetch_row($r); $i++)
				$arr[$x] = $y;
		else if($mode == "4")
			while($a = sql_fetch_assoc($r))
				$arr[$a['I']] = $a;
		else
			while(list($x) = sql_fetch_row($r))
				$arr[$x] = $x;
	}

	return $arr;
}

function GetMaxRank($tbl, $cond="", $fld='iRank')
{
	$cond = (strtoupper(trim($cond)) != "")? " where " . $cond: "";	

	$q = "select max($fld) from $tbl $cond";	
	$r = sql_query($q, 'GEN.94');
	list($max)=sql_fetch_row($r);

	if($max < 1)
		$max = 0;

	return ++$max;
}

function FillTreeData($selected, $ctr, $tp, $comp, $flds, $tbl, $cond, $fn="", $class="form-control")
{	
	$display = ($tp=="COMBO" || $tp=="COMBO2")? "": "size=10";
	$cond = (strtoupper(trim($cond)) != 'N' && trim($cond)!='')? " where " . $cond: "";	
	$class_str = (trim($class)=="")? "": $class;

	$stat_fld = ($tp == "COMBO")? ", 'A' ": ", cStatus";
	
	$q = "select " . $flds . ", iLevel " . $stat_fld . " from " . $tbl . $cond . " order by iRank, vName";
	$result = sql_query($q, 'GEN.112');
	$str = '<select name="'.$ctr.'" id="'.$ctr.'" class="'.$class_str.'" '.$display.' '.$fn.'>'."\n"; //

	if($comp<>'y'&&$comp<>'Y') 
	{
		$str .= '<option value="0" selected> - select - </option>'."\n";
	}

	while(list($id, $nm, $level,$stat)=sql_fetch_row($result))
	{
		$stat_style = ($stat=="A" && $tp=="COMBO2")? "": ' style="background-color: #FFC5C5;"';
		$selected_str = (trim($selected) == trim($id))? "selected": "";
		$space = GenerateSpace($level);
		$str .=  '<option value="'.$id.'" '.$selected_str.'>'.$space.$nm.'</option>'."\n";
	}

	$str .= '</select>'."\n";
	return $str;
}

// function FillTreeCombo($selected, $ctr, $tp, $comp, $cond, $fn="", $class="form-control")
function FillTreeCombo($selected, $ctr, $type, $comp, $values, $fn="", $class="form-control", $combo_type="KEY_VALUE") //fill the values from an array
{
	$display = ($type<>"COMBO" && $type<>"COMBO2")? "size=10": "";

	$str = "<select name='$ctr' id='$ctr' class='$class' $display $fn>"; //  

	if(($comp<>"y" )&&( $comp<>"Y") )
	{
		if($comp=='0')
			$str .= "<option value='0' selected> - select - </option>\n";
		elseif($comp=='1')
			$str .= "<option value='0' selected> - main category - </option>\n";
		elseif($comp=='2')
			$str .= "<option value='0' selected>MM</option>\n";
		elseif($comp=='-1')
			$str .= "<option value='-1' selected> - select - </option>\n";
		else
			$str .= "<option value='0' selected> - select - </option>\n";
	}
	
	if($combo_type == "KEY_VALUE")
	{
		foreach($values as $key=>$V)
		{
			$stat_style = ($V['status']=='A')? "": ' style="background-color: #FFC5C5;"';
			$select_str = ($selected==$key)? "selected": "";
			$space = GenerateSpace($V['level']);
			$str .=  '<option value="'.$key.'" '.$select_str.$stat_style.'>'.$space.$V['text'].'</option>'."\n";
		}
	}

	$str .= "</select>";
	return $str;
}

function FillData($selected, $ctr, $tp, $comp, $flds, $tbl, $cond, $ord, $fn="", $class="form-control")
{	
	$display = ($tp=="COMBO" || $tp=="COMBO2")? "": "size=10";
	$cond = (strtoupper(trim($cond)) != 'N' && trim($cond)!='')? " where " . $cond: "";	
	$class_str = (trim($class)=="")? "": $class;

	$stat_fld = ($tp == "COMBO")? ", 'A' ": ", cStatus";
	
	$q = "select " . $flds . $stat_fld . " from " . $tbl . $cond . " order by " . $ord;
	$result = sql_query($q, 'GEN.141'); 
	$str = '<select name="'.$ctr.'" id="'.$ctr.'" class="'.$class_str.'" '.$display.' '.$fn.'>'."\n"; //

	if($comp<>'y'&&$comp<>'Y')
	{
		if($comp=='0')
			$str .= '<option value="0" selected> - select - </option>'."\n";
		else if($comp=='-1')
			$str .= '<option value="-1" selected> - select - </option>'."\n";
		else if($comp=='0%')
			$str .= '<option value="0" selected>0%</option>'."\n";
		else if($comp=='HO')
			$str .= '<option value="0" selected>Head Office</option>'."\n";
		else
			$str .= '<option value="0" selected> - select - </option>'."\n";
	}

	while(list($id,$nm,$stat)=sql_fetch_row($result))
	{
		$stat_style = ($stat=="A" && $tp=="COMBO2")? "": ' style="background-color: #FFC5C5;"';
		$selected_str = (trim($selected) == trim($id))? "selected": "";
		$str .=  '<option value="'.$id.'" '.$selected_str.'>'.$nm.'</option>'."\n";
	}

	$str .= '</select>'."\n";
	return $str;
}

function FillCombo($selected, $ctr, $type, $comp, $values, $fn="", $class="form-control", $combo_type="KEY_VALUE", $readonly=false) //fill the
{
	$display = ($type<>"COMBO" && $type<>"COMBO2")? "size=10": "";

	$str = "<select name='$ctr' id='$ctr' class='$class' $display $fn>"; //  

	if(($comp<>"y" )&&( $comp<>"Y") )
	{
		if($comp=='0')
			$str .= "<option value='0' selected> - select - </option>\n";
		elseif($comp=='1')
			$str .= "<option value='0' selected> - main category - </option>\n";
		elseif($comp=='2')
			$str .= "<option value='0' selected>MM</option>\n";
		elseif($comp=='-1')
			$str .= "<option value='-1' selected> - select - </option>\n";
		else
			$str .= "<option value='0' selected> - select - </option>\n";
	}
	
	if($combo_type == "KEY_VALUE")
	{
		if($type=='COMBO2')
		{
			foreach($values as $key=>$V)
			{
				$stat_style = ($V['status']=='A')? "": ' style="background-color: #FFC5C5;"';
				$select_str = ($selected==$key)? "selected": "";
				$str .=  '<option value="'.$key.'" '.$select_str.$stat_style.'>'.$V['text'].'</option>'."\n";
			}
		}
		else
		{
			foreach($values as $key_val=>$var)
			{
				$select_str = ($selected==$key_val)? "selected": "";
				$str .= '<option value="'.$key_val.'" '.$select_str.'>'.$var.'</option>';
			}
		}
	}
	elseif($combo_type == "KEY_IS_VALUE")
	{
		foreach($values as $var)
		{
			$select_str = ($selected==$var)? "selected": "";
			$str .= "<option value='$var' $select_str> $var</option>";
		}
	}
	elseif($combo_type == "SPLIT_FOR_KEY_VALUE")
	{
		foreach($values as $var)
		{
			$v = explode("~", $var);
			$key = $v[0];
			$txt = $v[1];
			
			$select_str = ($selected==$key)? "selected": "";
			$str .= "<option value='$key' $select_str> $txt</option>";
		}
	}

	$str .= "</select>";
	return $str;
}
function FillMultipleData($selected_arr, $ctr, $tp, $comp, $flds, $tbl, $cond, $ord ,$fn="")
{	
	$display = (!empty($tp))? "size=" . $tp: "";
	$cond = (strtoupper(trim($cond)) != 'N')? " where " . $cond: "";	

	$q = "select " . $flds . " from " . $tbl . $cond . " order by " . $ord;
	$result = sql_query($q, 'COM190'); 

	$str ="<select name='$ctr' id='$ctr' class='box' $display $fn>\n"; //  

	if($comp<>'y'&&$comp<>'Y') 
	{
		if($comp=='0')
			$str .= "<option value='0' selected> -- select -- </option>\n";
		else
			$str .= "<option value='0' selected> - select one - </option>\n";
	}

	while(list($id,$nm)=sql_fetch_row($result))
	{
		$selected_str = (in_array($id, $selected_arr))? "selected": "";
		$str .=  "<option value='$id' $selected_str>$nm</option>\n";
	}

	$str .= "</select>\n";
	return $str;
}

function FormatDate($date_val, $flag="A")
{
	$dt="";
	$date_val = trim($date_val);

	if($date_val != "" && $date_val!='0000-00-00' && $date_val!="0000-00-00 00:00:00")
	{
		$time_val = strtotime($date_val);
		
		if($flag=="A")	$date_format = "d M";
		elseif($flag=="B")	$date_format = "d M Y";
		elseif($flag=="C")	$date_format = "d/m/y H:i";
		elseif($flag=="D")	$date_format = "h:i A";
		elseif($flag=="E")	$date_format = "H:i";
		elseif($flag=="F")	$date_format = "d/m/y h:i a";
		elseif($flag=="G")	$date_format = "d/m/Y";
		elseif($flag=="H")	$date_format = "Y-m-d";
		elseif($flag=="I")	$date_format = "D, F j";
		elseif($flag=="J")	$date_format = "D, M j";
		elseif($flag=="K")	$date_format = "d/m/y";
		elseif($flag=="L")	$date_format = "M y";
		elseif($flag=="M")	$date_format = "d M Y";
		elseif($flag=="N")	$date_format = "d/m";
		elseif($flag=="O")	$date_format = "d\<\b\\r\>M";
		elseif($flag=="P")	$date_format = "d/m H:i";
		elseif($flag=="Q")	$date_format = "d/M/y";
		elseif($flag=="R")	$date_format = "m/y";
		elseif($flag=="S")	$date_format = "Y-m";
		elseif($flag=="U")	$date_format = "d-m-Y";
		elseif($flag=="T")	$date_format = "d M\<\b\\r\>D";
		else $date_format = "d/m/y";

		$dt = date($date_format, $time_val);
	}

	return $dt;
}

function GetAddImageString($url, $title='add new')
{
	$str = '<a href="'.$url.'" title="'.$title.'">'.ADD_RECORD_IMG.'</a>';
	return $str;
}

function GetEditImageString($url)
{
	$str = '<a href="$url">'.EDIT_IMG.'</a>';
	return $str;
}

function GetRankImageString($mode, $fld="", $fld_val="")
{
	$str = '<a href="#" onclick="ChangeRank(\'$mode\', \'$fld\', \'$fld_val\');">'.RANK_IMG.'</a>';
	return $str;
}

function GetFilterImageString($frm='frm_filter')
{
	$str = "<a href='#' onclick=\"ToggleFilterVisibiltity('$frm'); return false;\">" . FILTER_IMG . "</a>";
	return $str;
}

function GetStatusImageString($mode, $status, $id, $ajax_flag=true)
{
	$str = "";
	if($ajax_flag)
	{
	
		if($status=="A") $str = '<button class="btn btn-success btn-xs" onClick="ChangeStatus(this, \''.$mode.'\',\'I\',\''.$id.'\'); return false;"><i class="fa fa-check"></i></button>';
		else if($status=='P') $str = '<button class="btn btn-success btn-xs" onClick="ChangeStatus(this, \''.$mode.'\',\'A\',\''.$id.'\'); return false;"><i class="fa fa-check"></i></button>';
		else $str = '<button class="btn btn-danger btn-xs" onClick="ChangeStatus(this, \''.$mode.'\',\'A\',\''.$id.'\'); return false;"><i class="fa fa-remove"></i></button>';

//		if($status=="A") $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','I','$id'); return false;\">" . ACTIVE_IMG . "</a>";
//		else if($status=='P') $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','A','$id'); return false;\">" . PENDING_IMG . "</a>";
//		else $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','A','$id'); return false;\">" . INACTIVE_IMG . "</a>";
	}
	else
	{
		if($status=="A") $str = '<i class="fa fa-check"></i>';
		else if($status=='P') $str = '<i class="fa fa-check"></i>';
		else $str = '<i class="fa fa-remove"></i>';
	}

	return $str;
}

function GetStatusImageString3($mode, $status, $id, $ajax_flag=true)
{
	$str = "";
	if($ajax_flag)
	{
	
		if($status=="N") $str = '<button class="btn btn-danger btn-xs" onClick="ChangeStatus3(this, \''.$mode.'\',\'Y\',\''.$id.'\'); return false;"><i class="fa fa-remove"></i></button>';
		else if($status=='P') $str = '<button class="btn btn-success btn-xs" onClick="ChangeStatus3(this, \''.$mode.'\',\'A\',\''.$id.'\'); return false;"><i class="fa fa-check"></i></button>';
		else $str = '<button class="btn btn-success btn-xs" onClick="ChangeStatus3(this, \''.$mode.'\',\'N\',\''.$id.'\'); return false;"><i class="fa fa-check"></i></button>';

//		if($status=="A") $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','I','$id'); return false;\">" . ACTIVE_IMG . "</a>";
//		else if($status=='P') $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','A','$id'); return false;\">" . PENDING_IMG . "</a>";
//		else $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','A','$id'); return false;\">" . INACTIVE_IMG . "</a>";
	}
	else
	{
		if($status=="N") $str = '<i class="fa fa-check"></i>';
		else if($status=='P') $str = '<i class="fa fa-check"></i>';
		else $str = '<i class="fa fa-remove"></i>';
	}

	return $str;
}


function GetStatusImageString2($mode, $status, $id, $ajax_flag=true)
{//echo $mode;
	$str = "";
	if($ajax_flag)
	{
	
		if($status=="A") $str = '<button class="btn btn-success btn-xs" onClick="ChangeStatus2(this, \''.$mode.'\',\'I\',\''.$id.'\'); return false;"><i class="fa fa-check"></i></button>';
		else if($status=='P') $str = '<button class="btn btn-success btn-xs" onClick="ChangeStatus2(this, \''.$mode.'\',\'A\',\''.$id.'\'); return false;"><i class="fa fa-check"></i></button>';
		else $str = '<button class="btn btn-danger btn-xs" onClick="ChangeStatus2(this, \''.$mode.'\',\'A\',\''.$id.'\'); return false;"><i class="fa fa-remove"></i></button>';

//		if($status=="A") $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','I','$id'); return false;\">" . ACTIVE_IMG . "</a>";
//		else if($status=='P') $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','A','$id'); return false;\">" . PENDING_IMG . "</a>";
//		else $str = "<a href='#' onClick=\"ChangeStatus(this, '$mode','A','$id'); return false;\">" . INACTIVE_IMG . "</a>";
	}
	else
	{
		if($status=="A") $str = '<i class="fa fa-check"></i>';
		else if($status=='P') $str = '<i class="fa fa-check"></i>';
		else $str = '<i class="fa fa-remove"></i>';
	}

	return $str;
}

function GetDisplayImageString($url, $status, $id, $ajax_flag=true)
{
	$str = "";

	if($ajax_flag)
	{
		if($status=="Y") $str = "<a href='#' onClick=\"ChangeStatus('$url','N','$id'); return false;\">" . ACTIVE_IMG . "</a>";// verif
		else if($status=='P') $str = "<a href='#' onClick=\"ChangeStatus('$url','Y','$id'); return false;\">" . PENDING_IMG . "</a>";
		else $str = "<a href='#' onClick=\"ChangeStatus('$url','Y','$id'); return false;\">" . INACTIVE_IMG . "</a>";	// un-verified
	}
	else
	{
		if($status=="Y") $str = ACTIVE_IMG;// verif
		else if($status=='P') $str = PENDING_IMG;
		else $str = INACTIVE_IMG;	// un-verified
	}

	return $str;
}

function GetFeaturedImageString($url, $status, $id)
{
	$str = "";

	if($status=="Y")
		$str = "<a href='#' onClick=\"ChangeStatus('$url','N','$id'); return false;\">" . FEATURED_IMG . "</a>";
	else
		$str = "<a href='#' onClick=\"ChangeStatus('$url','Y','$id'); return false;\">" . UNFEATURED_IMG . "</a>";

	return $str;
}

function GetDeleteImageString($type, $url)
{
	$str = "<a href='#' onClick=\"return ConfirmDelete('$type', '$url');\">" . DELETE_IMG . "</a>";	
	return $str;
}

function IsExistFile($file, $path)
{
	$file = trim($file);
	$path = trim($path);
	
	if( ($file != "") && (strtoupper($file) != "NA") )
	{
		$f = $path . $file;
		//echo($f);
		if(file_exists($f))
			return 1;
	}

	return 0;
}

function DeleteFile($file, $path)
{
	$file = trim($file);
	$path = trim($path);
	
	if( ($file != "") && (strtoupper($file) != "NA") )
	{
		$f = $path . $file;
		if(file_exists($f))
			unlink ($f);
	}
}

function DisplayFormattedArray($arr)
{
	echo "<pre>";
	print_r($arr);
	echo "</pre>";
}

function NormalizeFilename($filename, $newname="")
{
	$filename = trim($filename);
	$pos = strrpos($filename, ".");
	$str_nm = (trim($newname!=""))? $newname: substr($filename,0,$pos);
	$str_ext = substr($filename,$pos);
	
	$invalid_chars=array('`','=',' ','\\','[',']',';','\'',',','/','~','!','@','#','$','%','^','&','*','(',')','|','{','}',':','\"','<','>','?');

	foreach($invalid_chars as $I)
		$str_nm = str_replace($I, "-", $str_nm);

	$str_nm .= $str_ext;
	return $str_nm;
}

function ConvertFromYMDtoDMY($ymd_date, $tmode = false)
{
	$year = $mnth = $days = $hour = $mins = $secs = 0;
	
	if($ymd_date=="") return $ymd_date;
	elseif($ymd_date == "0000-00-00 00:00:00" || $ymd_date == "0000-00-00") return "";
	
	if($tmode) // time also included
	{
		$t_arr = explode(' ', $ymd_date);
		if(count($t_arr) < 2) return "";
		
		$ymd_date = $t_arr[0];
		$time_str = $t_arr[1];
		
		$tm_arr = explode(':', $time_str);
		if(count($tm_arr) < 3) return "";
		
		$hour = $tm_arr[0];
		$mins = $tm_arr[1];
		$secs = $tm_arr[2];
	}

	$dt_arr = explode('-', $ymd_date);
	if(count($dt_arr) < 3) return "";

	$year = $dt_arr[0];
	$mnth = $dt_arr[1];
	$days = $dt_arr[2];
	
	if($tmode)
		$dmy_date = $days."-".$mnth."-".$year." ".$hour.":".$mins.":".$secs;
	else
		$dmy_date = $days."-".$mnth."-".$year;

	return $dmy_date;
}

function ConvertFromDMYToYMD($dmy_date, $tmode=false)
{
	$year = $mnth = $days = $hour = $mins = $secs = 0;

	if(trim($dmy_date) == "") return $dmy_date;
	elseif($dmy_date == "0000-00-00 00:00:00" || $dmy_date == "0000-00-00") return "";

	if($tmode) // time also included
	{
		$t_arr = explode(' ', $dmy_date);
		if(count($t_arr) < 2) return "";

		$dmy_date = $t_arr[0];
		$time_str = $t_arr[1];
		
		$tm_arr = explode(':', $time_str);
		if(count($tm_arr) < 3) return "";

		$hour = $tm_arr[0];
		$mins = $tm_arr[1];
		$secs = $tm_arr[2];
	}

	$dt_arr = explode('-', $dmy_date);
	if(count($dt_arr) < 3) return "";

	$days = $dt_arr[0];
	$mnth = $dt_arr[1];
	$year = $dt_arr[2];
	
	if($tmode)
		$ymd_date = $year."-".$mnth."-".$days." ".$hour.":".$mins.":".$secs;
	else
		$ymd_date = $year."-".$mnth."-".$days;

	return $ymd_date;
}

function ParseStringForSQL($sqlstr)
{
	$tmp_str = trim($sqlstr);
	$tmp_str = stripslashes($tmp_str);
	$tmp_str = str_replace("'", "''", $tmp_str);
	$tmp_str = str_replace('\\', '\\\\', $tmp_str);
	return $tmp_str;
}

function CheckForXSS($string)
{
	$str = '';
	$x = array('onblur','onchange','onclick','ondblclick','onfocus','onkeydown','onkeypress','onkeyup','onmousedown','onmousemove','onmouseout','onmouseover','onmouseup','onreset','onselect','onsubmit');
	$str = str_replace($x,"",$string);

	return $str;
}
function db_input($string)
{
	$string = CheckForXSS($string);
	//return (get_magic_quotes_gpc())? htmlspecialchars(addslashes($string)): htmlspecialchars(addslashes($string));
	return htmlspecialchars(addslashes($string));
}

function db_input2($string)
{
	$string = CheckForXSS($string);
	//return (get_magic_quotes_gpc())? htmlspecialchars(addslashes($string)): htmlspecialchars(addslashes($string));
	return htmlspecialchars(addslashes($string));
}

function db_output($string) 
{
	$string = trim($string);
	return htmlspecialchars($string, ENT_QUOTES);
}

function db_output2($string) 
{
	$string = trim($string);
	//if(!get_magic_quotes_gpc()) $string = stripslashes($string);
	$string = stripslashes($string);
	return htmlspecialchars_decode($string, ENT_QUOTES);
}

//////////////////// GETS THE SUBSTRING B4 THE 1st OCCURENCE OF A REGULAR EXPRESSION 
function GetBefore($str, $symb)// $str = STRING TO BE EVALUATED; $symb = REGULAR EXPRESSION
{
	$x = strpos($str, $symb);	
	$ans = ($x<>0)? substr($str, 0, $x): $str;

	return $ans;
}

//////////////////// GETS THE SUBSTRING AFTER THE Last OCCURENCE OF A REGULAR EXPRESSION 
function GetAfterLast($str, $symb)// $str = STRING TO BE EVALUATED; $symb = REGULAR EXPRESSION
{
	$x = strrchr($str, $symb);
	$ans = substr($x, 1);

	return $ans;
}

function GetAfterFirst($str, $symb)// $str = STRING TO BE EVALUATED; $symb = REGULAR EXPRESSION
{
	$x = strchr($str, $symb);
	$ans = substr($x, 1);

	return $ans;
}


function Greet($nm)
{
	$msg="";
	$T=date("H");
	
	if($T>24) $T=$T%24;
		
	if($T<12)	$msg = "Good Morning";
	else if($T<16)	$msg = "Good Afternoon";
	else	$msg = "Good Evening";

	return $msg . ' ' . ucwords($nm); //  . "!";
}

function Delay($number=100)
{
	for($i=0; $i < $number; $i++);
}

function FormatNumber($number, $pad_len=0, $mode='int') // int: international; ind: indian
{
	$sign = ($number < 0)? '-': '';
	$number = abs($number);
	
	if($mode == 'ind')
		$number = exp_to_dec($number);

	$dot = 	strrpos($number, ".");
	$int_buffer = array();

	if($dot===false)
	{
		$int_part  = $number;
		$deci_part = "";
	}
	else
	{
		$int_part = substr($number, 0, $dot);
		$deci_part = substr($number, $dot+1);
	}
	
	// echo '['.$mode . ' ' .$int_part.' . '.$deci_part.']<br>';

	if($pad_len > 0)
	{
		if($deci_part!='')
		{
			$deci_part_str = round('0.'.$deci_part, $pad_len);

			if($deci_part_str >= 1) // decimals have rounded up to 1 => increment integer part...
				$int_part++;
				
			$deci_part = substr($deci_part_str, 2);// , $dot+1);
		}
	}

	if($mode=='ind')
	{
		$len = strlen($int_part);
		for($i=$len-1; $i >= 0; $i--)
			$int_buffer[$i] = substr($int_part, $i, 1);
		
		$i=0;
		$int_part = "";
		foreach($int_buffer as $digit)
		{		
			$int_part = ( ($i==3) || ($i==5) || ($i==7) || ($i==9) ) ? $digit . "," . $int_part: $int_part = $digit . $int_part;			
			$i++;
		}
	}
	else if($mode == 'int')
	{
		$int_part = number_format($int_part);
	}

	$number = $int_part;
	
	if($pad_len > 0)
		$number .=  "." . str_pad($deci_part, $pad_len, "0");

	return $sign . $number;		
}

function DateDiff($date1, $date2, $mode='1')
{
	list($yr1, $mnt1, $day1) = explode('-', $date1);
	
	$xx=gmmktime ( 0, 0, 0, $mnt1,$day1,$yr1);
		
	list($yr2, $mnt2, $day2) = explode('-', $date2);	
	$xy = gmmktime(0, 0, 0, $mnt2, $day2, $yr2);
	
	$diff=$xy-$xx;
	$min=$diff/60;
	$hr=$min/60;
	$day=$hr/24;
	
	if($mode == '2')
	{
		$month_arr = array(1=>31, 2=>28, 3=>31, 4=>30, 5=>31, 6=>30, 7=>31, 8=>31, 9=>30, 10=>31, 11=>30, 12=>31);
		$y = $yr2 - $yr1;
		$m = $mnt2 - $mnt1;
		
		if($m < 0)
		{
			$m = 12 + $m;
			$y -= 1;
		}
			
		$d = $day2 - $day1;
		
		if($d < 0)
		{
			$mnt1 = ltrim($mnt1, '0');

			$_adj = $month_arr[$mnt1];			
			if($mnt1==2 && IsLeapYear($yr1)) // if start month is Feb and is a Leap Year
				$_adj += 1;
			
			$d = $_adj + $d;			
			$m -= 1;
		}
	
		// build textual parts for years, months, days
		$y_txt = '';
		if($y) {
			if($y > 1) $y_txt = $y . " yr ";
			else $y_txt = "1 yr ";
		}

		$m_txt = '';
		if($m) {
			if($m > 1) $m_txt = $m . " mnths ";
			else $m_txt = "1 mnth ";
		}

		$d_txt = '';
		if($d) {
			if($d > 1) $d_txt = $d . " days ";
			else $d_txt = "1 day ";
		}
		
		if($y_txt != '')
			$m_txt = "," . $m_txt;
			
		if($m_txt != '')
			$d_txt = "," . $d_txt;

		
		$ret_val = $y_txt . $m_txt . $d_txt;
	}
	else
		$ret_val = $day;
		
	return $ret_val;
}

//updated function DateDiff 2024-11-06

// function DateDiff($date1, $date2, $mode = '1')
// {
//     // Convert the date strings into DateTime objects
//     $dt1 = new DateTime($date1);
//     $dt2 = new DateTime($date2);

//     // Get the difference as a DateInterval object
//     $interval = $dt1->diff($dt2);

//     if ($mode == '2') {
//         // Get the years, months, and days difference
//         $y = $interval->y;
//         $m = $interval->m;
//         $d = $interval->d;

//         // Format the output with plural or singular terms
//         $y_txt = ($y > 0) ? $y . " yr" . ($y > 1 ? "s" : "") . " " : "";
//         $m_txt = ($m > 0) ? $m . " mnth" . ($m > 1 ? "s" : "") . " " : "";
//         $d_txt = ($d > 0) ? $d . " day" . ($d > 1 ? "s" : "") : "";

//         // Combine texts, using commas where appropriate
//         $ret_val = trim($y_txt . $m_txt . $d_txt);
//     } else {
//         // Calculate the total days difference for mode 1
//         $ret_val = $interval->days;
//     }

//     return $ret_val;
// }

function IsLeapYear($yr)
{
	return ($yr%4==0 && $yr%100!=0)? true: false;
}

function DateTimeAdd($date, $dd=0, $mm=0, $yy=0, $hh=0, $nn=0, $ss=0, $format="Y-m-d H:i:s")
{
	$d = date("Y-m-d H:i:s", strtotime($date));
	
	//echo $d . " ($dd, $mm, $yy) <br>";	
	$t_arr = explode(' ', $d);
	$date_str = $t_arr[0];
	$time_str = $t_arr[1];
		
	$tm_arr = explode(':', $time_str);
	$hour = $tm_arr[0];
	$mins = $tm_arr[1];
	$secs = $tm_arr[2];

	$dt_arr = explode('-', $date_str);
	$year = $dt_arr[0];
	$mnth = $dt_arr[1];
	$days = $dt_arr[2];

//	echo "mktime($hour, $mins, $secs, ($mnth + $mm), ($days + $dd), ($year + $yy)) <br>";
	$t = mktime(($hour + $hh), ($mins + $nn), ($secs + $ss), ($mnth + $mm), ($days + $dd), ($year + $yy));
	
	if(empty($format)) $format = "Y-m-d H:i:s";		
	$date = date($format, $t);

	return $date;
}

function NewlinesToBR($str, $replace_str='<br />')
{
	return preg_replace("/(\r\n)+|(\n|\r)+/", $replace_str, $str); 
}

function GetRelativeDateDesc($date)
{
	$str = 'Today';
	$d = DateDiff($date, TODAY);
	
	if($d == 1) $str = 'yesterday';
	else if($d > 1) $str = $d . ' days ago';
	else if($d == -1) $str = 'tomorrow';
	else if($d < -1) $str = abs($d) . ' days ahead';
	
	return $str;
}

//////////////////////////////////////////////////////////////////////////////////////////////////////////
function check_inject($sql_in) 
{
	if (strstr($sql_in,'/*') || strstr($sql_in,'--') || stristr($sql_in,'<script>') || stristr($sql_in,'</script>')) 
		return false;
		
	return true;
}

function shuffle_assoc(&$array) 
{
	if (count($array)>1) //$keys needs to be an array, no need to shuffle 1 item anyway
	{ 
		$keys = array_rand($array, count($array));
		
		foreach($keys as $key)
			$new[$key] = $array[$key];
		
		$array = $new;
	}
	
	return true; //because it's a wannabe shuffle(), which returns true
}

function input_check_mailinj($value)
{
   # mail adress(ess) for reports...
   //$report_to = "contactus@teaminertia.com";

   # array holding strings to check...
   $suspicious_str = array("content-type:", "charset=", "mime-version:", "content-transfer-encoding:", "multipart/mixed", "bcc:");

   // remove added slashes from $value...
   $value = stripslashes($value);

   foreach($suspicious_str as $suspect)
   {
	   # checks if $value contains $suspect (case-insensitive)...
	   if(stripos(strtolower($value), strtolower($suspect)) !== false)
       {
           $ip = (empty($_SERVER['REMOTE_ADDR'])) ? 'empty' : $_SERVER['REMOTE_ADDR']; // replace this with your own get_ip function...
           $rf = (empty($_SERVER['HTTP_REFERER'])) ? 'empty' : $_SERVER['HTTP_REFERER'];
           $ua = (empty($_SERVER['HTTP_USER_AGENT'])) ? 'empty' : $_SERVER['HTTP_USER_AGENT'];
           $ru = (empty($_SERVER['REQUEST_URI'])) ? 'empty' : $_SERVER['REQUEST_URI'];
           $rm = (empty($_SERVER['REQUEST_METHOD'])) ? 'empty' : $_SERVER['REQUEST_METHOD'];

           die('Script processing cancelled: Your request contains text portions that are ' .
               'potentially harmful to this server. <em>Your input has not been sent!</em> Please use your ' .
               'browser\'s `back`-button to return to the previous page and try refreshing your input.</p>');
       }
   }
}

function CheckSPAM($string)
{
	/* $len=strlen($string);
	$tmp = "";

	for($i=0;$i<=$len;$i++)
	{
		$c=substr($string,$i,1);
		if( (ord($c)>=0 && ord($c)<=127) || ord($c)==156) $tmp .= $c;
		elseif(ord($c)==146)	$tmp .= chr(39);
		else	return 0;
	}

	return $tmp; */
	
	$len=strlen($string);

	for($i=0;$i<=$len;$i++)
	{
		$c=substr($string,$i,1);
		if( (ord($c)>=0 && ord($c)<=127) || ord($c)==156 ) {}
		else
			return false;	
	}
	return true;
}

function GetFolderFileArr($DIR_UPLOAD, $DIR_PATH, $mode=0)
{
	$image_arr = array();
	
	$dir_resource = opendir($DIR_UPLOAD);
	
	for($i=0; $file_name = readdir($dir_resource);)
		if(($file_name!=".") && ($file_name!="..") && (strtolower($file_name)!="thumbs.db") && file_exists($DIR_UPLOAD . $file_name))
			$image_arr[$i++] = $file_name;

	closedir($dir_resource);
	
	return $image_arr;
}

function EnsureValidMode($mode, $valid_modes, $default_mode)
{
	if(empty($mode) || !in_array($mode, $valid_modes))
		$mode = $default_mode;
		
	return $mode;
}

function Str2Arr($str)
{
	$arr = array();

	for($i=0; $i < strlen($str); $i++)
		$arr[$i] = substr($str, $i, 1);
		
	return $arr;
}

function GetFileName($filedir)
{
	$dir = opendir($filedir);

	while ($file_name = readdir($dir)) 
		if($file_name!="." && $file_name!="..")
			return $file_name;
}

// formats a floating point number string in decimal notation, supports signed floats, also supports non-standard formatting e.g. 0.2e+2 for 20
// e.g. '1.6E+6' to '1600000', '-4.566e-12' to '-0.000000000004566', '+34e+10' to '340000000000'
// Author: Bob
function exp_to_dec($float_str)
{
    // make sure its a standard php float string (i.e. change 0.2e+2 to 20)
    // php will automatically format floats decimally if they are within a certain range
    $float_str = (string)((float)($float_str));

    // if there is an E in the float string
    if(($pos = strpos(strtolower($float_str), 'e')) !== false)
    {
        // get either side of the E, e.g. 1.6E+6 => exp E+6, num 1.6
        $exp = substr($float_str, $pos+1);
        $num = substr($float_str, 0, $pos);
       
        // strip off num sign, if there is one, and leave it off if its + (not required)
        if((($num_sign = $num[0]) === '+') || ($num_sign === '-')) $num = substr($num, 1);
        else $num_sign = '';
        if($num_sign === '+') $num_sign = '';
       
        // strip off exponential sign ('+' or '-' as in 'E+6') if there is one, otherwise throw error, e.g. E+6 => '+'
        if((($exp_sign = $exp[0]) === '+') || ($exp_sign === '-')) $exp = substr($exp, 1);
        else trigger_error("Could not convert exponential notation to decimal notation: invalid float string '$float_str'", E_USER_ERROR);
       
        // get the number of decimal places to the right of the decimal point (or 0 if there is no dec point), e.g., 1.6 => 1
        $right_dec_places = (($dec_pos = strpos($num, '.')) === false) ? 0 : strlen(substr($num, $dec_pos+1));
        // get the number of decimal places to the left of the decimal point (or the length of the entire num if there is no dec point), e.g. 1.6 => 1
        $left_dec_places = ($dec_pos === false) ? strlen($num) : strlen(substr($num, 0, $dec_pos));
       
        // work out number of zeros from exp, exp sign and dec places, e.g. exp 6, exp sign +, dec places 1 => num zeros 5
        if($exp_sign === '+') $num_zeros = $exp - $right_dec_places;
        else $num_zeros = $exp - $left_dec_places;
       
        // build a string with $num_zeros zeros, e.g. '0' 5 times => '00000'
        $zeros = str_pad('', $num_zeros, '0');
       
        // strip decimal from num, e.g. 1.6 => 16
        if($dec_pos !== false) $num = str_replace('.', '', $num);
       
        // if positive exponent, return like 1600000
        if($exp_sign === '+') return $num_sign.$num.$zeros;
        // if negative exponent, return like 0.0000016
        else return $num_sign.'0.'.$zeros.$num;
    }
    // otherwise, assume already in decimal notation and return
    else return $float_str;
}

function ValidateNumber($num, $default='0')
{
	if(!is_numeric($num))
		$num = $default;
	
	return $num;		
}

function th($number, $flag="")
{
	$suffix = "";
	
	$last_digit = substr($number, -1);
	
	if($last_digit == "1")
		$suffix = "st";
	elseif($last_digit == "2")
		$suffix = "nd";
	elseif($last_digit == "3")
		$suffix = "rd";
	else
		$suffix = "th";		
	
	if($flag == "A")
		$suffix = "<sup>" . $suffix . "</sup>";
		
	return $number . $suffix;
}

function DownloadFile($PATH, $UPLOAD, $file_name)
{
	header("Pragma: public");
	header("Expires: 0");
	header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
	header("Content-Type: application/force-download");
	header("Content-Type: application/octet-stream");
	header("Content-Type: application/download");
	header("Content-Disposition: attachment; filename=".basename($PATH.$file_name).";");
	header("Content-Transfer-Encoding: binary");
	header("Content-Length: ".filesize($UPLOAD.$file_name));
	readfile($PATH.$file_name);
	exit();
}

function GoHome($err_msg='')
{
	if($err_msg!='')
	{
		$_SESSION[PROJ_SESSION_ID]->info = $err_msg;
		Delay();
	}
	
	header("location: home.php");
	exit;
}

function GetOut($err_msg='')
{
	if($err_msg!='')
	{
		$_SESSION[PROJ_SESSION_ID]->info = $err_msg;
		Delay();
	}
	
	header("location: logout.php");
	exit;
}

function SetSessionInfo($str)
{
	global $sess_info, $lbl_display;
	$sess_info = $str;
	$lbl_display = ($sess_info!="")? '': 'none';
}

function WriteFile($file_name, $file_str, $permission='w+')
{
	$handle = fopen(PRINT_UPLOAD.$file_name, $permission);
	fwrite($handle, $file_str);
	fclose($handle);
}

function PrintMultiLine($str, $contd=1, $limit=40)
{
	$print_str = '';
	$str = trim($str);
	
	if($str != '')
	{
		$len = strlen($str);
		$x_str = ($len > $limit)? substr($str, 0, $limit): $str;
		$print_str = $x_str.NEWLINE;

		
		if($contd)
		{
			$limit -= 3;
			$contd_str = ' ..';
		}
		else
			$contd_str = '';
			
		if($len > $limit)
			for($a = $limit+3; $a < $len; $a += $limit)
				$print_str .= $contd_str.substr($str, $a, $limit).NEWLINE;
	}
	
	return $print_str;
}

function SearchFromMemory($flag, $disp_url)
{
	global $_SESSION;
	$url_str = $disp_url;
	
	if(isset($_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$flag]))
	{
		$srch_ctrl_arr = $_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$flag];
		$url_str = $disp_url."?srch_mode=QUERY";
			
		foreach($srch_ctrl_arr as $ctrl_nm=>$ctrl_val)
		{
			if($ctrl_nm == "srch_mode" || $ctrl_nm == "FORM")
				continue;
		
			$url_str .= "&" . $ctrl_nm . "=" . $ctrl_val;
		}
	}

	header("location: " . $url_str);
	exit;
}

function GenerateSQLInsert($tbl, $q)
{
	$str = '';

	$r = sql_query($q, 'COM.2687');
	for($i=1; $assoc = sql_fetch_assoc($r); $i++)
	{
		$str .= 'insert into '.$tbl.' values (';
	
		$fld_i = 0;
		foreach($assoc as $val)
		{
			if($fld_i++) $str .= ',';
			$str .= '"'.db_input($val).'"';
		}
	
		$str .= ');'.NEWLINE;
	}
	
	return $str;
}

function DFA($arr)
{
	echo "<pre>";
	print_r($arr);
	echo "</pre>";
}

function EnsureValueUBound($val, $ubound=9999)
{
	$val = floatval($val);
	
	if($val > $ubound)
		$val = 0; // $ubound;
	
	return $val;
}

function TimeDiff($dt1, $dt2, $timestamp=false, $mode='m')
{
	if(!$timestamp)
	{
		$t1 = strtotime($dt1);
		$t2 = strtotime($dt2);
	}
	else
	{
		$t1 = $dt1;
		$t2 = $dt2;
	}
		
	$secs = $t1 - $t2;

	if($mode == 's')
		$x = $secs;
	else if($mode == 'm')
	{
		$mins = $secs/ 60;
		$x = $mins;
	}
	else if($mode == 'h')
	{
		$mins = $secs/ 60;
		$hrs = $mins/60;
		$x = $hrs;
	}
	else if($mode == 'd')
	{
		$mins = $secs/ 60;
		$hrs = $mins/60;
		$day = $hrs/24;
		$x = $day;
	}
	
	return $x;
}

function format_uptime($seconds) 
{
	$secs = intval($seconds % 60);
	$mins = intval($seconds / 60 % 60);
	$hours = intval($seconds / 3600 % 24);
	$days = intval($seconds / 86400);
	$uptimeString = '';
	
	if ($days > 0) 
	{
		$uptimeString .= $days;
		$uptimeString .= (($days == 1) ? " day" : " days");
	}

	if ($hours > 0) 
	{
		$uptimeString .= (($days > 0) ? ", " : "") . $hours;
		$uptimeString .= (($hours == 1) ? " hour" : " hours");
	}

	if ($mins > 0) 
	{
		$uptimeString .= (($days > 0 || $hours > 0) ? ", " : "") . $mins;
		$uptimeString .= (($mins == 1) ? " minute" : " minutes");
	}
	
	if ($secs > 0) 
	{
		$uptimeString .= (($days > 0 || $hours > 0 || $mins > 0) ? ", " : "") . $secs;
		$uptimeString .= (($secs == 1) ? " second" : " seconds");
	}

	return $uptimeString;
}

function ClearFolder($filedir) 
{ 
	$dir = opendir($filedir);

	while ($file_name = readdir($dir)) 
		if($file_name!="." && $file_name!="..")
			unlink ($filedir . $file_name);
}

function BackupDB($file_name)
{
	// cleanup old backups
	if(!function_exists('DeletePDF')) {
		function DeletePDF($dir) {
			if(is_dir($dir)) {
				$dh = opendir($dir);
				while(($f = readdir($dh)) !== false) {
					if($f === '.' || $f === '..') continue;
					@unlink($dir . $f);
				}
				closedir($dh);
			}
		}
	}

	DeletePDF(BACKUP_UPLOAD);
	system('mysqldump -u'.DB_USERNAME.' -p'.DB_PASSWORD.' '.DB_NAME.' | gzip > '.BACKUP_UPLOAD.$file_name,$done);
}

function CheckSqlTables(&$msg, $fast = true, $return_text=true) 
{
	global $table_count;
	$is_corrupted = false;
	$msg = "";
	
	$q = "show tables";
	$r = sql_query($q, 'UTL_CD.77');
	$table_count = sql_num_rows($r);
	if ((!$r || $table_count <= 0) && $return_text)
		$msg = '<tr><td colspan="5" class="err">Could not iterate database tables</td></tr>';
	
	$checktype = "";
	if ($fast)
		$checktype = "FAST";

	for($i=1; list($table_name) = sql_fetch_row($r); $i++)
	{
		$q1 = "check table $table_name $checktype";
		$r1 = sql_query($q1, 'UTL_CD.92');

		if ((!$r1 || sql_num_rows($r1) <= 0) && $return_text)
		{
			$msg = '<tr><td colspan="5" class="err">Could not status for table '.$table_name.'</td></tr>';
			continue;
		}

		# Seek to last row (use mysqli_data_seek on result resource)
		if(function_exists('mysqli_data_seek') && is_object($r1)) {
			mysqli_data_seek($r1, max(0, sql_num_rows($r1)-1));
			$a = sql_fetch_assoc($r1);
		} else {
			# fallback - iterate to last row
			$a = false;
			while($tmp = sql_fetch_assoc($r1))
				$a = $tmp;
		}
		
		$chk_str = '&nbsp;';
		$css = '';
		if($a['Msg_type'] != "status")
		{
			$css = 'red';
			$chk_str = '<input type="checkbox" name="chk[]" id="chk_'.$i.'" value="'.$table_name.'">';
			$is_corrupted = true;
		}
		
		if($return_text)
		{
			$msg .= '<tr>';
			$msg .= '<td align="right" class="'.$css.'">'.$i.'.</td>';
			$msg .= '<td align="center" class="'.$css.'">'.$chk_str.'</td>';
			$msg .= '<td class="'.$css.'"><label for="chk_'.$i.'">'.$table_name.'</label></td>';
			$msg .= '<td align="center" class="'.$css.'">'.$a['Msg_type'].'</td>';
			$msg .= '<td class="'.$css.'">'.$a['Msg_text'].'</td>';
			$msg .= '</tr>';
		}
	}
	
	return $is_corrupted;
}

function ForceOut($err=false)
{
	$str = ($err===false)? '': '?err='.$err;
	session_destroy(); // destroy all data in session
	header("location:index.php".$str);
	exit;
}

function Passwordify($password)
{
	$passarr = array();	
	$passarr[0] = substr($password,0,8);
	$passarr[1] = substr($password,8,8);
	$passarr[2] = substr($password,16,8);
	$passarr[3] = substr($password,24,8);
	$passarr[4] = substr($password,32,8);
	$passarr[5] = substr($password,40,8);
	$passarr[6] = substr($password,48,8);
	$passarr[7] = substr($password,56,8);
	$passarr[8] = substr($password,64,4);

	$ptrarr = array();
	$ptrarr[0] = substr($passarr[8],0,1);
	$ptrarr[1] = substr($passarr[8],1,1);
	$ptrarr[2] = substr($passarr[8],2,1);
	$ptrarr[3] = substr($passarr[8],3,1);
	
	$k=1;
	$genpass = array();
	foreach($ptrarr as $key=>$value)
	{
		$genpass[$value] = $passarr[$key+$k];
		$k++;
	}
				
	$password = $genpass[1].$genpass[2].$genpass[3].$genpass[4];
	
	return $password;
}

function LogAttempt($user_name, $log_type, $fail_str)
{
	$now = NOW;
	$hostaddress = gethostbyaddr($_SERVER['REMOTE_ADDR']);
	$log_str = ($log_type=='S')? 'Login Successful': 'Login Failed';
	
	$q = "insert into log_signin values('$user_name', '$now', '$hostaddress', '".session_id()."', '$log_str', '$fail_str', '$log_type')";
	$r = sql_query($q, 'GNC.216');
}

function ChangeStatus($url, $id, $status, $desc_str, $tbl, $pk_fld)
{
	$result = false;

	$q = 'update '.$tbl.' set cStatus=\''.$status.'\' where '.$pk_fld.'='.$id;
	$r = sql_query($q, 'GEN.1085');

	if(true) // sql_affected_rows())
	{
		$rstr = ($status=='A')? $desc_str." record has been activated": $desc_str." record has been blocked";
		$str = GetStatusImageString($url, $status, $id);	
		$result = "1~$str~$rstr";
	}

	return $result;
}

function GetImageString($url, $title, $img, $extra='')
{
	$str = '<div style="float:right;padding:0px 2px;margin:0px 2px;"><a href="'.$url.'" title="'.$title.'" '.$extra.'><img src="'.IMAGE_PATH.$img.'" alt="'.$title.'" border="0" align="absmiddle"></a></div>';
	return $str;
}
function UpdateLog($file_name, $str)
{
	// Ensure PRINT_UPLOAD is defined; fallback to a sensible uploads/print path in public if not
	$path = defined('PRINT_UPLOAD') ? PRINT_UPLOAD : (rtrim(dirname(__DIR__), "\/\\") . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'print' . DIRECTORY_SEPARATOR);
	if (!is_dir($path)) {
		@mkdir($path, 0755, true);
	}
	$full = $path . $file_name;
	$handle = @fopen($full, 'a');
	if ($handle === false) return false;
	@fwrite($handle, $str);
	@fclose($handle);
	return true;
}

function GetExportCSVImageString($url, $title='export csv')
{
	$str = '<div style="float:right;padding:0px 2px;margin:0px 2px;"><a href="'.$url.'" title="'.$title.'" target="_blank">'.EXPORT_CSV_RECORD_IMG.'</a></div>';
	return $str;
}

function GetImportCSVImageString($url, $title='export csv')
{
	$str = '<div style="float:right;padding:0px 2px;margin:0px 2px;"><a href="'.$url.'" title="'.$title.'">'.IMPORT_CSV_RECORD_IMG.'</a></div>';
	return $str;
}

function GetBarcodeImageString($url, $title='print labels')
{
	$str = '<div style="float:right;padding:0px 2px;margin:0px 2px;"><a href="'.$url.'" title="'.$title.'" target="_blank">'.BARCODE_RECORD_IMG.'</a></div>';
	return $str;
}

function GetIDString($q)
{
	$arr = array();
	$arr[0] = 0;

	$r = sql_query($q, 'GEN.1494');
	while(list($val)=sql_fetch_row($r))
		$arr[$val] = $val;

	return implode(',',$arr);
}
function FillMultiCombo($selected, $ctr, $type, $comp, $values, $fn = "", $class = "box", $combo_type = "KEY_VALUE") //fill the values from an array
{

	$display = ($type <> "COMBO") ? "size=10" : "";

	$str = "<select name='" . $ctr . "[]' id='$ctr' multiple='multiple' class='$class' $display $fn>"; //  

	if (($comp <> "y") && ($comp <> "Y")) {
		if ($comp == '0')
			$str .= "<option value='0' selected> - select - </option>\n";
		elseif ($comp == '-1')
			$str .= "<option value='0'> - Select Hotel - </option>\n";
		elseif ($comp == '2')
			$str .= "<option value='0' selected>MM</option>\n";
		elseif ($comp == '-1')
			$str .= "<option value=''>- Select TID -</option>\n";
		else
			$str .= "";
	}

	if ($combo_type == "KEY_VALUE") {
		foreach ($values as $key_val => $var) {
			$select_str = (isset($selected[$key_val]) && $selected[$key_val] == $key_val) ? "selected" : "";
			$str .= "<option value='$key_val' $select_str> $var</option>";
		}
	} elseif ($combo_type == "KEY_IS_VALUE") {
		foreach ($values as $var) {
			$select_str = (isset($selected[$var]) && $selected[$var] == $var) ? "selected" : "";
			$str .= "<option value='$var' $select_str> $var</option>";
		}
	} elseif ($combo_type == "SPLIT_FOR_KEY_VALUE") {
		foreach ($values as $var) {
			$v = explode("~", $var);
			$key = $v[0];
			$txt = $v[1];

			$select_str = (isset($selected[$key]) && $selected[$key] == $key) ? "selected" : "";
			$str .= "<option value='$key' $select_str> $txt</option>";
		}
	} elseif ($combo_type == "SPLIT_FOR_OPTGROUP") {
		$last = '';
		$j = '1';
		foreach ($values as $varKEY => $varVALUE) {
			if ($last != $varVALUE['OPT_GROUP']) {
				if ($j != '1')
					$str .= '</optgroup>';

				$str .= '<optgroup label="' . $varVALUE['OPT_GROUP'] . '">';

				$last = $varVALUE['OPT_GROUP'];
				$j++;
			}

			$select_str = (isset($selected[$varKEY]) && $selected[$varKEY] == $varKEY) ? "selected" : "";
			$str .= "<option value='$varKEY' $select_str>" . $varVALUE['NAME'] . "</option>";
		}
		if ($j != '1')
			$str .= '</optgroup>';
	}

	$str .= "</select>";
	return $str;
}
function FillRadios($selected, $ctrl, $value_arr, $fn_str='', $mode='B')
{
	$str = '';

	foreach($value_arr as $key=>$txt)
	{
		$ctrl_id = $ctrl.'_'.strtolower($key);
		$chk_str = ($key === $selected)? 'checked': '';

		if($mode=='B') // theme-specific 
			$str .= '<label class="radio-inline" for="'.$ctrl_id.'"><input type="radio" name="'.$ctrl.'" id="'.$ctrl_id.'" value="'.$key.'" '.$chk_str.' '.$fn_str.' /> '.$txt.'</label> ';
		else if($mode=='C') // theme-specific [PMC] // $txt = array('<txt>', '<css>')
		{
			list($txt, $css) = $txt;
			if($key==$selected) $css = $css.'-alt';
			$str .= '<label class="btn '.$css.'" for="'.$ctrl_id.'"><input type="radio" name="'.$ctrl.'" id="'.$ctrl_id.'" value="'.$key.'" '.$chk_str.' '.$fn_str.' style="display:none;" /> '.$txt.'</label> ';
		}
		else
			$str .= '<input type="radio" name="'.$ctrl.'" id="'.$ctrl_id.'" value="'.$key.'" '.$chk_str.' '.$fn_str.' /><label class="label0" for="'.$ctrl_id.'">'.$txt.'</label> ';
		// $str .= '<input type="radio" name="'.$ctrl.'" id="'.$ctrl_id.'" value="'.$key.'" '.$chk_str.' '.$fn_str.'><label class="label0" for="'.$ctrl_id.'">'.$txt.'</label>';
	}

	return $str;
}

function SetupCalendar($date_val, $txt_ctrl, $date_type='D', $clr_flag=true, $txt_flag=false)
{
	$btn_ctrl = 'btn'.substr($txt_ctrl, 3);
	$clr_ctrl = 'clr'.substr($txt_ctrl, 3);
	
	if($txt_flag)
	{
		$btn_ctrl = $txt_ctrl;
	}
	
	if($date_type=='DT') // datetime...
	{
		$format = '%d-%m-%Y %H:%M:00';
		$showtime = 'true';
		$css = 'datetime';
	}
	else
	{
		$format = '%d-%m-%Y';
		$showtime = 'false';
		$css = 'date';
	}
	
	$str = '';	
	$str .= '<input type="text" name="'.$txt_ctrl.'" id="'.$txt_ctrl.'" value="'.$date_val.'" class="'.$css.'" readonly />';
	
	if(!$txt_flag)
		$str .= '<input name="'.$btn_ctrl.'" type="button" id="'.$btn_ctrl.'" value="..." class="date">';
	
	$str .= '<script type="text/javascript">';
	$str .= 'Calendar.setup({inputField:"'.$txt_ctrl.'",ifFormat:"'.$format.'",showsTime:'.$showtime.',button:"'.$btn_ctrl.'",singleClick:true,step:2});';
	$str .= '</script>';
	
	if($clr_flag && !$txt_flag)
		$str .= '<input type="button" name="'.$clr_ctrl.'" id="'.$clr_ctrl.'" value="!" class="date" onClick="this.form.'.$txt_ctrl.'.value=\'\';">';

	return $str;
}

function ParseID($id)
{
	return (is_numeric($id) && !empty($id))? $id: '0';
}

function FillRadioData($selected, $ctrl, $q, $comp='Y', $fn_str="")
{
	$str = '';

	$xtra_arr = array();
	if($comp<>'y'&&$comp<>'Y') 
	{
//		if($comp=='0')
			$xtra_arr['0'] = 'NA';
	}

	foreach($xtra_arr as $key=>$txt)
	{
		$ctrl_id = $ctrl.'_'.strtolower($key);
		$chk_str = ($key == $selected)? 'checked': '';
		$str .= '<input type="radio" name="'.$ctrl.'" id="'.$ctrl_id.'" value="'.$key.'" '.$chk_str.' '.$fn_str.'><label class="label0" for="'.$ctrl_id.'">'.$txt.'</label>';
	}
	
	$r = sql_query($q, 'COM.1573');

	while(list($key,$txt)=sql_fetch_row($r))
	{
		$ctrl_id = $ctrl.'_'.strtolower($key);
		$chk_str = ($key == $selected)? 'checked': '';
		$str .= '<input type="radio" name="'.$ctrl.'" id="'.$ctrl_id.'" value="'.$key.'" '.$chk_str.' '.$fn_str.'><label class="label0" for="'.$ctrl_id.'">'.$txt.'</label>';
	}

	return $str;
}

function empty_date($dt)
{
	$dt = trim($dt);
	return (empty($dt) || $dt=='0000-00-00' || $dt=='0000-00-00 00:00:00')? true: false;
}

function SetCode($x_name, $mode='A', $len=3)
{
	$x_code = '';
	$x_name = trim($x_name);
	
	if($mode=='B') // acronym
	{
	// php: use explode and ensure $x_name is string
	if(!is_string($x_name)) $x_name = (string)$x_name;
	$arr = explode(' ', $x_name);
		for($i=0; ($i < count($arr) && $i < $len); $i++)
			$x_code .= substr($arr[$i], 0, 1);
	}
	else 
	{
		$x_name_len = strlen($x_name);
	
		if($x_name_len > 0)
			$x_code = ($x_name_len > $len)? $x_name.substr(0, $len): $x_name;
	}

	return strtoupper($x_code);
}

function CHK_ARR2Str($chk_arr)
{
	$str = '';
	
	if(count($chk_arr))
	{
		foreach($chk_arr as $x_str=>$x_count)
			$str .= ', '.$x_str;
		
		$str = substr($str, 2);
	}
	
	return $str;
}

function FillRadiosYN($is_selected, $ctrl, $yes_str='Yes', $no_str='No', $width=90, $fn_str='')
{
	$chk_str = ($is_selected)? 'checked': '';

	$str = '<div class="onoffswitch" style="width:'.$width.'px;">';
	$str .= '<input type="checkbox" name="onoffswitch" class="onoffswitch-checkbox" id="myonoffswitch" '.$chk_str.'>';
	$str .= '<label class="onoffswitch-label" for="myonoffswitch">';
	$str .= '<div class="onoffswitch-inner"><div class="onoffswitch-active">'.$yes_str.'</div><div class="onoffswitch-inactive">'.$no_str.'</div></div>';
	$str .= '<div class="onoffswitch-switch" style="right:'.($width-32).'px;"></div>';
	$str .= '</label>';
	$str .= '</div>';

	return $str;
}

function GetPriorityImg($priority)
{
	global $PRIORITY_ARR;
	if(!isset($PRIORITY_ARR[$priority])) $priority = '4';
	return '<img src="./images/icons/priority'.$priority.'.png" align="absmiddle" title="'.$PRIORITY_ARR[$priority].'" />';
}

function FillTime($selected, $ctr, $comp='n', $fn="", $class="", $mode="12") //fill the values from an array
{
	$str = "<select name='$ctr' id='$ctr' class='$class' $fn>"; //  

	if(strtolower($comp)!='y')
		$str .= "<option value='00:00:00' selected>hh:mm</option>\n";
	
	if($mode=="24")
	{
		for($i=0; $i <24; $i++)
		{
			$hh = ($i < 10)? '0'.$i: $i;
			
			for($j=0; $j < 60; $j=$j+30)
			{
				$mm = ($j < 10)? '0'.$j: $j;
				
				$var = $hh . ':' . $mm;
				$select_str = ($selected==$var)? "selected": "";
				$str .= '<option value="'.$var.':00" '.$select_str.'>'.$var.'</option>';
			}
		}
	}
	else
	{
		for($a=5; $a <= 22; $a++)
		{
			$suffix = ($a >= 12)? 'pm': 'am';			
			$i = ($a > 12)? $a - 12: $a;			
			$hh = ($i < 10)? '0'.$i: $i;
			$hhx = ($a < 10)? '0'.$a: $a;
			
			for($j=0; $j < 60; $j=$j+30)
			{
				$mm = ($j < 10)? '0'.$j: $j;
				
				$var = $hh . ':' . $mm;
				$varx = $hhx . ':' . $mm.':00';
				$select_str = ($selected==$varx)? "selected": "";
				// $str .= "<option value='$var' $select_str>$var $suffix</option>";
				$str .= '<option value="'.$varx.'" '.$select_str.'>'.$var.' '.$suffix.'</option>';
			}
		}
	}

	$str .= "</select>";
	return $str;
}

function FillCheckboxList($selected_arr, $ctrl, $value_arr, $mode='1')
{
	$str = '';

	foreach($value_arr as $key=>$txt)
	{
		$key = strval($key);
		$ctrl_id = str_replace('[]', '', $ctrl).'_'.strtolower($key);
		
		if($mode == '2')
			$chk_str = (in_array($key, $selected_arr))? 'checked': ''; // $chk_str = ($key == $selected)? 'checked': '';
		else
			$chk_str = (isset($selected_arr[$key]))? 'checked': '';
			
		$str .= '<input type="checkbox" name="'.$ctrl.'" id="'.$ctrl_id.'" value="'.$key.'" '.$chk_str.'> <label for="'.$ctrl_id.'">'.$txt.'</label>&nbsp;&nbsp;';
	}

	return $str;
}

function NotFoundRow($colspan=1, $msg='')
{
	$colspan_str = ($colspan>1)? ' colspan="'.$colspan.'"': '';
	return '<tr><td '.$colspan_str.'>No Records Found...</td></tr>';
}

function PrintRow($arr, $width, $opt_pad_str=' ', $newline_flag=true)
{
	$str = '';
	foreach($width as $i=>$w)
	{
		$space = $data = '';
		$pad_str = $opt_pad_str;
		$pad_type = STR_PAD_RIGHT;
		
		if(isset($arr[$i]))
		{
			if(is_array($arr[$i]))
			{
				$data = $arr[$i][0];
				
				if(isset($arr[$i][1]) && $arr[$i][1] == 'L') $pad_type = STR_PAD_LEFT;
				else if(isset($arr[$i][1]) && $arr[$i][1] == 'C') $pad_type = STR_PAD_BOTH;
				if(isset($arr[$i][2])) $pad_str = $arr[$i][2];
				if(isset($arr[$i][3])) $space = ' ';
			}
			else
				$data = $arr[$i];
		}
				
		$str .= $space . str_pad($data, $w, $pad_str, $pad_type);
	}
	
	if($newline_flag)
		$str .= NEWLINE;
	
	return $str;
}

function GetAnniversaryDt($x_dt)
{
	return (!empty($x_dt) && $x_dt!='0000-00-00')? date('M d', strtotime($x_dt)): '';	
}

function FillCheckboxGrid($div_id, $selected_arr, $ctrl_name, $data_arr)
{
	$str = '<div id="'.$div_id.'" style="background-color:#ffffff;border:1px solid #000000;position:absolute;height:200px;overflow:scroll;display:none;">';

	foreach($data_arr as $key=>$value)
	{
		$ctrl_id = $ctrl_name.'_'.$key;
		$_checked = (in_array($key, $selected_arr))? 'checked': '';
		$str .= '<span class="search_ctrl" style="width:200px;">';
		$str .= '<input type="checkbox" name="'.$ctrl_name.'[]" id="'.$ctrl_id.'" value="'.$key.'" '.$_checked.'/>';
		$str .= '<label for="'.$ctrl_id.'">'.$value.'</label></span> ';
	}
	$str .= '</div>';
	
	return $str;	
}

function SetBalanceSuffix($bal_amt, $acc_type)
{
	global $ACCTYPE_PERSONAL, $ACCTYPE_ASSETS, $ACCTYPE_PROFIT_LOSS;

	if($acc_type==$ACCTYPE_PERSONAL) // || $acc_type!=$ACCTYPE_PERSONAL)
		return (floatval($bal_amt)>=0)? 'Cr': 'Dr';
	else
		return (floatval($bal_amt)>=0)? 'Dr': 'Cr';
}

function SetStatementPrefix($trans_type)
{
	global $ACCT_TRANSTYPE_DEBIT, $ACCT_TRANSTYPE_CREDIT;
	return ($trans_type==$ACCT_TRANSTYPE_DEBIT)? 'To': 'By';
}

function GetFinancialYearStart($dmy_flag=false, $this_month=false, $this_year=false)
{
	if(!$this_month) $this_month = THIS_MONTH; 
	if(!$this_year) $this_year = THIS_YEAR;

	$yr = '2012'; // (floatval($this_month) > 4)? $this_year: ($this_year-1);
	return ($dmy_flag)? '01-04-'.$yr: $yr.'-04-01';
}

function ParseStringForXML($val)
{
	$invalid_char_arr = array('%E2%80%99', '%E2%80%93', '%E2%80%A6');
	
	$val = trim($val);
	$val = strip_tags($val);								// remove html tags
	$val = urlencode($val);									// encode (makes it easier to find & replace chars)
	$val = str_replace($invalid_char_arr, '%27', $val);		// replace invalid chars
	$val = htmlentities(urldecode($val));					// decode back to txt and then handle special chars
	
	return $val;
}

function EncodeParam($param)
{
	$rand = rand();
	$crypt_str = md5($rand);
	
	$len = strlen($param);
	$a = substr($crypt_str, 0, 1);
	$start = hexdec($a);
	
	$a = substr($crypt_str, 0, $start + 1);
	$b = substr($crypt_str, ($start + 1 + $len + 1));	
	$x =  $a . $len . $param . $b;
	
	return $x;	
}

function DecodeParam($crypt_param)
{
	$a = substr($crypt_param, 0, 1);
	$start = hexdec($a);
	$len = substr($crypt_param, $start + 1, 1);
			
	$param = substr($crypt_param, ($start + 1 + 1), $len);
	return $param;
}

function FirstDateOfMonth($date) // as Y-m-d
{
	list($y, $m, $d) = explode('-',$date);
	return $y.'-'.$m.'-01';
}

function MonthDiff($date1, $date2)
{
	list($y1, $m1, $d1) = explode('-', $date1);		
	list($y2, $m2, $d2) = explode('-', $date2);	

	return (($y2 - $y1) * 12) + ($m2 - $m1) + 1;
}

function EnsureReportStartDate($dfrom, $time_flag=false, $dmy_flag=true)
{
	if($dmy_flag) $dfrom = ConvertFromDMYToYMD($dfrom, $time_flag);
	$start_date = ($time_flag)? START_DATE.' 00:00:00': START_DATE;
	if($dfrom < $start_date) $dfrom = $start_date;
	return ($dmy_flag)? ConvertFromYMDToDMY($dfrom, $time_flag): $dfrom;
}

function MultiSort($a, $b)
{
	$args = explode('~',USORT_ORDER);

	$i = 0; 
	$c = count($args); 
	$cmp = 0; 
	while($cmp == 0 && $i < $c) 
	{
		list($key, $is_asc) = explode(':', $args[$i]);

		$cmp = ($is_asc)? strcmp($a[$key], $b[$key]): strcmp($b[$key], $a[$key]); 
		$i++; 
	} 
	
	return $cmp;
}

function GetFirstDayOfWeek($date, $is_ymd=true)
{
	$today_dayno = date("w", strtotime($date)); // wht day is it?
	$format = ($is_ymd)? 'Y-m-d': 'd-m-Y';
	return DateTimeAdd($date, (WEEK_START_DAY - $today_dayno), 0, 0, 0, 0, 0, $format); // get the 1st day of the given wk, adjust for offset
}

function GetQtrFromMonth($m=THIS_MONTH) // StartDateX
{
	$mn = $m - QTR_MONTH_OFFSET;
	$mn = AdjustMonthValues($mn);
	return ceil($mn / 3);
}

function AdjustMonthValues($mn)
{
	if($mn < 0) $mn = 12 + $mn + 1;
	elseif($mn==0) $mn = 12;
	elseif($mn > 12) $mn = $mn % 12;

	return $mn;
}

function SummarizeDataArr($arr)
{
	foreach($arr as $ref=>$A)
		echo $ref.': '.array_sum($A).'<br />';
}

function ListDataArr($arr)
{
	foreach($arr as $ref=>$A)
		foreach($A as $b_id=>$b_val)
			if($b_val != 0)
				echo $ref.': '.$b_id.' = '.$b_val.'<br />';
}

function ListCalcDataArrByBatch($arr)
{
	$a = array();
	
	foreach($arr as $ref=>$A)
		foreach($A as $b_id=>$b_val)
		{
			if(!isset($a[$b_id])) $a[$b_id] = 0;
			
			if($b_val != 0)
				$a[$b_id] += $b_val;
		}
		
	foreach($a as $id=>$val)
		if($val!=0)
			echo $id.': '.$val.'<br />';
}

function IsDate($date, $is_dmy=false)
{
	$x = false;
	
	$date = trim($date);
	if(!empty($date) && strpos($date,'-'))
	{
		$d = explode('-', $date);
		
		if(count($d)==3)
			if(($d[1]>0 && $d[0]>0 && $d[2]>0) && ((!$is_dmy && checkdate($d[1], $d[2], $d[0])) || checkdate($d[1], $d[0], $d[2])))
				$x = true;
	}
	
	return $x;
}

function JustID(&$val, $default=0) // $mode: INTEGER/ REAL
{
	JustNumeric($val, 'INTEGER');
}

function JustNumeric(&$val, $mode='REAL', $default=0) // $mode: INTEGER/ REAL
{
	$val = trim($val);
	$val = ($mode=='INTEGER')? intval($val): floatval($val);
	if(!is_numeric($val)) $val = $default;
}

function FormatDateForIMS($date_val)
{
	$dt = date("Y-m-d", strtotime($date_val));
	$y1 = date("Y", strtotime($date_val));
	$y2 = date("Y");
	$d = DateDiff($dt, TODAY);
	
	if($d)
	{
		$date_format_str = "M j";
		
		if($y1<$y2)
			$date_format_str .= ", Y";
	}	
	else	
		$date_format_str = "H:i";
	
	return date($date_format_str, strtotime($date_val));	
}

function MustString($val)
{
	return (trim($val)=='')? 1: 0;
}

function MustID($val)
{
	JustID($val);
	return ($val<1)? 1: 0;
}

function MustNumeric($val, $mode='REAL', $min_value=0, $max_value=0)
{
	JustNumberic($val, $mode);
	return ($val<$min_value || $val>$max_value)? 1: 0;
}

function EnsureDateTimeDuration(&$dtstart, &$dtend, $min_diff=30) // min_diff is expressed in minutes
{
	$start = strtotime($dtstart);
	$end = strtotime($dtend);
	
	$diff = (strtotime($dtend) - strtotime($dtstart))/ 60;

	if($diff < $min_diff)
		$dtend = DateTimeAdd($dtstart, 0, 0, 0, 0, $min_diff, 0);
}

function GetPageHeader($page_orientation='P', $page_prefix=false)
{
	global $is_pdf;
	
	if($is_pdf)
	{
		if($page_prefix) $page_orientation .= '.'.$page_prefix;
		return '[PAGE_START]['.$page_orientation.']';
	}

	return '';// <div align="center">&nbsp;</div>';
}

function CalcSQMetersToSQFeet($val)
{
	return $val * 10.76391;
}

function SetRangeStr($from, $to, $suffix)
{
	$x = false;
	$from = floatval($from);
	$to = floatval($to);
	
	if(!empty($from) || !empty($to))
	{
		if($from===$to)
			$x = $from.$suffix;
		else
		{
			$x = (!empty($from))? $from.$suffix: ' upto';
			if(!empty($from) && !empty($to))	$x .= ' - ';
			$x .= (!empty($to))? $to.$suffix: ' onwards';
		}
	}
	
	return $x;
}




function get_mime_content_type($source)
{
	$resource = fopen($source, "r");
	$mime_type = !empty($resource)?mime_content_type($resource):null;
	fclose($resource);
	return $mime_type;
}

function ObjectStorage()
{
	require_once realpath(dirname(__FILE__)."/libs/aws/aws-autoloader.php");

	$s3 = new Aws\S3\S3Client(array(
		"endpoint" => AWS_S3_ENDPOINT,
		"region" => AWS_S3_REGION,
		"credentials" => array(
			"key"		=> AWS_S3_KEY,
			"secret"	=> AWS_S3_SECRET,
		),
		"version" => "latest",
		"use_path_style_endpoint" => true,
	));

	return $s3;
}
function ObjectStorageUpload($upload_path, $fileName, $sourceFile)
{
	// Construct the file path without 'stage/' prefix
	$fileName = rtrim($upload_path, '/').'/'.(!empty($fileName) ? $fileName : time());

	$s3 = ObjectStorage();

	$result = $s3->putObject(array(
		'Bucket'        => AWS_S3_BUCKET,
		'ACL'           => 'private', // or 'public-read' if needed
		'Key'           => $fileName,
		'SourceFile'    => $sourceFile,
		'ContentType'   => get_mime_content_type($sourceFile),
	));

	$response = $s3->doesObjectExist(AWS_S3_BUCKET, $fileName);

	return (!empty($response) && $response == '1') ? 1 : 0;
}


// function ObjectStorageUpload($upload_path,$fileName,$sourceFile)
// {
// 	$fileName = $upload_path.(!empty($fileName)?$fileName:time());

// 	$s3 = ObjectStorage();
// }
// function ObjectStorage()
// {
//     require_once realpath(dirname(__FILE__) . "/libs/aws/aws-autoloader.php");

//     $S3OBJ = new Aws\S3\S3Client([
//         "region" => AWS_S3_REGION, // usually "blr1"
//         "version" => "latest",
//         "endpoint" => "https://blr1.digitaloceanspaces.com", // ✅ REMOVE BUCKET from endpoint
//         "credentials" => [
//             "key"    => AWS_S3_KEY,
//             "secret" => AWS_S3_SECRET,
//         ],
//        // "bucket_endpoint" => false,              // ✅ Must be false
//         "use_path_style_endpoint" => false,      // ✅ Must be false
//     ]);

//     return $S3OBJ;
// }



// function ObjectStorageUpload($upload_path,$fileName,$sourceFile)
// {
//     global $S3OBJ;
//     $fileName = $upload_path.(!empty($fileName)?$fileName:time());

//     $result = $S3OBJ->putObject(array(
//         'Bucket'        =>  AWS_S3_BUCKET,
//         'ACL'          => 'public-read', // 👈 Ensures "All Users → Read" is checked
//         'Key'           =>  $fileName,
//         'SourceFile'    =>  $sourceFile,
//         'ContentType'   =>  get_mime_content_type($sourceFile),
//         //'ContentDisposition' => 'inline; filename=filename.jpg',
//     ));

//     $response = $S3OBJ->doesObjectExist(AWS_S3_BUCKET, $fileName);

//     if(!empty($response) && $response=='1') return 1;
//     else return 0;
// }

function ObjectStorageDelete($upload_path,$fileName)
{
	// If filename is empty or invalid, nothing to delete
	if (empty($fileName) || trim($fileName) === '' || $fileName === '-' ) {
		return 0;
	}

	$fileName = $upload_path . $fileName;

	$s3 = ObjectStorage();

	$response2 = $s3->doesObjectExist(AWS_S3_BUCKET, $fileName);
	
	if(!empty($response2) && $response2=='1')
	{
		$response3 = $s3->deleteObject(array(
			'Bucket'	=>	AWS_S3_BUCKET,
			'Key'		=>	$fileName
		));
	}


	try {
		$response = $s3->doesObjectExist(AWS_S3_BUCKET, $fileName);
	} catch (\Exception $e) {
		error_log("ObjectStorageExist doesObjectExist failed: " . $e->getMessage());
		$response = false;
	}

	if(!empty($response) && $response=='1') return 1;
	else return 0;
}

function ObjectStorageCopy($upload_path,$fileName,$upload_path_src,$fileNameSrc)
{
	// Validate inputs
	if (empty($fileName) && empty($fileNameSrc)) return 0;

	// Ensure destination filename
	if (empty($fileName)) {
		$fileName = $upload_path . time();
	} else {
		$fileName = $upload_path . $fileName;
	}

	// Ensure source filename exists
	if (empty($fileNameSrc) || trim($fileNameSrc) === '' || $fileNameSrc === '-') {
		return 0;
	}

	// CopySource should be bucket/key (URL-encoded if necessary)
	$fileNameSrcFull = $upload_path_src . $fileNameSrc;

	$s3 = ObjectStorage();

	try {
		$result = $s3->copyObject([
			'Bucket'	=> AWS_S3_BUCKET,
			'Key'		=> $fileName,
			'CopySource'	=> rawurlencode(AWS_S3_BUCKET . '/' . ltrim($fileNameSrcFull, '/')),
		]);
	} catch (Exception $e) {
		// Log and return failure
		error_log("ObjectStorageCopy failed: " . $e->getMessage());
		return 0;
	}

	$response = $s3->doesObjectExist(AWS_S3_BUCKET, $fileName);

	if(!empty($response) && $response=='1') return 1;
	else return 0;
}

function ObjectStoragePath($upload_path,$fileName)
{
	$downloadName = $fileName;

	// If no filename supplied, return empty path/info
	if (empty($fileName) || trim($fileName) === '' || $fileName === '-' ) {
		return array('','', '');
	}

	$fileName = $upload_path . $fileName;

	$docPATH = $docSIZE = $docTYPE = '';

	$s3 = ObjectStorage();
	
	if(!empty($fileName) && $fileName!='-NA-')
	{
		try {
			$response2 = $s3->doesObjectExist(AWS_S3_BUCKET, $fileName);
		} catch (\Exception $e) {
			error_log("ObjectStoragePath doesObjectExist failed: " . $e->getMessage());
			$response2 = false;
		}
		if(!empty($response2) && $response2=='1')
		{
			try {
				$docPATH = (string) $s3->getObjectUrl(AWS_S3_BUCKET, $fileName);

				$response = $s3->headObject(array(
					'Bucket' => AWS_S3_BUCKET,
					'Key'    => $fileName,
				));
				$docSIZE = intval($response->get('ContentLength'));

				$docTYPE = substr($downloadName, strrpos($downloadName, '.') + 1);
			} catch (\Exception $e) {
				error_log("ObjectStoragePath headObject/getObjectUrl failed: " . $e->getMessage());
				$docPATH = '';
				$docSIZE = 0;
				$docTYPE = '';
			}
		}
	}

	return array($docPATH,$docSIZE,$docTYPE);
}

function ObjectStorageExist($upload_path,$fileName)
{
	// If filename empty, return false early
	if (empty($fileName) || trim($fileName) === '' || $fileName === '-') {
		return false;
	}

	$fileName = $upload_path . $fileName;

	$s3 = ObjectStorage();

	try {
		$response = $s3->doesObjectExist(AWS_S3_BUCKET, $fileName);
	} catch (\Exception $e) {
		error_log("ObjectStorageExist doesObjectExist failed: " . $e->getMessage());
		$response = false;
	}

	if(!empty($response) && $response=='1') return true;
	else return false;
}


function FileUpload($upload_path,$fileName,$sourceFile)
{
	$fileName = $upload_path.(!empty($fileName)?$fileName:time());

	$dir = opendir($upload_path);
	$response = copy($sourceFile, $fileName);
	closedir($dir);
	chmod($fileName, 0644);

	if(!empty($response) && $response) return 1;
	else return 0;
}

function FileDelete($upload_path,$fileName)
{
	$fileName = $upload_path.(!empty($fileName)?$fileName:time());

	$response = false;
	if(file_exists($fileName))
	{
		$response = unlink($fileName);
	}

	if(!empty($response) && $response) return 1;
	else return 0;
}

function FileCopy($upload_path,$fileName,$upload_path_src,$fileNameSrc)
{
	$fileName = $upload_path.(!empty($fileName)?$fileName:time());
	$fileNameSrc = $upload_path_src.(!empty($fileNameSrc)?$fileNameSrc:' ');

	$dir = opendir($upload_path);
	$response = copy($fileNameSrc, $fileName);
	closedir($dir);
	chmod($fileName, 0644);

	if(!empty($response) && $response) return 1;
	else return 0;
}

function FilePath($upload_path,$fileName)
{
	$docPATH = $docSIZE = $docTYPE = '';
	$fileName = (!empty($fileName)?$fileName:' ');

	$docPATH = str_replace(DOCROOT,SITE_ADDRESS,$upload_path).$fileName;
	$docSIZE = filesize($upload_path.$fileName);
	$docTYPE = substr($fileName, strrpos($fileName, '.') + 1);
	return array($docPATH,$docSIZE,$docTYPE);
}

function FileExist($upload_path,$fileName)
{
	$fileName = $upload_path.(!empty($fileName)?$fileName:time());
	return file_exists($fileName);
}


function StoreFileUpload($upload_type,$fileName,$sourceFile)
{
	$ret = 0;
	$upload_path = 'uploads/'.UPLOAD_TYPE[$upload_type];
	if (defined('OBJECT_STORAGE_MODE') && constant('OBJECT_STORAGE_MODE') === 'Y')
	{
		$ret = ObjectStorageUpload(AWS_S3_DIR.$upload_path,$fileName,$sourceFile);
	}
	else
	{
		$ret = FileUpload(DOCROOT.$upload_path,$fileName,$sourceFile);
	}
	return $ret;
}
// function StoreFileUpload($upload_type, $fileName, $sourceFile)
// {
//     $ret = 0;
//     $upload_path = 'uploads/' . UPLOAD_TYPE[$upload_type];
//     $local_path = DOCROOT . $upload_path;

//     // Ensure upload directory exists
//     if (!is_dir($local_path)) {
//         mkdir($local_path, 0777, true);
//     }

//     // Save to local storage
//     $localFile = $local_path . '/' . $fileName;
//     if (!move_uploaded_file($sourceFile, $localFile)) {
//         return 0; // Failed to store locally
//     }

//     // Create thumbnail if it's an image
//     $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
//     $image_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
//     $thumbnailPath = null;

//     if (in_array($extension, $image_types)) {
//         $thumbnailFileName = 'thumb_' . $fileName;
//         $thumbnailPath = $local_path . '/' . $thumbnailFileName;

//         CreateImageThumbnail($localFile, $thumbnailPath, 300); // 300px wide thumbnail
//     }

//     // If Object Storage is enabled, upload both original and thumbnail
//     if (defined('OBJECT_STORAGE_MODE') && OBJECT_STORAGE_MODE == 'Y') {
//         $ret = ObjectStorageUpload(AWS_S3_DIR . $upload_path, $fileName, $localFile);

//         // Upload thumbnail if exists
//         if ($thumbnailPath && file_exists($thumbnailPath)) {
//             ObjectStorageUpload(AWS_S3_DIR . $upload_path, $thumbnailFileName, $thumbnailPath);
//         }
//     } else {
//         $ret = 1; // Local upload already completed above
//     }

//     return $ret;
// }

// function CreateImageThumbnail($srcPath, $destPath, $thumbWidth = 300)
// {
//     list($width, $height, $type) = getimagesize($srcPath);

//     switch ($type) {
//         case IMAGETYPE_JPEG:
//             $srcImage = imagecreatefromjpeg($srcPath);
//             break;
//         case IMAGETYPE_PNG:
//             $srcImage = imagecreatefrompng($srcPath);
//             break;
//         case IMAGETYPE_GIF:
//             $srcImage = imagecreatefromgif($srcPath);
//             break;
//         case IMAGETYPE_WEBP:
//             $srcImage = imagecreatefromwebp($srcPath);
//             break;
//         default:
//             return false; // Not a supported image type
//     }

//     $thumbHeight = floor($height * ($thumbWidth / $width));
//     $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);

//     imagecopyresampled($thumbImage, $srcImage, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);

//     switch ($type) {
//         case IMAGETYPE_JPEG:
//             imagejpeg($thumbImage, $destPath);
//             break;
//         case IMAGETYPE_PNG:
//             imagepng($thumbImage, $destPath);
//             break;
//         case IMAGETYPE_GIF:
//             imagegif($thumbImage, $destPath);
//             break;
//         case IMAGETYPE_WEBP:
//             imagewebp($thumbImage, $destPath);
//             break;
//     }

//     imagedestroy($srcImage);
//     imagedestroy($thumbImage);

//     return true;
// }



function StoreFileUploadData($upload_type,$fileName,$sourceData)
{
	$ret = 0;
	$tmp_file = tmpfile();
	fwrite($tmp_file, $sourceData);
	$ret = StoreFileUpload($upload_type,$fileName,stream_get_meta_data($tmp_file)['uri']);
	fclose($tmp_file);
	return $ret;
}

function StoreFileUploadUrl($upload_type,$fileName,$sourceUrl)
{
	$ret = 0;
	if (!empty($sourceUrl))
	{
		$ret = StoreFileUploadData($upload_type,$fileName,file_get_contents($sourceUrl));
	}
	return $ret;
}

function StoreFileUploadBase64($upload_type,$fileName,$sourceBase64)
{
	$ret = 0;
	if (!empty($sourceBase64))
	{
		list($filemeta,$filedata) = explode(",", $sourceBase64);
		$ret = StoreFileUploadData($upload_type,$fileName,base64_decode($filedata));
	}
	return $ret;
}

function StoreFileDelete($upload_type,$fileName)
{
	$ret = 0;
	$upload_path = 'uploads/'.UPLOAD_TYPE[$upload_type];
	if (defined('OBJECT_STORAGE_MODE') && constant('OBJECT_STORAGE_MODE') === 'Y')
	{
		$ret = ObjectStorageDelete(AWS_S3_DIR.$upload_path,$fileName);
	}
	else
	{
		$ret = FileDelete(DOCROOT.$upload_path,$fileName);
	}
	return $ret;
}

function StoreFileCopy($upload_type,$fileName,$upload_type_src,$fileNameSrc)
{
	$ret = 0;
	$upload_path = 'uploads/'.UPLOAD_TYPE[$upload_type];
	$upload_path_src = 'uploads/'.UPLOAD_TYPE[$upload_type_src];
	if (defined('OBJECT_STORAGE_MODE') && constant('OBJECT_STORAGE_MODE') === 'Y')
	{
		$ret = ObjectStorageCopy(AWS_S3_DIR.$upload_path,$fileName,AWS_S3_DIR.$upload_path_src,$fileNameSrc);
	}
	else
	{
		$ret = FileCopy(DOCROOT.$upload_path,$fileName,DOCROOT.$upload_path_src,$fileNameSrc);
	}
	return $ret;
}

function StoreFilePath($upload_type,$fileName)
{
	$ret = array();
	$upload_path = 'uploads/'.UPLOAD_TYPE[$upload_type];
	if (defined('OBJECT_STORAGE_MODE') && constant('OBJECT_STORAGE_MODE') === 'Y')
	{
		$ret = ObjectStoragePath(AWS_S3_DIR.$upload_path,$fileName);
	}
	else
	{
		$ret = FilePath(DOCROOT.$upload_path,$fileName);
	}
	return $ret;
}

function StoreFileExist($upload_type,$fileName)
{
	$ret = array();
	$upload_path = 'uploads/'.UPLOAD_TYPE[$upload_type];
	if (defined('OBJECT_STORAGE_MODE') && constant('OBJECT_STORAGE_MODE') === 'Y')
	{
		$ret = ObjectStorageExist(AWS_S3_DIR.$upload_path,$fileName);
	}
	else
	{
		$ret = FileExist(DOCROOT.$upload_path,$fileName);
	}
	return $ret;
}

?>
