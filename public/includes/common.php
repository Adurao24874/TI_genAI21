<?php
include "config.inc.php"; // db configurations
include "define.inc.php"; // # defines
include "generic.inc.php"; // # common functions
include "common.inc.php"; // # project specific functions
include "special.inc.php"; // # project specific functions
include "sql.inc.php"; // # sql functions

if(!isset($NO_INCLUDE))
{
	include "userdat.php"; // # 
	// include "permission.inc.php"; // 
}

include "dynamic.inc.php"; // */

// if(IS_MIRROR)
// {
// 	$lbl_display = 'block';
// 	$sess_info_str .= NotifyThis('MIRROR ACTIVATED: To be used ONLY if Server is Out of Order!', 'error');
// }
?>
