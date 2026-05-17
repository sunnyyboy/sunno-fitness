jQuery(function($){
    // add exercise row
    $('#wcw_add_exercise').on('click', function(e){
        e.preventDefault();
        var tpl = '<div class="wcw-exercise-row">\
            <input type="text" name="exercise_name[]" placeholder="Exercise name" class="widefat wcw-ex-name" />\
            <div class="wcw-row-meta">\
                <input type="number" name="exercise_sets[]" placeholder="Sets" class="small-text wcw-ex-sets" min="0" />\
                <input type="text" name="exercise_reps[]" placeholder="Reps (e.g. 3x8-12)" class="small-text wcw-ex-reps" />\
                <button type="button" class="button wcw-ex-remove">Remove</button>\
            </div>\
            <textarea name="exercise_notes[]" placeholder="Notes (optional)"></textarea>\
        </div>';
        $('#wcw-exercises-list').append(tpl);
    });

    // remove
    $(document).on('click', '.wcw-ex-remove', function(e){
        e.preventDefault();
        $(this).closest('.wcw-exercise-row').remove();
    });

    // sortable
    $('#wcw-exercises-list').sortable({
        handle: '.wcw-row-meta',
        axis: 'y'
    });
});