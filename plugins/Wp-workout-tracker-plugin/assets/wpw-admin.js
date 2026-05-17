jQuery(function($){
    // builder main logic
    var programId = null, componentId = null, currentMuscle = '';

    function showStep(n){
        $('.wpw-step').hide();
        $('.wpw-step[data-step="'+n+'"]').show();
    }

    // suggested exercises map (quick starter)
    var SUGGESTED = {
        'Chest':['Barbell Bench Press','Incline Dumbbell Press','Chest Fly','Push Ups'],
        'Back':['Pull Ups','Barbell Row','Lat Pulldown','Seated Row'],
        'Legs':['Squat','Romanian Deadlift','Lunges','Leg Press'],
        'Shoulders':['Overhead Press','Lateral Raise'],
        'Arms':['Biceps Curl','Triceps Pushdown'],
        'Core':['Plank','Hanging Leg Raise'],
        'Cardio':['Treadmill','Bike','Row'],
        'Full Body':['Deadlift','Clean and Press','Kettlebell Swing']
    };

    // Create program
    $('#wpw_create_program').on('click', function(e){
        e.preventDefault();
        var name = $('#wpw_program_name').val().trim();
        var level = $('#wpw_program_level').val();
        var weeks = parseInt($('#wpw_program_weeks').val(),10) || 0;
        if(!name){ alert('Please enter program name'); return; }

        $.post(WPW_AJAX.ajax_url, {
            action: 'wpw_create_program',
            nonce: WPW_AJAX.nonce,
            name: name,
            level: level,
            weeks: weeks
        }, function(resp){
            if(resp && resp.success){
                programId = resp.data.program_id;
                showStep(2);
            } else {
                alert('Could not create program: ' + (resp && resp.data ? resp.data : 'unknown'));
            }
        }, 'json');
    });

    // click muscle card -> create component & show suggested
    $(document).on('click', '.wpw-muscle-card', function(e){
        e.preventDefault();
        var muscle = $(this).data('muscle');
        if(!programId){ alert('Please create a program first'); showStep(1); return; }
        currentMuscle = muscle;
        $('#wpw-current-muscle').text(muscle);

        $.post(WPW_AJAX.ajax_url, {
            action: 'wpw_create_component',
            nonce: WPW_AJAX.nonce,
            program_id: programId,
            muscle: muscle
        }, function(resp){
            if(resp && resp.success){
                componentId = resp.data.component_id;
                // populate suggested
                var list = SUGGESTED[muscle] || [];
                var $s = $('#wpw-suggested').empty();
                list.forEach(function(name){
                    var $row = $('<div class="wpw-sugg-item"></div>').text(name).data('name',name);
                    $s.append($row);
                });
                $('#wpw-selected').empty();
                showStep(3);
            } else {
                alert('Could not create component');
            }
        }, 'json');
    });

    // suggested -> add to selected
    $(document).on('click', '.wpw-sugg-item', function(){
        var name = $(this).data('name');
        addSelectedRow(name,'','');
    });

    // add custom
    $('#wpw_add_custom').on('click', function(e){
        e.preventDefault();
        var name = prompt('Exercise name:');
        if(name) addSelectedRow(name,'','');
    });

    function addSelectedRow(name, sets, reps){
        sets = sets || '';
        reps = reps || '';
        var $row = $('<div class="wpw-sel-row"></div>');
        $row.append('<input class="wpw-sel-name" value="'+htmlEscape(name)+'" /> ');
        $row.append('<input class="wpw-sel-sets" placeholder="sets" value="'+htmlEscape(sets)+'" /> ');
        $row.append('<input class="wpw-sel-reps" placeholder="reps" value="'+htmlEscape(reps)+'" /> ');
        $row.append(' <button class="button wpw-remove">Remove</button>');
        $('#wpw-selected').append($row);
    }

    $(document).on('click', '.wpw-remove', function(e){ e.preventDefault(); $(this).closest('.wpw-sel-row').remove(); });

    // save exercises
    $('#wpw_save_exercises').on('click', function(e){
        e.preventDefault();
        if(!componentId){ alert('Invalid component'); return; }
        var arr = [];
        $('#wpw-selected .wpw-sel-row').each(function(){
            var name = $(this).find('.wpw-sel-name').val();
            var sets = $(this).find('.wpw-sel-sets').val();
            var reps = $(this).find('.wpw-sel-reps').val();
            if($.trim(name) !== ''){
                arr.push({ exercise_name: name, sets: sets, reps: reps });
            }
        });
        $.post(WPW_AJAX.ajax_url, {
            action: 'wpw_add_exercises',
            nonce: WPW_AJAX.nonce,
            component_id: componentId,
            exercises: JSON.stringify(arr)
        }, function(resp){
            if(resp && resp.success){
                showStep(4);
            } else {
                alert('Error saving exercises');
            }
        }, 'json');
    });

    // back buttons
    $(document).on('click', '.wpw-back', function(e){
        e.preventDefault();
        var to = $(this).data('to');
        showStep(to);
    });

    $('#wpw-add-another').on('click', function(e){
        e.preventDefault();
        showStep(2);
    });

    function htmlEscape(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
});