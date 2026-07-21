<?php
require_once ("./includes/common.php");



$str = $cond3 = $cond2= $cond = '';

if(isset($_GET['term']))
{
	$name=strtolower($_GET['term']);
	$cond .= " and (LOWER(vName) Like '%$name%' OR LOWER(vEmail) Like '%$name%' OR LOWER(vAlias) Like '%$name%')";
}

// mode (sms/ email)
$q = "select iClientID, vName, vEmail from client where cStatus='A' $cond order by vName";
		
$r =  sql_query($q, 'VEN_I.82');
if(mysqli_num_rows($r))
{
	while(list($id,$name,$email) = mysqli_fetch_row($r))
		$str .= ',{"name":"'.$name.'","id":"'.$id.'","email":"'.$email.'","company":"test"}';
		
	$str = substr($str, 1);

}

echo '['.$str.']';

	//select CONCAT('CON~',CN.iContactID) as ID, CN.vName ,CN.vEmail ,CL.vName from contact as CN ,clients as CL 	where CL.iClientID=CN.iRefID and CN.cRefType='CLI' and CN.cStatus='A' $cond
 ?>
