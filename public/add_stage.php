<?php
require_once('./includes/common.php');

$PAGE_TITLE = 'Add Stage/Checklist';
?>
<link type="text/css" href="assets/js/raty/jquery.raty.css" />
<?php include_once("load.header.php"); ?>
      
      <h3>&nbsp;<i class="fa fa-angle-right"></i><?php echo $PAGE_TITLE; ?>
		<div class="pull-right">
          <a href="sops_chklist_edit.php" class="btn btn-info"> <i class="fa fa-plus"></i> Add Stage Checklist</a>
        </div>
        <div class="pull-right">
          <a href="sops_stage_edit.php" class="btn btn-info"> <i class="fa fa-plus"></i> Add Stage</a>
        </div>
      </h3>
      
      
      <!-- / row -->
      <?php include_once("load.footer.php"); ?>
<script type="text/javascript" src="assets/js/raty/jquery.raty.js"></script>

