<?php
if(!isset($PAGE_TITLE)) $PAGE_TITLE = '';
if(isset($_GET['is_popup'])) $is_popup = $_GET['is_popup'];
if(empty($is_popup)) $is_popup = false;

$PAGE_TITLE = ' '.trim($PAGE_TITLE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PMG: <?php echo $PAGE_TITLE; ?></title>
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


<?php require_once('load.includes.php'); ?>
<!-- link rel="shortcut icon" href="http://alvarez.is/demo/gridgum/dashgum/favicon.png" -->
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

<link rel="stylesheet" href="assets/start/jquery-ui.min.css"/>

</head>
<body style="<?php if($is_popup) echo 'padding:0px;'; ?>">
<section id="container">
  <?php include_once("load.hud.php"); ?>
  <?php include_once("load.lhs.php"); ?>
  <section id="main-content" style="<?php if($is_popup) echo 'margin:0px;'; ?>">
  <!--main content start-->
    <section class="wrapper" style="<?php if($is_popup) echo 'margin:0px;'; ?>">
      <!-- h3><i class="fa fa-angle-right"></i> <?php // echo $PAGE_TITLE; ?></h3>
      <div id="LBL_INFO"><?php echo $sess_info_str; ?></div -->
