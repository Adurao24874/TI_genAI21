<?php
function IsUniqueEntry($id_fld, $id_val, $txt_fld, $txt_val, $tbl)
{
	$ret_val = '2';
	$curr_txt = (isset($id_val))? GetXFromYID("select $txt_fld from $tbl where $id_fld=$id_val"): "";
	
	if($txt_val!='' && $txt_val != $curr_txt) // no change in value, ignore
	{
		$q_str = (isset($id_val))? " and $id_fld!=$id_val": "";
		$chk = GetXFromYID("select count(*) from $tbl where $txt_fld='$txt_val' " . $q_str);

		$ret_val = ($chk)? '0': '1';
	}
	
	return $ret_val;
}

function IsUniqueItemCode($code, $item_id)
{
	$ret_val = '2';
	$item_code_arr = (isset($item_id))? GetXFromYID("select cCode from item_code where iItemID=$item_id"): array();
	
	if($code!='' && !isset($item_code_arr[$code])) // no change in value, ignore
	{
		if(empty($item_id))
			$chk = GetXFromYID("select count(*) from item_code where cCode='$code'");
		else
			$chk = GetXFromYID("select count(*) from item_code as c, item as i where c.iItemID=i.iItemID and cCode='$code' and i.iItemID!=$item_id");

		$ret_val = ($chk)? '0': '1';
	}

	return $ret_val;
}

function ContactDetails($phone, $mobile, $email)
{	
	$arr = array();

	if($phone!='' || $mobile!='' || $email!='')
	{
		if(!empty($email))
			$arr['email'] = $email;

		if(!empty($mobile))
			$arr['mobile'] = $mobile;

		if(!empty($phone))
			$arr['phone'] = $phone;
	}

	return '&nbsp;'.implode(', ',$arr);
}

function FillYearArr()
{
	$arr = array();
	for($i=START_YEAR;$i<=THIS_YEAR;$i++)
		$arr[$i] = $i.'-'.($i+1);
	return $arr;
}

/* 
function FillLocations($selected, $ctr, $tp, $comp, $cond, $fn="", $class="form-control")
{	
	$display = ($tp=="COMBO" || $tp=="COMBO2")? "": "size=10";
	$cond = (strtoupper(trim($cond)) != 'N' && trim($cond)!='')? " where " . $cond: "";	
	$class_str = (trim($class)=="")? "": $class;

	$stat_fld = ($tp == "COMBO")? ", 'A' ": ", cStatus";
	
	$q = "select iLocID, vName, iLevel " . $stat_fld . " from gen_location " . $cond . " order by iRank";
	$result = sql_query($q, 'COM.130');
	$str = '<select name="'.$ctr.'" id="'.$ctr.'" class="'.$class_str.'" '.$display.' '.$fn.'>'."\n"; //

	if($comp<>'y'&&$comp<>'Y') 
	{
		$str .= '<option value="0" selected> - select - </option>'."\n";
	}

	while(list($id,$nm,$level,$stat)=sql_fetch_row($result))
	{
		$stat_style = ($stat=="A" && $tp=="COMBO2")? "": ' style="background-color: #FFC5C5;"';
		$selected_str = (trim($selected) == trim($id))? "selected": "";
		$space = GenerateSpace($level);
		$str .=  '<option value="'.$id.'" '.$selected_str.'>'.$space.$nm.'</option>'."\n";
	}

	$str .= '</select>'."\n";
	return $str;
}

function FillPropclass($selected, $ctr, $tp, $comp, $cond, $fn="", $class="form-control")
{
	$display = ($tp=="COMBO" || $tp=="COMBO2")? "": "size=10";
	$cond = (strtoupper(trim($cond)) != 'N' && trim($cond)!='')? " where " . $cond: "";	
	$class_str = (trim($class)=="")? "": $class;

	$stat_fld = ($tp == "COMBO")? ", 'A' ": ", cStatus";
	
	$q = "select iPropClassID, vName, iLevel " . $stat_fld . " from gen_propclass " . $cond . " order by iRank";
	$result = sql_query($q, 'COM.130');
	$str = '<select name="'.$ctr.'" id="'.$ctr.'" class="'.$class_str.'" '.$display.' '.$fn.'>'."\n"; //

	if($comp<>'y'&&$comp<>'Y') 
	{
		$str .= '<option value="0" selected> - select - </option>'."\n";
	}

	while(list($id,$nm,$level,$stat)=sql_fetch_row($result))
	{
		$stat_style = ($stat=="A" && $tp=="COMBO2")? "": ' style="background-color: #FFC5C5;"';
		$selected_str = (trim($selected) == trim($id))? "selected": "";
		$space = GenerateSpace($level);
		$str .=  '<option value="'.$id.'" '.$selected_str.'>'.$space.$nm.'</option>'."\n";
	}

	$str .= '</select>'."\n";
	return $str;
}	// */

function GetDuration($dfrom, $dto)
{
	$str = '';
	
	if($dfrom!='')	$str .= $dfrom;	
	if($dfrom!='' && $dto!='')	$str .= ' to: ';	
	if($dto!='')	$str .= $dto;
	
	if($str=='')	$str = '&nbsp;';	
	return $str;
}
function GetUrlName($title)
{
	$URL_CHAR_ARR = array("%","/",".","#","?","*","!","@","&",":","|",";","=","<",">","^","~","'","\"",",","-");
	$rurl = trim($title);
	$rurl = str_replace($URL_CHAR_ARR,'',$title);
	$rurl = str_replace('   ',' ',$rurl);
	$rurl = str_replace('  ',' ',$rurl);
	$rurl = str_replace(' ','-',$rurl);
	$rurl = trim(strtolower($rurl));

	return $rurl;
}

function GetTreeArr($pk_fld, $table, $level, $parentid, $arr, $mode="1")
{
	$space = "";
	$level++;
	$q = "select * from $table where iParentID=$parentid order by vName";
	$r = sql_query($q, 'COM.120');
	
	if(sql_num_rows($r))
	{
		if($mode == "1")
		{
			for($i=0; $i < $level; $i++)
				$space .= "&nbsp;&nbsp;";
		}
		elseif($mode == "2") {}
		
		while($a = sql_fetch_assoc($r))
		{
			$id = $a[$pk_fld];
			$arr[$id] = $a;
			$arr[$id]['space'] = $space;
			
			if($mode=='3')
				$arr[$id] = $id;
			else
			{
				$arr[$id] = $a;
				$arr[$id]['space'] = $space;
				$arr[$id]['level'] = $level;
			}
			
			$arr = GetTreeArr($pk_fld, $table, $level, $id, $arr, $mode);
		}
	}

	return $arr;
}

function GetLocationArr($level, $parentid, $arr, $mode="1")
{
	return GetTreeArr('iLocID', 'gen_location', $level, $parentid, $arr, $mode);
}

function SortTreeStruct($pk_fld, $table)
{
	$arr = array();
	$arr = GetTreeArr($pk_fld, $table, -1, "0", $arr);
	
	$i=0;
	foreach($arr as $id=>$a)
	{		
		$level = $a['level'];
		
		$q = "update $table set iRank=".(++$i).", iLevel=$level where $pk_fld=$id;";
		$r = sql_query($q, 'GL_E.272');
	}
}

function GenerateSpace($level, $symbol='&nbsp;&nbsp;')
{
	$space = '';
	
	for($i=0; $i < $level; $i++)
		$space .= $symbol;
		
	return $space;
}

/* function GetURL($id, $name, $url, $type)
{
	$str = '';
	
	if($type=='eatout')				$type=='E';
	elseif($type=='gen_location')	$type=='L';
	elseif($type=='gen_cuisine')	$type=='C';
	elseif($type=='cms_category')	$type=='S';
	elseif($type=='cms_item')		$type=='A';
	elseif($type=='events')			$type=='N';

	if($type=='E')		$str = SITE_ADDRESS.$url;
	elseif($type=='L')	$str = SITE_ADDRESS.'restaurants-in-'.$url.'-goa';
	elseif($type=='C') 	$str = SITE_ADDRESS.$url.'-cuisine-in-goa.html';
	elseif($type=='S')	$str = SITE_ADDRESS.$url.'-goa.html';
	elseif($type=='A')	$str = SITE_ADDRESS.'goa-'.$name.'/'.$url.'.html'; //$str = SITE_ADDRESS.$name.'/'.$id.'-'.$url.'.html';
	elseif($type=='N')	$str = SITE_ADDRESS.'nightlife-events-in-goa/'.$url.'.html'; //$str = SITE_ADDRESS.'nightlife-events-in-goa/'.$id.'-'.$url.'.html';
	
	return $str;
}	// */

/* function GetLinkStr($type, $id, $link_str, $loc_id=false, $is_num=true, $target='_blank', $link=true, $item_id=false)
{
	$str = '';
	$valid_types = array('ITEM', 'VOUCHER', 'LCARD', 'CUSTOMER', 'SALE', 'SALERET', 'PUR_GR', 'PUR_GRET', 'PUR_PO', 'VENDOR', 'STOCK_INDENT', 'ISALE_ORDER', 'STOCK_TRANSFER', 'STOCK_CONV', 'STOCK_RECON');
	
	if(in_array($type, $valid_types))
	{
		if(!$loc_id) $loc_id = SYS_LOCID;
		$item_str = ($item_id)? '&item_id='.$item_id: '';
		
		if($type == 'ITEM')
			$url = 'item_view.php?mode=E&id='.$id;
		else if($type == 'VOUCHER')
			$url = 'voucher_edit.php?mode=E&id='.$id;
		else if($type == 'LCARD')
			$url = 'lcard_edit.php?mode=E&id='.$id;
		else if($type == 'CUSTOMER')
			$url = 'customer_view.php?id='.$id;
		else if($type == 'SALE')
			$url = 'sale_view.php?id='.$id.'&loc_id='.$loc_id.$item_str;
		else if($type == 'SALERET')
			$url = 'saleret_view.php?id='.$id.'&loc_id='.$loc_id.$item_str;
		else if($type == 'PUR_GR')
			$url = 'pur_gr_view.php?id='.$id.'&loc_id='.$loc_id.$item_str;
		else if($type == 'PUR_GRET')
			$url = 'pur_gret_view.php?id='.$id.'&loc_id='.$loc_id.$item_str;
		else if($type == 'PUR_PO')
			$url = 'pur_po_view.php?id='.$id.'&loc_id='.$loc_id.$item_str;
		else if($type == 'VENDOR')
			$url = 'vendor_edit.php?mode=E&id='.$id;
		else if($type == 'STOCK_INDENT')
			$url = 'stock_indent_view.php?id='.$id;
		else if($type == 'ISALE_ORDER')
			$url = 'isale_order_edit.php?mode=E&id='.$id;
		else if($type == 'STOCK_TRANSFER')
			$url = 'stock_transfer_view.php?mode=E&id='.$id.'&loc_id='.$loc_id.$item_str;
		else if($type == 'STOCK_CONV')
			$url = 'stock_conv_view.php?id='.$id.'&loc_id='.$loc_id.$item_str;
		else if($type == 'STOCK_RECON')
			$url = 'stock_recon_view.php?mode=E&id='.$id.'&loc_id='.$loc_id.$item_str;
		
		if(!$link_str) // ref_num is not available
			$link_str = GetTransRefNumStr($type, $id);

		if($is_num)
			$link_str = GetNumStr($type, $link_str, $loc_id);
		
		if($link)
		{
			$target_str = ($target!='')? 'target="'.$target.'"': '';
			$str = '<a href="'.$url.'" '.$target_str.'>'.$link_str.'</a>';
		}
		else
			$str = $link_str;
	}
		
	return 	$str;
}

function GetTransRefNumStr($ref_type, $ref_id)
{
	$ref_num = 0;
	
	if($ref_type=='PUR_GR') $ref_num = GetXFromYID("select iGRNum from pur_gr where iGRID=$ref_id");
	else if($ref_type=='PUR_GRET') $ref_num = GetXFromYID("select iGRETNum from pur_gret where iGRETID=$ref_id");
	else if($ref_type=='STOCK_RECON') $ref_num = GetXFromYID("select iReconNum from stock_recon where iReconID=$ref_id");
	else if($ref_type=='STOCK_TRANSFER')
	{
		$q = "select iSTNum, iLocID_from, iLocID_to, cType from stock_transfer where iSTID=$ref_id";
		$r = sql_query($q, 'COM.142');
		list($x_num, $loc_from, $loc_to, $x_type) = sql_fetch_row($r);
		$ref_num = $loc_from.'/'.$x_num; // ($x_type=='S')? $loc_from.'/'.$x_num: $loc_to.'/'.$
	}
	
	return $ref_num;
}

function GetNumStr($type, $num, $loc_id=false)
{
	$str = '';
	$valid_types = array('ITEM', 'VOUCHER', 'LCARD', 'CUSTOMER', 'SALE', 'SALERET', 'PUR_GR', 'PUR_GRET', 'PUR_PO', 'VENDOR', 'STOCK_INDENT', 'ISALE_ORDER', 'STOCK_TRANSFER', 'STOCK_CONV', 'STOCK_RECON');
	
	if(in_array($type, $valid_types))
	{
		$num_str = $num;
		
		if($type == 'VOUCHER')
			$num_str = $loc_id.'/'.$num;
		else if($type == 'LCARD')
			$num_str = 'CARD/'.$num;
		else if($type == 'CUSTOMER')
			$num_str = $num;
		else if($type == 'SALE')
			$num_str = 'SALE/'.$loc_id.'/'.$num;
		else if($type == 'SALERET')
			$num_str = 'SALERET/'.$loc_id.'/'.$num;
		else if($type == 'PUR_GR')
			$num_str = 'GR/'.$loc_id.'/'.$num;
		else if($type == 'PUR_GRET')
			$num_str = 'GRET/'.$loc_id.'/'.$num;
		else if($type == 'PUR_PO')
			$num_str = 'PO/'.$loc_id.'/'.$num;
		else if($type == 'VENDOR')
			$num_str = 'VEND/'.$num;
		else if($type == 'STOCK_INDENT')
			$num_str = 'SI/'.$loc_id.'/'.$num;
		else if($type == 'ISALE_ORDER')
			$num_str = 'IS/'.$num;
		else if($type == 'STOCK_TRANSFER')
			$num_str = 'ST/'.$num;
		else if($type == 'STOCK_CONV')
			$num_str = 'CONV/'.$num;
		else if($type == 'STOCK_RECON')
			$num_str = 'RECON/'.$loc_id.'/'.$num;

		$str = $num_str;
	}
		
	return 	$str;
}	// */

function GetFirstOfMonth($date_ymd)
{
	list($y,$m,$d) = explode('-',$date_ymd);
	return $y.'-'.$m.'-01';
}

function GetLastOfMonth($date_ymd, $month_offset=0)
{
	$d = GetFirstOfMonth($date_ymd);
	return DateTimeAdd($d, -1, ($month_offset+1), 0, 0, 0, 0, $format="Y-m-d");
}

function SetStatusFlags($status)
{
	global $is_inactive, $is_active, $is_complete;
	
	if($status=='C')		$is_complete = true;
	else if($status=='A')	$is_active = true;
	else					$is_inactive = true;
} 

function GetWeekStart($dt)
{
	$curr_day = date('w', strtotime($dt));
	
	$curr_week_start_offset = ($curr_day != WEEK_START_DAY)? ($curr_day - WEEK_START_DAY): 0;
	return DateTimeAdd($dt, -$curr_week_start_offset, 0, 0, 0, 0, 0, 'Y-m-d');
}

function GetRelevantItemCatIDArr($icat_id)
{
	$arr = array();
	$arr[$icat_id] = $icat_id;
	$arr = GetSubItemCat(1, $icat_id, $arr, '4');
	return $arr;
}

function GetGenLocationDat($cond='')
{
	$arr = array();
	
	$q = "select iLocID, vName from gen_location where 1 $cond"; // iLocID is not NULL
	$r = sql_query($q, 'COM.16');
	while(list($id, $name) = sql_fetch_row($r))
		$arr[$id] = $name;	
	
	return $arr;
}

function GetLevelStr($level, $char='&nbsp;')
{
	$str = '';
	
	for($i=1; $i < $level; $i++)
		$str .= $char;
		
	return $str;
}

function GetUniqueCode($id, $val, $pk_fld, $code_fld, $tbl, $char_len=1, $num_len=2, $min_num=0) // GetItemUniqueCode
{
	$ret_val = '';
		
	$val = strtoupper(trim($val));
	$prefix = substr($val, 0, $char_len);
	
	$ret_val = $prefix . str_pad('1', 2, '0', STR_PAD_LEFT);
	$code_arr = array();
	
	$q_str = ($id)? ' and '.$pk_fld.'!='.$id: '';
	
	$q = "select upper($code_fld) from $tbl where $code_fld like '$prefix%' ".$q_str;
	$r = sql_query($q, 'COM.160');
	while(list($code) = sql_fetch_row($r))
	{
		$code_no = str_replace($prefix, '', $code);
		
		if(!is_numeric($code_no))
			$code_no = '0';
			
		$code_arr[$code] = $code_no;
	}
			
	if(count($code_arr))
	{
		rsort($code_arr, SORT_NUMERIC);
		reset($code_arr);
		
		$code_no = max($code_arr[0], $min_num) + 1;
		$ret_val = $prefix . str_pad($code_no, 2, '0', STR_PAD_LEFT);
	}
	
	return $ret_val;
}

function GetGenTaxDat()
{
	$arr = array();
	$q = "select iTaxID, vName from gen_tax where 1 order by vName";
	$r = sql_query($q, 'COM.742');
	while(list($id, $name) = sql_fetch_row($r))
		$arr[$id] = $name;
	
	return $arr;
}

function GetGenTaxValueArr($cond='N', $ord='a.iRank, b.fPerc')
{	
	$arr = array('0.0'=>'NA: 0%');
	$q = "select CONCAT(a.iTaxID,'.', fPerc), CONCAT(a.vName,': ',fPerc,'%') from gen_tax as a, gen_tax_values as b 
			where a.iTaxID=b.iTaxID " . $cond . " order by " . $ord;
	$r = sql_query($q, 'COM.921');
	while(list($id, $nm) = sql_fetch_row($r))
		$arr[$id] = $nm;

	return $arr;
}

function FillGenTaxValues($selected, $ctr, $tp, $comp, $cond='N', $ord='a.iRank, b.fPerc', $fn='', $class='')
{	
	$display = ($tp=="COMBO" || $tp=="COMBO2")? "": "size=10";
	$cond = (strtoupper(trim($cond)) != 'N' && trim($cond)!='')? " and " . $cond: "";	
	$class_str = (trim($class)=="")? "": $class;

	$stat_fld = ($tp == "COMBO")? ", 'A' ": ", a.cStatus";
	
	$q = "select CONCAT(a.iTaxID,'|',fPerc), CONCAT(fPerc,'% (',a.vName,')') " . $stat_fld . " from gen_tax as a, gen_tax_values as b where a.iTaxID=b.iTaxID " . $cond . " order by " . $ord;
	$r = sql_query($q, 'COM.939');
	$str ="<select name='$ctr' id='$ctr' class='$class_str' $display $fn>\n"; //

	if($comp<>'y'&&$comp<>'Y') 
	{
		if($comp=='0')
			$str .= "<option value='0|0' selected>NA: 0%</option>\n";
	}
	
	$level_arr = array();

	while(list($id, $nm, $stat) = sql_fetch_row($r))
	{
		$stat_style = ($stat=="A" && $tp=="COMBO2")? "": " style='background-color: #FFC5C5;'";
		$selected_str = (trim($selected) == trim($id))? "selected": "";
		
		$str .= "<option value='$id' $selected_str>$nm</option>\n";
	}

	$str .= "</select>\n";
	return $str;
}

function GetGenUserDat($cond='')
{
	$arr = array();
	
	$q = "select iUID, vName from gen_user where 1 $cond"; // iLocID is not NULL
	$r = sql_query($q, 'COM.1549');
	while(list($id, $name) = sql_fetch_row($r))
		$arr[$id] = $name;
	
	return $arr;
}

function GetParentItemCategoryArr(&$parent_item_cat_arr, &$item_cat_arr)
{
	$q = "select iItemCatID, vName, iParentID, iAncestorID from gen_cat order by vName";
	$r = sql_query($q, 'COM.1685');
	while(list($itemcat_id, $itemcat_name, $parent_id, $ancestor_id) = sql_fetch_row($r))
	{
		$item_cat_arr[$itemcat_id] = array('NAME'=>$itemcat_name, 'ANCESTOR'=>$ancestor_id);
		
		if(empty($parent_id))
			$parent_item_cat_arr[$itemcat_id] = $itemcat_name;
	}
}

function CalcWeightedAdjustValue($item_value, $total_value, $total_adjust)
{
	return (!empty($total_value) && !empty($total_adjust))? $item_value/ $total_value * $total_adjust: 0;
}

function GetAdjustedMISStartDt($dfrom)
{}

function LogReset($ref_id, $ref_type) // GR/ GRRET/ STI/ STO
{
	global $sess_user_id;

	$q = "INSERT INTO log_reset (iLocID, iRefID, cRefType, dtLog, iUserID, cFlag, cStatus) 
			VALUES ('".SYS_LOCID."', $ref_id, '$ref_type', '".NOW."', '$sess_user_id', '0', 'A')";
	$r = sql_query($q, 'COM.5136');
}

function LogQuery($q_str, $error_flag)
{
	global $sess_user_id;
	
	$q = "INSERT INTO log_query (iLocID, dtLog, vQuery, iUserID, cFlag, cStatus) 
			VALUES ('".SYS_LOCID."', '".NOW."', '".addslashes($q_str)."', '$sess_user_id', '$error_flag', 'A')";
	$r = sql_query($q, 'COM.5144');
}

function IsReset($id, $type)
{
	return (!empty($id) && !empty($type))? GetXFromYID("select count(*) from log_reset where iRefID=$id and cRefType='$type'"): 0;
}

function QuickAddClient($name, $client_type='B')
{
	$id = GetXFromYID("select iClientID from client where LOWER(TRIM(vName))='".strtolower(trim($name))."'");
	if(!$id)
	{
		$id = NextID('iClientID', 'client');
		$code = GetUniqueCode($id, $name, 'iClientID', 'cCode', 'client');
		$q = "insert into client values ($id, '$code', '$name', '$name', '', '', '', '', '', '', 0, '', '".TODAY."', '$client_type', 'A')";
		$r = sql_query($q, 'COM.528');
	}
	
	return $id;
}

function QuickAddContact($name, $ref_id, $ref_type)
{
	$id = NextID('iContactID', 'contacts');
	$q = "insert into contacts values ($id, '$ref_type', $ref_id, '$name', '', '', '', '', '', '', '', '', 'Y', 'A')";
	$r = sql_query($q, 'COM.535');
	return $id;
}

function GetLeadStatusIcon($lead_status_id, $status_str='')
{
	global $LSTAT_IMG_SML_ARR;
	$x_stat_img = (isset($LSTAT_IMG_SML_ARR[$lead_status_id]))? $LSTAT_IMG_SML_ARR[$lead_status_id]: '';
	return '<a class="lead_status" style="background:url('.$x_stat_img.') no-repeat #fff  4px center;">'.$status_str.'</a>';
}

function GetLeadDatDirectionStr($direction) //, $responsibility
{
	$str = '&nbsp;';
	
	if($direction=='O') //  && $responsibility=='S'
		$str = '<img src="images/sales_customer.png" title="Contact Client"/>';
	elseif($direction=='I') //  && $responsibility=='S'
		$str = '<img src="images/customer_sales.png" title="Feedback from Client"/>';
//	elseif($direction=='0' && $responsibility=='S')
//		$str = '<img src="images/sales_sales.png" title="Discuss within"/>';
	
	return $str;
}

function DisplayActivityStatus($status) // X: Cancelled, N: New, A: Active/ Inprocess, C: Complete
{	
	$css = '';
	$txt = 'na';
	if($status == 'P') 
	{
		$css = 'pending_3d';
		$txt = 'pending';
	}
	elseif($status == 'C') 
	{
		$css = 'complete_3d';
		$txt = 'complete';
	}
	
	return '<span class="'.$css.'">'.$txt.'</span>';
}

function GenerateCode($mode, $id=false)
{
	if(!$id)
	{
		if($mode=='QUOTE')
			$id = NextID('iQuoteID', 'quote');
	}
	
	if(!$id)	$id = 1;

	$prefix = '';
	
	if($mode=='QUOTE')		$prefix = 'Q';
	else if($mode=='LEAD')	$prefix = 'L';

	return $prefix.str_pad($id, 5, '0', STR_PAD_LEFT);
}

function GetClientName($client_id)
{
	JustID($client_id);
	return GetXFromYID("select vName from client where iClientID=$client_id");
}

function GetServiceName($service_id)
{
	JustID($service_id);
	return GetXFromYID("select vName from service where iServiceID=$service_id");
}

function GetUserName($user_id)
{
	JustID($user_id);
	return GetXFromYID("select vName from gen_user where iUID=$user_id");
}

function GetUserCode($user_id)
{
	JustID($user_id);
	return GetXFromYID("select cCode from gen_user where iUID=$user_id");
}

function GetServiceStandardName($service_standard_id)
{
	JustID($service_standard_id);
	return GetXFromYID("select vName from service_standard where iServiceStandardID=$service_standard_id");
}

/* function GetServiceLevelName($service_level_id)
{
	JustID($service_level_id);
	return GetXFromYID("select vName from service_level where iServiceLevelID=$service_level_id");
}	// */

function GetStatusString($status, $status_arr, $mode='1')
{
	$str = '';

	if($status == 'A')		$css = 'success';
	else if($status == 'I')	$css = 'warning';
	else if($status == 'P')	$css = 'warning';
	else					$css = 'info';
		
	if(isset($status_arr[$status]))
	{
		if($mode=='2')
			$str = '<span class="badge badge-'.$css.'">'.$status_arr[$status].'</span>';
		else if($mode=='3')
			$str = '<input type="button" name="btn_just" value="'.$status_arr[$status].'" class="btn-'.$css.' btn">';
		else
			$str = '<span class="label label-'.$css.'">'.$status_arr[$status].'</span>';
	}
	
	return $str;
}

function GetLocationName($loc_id)
{
	JustID($loc_id);
	return GetXFromYID("select vName from gen_location where iLocID=$loc_id");
}

function GetFranchiseeName($franchisee_id)
{
	JustID($franchisee_id);
	return GetXFromYID("select vName from franchisee where iFranchiseeID=$franchisee_id");
}

function GetOrderServiceDetails($order_id)
{
	global $SERVICE_ARR, $STANDARD_ARR;
		
	$s_arr = $ss_arr = array();
	$s_str = '';
	$q1 = "select iServiceID, iServiceStandardID from orders_dat where iOrderID=$order_id";
	$r1 = sql_query($q1, 'COM.758');
	while(list($s_id, $ss_id) = sql_fetch_row($r1))
	{
		if($s_id)
			$s_arr[$s_id] = (isset($SERVICE_ARR[$s_id]))? '<li>'.$SERVICE_ARR[$s_id]['name'].'</li>': '<li>'.NA.'</li>';
		if($ss_id)
			$ss_arr[$ss_id] = (isset($STANDARD_ARR[$ss_id]))? '<li>'.$STANDARD_ARR[$ss_id]['name'].'</li>': '<li>'.NA.'</li>';
	}

	return '<div class="col-sm-6" style="font-size:12px;">'.implode('', $s_arr).'</div><div class="col-sm-6" style="font-size:12px;"><ul style="list-style:circle;">'.implode('', $ss_arr).'</ul></div>';
}

function GetFinancialYears($date) // date: yyyy-mm-dd
{
	$start_year = THIS_YEAR;
	$end_year = THIS_YEAR + 1;
	list($year, $month, $day) = explode('-', $date);

	if(intval($month) < 4)
	{
		$start_year--;
		$end_year--;
	}
	
	return $start_year.'-'.$end_year;
}

function GetSuffix($parent_id, $table_name, $key_field)
{
	$x = '';
	MustID($parent_id);
	
	if($parent_id)
	{
		$x = GetXFromYID("select max(cSuffix) from $table_name where $key_field=$parent_id");
		$x = ($x)? ++$x: 'a';
	}
	
	return $x;
}

function GetUniquePMCCode($mode, $id, $dt, $suffix='')
{
	return 'PMC/'.strtoupper($mode).'/'.str_pad($id, 2, '0', STR_PAD_LEFT).$suffix.'/'.GetFinancialYears($dt);
}

function GetCertAgencyName($cert_agency_id)
{
	JustID($cert_agency_id);
	return GetXFromYID("select vName from cert_agency where iCertAgencyID=$cert_agency_id");
}

function GetCalendarEvents($from_dt, $to_dt, $option_str, $order_id=false, $client_id=false, $user_id=false) // option_arr: OFLW, OPS, OFU, SCH
{
	global $CALENDAR_OPTIONS;
	$option_arr = $arr_d = $arr_t = $data_arr = array();
	$cond_lead =  $cond_deal = '';
	// $cond_orders = $cond_oflow = $cond_ofu = $cond_ops = $cond_sched = '';
	$USER_ARR = GetUserDetails();
	
	$option_arr = (empty($option_str))? array_keys($CALENDAR_OPTIONS): explode(',', $option_str);	
	
	if($user_id) 
	{
		$cond_lead = " and b.iUID='$user_id'";
	}

	// $user_arr = GetXArrFromYID("select iUID, cCode from gen_user", '3');

//	if(in_array('LEAD', $option_arr))
//	{
		$q = "select b.iLeadDatID, b.iLeadID, CONCAT(b.vTask, ' - ', c.vName), b.dtStart, b.dtEnd, b.iUID, b.cStatus from leads as a, lead_dat as b, client as c where a.iLeadID=b.iLeadID and a.iClientID=c.iClientID and b.dtStart<='$to_dt' and b.dtEnd>='$from_dt' $cond_lead";
		// echo $q;
		// exit;
		$r = sql_query($q, 'COM.788');
		while(list($x_id, $y_id, $x_title, $x_dtstart, $x_dtend, $u_id, $x_stat) = sql_fetch_row($r))
		{
			$u_name = 'NA';
			$u_color = '#cdf6b9';
			
			if(isset($USER_ARR[$u_id]))
			{
				$u_name = $USER_ARR[$u_id]['text'];
				$u_color = '#'.$USER_ARR[$u_id]['color'];
			}
			
			$textColor = ($x_stat=='A')? 'black': 'red';
			$arr_t = BuildCalendarEvent($arr_t, 'LD.'.$x_id, $x_title, $x_dtstart, $x_dtend, $u_color, $textColor); // $u_name.': '.
		}

		$q = "select b.iDealCheckListID, b.iDealID, CONCAT('#',a.iDealID,': ', d.vName), b.dAlert, b.dAlert, -1, b.cDone
			from deal as a, deal_checklist as b, client as c, sop_checklist as d 
			where a.iDealID=b.iDealID and a.iClientID=c.iClientID and b.iSOPCLID=d.iSOPCLID and b.dAlert is not NULL and b.dAlert<='$to_dt' and b.dAlert>='$from_dt' $cond_deal";
			//echo $q;
			$r = sql_query($q, 'COM.788');
		while(list($x_id, $y_id, $x_title, $x_dtstart, $x_dtend, $u_id, $x_stat) = sql_fetch_row($r))
		{
			$u_name = 'NA';
			$u_color = '#cdf6b9';
			
			if(isset($USER_ARR[$u_id]))
			{
				$u_name = $USER_ARR[$u_id]['text'];
				$u_color = '#'.$USER_ARR[$u_id]['color'];
			}
			
			$textColor = ($x_stat=='A')? 'black': 'red';
			$arr_t = BuildCalendarEvent($arr_t, 'DL.'.$y_id.'.'.$x_id, $x_title, $x_dtstart, $x_dtend, $u_color, $textColor, true); // $u_name.': '.
		}
//	}
	
	return array($arr_d, $arr_t);
}

function BuildCalendarEvent($arr, $id, $title, $start, $end, $color, $textColor="black", $allday=false)
{
	$arr[$id] = array('id'=>$id, 'title'=>$title, 'start'=>$start, 'end'=>$end,'color'=>$color,'textColor'=>$textColor, 'allDay'=>$allday, 'timeFormat'=> '(hh:mm)');		
	
	return $arr;
}

// function PrepCalendarEventArr4JSon($d_arr, $t_arr)
// {
// 	$arr = array();
// 	$i=0;
	
// /*	foreach($d_arr as $x_dt=>$x)
// 	{
// 		$x_title = '';
		
// 		if(!empty($x['TSK']))
// 		{
// 			$x_title .= ', '.$x['TSK'].' tsk';
// //			if($x['TSK']>1) $x_title .= 's';
// 		}
		
// 		if(!empty($x['MTG']))
// 		{
// 			$x_title .= ', '.$x['MTG'].' mtg';
// //			if($x['MTG']>1) $x_title .= 's';
// 		}
		
// 		if(!empty($x['RFI']))
// 		{
// 			$x_title .= ', '.$x['RFI'].' rfi';
// //			if($x['RFI']>1) $x_title .= 's';
// 		}
		
// 		if(!empty($x['INS']))
// 		{
// 			$x_title .= ', '.$x['INS'].' ins';
// //			if($x['INS']>1) $x_title .= 's';
// 		}
		
// 		$x_title = substr($x_title, 2);
// 		$arr[$i] = array('id'=>'all.'.$x_dt, 'title'=>$x_title, 'start'=>$x_dt, 'allDay'=>true);		
// 		$i++;
// 	}
	
	
// 	foreach($t_arr as $T)
// 	{
// 		$arr[$i] = $T;
// 		$i++;
// 	}	// */
	
// 	$arr = array_values($d_arr + $t_arr);
	
// 	return $arr;
// }
function PrepCalendarEventArr4JSon($d_arr, $t_arr)
{
    $arr = array();
    $i = 0;

    // Build all-day summary events
    foreach ($d_arr as $x_dt => $x) {
        $x_title = '';

        if (!empty($x['TSK'])) {
            $x_title .= ', ' . $x['TSK'] . ' tsk';
        }

        if (!empty($x['MTG'])) {
            $x_title .= ', ' . $x['MTG'] . ' mtg';
        }

        if (!empty($x['RFI'])) {
            $x_title .= ', ' . $x['RFI'] . ' rfi';
        }

        if (!empty($x['INS'])) {
            $x_title .= ', ' . $x['INS'] . ' ins';
        }

        $x_title = ltrim($x_title, ', ');

        if (!empty($x_title) && !empty($x_dt)) {
            $arr[$i] = array(
                'id' => 'all.' . $x_dt,
                'title' => $x_title,
                'start' => $x_dt,
                'allDay' => true
            );
            $i++;
        }
    }

    // Add time-specific events with validation
    foreach ($t_arr as $T) {
        if (!empty($T['title']) && !empty($T['start'])) {
            // Fallback ID if missing
            if (!isset($T['id'])) {
                $T['id'] = uniqid('evt_');
            }
            $arr[$i] = $T;
            $i++;
        }
    }
// DFA($arr);
// exit;
    return $arr;
}

function GetCertAgencyRate($cert_agency_id, $service_standard_id, $num_employees, $service_id=0)
{
	JustID($cert_agency_id);
	JustID($service_standard_id);
	JustID($service_id);
	JustNumeric($num_employees, 'INTEGER');
	
	$x_amt = $f_amt = 0;
	$q = "select fAmt, fAmt_franchisee from cert_agency_rate where iCertAgencyID=$cert_agency_id and iServiceID=$service_id and iServiceStandardID=$service_standard_id and iNumEmployees_min<=$num_employees and iNumEmployees_max>=$num_employees and cStatus='A'";
	$r = sql_query($q, 'COM.832');
	if(sql_num_rows($r))
		list($x_amt, $f_amt) = sql_fetch_row($r);
	
	// echo "$x_amt, $f_amt<br />";
	return array($x_amt, $f_amt);
}

function GetCode($ref_id, $ref_type)
{
	$code = '';
	
	JustID($ref_id);
	
	if($ref_id)
	{
		if($ref_type=='ORD')	$code = GetXFromYID("select vCode from orders where iOrderID=$ref_id");
	}
	
	return $code;
}

function GetReference($ref_id, $ref_type)
{
	$str = '';
	
	if($ref_type=='CLI') $str = GetXFromYID("select vAlias from client where iClientID=$ref_id");
	
	return $str;
}

function IsSameCode4Name($name, $name_old, $char_len=1)
{
	$name = substr(db_input(strtoupper($name)), 1, $char_len);
	$name_old = substr(db_input(strtoupper($name_old)), 1, $char_len);
	
	return ($name == $name_old)? true: false;
}

function LogThis($section, $ref_id, $ref_type, $desc)
{
	global $sess_user_id, $sess_user_sess;
	$ip = (isset($_SERVER['REMOTE_ADDR']))? $_SERVER['REMOTE_ADDR']: '';
	
	$id = NextID('iLogOID', 'log_operations');
	$q = "insert into log_operations values ($id, '$section', $ref_id, '$ref_type', '".db_input($desc)."', $sess_user_id, '".NOW."', '$sess_user_sess', '$ip', 'A')";
	$r = sql_query($q, 'COM.899');
	
	$user_arr = GetNotificationUsers($ref_id, $ref_type);
	$user_arr[$sess_user_id] = $sess_user_id;
	$q_str = '';
	foreach($user_arr as $uid)
	{
		$x_seen = 'N';
		$x_dseen = NULL;
		
		if($uid==$sess_user_id)
		{
			$x_seen = 'Y';
			$x_dseen = NOW;
		}
		if($x_dseen==NULL)
		{
			$q_str .= ", ($id, $uid, NULL, '$x_seen')";
		}
		else{
			$q_str .= ", ($id, $uid, '$x_dseen', '$x_seen')";
		}	
	}
		
	$q = "insert into log_notifications values ".substr($q_str, 1);
	$r = sql_query($q, 'COM.908');
}

function GetNotificationUsers($ref_id, $ref_type)
{
	$arr = array();
	
	if($ref_type=='scheduler')
		$arr = GetXArrFromYID("select iUserID from scheduler where iSchedID=$ref_id");
	else
		$arr = GetXArrFromYID("select iUID from gen_user where cStatus='A'");
	
	return $arr;
}

function SetOrderCompletionPerc($order_id)
{
	JustID($order_id);
	$order_status = GetXFromYID("select cStatus from orders where iOrderID=$order_id");
	if($order_status=='I')
	{
		$oflow_arr = GetXArrFromYID("select cStatus, count(*) from orders_flow where iOrderID=$order_id group by cStatus", '3');
		$oflow_total = array_sum($oflow_arr);
		$oflow_done = (isset($oflow_arr['A']))? $oflow_arr['A']: 0;
	
//		$opays_arr = GetXArrFromYID("select cStatus, count(*) from orders_payschedule where iOrderID=$order_id group by cStatus", '3');
//		$opays_total = array_sum($opays_arr);
//		$opays_done = (isset($opays_arr['A']))? $opays_arr['A']: 0;
		$opays_done = $opays_total = 0;
	
		$odat_arr = GetXArrFromYID("select cStatus, count(*) from orders_dat where iOrderID=$order_id group by cStatus", '3');
		$odat_total = array_sum($odat_arr);
		$odat_done = (isset($odat_arr['A']))? $odat_arr['A']: 0;
	
		$oldat_arr = GetXArrFromYID("select cStatus, count(*) from orders_log_dat where iOrderID=$order_id group by cStatus", '3');
		$oldat_total = array_sum($oldat_arr);
		$oldat_done = (isset($oldat_arr['A']))? $oldat_arr['A']: 0;
		
		$order_completion = (($oflow_total + $odat_total + $opays_total)>0)? round((($oflow_done + $odat_done + $opays_done)/ ($oflow_total + $odat_total + $opays_total) * 100)) - 1: 0;
		
		$q = "update orders set iCompletePerc=$order_completion where iOrderID=$order_id";
		$r = sql_query($q, 'ORD_E.267');
	}
}

function GetCertAgencyPercArr($ca_id, $order_id)
{
	$ca_amt_paid = $ca_famt_paid = 0;
	$q = "select sum(fAmt), sum(fCertAgency_amt), sum(fCertAgency_famt) from orders_dat where iOrderID=$order_id and iCertAgencyID=$ca_id";
	$r = sql_query($q, 'COM.1041');
	if(sql_num_rows($r))
	{
		list($pend_amt, $ca_amt_pend, $ca_famt_pend) = sql_fetch_row($r);
		
		$q = "select sum(fAmt), sum(fCertAgency_amt), sum(fCertAgency_famt) from acct_receipt where iRefID=$order_id and cRefType='ORD' and iCertAgencyID=$ca_id";
		$r = sql_query($q, 'COM.1047');
		if(sql_num_rows($r))
			list($paid_amt, $ca_amt_paid, $ca_famt_paid) = sql_fetch_row($r);
		
		$ca_perc = $ca_fperc = 0;
		
		if(($pend_amt - $paid_amt) > 0)
		{
			$ca_perc = round(100/ ($pend_amt - $paid_amt) * ($ca_amt_pend - $ca_amt_paid), 2);
			$ca_fperc = round(100/ ($pend_amt - $paid_amt) * ($ca_famt_pend - $ca_famt_paid), 2);
		}
	}

	return array($ca_perc, $ca_fperc);
}

function CalcOrderTotals($order_id)
{
	$total = $paid = 0;
	
	$total = GetXFromYID("select sum(fAmt) from orders_dat where iOrderID=$order_id");
	if(empty($total)) $total = 0;

	$paid = GetXFromYID("select sum(fAmt) from acct_receipt where iRefID=$order_id and cRefType='ORD'");
	if(empty($paid)) $paid = 0;
		
	$q = "update orders set fTotal=$total, fGTotal = ($total - fDisc), fPaid=$paid, fPending=($total - ($paid + fDisc)) where iOrderID=$order_id";
	$r = sql_query($q, 'COM.1069');
}

function BuildTopAlerts($ref_id, $ref_type, $time, $text, $flag)
{
	$str = $icon = '';
	$color = 'tiles-grape';
	$ref = $ref_id.'.'.$ref_type;
	
	if($ref_type=='scheduler')
		$icon = '<i class="icon-calendar-empty"></i>';
	
	if($flag=='new')	$color = 'tiles-green';
	else if($flag=='old')	$color = 'tiles-grape';
	
	$str = '<div class="row" id="div_alert_'.$ref.'">
			  <div class="col-xs-6 col-sm-9"> <a href="#" onclick="ShowThisAlert(this);" id="ashow.'.$ref.'" class="shortcut-tiles '.$color.'">
				<div class="tiles-row">
				  <div class="col-sm-2" align="center">
					<div class="pull-left"><i class="icon-camera"></i> '.$time.'</div>
				  </div>
				  <div class="col-sm-10">'.$text.' ('.$flag.')</div>
				</div>
				</a> </div>
				<div class="col-xs-6 col-sm-2" align="center"> <a href="#" onclick="SnoozeThisAlert(this);" id="asnooze.'.$ref.'" class="shortcut-tiles '.$color.'">
				<div class="tiles-row">
				  snooze (30 min)
				</div>
				</a> </div>
				<div class="col-xs-6 col-sm-1" align="center"> <a href="#" onclick="CancelThisAlert(this);" id="acancel.'.$ref.'" class="shortcut-tiles '.$color.'">
				<div class="tiles-row">
				  cancel
				</div>
				</a> </div>
			</div>';
	
	return $str;
}

/* function GetServiceDetails($cond='')
{
	$arr = array();
	
	$q = "select iServiceID, cCode, vName, vTheme, cStatus from service where 1 $cond";
	$r = sql_query($q, 'COM.1131');
	while(list($id, $code, $name, $theme, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'code'=>$code, 'name'=>$name, 'theme'=>$theme, 'status'=>$status, 'code_css'=>'<span class="label label-'.$theme.'" title="'.$name.'">'.$code.'</span>', 'name_css'=>'<span class="label label-'.$theme.'">'.$name.'</span>');
	
	return $arr;
}

function GetStandardDetails($cond='')
{
	$arr = array();
	
	$q = "select iServiceStandardID, vName, vTheme, cStatus from service_standard where 1 $cond";
	$r = sql_query($q, 'COM.1143');
	while(list($id, $name, $theme, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'code'=>'', 'name'=>$name, 'theme'=>$theme, 'status'=>$status, 'name_css'=>'<span class="badge badge-'.$theme.'">'.$name.'</span>');
	
	return $arr;
}

function GetCertAgencyDetails($cond='')
{
	$arr = array();
	
	$q = "select iCertAgencyID, vName, cStatus from cert_agency where 1 $cond";
	$r = sql_query($q, 'COM.1155');
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'code'=>'', 'name'=>$name, 'theme'=>'', 'status'=>$status);
	
	return $arr;
}	// */

function GetClientDetails($cond='')
{
	$arr = array();	
	$q = "select iClientID, cCode, vAlias, vName, cStatus from client where 1 $cond";
	$r = sql_query($q, 'COM.1165');
	while(list($id, $code, $alias, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'code'=>$code, 'alias'=>$alias, 'name'=>$name, 'status'=>$status);
	
	return $arr;
}

function GetViewDetails($cond="")
{
	$arr = array();	
	$q = "select iViewID, vName, cStatus from gen_view where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1176');
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>$status);
	
	return $arr;
}

function GetSourceDetails($cond="")
{
	$arr = array();
	$q = "select iLeadSourceID, vName, cStatus from gen_leadsource where 1 $cond order by vName";
	$r = sql_query($q, 'COM.1176');
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>$status);
	
	return $arr;
}
function GetLeadSource($cond="")
{
	$arr = array();	
	$q = "select iLeadSourceID, vName, cStatus from gen_leadsource where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1176');
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>$status);
	
	return $arr;
}
function GetLeadStage($cond="")
{
	$arr = array();	
	$q = "select iLeadStageID, vName, cStatus from gen_leadstage where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1176');
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>$status);
	
	return $arr;
}

function GetZoneDetails($cond="")
{
	$arr = array();	
	$q = "select iZoneID, vName, cStatus from gen_zone where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1187');
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>$status);
	
	return $arr;
}

function GetSpecialReqDetails($cond="")
{
	$arr = array();	
	$q = "select iSpReqID, vName, cStatus from gen_specialreq where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1198');
	while(list($id, $name, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>$status);
	
	return $arr;
}

function GetLocationDetails($cond="")
{
	$arr = array();	
	$q = "select iLocID, vName, iParentID, iAncestorID, iLevel, iRank, cStatus from gen_location where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1209');
	while(list($id, $name, $parentid, $ancestorid, $level, $rank, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>GenerateSpace($level).$name, 'name'=>$name, 'parentid'=>$parentid, 'ancestorid'=>$ancestorid, 'level'=>$level, 'rank'=>$rank, 'status'=>$status);

	return $arr;
}

function GetPropClassDetails($cond="")
{
	$arr = array();	
	$q = "select iPropClassID, vName, iParentID, iAncestorID, iLevel, iRank, cStatus from gen_propclass where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1220');
	while(list($id, $name, $parentid, $ancestorid, $level, $rank, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>GenerateSpace($level).$name, 'name'=>$name, 'parentid'=>$parentid, 'ancestorid'=>$ancestorid, 'level'=>$level, 'rank'=>$rank, 'status'=>$status);

	return $arr;
}

function GetUserDetails($cond="")
{
	$arr = array();	
	$q = "select iUID, vName, vPic, vColor, cStatus from gen_user where 1 $cond order by iLevel, vName";
	$r = sql_query($q, 'COM.1187');
	while(list($id, $name, $pic, $color, $status) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>$status, 'pic'=>$pic, 'color'=>$color);
	
	return $arr;
}

function SetSysIndex($ref_type, $ref_id, $data_arr)
{
	$arr = array();
	
	sql_query("delete from sys_index where cRefType='$ref_type' and iRefID=$ref_id");
	
	foreach($data_arr as $a)
	{
		$a_val = trim(addslashes($a[0]));
		$param_type = $a[1];
		$param_id = $a[2];
		$a_pts = $a[3];
		$content = '';
		
		if(empty($a_val)) continue;
		
		$arr[] = "('$ref_type', $ref_id, '$a_val', '$content', '$param_type', $param_id, 0, $a_pts)";
	}
	
	if(count($arr))
		sql_query('insert into sys_index values '.implode(', ', $arr), 'COM.1256');

}

function UpdateLeadStatus($lead_id)
{
	global $LEADSTATUSID_COMPLETE, $LEADSTATUSID_COLD;
	
	$q = "select iLeadDatID, iLeadStatusID, iScore, dtTask from lead_dat where iLeadID=$lead_id order by dtStart desc, dtEnd desc limit 1";
	$r = sql_query($q, 'COM.1267');
	if(sql_num_rows($r))
	{
		list($ld_id, $ls_id, $ld_score, $ld_date) = sql_fetch_row($r);
		
		$status = ($ls_id==$LEADSTATUSID_COMPLETE || $ls_id==$LEADSTATUSID_COLD)? 'A': 'I';
		
		$q = "update leads set iScore=$ld_score, dtLastActivity='$ld_date', cStatus='$status' where iLeadID=".$lead_id;
		$r = sql_query($q, 'COM.1275');
	}
}

function GetHUDCart()
{
	global $_SESSION; //, $LOC_ARR, $PROPCLASS_ARR;
	
	if(!isset($LOC_ARR)) $LOC_ARR = GetLocationDetails();
	if(!isset($PROPCLASS_ARR)) $PROPCLASS_ARR = GetPropClassDetails();

	$list_cart_lcount = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L']))? count($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L']): 0;
	$list_cart_pcount = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P']))? count($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P']): 0;
	$list_cart_count = ($list_cart_pcount + $list_cart_lcount);

	$str = '<a data-toggle="dropdown" class="dropdown-toggle" href="#"> <i class="fa fa-shopping-cart"></i> <span class="badge bg-theme">'.$list_cart_count.'</span> </a>
  <ul class="dropdown-menu extended inbox">
    <div class="notify-arrow notify-arrow-green"></div>';

	if($list_cart_pcount)
	{
		$str .= '<li>
      <p class="green">'.$list_cart_pcount.' Properties Shortlisted</p>
    </li>';
	
		$id_str = implode(', ', $_SESSION[PROJ_SESSION_ID]->list_cart_arr['P']);
		$q = "select p.iPropertyID, cCode, iLocID, iZoneID, iPropClassID, vPic from property as p left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where p.iPropertyID in ($id_str)";
		$r = sql_query($q, 'COM.1295');
		while(list($x_id, $x_code, $l_id, $z_id, $pc_id, $pp_pic) = sql_fetch_row($r))
		{
			$l_str = (isset($LOC_ARR[$l_id]))? $LOC_ARR[$l_id]['name']: '';
			$pc_str = (isset($PROPCLASS_ARR[$pc_id]))? $PROPCLASS_ARR[$pc_id]['name']: '';

			//$str .= '    <li> <a href="property_edit.php?mode=E&id='.$x_id.'"> <span class="photo"><img alt="avatar" src="'.PROPERTY_PATH.$x_id.'/pics/'.$pp_pic.'"></span> <span class="subject"> <span class="from"><strong style="display:none;">'.$x_code.'</strong>'.$pc_str.'</span> </span> <span class="message">'.$l_str.' </span> </a></li>';
			$filePath = StoreFilePath('PROPERTY_PIC', $pp_pic) ? StoreFilePath('PROPERTY_PIC', $pp_pic)[0] : StoreFilePath('PROPERTY_PATH', '0.jpg')[0];
		
		$str .= '    <li> 
						<a href="property_edit.php?mode=E&id=' . $x_id . '"> 
							<span class="photo">
								<img alt="avatar" src="' . $filePath . '">
							</span> 
							<span class="subject"> 
								<span class="from">
									<strong style="display:none;">' . $x_code . '</strong>' . $pc_str . '
								</span> 
							</span> 
							<span class="message">' . $l_str . ' </span> 
						</a>
					</li>';
		
		}
		
		$str .= '    <li><a href="list_shortlist.php?ref=P">save these properties</a> </li>';	
	}

	if($list_cart_lcount)
	{
		$str .= '<li>
      <p class="green">'.$list_cart_lcount.' Leads Shortlisted</p>
    </li>';
	
		$id_str = implode(', ', $_SESSION[PROJ_SESSION_ID]->list_cart_arr['L']);
		// $q = "select p.iPropertyID, cCode, iLocID, iZoneID, iPropClassID, vPic from property as p left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where p.iPropertyID in ($id_str)";
		$q = "select l.iLeadID, c.vName, c.vLocation from leads as l, client as c where l.iClientID=c.iClientID and l.iLeadID in ($id_str)";
		$r = sql_query($q, 'COM.1295');
		while(list($x_id, $c_name, $c_addr) = sql_fetch_row($r))
		{
			$str .= '    <li> <a href="lead_edit.php?mode=E&id='.$x_id.'"> <span class="subject"> <span class="from"><strong>#'.$x_id.'</strong> '.$c_name.'</span> </span> <span class="message">'.$c_addr.' </span> </a></li>';
		}
		
		$str .= '    <li><a href="list_shortlist.php?ref=L">save these leads</a> </li>';	
	}
	
	if(!$list_cart_count && !$list_cart_pcount)
		$str .= '    <li><p class="green">No Items Shortlisted</p></li>';

	$str .='  </ul>';
	
	return $str;
}

function GetRelevantLocationIdArr($loc_id)
{
	$arr = array();
	$arr[$loc_id] = $loc_id;
	$arr = GetTreeArr('iLocID', 'gen_location', '0', $loc_id, $arr, '3');
	
	return $arr;
}

function GetRelevantPropClassIdArr($pc_id)
{
	$arr = array();
	$arr[$pc_id] = $pc_id;
	$arr = GetTreeArr('iPropClassID', 'gen_propclass', '0', $pc_id, $arr, '3');
	
	return $arr;
}

function GetPropertyPicsStr($property_id, $selected_arr = false)
{
//	global $_SESSION[PROJ_SESSION_ID]->list_pics_arr;
	$str = $cond = '';
	$arr = array();
	
	// $dir_upload = PROPERTY_UPLOAD.$property_id.'/pics/';
	// $dir_path = PROPERTY_PATH.$property_id.'/pics/';
	
	if(!empty($selected_arr) && is_array($selected_arr))
		$cond = " and iPPicID in (".implode(', ', $selected_arr).")";
	
	$q = "select iPPicID, vName, vPic from property_pics where iPropertyID=$property_id and cStatus='A' $cond order by iRank";
	$r = sql_query($q, 'COM.1360');
	while(list($x_id, $x_name, $x_pic) = sql_fetch_row($r))
		if(IsExistFile($x_pic, $dir_upload))
		{
			$arr[$x_id] = array('name'=>$x_name, 'pic'=>$dir_path.$x_pic);
			
			$is_checked = isset($_SESSION[PROJ_SESSION_ID]->list_pics_arr['P'][$property_id][$x_id])? 'checked': '';
			$is_checked = isset($selected_arr[$x_id])? 'checked': '';
						
			$str .= '<label class="col-xs-1" style="border:1px solid #eaeaea;padding:0px;" title="'.$x_name.'"><div><img src="'.$dir_path.$x_pic.'" style="width:100%;" /></div><div><input type="checkbox" name="chk[]" value="P.'.$property_id.'.'.$x_id.'" onclick="ShortListPic(this);" '.$is_checked.' /></div></label>';
		}

	return $str;
}

function BuildPropertyRow($i, $o, $mode=false, $container_style='all')
{
	global $_SESSION, $PROPCLASS_ARR, $LOC_ARR, $ZONE_ARR;
	$is_shortlist_allowed = true;
	$is_list = false;
	
	if($mode=='list' || $mode=='list_add' || $mode=='list_rmv')
	{
		$is_list = true;
		$is_shortlist_allowed = false;
	}

	if($mode=='shortlisted')
		$is_shortlist_allowed = 'hide';
		
	if($mode=='lead')
	{
		
	}
		
	$x_id = db_output2($o->iPropertyID);
	$x_code = db_output2($o->cCode);
//	$ = db_output2($o->vLatitude);
//	$ = db_output2($o->vLongitude);
	$x_location = (isset($o->vLocation))? db_output2($o->vLocation): '';
	$x_dor = db_output2($o->dDor);
	$x_area = db_output2($o->iArea);
	$x_bua = db_output2($o->iAreaBuiltUp);
	$x_price = db_output2($o->iPrice);
	$x_pricelisted = db_output2($o->iPriceListed);
	$x_complexname = db_output2($o->vComplexName);
	$x_develstatus = db_output2($o->cDevelStatus);
//	$ = db_output2($o->dPossessionDate);
	$x_layout = db_output2($o->vLayout);
	$x_overview = db_output2($o->vOverview);
//	$ = db_output2($o->fBrokeragePerc);
	$x_amenities = db_output2($o->vAmenities);
//	$ = db_output2($o->cClearTitle);
//	$ = db_output2($o->cLiabilities);
//	$x_liabilites = db_output2($o->vLiabilitiesDesc);
	$x_dinspect = db_output2($o->dInspection);
	$x_sold = db_output2($o->cSold);
//	$ = db_output2($o->dSold);
//	$ = db_output2($o->iClientID_Buyer);
//	$ = db_output2($o->fAmtSold);
//	$ = db_output2($o->cFeature);
//	$x_listed = db_output2($o->iListed);
//	$ = db_output2($o->dLastList);
//	$x_visited = db_output2($o->iVisited);
	$x_dlastvisit = db_output2($o->dLastVisit);
	$x_rank = db_output2($o->iRank);
	$x_stat = db_output2($o->cStatus);

	$pp_name = db_output2($o->vName);
	$pp_pic = db_output2($o->vPic);

	$client_id = db_output2($o->iClientID);
	$client_name = ($client_id)? GetXFromYID("select vName from client where iClientID=$client_id"): NA;

	$x_desc_arr = $y_desc_arr = $notes_arr = array();

	$propclass_id = db_output2($o->iPropClassID);
	$propclass_name = (isset($PROPCLASS_ARR[$propclass_id]))? $PROPCLASS_ARR[$propclass_id]['name']: false;
	if($propclass_name) $x_desc_arr[] = $propclass_name;
	
	if($x_location!='') $x_desc_arr[] = $x_location;
	
	$loc_id = db_output2($o->iLocID);
	$loc_name = (isset($LOC_ARR[$loc_id]))? $LOC_ARR[$loc_id]['name']: false;
	if($loc_name) $x_desc_arr[] = $loc_name;
	
	$zone_id = db_output2($o->iZoneID);
	$zone_name = (isset($ZONE_ARR[$zone_id]))? $ZONE_ARR[$zone_id]['name']: false;

	if($x_area>0)	$y_desc_arr[] = 'area: '.FormatNumber($x_area).' m<sup>2</sup>';
	if($x_bua>0)	$y_desc_arr[] = 'b.u.a.: '.FormatNumber($x_bua).' m<sup>2</sup>';
	if($x_pricelisted>0)	$y_desc_arr[] = 'price: '.floatval($x_pricelisted).' Cr';
	if($zone_name) $y_desc_arr[] = $zone_name;
	
	$uid_entry = db_output2($o->iUID_entry);
	$uid_inspect = db_output2($o->iUID_Inspected);
	
	$x_desc_str = (count($x_desc_arr))? implode(', ', $x_desc_arr): '';
	$y_desc_str = (count($y_desc_arr))? implode(', ', $y_desc_arr): '';
	$x_pics_listed = '';
	
	
/*	if($shortlist_mode) // being accessed from LIST module
	{
		global $dat_pic_id_arr;
		// $x_pics_list_idstr = (isset($dat_pic_id_arr[$x_id]))? implode(', ', $dat_pic_id_arr[$x_id]): 0;
		$x_pics_list_idarr = (isset($dat_pic_id_arr[$x_id]))? $dat_pic_id_arr[$x_id]: false;
		$x_pics_list = GetPropertyPicsStr($x_id, $x_pics_list_idarr); //  " and iPPicID in ($x_pics_list_idstr) "
	}
	$x_pics = GetPropertyPicsStr($x_id);	// */
	
	if($x_layout!='')	$notes_arr[] = array('tabs'=>'Layout', 'text'=>$x_layout);
	if($x_overview!='')	$notes_arr[] = array('tabs'=>'Overview', 'text'=>$x_overview);
	if($x_amenities!='')$notes_arr[] = array('tabs'=>'Amenities', 'text'=>$x_amenities);
	// if($x_pics_list!='')$notes_arr[] = array('tabs'=>'Attached', 'text'=>$x_pics_list);
	// if($x_pics!='')		$notes_arr[] = array('tabs'=>'Pictures', 'text'=>$x_pics);
	
	$x_code_str = '<a href="property_edit.php?mode=E&id='.$x_id.'">'.$x_code.'</a>';
	$x_stat_str = GetStatusImageString('PROPERTY', $x_stat, $x_id);
	
	$x_pic = $x_id.'.jpg';
//	$ppic_upload = PROPERTY_PATH.$x_id.'/pics/';
//	$ppic_path = PROPERTY_PATH.$x_id.'/pics/';
	
	$is_this_property_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P'][$x_id]))? true: false;
	
	$str = '';

	if($container_style=='all')	$str .= '  <tr>'.NEWLINE;
	if($container_style=='all')	$str .= '	<td>'.NEWLINE;
		
	$str .= '	  <span class="pull-right"><button class="btn btn-xs btn-info"><strong>Score: '.$x_rank.'</strong></button>'.NEWLINE;
	// $str .= '	  <h3><span class="label label-default">Score: '.$x_rank.'</span></h3>'.NEWLINE;
	
	if($is_shortlist_allowed)
		$str .= '	  '.GetShortlistIcon($is_this_property_in_cart, 'P', $x_id, $is_shortlist_allowed).NEWLINE;
		
	if($is_list && ($mode=='list_add' || $mode=='list_rmv'))
		$str .= '	  <input type="checkbox" name="chkdat[]" class="opt_chk" id="chkdat_P.'.$x_id.'" value="'.$x_id.'" '.(($mode=='list_rmv')? 'checked': '').' style="display:none;" />
						<span class="btn btn-sm '.(($mode=='list_rmv')? 'btn-success': 'btn-danger').'" title="'.(($mode=='list_rmv')? 'Remove From List': 'Add To List').'" onclick="ToggleForList(this, \'P\', '.$x_id.');"><i class="fa fa-check"></i> </span>'.NEWLINE;
	
	//$str .= '	  </span> <img src="'.(IsExistFile($pp_pic, PROPERTY_UPLOAD.$x_id.'/pics/')? PROPERTY_PATH.$x_id.'/pics/'.$pp_pic: PROPERTY_PATH.'0.jpg').'" width="10%" class="pull-left" style="border-radius:5px;">'.NEWLINE;
	$filePath = StoreFilePath('PROPERTY_PIC',$pp_pic) ? StoreFilePath('PROPERTY_PIC', $pp_pic)[0] : StoreFilePath('PROPERTY_PATH', '0.jpg')[0];

$str .= '	  </span> <img src="' . $filePath . '" width="10%" class="pull-left" style="border-radius:5px;">' . NEWLINE;

	
	$str .= '	  <div style="border: 0px solid #f00;margin-left:10%;padding-left:5px;"> '.$i.'. '.$x_code_str.' '.$x_desc_str.'<br><em>'.$y_desc_str.'</em>'.NEWLINE;

	$notes_len = count($notes_arr);
	if($notes_len)
	{
		$str .= '		<div>'.NEWLINE;
		$str .= '		  <div>'.NEWLINE;

		$is_first = true;
		foreach($notes_arr as $a_key=>$a)
		{
			if(!$is_first) $str .= ' | ';
			$is_first = false;

			$str .= '			<a href="#" id="tab'.$x_id.'_'.$a_key.'" class="show_tab">'.$a['tabs'].'</a>'.NEWLINE;
		}
		$str .= '	|		<a href="property_pics_gallery.php?property_id='.$x_id.'&ref_type=P&is_popup=1" name="quick_popup" iframe_width="80%" iframe_height="80%">Pictures</a>'.NEWLINE;
		
		$str .= '		  </div>'.NEWLINE;
		$str .= '		  <div>'.NEWLINE;
		
		foreach($notes_arr as $a_key=>$a)
			$str .= '					<div id="tab'.$x_id.'_'.$a_key.'_text" style="display:none;" class="col-sm-12">'.$a['text'].'</div>'.NEWLINE;

		$str .= '		  </div>'.NEWLINE;
		$str .= '		</div>'.NEWLINE;
	}
		
		foreach($notes_arr as $a_key=>$a)
			$str .= '					<div id="tab'.$x_id.'_'.$a_key.'_text" style="display:none;" class="col-sm-12">'.$a['text'].'</div>'.NEWLINE;

		$str .= '		  </div>'.NEWLINE;
		$str .= '		</div>'.NEWLINE;
	

	$str .= '</div>';
	
	if($container_style=='all')	$str .= '	  </td>'.NEWLINE;
	if($container_style=='all')	$str .= '  </tr>'.NEWLINE;
	
	return $str;
}

function GetShortlistIcon($is_this_property_in_cart, $ref_type, $ref_id, $shortlist_mode)
{
	return '<button class="btn btn-xs '.(($is_this_property_in_cart)? 'btn-danger': 'btn-success').'" title="'.(($is_this_property_in_cart)? 'Remove From ShortList': 'Add To ShortList').'" onclick="ShortList(this, \''.$ref_type.'\', '.$ref_id.', \''.$shortlist_mode.'\');"><i class="fa fa-shopping-cart"></i> </button>';
}

function ListResults($type, $cond)
{
	$dat_arr = array();
	
	if($type=='L')
	{
		$cond = str_replace('l.iLeadID', 'iLeadID', $cond);
		$cond = str_replace('iLeadID', 'l.iLeadID', $cond);
		// $q = "select l.*, c.vName, c.vLocation, c.vLandline, c.vMobile, c.vEmail, c.vLocation, c.vAddress, d.iDealID from leads as l left join client as c on l.iClientID=c.iClientID 
		// 		left outer join deal as d on l.iLeadID=d.iLeadID
		// 		where 1 and ($cond) order by dtLastActivity desc, dtLead desc, l.iLeadID desc";
				$cond = !empty($cond) ? $cond : '1=1';
// $q = "SELECT l.*, c.vName, c.vLocation, c.vLandline, c.vMobile, c.vEmail, c.vLocation, 
//             c.vAddress, d.iDealID 
//       FROM leads AS l 
//       LEFT JOIN client AS c ON l.iClientID = c.iClientID 
//       LEFT OUTER JOIN deal AS d ON l.iLeadID = d.iLeadID 
//       WHERE 1 AND ($cond) 
//       ORDER BY dtLastActivity DESC, dtLead DESC, l.iLeadID DESC";
$q = "
SELECT 
    l.*, c.vName,c.vLocation,c.vLandline,c.vMobile,c.vEmail,c.vAddress,d.iDealID, pc.propClassIDs,pv.propViewIDs, pl.propLocIDs
FROM 
    leads AS l
LEFT JOIN 
    client AS c ON l.iClientID = c.iClientID
LEFT OUTER JOIN 
    deal AS d ON l.iLeadID = d.iLeadID
LEFT JOIN (
    SELECT iLeadID, GROUP_CONCAT(DISTINCT iPropClassID) AS propClassIDs
    FROM lead_propclass
    GROUP BY iLeadID
) AS pc ON l.iLeadID = pc.iLeadID
LEFT JOIN (
    SELECT iLeadID, GROUP_CONCAT(DISTINCT iViewID) AS propViewIDs
    FROM lead_views
    GROUP BY iLeadID
) AS pv ON l.iLeadID = pv.iLeadID
LEFT JOIN (
    SELECT iLeadID, GROUP_CONCAT(DISTINCT iLocID) AS propLocIDs
    FROM lead_locations
    GROUP BY iLeadID
) AS pl ON l.iLeadID = pl.iLeadID
WHERE 
    1 AND $cond
ORDER BY 
    l.dtLastActivity DESC, l.dtLead DESC, l.iLeadID DESC
";
// echo $q;
// exit;



	}
	else if($type=='P')
		// $q = "select p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
		// 		p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
		// 		p.iRank/DATEDIFF('".TODAY."', dDor) as iRank, p.cStatus, pp.vPic, pp.vName 
		// 		from property as p left outer join property_pics as pp on p.iPropertyID=pp.iPropertyID and pp.iRank=1 where 1 AND ($cond) order by p.iRank/DATEDIFF('".TODAY."', dDor), iPriceListed desc";
	if (!is_array($cond)) {
	$cond = array($cond);
}

// Extract numeric IDs from conditions like: "p.iPropertyID in (96, 148, ...)"
$ids = [];
foreach ($cond as $c) {
	if (preg_match('/p\.iPropertyID\s+in\s*\(([^)]+)\)/i', $c, $matches)) {
		$ids = explode(',', str_replace(' ', '', $matches[1])); // remove spaces and split
		break; // assuming only one such condition for property IDs
	}
}

$fieldOrder = count($ids) > 0 ? "FIELD(p.iPropertyID, " . implode(',', $ids) . ")" : "p.iPropertyID";

// Join conditions with ' OR ' or use a single one
$whereCond = count($cond) > 1 ? implode(' OR ', $cond) : $cond[0];

$q = "SELECT 
	p.iPropertyID, p.cCode, p.iClientID, p.iPropClassID, p.iZoneID, 
	p.vLocation, p.iLocID, p.vLatitude, p.vLongitude, p.dDor, 
	p.iArea, p.iAreaBuiltUp, p.iPrice, p.iPriceListed, p.vComplexName, 
	p.cDevelStatus, p.dPossessionDate, p.vLayout, p.vOverview, 
	p.fBrokeragePerc, p.vAmenities, p.cClearTitle, p.cLiabilities, 
	p.vLiabilitiesDesc, p.iUID_entry, p.iUID_Inspected, p.dInspection, 
	p.cSold, p.dSold, p.iClientID_Buyer, p.fAmtSold, p.cFeature, 
	p.iListed, p.dLastList, p.iVisited, p.dLastVisit, 
	p.iRank / NULLIF(DATEDIFF('" . TODAY . "', p.dDor), 0) AS iRank, 
	p.cStatus, pp.vPic, pp.vName 
FROM property AS p 
LEFT OUTER JOIN property_pics AS pp 
	ON p.iPropertyID = pp.iPropertyID AND pp.iRank = 1 
WHERE 1 AND ($whereCond) 
ORDER BY $fieldOrder";

	if(isset($q))
	{
		$r = sql_query($q, 'COM.1545');
		$dat_arr = sql_get_data($r);
	}
	
	return $dat_arr;
}

function BuildLeadRow($i, $o, $mode=false, $container_style='all')
{
	global $_SESSION, $LEAD_STATUS_ARR, $PROPCLASS_ARR, $LOC_ARR, $USER_ARR;
	$is_shortlist_allowed = true;
	$is_list = false;
	
	if($mode=='list' || $mode=='list_add' || $mode=='list_rmv')
	{
		$is_list = true;
		$is_shortlist_allowed = false;
	}

	if($mode=='shortlisted')
		$is_shortlist_allowed = 'hide';
		
	$x_id = $o->iLeadID;
	$x_dt = FormatDateForIMS($o->dtLead);
	$x_budget_min = floatval($o->iBudget_min);
	$x_budget_max = floatval($o->iBudget_max);
	$x_notes = db_output2($o->vNotes);
	$x_details = db_output2($o->vDetails);
	$x_dtlast = FormatDateForIMS($o->dtLastActivity);
	$x_score = $o->iScore;
	$x_stat = db_output2($o->cStatus);
	
	// $propclass_id = $o->iPropClassID;
	// $loc_id = $o->iLocID;
	$zone_id = $o->iZoneID;
	$u_id = $o->iUID;

	$x_budget_str = SetRangeStr($x_budget_min, $x_budget_max, ' Cr');

	$x_desc_str = '';
	// if(isset($PROPCLASS_ARR[$propclass_id]))	$x_desc_str .= ', '.$PROPCLASS_ARR[$propclass_id]['name'];
	// if(isset($LOC_ARR[$loc_id])) 				$x_desc_str .= ', '.$LOC_ARR[$loc_id]['name'];
	if(isset($ZONE_ARR[$zone_id]))				$x_desc_str .= ', '.$ZONE_ARR[$zone_id]['name'];
	// if($x_budget>0)								$x_desc_str .= ', '.floatval($x_budget).' Cr';
	if($x_budget_str)							$x_desc_str .= ', '.$x_budget_str;
	if($x_details)								$x_desc_str .= ', "<em>'.$x_details.'</em>"';
	if($x_desc_str!='')							$x_desc_str = '<div>'.substr($x_desc_str, 2).'</div>';
	
	$c_id = $o->iClientID;
	$c_name = $o->vName;
	$c_location = $o->vLocation;
	$c_address = $o->vAddress;
	$c_phone = $o->vLandline;
	$c_mobile = $o->vMobile;
	$c_email = $o->vEmail;
	$c_str = BuildClientDetails($c_location, '', $c_phone, $c_mobile, $c_email);
	if($c_str!='') $c_str = '- <em>'.$c_str.'</em> ';
	
	$ls_id = $o->iLeadStatusID;
	//  DFA($LEAD_STATUS_ARR[$ls_id]);
	// exit;

	//$ls_name = (isset($LEAD_STATUS_ARR[$ls_id]))? $LEAD_STATUS_ARR[$ls_id]: 'NA';
	$ls_name = (isset($LEAD_STATUS_ARR[$ls_id]['name'])) ? $LEAD_STATUS_ARR[$ls_id]['name'] : 'NA';

	
	$deal_id = (!empty($o->iDealID))? $o->iDealID: 0;
	JustID($deal_id);

	$x_css = ($x_stat!='A')? 'warning': 'success';
	$is_this_lead_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['L'][$x_id]))? true: false;

	$str = '';		
	$str .= '<tr>';
	$str .= '  <td class="'.$x_css.'" align="right">'.$i.'.</td>';
	$str .= '  <td class="'.$x_css.'">'.$x_dt.'</td>';
	$str .= '  <td class="'.$x_css.'"><span class="pull-right">';

	if($deal_id)
		$str .= '<a href="deal_edit.php?mode=E&id='.$deal_id.'" class="btn btn-xs btn-warning"><i class="fa fa-search"></i> Deal</a>';

	$str .= '<span class="div_score" data-score="'.$x_score.'"></span>';
	
	if($is_shortlist_allowed)
		$str .= '	  '.GetShortlistIcon($is_this_lead_in_cart, 'L', $x_id, $is_shortlist_allowed).NEWLINE;
		
	if($is_list && ($mode=='list_add' || $mode=='list_rmv'))
		$str .= '	  <input type="checkbox" name="chkdat[]" class="opt_chk" id="chkdat_L.'.$x_id.'" value="'.$x_id.'" '.(($mode=='list_rmv')? 'checked': '').' style="display:none;" />
						<span class="btn btn-xs '.(($mode=='list_rmv')? 'btn-success': 'btn-danger').'" title="'.(($mode=='list_rmv')? 'Remove From List': 'Add To List').'" onclick="ToggleForList(this, \'L\', '.$x_id.');"><i class="fa fa-check"></i> </span>'.NEWLINE;

	// $str .= '		<button class="btn '.($is_this_lead_in_cart)? 'btn-danger': 'btn-success'.'" title="'.($is_this_lead_in_cart)? 'Remove From List': 'Add To List'.'" onclick="ShortList(this, 'L', '.$x_id.');"> <i class="fa fa-shopping-cart"></i> </button>';
	$str .= '		</span><a href="lead_edit.php?mode=E&id='.$x_id.'">'.$c_name.'</a> '.$c_str.$x_desc_str.'</td>';
	$str .= '  <td class="'.$x_css.'">'.((isset($USER_ARR[$u_id]))? $USER_ARR[$u_id]['name']: 'n/a').'</td>';
	$str .= '  <td class="'.$x_css.'">'.$x_dtlast.'</td>';
	$str .= '  <td class="'.$x_css.'">'.$ls_name.'</td>';
	$str .= '</tr>';

	return $str;
}

function GetLeadSourceDetails($cond='')
{
	$arr = array();	
	$q = "select iLeadSourceID, vName from gen_leadsource where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1611');
	while(list($id, $name) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>'A');
	
	return $arr;
}

function GetLeadStatusDetails($cond='')
{
	$arr = array();	
	$q = "select iLeadStatusID, vName from lead_status where 1 $cond order by iRank, vName";
	$r = sql_query($q, 'COM.1622');
	while(list($id, $name) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>'A');
	
	return $arr;
}
function GetStaffDetails($cond='')
{
	$arr = array();	
	$q = "select iUID, vName from gen_user where 1 $cond order by vName";
	$r = sql_query($q, 'COM.1624');
	while(list($id, $name) = sql_fetch_row($r))
		$arr[$id] = array('id'=>$id, 'text'=>$name, 'name'=>$name, 'status'=>'A');
	
	return $arr;
}
function ParseKeywordSearch($keywords)
{
	$cond = '';
	$tmp = $arr = array();
	
	$tmp = explode(',', $keywords);
	
	foreach($tmp as $t)
	{
		$t = trim($t);
		if(strpos($t, ':')!==false)
		{
			list($key, $value) = explode(':', $t);
			$arr[$key][$value] = $value;
		}
	}
	
	$match_arr = $like_arr = $sound_arr = array();
	$match_str = $like_str = $sound_str ='';
	
	foreach($arr as $key=>$param_arr)
	{
		$key_cond = '';
		
		if($key=='view')
			$key_cond = " and i.cParamType='V'";
		else if($key=='location')
			$key_cond = " and i.cParamType='L'";
		else if($key=='type')
			$key_cond = " and i.cParamType='PC'";
		else if($key=='zone')
			$key_cond = " and i.cParamType='Z'";
		else if($key=='client')
			$key_cond = " and i.cParamType='C'";
		// else if($key=='area')
		// 	$key_cond = " and i.cParamType='AR'";
		
		foreach($param_arr as $str)
		{
			$match_arr[] = (strpos($str, ' '))? '"'.$str.'"': $str;			
			$like_arr[] = "(vContent like '%$str%' $key_cond)";
		}
	}
	
	if(!count($match_arr)) // no keywords found.. hard check now...
	{
		$match_arr[] = $keywords;
		$like_arr[] = "(vContent like '%$keywords%')";
	}
		
	$match_str = implode(' ', $match_arr);
	$like_str = implode(' or ', $like_arr);
	
	return array("and (match(i.vContent) against ('$match_str') or ($like_str))", $match_str);
}

function BuildPropertyPanel($i, $o, $mode=false, $container_style='all')
{
	global $_SESSION, $PROPCLASS_ARR, $LOC_ARR, $ZONE_ARR, $VIEW_ARR;
	$is_shortlist_allowed = true;
	$is_list = false;
	
	if($mode=='list' || $mode=='list_add' || $mode=='list_rmv')
	{
		$is_list = true;
		$is_shortlist_allowed = false;
	}

	if($mode=='shortlisted')
		$is_shortlist_allowed = 'hide';
		
	if($mode=='lead')
	{
		
	}
	
	$x_id = db_output2($o->iPropertyID);
	$x_code = db_output2($o->cCode);
	$x_location = (isset($o->vLocation))? db_output2($o->vLocation): '';
//	$ = db_output2($o->vLatitude);
//	$ = db_output2($o->vLongitude);
	$x_dor = db_output2($o->dDor);
	$x_area = db_output2($o->iArea);
	$x_bua = db_output2($o->iAreaBuiltUp);
	$x_price = db_output2($o->iPrice);
	$x_pricelisted = db_output2($o->iPriceListed);
	$x_complexname = db_output2($o->vComplexName);
	$x_develstatus = db_output2($o->cDevelStatus);
//	$ = db_output2($o->dPossessionDate);
	$x_layout = db_output2($o->vLayout);
	$x_overview = db_output2($o->vOverview);
//	$ = db_output2($o->fBrokeragePerc);
	$x_amenities = db_output2($o->vAmenities);
//	$ = db_output2($o->cClearTitle);
//	$ = db_output2($o->cLiabilities);
//	$x_liabilites = db_output2($o->vLiabilitiesDesc);
	$x_dinspect = db_output2($o->dInspection);
	$x_sold = db_output2($o->cSold);
//	$ = db_output2($o->dSold);
//	$ = db_output2($o->iClientID_Buyer);
//	$ = db_output2($o->fAmtSold);
	$x_feat = db_output2($o->cFeature);
//	$x_listed = db_output2($o->iListed);
//	$ = db_output2($o->dLastList);
//	$x_visited = db_output2($o->iVisited);
	$x_dlastvisit = db_output2($o->dLastVisit);
	$x_rank = db_output2($o->iRank);
	$x_stat = db_output2($o->cStatus);

	$pp_name = db_output2($o->vName);
	$pp_pic = db_output2($o->vPic);

	$client_id = db_output2($o->iClientID);
	$client_name = ($client_id)? GetXFromYID("select vName from client where iClientID=$client_id"): NA;

	$x_desc_arr = $notes_arr = array();

	$propclass_id = db_output2($o->iPropClassID);
	$propclass_name = (isset($PROPCLASS_ARR[$propclass_id]))? $PROPCLASS_ARR[$propclass_id]['name']: false;
//	if($propclass_name) $x_desc_arr[] = $propclass_name;
	
	$zone_id = db_output2($o->iZoneID);
	$zone_name = (isset($ZONE_ARR[$zone_id]))? $ZONE_ARR[$zone_id]['name']: false;
//	if($zone_name) $x_desc_arr[] = $zone_name;
	
	$loc_id = db_output2($o->iLocID);
	$loc_name = (isset($LOC_ARR[$loc_id]))? $LOC_ARR[$loc_id]['name']: false;
//	if($loc_name) $x_desc_arr[] = $loc_name;
	
	$uid_entry = db_output2($o->iUID_entry);
	$uid_inspect = db_output2($o->iUID_Inspected);
	
	$x_desc_str = (count($x_desc_arr))? implode(', ', $x_desc_arr): '';
	$x_pics_listed = '';
	
	if($x_layout!='')	$notes_arr[] = array('tabs'=>'Layout', 'text'=>$x_layout);
	if($x_overview!='')	$notes_arr[] = array('tabs'=>'Overview', 'text'=>$x_overview);
	if($x_amenities!='')$notes_arr[] = array('tabs'=>'Amenities', 'text'=>$x_amenities);
	
	$x_code_str = '<a>'.$x_code.'</a>'; // '<a href="property_edit.php?mode=E&id='.$x_id.'">'.$x_code.'</a>';
	$x_sold_str = '';
	$price_str = '<span class="btn btn-primary btn-xs">'.floatval($x_pricelisted).' Cr</span>'; 
	if($x_sold=='Y')
	{
		$x_sold_str = ' style="border:2px solid #f00;"';
		$price_str = '<span class="btn btn-danger btn-xs" title="'.floatval($x_pricelisted).' Cr">Sold</span>';
	}
	
	$x_stat_str = GetStatusImageString('PROPERTY', $x_stat, $x_id);
	
	$x_area_str = '';
	if($x_bua>1) $x_area_str .= '/ BUA: '.$x_bua;
	if($x_area>1) $x_area_str .= '/ Area: '.$x_area;
	if($x_area_str!='') $x_area_str = substr($x_area_str, 2).' m<sup>2</sup>';
	
	// $x_pic = PROPERTY_PATH.'0.jpg'; // $x_id.'.jpg';
	// $is_pics = true;
	// if(IsExistFile('tmb_'.$pp_pic, PROPERTY_UPLOAD.$x_id.'/pics/')) $x_pic = PROPERTY_PATH.$x_id.'/pics/tmb_'.$pp_pic;
	// else if(IsExistFile($pp_pic, PROPERTY_UPLOAD.$x_id.'/pics/')) $x_pic = PROPERTY_PATH.$x_id.'/pics/'.$pp_pic;
	// else $is_pics = false;

//	$x_pic = PROPERTY_PATH.'0.jpg'; // $x_id.'.jpg';
	//$x_pic = StoreFilePath('PROPERTY_PIC', '0.jpg')[0]; // Default to '0.jpg'.
	$x_pic ='';
	$is_pics = true;
	
	if (StoreFilePath('PROPERTY_PIC', $pp_pic)) {
		$x_pic = StoreFilePath('PROPERTY_PIC' , $pp_pic)[0];
	} 
	elseif(!empty($pp_pic) && StoreFileExist('PROPERTY_PIC', $pp_pic))
	{
		$x_pic = StoreFilePath('PROPERTY_PIC', '0.jpg')[0]; // Default to '0.jpg'.
	}
	// elseif (StoreFilePath('PROPERTY_PIC/' . $x_id . '/pics/', $pp_pic)) {
	// 	$x_pic = StoreFilePath('PROPERTY_PIC/' . $x_id . '/pics/', $pp_pic)[0];
	// } 
	else {
		$is_pics = false;
	}
	
	
	$is_this_property_in_cart = (isset($_SESSION[PROJ_SESSION_ID]->list_cart_arr['P'][$x_id]))? true: false;

	$shortlist_str = ($is_shortlist_allowed)? GetShortlistIcon($is_this_property_in_cart, 'P', $x_id, $is_shortlist_allowed): '';

	$list_str = ($is_list && ($mode=='list_add' || $mode=='list_rmv'))? '<input type="checkbox" name="chkdat[]" class="opt_chk" id="chkdat_P.'.$x_id.'" value="'.$x_id.'" '.(($mode=='list_rmv')? 'checked': '').' style="display:none;" /><span class="btn btn-xs '.(($mode=='list_rmv')? 'btn-success': 'btn-danger').'" title="Remove From List" onclick="ToggleForList(this, \'P\', '.$x_id.');"><i class="fa fa-check"></i> </span>': '';
			
	$str = '';
	$str .= '<div class="col-lg-3 col-md-3 col-sm-3 mb">';
	$str .= '	<div class="property-panel pn2" '.$x_sold_str.'><a href="property_edit.php?mode=E&id='.$x_id.'">';
	if($x_feat=='Y')
		$str .= '   <div class="badge badge-hot-property" title="Hot Property"><i class="fa fa-fire"></i></div>';

	$str .= '		<div class="property-bg" style="background: url('.$x_pic.') no-repeat center center;  background-size: cover;">';
	$str .= '			<div class="property-header"><div class="col-sm-6 col-xs-6">'.$propclass_name.'</div><div class="col-sm-6 col-xs-6 goright">'.$x_location.'</div></div>';
	$str .= '			<div class="property-footer"><div class="col-sm-6 col-xs-6">'.$i.'. '.$x_code.'</div><div class="col-sm-6 col-xs-6 goright">'.$x_area_str.'</div></div>';
	$str .= '		</div></a>';
//	$str .= '		<div class="property-title">'.$x_code.'</div>';
	$str .= '		<div class="property-text"><div class="col-sm-6 col-xs-6">'.$loc_name.'</div><div class="col-sm-6 col-xs-6 goright">'.$price_str.' '.$shortlist_str.' '.$list_str.'</div>';
	
	if(count($notes_arr))
	{
		$str .= '	  <div>'.NEWLINE;

		$is_first = true;
		foreach($notes_arr as $a_key=>$a)
		{
			if(!$is_first) $str .= ' | ';
			$is_first = false;

			$str .= '	<a href="#" id="tab'.$x_id.'_'.$a_key.'" onclick="return false;" class="show_tab">'.$a['tabs'].'</a>'.NEWLINE;
		}
		
		if($is_pics)
			$str .= '	|	<a href="property_pics_gallery.php?property_id='.$x_id.'&ref_type=P&is_popup=1" name="quick_popup" iframe_width="60%" iframe_height="90%">Pictures</a>'.NEWLINE;
		
		$str .= '	  </div>'.NEWLINE;
		$str .= '	  <div>'.NEWLINE;
		
		foreach($notes_arr as $a_key=>$a)
			$str .= '					<div id="tab'.$x_id.'_'.$a_key.'_text" style="display:none;border:1px solid #eaeaea;background-color:#eaeaea;">'.$a['text'].'</div>'.NEWLINE;

		$str .= '	  </div>'.NEWLINE;
	}
	
	$str .= '		</div>';
	$str .= '	</div>';
	$str .= '</div>';
	
	if($i%4==0)
	$str .= '<br clear="all">';
	
	return $str;
}

function BuildClientDetails($location, $address, $phone, $mobile, $email)
{
	$str = '';
	if($location!='') $str .= ', '.$location;
	if($address!='') $str .= ', '.$address;
	if($phone!='') $str .= ', '.$phone;
	if($mobile!='') $str .= ', '.$mobile;
	if($email!='') $str .= ', '.$email;
	
	return ($str!='')? substr($str, 2): '';
}

function GetHUDNotifications()
{
	global $sess_user_id; //, $LOC_ARR, $PROPCLASS_ARR;

	$q = "select a.iLogOID, iSection, iID, vTable, vDesc, a.dtDate, a.iUID from log_operations as a, log_notifications as b 
			where a.iLogOID=b.iLogOID and b.iUID=$sess_user_id and b.cSeen='N'
			order by a.dtDate desc"; // and (b.cSeen='N' or DATE_FORMAT(dtDate, '%Y-%m-%d')='".TODAY."') // case when cSeen='N' then 0 else 1 end
	$r = sql_query($q, 'COM.1836');
	$record_count = sql_num_rows($r);

	$str = '<a data-toggle="dropdown" class="dropdown-toggle" href="#"> <i class="fa fa-bell"></i> <span class="badge bg-theme" id="span_notification_count">'.$record_count.'</span> </a>
  <ul class="dropdown-menu extended inbox">
	<div class="notify-arrow notify-arrow-green"></div>';
		$str .= '<li><p class="green">'.$record_count.' Notifications Listed</p></li>';

	while(list($x_id, $x_section, $ref_id, $ref_tble, $x_desc, $x_dt, $u_id) = sql_fetch_row($r))
	{
		if($ref_tble=='P') 		$x_url = 'property_edit.php?mode=E&id='.$ref_id;
		else if($ref_tble=='C') $x_url = 'client_edit.php?mode=E&id='.$ref_id;
		else 					$x_url = '#';
		
		// $str .= '    <li><a href="'.$x_url.'" style="padding:5px 2px !important; white-space:normal;"><span class="subject" style="display:block;border:0px none #f00;"><button id="notify.'.$x_id.'" class="btn btn-success btn-xs fa fa-check log_read pull-right"></button> <span><strong>'.FormatDateForIMS($x_dt).': </strong> '.$x_desc.'</span></span></a></li>';
		$str .= '    <li><a href="#" style="padding:5px 2px !important; white-space:normal;"><span class="subject" style="display:block;border:0px none #f00;"><button id="notify.'.$x_id.'" class="btn btn-success btn-xs fa fa-check log_read pull-right"></button> <span onclick="GoToPage(\''.$x_url.'\');"><strong>'.FormatDateForIMS($x_dt).': </strong> '.$x_desc.'</span></span></a></li>';
	}

	$str .= '    <li><a href="#">view archive</a> </li>';	
	$str .='  </ul>';
	
	return $str;
}

function GetPropertyName($id)
{
	$name = '';
	
	$q = "select p.iPropertyID, p.cCode, p.iPriceListed, p.vComplexName, p.cStatus, pc.vName, l.vName
			from property as p left outer join gen_propclass as pc on p.iPropClassID=pc.iPropClassID
			left outer join gen_location as l on p.iLocID=l.iLocID
			where iPropertyID=$id order by cCode, iPropertyID";
	$r = sql_query($q, 'AUT.12');
	
	while(list($id, $code, $price, $complex, $status, $prop_class, $location) = sql_fetch_row($r))
	{
		$name = '#'.$code;

		if(!empty($prop_class))	$name .= ', '.$prop_class;
		if(!empty($location))	$name .= ', '.$location;
		if($complex!='')	$name .= ' "'.$complex.'"';
		if($price>0)	$name .= ' ('.floatval($price).' Cr)';
	}

	
	return $name;
}

function UpdateSOPStage($deal_id)
{
	$completion_perc = 0;
	
	$q = "update deal_checklist as a, sop_checklist as b set a.cStatus='A' where a.iSOPCLID=b.iSOPCLID and a.iDealID=$deal_id and a.cStatus!='A' and a.cDone='A' and (b.cVerifyReqd='N' or (b.cVerifyReqd='Y' and a.cVerified='A'))";
	// echo $q.'<br />';
	$r = sql_query($q, 'COM.1910');	
	
	$q = "update deal_checklist as a, sop_checklist as b set a.cStatus='I' where a.iSOPCLID=b.iSOPCLID and a.iDealID=$deal_id and a.cStatus!='I' and (a.cDone!='A' or (b.cVerifyReqd='Y' and a.cVerified!='A'))";
	// echo $q.'<br />';
	$r = sql_query($q, 'COM.1915');	
	
	$sop_id = GetXFromYID("SELECT a.iSOPID from deal_checklist as a, sop_stage as b where a.iSOPID=b.iSOPID and iDealID=$deal_id and a.cStatus!='A' order by iRank limit 1");
	JustID($sop_id);
	
	$checklist_arr = GetXArrFromYID("select cStatus, count(*) from deal_checklist where iDealID=$deal_id group by cStatus", '3');	
	$checklist_count = array_sum($checklist_arr);
	$checklist_done = isset($checklist_arr['A'])? $checklist_arr['A']: 0;

	$completion_perc = ($checklist_count > 0)? round($checklist_done/ $checklist_count * 100): 0;

	if(empty($sop_id)) $sop_id = GetXFromYID("SELECT a.iSOPID from deal_checklist as a, sop_stage as b where a.iSOPID=b.iSOPID and iDealID=$deal_id order by iRank limit 1");
	if(empty($sop_id)) $sop_id = 0;
	
	$status = ($completion_perc>=100)? 'A': 'I';
	
	$q = "update deal set iSOPStageID=$sop_id, iComplScore=$completion_perc, dtLastActivity=now(), cStatus='$status' where iDealID=$deal_id";
	$r = sql_query($q, 'AUT.12');
}


function LogClientChanges($cid, $cid_old, $cname, $cphone, $cmobile, $cemail)
{	
	if(empty($cid_old)) $cid_old = $cid;
	
	if(!empty($cid)) //  && !empty($cid_old)
	{
		$cname_old = $clandline_old = $cmobile_old = $cemail_old = '';
		$q = "select vName, vLandline, vMobile, vEmail from client where iClientID=$cid";
		$r = sql_query($q, 'CL_E.112');
		if(sql_num_rows($r))
			list($cname_old, $clandline_old, $cmobile_old, $cemail_old) = sql_fetch_row($r);

		$q = "update client set vLandline='$cphone', vMobile='$cmobile', vEmail='$cemail' where iClientID=$cid";
		$r = sql_query($q, 'P_E.242');
		
		if(trim($cname_old) != trim($cname))
			LogThis(0, $cid, 'C', $cname_old.' is now '.$cname);
		
		if(trim($clandline_old) != trim($cphone))
			LogThis(0, $cid, 'C', $cname.'\'s landline no changed '.$clandline_old.' to '.$cphone);
		
		if(trim($cmobile_old) != trim($cmobile))
			LogThis(0, $cid, 'C', $cname.'\'s mobile no changed '.$cmobile_old.' to '.$cmobile);
		
		if(trim($cemail_old) != trim($cemail))
			LogThis(0, $cid, 'C', $cname.'\'s email changed '.$cemail_old.' to '.$cemail);
	}
}

function SetPropertyStats($property_id)
{
	$rank = $list_ctr = $visit_ctr = 0;
	$list_dt = $visit_dt = $list_start_dt = '';
	
	$q = "select count(*), DATE_FORMAT(max(dtList), '%Y-%m-%d'), DATE_FORMAT(min(dtList), '%Y-%m-%d') from lead_property where iPropertyID=$property_id";
	$r = sql_query($q, 'P_E.617');
	if(sql_num_rows($r))
		list($list_ctr, $list_dt, $list_start_dt) = sql_fetch_row($r);
	
	if($list_ctr && !empty($list_dt) && !empty($list_start_dt))
	{
		// $q = "select count(*), DATE_FORMAT(max(dVisit), '%Y-%m-%d') from lead_property where iPropertyID=$property_id and dVisit!='0000-00-00'";
		 $q = "SELECT COUNT(*), DATE_FORMAT(MAX(dVisit), '%Y-%m-%d') FROM lead_property WHERE iPropertyID = $property_id AND dVisit IS NOT NULL ";

		$r = sql_query($q, 'P_E.622_1');
		if(sql_num_rows($r))
			list($visit_ctr, $visit_dt) = sql_fetch_row($r);
		
		$rank_arr = GetXArrFromYID("select cReaction, count(*) from lead_property where iPropertyID=$property_id and cReaction!='0' group by cReaction", '3');
		
		$visit_yes = (isset($rank_arr['Y']))? $rank_arr['Y']: 0;
		$visit_no = (isset($rank_arr['N']))? $rank_arr['N']: 0;
		
		$duration_months = DateDiff($list_start_dt, $list_dt) / 30;
		if(empty($duration_months)) $duration_months = 1;
		
		$rank = $visit_ctr + ($visit_yes - $visit_no); // round(($visit_ctr + ($visit_yes - $visit_no))/ $duration_months, 2);
	}
	
	$q = "update property set iListed=$list_ctr, dLastList='$list_dt', iVisited=$visit_ctr, dLastVisit='$visit_dt', iRank=$rank where iPropertyID=$property_id";
	$r = sql_fetch_row($r);
}
?>