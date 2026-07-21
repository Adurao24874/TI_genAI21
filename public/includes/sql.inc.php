<?php
function ExecQuery($q, $err_code='ERR')
{
	global $IS_LOG_SQL, $CON;
	
	$err_str = 'Error Code: '.$err_code;
	if(SQL_ERROR)
		$err_str .= ' query: '.$q;
	
	$r = mysqli_query($CON,$q) or die($err_str.mysqli_error($CON));
	return $r;
}
function sql_query($q, $err_code='ERR')
{
	global $IS_LOG_SQL, $CON;
	
	$err_str = '<b>Error Code: </b>'.$err_code.'<br>';
	if(SQL_ERROR)
		$err_str .= '<br>query: '.$q.' <br>error: ';

	if(!empty($IS_LOG_SQL))
		UpdateLog('sql.txt', NOW.','.$_SERVER['PHP_SELF'].',"'.NewlinesToBR($q).'"'.NEWLINE);

	//echo $q.'<br><hr>';
	//echo $CON.'<br><hr>';
	$r = mysqli_query($CON,$q) or die($err_str.mysqli_error($CON));

	if(!empty($IS_LOG_SQL))
		UpdateLog('sql.txt', TAB_SPACE.'affected row(s): '.mysqli_affected_rows($CON).', error(s): '.TAB_SPACE.mysqli_error($CON).NEWLINE);
	else
	{
		$q = strtolower(trim($q));
		if(strpos($q, 'update vendor')===0)
			UpdateLog('sql.txt', '**'.NOW.','.$_SERVER['PHP_SELF'].',"'.NewlinesToBR($q).'"'.NEWLINE);
			
	}

	return $r;
}

function sql_num_rows($r)
{
	return mysqli_num_rows($r);
}

function sql_fetch_row($r)
{
	return mysqli_fetch_row($r);
}

function sql_fetch_object($r)
{
	$o = mysqli_fetch_object($r);
	
//	foreach($o as $fld=>$val)
//		$a->{$fld} = db_output($val);
	
	return $o;
}

function sql_fetch_array($r)
{
	return mysqli_fetch_array($r);
}

function sql_fetch_assoc($r)
{
	return mysqli_fetch_assoc($r);
}

function sql_affected_rows()
{
	global $CON;
	return mysqli_affected_rows($CON);
}

function sql_insert_id()
{
	global $CON;
	return mysqli_insert_id($CON);
}

function sql_get_data($r)
{
	$data = array();
	
	while($o = sql_fetch_object($r))
		$data[] = $o;
	
	return $data;
}

function data_get_field_arr($data_arr, $key, $is_unique=true)
{
	$x = array();
	
	foreach($data_arr as $o)
	{
		if(isset($o->$key))
		{
			if($is_unique)
				$x[$o->$key] = $o->$key;
			else
				$x[] = $o->$key;
		}
	}
	
	return $x;
}

function sql_real_escape($column)
{
	global $IS_LOG_SQL, $CON;

	return mysqli_real_escape_string($CON, $column);
}

function sql_close()
{
	global $CON;
	// Only attempt to close if connection handle exists and is alive
	// Prefer object-oriented check to avoid deprecated mysqli_ping function
	if (!empty($CON) && ($CON instanceof mysqli)) {
		// If connection has no error code, assume it's open and close it
		if (property_exists($CON, 'connect_errno') && intval($CON->connect_errno) === 0) {
			@$CON->close();
		} else {
			// If connect_errno missing or non-zero, still attempt a quiet close
			@$CON->close();
		}
	}
}

register_shutdown_function('sql_close');
?>