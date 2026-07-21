<?php
require_once("./includes/common.php");
if(!defined('IS_INTERNET'))
	define('IS_INTERNET', false);

$randnum = get_rand_id(8);

$err = (isset($_GET['err']))? $_GET['err']: 0;
$login_err_str = (!empty($err))? 'Invalid username or password': '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="">
<!-- Bootstrap core CSS -->
<link href="assets/css/bootstrap.css" rel="stylesheet">
<!--external css-->
<link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
<!-- Custom styles for this template -->
<link href="assets/css/style.css" rel="stylesheet">
<link href="assets/css/style-responsive.css" rel="stylesheet">

<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<style type="text/css">
.loginerror { color: #990000; background: #fbe3e3; padding: 0 10px; overflow: hidden; display: none; }
.loginerror { -moz-border-radius: 2px; -webkit-border-radius: 2px; border-radius: 2px; }
.loginerror p { margin: 10px 0; }
</style>
</head>
<body onLoad="getTime();">
<!-- **********************************************************************************************************************************************************
      MAIN CONTENT
      *********************************************************************************************************************************************************** -->
<div class="container">
  <div id="showtime"></div>
  <div class="col-lg-4 col-lg-offset-4">
    <div class="lock-screen">
      <h2><a data-toggle="modal" href="#myModal"><i class="fa fa-lock"></i></a></h2>
      <p>UNLOCK</p>
      <!-- Modal -->
      <div aria-hidden="true" aria-labelledby="myModalLabel" role="dialog" tabindex="-1" id="myModal" class="modal fade">
        <form id="login" class="form-login" action="auth.php" method="post" autocomplete="off" />
        <h2 class="form-login-heading">sign in now</h2>
        <div class="login-wrap">
		<div id="div_msg" class="loginerror">
        <p><?php echo $login_err_str; ?></p>
      </div>
          <input type="text" id="txtusername" name="txtusername" class="form-control" placeholder="User ID" autofocus />
          <br />
          <input type="password" id="txtpassword" name="txtpassword" class="form-control" placeholder="Password" />
          <hr />
          <button class="btn btn-theme btn-block" href="index.html" type="submit"><i class="fa fa-lock"></i> SIGN IN</button>
        </div>
<!-- Load Google Identity Services -->
<script src="https://accounts.google.com/gsi/client" async defer></script>

<!-- Google Sign-In Onload Configuration (optional since you’re initializing manually) -->
<div id="g_id_onload"
     data-client_id="1095758781854-5rcalckll7qmmmi3f4cmjm29o8su9qtf.apps.googleusercontent.com"
     data-context="signin"
     data-ux_mode="popup"
     data-callback="handleGoogleSignIn"
     data-auto_prompt="false"
     data-access_type="offline">
</div>

<!-- Button placeholder -->
<div id="googleBtn"></div>

<!-- Message display area -->
<div id="div_msg" class="loginerror" style="display:none;"></div>

<script>
  window.onload = () => {
    google.accounts.id.initialize({
      client_id: "1095758781854-5rcalckll7qmmmi3f4cmjm29o8su9qtf.apps.googleusercontent.com",
      callback: handleGoogleSignIn,
      ux_mode: "popup",
    });

    google.accounts.id.renderButton(
      document.getElementById("googleBtn"),
      { theme: "outline", size: "large", text: "signin_with", shape: "rectangular" }
    );

    // Optional: Enable One Tap
    // google.accounts.id.prompt(); 
  };

  function handleGoogleSignIn(response) {
	///alert("A");
    const id_token = response.credential;
fetch('auth_google.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ token: id_token })
})
.then(async response => {
  const text = await response.text();
  console.log("Server response:", text); // DEBUG LINE
  try {
    const data = JSON.parse(text);
    if (data.success) {
      window.location.href = 'home.php';
    } else {
      document.getElementById('div_msg').innerHTML = '<p>' + data.message + '</p>';
      document.querySelector('.loginerror').style.display = 'block';
    }
  } catch (e) {
    console.error('Failed to parse JSON:', e);
  }
})
.catch(error => {
  console.error('Fetch error:', error);
});

  }
</script>


<!-- Button container -->
<!-- <div id="googleBtn"></div> -->

        </form>
      </div>
      <!-- modal -->
    </div>
    <!-- lock-screen -->
  </div>
  <!-- /col-lg-4 -->
</div>
<!-- /container -->
</body>
</html>
<!-- js placed at the end of the document so the pages load faster -->
<script src="assets/js/jquery.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<!--BACKSTRETCH-->
<!-- You can use an image of whatever size. This script will stretch to fit in any screen size.-->
<script type="text/javascript" src="assets/js/jquery.backstretch.min.js"></script>
<script language="JavaScript" type="text/javascript" src="assets/js/md5.js"></script>
<script language="JavaScript" type="text/javascript" src="assets/js/common.js"></script>

<script type="text/javascript">
$(document).ready(function(){
	$('#txtusername').focus();
	
	$('.loginform button').hover(function(){
		$(this).stop().switchClass('default','hover');
	},function(){
		$(this).stop().switchClass('hover','default');
	});
	
	$('#login').submit(function(){
		var err=0;
		var err_str = "";
		var err_arr = new Array();

		var u = $(this).find('#txtusername');
		if($.trim(u.val()) == '') {
			err_str = 'username cannot be empty <br />';
			err_arr[err] = u;
			err++;
		}

		var p = $(this).find('#txtpassword');
		if($.trim(p.val()) == '') {
			err_str += 'password cannot be empty <br />';
			err_arr[err] = p;
			err++;
		}
		else
		{
			p_str = GeneratePass(hex_md5(p.val()),'<?php echo $randnum; ?>');
			p.val(p_str);
		}

		if(err>0) {
			document.getElementById('div_msg').innerHTML = (err>1)? '<p>Please check the highlighted fields.</p>': '<p>'+err_str+'</p>';
			$('.loginerror').slideDown();
			err_arr[0].focus();
			p.val('');
			return false;
		}

		return true;
	});
	
	$('#txtusername').keypress(function(){clearMsgs();});
	$('#txtpassword').keypress(function(){clearMsgs();});
	
<?php
	if($login_err_str!='')
	{
?>
		$('.loginerror').slideDown();
<?php
	}
?>
});

function clearMsgs()
{	
	$('.loginerror').slideUp();
}

$.backstretch("assets/img/login-bg.jpg", {speed: 500});

function getTime()
{
	var today=new Date();
	var h=today.getHours();
	var m=today.getMinutes();
	var s=today.getSeconds();
	// add a zero in front of numbers<10
	m=checkTime(m);
	s=checkTime(s);
	document.getElementById('showtime').innerHTML=h+":"+m+":"+s;
	t=setTimeout(function(){getTime()},500);
}

function checkTime(i)
{
	if (i<10)
		i="0" + i;

	return i;
}
</script>
<?php
function get_rand_id($length)
{
	$rand_id="";
	
	if($length>0) 
	{ 
		for($i=1; $i<=$length; $i++)
		{
			mt_srand((double)microtime() * 1000000);
			$num = mt_rand(0,35);
			$rand_id .= assign_rand_value($num);
		}
	}
	
	return $rand_id;
} 

function assign_rand_value($num)
{
	$rand_value = array("a","b","c","d","e","f","g","h","i","j","k","l","m","n","o","p","q","r","s","t","u","v","w","x","y","z","0","1","2","3","4","5","6","7","8","9");
	return $rand_value[$num];
}
?>
