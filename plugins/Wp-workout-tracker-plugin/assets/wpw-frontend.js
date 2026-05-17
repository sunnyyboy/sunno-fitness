jQuery(function($){
    $(document).on('click', '.wpw-select-program', function(e){
        e.preventDefault();
        var btn = $(this);
        var pid = btn.data('program');
        if(!pid){ alert('Invalid program'); return; }
        var nonce = WPW_FRONT_AJAX.nonce;
        $.post(WPW_FRONT_AJAX.ajax_url, { action: 'wpw_select_program', nonce: nonce, program_id: pid }, function(resp){
            if(resp && resp.success){
                alert(WPW_FRONT_AJAX.strings.selected_ok);
                btn.prop('disabled', true).text('Selected');
            } else {
                if(resp && resp.data == 'login') alert(WPW_FRONT_AJAX.strings.login_required);
                else alert('Error selecting program');
            }
        }, 'json');
    });
});