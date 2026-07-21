<?php
require_once ("./includes/common.php");

$LIMIT = 2500;

$q = "show master status";
$r = sql_query($CON, $q) or die('11');
$o = mysqli_fetch_object($r);
$master_file = $o->File;
$master_position = $o->Position;

$file_name = 'db.'.date('Ymd.hi').'.sql';
// $zip_name = str_replace('.sql', '.zip', $file_name);

$q = "show tables";
$r = sql_query($q, 'UTL_CD.77');

while(list($table_name) = sql_fetch_row($r))
{
	if(strtolower(substr($table_name, 0, 1))=='z' || strpos($table_name, '_copy')) continue;
	WriteFile($file_name, NEWLINE."delete from $table_name;", 'a+');

	$qx = "select * from $table_name";
	$rx = sql_query($qx) or die('17');
	if(mysqli_num_rows($rx))
	{
		for($i=0; $a = mysqli_fetch_assoc($rx); $i++)
		{
			$str = '';
			
			if($i%$LIMIT==0)
			{
				if($i) $str .= ';';
				$str .= NEWLINE."insert into $table_name values ";
			}
			else
				$str .= ', ';
			
			foreach($a as $key=>$val)
				$a[$key] = addslashes($val);
			
			$str .= "('".implode("','", $a)."')";
			WriteFile($file_name, $str, 'a+');
		}

		WriteFile($file_name, ';'.NEWLINE, 'a+');
	}
}

header("location:download.php?mode=PRINT&file=$file_name");
exit;
?>