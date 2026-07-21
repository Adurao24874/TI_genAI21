<?php
##	DEFINES 		###################################################################################
define('TODAY',date("Y-m-d"));
define('NOW',date("Y-m-d H:i:s"));
define('TOMMORROW', date("Y-m-d", strtotime("+1 day")));
define('YESTERDAY', date("Y-m-d", strtotime("-1 day")));

define('TODAY2',date("d-m-Y"));
define('NOW2',date("d-m-Y H:i:00"));
define('TOMMORROW2', date("d-m-Y", strtotime("+1 day")));
define('YESTERDAY2', date("d-m-Y", strtotime("-1 day")));

define('NOW3', date("Ymd.Hi"));
// define('PAYROLL_PROCESS_START', '2014-03');
define('THIS_WEEK', date("W"));
define('THIS_MONTH', date("m"));
define('THIS_YEAR', date("Y"));

define('LAST_WEEK', date("W", strtotime("-1 week")));
define('LAST_MONTH', date("m", strtotime("-1 month")));
define('LAST_YEAR', date("Y", strtotime("-1 year")));

define('MONTH_START', date("Y-m-01"));
define('MONTH_START2', date("01-m-Y"));

define('MONTH_YEAR', date("mY"));
define('TODAY1',date("Ymd"));
//define('MAGIC_QUOTES',get_magic_quotes_gpc());

$STARTOFMONTH="01-".THIS_MONTH."-".THIS_YEAR;

// define('SEND_MAILER', 0);
define('PROJ_SESSION_ID', 'udat_PMC');
define('THUMBNAIL_ALLOWED', 1);	// 1 - Yes, 0 - No.
define('SQL_ERROR', 1);
define('NEWLINE', "\r\n");
define('TAB_SPACE', "\t");
define('FORCE_PRINT_DOWNLOAD', 1); // default is 0
define('IS_WAMP_SETUP', 1);
define('WEEK_START_DAY', 1); // 0: Sunday, 1: Monday...
define('QTR_START_MONTH', 1); // Jan
define('QTR_MONTH_OFFSET', 0); // Jan
define('ADD_SLASHES', 0);
define('NA', '- n/a -');
define('IS_INTERNET', false);
##	PATH DEFINES	###################################################################################
define('AJAX_INC_URL',SITE_ADDRESS.'includes/ajax.inc.php');

define('IMAGE_PATH',SITE_ADDRESS.'images/');
define('IMAGE_UPLOAD',DOCROOT.'images/');

define('PRINT_PATH',SITE_ADDRESS.'uploads/print/');
define('PRINT_UPLOAD',DOCROOT.'uploads/print/');

define('EXPORT_PATH',SITE_ADDRESS.'uploads/exports/');
define('EXPORT_UPLOAD',DOCROOT.'uploads/exports/');

define('BACKUP_PATH',SITE_ADDRESS.'uploads/backup/');
define('BACKUP_UPLOAD',DOCROOT.'uploads/backup/');

define('PROPERTY_PATH',SITE_ADDRESS.'uploads/property/');
define('PROPERTY_UPLOAD',DOCROOT.'uploads/property/');

define('USER_PATH',SITE_ADDRESS.'uploads/users/');
define('USER_UPLOAD',DOCROOT.'uploads/users/');

define('PATH_MAIL_ATTACH',SITE_ADDRESS.'uploads/mail_attach/');
define('UPLOAD_MAIL_ATTACH',DOCROOT.'uploads/mail_attach/');

define('TEMPLATE_PATH',SITE_ADDRESS.'uploads/template/');
define('TEMPLATE_UPLOAD',DOCROOT.'uploads/template/');

$USER_SIZE_ARR = array('80x60xsml_', '160x120x');


define('UPLOAD_TYPE', array(
	'USER' => 'users/',
	'PROPERTY_PIC' => 'property_pics/',
	'PROPERTY_THUMBNAIL_PIC' => 'property_thumbnail_pic/',
	'PROPERTY_DOCS' => 'property_docs/',
	'MAIL_TEMPLATE' => 'mail_template/',
	'MAIL_FILE' => 'mail_file/',
	'MAIL_HEADER_BANNER' => 'mail_header_banner/',
	'PRINT' => 'print/',
	'AMENITY_LOGO' => 'amenity_logo/',
	'WEBSITE_SLIDER' => 'website_slider/',
	'WEBSITE_SLIDER_MOB' => 'website_slider_mobile/',
	'PROP_CLASSIFICATION' => 'prop_classification/',
	'INSPECTION_VOICE'=>'inspection_voice/',
	'INSPECTION_IMAGE'=>'inspection_image/',

));

// Fallbacks for older code expecting these constants; real values can come from credentials.env or other config.
if(!defined('START_DATE')) define('START_DATE', date('1970-01-01'));
if(!defined('USORT_ORDER')) define('USORT_ORDER', '');

if(!function_exists('JustNumberic')) {
	function JustNumberic(&$val, $mode = 0) {
		// Ensure value is numeric; adjust depending on $mode if needed
		if(!is_numeric($val)) {
			$val = preg_replace('/[^0-9\.\-]/', '', (string)$val);
		}
		return $val;
	}
}



##	IMAGE DEFINES	###################################################################################
define("NOIMAGE", IMAGE_PATH . "/no-image.png");
define("PRINT_RECORD_IMG", "<img src='" . IMAGE_PATH . "print.png' alt='Print' border='0' align='absmiddle'>");
define("EXPORT_CSV_RECORD_IMG", "<img src='" . IMAGE_PATH . "csv-export.png' alt='CSV Export' border='0' align='absmiddle'>");
define("IMPORT_CSV_RECORD_IMG", "<img src='" . IMAGE_PATH . "csv-import.png' alt='CSV Import' border='0' align='absmiddle'>");
define("BARCODE_RECORD_IMG", "<img src='" . IMAGE_PATH . "barcode.png' alt='Print Labels' border='0' align='absmiddle'>");
define("FEATURED_IMG", "<img src='" . IMAGE_PATH . "featured.gif' border='0' alt='featured' align='absmiddle'>");
define("UNFEATURED_IMG", "<img src='" . IMAGE_PATH . "unfeatured.gif' border='0' align='absmiddle'>");
define("EDIT_IMG", "<img src='" . IMAGE_PATH . "edit.gif' alt='Edit Record' border='0' align='absmiddle'>");
define("DELETE_IMG", "<img src='" . IMAGE_PATH . "delete.gif' alt='Delete Record' border='0' align='absmiddle'>");
define("ACTIVE_IMG", "<img src='" . IMAGE_PATH . "active.png'  alt='Active' border='0' align='absmiddle'>");
define("INACTIVE_IMG", "<img src='" . IMAGE_PATH . "inactive.png' alt='Blocked' border='0' align='absmiddle'>");

define("ADD_IMG", '<img src="./images/add.gif" border="0" alt="featured" align="absmiddle">');
define("RMV_IMG", '<img src="./images/remove.gif" border="0" align="absmiddle">');

// Legacy alias used across the codebase
define("ADD_RECORD_IMG", "<img src='" . IMAGE_PATH . "add.gif' alt='Add Record' border='0' align='absmiddle'>");
define("RANK_IMG", "<img src='" . IMAGE_PATH . "rank.gif' alt='Rank' border='0' align='absmiddle'>");
define("FILTER_IMG", "<img src='" . IMAGE_PATH . "filter.gif' alt='Filter' border='0' align='absmiddle'>");
define("PENDING_IMG", "<img src='" . IMAGE_PATH . "pending.gif' alt='Pending' border='0' align='absmiddle'>");

define("MOD_BLOCK_IMG", "<img src='" . IMAGE_PATH . "mod_block.gif'  alt='Active' border='0' align='absmiddle'>");
define("MOD_VIEW_IMG", "<img src='" . IMAGE_PATH . "mod_view.gif' alt='Blocked' border='0' align='absmiddle'>");
define("MOD_EDIT_IMG", "<img src='" . IMAGE_PATH . "mod_edit.gif' alt='Blocked' border='0' align='absmiddle'>");

define('TSK_ICON', '<img src="images/icons/default/tasks.png" alt="task" border="0" align="absmiddle" />');
define('MTG_ICON', '<img src="images/icons/default/meeting.png" alt="meeting" border="0" align="absmiddle" />');
define('RFI_ICON', '<img src="images/icons/default/rfi.png" alt="rfi" border="0" align="absmiddle" />');
define('INS_ICON', '<img src="images/icons/default/inspection.png" alt="inspection" border="0" align="absmiddle" />');
define('PROJECT_ICON', '<img src="images/icons/default/project.png" alt="project" border="0" align="absmiddle" />');
define('USERS_ICON', '<img src="images/icons/default/users.png" alt="users" border="0" align="absmiddle" />');
define('INSPECTION_PICS_ICON', '<img src="images/icons/default/media.png" alt="users" border="0" align="absmiddle" />');

define('GEN_SERVICES_ICON', '<img src="images/icons/default/gen_services.png" alt="services" border="0" align="absmiddle" />');
define('GEN_LOCATION_ICON', '<img src="images/icons/default/gen_location.png" alt="locations" border="0" align="absmiddle" />');
define('DOCUMENTS_ICON', '<img src="images/icons/default/documents.png" alt="documents" border="0" align="absmiddle" />');

define('ADD_ICON', '<img src="images/icons/default/add_new.png" alt="New Record" border="0" align="absmiddle" />');
define('PRINT_ICON', '<img src="images/icons/default/print.png" alt="Print" border="0" align="absmiddle" />');
define('EXCEL_ICON', '<img src="images/icons/default/excel_file.png" alt="Excel Export" border="0" align="absmiddle" />');
define('FUNCTION_ICON', '<img src="images/icons/default/settings.png" border="0" align="absmiddle" />');
define('BARCODE_ICON', '<img src="images/icons/default/barcode.png" border="0" align="absmiddle" />');
define('RESET_ICON', '<img src="images/icons/default/reset.png" border="0" align="absmiddle" />');
define('ARCHIVE_ICON', '<img src="images/icons/default/error.png" title="Archive This" border="0" align="absmiddle" />');
define('UNARCHIVE_ICON', '<img src="images/icons/default/alert.png" title="Restore This" border="0" align="absmiddle" />');
define('UPLOAD_ICON', '<img src="images/icons/default/upload.png" title="Upload This" border="0" align="absmiddle" />');
define("PRELOAD_BAR", "<img src='" . IMAGE_PATH . "preloader_bar.png' alt='Loading Now...' border='0' align='absmiddle'>");
define('DOWNLOAD_ICON', '<img src="images/icons/default/download.png" title="Download This" border="0" align="absmiddle" />');

##	NO IMAGE DEFINES	###################################################################################
define('NO_PHOTO_SML', '<img src="images/avatar.png" alt="" class="radius2" />');
// define('NO_ALBUM', '<img src="'.IMAGE_PATH.'artist-img.jpg" border="0">');

##	DEFINED ARRAYs	###################################################################################
$AREA_ARR = array('N'=>'North Goa', 'S'=>'South Goa');
$applicability_arr = array('P'=>'PIO/OCI','I'=>'Indian','A'=>'All');
$VOUCHER_TYPE_ARR = array('VP'=>'Payment Voucher', 'VR'=>'Receipt Voucher', 'VJ'=>'Journal Voucher');
$TYPEPAYROLL_ARR = array('A'=>'Addition', 'D'=>'Deduction', '0'=>'Both');
$CALL_ARR = array('M'=>'Master', 'E'=>'Manual', 'C'=>'System');
$PERIOD_ARR = array('1'=>'Full Day', '0.5'=>'Half Day');
$LEAVETYPE_ARR = array('Y'=>'Paid', 'N'=>'Un Paid', 'H'=>'Holiday');

$ORDER_ARR = array('1'=>'1', '2'=>'2');
$WEEKDAY_ARR = array('0'=>'Sunday', '1'=>'Monday', '2'=>'Tuesday', '3'=>'Wednesday', '4'=>'Thursday', '5'=>'Friday', '6'=>'Saturday');
$MONTH_ARR = array("1"=>"January", "2"=>"February", "3"=>"March", "4"=>"April", "5"=>"May", "6"=>"June", "7"=>"July", "8"=>"August", "9"=>"September", "10"=>"October", "11"=>"November", "12"=>"December");
$SHORT_MONTH_ARR = array("1"=>"Jan", "2"=>"Feb", "3"=>"Mar", "4"=>"Apr", "5"=>"May", "6"=>"Jun", "7"=>"Jul", "8"=>"Aug", "9"=>"Sep", "10"=>"Oct", "11"=>"Nov", "12"=>"Dec");
$HOLITYPE_ARR = array('P'=>'Public', 'R'=>'Restricted');
$ACCTYPE_ARR = array('4'=>'Others','1'=>'Personal', '2'=>'Nominal', '3'=>'Real');
$REFTYPE_ARR = array('G'=>'General', 'C'=>'Customer', 'V'=>'Vendor');
$BALTYPE_ARR = array('D'=>'Debit', 'C'=>'Credit');
$SHORT_MONTH_ARR = array("1"=>"Jan", "2"=>"Feb", "3"=>"Mar", "4"=>"Apr", "5"=>"May", "6"=>"Jun", "7"=>"Jul", "8"=>"Aug", "9"=>"Sep", "10"=>"Oct", "11"=>"Nov", "12"=>"Dec");
// $PROCESS_ARR = array('SUSPN'=>'Suspense Account', 'FR_R'=>'Franchisee Account (Referral)', 'FR_S'=>'Franchisee Account (Services)', 'SALE'=>'Sale', 'SRVC'=>'Service Tax', 'TDS'=>'TDS', 'DCXTR'=>'Short/ Excess Account', 'DCDSC'=>'Sale Discount', 'C_ADJ'=>'Coin Adjustment', 'CHK'=>'Dashboard Alert', 'BANK0'=>'Bank Accounts', 'OTH'=>'Other Sales', 'CERT'=>'Certification');
$TRANS_STATUS_ARR = array('I'=>'Draft', 'A'=>'Finalised');
$TRANS_ACCT_STATUS_ARR = array('Y'=>'Posted', 'N'=>'Pending');
// $TRANS_MODE_ARR = array('CHQ'=>'Cheque', 'NEFT'=>'NEFT', 'CASH'=>'Cash');
// $TDS_TARGET_ARR = array('B'=>'Basic', 'T'=>'Total');

$STATUS_ARR = array('A'=>'Active', 'I'=>'Inactive');
$STATUS_ARR2 = array('A'=>'Complete', 'I'=>'Pending');
$ACCOUNT_STATUS_ARR = array('I'=>'Draft', 'P'=>'Pending', 'A'=>'Finalised');

$STATUS_DESC_ARR = array('A'=>'activated', 'I'=>'deactived');
$STATUS_DESC_ARR2 = array('A'=>'completed', 'I'=>'marked as pending');

$PROP_DEVPT_ARR = array('Y'=>'Complete', 'O'=>'Ongoing', 'N'=>'Incomplete');

$PAY_MODE_ARR = array('D'=>'Demand Draft', 'C'=>'Cheque', 'N'=>'NEFT');

$USER_LEVEL_ARR = array('0'=>'System Admin', '1'=>'Administrator', '2'=>'Manager', '3'=>'Staff');
$CLIENT_TYPE_ARR = array('B'=>'Buyer', 'S'=>'Seller', '0'=>'Both');
$LIST_TYPE_ARR = array('P'=>'Property', 'L'=>'Enquiry');
$LIST_FLAG_ARR = array('S'=>'Static', 'D'=>'Dynamic');
// $CONTACT_REF_TYPE = array('CLI'=>'Client', 'CON'=>'Service Provider');
$DOC_TYPE_ARR = array('SUPP'=>'Supporting Docs', 'APPL'=>'Forms/ Applications', 'CERT'=>'Certificate To Client (from us)');
$YN_ARR = array('Y'=>'Yes', 'N'=>'No');
$SCHED_TYPE_ARR = array('Y'=>'Private', 'N'=>'Public');
$LEAD_COMM_ARR = array('1'=>'Meeting', '2'=>'Mail', '3'=>'Phone', '4'=>'Messages', '0'=>'Other');

$WEB_LEAD_STATUS=array('Y'=>'Yes', 'N'=>'No');

$PROPERTY_STATUS_ARR = array('A'=>'Active', 'I'=>'Archived');
$ENQUIRY_ACTIVITIES = array('1'=>'Site Visit', '2'=>'Follow-up','3'=>'Phone Call','4'=>'Meeting','5'=>'New Enquiry');
$WEB_DISPLAY = array('Y'=>'Yes', 'N'=>'No');

$PROPERTY_IMG_ARR = array('1280x960xbig_', '640x480x', '320x240xtmb_');

$CALENDAR_OPTIONS = array('OFLW'=>'Order Tasks', 'OPS'=>'Payment Projections', 'OFU'=>'Order Reminders', 'FLEAD'=>'Franchisee Leads', 'SCH'=>'Personal Schedule', 'HOLS'=>'Holidays', 'LEAVE'=>'Leave');
$LSTAT_IMG_ARR = array('1'=>'<img src="'.IMAGE_PATH.'new.png" title="new lead">', '2'=>'<img src="'.IMAGE_PATH.'follow_up.png" title="follow up">', '3'=>'<img src="'.IMAGE_PATH.'quotation.png" title="quotation">', '4'=>'<img src="'.IMAGE_PATH.'negotiation.png" title="negotiation">', '5'=>'<img src="'.IMAGE_PATH.'order.png" title="order confirmed">');
$LSTAT_IMG_SML_ARR = array("images/sml_newld.gif", "images/sml_new.png", "images/sml_follow_up.png", "images/sml_quote.png", "images/sml_negotiation.png", "images/sml_order.png");
$LEGAL_STATUS_ARR = array('1'=>'Clear / Verified by Owner', '2'=>'Needs to be Checked');
$REACTION_ARR = array('Y'=>'Positive', 'N'=>'Negative', '0'=>'Neutral');

##	DEFINED ERROR MSGS	###################################################################################
define('NO_RECORDS_IN_TABLE', 'No Data Records Found In Table');
define('READONLY_ACCESS', '<div class="err_lbl1" align="center">You Can No Longer Add/ Modify Records For This Module Locally. Inorder To Do So, You Need To Login To The Online Module.</div>');
define('INVALID_ACCESS', 'Invalid Access Detected. Script Terminated.');
define('MODULE_ACCESS_DENIED', 'Invalid Access: You Do Not Have The Necessary Permissions To View This Module');
define('MODULE_EDIT_DENIED', 'Invalid Access: You Do Not Have The Necessary Permissions To Edit This Process');
define('INVALID_PARAMETER', 'Invalid Parameter Detected. Script Terminated.');
#######################################################################################################
?>
