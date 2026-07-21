<?php
require_once('./includes/common.php');

require_once('./tcpdf/config/lang/eng.php');
require_once('./tcpdf/tcpdf.php');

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

$id_arr = GetXArrFromYID("select iRefID from list_dat where iListID=$txtlistid and cType='$txttype'");
$id_str = count($id_arr)? implode(', ', $id_arr): '0';

$list_cond = ($txttype=='L')? ' iLeadID in ('.$id_str.')': ' p.iPropertyID in ('.$id_str.')';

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

$list_param_arr = GetXArrFromYID("select b.vField, b.vName from list_param_assoc as a, gen_param as b where a.iParamID=b.iParamID and iListID=$txtlistid order by b.iRank", '3');

// data starts here...
if($txttype=='P')
{
	foreach($dat_arr as $i=>$o)
	{
		$x_id = db_output($o->iPropertyID);
		$x_code = db_output($o->cCode);

		$x_area = db_output($o->iArea);
		$x_bua = db_output($o->iAreaBuiltUp);

		$pp_name = db_output($o->vName);
		$pp_pic = db_output($o->vPic);

/*		$x_dor = db_output($o->dDor);
		$x_price = db_output($o->iPrice);
		$x_pricelisted = db_output($o->iPriceListed);
		$x_complexname = db_output($o->vComplexName);
		$x_develstatus = db_output($o->cDevelStatus);
	//	$ = db_output($o->dPossessionDate);
		$x_layout = db_output($o->vLayout);
		$x_overview = db_output($o->vOverview);
	//	$ = db_output($o->fBrokeragePerc);
		$x_amenities = db_output($o->vAmenities);
	//	$ = db_output($o->cClearTitle);
	//	$ = db_output($o->cLiabilities);
	//	$x_liabilites = db_output($o->vLiabilitiesDesc);
		$x_dinspect = db_output($o->dInspection);
		$x_sold = db_output($o->cSold);
	//	$ = db_output($o->dSold);
	//	$ = db_output($o->iClientID_Buyer);
	//	$ = db_output($o->fAmtSold);
	//	$ = db_output($o->cFeature);
	//	$x_listed = db_output($o->iListed);
	//	$ = db_output($o->dLastList);
	//	$x_visited = db_output($o->iVisited);
		$x_dlastvisit = db_output($o->dLastVisit);
		$x_rank = db_output($o->iRank);
		$x_stat = db_output($o->cStatus);
	
	
		$client_id = db_output($o->iClientID);
		$client_name = ($client_id)? GetXFromYID("select vName from client where iClientID=$client_id"): NA;
	
		$x_desc_arr = $notes_arr = array();
*/	
		$propclass_id = db_output($o->iPropClassID);
		$zone_id = db_output($o->iZoneID);
/*		
		
		$loc_id = db_output($o->iLocID);
		$loc_name = (isset($LOC_ARR[$loc_id]))? $LOC_ARR[$loc_id]['name']: false;
		if($loc_name) $x_desc_arr[] = $loc_name;
		
		$uid_entry = db_output($o->iUID_entry);
		$uid_inspect = db_output($o->iUID_Inspected);
		
		$x_desc_str = (count($x_desc_arr))? implode(', ', $x_desc_arr): '';
		$x_pics_listed = '';
*/
		$str = '<table cellpadding="4" cellspacing="0" border="0">';
		// $str .= '<tr><td style="border-bottom:1px solid #eaeaea;" width="18%"><strong>Option '.($i+1).'</strong></td><td style="border-bottom:1px solid #eaeaea;" width="82%">#'.$x_code.'</td></tr>';
		$str .= '<tr><td style="border-bottom:1px solid #eaeaea;" width="18%"><strong>Option '.($i+1).'</strong></td><td style="border-bottom:1px solid #eaeaea;" width="82%">&nbsp;</td></tr>';
	
		if(isset($PROPCLASS_ARR[$propclass_id]))
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;" width="18%"><strong>Type:</strong></td><td style="border-bottom:1px solid #eaeaea;" width="82%">'.$PROPCLASS_ARR[$propclass_id]['name'].'</td></tr>';
		
		if(isset($ZONE_ARR[$zone_id]))
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>Zone:</strong></td><td style="border-bottom:1px solid #eaeaea;">'.$ZONE_ARR[$zone_id]['name'].'</td></tr>';
		
		if($x_area > 0)
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>Area of Plot:</strong></td><td style="border-bottom:1px solid #eaeaea;">'.number_format($x_area).' sq.m / '.number_format(CalcSQMetersToSQFeet($x_area)).' sq.ft</td></tr>';
			
		if($x_bua > 0)
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>Built Up Area:</strong></td><td style="border-bottom:1px solid #eaeaea;">'.number_format($x_bua).' sq.m / '.number_format(CalcSQMetersToSQFeet($x_bua)).' sq.ft</td></tr>';

		foreach($list_param_arr as $param_field=>$param_name)
		{
			$td_str = '';

			if($param_field=='iLocID' && isset($LOC_ARR[$o->$param_field]))
				$td_str = $LOC_ARR[$o->$param_field]['name'];
			else if($param_field=='fBrokeragePerc')
				$td_str = floatval($o->$param_field).' % + Service Tax';
			else if($param_field=='iPriceListed')
				$td_str = floatval($o->$param_field).' Cr';
			else if($param_field=='cClearTitle' && isset($YN_ARR[$o->$param_field]))
				$td_str = $YN_ARR[$o->$param_field];
			else if($param_field=='dPossessionDate')
				$td_str = FormatDate($o->$param_field);
			else if($param_field=='VIEWS')
			{
				$views_arr = GetXArrFromYID("select iViewID from property_views where iPropertyID=$x_id");
				$views_str = '';
				foreach($views_arr as $view_id)
					if(isset($VIEW_ARR[$view_id]))
						$views_str .= ', '.$VIEW_ARR[$view_id]['text'];
						
				if($views_str=='') $td_str = substr($views_str, 1);
			}
			else
				$td_str = $o->$param_field;

			if(empty($td_str)) continue; //$str .= '<tr><td>'.$param_field.'</td><td><hr></td></tr>';
			
			$str .= '<tr><td style="border-bottom:1px solid #eaeaea;"><strong>'.$param_name.':</strong></td><td style="border-bottom:1px solid #eaeaea;">'.$td_str.'</td></tr>';
		}
		
		if(IsExistFile($pp_pic, PROPERTY_UPLOAD.$x_id.'/pics/'))
		{
			$str .= '<tr><td colspan="2" style="height:40px;">&nbsp;</td></tr>';
			$str .= '<tr><td colspan="2" align="center"><img src="'.PROPERTY_PATH.$x_id.'/pics/'.$pp_pic.'" height="400px"></td></tr>';
		}
			
		$str .= '</table>';

		$pg_arr[] = $str;
	}
	
	 DFA($pg_arr); exit;
} // if($form_mode=='U')

// PDF Generation starts here...
$STYLE_STR = '<style type="text/css">td {font-size:30px;}</style>';

class PMG_PDF extends TCPDF
{
	function Header()
	{
		$ormargins = $this->getOriginalMargins();
		$headerfont = $this->getHeaderFont();

		$header_x_left = $ormargins['left'];
		$header_x_right = $ormargins['right'];
		$page_width = $this->pagedim[$this->page]['wk'];
		$center_x = round(($page_width - $header_x_right - $header_x_left)/ 2);

		$cur_page_no = $this->getPage();
	}
	
	function Footer()
	{
		$cur_y = $this->GetY();
		$ormargins = $this->getOriginalMargins();
		$this->SetTextColor(0, 0, 0);
		//set style for cell border
		$line_width = 0.85 / $this->getScaleFactor();
		$this->SetLineStyle(array('width' => $line_width, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(0, 0, 0)));
		
		if (empty($this->pagegroups)) {
			$pagenumtxt = $this->l['w_page'].' '.$this->getAliasNumPage().' of '.$this->getAliasNbPages();
		} else {
			$pagenumtxt = $this->l['w_page'].' '.$this->getPageNumGroupAlias().' of '.$this->getPageGroupAlias();
		}
		$this->SetY($cur_y-3);
		
		$cur_page_no = $this->getPage();
		$this->Cell(0, 0, 'Page '.($cur_page_no).' ', '0', 0, 'C', 0, '', 0);
	}
}

$z=1;

$pdf = new PMG_PDF('P', PDF_UNIT, 'A4', true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('PMG');
$pdf->SetTitle('Property Management Group');
$pdf->SetSubject('Property Management Group - Property List');
//$pdf->SetKeywords('TCPDF, PDF, example, test, guide');

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE.'', '');

// set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

//set margins
$pdf->SetMargins(10, 10, 10);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(5);

//$pdf->setPrintFooter(false);

//set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 0);

//set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

//set some language-dependent strings
$pdf->setLanguageArray($l);

// ---------------------------------------------------------

// set font
$pdf->SetFont('helvetica', '', 10);


//$output = file_get_contents(SITE_ADDRESS.'rpt_health_card.php?id='.$visit_id.'&version='.$z.'&unit='.$pdf_unit.'&pdf=1&rand='.rand());
//$output = ReplaceNewlines($output);
//$output = str_replace('<!-- -->', '', $output);
//$output = preg_replace("/>\s+</",'><', $output); 
//$output = preg_replace("/(<)([0-9]){1,}/", '&lt;$2', $output);
	//$output = str_replace('>', '&gt;', $output);
//	$output = str_replace('<br />', '<table cellpadding="0" border="0" width="100%"><tr><td></td></tr></table>', $output);
	
	//echo $output;
	
// $data_arr = explode('[PAGE_START]', $output);

foreach($pg_arr as $no=>$data)
{		
	// $data = ReplaceNewlines($data);
	$data = str_replace('<!-- -->', '', $data);
	$data = preg_replace("/>\s+</",'><', $data); 
	$data = preg_replace("/(<)([0-9]){1,}/", '&lt;$2', $data);

	$pdf->AddPage('P'); // add a page
	$html = $STYLE_STR.'<div class="div_body">'.$data.'</div>';	// define some HTML content with style
	// $html = '<div class="div_body">'.$data.'</div>';	// define some HTML content with style
	$pdf->writeHTML($html, true, false, true, false, '');	// output the HTML content
}	// */

$pdf->SetCellPadding(0);
$pdf->lastPage();

$file_name = 'property_list_'.$txtlistid.'.pdf';
$pdf->Output($file_name, 'I');
?>
