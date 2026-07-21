<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Generate Sitemap';
$MEMORY_TAG = 'SiteMap';

$disp_url = "gen_specialreq_disp.php";
$edit_url = "gen_specialreq_edit.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_sitemap'])) {
    include('generate-sitemap.php');
    
    if (isset($sitemap_status['success']) && $sitemap_status['success'] === true) {
        $message = "<span style='color: green;'>✅ Sitemap generated successfully!</span>";
    } else {
        $message = "<span style='color: red;'>❌ Sitemap generation failed: " . $sitemap_status['error'] . "</span>";
    }
}

$_SESSION[PROJ_SESSION_ID]->srch_ctrl_arr[$MEMORY_TAG] = $_GET;
?>
<?php include_once("load.header.php"); ?>
<h3><i class="fa fa-angle-right"></i> <?php echo $PAGE_TITLE; ?>

</h3>
<div id="LBL_INFO"><?php echo $sess_info_str; ?></div>
<div class="row">
	<div class="col-md-12">
		
  <?php if (!empty($message)): ?>
        <p style="color: green;"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="post">
        <button type="submit" name="generate_sitemap">Generate Sitemap</button>
    </form>
		
		<!-- /content-panel -->
	</div>
	<!-- /col-md-12 -->
</div>
<?php include_once("load.footer.php"); ?>