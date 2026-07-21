try 
{
	http = new XMLHttpRequest(); /* e.g. Firefox */
	http2 = new XMLHttpRequest(); /* e.g. Firefox */
} 
catch(e) 
{
	try 
	{
    	http = new ActiveXObject("Msxml2.XMLHTTP"); 
		http2 = new ActiveXObject("Msxml2.XMLHTTP"); 
  	}
	catch (e) 
	{
    	try 
		{
    		http = new ActiveXObject("Microsoft.XMLHTTP");  /* some versions IE */
    		http2 = new ActiveXObject("Microsoft.XMLHTTP");  /* some versions IE */
    	} 
		catch (E) 
		{
			http = false;
			http2 = false;
		} 
	} 
}

// Enliven Process 
function EnlivenPage()
{
	// alert('EnlivenPage');
	// timedinterval = setInterval("EnlivenProcess()",60000); // 30000000
}

function EnlivenProcess()
{
	if(enliven_count < 1)
	{
		clearInterval(enliven_timer);
		enliven_timer = setInterval("EnlivenProcess()",25000); // 30000000
	}
	enliven_count++;

	// document.title = (isNaN(document.title))? 1+'.0'+enliven_count: parseFloat(document.title) + 1; //  + parseFloat('0.'+enliven_count);
	var div_alert_obj = $('#div_alerts_row');
	
	$.get(ajax_url, {response:'ENLIVEN', ids:div_alert_obj.attr('opt_ids')}, function(results) {
												//   alert(results);
		if(results!='')
		{
			is_new = ids = 0;
			if(results.indexOf('~')!=-1)
			{
				x = results.split('~');
				is_new = x[0];
				ids = x[1];
				results = x[2];
			}
			
			div_alert_obj.html(results).attr('opt_ids', ids);

			if(is_new=='1' && ids!='0' && $('#headerbar').css('top')!='0px')
				$('#headerbardropdown').trigger('click');
		}		
	}).error(function(err) {
		alert('Error! '+err.responseText);
	});	// */
}

function ChangeStatus(obj, mode, status, id)
{
	$.get("./includes/ajax.inc.php", {response:'UPDATE_STATUS', mode:mode, status:status, id:id}, function(results) {
		var result = results.split('~');
		obj.parentNode.innerHTML=result[0];		
		$('#LBL_INFO').html(NotifyThis(result[1], 'success'));
		// InitNotifyClose();
	}).error(function(err) {
		$('#LBL_INFO').html(NotifyThis('Error Occured When Making This Request', 'error'));
		// InitNotifyClose();
	});	// */
}
function ChangeStatus3(obj, mode, status, id)
{
	$.get("./includes/ajax.inc.php", {response:mode, mode:mode, status:status, id:id}, function(results) {
		var result = results.split('~');//alert(result);
		obj.parentNode.innerHTML=result[0];		
		$('#LBL_INFO').html(NotifyThis(result[1], 'success'));
		// InitNotifyClose();
	}).error(function(err) {
		$('#LBL_INFO').html(NotifyThis('Error Occured When Making This Request', 'error'));
		// InitNotifyClose();
	});	// */
}

function ChangeStatus2(obj, mode, status, id)
{//alert(mode);
	$.get("./includes/ajax.inc.php", {response:mode, mode:mode, status:status, id:id}, function(results) {
		var result = results.split('~');//alert(result);
		obj.parentNode.innerHTML=result[0];		
		$('#LBL_INFO').html(NotifyThis(result[1], 'success'));
		// InitNotifyClose();
		if(mode=='CHK_VERIFY')
		F5();
		
	}).error(function(err) {
		$('#LBL_INFO').html(NotifyThis('Error Occured When Making This Request', 'error'));
		// InitNotifyClose();
	});	// */
}

function IsCodeUnique(id, obj, mode, prefix)
{
	var val = obj.value;
	if(!prefix || prefix == "undefined")
		prefix = '';
	
	var url_str = './includes/ajax.inc.php?response=UNIQUE_CODE&id='+id+'&val='+val+'&mode='+mode;
	var myRandom=parseInt(Math.random()*99999999);  // cache buster
	
	http.open("POST", url_str + "&rand=" + myRandom, true);
	http.onreadystatechange = function ()
	{
		if (http.readyState == 4)
		{
			var ctrl_obj = document.getElementById(prefix+'code_flag');
			
			if(ctrl_obj)
			{
				ctrl_obj.value = http.responseText;
				obj.style.backgroundColor = (ctrl_obj.value=='0')? "#ffcfcf": "#cfffcf";
			}
		}
	};
	http.send(null);
}

function GenerateUniqueCode(id, val, mode, txtcode_id)
{
	var code_obj = document.getElementById(txtcode_id);
	val = str_trim(val);
	
	if(val== '' || !code_obj) //  || code_obj.value!=''
		return false;

	var url_str = './includes/ajax.inc.php?response=GENERATE_UNIQUE_CODE&id='+id+'&val='+val+'&mode='+mode;
	var myRandom=parseInt(Math.random()*99999999);  // cache buster
	
	http.open("POST", url_str + "&rand=" + myRandom, true);
	http.onreadystatechange = function ()
	{
		if (http.readyState == 4)
		{
			// alert(http.responseText);
			if(http.responseText!='0')
				code_obj.value = http.responseText;
		}
	};
	http.send(null);
}

/* */
function ACFind(li, input_id) 
{
	var sValue = 0;
	
	if( li == null ) sValue = 0;	
	else if( !!li.extra ) sValue = li.extra[0]; // if coming from an AJAX call, let's use the CityId as the value
	else sValue = li.selectValue; // otherwise, let's just display the value in the text box
	
	if(input_id)
	{
		var this_id = input_id.substr(0, input_id.length-2)+'name';
		var id_obj = document.getElementById(input_id);
		
		if(id_obj)
			id_obj.value = sValue;
	
		document.getElementById(this_id).select();
	}
}

function ACSelect(li, input_id) 
{
	ACFind(li, input_id);
}

function ACFormat(row) 
{
	return row[0]; // + " (id: " + row[1] + ")";
}

function ACResult(data, txtid)
{
	if (data) $('#'+txtid).val(data[1]);
}

function ACResultX(data, txtid, suffix)
{
	if(!suffix || suffix=='undefined')
		suffix = '';
	
	if (data) $('#'+txtid+suffix).val(data[1]);
}

function ACQuickAdd(data, txtid)
{
	if (data) $('#'+txtid).val(data[1]);
	QuickAddItemID(data[1]);
}

/* Routine Scripts */
function RunLocalRoutine(file_name)
{
	if(!confirm('Executing Now. Continue?'))
		return false;
	
	var div_obj = document.getElementById('LBL_INFO');
	
	if(div_obj) 
		div_obj.innerHTML = '<div align="center"><img src="./images/preloader_bar.gif" alt="Loading Now..." border="0" align="absmiddle"></div>';
	
	$.get('./routines/'+file_name, {rand:RandNum()}, function(results) {
		alert(results); 
		if(div_obj) div_obj.style.display = 'none';
	}).error(function(error_obj) { 
		alert('An Error Occured When Executing This Script...'); 
		if(div_obj) div_obj.innerHTML = '';
	});

	return false;
}

function ArchiveThis(ref_type, ref_id, flag)
{
	var mode = (flag)? 'X': 'I';
	var mode_str = (flag)? 'Archiving': 'Restoring';
	
	if(!confirm(mode_str+' this record. Continue?'))
	{
		return false;
	}
	
	$.get(ajax_url, {response:'TOGGLE_ARCHIVE_TRANS', ref_type:ref_type, ref_id:ref_id, mode:mode}, function(results) {
		if(results=='1')
			F5();
		else
			alert('Warning: '+results);
	})
	.error(function(errores) { alert(errores.responseText); });
}

function F5Widget(url, params, div_id, is_same_page)
{
	if(!is_same_page || is_same_page=='undefined')
		is_same_page = false;

	$.get(url, params, function(results) {
		if(!is_same_page) // its part of a popup (iframe)
		{
			if(parent.document.getElementById(div_id))
			{
				parent.document.getElementById(div_id).innerHTML = results;
				parent.InitjQuery();
			}
			CloseColorbox();
		}
		else if(document.getElementById(div_id))
		{			
			document.getElementById(div_id).innerHTML = results;
			InitjQuery();
		}
	}).error(function(error_obj) {
		alert('An Error Occured When Executing This Script...');
	});
}

function ShowThisAlert(a_obj)
{
	x = a_obj.id.split('.');
	ref_id = x[1];
	ref_type = x[2];
	
	$('#a_event').attr('href', 'event_view.php?ref_id='+ref_id+'&ref_type='+ref_type).click();
}

function SnoozeThisAlert(a_obj)
{
	$.get(ajax_url, {response:'SNOOZE_ALERT', id:$(a_obj).attr('id')}, function(results) {
												  // alert(results);
		if(results!='0')
		{
			// alert(a_obj.parentNode.parentNode.id);
			RemoveRow(a_obj.parentNode.parentNode.id);
			$('#div_alerts_row').attr('opt_ids', '0');
		}
	}).error(function(err) {
			alert('Error! '+err.responseText);
	});	// */	
}

function CancelThisAlert(a_obj)
{
	$.get(ajax_url, {response:'CANCEL_ALERT', id:$(a_obj).attr('id')}, function(results) {
												  // alert(results);
		if(results!='0')
		{
			RemoveRow(a_obj.parentNode.parentNode.id);
//			$('#div_alerts_row').attr('opt_ids', '0');
		}
	}).error(function(err) {
			alert('Error! '+err.responseText);
	});	// */	
}

function ShortList(btn_obj, ref_type, ref_id, mode)
{	
	if(!mode || mode=='undefined')
		mode = false;

	$.get(ajax_url, {response:'TOGGLE_SHORTLIST', ref_type:ref_type, ref_id:ref_id}, function(result) {  
		if(result.indexOf('~')!=-1)
		{
			var x = result.split('~');
			document.getElementById('header_cart_bar').innerHTML = x[1];
		
			if(x[0]=='0')
				$(btn_obj).addClass('btn-success').removeClass('btn-danger');
			else
				$(btn_obj).addClass('btn-danger').removeClass('btn-success');
				
			if(mode=='hide')
				RemoveRowByObj($(btn_obj).parent().parent()[0]);
		}
		// F5(true);
	}).error(function(err) {
		alert('error '+err.responseText);
	});
}

function ShortListPic(chk_obj)
{	
	var x = chk_obj.value.split('.');
	var ref_type = x[0];
	var ref_id = x[1];
	var pic_id = x[2];

	$.get(ajax_url, {response:'TOGGLE_SHORTLIST_PIC', ref_type:ref_type, ref_id:ref_id, pic_id:pic_id}, function(result) {  
		// alert(result);
	}).error(function(err) {
		alert('error '+err.responseText);
	});
}

function ToggleForList(btn_obj, ref_type, ref_id)
{
	if(!document.getElementById('chkdat_'+ref_type+'.'+ref_id))
		return false;
	
	var chk = document.getElementById('chkdat_'+ref_type+'.'+ref_id);
		
	if(chk.checked)
	{
		$(btn_obj).addClass('btn-danger').removeClass('btn-success').attr('title', 'Add To List');
		// chk.checked = false;
		RemoveRowByObj($(btn_obj).parent().parent().parent()[0]);
	}
	else
	{
		$(btn_obj).addClass('btn-success').removeClass('btn-danger').attr('title', 'Remove From List');
		// chk.checked = true;
		
		$('#tbody_main').append(btn_obj.parentNode.parentNode.parentNode.outerHTML);
		RemoveRowByObj(btn_obj.parentNode.parentNode.parentNode);
		document.getElementById('chkdat_'+ref_type+'.'+ref_id).checked = true;
	}

}

function ReloadFeedback(lead_id, property_id)
{	
	$.get(ajax_url, {response:'RELOAD_LEAD_PROPERTY_ASSOC', lead_id:lead_id, property_id:property_id}, function(result) {  
		$('#divfeedback_'+lead_id+'-'+property_id).html(result);
	}).error(function(err) {
		alert('error '+err.responseText);
	});
}

function ToggleLeadDatComplete(a_obj, ldat_id)
{
	$.get(ajax_url, {response:'TOGGLE_LEAD_DAT_COMPLETE', ld_id:ldat_id}, function(result) {  
		if(result=='A')
			$(a_obj).addClass('btn-danger').removeClass('btn-success').html('<i class="fa fa-times"></i>');
		else if(result=='I')
			$(a_obj).addClass('btn-success').removeClass('btn-danger').html('<i class="fa fa-check"></i>');			
	}).error(function(err) {
		alert('error '+err.responseText);
	});
}

function ToggleLeadComplete(a_obj, lead_id)
{
	$.get(ajax_url, {response:'TOGGLE_LEAD_COMPLETE', lead_id:lead_id}, function(result) {  
		 alert(result);
		if(result=='A')
			$(a_obj).addClass('btn-danger').removeClass('btn-success').html('<i class="fa fa-times"></i>');
		else if(result=='I')
			$(a_obj).addClass('btn-success').removeClass('btn-danger').html('<i class="fa fa-check"></i>');			
	}).error(function(err) {
		alert('error '+err.responseText);
	});
}
