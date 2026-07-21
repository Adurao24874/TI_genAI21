// $.noConflict();
$(document).ready(function(){
	// $('.mask').inputmask();
	
	// Enliven Timer START	
//	if(PageVisibility() && $('#div_page_enliven').html()=='1')
//		enliven_timer = setInterval("EnlivenProcess()",5000); // 30000000
//	else 
//		clearInterval(enliven_timer);

	$('.txtnum').click(function () { $(this).select(); });
	// Enliven Timer STOP
	
	$(".datepicker").datepicker();
	$('.datepickerbtn').click(function () {
		$('#'+$(this).attr('opt_for')).datepicker("show");
	});
	$('.datepickerclr').click(function () {
		$('#'+$(this).attr('opt_for')).val('');
	});

	$('.timepicker').each (function() {	
		$(this).timepicker({minuteStep: 5, defaultTime:$(this).attr('data-time')});
	});

	$.fn.raty.defaults.path = 'assets/js/raty/images';
	$('.div_score').each(function () {
		$(this).raty({targetScore : '#txtscore', score: $(this).attr('data-score'), readOnly: true,  space: false});
	});

//	.timepicker({minuteStep: 5, defaultTime:$(this).attr('data-time')});

/* *
	$(".datepicker").datepicker({
		dateFormat: "dd-mm-yy",
		changeMonth: true,
		onClose: function( selectedDate ) {
			$('#'+$(this).attr('opt_range_to')).datepicker( "option", "minDate", selectedDate );
			$('#'+$(this).attr('opt_range_from')).datepicker( "option", "maxDate", selectedDate );
		}
	}); // {dateFormat: "DD, d MM, yy"};

	$(".datepicker3").datepicker({
		dateFormat: "dd-mm-yy",
		changeMonth: true,
		numberOfMonths: 3,
		onClose: function( selectedDate ) {
			$('#'+$(this).attr('opt_range_to')).datepicker( "option", "minDate", selectedDate );
			$('#'+$(this).attr('opt_range_from')).datepicker( "option", "maxDate", selectedDate );
		}
	}); // {dateFormat: "DD, d MM, yy"};
	
	$('.datepickerbtn').click(function () {
		$('#'+$(this).attr('opt_for')).datepicker("show");
	});
/* */
	$("a[name=quick_inline]").click(function () {
		var iframe_wt = $(this).attr('iframe_width');
		var iframe_ht = $(this).attr('iframe_height');		
		$(this).colorbox({inline:true, width:iframe_wt, height:iframe_ht});
	});

//	$("a[name=quick_popup]").colorbox({iframe:true, width:"500", height:"500"}); // $(this).attr('iframe_height')
	$("a[name=quick_popup]").click(function () {
		var iframe_wt = $(this).attr('iframe_width');
		var iframe_ht = $(this).attr('iframe_height');
		// alert('1,'+iframe_wt+','+iframe_ht);
		$(this).colorbox({iframe:true, width:iframe_wt, height:iframe_ht});
	});
	
	JustAutoComplete();
	JustAutoCompleteMulti();
	
/*	$('input[opt_save=blur]').blur(function () {
		var t = $(this);
		$.get(ajax_url, {response:t.attr('opt_response'), id:t.attr('id'), val:t.val()}, function(results) {
			var css = (results=='1')? 'btn-success-alt': 'btn-danger-alt';
			t.addClass(css).switchClass(css,'',5000);
		})
		.error(function(errores) { alert(errores.responseText); });
	});	*/

	$('.log_read').click(function () {
		var t = $(this);
		$.get(ajax_url, {response:'READ_LOG', id:t.attr('id')}, function(results) {
										//								 alert(results);
			if(document.getElementById('span_notification_count'))
			{
				var obj = document.getElementById('span_notification_count');
				obj.innerHTML = parseInt(obj.innerHTML)-1;
			}
			t.parent().parent().parent().hide();
		})
		.error(function(errores) { alert(errores.responseText); });	// */
	});	// */

	// If screensize > 1200, render with m/w/d view, if not by default render with just title
	renderCalendar({left: 'prev,next', center: 'title', right: 'month,basicWeek,basicDay'});
	try {
		enquire.register("screen and (min-width: 1200px)", {
			match : function() {
				$('.calendar-draw').removeData('fullCalendar').empty();
				renderCalendar({left: 'prev,next',center: 'title',right: 'month,agendaWeek,agendaDay'});
			},
			unmatch : function() {
				$('.calendar-draw').removeData('fullCalendar').empty();
				renderCalendar({left: 'title',right: 'prev,next'});
			}
		});
	}
	catch(e) {
		//ignore errors
	}	// */
});	// */

function InitjQuery()
{	
	$("a[name=quick_popup]").click(function () {
		var iframe_wt = $(this).attr('iframe_width');
		var iframe_ht = $(this).attr('iframe_height');
		$(this).colorbox({iframe:true, width:iframe_wt, height:iframe_ht});
	});	// */

/*	$('.th_qdh, .td_qds').hover(function (){
		$(this).find('a').toggle();
	});
		
	$('.txtqdh, .txtqds, .txtquote_dat').keypress(function(e) {
		SaveQuoteDat(e, $(this).attr('id'), $(this).val(), false);
	}).blur(function(e) {
		SaveQuoteDat(e, $(this).attr('id'), $(this).val(), true);
	}); // */
	
//	$('.div_score').each(function () {
//		$(this).raty({targetScore : '#txtscore', score: $(this).attr('data-score'), readOnly: true,  space: false});
//	});
	
	JustAutoComplete();
	JustAutoCompleteMulti();
}

function renderCalendar(headertype) {
	// alert('renderCalendar');
	// Demo for FullCalendar with Drag/Drop internal	
	var cal_data = [];

	var str='{"response":"CALENDAR_EVENTS", "cache": "false"';
	
	$('.cal_data').each (function() { str += ',"'+$(this).attr('name')+'":"'+$(this).val()+'"'; });
	
	str += '}';
	
	// alert(str);		
	cal_data = JSON.parse(str);

	var date = new Date();
	var d = date.getDate();
	var m = date.getMonth();
	var y = date.getFullYear();
	
	if($('#cal_dstart').length)
	{
		x = $('#cal_dstart').val().split('-');
		d = parseInt(x[2]);
		m = parseInt(x[1])-1;
		y = parseInt(x[0]);
	}
	
//	$('.calendar-draw').html('');

	var cal_obj = $('.calendar-draw').fullCalendar({
		header: headertype,
		year: y,
		month: m,
		date: d,
		selectable: true,
		selectHelper: true,
		select: function(start, end, allDay) {
			var dstart = GetObjectAsDate(start, true);
			var dend = GetObjectAsDate(end, true);
			// $('#txtnew_activity').val(dstart);
			$('#a_calendar').attr('href', 'lead_dat_edit.php?is_popup=1&dtstart='+dstart+'&dtend='+dend).click();
			cal_obj.fullCalendar('unselect');	// */
		},
//		buttonText: {
//			prev: '<i class="icon-angle-left"></i>',
//			next: '<i class="icon-angle-right"></i>',
//			prevYear: '<i class="icon-double-angle-left"></i>',  // <<
//			nextYear: '<i class="icon-double-angle-right"></i>',  // >>
//			today:    'Today',
//			month:    'Month',
//			week:     'Week',
//			day:      'Day'
//		},
		editable: true,
		lazyFetching: false,
		events: {			
				url: ajax_url, type: 'GET', 
				data: cal_data, // response: 'CALENDAR_EVENTS', v:'test' , cache: false, 
				complete: function(results) { /* alert(results.responseText); /* alert(cal_obj.fullCalendar('getView').name) /* */ },
				error: function(err) { alert('there was an error while fetching events! '+err.responseText);	}
		},
		eventClick: function(event) {	
			var x =  event.id.split('.');

			if(x[0]=='DL')	
			{
				var url_str = (x.length>2)? '#trdcid_'+x[2]: '';
				GoToPage('deal_edit.php?mode=E&id='+x[1]+url_str);
				return false;
			}
				
			$('#a_calendar').attr('href', 'lead_dat_edit.php?mode=E&id='+x[1]+'&is_popup=1').click();
			return false;
		},
		droppable: true, // this allows things to be dropped onto the calendar !!!
		eventDrop: function(event,d_diff,m_diff,allDay,revertFunc) {
			var k_arr = event.id.split('.');

			if(k_arr[0]=='all') // cannot move main elements
			{
				revertFunc();
				return false;
			}

			$.get(ajax_url, {response:'UPDATE_EVENT',key:event.id,d:d_diff,m:m_diff,mode:'D',rand:RandNum()}, 
					function(results) 
					{
						if(results.indexOf('~')>=0)
						{
							var arr = results.split('~'); // [flag]~[msg]
							if(arr[0]=='0') revertFunc(); 
						}
					});
		},
		eventResize: function(event,d_diff,m_diff,revertFunc) {
			$.get(ajax_url, {response:'TEST_UPDATE_EVENT',key:event.id,d:d_diff,m:m_diff,mode:'R',rand:RandNum()}, 
					function(results) 
					{ 
						if(results.indexOf('~')>=0)
						{
							var arr = results.split('~'); // [flag]~[msg]
							if(arr[0]=='0') revertFunc(); 
						}
					});
		},
		drop: function(date, allDay) { // this function is called when something is dropped
			// retrieve the dropped element's stored Event Object
			var originalEventObject = $(this).data('eventObject');
			
			// we need to copy it, so that multiple events don't have a reference to the same object
			var copiedEventObject = $.extend({}, originalEventObject);
			
			// assign it the date that was reported
			copiedEventObject.start = date;
			copiedEventObject.allDay = allDay;
			
			// render the event on the calendar
			// the last `true` argument determines if the event "sticks" (http://arshaw.com/fullcalendar/docs/event_rendering/renderEvent/)
			$('.calendar-draw').fullCalendar('renderEvent', copiedEventObject, true);
			
			// is the "remove after drop" checkbox checked?				
			$(this).remove();				
		}
	});


//    $('.calendar-draw').fullCalendar({
//        header: {
//            left: 'prev,next today',
//            center: 'title',
//            right: 'month,basicWeek,basicDay'
//        },
//        editable: true,
//        droppable: false,
//        drop: false,
//		select: function(start, end, allDay) {
//			var dstart = GetObjectAsDate(start, true);
//			var dend = GetObjectAsDate(end, true);
//			// $('#txtnew_activity').val(dstart);
//			$('#a_calendar').attr('href', 'lead_dat_edit.php?is_popup=1&dtstart='+dstart+'&dtend='+dend).click();
//			cal_obj.fullCalendar('unselect');	// */
//		},
//        events: {			
//				url: ajax_url, type: 'GET', 
//				data: cal_data, // response: 'CALENDAR_EVENTS', v:'test' , cache: false, 
//				complete: function(results) {  /*  alert(results.responseText); /* alert(cal_obj.fullCalendar('getView').name) /* */ },
//				error: function(err) { alert('there was an error while fetching events! '+err.responseText);	}
//		},
//		eventClick: function(event) {	
//			var x =  event.id.split('.');
//			// if(x[0]=='SCH')
//			//	$('#a_calendar').attr('href', 'scheduler_edit.php?is_popup=1&mode=E&id='+x[1]).click();
//			$('#a_calendar').attr('href', 'lead_dat_edit.php?ref_id='+x[1]+'&ref_type='+x[0]).click();
//			return false;
//		},
//		eventResize: function(event,d_diff,m_diff,revertFunc) {
//			$.get(ajax_url, {response:'TEST_UPDATE_EVENT',key:event.id,d:d_diff,m:m_diff,mode:'R',rand:RandNum()}, 
//					function(results) 
//					{ 
//						if(results.indexOf('~')>=0)
//						{
//							var arr = results.split('~'); // [flag]~[msg]
//							if(arr[0]=='0') revertFunc(); 
//						}
//					});
//		}
//    });


	// Listen for click on toggle checkbox
	$('#select-all').click(function(event) {
		if(this.checked) {
			$('.selects :checkbox').each(function() {
				this.checked = true;
			});
		} else {
			$('.selects :checkbox').each(function() {
				this.checked = false;
			});
		}
	});
}

function JustAutoComplete()
{
	$("input.opt_auto").each(function(){

		var param_str = $(this).attr('opt_params');			
		param_str = (IsEmpty(param_str))? '': '?'+param_str;	// param_str = (typeof attr !== typeof undefined && attr !== false)? '': '?'+param_str;	// For some browsers, `attr` is undefined; for others, `attr` is false.  Check for both.

		$(this).autocomplete({
			source:$(this).attr('opt_auto_src')+'.php'+param_str, minLength: 1, select: function( event, ui ) {		
				var opt_id = $(this).attr('opt_id');
				var opt_callback = $(this).attr('opt_auto_callback');
				
				if(ui.item && !IsEmpty(opt_id))
					$('#'+opt_id).val(ui.item.id);
				
				if(!IsEmpty(opt_callback))
					window[opt_callback]();
			}
		})
		.blur(function () {
			if($(this).val().trim()=='')
				$('#'+$(this).attr('opt_id')).val(0);
		});
	});
}

function JustAutoCompleteMulti()
{
	// don't navigate away from the field on tab when selecting an item
	$("input.opt_auto_multi").each(function () {

		var param_str = $(this).attr('opt_params');			
		param_str = (IsEmpty(param_str))? '': '?'+param_str;	// param_str = (typeof attr !== typeof undefined && attr !== false)? '': '?'+param_str;	// For some browsers, `attr` is undefined; for others, `attr` is false.  Check for both.
		var source_str = $(this).attr('opt_auto_src')+'.php';

		$(this)
		.bind( "keydown", function( event ) {
			if ( event.keyCode === $.ui.keyCode.TAB && $( this ).autocomplete( "instance" ).menu.active )
				event.preventDefault();
		})
		.autocomplete({
			source: function( request, response ) {
			$.getJSON( source_str, {term: extractLast( request.term )}, response ); },
			// source: function( request, response ) {$.getJSON( 'auto_service_standard.php', {term: extractLast( request.term )}, response ); },
			search: function() {
				var term = extractLast( this.value );
				if ( term.length < 2 )
					return false;
			},	// custom minLength
			focus: function() { return false; },	// prevent value inserted on focus
			select: function( event, ui ) {

				var terms = split( this.value );
				terms.pop();	// remove the current input			
				terms.push( ui.item.value );	// add the selected item
				terms.push( "" );	// add placeholder to get the comma-and-space at the end
				this.value = terms.join( ", " );
///
				if(document.getElementById($(this).attr('id')+'_tmp'))
				{
					var tmp_ctrl = document.getElementById($(this).attr('id')+'_tmp');
					var id_ctrl = document.getElementById($(this).attr('opt_id'));
					var ids = split( id_ctrl.value );
					//alert(ids);
					//ids.pop();	// remove the current input			
					ids.push( ui.item.id );	// add the selected item
					ids.push( "" );	// add placeholder to get the comma-and-space at the end
					id_ctrl.value = ids.join( ", " );
				}	// */

				return false;
			}
		});
	});
}
	
function split( val ) {
	return val.split( /,\s*/ );
}

function extractLast( term ) {
	return split( term ).pop();
}
