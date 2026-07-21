<?php
require_once('./includes/common.php');

/*
if(isset($_SESSION[['udat_HO_RETAIL']]->logid)) // if the session variable has been set...
	LogLogout($_SESSION[['udat_HO_RETAIL']]->logid);
// */

session_destroy();

header('location:index.php');
exit;
?>