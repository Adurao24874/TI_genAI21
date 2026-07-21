<?php
require_once('./includes/common.php');

require 'includes/libs/vendor/autoload.php';

use Mpdf\Mpdf;

if (isset($_GET["id"]))
    $txtlistid = $_GET["id"];
else if (isset($_POST["txtlistid"]))
    $txtlistid = $_POST["txtlistid"];
else
    $txtlistid = "0";

$q = "select * from list where iListID=$txtlistid";
$r = sql_query($q, 'LIST_E.55');
if (!sql_num_rows($r)) {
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
$id_str = count($id_arr) ? implode(', ', $id_arr) : '0';
$list_cond = '';
$list_cond = ($txttype == 'L') ? ' iLeadID in (' . $id_str . ')' : ' p.iPropertyID in (' . $id_str . ')';

$dat_arr = ListResults($txttype, $list_cond);
// DFA($dat_arr);
// exit;
$dat_len = count($dat_arr);
$dat_ids = $dat_pic_id_arr = array();

if ($dat_len) {
    $q = "select iRefID, iPicID from list_dat_pics where iListID=$txtlistid and cType='$txttype'";
    $r = sql_query($q, 'LIST_E.193');
    while (list($ref_id, $pic_id) = sql_fetch_row($r))
        $dat_pic_id_arr[$ref_id][$pic_id] = $pic_id;
}

$list_param_arr = GetXArrFromYID("select b.vField, b.vName from list_param_assoc as a, gen_param as b where a.iParamID=b.iParamID and iListID=$txtlistid order by b.iRank", '3');
// DFA($list_param_arr);
// exit;
// data starts here...
$pg_arr = array();
if ($txttype == 'P') {
    // DFA($dat_arr);
    foreach ($dat_arr as $i => $o) {
        $x_id = db_output($o->iPropertyID);
        $x_code = db_output($o->cCode);
        $prop_name = GetXFromYID("select vName from property_website_details where iPropertyID=$x_id and cStatus='A'");
        // if(empty($prop_name))
        // {

        // }
        $propPicArr = array();
        $propPicArr = sql_get_data(sql_query("select vName,vPic,isFeatured from property_pics where iPropertyID=$x_id and cStatus='A' order by iRank LIMIT 6", 'PDF_I.213'));
        $featured_pic = '';
        // foreach ($propPicArr as $pic) {
        // 	if ($pic->isFeatured == 'Y') {
        // 	$featured_pic = $pic->vPic;
        // 	break;
        // 	}
        // }

        foreach ($list_param_arr as $param_field => $param_name) {

            // Reset $td_str for each parameter
            $td_str = '';

            if ($param_field == 'iPropClassID' && isset($PROPCLASS_ARR[$o->$param_field])) {
                $prop_class = $PROPCLASS_ARR[$o->$param_field]['name'];
            } else if ($param_field == 'iZoneID' && isset($ZONE_ARR[$o->$param_field])) {
                $prop_zone = $ZONE_ARR[$o->$param_field]['name'];
            } else if ($param_field == 'iLocID' && isset($LOC_ARR[$o->$param_field])) {
                $prop_loc = $LOC_ARR[$o->$param_field]['name'];
                $prop_loc_area = '';
                if (!empty($o->vLocation)) {
                    $prop_loc_area = db_output2($o->vLocation);
                }
            } else if ($param_field == 'fBrokeragePerc') {
                $brokerage_fee = !empty($o->$param_field) ? floatval($o->$param_field) : '';
            } else if ($param_field == 'iPriceListed') {
                $price_listed = !empty($o->$param_field) ? floatval($o->$param_field) . ' CR' : '';
            } else if ($param_field == 'cClearTitle' && isset($YN_ARR[$o->$param_field])) {
                $clear_title = $YN_ARR[$o->$param_field];
            } else if ($param_field == 'dPossessionDate') {
                $possession_date = !empty($o->$param_field) ? FormatDate($o->$param_field) : '';
            } else if ($param_field == 'vOverview') {
                $prop_overview = !empty($o->$param_field) ? db_output2($o->$param_field) : '';
            } else if ($param_field == 'vLayout') {
                $prop_layout = !empty($o->$param_field) ? db_output2($o->$param_field) : '';
            } else if ($param_field == 'vAmenities') {
                $prop_amenities = !empty($o->$param_field) ? db_output2($o->$param_field) : '';
            } else if ($param_field == 'iArea' && $o->$param_field > 0) {
                $area = number_format($o->$param_field) . ' sq.m / ' . number_format(CalcSQMetersToSQFeet($o->$param_field)) . ' sq.ft';
            } else if ($param_field == 'iAreaBuiltUp' && $o->$param_field > 0) {
                $buildup_area = number_format($o->$param_field) . ' sq.m / ' . number_format(CalcSQMetersToSQFeet($o->$param_field)) . ' sq.ft';
            } else if ($param_field == 'VIEWS') {
                $views_arr = GetXArrFromYID("select iViewID from property_views where iPropertyID=$x_id");
                $views_str = '';
                foreach ($views_arr as $view_id)
                    if (isset($VIEW_ARR[$view_id]))
                        $views_str .= ', ' . $VIEW_ARR[$view_id]['text'];
                if ($views_str != '')
                    $td_str = substr($views_str, 2);
            } else {
                $td_str = isset($o->$param_field) ? $o->$param_field : '';
            }

            // Unset property variables if empty to avoid carrying over previous values
            if ($param_field == 'iPropClassID' && empty($o->$param_field)) $prop_class = '';
            if ($param_field == 'iZoneID' && empty($o->$param_field)) $prop_zone = '';
            if ($param_field == 'iLocID' && empty($o->$param_field)) { $prop_loc = ''; $prop_loc_area = ''; }
            if ($param_field == 'fBrokeragePerc' && empty($o->$param_field)) $brokerage_fee = '';
            if ($param_field == 'iPriceListed' && empty($o->$param_field)) $price_listed = '';
            if ($param_field == 'cClearTitle' && empty($o->$param_field)) $clear_title = '';
            if ($param_field == 'dPossessionDate' && empty($o->$param_field)) $possession_date = '';
            if ($param_field == 'vOverview' && empty($o->$param_field)) $prop_overview = '';
            if ($param_field == 'vLayout' && empty($o->$param_field)) $prop_layout = '';
            if ($param_field == 'vAmenities' && empty($o->$param_field)) $prop_amenities = '';
            if ($param_field == 'iArea' && (empty($o->$param_field) || $o->$param_field <= 0)) $area = '';
            if ($param_field == 'iAreaBuiltUp' && (empty($o->$param_field) || $o->$param_field <= 0)) $buildup_area = '';
            if ($param_field == 'VIEWS' && empty($views_str)) $views_str = '';

            if (empty($td_str))
                continue; //$str .= '<tr><td>'.$param_field.'</td><td><hr></td></tr>';


        }

        $str = '<body style="">';

        //    $str .= '<table width="100%" cellpadding="0" cellspacing="0" align="center" bgcolor="#ffffff">';
        //    if (!empty($featured_pic) && StoreFileExist('PROPERTY_PIC', $featured_pic)) {
        // 	list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $featured_pic);
        // 	$src = $FilePath;
        //    $str .= '<tbody><tr><td align="center"><img src="'.$src.'" width="100%" height="75%" colspan="10"  alt="" border="0" /></td></tr></tbody>';

        //   }

        //   $other_pics = array_filter($propPicArr, function($pic) use ($featured_pic) {
        // 	return $pic->vPic !== $featured_pic;
        // 	});
        //    $str .= '</table>';

        $str .= '<table width="900" cellpadding="0" cellspacing="0" align="center" bgcolor="#782C61" style="padding: 10px;border-top:3px solid #F8C411;border-bottom:3px solid #F8C411;">';
        $str .= '<tr><td height="10"></td></tr>';
        $str .= '<tr><td><table><tr>';
        $str .= '
         <td width="20%" style="background-color: #F8C411; vertical-align: middle; text-align: center; height: 40px;">
         <table width="100%" height="100%" cellpadding="0" cellspacing="0">
            <tr>
               <td align="center" valign="middle">
         <img src="img/img1.PNG" alt="" border="0" />PROPERTY ' . ($i + 1) . '<br>
               </td>
            </tr>
         </table>
         </td>
         ';
        // $str .= '<img src="img/img1.PNG" alt="" border="0" />PROPERTY '.($i+1).'<br></td></tr>';
        $str .= '<tr><td height="10"></td></tr>';
        $str .= '<tr> <td width="20%">';
        $str .= '<img src="img/logo.png" alt="" border="0" /><br><br>';
        $str .= '</tr>';
        $str .= '<td width="5%"></td>';
        $str .= '<td width="75%" style="font-family: Mulish;color: #ffffff;">';
        $str .= '<div style="font-size:26px;font-weight: 700;padding: 5px 0px;">' . $prop_class . '</div>';
        //  $str .= '<div style="font-size:20px;font-weight: 700;padding: 5px 0px;">'.$prop_zone.'</div>';
        if (!empty($price_listed)) {
            $str .= '<div style="font-size:24px;font-weight: 700;padding: 5px 0px;">' . $price_listed . '</div>';
        }
        if (!empty($brokerage_fee)) {
            $str .= '<div style="font-size:18px;font-weight: 500;">(Brokerage fee of ' . $brokerage_fee . '% + GST is applicable)</div>';
        }

        if (!empty($prop_loc)) {
            $str .= '<div style="font-size:18px;font-weight: 500;">Location: ' . $prop_loc . ' - ' . $prop_loc_area . '</div>';
        }
        $str .= '</td>';
        $str .= '</tr><tr><td height="10"></td></tr>
         </table></td></tr>';

        $str .= '<tr><td style="border-top:1px solid white;"><table width="100%"><tr><td height="5" colspan="10"></td></tr><tr>';

        //  $str .= '<td width="30%" align="left">';
        //  $str .= '<div style="font-family: Mulish;font-size:16px;font-weight: 500;color: white;display: flex;align-items: center;text-align: left;"><img src="img/icon1.PNG" alt="" border="0" />'.$prop_loc.'</div>';
        //  $str .= '</td>';

        $str .= '<td width="70%" align="left">';
        $str .= '<div style="display: flex;justify-content: end;gap:20px;">';
        if (!empty($area)) {
            $str .= '<span style="font-family: Mulish;font-size:16px;font-weight: 500;color: white;display: flex;align-items: center;text-align: right;margin-right:10px;"><img src="img/icon2.PNG" alt="" border="0" /> Plot Area: ' . $area . ' &nbsp;&nbsp;</span>';
        }
        if (!empty($buildup_area)) {

            $str .= '<span style="font-family: Mulish;font-size:16px;font-weight: 500;color: white;display: flex;align-items: center;text-align: right;"><img src="img/icon3.PNG" alt="" border="0" /> Built-up Area: ' . $buildup_area . '</span>';
        }
        $str .= '</div>';
        $str .= '</td></tr></table></td></tr>';
        $str .= '<tr><td height="5" colspan="10"></td></tr>';
        $str .= '</table>';

        // $str .= '<table width="900" bgcolor="#ffffff" cellpadding="0" cellspacing="0" align="center"><tr>';
        // $str .= '<td style="padding: 10px;"><img src="img/gallery1.PNG" width="100%" alt="" border="0" /></td>';
        // $str .= '<td style="padding: 10px;"><img src="img/gallery2.PNG" width="100%" alt="" border="0" /></td>';
        // $str .= '<td style="padding: 10px;"><img src="img/gallery3.PNG" width="100%" alt="" border="0" /></td>';


        //      if (!empty($propPicArr)) {
        //         $str .= '<table width="900" bgcolor="#ffffff" cellpadding="0" cellspacing="0" align="center">';
        //         $count = 0;
        //         foreach ($propPicArr as $pic) {
        //            if ($count % 3 == 0) {
        //              if ($count > 0) {
        //                $str .= '</tr>'; // Close the previous row
        //              }
        //              $str .= '<tr>'; // Start a new row
        //            }
        //            $src = "";
        //            if (StoreFileExist('PROPERTY_PIC', $pic->vPic)) {
        //              list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $pic->vPic);
        //              $src = $FilePath;
        //            }
        //            $str .= '<td style="padding: 10px;"><img src="' . $src . '" width="100%"  height="80%" alt="" border="0" /></td>';
        //             $count++;
        //          }
        //          if ($count % 3 != 0) {
        //            $str .= '</tr>'; // Close the last row if not already closed
        //         }
        //         $str .= '</table>';
        //       }

        if (!empty($propPicArr)) {
            $str .= '<table width="" bgcolor="#ffffff" cellpadding="0" cellspacing="0" align="center">';
            $count = 0;
            foreach ($propPicArr as $pic) {
                if ($count % 3 == 0) {
                    if ($count > 0) {
                        $str .= '</tr>'; // Close the previous row
                    }
                    $str .= '<tr>'; // Start a new row
                }
                $src = "";
                if (StoreFileExist('PROPERTY_PIC', $pic->vPic)) {
                    list($FilePath, $FileSize, $FileType) = StoreFilePath('PROPERTY_PIC', $pic->vPic);
                    $src = $FilePath;
                }
                // Each image cell is 33.33% wide
                $str .= '<td style="width: 33.33%; padding: 10px;"><img src="' . $src . '" width="100%"  height="80%" alt="" border="0" /></td>';
                $count++;
            }

            // 👇 Add empty <td>s if last row has less than 3 images
            $remaining = $count % 3;
            if ($remaining != 0) {
                for ($i = 0; $i < 3 - $remaining; $i++) {
                    $str .= '<td style="width: 33.33%; padding: 10px;"></td>';
                }
                $str .= '</tr>'; // Close the last row
            } else {
                $str .= '</tr>'; // Close the last row if it's full
            }

            $str .= '</table>';
        }


        if (!empty($views_str)) {
            $str .= '<table width="900" bgcolor="#ffffff" cellpadding="20" cellspacing="0" align="center"><tr>';
            $str .= '<td width="20%" style="background-color: #F8C411;text-align: center;font-family: Mulish;font-size:20px;font-weight: 500;">VIEWS</td>';
            $str .= '<td style="background-color: #FEF4CF;text-align: left;font-family: Mulish;font-size:18px;font-weight: 500;">';
            $str .= '<span style="font-family: Mulish;font-size:16px;font-weight: 500;display: flex;align-items: center;text-align: left;"><img src="img/home.PNG" alt="" border="0" />' . $views_str . '</span>';
            $str .= '</td></tr></table>';
        }

        if (!empty($prop_layout)) {
            $str .= '<table width="900" bgcolor="#ffffff" cellpadding="5" cellspacing="0" align="center">';
            $str .= '<tr><td height="15" colspan="10"></td></tr>';
            $str .= '<tr><td style="text-align: center;font-family: Mulish;font-size:20px;font-weight: bold;">LAYOUT</td></tr>';
            $str .= '<tr><td style="text-align: center;font-family: Mulish;font-size:16px;font-weight: 500; line-height: 1.5;">';
            $str .= '' . $prop_layout . '';
            $str .= '</td></tr>';
            $str .= '<tr><td height="15" colspan="10"></td></tr></table>';
        }
        if (!empty($prop_overview)) {
            $str .= '<table width="900" bgcolor="#FEF4CF" cellpadding="5" cellspacing="0" align="center">';
            $str .= '<tr><td height="15" colspan="10"></td></tr>';
            $str .= '<tr><td style="text-align: center;font-family: Mulish;font-size:20px;font-weight: bold;">OVERVIEW</td></tr>';
            $str .= '<tr><td style="text-align: center;font-family: Open Sans, Mulish, sans-serif;font-size:16px;font-weight: 500; line-height: 1.5;">';
            // Preserve line breaks and paragraphs with extra spacing
            $str .= nl2br($prop_overview);
            $str .= '</td></tr>';
            $str .= '<tr><td height="15" colspan="10"></td></tr></table>';
        }
        if (!empty($prop_amenities)) {
            $str .= '<table width="900" bgcolor="#ffffff" cellpadding="5" cellspacing="0" align="center">';
            $str .= '<tr><td height="15" colspan="10"></td></tr>';
            $str .= '<tr><td style="text-align: center;font-family: Mulish;font-size:20px;font-weight: bold;">AMENITIES</td></tr>';
            $str .= '<tr><td style="text-align: center;font-family: Open Sans, Mulish;font-size:16px;font-weight: 500; line-height: 1.5;">';
            $str .= '' . $prop_amenities . '';
            $str .= '<tr><td height="15" colspan="10"></td></tr>';
            $str .= '</table>';
        }
        $str .= '</body>';

        $pg_arr[] = $str;
    }


}

// PDF Generation starts here...
$STYLE_STR = '<style>
  
    @font-face{
      font-family:Mulish;
      src: url(font/Mulish.ttf);
      }

      ::marker {
         font-size: 18px;
         color: #782C61;
         vertical-align: end;
      }

</style>';

$mpdf = new Mpdf([
    'mode' => 'utf-8',
    'format' => 'A4',
    'margin_left' => 5,
    'margin_right' => 5,
    'margin_top' => 5,
    'margin_bottom' => 5,
    'margin_header' => 2,
    'margin_footer' => 2
]);

$mpdf->SetTitle('Property Management Group');
$mpdf->SetAuthor('PMG');
$mpdf->SetCreator('PMG');
$mpdf->SetSubject('Property Management Group - Property List');

// $mpdf->SetHTMLHeader('<div style="text-align:center; font-weight: bold;">Property Management Group</div>');
// $mpdf->SetHTMLFooter('<div style="text-align:center;">Page {PAGENO} of {nbpg}</div>');

foreach ($pg_arr as $no => $data) {
    $data = str_replace('<!-- -->', '', $data);
    $data = preg_replace("/>\s+</", '><', $data);
    $data = preg_replace("/(<)([0-9]){1,}/", '&lt;$2', $data);

    $mpdf->AddPage();
    $html = $STYLE_STR . '<div class="div_body">' . $data . '</div>';
    if (isset($_GET['debug']) && $_GET['debug'] == '1') {
        echo $html;
        exit;
    }
    $mpdf->WriteHTML($html);

}

$file_name = 'property_list_' . $txtlistid . '.pdf';
$mpdf->Output($file_name, 'I'); // 'I' to display in browser, 'D' to force download

?>