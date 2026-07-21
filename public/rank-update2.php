<?php
require_once("./includes/common.php");
require('./includes/SLLists.class.php');

getconnected();
$sortableLists = new SLLists('./scrollable');	// points to path of scriptaculous JS files

// information about the database fields and table
if(isset($_GET["mode"])) $mode = $_GET["mode"];
elseif(isset($_POST["mode"])) $mode = $_POST["mode"];

if(isset($_GET["fld_val"])) $fld_val = $_GET["fld_val"];
elseif(isset($_POST["fld_val"])) $fld_val = $_POST["fld_val"];

//echo $fld_val;
/*if(isset($_GET["fld"])) $fld = $_GET["fld"];
elseif(isset($_POST["fld"])) $fld = $_POST["fld"];

if(!empty($fld) && !empty($fld_val))
{
	$prefix = strtolower(substr(trim($fld), 0, 1));
	// char (c) OR varchar (v) or text (t)xt
	$x_fld_val = ($prefix == "v" || $prefix == "c" || $prefix == "t")? "'" . $fld_val . "'": $fld_val;
		
	if($mode == "SHOWCASE" && $fld == "cType" && $fld_val == "N")
		$xtra_cond = $fld . "!= 'P'";
	else
		$xtra_cond = $fld . "=" . $x_fld_val ;
		
		$xtra_cond=$xtra_cond . " and cStatus='A'";
}
else
{
	$fld = "";
	$fld_val = "";
	$xtra_cond = "";
}*/

if(!isset($mode))
{
	echo "<div class='err'><strong>Invalid Parameter. Script Terminated</strong></div>";
	exit;
}
elseif($mode == "STAGE")
{
	$dbTableExec = 'sop_stage';		// the database table
	$dbTable = 'sop_stage';	
	$idField = 'iSOPID';				// the numeric primary key
	$displayField = 'vName';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "Stage";
}
elseif($mode == "CHK_LIST")
{
	$dbTableExec = 'sop_checklist';// the database table
	$dbTable = 'sop_checklist';	
	$idField = 'iSOPCLID';				// the numeric primary key
	$displayField = 'vName';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "Check List";
}
elseif($mode == "vacancy")
{
	$dbTableExec = 'vacancy';// the database table
	$dbTable = 'vacancy';	
	$idField = 'iVID';				// the numeric primary key
	$displayField = 'vTitle';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "News";
}
elseif($mode == "PHOTO_CAT")
{
	$dbTableExec = 'photo_cat';// the database table
	$dbTable = 'photo_cat';	
	$idField = 'iFCID';				// the numeric primary key
	$displayField = 'vName';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "Photo Cat";
}
elseif($mode == "photo_gal")
{
	$dbTableExec = 'photo_gal  where iFCID = "'.$fld_val.'" ';// the database table
	$dbTable = 'photo_gal';	
	$idField = 'iFGID';				// the numeric primary key
	$displayField = 'vTitle';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "Photo Cat";
}

elseif($mode == "property")
{
	$dbTableExec = 'property where cStatus = "A" and iPropertyID IN ('.$fld_val.')';// the database table
	$dbTable = 'property';	
	$idField = 'iPropertyID';				// the numeric primary key
	$displayField = 'vPropName';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "Property";
}
elseif($mode == "PORT")
{
	$dbTableExec = 'portfolio';// the database table
	$dbTable = 'portfolio';	
	$idField = 'iPFID';				// the numeric primary key
	$displayField = 'vName';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "Property";
}
elseif($mode == "PHOTO_InDX")
{
	$dbTableExec = 'indeximages';// the database table
	$dbTable = 'indeximages';	
	$idField = 'iPicID';				// the numeric primary key
	$displayField = 'vName';		// the field whose text will be shown
	$orderField = 'iRank';		// the field that will hold the sort order for the row
	$title_text = "Property";
}
else
{
	echo "<div align='center'>Invalid Parameter. Script Terminated.<br>";
	echo "<a href='#' onClick='window.close(); return false;'>close</a></div>";
	exit;
}

// formatting for the list - using a ul as a container and li tags for list items
$sortableTag = 'li';			// the type of tag that should be sortable
$listFormat = '<ul id="sortableList" style="padding:0px 0px 0px 0px;">%s</ul>';	// argument is the contents of the list
$listItemFormat = '<li class="rankblock" id="item_%s">%s</li>';  // two arguments are the idField and the displayField

// formatting for the list - using a div as the container and divs as the list items
// $sortableTag = 'div';
// $listFormat = '<div id="sortableList">%s</div>';	// argument is the contents of the list
// $listItemFormat = '<div id="item_%s">%s</div>';  // two arguments are the idField and the displayField

// formatting for the list - using a div as the container and images as the list items
// $sortableTag = 'img';
// $listFormat = '<div id="sortableList">%s</div>';	// argument is the contents of the list
// $listItemFormat = '<img id="item_%s" src="images/%s">';  // two arguments are the idField and the displayField


// #####	No need to change any of the sections below
$sortableLists->addList('sortableList','sortableListOrder',$sortableTag);
$sortableLists->debug = false;

if (isset($_POST['sortableListsSubmitted'])) {
	$orderArray = SLLists::getOrderArray($_POST['sortableListOrder'],'sortableList');
	foreach($orderArray as $item) {
		$sql = "UPDATE $dbTable set $orderField=".$item['order']." WHERE $idField=".$item['element'];
		///echo $sql;
		mysql_query($sql);
	}

	$udat_SMSWEB->info = "Ranking(s) Successfully Updated";
	
	?>
		<script language="JavaScript" type="text/javascript">
			window.opener.document.location.reload(true);
		</script>
	<?
}

$sql = "SELECT $idField, $displayField, $orderField from $dbTableExec order by $orderField";
//echo $sql;
$recordSet = mysql_query($sql);
$listArray = array();
while ($record = mysqli_fetch_assoc($recordSet)) {
	$listArray[] = sprintf($listItemFormat,$record[$idField],$record[$displayField]);
}
mysqli_free_result($recordSet);
$listHTML = implode("\n",$listArray);
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
	<title>Update Ranking Positions of <? echo $title_text; ?></title>
	<?
	$sortableLists->printTopJS();
	?>
<link href="../css/styles.min.css" rel="stylesheet" type="text/css" media="all" />
</head>
<body class="boxb" style="padding:0px 0px 0px 0px;">
<div> 
  <div align="center"> <br />
    <?php
		  if(isset($_SESSION["udat_SMSWEB"])) //if there is an obj set
		  {
				print("<div align='center' class='err'>" . $_SESSION["udat_SMSWEB"]->info . "</div>");   //error msg
				$_SESSION["udat_SMSWEB"]->info="";      // empty it up 
		  }
	?>
	<div class="panel-body">
    <div class="addrst"><strong>Drag and drop to change the order of the following items, click 'Save' to save the new order:</strong></div><br /><br />
	<table width="90%" class="table table-striped table-condensed"  border="1">
      <tr>
	    <td  style="border:1px solid #f7f8fa;"> 
          <div align="center"> 
<?
			printf($listFormat, $listHTML);
			$sortableLists->printForm('http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'], 'POST', ' S a v e ', 'box', "frm_rank", $mode);
			$sortableLists->printBottomJS();
?>
		</div>
		<!--<div align="left"><a href="#" onClick="window.close(); return false;" class="rank"><strong>close window</strong></a></div>-->
      </td>
	</tr>
	</table>
	&nbsp;
	</div>
<!--   <div class="ti">All rights reserved. HRFuturez Outsourcing Solutions. Designed 
    by <strong><a href="http://www.teaminertia.com" target="_blank" class="ti" style="text-decoration:none;">Team 
    Inertia Technologies </a></strong></div>	-->
</div>
</div>
</body>
</html>