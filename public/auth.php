<?php
require_once('./includes/common.php');
if($_SERVER['REQUEST_METHOD']=="POST")
{	
	####################################################################################
	// First, make sure the form was posted from a browser.
	// For basic web-forms, we don't care about anything  other than requests from a browser:    
	if(!isset($_SERVER['HTTP_USER_AGENT']))
		ForceOut(5);
	
	// Make sure the form was indeed POST'ed: (requires your html form to use: action="post") 
	if(!$_SERVER['REQUEST_METHOD'] == "POST")
		ForceOut(5);

	#########################################################################################  
	if(isset($_POST["txtusername"]) && isset($_POST["txtpassword"])) // && isset($_POST["btnlogin"]))
	{	
		$txtusername = db_input($_POST["txtusername"]);
		$txtpassword = db_input($_POST["txtpassword"]);
	
		$txtpassword = Passwordify($txtpassword);
	
		$ret=0; //error flag

		if($txtpassword=='')   
			ForceOut(8);
		elseif($txtusername=='')   
			ForceOut(7);
		else
		{


			$q = "select iUID, vName, cCode, vPassword, vPic, iLevel from gen_user where cCode='$txtusername' and iLevel<$USER_LEVEL_STAFF and cStatus='A'";
			$r = sql_query($q, 'AUTH.61');
			
			if(sql_num_rows($r))
			{
				list($u_id, $u_name, $u_code, $u_pass, $u_pic, $u_level) = sql_fetch_row($r);
				$ret = ($u_pass==$txtpassword)? 1: -1;	// 1 - Password Matches ::  -1 - Password MisMatch			
			}
			else
				$ret=-2;	//No User Found
				
			if($ret == -1 || $ret == -2)
			{
				// LogAttempt($txtusername, 'F', 'Wrong User Name');
				ForceOut(4);	
			}
			elseif($ret == 1)
			{			
				session_destroy();
				session_start();
				session_regenerate_id();
				${PROJ_SESSION_ID} = new userdat;
				
				$_SESSION[PROJ_SESSION_ID] = new userdat;

				$_SESSION[PROJ_SESSION_ID]->log_time = NOW2;	
				$_SESSION[PROJ_SESSION_ID]->log_stat = "A";	
				
				$_SESSION[PROJ_SESSION_ID]->user_id = $u_id;	
				$_SESSION[PROJ_SESSION_ID]->user_name = $u_name;	
				$_SESSION[PROJ_SESSION_ID]->user_code = $u_code;
				$_SESSION[PROJ_SESSION_ID]->user_level = $u_level;
				
				$_SESSION[PROJ_SESSION_ID]->sess = session_id();
				$_SESSION[PROJ_SESSION_ID]->rmadr = $_SERVER['REMOTE_ADDR'];
				$_SESSION[PROJ_SESSION_ID]->lhs_menu = true;
				
//				LogAttempt($txtusername, 'S', 'Logged');

				$q = "update gen_user set dtLastLogin='".NOW."' where iUID=$u_id";
				$r = sql_query($q, 'AUTH.78');
				
				header("location:home.php");
			}
		}
	}
	else
		ForceOut(4);
}
else
{
	session_destroy(); // destroy all data in session
	die("Forbidden - You are not authorized to view this page");
	exit;
}

function IsUserTimedOut($txtusername)
{
	$x = false;
	
	$q = "select max(vDateTime), count(*) from log_signin where vUserName = '$txtusername' AND cStatus = 'F'";
	$r = sql_query($q, 'AUTH.70');
		
	if(sql_num_rows($r))
	{
		$present_attempt = time();
		list($date_time, $attempt_count) = sql_fetch_row($r);

		$last_attempt = $present_attempt - strtotime($date_time);

		if($attempt_count >= 3 && $last_attempt<1800)
			$x = true;
	}

	return $x;
}

function fix_session_register()
{
	function session_register(){
		$args = func_get_args();
		foreach($args as $key)
			$_SESSION[$key] = $GLOBALS[$key];
	}

	function session_is_registered($key){
		return isset($_SESSION[$key]);
	}

	function session_unregister($key){
		unset($_SESSION[$key]);
	}
}
?>
