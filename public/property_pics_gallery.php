<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Pictures';

if (!empty($_GET['property_id'])) $txtpropertyid = $_GET['property_id'];
else if (!empty($_POST['txtpropertyid'])) $txtpropertyid = $_POST['txtpropertyid'];
else $txtpropertyid = 0;

if (!empty($_GET['list_id'])) $txtlistid = $_GET['list_id'];
else if (!empty($_POST['txtlistid'])) $txtlistid = $_POST['txtlistid'];
else $txtlistid = 0;

if (!empty($_GET['ref_type'])) $txtreftype = $_GET['ref_type'];
else if (!empty($_POST['txtreftype'])) $txtreftype = $_POST['txtreftype'];
else $txtreftype = 0;

JustID($txtpropertyid);
JustID($txtlistid);
$txtreftype = strtoupper($txtreftype);

$valid_types = array('P' => 'Property', 'L' => 'List');
if (empty($txtpropertyid) || !isset($valid_types[$txtreftype])) {
  echo INVALID_PARAMETER;
  exit;
}

$pic_arr = array();
// $dir_upload = PROPERTY_UPLOAD.$txtpropertyid.'/pics/';
// $dir_path = PROPERTY_PATH.$txtpropertyid.'/pics/';

if ($txtreftype == 'P')
  $q = "select iPPicID, vPic, vName from property_pics where iPropertyID=$txtpropertyid and cStatus='A' order by iRank, iPPicID";
else if ($txtreftype == 'L')
  $q = "select a.iPPicID, a.vPic, a.vName from property_pics as a, list_dat_pics as b
			where b.iListID=$txtlistid and b.iRefID=a.iPropertyID and b.cType='P' and a.iPPicID=b.iPPicID and b.iRefID=$txtpropertyid and a.cStatus='A' order by b.iRank, a.iRank, a.iPPicID";
if (isset($q)) {
  $r = sql_query($q, 'PPIC_G.28');
  while (list($x_id, $x_file, $x_name) = sql_fetch_row($r)) {
    $fileDetails =[];
    if (!empty($x_file) && StoreFileExist('PROPERTY_PIC', $x_file))
      $fileDetails = StoreFilePath('PROPERTY_PIC', $x_file);
      $pic_arr[] = array(
      'name' => $x_name,
      'file' => $fileDetails[0], // URL path to the file
      'size' => $fileDetails[1], // File size
      'ref'  => 'PPIC~' . $x_id
    );
  }
}

$is_one_pic = (count($pic_arr) == 1) ? true : false;
$pic_str = $tmb_str = '';
foreach ($pic_arr as $pic) {
  // $pic_str .= '<li><img src="'.$dir_path.$pic['file'].'" /><div class="flex-caption"><span>'.$pic['name'].'</span></div></li>'.NEWLINE;
  // $tmb_str .= '<li><img src="'.$dir_path.$pic['file'].'" /></li>'.NEWLINE;
  $pic_str .= '<li><img src="' . $pic['file'] . '" /><div class="flex-caption"><span>' . htmlspecialchars($pic['name']) . '</span></div></li>' . NEWLINE;
  $tmb_str .= '<li><img src="' . $pic['file'] . '" /></li>' . NEWLINE;
}
?>
<?php include_once("load.header.php"); ?>
<link rel="stylesheet" href="assets/js/flex-slider/flexslider.css" type="text/css" media="screen" />
<script src="assets/js/flex-slider/modernizr.js"></script>
<h3>&nbsp;<i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE . ': "' . GetXFromYID("select cCode from property where iPropertyID=$txtpropertyid") . '"'; ?> </h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
  <div class="white-panel">
    <div class="panel-body">
      <!-- -->
      <div id="container" class="cf" style="width:45%; margin:0 auto; padding:0px;">
        <section class="slider">
          <div id="carousel" class="flexslider">
            <ul class="slides" <?php if ($is_one_pic) echo 'style="display:none;"'; ?>>
              <?php echo $tmb_str; ?>
            </ul>
          </div>
          <br />
          <div id="slider" class="flexslider">
            <ul class="slides">
              <?php echo $pic_str; ?>
            </ul>
          </div>
        </section>
      </div>
      <!-- -->
    </div>
  </div>
</div>
<?php include_once("load.footer.php"); ?>
<script defer src="assets/js/flex-slider/jquery.flexslider.js"></script>
<script type="text/javascript">
  $(function() {
    SyntaxHighlighter.all();
  });
  $(window).load(function() {
    $('#carousel').flexslider({
      animation: "slide",
      controlNav: false,
      animationLoop: false,
      slideshow: false,
      itemWidth: 120,
      itemMargin: 5,
      asNavFor: '#slider'
    });

    $('#slider').flexslider({
      animation: "slide",
      controlNav: false,
      animationLoop: false,
      slideshow: false,
      sync: "#carousel",
      start: function(slider) {
        $('body').removeClass('loading');
      }
    });
  });
</script>