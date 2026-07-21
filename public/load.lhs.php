<?php
if(!$is_popup)
{
?>
<!--sidebar start-->
<aside>
  <div id="sidebar"  class="nav-collapse ">
    <!-- sidebar menu start-->
    <ul class="sidebar-menu" id="nav-accordion">
      <p class="centered"><a href="#"><img src="<?php echo (!empty($sess_user_pic))? $sess_user_pic: 'assets/img/ui-sam.jpg'; ?>" class="img-circle" width="60"></a></p>
      <h5 class="centered"><?php echo $sess_user_name; ?></h5>
      <?php echo GenerateMenu($MENU_ARR, $_file_module, $_file_name); ?>
    </ul>
    <!-- sidebar menu end-->
  </div>
</aside>
<!--sidebar end-->
<?php
}

function GenerateMenu($MENU_ARR, $_file_module, $_file_name)
{
	$str = $xstr = '';
	
	foreach($MENU_ARR as $M)
	{
		if(!isset($M['TEXT']))
			continue;

		$mnu_text = $M['TEXT'];
		$mnu_file = $M['HREF'];
		$mnu_img = (isset($M['IMG']))? $M['IMG']: '';
		$mnu_class = (isset($M['CSS']))? $M['CSS']: ''; // strtolower(str_replace(' ', '_', $mnu_text));
		$mnu_icon = (isset($M['ICON']))? $M['ICON']: 'icon-home'; // strtolower(str_replace(' ', '_', $mnu_text));
		$is_submenu = (!empty($M['IS_SUB']))? true: false;

		$li_class = $submnu_count = '';
		if($is_submenu)
		{
			$li_class .= 'sub-menu';
			$submnu_count = ' <span class="badge badge-info">'.count($M['SUB']).'</span>';
		}

		$submnu_count = '';

		$mnu_active_css = (IsInThisMenuLevel($M, $_file_name))? 'active': '';

		$str .= '<li class="'.$li_class.'"><a href="'.$mnu_file.'" class="'.$mnu_class.' '.$mnu_active_css.'"><i class="'.$mnu_icon.'"></i> <span>'.$mnu_text.'</span>'.$submnu_count.'</a>';

		if($is_submenu)
		{
			$SM_ARR = $M['SUB'];

			$str .= '  <ul class="sub">'.NEWLINE;
			
			foreach($SM_ARR as $SM)
			{
				if(!isset($SM['TEXT']))
					continue;
		
				$sub_mnu_file = $SM['HREF'];
				$sub_mnu_text = (!isset($SM['TEXT']))? $sub_mnu_file: $SM['TEXT'];
				$sub_mnu_img = (isset($SM['IMG']))? $SM['IMG']: '';
				$sub_mnu_class = (isset($SM['CSS']))? $SM['CSS']: ''; // strtolower(str_replace(' ', '_', $mnu_text));
				$sub_mnu_js = '';
				
				if(isset($SM['ONCLICK']))
					$sub_mnu_js .= ' onclick="'.$SM['ONCLICK'].'"';
	
				$SUB_MNU_KEY = 'new sub menu';

				$submnu_active_css = (IsInThisMenuLevel($SM, $_file_name))? 'active': '';

				$str .= '    <li class="'.$submnu_active_css.'"><a href="'.$sub_mnu_file.'"'.$sub_mnu_js.'>'.$sub_mnu_text.'</a></li>'.NEWLINE;
				
//				if(isset($SM['SUB']))
//					foreach($SM['SUB'] as $SN)
//						if(isset($SN['HREF']))
//							$str .= '    <li><a href="'.$SN['HREF'].'" style="display:none;">*'.$sub_mnu_text.'</a></li>'.NEWLINE;
			}
			
			$str .= '  </ul>'.NEWLINE;
		}


		$str .= '</li>'.NEWLINE;
	}

	return $str;
}
?>
