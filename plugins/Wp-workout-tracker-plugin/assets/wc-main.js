
    jQuery(document).ready(function($){
        // Save log
        $('#wc_save_log').on('click',function(){
            var data = { action:'wc_save_log', date:$('#wc_date').val(), program:$('#wc_program').val(), exercise:$('#wc_exercise').val(), completed:$('#wc_completed').val(), notes:$('#wc_notes').val() };
            $.post(WC_Ajax.ajax_url, data, function(resp){ if(resp.success){ alert('Saved'); location.reload(); } else alert('Error'); });
        });

        // FullCalendar init
        if(typeof FullCalendar !== 'undefined' || typeof FullCalendar !== 'undefined'){
            var calendarEl = document.getElementById('wc-calendar');
            if(calendarEl){
                var calendar = new FullCalendar.Calendar(calendarEl,{
                    initialView: 'dayGridMonth',
                    events: function(info, successCallback, failureCallback){
                        $.post(WC_Ajax.ajax_url, {action:'wc_get_logs'}, function(resp){ if(resp.success){ successCallback(resp.data); } else failureCallback(); });
                    },
                    eventClick: function(info){ alert(info.event.title + '
' + info.event.startStr); }
                });
                calendar.render();
            }
        }
    });
    