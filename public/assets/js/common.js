var ajax_url = './includes/ajax.inc.php';
var enliven_timer;
var enliven_count = 0;

function GeneratePass(temp,rand)
{
	var pattern = new Array('4321','3214','2143','1432','4231','2314','3142','1423','4123','1234','2341','3412','4132','1324','3241','2413');

	 var ranvar    = Math.round(Math.random() * 15);
	 var mypattern = pattern[ranvar];
	 
	 var temparr   = new Array();
	 
	 temparr[1] = temp.substr(0,8);
	 temparr[2] = temp.substr(8,8);
	 temparr[3] = temp.substr(16,8);
	 temparr[4] = temp.substr(24,8);
	 
	 passwordstr = rand+temparr[mypattern.substr(0,1)]+rand+temparr[mypattern.substr(1,1)]+rand+temparr[mypattern.substr(2,1)]+rand+temparr[mypattern.substr(3,1)]+mypattern;
	 
	 return passwordstr;
}

function ConvertFromYMDtoDMY(ymd_date)
{
	var dt_arr = ymd_date.split('-');
	var dmy_date = dt_arr[2] + "-" + dt_arr[1] + "-" + dt_arr[0];
	return dmy_date;
}

function ConvertFromDMYtoYMD(dmy_date)
{
	var dt_arr = dmy_date.split('-');
	var ymd_date = dt_arr[2] + "-" + dt_arr[1] + "-" + dt_arr[0];
	return ymd_date;
}

function GetDateAsUTC(ymd_date, time_flag)
{	
	if(!time_flag || time_flag=='undefined')
		time_flag = false;

	var dt_arr = tm_arr = new Array();
	var hrs = mns = sec = 0;
	
	if(time_flag)
	{
		var x_arr = ymd_date.split(' ');
		ymd_date = x_arr[0];
		hmi_date = x_arr[1];
		
		tm_arr = hmi_date.split(':');
		hrs = parseInt(tm_arr[0]*1);
		mns = parseInt(tm_arr[1]*1);
		sec = parseInt(tm_arr[2]*1);
	}

	dt_arr = ymd_date.split('-');
	var y = parseInt(dt_arr[0]*1);
	var m = parseInt(dt_arr[1]*1)-1;
	var d = parseInt(dt_arr[2])*1;
	
	// var utc_date = (time_flag)? Date.UTC(y, m, d, hrs, mns, sec): Date.UTC(y, m, d)
	return Date.UTC(y, m, d, hrs, mns, sec);
}

function GetDateAsObject(ymd_date, time_flag)
{	
	if(!time_flag || time_flag=='undefined')
		time_flag = false;

	var dt_arr = tm_arr = new Array();
	var hrs = mns = sec = 0;
	
	if(time_flag)
	{
		var x_arr = ymd_date.split(' ');
		ymd_date = x_arr[0];
		hmi_date = x_arr[1];
		
		tm_arr = hmi_date.split(':');
		hrs = parseInt(tm_arr[0]*1);
		mns = parseInt(tm_arr[1]*1);
		sec = parseInt(tm_arr[2]*1);
	}

	dt_arr = ymd_date.split('-');
	var y = parseInt(dt_arr[0]*1);
	var m = parseInt(dt_arr[1]*1)-1;
	var d = parseInt(dt_arr[2])*1;
	
	// var utc_date = (time_flag)? Date.UTC(y, m, d, hrs, mns, sec): Date.UTC(y, m, d)
	return new Date(y, m, d, hrs, mns, sec);
}

function prevMonth(ymd_date, i)
{
	i = Math.abs(parseInt(i));
	var dt_arr = ymd_date.split('-');
	var y = parseInt(dt_arr[0]*1);
	var m = parseInt(dt_arr[1]*1)-1;
	var d = parseInt(dt_arr[2])*1;
		
	var dt = new Date(y, m, d);
	dt.setMonth(m-1);

	if(dt.getMonth() != m-i && (dt.getMonth() != 11 || (m == 11 && dt.getDate() == 1)))
		dt.setDate(0);
		
	y = dt.getFullYear();
	m = str_pad(parseInt(dt.getMonth()+1), 2);
	d = str_pad(dt.getDate(), 2);
	
	return y+'-'+m+'-'+d;
}

function nextMonth(ymd_date, i)
{
	var dt_arr = ymd_date.split('-');
	var y = parseInt(dt_arr[0]*1);
	var m = parseInt(dt_arr[1]*1)-1;
	var d = parseInt(dt_arr[2])*1;
		
	var dt = new Date(y, m, d);
	dt.setMonth(m+i);
	
	if(dt.getMonth() != m+1 && dt.getMonth() != 0)
		dt.setDate(0);
		
	y = dt.getFullYear();
	m = str_pad(parseInt(dt.getMonth()+1), 2);
	d = str_pad(dt.getDate(), 2);
	
	return y+'-'+m+'-'+d;
}

function GetObjectAsDate(date_obj, time_flag)
{
	var d_str;
	var dt = date_obj;
	
	if(!time_flag || time_flag=='undefined')
		time_flag = false;
	
	y = dt.getFullYear();
	m = str_pad(parseInt(dt.getMonth()+1), 2);
	d = str_pad(dt.getDate(), 2);
	d_str = y+'-'+m+'-'+d;
	
	if(time_flag)
	{
		hrs = str_pad(dt.getHours(), 2);
		mns = str_pad(dt.getMinutes(), 2);
		sec = str_pad(dt.getSeconds(), 2);
		d_str += ' '+hrs+':'+mns+':'+sec;
	}
	
	return d_str;
}

function str_trim(str) // strips of leading and following whitespaces from a string
{	
	//DumpProperties(str);
	
	if(str.length > 0)
		while(str.charAt(0)==' ')
			str = str.substr(1);
		
	if(str.length > 0)
		while(str.charAt((str.length - 1))==' ')
			str = str.substring(0, str.length-1);
	
	return str;
}

function str_pad(number, length, char) 
{
	if(!char || char=='undefined')
		char = '0';
	
    var str = '' + number;
    while (str.length < length) {
        str = char + str;
    }

    return str;
}

function ClearID(txt, id)
{
	if(str_trim(txt)=='')
		document.getElementById(id).value='0';
}

function CheckNum(obj) // validates a form ctrl for an integer
{
	regExpr = new RegExp(/^\d*$/);

	if(str_trim(obj.value)=="" || !regExpr.test(obj.value))
		obj.value="0";		
}

function CheckRealNum(obj) // validates a form ctrl for a real number
{
	regExpr=new RegExp(/^-?\d*(\.\d*)?$/);
	var val = obj.value;
	
	if(str_trim(val)=="" || !regExpr.test(val) || isNaN(val) || val < 0)
		obj.value="0";		
}

function CheckRealNum2(obj) // validates a form ctrl for a real number
{
	regExpr=new RegExp(/^-?\d*(\.\d*)?$/);
	var sign = 1;	
	var val = obj.value;

	if(str_trim(val)!="" && !isNaN(val) && val < 0)
	{
		sign = -1;
		val *= sign;
	}

	if(str_trim(val)=="" || !regExpr.test(val) || isNaN(val) || val < 0)
		val = "0";

	val *= sign;
	obj.value  = val;
}

function AddAnother(frm)
{
	frm.add_mode.value = "Y";
	
	if(Validate(frm))
		frm.submit();
}  

function GoToPage(page, parent_frame_flag)
{
	if(!parent_frame_flag || parent_frame_flag=='undefined')
		parent_frame_flag = false;

	if(parent_frame_flag)
		parent.document.location.href=page;
	else
		window.document.location.href=page;
}

function ConfirmDelete(txt, page)
{
	var msg = "You Are About To Delete this " + txt + "! Continue?";

	if(confirm(msg))
		window.document.location.href=page;
}

function RemoveRow(tr_id)
{
	var tr_obj = document.getElementById(tr_id);
	if(tr_obj) tr_obj.parentNode.removeChild(tr_obj);
}

function RemoveRowByObj(tr_obj)
{
	tr_obj.parentNode.removeChild(tr_obj);
}

function NotifyThis(text, mode)
{
	var mode_str = 'msgalert';
	
	if(mode == 'success') mode_str = 'msgsuccess';
	else if(mode == 'error') mode_str = 'msgerror';
	else if(mode == 'info') mode_str = 'msginfo';
	
	text = str_trim(text);
	return (text!='')? '<div class="notification '+mode_str+'"><a class="close"></a><p>'+text+'</p></div>': '';
}

function SetCode(x_name, mode, len)
{
	var x_code = '';
	x_name = str_trim(x_name);
	
	if(!mode || mode=='undefined')
		mode = 'A';
	
	len = (!len || len=='undefined')? 3: parseInt(len);

	if(mode=='B') // acronym
	{
		var arr = x_name.split(' ');
		for(var xi=0; (xi < arr.length && xi < len); xi++)
			x_code += arr[xi].substr(0,1);
	}
	else 
	{
		var x_name_len = x_name.length;
	
		if(x_name_len > 0)
			x_code = (x_name_len > len)? x_name.substr(0, len): x_name;
	}

	document.getElementById('txtcode').value = x_code.toUpperCase();
	document.getElementById('txtcode').focus();
}

function DumpProperties(obj, parent) 
{
   for (var i in obj) // Go through all the properties of the passed-in object
   {
      // if a parent (2nd parameter) was passed in, then use that to
      // build the message. Message includes i (the object's property name)
      // then the object's property value on a new line
      if (parent) { var msg = parent + "." + i + "\n" + obj[i]; } else { var msg = i + "\n" + obj[i]; }
      // Display the message. If the user clicks "OK", then continue. If they
      // click "CANCEL" then quit this level of recursion
      if (!confirm(msg)) { return; }
      // If this property (i) is an object, then recursively process the object
//      if (typeof obj[i] == "object") {
 //        if (parent) { dumpProps(obj[i], parent + "." + i); } else { dumpProps(obj[i], i); }
  //    }
   }
}

function RandNum()
{
	return parseInt(Math.random()*99999999);
}

function GetRadioValue(rd_obj)
{
	for(var xi=0; xi < rd_obj.length; xi++)
	{
		if(rd_obj[xi].checked)
			return rd_obj[xi].value;
	}

	return false;
}

function DateDiff(dtfrom,dto) // works with d-m-Y formatted dates
{
	var ret_val = false;
	
	fday = dtfrom.substr(0,2);
	tday = dto.substr(0,2);
	fmonth = dtfrom.substr(3,2);
	tmonth = dto.substr(3,2);
	fyear = dtfrom.substr(6,4);
	tyear = dto.substr(6,4);
	
	dtFdate = new Date(fyear,fmonth,fday);
	dtTdate = new Date(tyear,tmonth,tday);
	
	var sOneDay = 1000*60*60*24;
	var iDiff = dtTdate-dtFdate;
	var diff = (iDiff/sOneDay);
	
	return diff;
}

function isEnterKey(evt)
{
	var charCode = (evt.which) ? evt.which : evt.keyCode // if not a digit or arrow key abort	
	return (charCode == 13)? true: false;
}

function Preloader(div_id, type)
{
	// alert('type');
	if(!type || type==undefined)
		type = '';
	
	var div_obj = document.getElementById(div_id);
	if(div_obj)
		div_obj.innerHTML = '<div align="center"><img src="./images/preloader'+type+'.gif" alt="loading, please wait..."></div>';
	else
		alert('div not found');
}

function ArrayIndex(arr, str)
{
	var ret_val = false;
	var arr_len = 0;

	arr_len = arr.length;

	if(arr_len > 0)
	{
		for(var xi=0; xi < arr_len; xi++)	
			if(arr[xi] == str)
			{
				ret_val = xi;
				break;
			}
	}

	return ret_val;
}
	
function IsValueExceeded(val, ubound)
{
	val = parseFloat(val);	
	return (val > ubound)? true: false;
}

function MarkRow(TD_OBJ)
{
//	TD_OBJ.innerHTML = 'X';
	var TR = TD_OBJ.parentNode;
	
	var td_arr = TR.cells;	
	var td_len = td_arr.length;
	var TD;
	
	var mark_border_style = '2px solid #FC8E00';
	var unmark_border_style = '0px none #FFFFFF';
	
	TR.title = (TR.title=='1')? '0': '1';
	
	var mark_tr, border_style, bgcolor;
	
	if(TR.title=='1')
	{
		mark_tr = true;
		border_style = mark_border_style;
	}
	else
	{
		mark_tr = false;
		border_style = unmark_border_style;
	}

 	for(var xi=0; xi < td_len; xi++)
	{
		TD = TR.cells[xi];
			
		if(mark_tr)
		{
			TD.title = TD.bgColor;
			TD.style.backgroundColor = '#ffea37';
		}
		else
			TD.style.backgroundColor = TD.title;
	}	// */
}

function ToggleVisibility(obj_id)
{
	var obj = document.getElementById(obj_id);
	if(!obj)
		return false;
	
	obj.style.display = (obj.style.display=='none')? '': 'none';
}

function ToggleVisibilityDate(obj_id,id)
{
	var obj = document.getElementById(obj_id);
	//alert(obj);
	var div_id =  "div_txt"+id;
	var div = document.getElementById(div_id);
	
	if(!obj)
		return false;
	
	div.style.display = 'none';
	obj.style.display = (obj.style.display=='none')? '': 'none';
	obj.focus();
}

function RoundOff(number, n, pad_flag) // rounds up given no to 'n' number of places
{
	str='';
	number=parseFloat(number);
	if(!isNaN(number))
	{
		power=Math.pow(10,n);
		number=Math.round(number*power)/power;
		
		if(pad_flag)
		{	
			var number_str = number.toString();			
			var dot = number_str.indexOf('.');
			var dot_str = '';
			var dot_i = n;

			if(dot < 0)
				dot_i = 0;
			else
			{
				var diff = number_str.length - dot - 1;
				
				if(diff < n)
					dot_i = diff;
			}


			if(dot_i < n)
			{
				if(dot_i < 1)
					dot_str = '.';
				
				for(; dot_i < n; dot_i++)
					dot_str += '0';
			
				number = number_str + dot_str;			
			}
		}
	}

	return number;
}

function SubmitForm(frm)
{
	frm.txtsubmit.value = '1';
	if(Validate(frm))
		frm.submit();
}

function Summarise(frm)
{
	frm.txtsubmit.value = '1';
	frm.txtsummarise.value = '1';
	if(Validate(frm))
		frm.submit();
}

/**date validation**/
function daysInFebruary (year){
	// February has 29 days in any year evenly divisible by four, EXCEPT for centurial years which are not also divisible by 400.
    return (((year % 4 == 0) && ( (!(year % 100 == 0)) || (year % 400 == 0))) ? 29 : 28 );
}

function DaysInMonthArr(year) 
{
	var month_arr = new Array(0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
	
	month_arr[2] = daysInFebruary (year); // set value for Feb specifically
	
	return month_arr;
}

function isValidDate(date_dmy, delimiter_char)
{	
	date_dmy = str_trim(date_dmy);
	if(date_dmy == '')
		return false;
	
	if(!delimiter_char || delimiter_char=='undefined')
		delimiter_char = '-';
	
	var days_in_month_arr = DaysInMonthArr(12);
	
	var dt_arr = date_dmy.split(delimiter_char);
	var d = parseInt(dt_arr[0]*1);
	var m = parseInt(dt_arr[1]*1);
	var y = parseInt(dt_arr[2]*1);

	
	var y_chk = (!isNaN(y) && y>0)? true: false;
	var m_chk = (!isNaN(m) && m>0 && m<13)? true: false;
	var d_chk = (!isNaN(d) && d>0 && (m_chk && d <= days_in_month_arr[m]))? true: false;
	
	return (y_chk && m_chk && d_chk)? true: false;
}

function isValidDateX(dtStr)
{ 
	if(str_trim(dtStr)=='')
		return false;
	
	var dtCh= "-";
	var daysInMonth = DaysArray(12)
	
	var d_arr = dtStr.split('-');
	var strDay = d_arr[0];
	var strMonth = d_arr[1];
	var stryear = d_arr[2];

	if (strDay.charAt(0)=="0" && strDay.length>1) strDay=strDay.substring(1)
	if (strMonth.charAt(0)=="0" && strMonth.length>1) strMonth=strMonth.substring(1)
	month=parseInt(strMonth)
	day=parseInt(strDay)
	year=parseInt(stryear)
	
	
	 if (strDay.length<1 || day<1 || day>31 || (month==2 && day>daysInFebruary(year)) || day > daysInMonth[month])
		return false;
	else if (strMonth.length<1 || month<1 || month>12)
		return false;	
	else
		return true;	
}

function CalculateYieldForSP(cp, sp)
{	
	// return (sp!=0)? ((sp-cp)/sp*100): 0; // Yield Based on SP
	return (cp!=0)? (sp-cp)/cp*100: 0;
}

function CalculateSPForYield(cp, yld_perc)
{
	// return (yld_perc!=100)? (cp * (100/(100 - yld_perc))): cp; // SP based on Yield (bug in formula, checkit!)
	return (yld_perc!=100)? cp + (cp/100*yld_perc): cp;
}

function F5(parent_frame_flag)
{
	if(!parent_frame_flag || parent_frame_flag=='undefined')
		parent_frame_flag = false;

	if(parent_frame_flag)
		parent.window.location.reload();
	else
		window.location.reload();
}

function CheckThis(ctrl_id)
{
	if(document.getElementById(ctrl_id))
		document.getElementById(ctrl_id).click();
}

function in_array(str, arr)
{
	var ret_flag = false;
	var arr_len = arr.length;

	for(var xi=0; xi < arr_len; xi++)	
		if(arr[xi] == str)
		{
			ret_flag = true;
			break;
		}

	return ret_flag;
}

function strip_tags (input, allowed) 
{
	// making sure the allowed arg is a string containing only tags in lowercase (<a><b><c>)
	allowed = (((allowed || "") + "").toLowerCase().match(/<[a-z][a-z0-9]*>/g) || []).join('');
	var tags = /<\/?([a-z][a-z0-9]*)\b[^>]*>/gi,
	commentsAndPhpTags = /<!--[\s\S]*?-->|<\?(?:php)?[\s\S]*?\?>/gi;
	
	return input.replace(commentsAndPhpTags, '').replace(tags, function ($0, $1) {
		return allowed.indexOf('<' + $1.toLowerCase() + '>') > -1 ? $0 : '';
	});
}

function IsEmpty(x)
{
	return (parseFloat(x)==0 || !x || x==null || x=='undefined' || x=='' || x=='00:00')? true: false;
}

function CloseColorbox()
{
	parent.jQuery.fn.colorbox.close();
}

function GetCharCode(evt)
{
	return (evt.which) ? evt.which : evt.keyCode // if not a digit or arrow key abort	
}

function IsPageActive()
{
	return document.getElementById('div_page_key').innerHTML=='1'? true: false;
}
	
var PageVisibility = (function(){
	var stateKey, eventKey, keys = {
		hidden: "visibilitychange",
		webkitHidden: "webkitvisibilitychange",
		mozHidden: "mozvisibilitychange",
		msHidden: "msvisibilitychange"
	};
	for (stateKey in keys) {
		if (stateKey in document) {
			eventKey = keys[stateKey];
			break;
		}
	}
	
	return function(c) {
		if (c) document.addEventListener(eventKey, c);
		return !document[stateKey];
	}
})();

PageVisibility(function(){
						
	// document.title = PageVisibility() ? 'Visible' : 'Not visible';
	
	if(PageVisibility())
		enliven_timer = setInterval("EnlivenProcess()",25000); // 30000000
	else 
		clearInterval(enliven_timer);
});

// to set the initial state
// alert('vis: '+PageVisibility());

function SwitchTabs(div_from, div_to)
{
	document.getElementById(div_from).style.display = 'none';
	document.getElementById(div_to).style.display = 'block';
}
