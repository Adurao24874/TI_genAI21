<?php
require_once('./includes/common.php');

require 'includes/libs/vendor/autoload.php';

use Mpdf\Mpdf;

// require_once('./tcpdf/config/lang/eng.php');
// require_once('./tcpdf/tcpdf.php');

if(isset($_GET["id"])) $txtlistid = $_GET["id"];
else if(isset($_POST["txtlistid"])) $txtlistid = $_POST["txtlistid"];
else $txtlistid = "0";

$q = "select * from list where iListID=$txtlistid";
$r = sql_query($q, 'LIST_E.55');
if(!sql_num_rows($r))
{
	header("location: $edit_url");
	exit;
}
$o = sql_fetch_object($r); 

$txttype = db_output($o->cType);
$txtname = db_output($o->vName);
$txtdesc = db_output($o->vDesc);
$txtsqlcond = stripslashes($o->vSQLCond);
$txtdtinit = $o->dtInit;
$txtuid_init = $o->iUID_init;
$txtdtedit = $o->dtEdit;
$txtuid_edit = $o->iUID_edit;
$rdflag = db_output($o->cFlag);
$rdfeat = db_output($o->cFeat);
$rdstatus = db_output($o->cStatus);

// echo "1\n";
// echo "$txtlistid\n";
// echo "2\n";
// echo "$txttype\n";
$id_arr = GetXArrFromYID("select iRefID from list_dat where iListID=$txtlistid and cType='$txttype'");
$id_str = count($id_arr)? implode(', ', $id_arr): '0';
$list_cond='';
$list_cond = ($txttype=='L')? ' iLeadID in ('.$id_str.')': ' p.iPropertyID in ('.$id_str.')';

$dat_arr = ListResults($txttype, $list_cond);
// echo $txttype;
// echo $list_cond;
// DFA($dat_arr);
// exit;
$dat_len = count($dat_arr);
$dat_ids = $dat_pic_id_arr = array();

if($dat_len)
{
	$q = "select iRefID, iPicID from list_dat_pics where iListID=$txtlistid and cType='$txttype'";
	$r = sql_query($q, 'LIST_E.193');
	while(list($ref_id, $pic_id) = sql_fetch_row($r))
		$dat_pic_id_arr[$ref_id][$pic_id] = $pic_id;
}

$list_param_arr = GetXArrFromYID("select b.vField, b.vName from list_param_assoc as a, gen_param as b where a.iParamID=b.iParamID and iListID=$txtlistid order by b.iRank", '3');

// data starts here...
$pg_arr = array();
if($txttype=='P')
{
	foreach($dat_arr as $i=>$o)
	{
		$x_id = db_output($o->iPropertyID);
		$x_code = db_output($o->cCode);

		// $x_area = db_output($o->iArea);
		// $x_bua = db_output($o->iAreaBuiltUp);

		// $pp_name = db_output($o->vName);
		//$pp_pic = db_output($o->vPic);
		$propPicArr=array();
		$propPicArr=sql_get_data(sql_query("select vName,vPic,isFeatured from property_pics where iPropertyID=$x_id and cStatus='A' order by iRank", 'PDF_I.213'));

		// $propclass_id = db_output($o->iPropClassID);
		// $zone_id = db_output($o->iZoneID);

		$str = '<table cellpadding="4" cellspacing="0" border="0">';
		$str .= '<tr><td style="border-bottom:1px solid #eaeaea;" width="18%"><strong>Option '.($i+1).'</strong></td><td style="border-bottom:1px solid #eaeaea;" width="82%">&nbsp;</td></tr>';
	
/*		if(isset($PROPCLASS_ARR[$propclass_id]))
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;" width="18%"><strong>Type:</strong></td><td style="border-bottom:1px solid #eaeaea;" width="82%">'.$PROPCLASS_ARR[$propclass_id]['name'].'</td></tr>';
		
		if(isset($ZONE_ARR[$zone_id]))
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>Zone:</strong></td><td style="border-bottom:1px solid #eaeaea;">'.$ZONE_ARR[$zone_id]['name'].'</td></tr>';
		
		if($x_area > 0)
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>Area of Plot:</strong></td><td style="border-bottom:1px solid #eaeaea;">'.number_format($x_area).' sq.m / '.number_format(CalcSQMetersToSQFeet($x_area)).' sq.ft</td></tr>';
		
		if($x_bua > 0)
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>Built Up Area:</strong></td><td style="border-bottom:1px solid #eaeaea;">'.number_format($x_bua).' sq.m / '.number_format(CalcSQMetersToSQFeet($x_bua)).' sq.ft</td></tr>';	// */
			// echo "5555";
		$featured_pic = '';
		foreach ($propPicArr as $pic) {
			if ($pic->isFeatured == 'Y') {
				// echo "1\n";
			$featured_pic = $pic->vPic;
			break;
			}
		}
		// echo $featured_pic;
		$src='';
		if (!empty($featured_pic) && StoreFileExist('PROPERTY_PIC', $featured_pic)) {
			list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $featured_pic);
			$src = $FilePath;
	// echo "2\n";
	// 	echo $src;
	// 	exit;
			$str .= '<tr><td colspan="2" style="height:40px;">&nbsp;</td></tr>';
			$str .= '<tr><td colspan="2" align="center"><img src="'.$src.'" height="400px"></td></tr>';
		}
	
		
			foreach($list_param_arr as $param_field=>$param_name)
		{
			$td_str = '';
			
			if($param_field=='iPropClassID' && isset($PROPCLASS_ARR[$o->$param_field]))
				$td_str = $PROPCLASS_ARR[$o->$param_field]['name'];
			else if($param_field=='iZoneID' && isset($ZONE_ARR[$o->$param_field]))
				$td_str = $ZONE_ARR[$o->$param_field]['name'];
			else if($param_field=='iLocID' && isset($LOC_ARR[$o->$param_field]))
				$td_str = $LOC_ARR[$o->$param_field]['name'];
			else if($param_field=='fBrokeragePerc')
				$td_str = floatval($o->$param_field).' % + GST';
			else if($param_field=='iPriceListed')
				$td_str = floatval($o->$param_field).' Cr';
			else if($param_field=='cClearTitle' && isset($YN_ARR[$o->$param_field]))
				$td_str = $YN_ARR[$o->$param_field];
			else if($param_field=='dPossessionDate')
				$td_str = FormatDate($o->$param_field);
			else if($param_field=='iArea' && $o->$param_field>0)
				$td_str = number_format($o->$param_field).' sq.m / '.number_format(CalcSQMetersToSQFeet($o->$param_field)).' sq.ft';
			else if($param_field=='iAreaBuiltUp' && $o->$param_field>0)
				$td_str = number_format($o->$param_field).' sq.m / '.number_format(CalcSQMetersToSQFeet($o->$param_field)).' sq.ft';
			else if($param_field=='VIEWS')
			{
				$views_arr = GetXArrFromYID("select iViewID from property_views where iPropertyID=$x_id");
				
				$views_str = '';
				foreach($views_arr as $view_id)
					if(isset($VIEW_ARR[$view_id]))
						$views_str .= ', '.$VIEW_ARR[$view_id]['text'];
						
				if($views_str!='') $td_str = substr($views_str, 1);
			}
			else
				$td_str = $o->$param_field;

			if(empty($td_str)) continue; //$str .= '<tr><td>'.$param_field.'</td><td><hr></td></tr>';
			
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>'.$param_name.':</strong></td><td style="border-bottom:1px solid #eaeaea;">'.$td_str.'</td></tr>';
		}
		// $src='';
		// if (!empty($pp_pic) && StoreFileExist('PROPERTY_PIC', $pp_pic)) {
		// 	list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $pp_pic);
		// 	$src = $FilePath;
	
		// 	$str .= '<tr><td colspan="2" style="height:40px;">&nbsp;</td></tr>';
		// 	$str .= '<tr><td colspan="2" align="center"><img src="'.$src.'" height="400px"></td></tr>';
		// }
		$other_pics = array_filter($propPicArr, function($pic) use ($featured_pic) {
			return $pic->vPic !== $featured_pic;
		});

		
		if (!empty($other_pics)) {
			$str .= '<tr><td colspan="2" style="height:40px;">&nbsp;</td></tr>';
			$str .= '<tr><td colspan="2"><table cellpadding="4" cellspacing="0" border="0" width="100%"><tr>';

			$col_count = 0;
			foreach ($other_pics as $pic) {
				if (StoreFileExist('PROPERTY_PIC', $pic->vPic)) {
					list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $pic->vPic);
					$str .= '<td align="center" style="border:1px solid #eaeaea; padding:5px;">';
					$str .= '<img src="' . $FilePath . '" height="200px"><br>';
					if (!empty($pic->vName)) {
						$str .= '<span style="font-size:12px;">' . htmlspecialchars($pic->vName) . '</span>';
					}
					$str .= '</td>';
					$col_count++;

					if ($col_count % 2 == 0) {
						$str .= '</tr><tr>';
					}
				}
			}

			// Close any unclosed row
			if ($col_count % 2 != 0) {
				$str .= '<td>&nbsp;</td>'; // Add an empty cell for alignment
			}

			$str .= '</tr></table></td></tr>';
		}
			
		$str .= '</table>';

		$pg_arr[] = $str;
	}
	
	
} 

// PDF Generation starts here...
$STYLE_STR = '<style>
    td { font-size: 30px; }
    .div_body { font-family: Arial, sans-serif; }
</style>';

$mpdf = new Mpdf([
    'mode' => 'utf-8',
    'format' => 'A4',
    'margin_left' => 10,
    'margin_right' => 10,
    'margin_top' => 10,
    'margin_bottom' => 10,
    'margin_header' => 5,
    'margin_footer' => 5
]);

$mpdf->SetTitle('Property Management Group');
$mpdf->SetAuthor('PMG');
$mpdf->SetCreator('PMG');
$mpdf->SetSubject('Property Management Group - Property List');

$mpdf->SetHTMLHeader('<div style="text-align:center; font-weight: bold;">Property Management Group</div>');
$mpdf->SetHTMLFooter('<div style="text-align:center;">Page {PAGENO} of {nbpg}</div>');

foreach ($pg_arr as $no => $data) {
    $data = str_replace('<!-- -->', '', $data);
    $data = preg_replace("/>\s+</", '><', $data);
    $data = preg_replace("/(<)([0-9]){1,}/", '&lt;$2', $data);

    $mpdf->AddPage();
    $html = $STYLE_STR . '<div class="div_body">' . $data . '</div>';
    $mpdf->WriteHTML($html);
}

$file_name = 'property_list_' . $txtlistid . '.pdf';
$mpdf->Output($file_name, 'I'); // 'I' to display in browser, 'D' to force download

?>
