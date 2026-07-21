<?php 
//$command="curl -s --user 'api:YOUR_MAILGUN_API_KEY' https://api.mailgun.net/v2/mg.workbetterindia.com/messages -F from='Excited User <mailgun@mg.workbetterindia.com>' -F to=sonali@workbetterindia.com -F to=devesh@teaminertia.com -F subject='Hello'-F text='Testing some Mailgun awesomness!' ";
require_once('./includes/common.php');

$id = isset($_GET['id'])?$_GET['id']:0;


if(!empty($id))
$cond = 'd.iMailID ='.$id;
else
$cond = 'd.iMailID = m.iMailID';



$q = "select d.iMailID,d.iMDatID,m.iMailTemplateID,d.vName,d.vEmail,m.vSubject,m.vContent,m.vFile,t.vFile from mail_dat as d, mail as m,mail_template as t where d.cStatus='D' and m.cStatus='D' and m.iMailTemplateID = t.iMailTemplateID and  $cond";

$r = sql_query($q, 'COM39');

if(sql_num_rows($r))
	for($i=0; list($a,$b,$templatid,$c,$email,$subject,$content, $attachment,$template) = sql_fetch_row($r); $i++)
	{
		if(!empty($template))
		{
			$file = $template;
			$filename = TEMPLATE_UPLOAD.$file;
			$handle = fopen($filename, "rb");
			$contents = fread($handle, filesize($filename));
			fclose($handle);
			
			$data=$contents;
			//$data=str_replace("<HEADER>","Customer Enquiry",$contents);
			//$data=str_replace("<CONTENT>",$CONTENT,$data);
			//$data=str_replace("<MOBILE>","",$data);
		}
		else
			$data=$content;
			
		//echo $data.'<br />';
		
		echo send_mailgun($email, $data, $subject, $attachment);
		
		$q1 = "update mail_dat set cStatus='A' where iMDatID=$b";
		$r1= sql_query($q1, 'SRV_E.81');
		
	}	
	$q2 = "update mail set cStatus='A' where iMailID=$id";
	$r2 = sql_query($q2, 'SRV_E.81');
	
	


function send_mailgun($email,$content, $sub, $attach)
{
	$config = array();
	$config['api_key'] = "YOUR_MAILGUN_API_KEY";
	$config['api_url'] = "https://api.mailgun.net/v3/sandboxe6229ce2292f4ef6b22bc612f303f55b.mailgun.org/messages";
	
	$message = array();
	$message['from'] = "PMG Goa <mailgun@sandboxe6229ce2292f4ef6b22bc612f303f55b.mailgun.org>";
	$message['to'] = $email;
	$message['h:Reply-To'] = "";
	$message['subject'] = $sub;
	$message['html'] = $content;// file_get_contents("http://www.domain.com/email/html");
	$message['o:tracking-opens'] = true;
	
	if(!empty($attach))
		$message['attachment[1]'] = '@'.PATH_MAIL_ATTACH.$attach;
	//echo '<pre>';print_r($message);echo '</pre>';exit;
	
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $config['api_url']);
	curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
	curl_setopt($ch, CURLOPT_USERPWD, "api:{$config['api_key']}");
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
	curl_setopt($ch, CURLOPT_POST, true); 
	curl_setopt($ch, CURLOPT_POSTFIELDS,$message);
 
	$result = curl_exec($ch);
 
	curl_close($ch);
	$res = json_decode($result,TRUE);
	print_r($res);
	//return $result;
 
}
?>
