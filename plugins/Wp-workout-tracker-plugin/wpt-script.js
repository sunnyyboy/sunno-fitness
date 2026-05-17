jQuery(document).ready(function ($) {
    // AJAX URL and nonce
    const wpt_ajax = {
        ajax_url: '<?php echo admin_url('admin-ajax.php'); ?>',
        nonce: '<?php echo wp_create_nonce('wpt_nonce'); ?>'
    };

    // =========================
    // Load Programs
    // =========================
    function loadPrograms() {
        $.post(wpt_ajax.ajax_url, { action: "wpt_get_programs" }, function (res) {
            if (res.success) {
                let html = "";
                res.data.forEach((p) => {
                    html += `<div class="wpt-program-card" data-id="${p.id}" data-name="${p.name}" data-desc="${p.description}">
                                <h4>${p.name}</h4>
                                <small>${p.difficulty} • ${p.created_at}</small>
                                <p>${p.description || ""}</p>
                                <div class="wpt-program-actions">
                                    <button class="wpt-delete-program" data-id="${p.id}">🗑️ Delete Program</button>
                                </div>
                            </div>`;
                });
                $("#wpt-programs").html(html || "<p>No programs yet.</p>");
            }
        });
    }
    loadPrograms();

    // =========================
    // Navigation (Back Buttons)
    // =========================
    $("#wpt-back-main").on("click", function () {
        $("#wpt-create-view").hide();
        $("#wpt-main-view").show();
    });

    $("#wpt-back-step1").on("click", function () {
        $("#wpt-step2").hide();
        $("#wpt-step1").show();
    });

    $("#wpt-back-mg").on("click", function () {
        $("#wpt-exercise-form").hide();
        $("#wpt-muscle-group-cards").show();
        $(this).hide();
    });

    $("#pv-back-btn").on("click", function () {
        $("#pv-exercise-form").hide();
        $("#pv-muscle-group-cards").show();
        $(this).hide();
    });

    $("#wpt-back-btn").on("click", function () {
        $("#wpt-program-view").hide();
        $("#wpt-main-view").show();
    });

    $("#wpt-back-main-btn").on("click", function () {
        $("#wpt-muscle-groups-view").hide();
        $("#wpt-main-view").show();
    });

    // =========================
    // Create Program Flow
    // =========================
    $("#wpt-create-program-btn").on("click", function () {
        $("#wpt-main-view").hide();
        $("#wpt-create-view").show();
        $("#wpt-step1").show();
        $("#wpt-step2").hide();
    });

    $("#wpt-next-step").on("click", function () {
        let name = $("#wpt-name").val().trim();
        if (!name) {
            alert("Please enter program name");
            return;
        }
        $("#wpt-step1").hide();
        $("#wpt-step2").show();
    });

    $("#wpt-finish").on("click", function () {
        let name = $("#wpt-name").val().trim();
        let diff = $("#wpt-difficulty").val();
        let desc = $("#wpt-description").val();
        
        $.post(
            wpt_ajax.ajax_url,
            {
                action: "wpt_save_program",
                nonce: wpt_ajax.nonce,
                name: name,
                difficulty: diff,
                description: desc,
            },
            function (res) {
                if (res.success) {
                    alert("Program saved!");
                    $("#wpt-create-view").hide();
                    $("#wpt-main-view").show();
                    loadPrograms();
                }
            }
        );
    });

    // =========================
    // Program Details View
    // =========================
    $(document).on("click", ".wpt-program-card", function () {
        let id = $(this).data("id");
        let name = $(this).data("name");
        let desc = $(this).data("desc");

        $("#wpt-main-view").hide();
        $("#wpt-program-view").show();
        $("#wpt-program-title").text(name);
        $("#wpt-program-desc").text(desc);
        $("#wpt-program-view").data("id", id);

        loadExercises(id);
    });

    // =========================
    // Load Exercises
    // =========================
    function loadExercises(programId) {
        $.post(
            wpt_ajax.ajax_url,
            { action: "wpt_get_exercises", program_id: programId },
            function (res) {
                if (res.success) {
                    let html = "";
                    let selectHtml = '<option value="">-- Select Exercise --</option>';
                    
                    res.data.forEach((ex) => {
                        const hasPost = ex.has_post && ex.post_url && ex.post_url !== '';
                        
                        if (hasPost) {
                            html += `<div class="wpt-exercise-card wpt-clickable-exercise" data-post-url="${ex.post_url}">
                                        <b>${ex.exercise_name}</b>
                                        <p>${ex.sets} sets × ${ex.reps} reps</p>
                                        <small>${ex.muscle_group}</small>
                                        <div class="wpt-exercise-link">🔗 Click to view exercise details</div>
                                        <div class="wpt-exercise-actions">
                                            <button class="wpt-delete-exercise" data-id="${ex.id}">🗑️ Delete</button>
                                        </div>
                                    </div>`;
                        } else {
                            html += `<div class="wpt-exercise-card wpt-non-clickable-exercise">
                                        <b>${ex.exercise_name}</b>
                                        <p>${ex.sets} sets × ${ex.reps} reps</p>
                                        <small>${ex.muscle_group}</small>
                                        <div class="wpt-exercise-actions">
                                            <button class="wpt-delete-exercise" data-id="${ex.id}">🗑️ Delete</button>
                                        </div>
                                    </div>`;
                        }
                        
                        selectHtml += `<option value="${ex.id}" data-sets="${ex.sets}" data-reps="${ex.reps}">${ex.exercise_name} (${ex.sets}×${ex.reps})</option>`;
                    });
                    
                    $("#wpt-exercise-cards").html(html || "<p>No exercises yet.</p>");
                    $("#wpt-exercise-select").html(selectHtml);
                }
            }
        );
    }

    // =========================
    // Exercise Card Click Handler
    // =========================
    $(document).on("click", ".wpt-clickable-exercise", function (e) {
        if ($(e.target).hasClass('wpt-delete-exercise')) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        const postUrl = $(this).data('post-url');
        if (postUrl) {
            window.open(postUrl, '_blank');
        }
    });

    // =========================
    // PREVENT CLICK on non-clickable exercises
    // =========================
    $(document).on("click", ".wpt-non-clickable-exercise", function (e) {
        e.preventDefault();
        e.stopPropagation();
        return false;
    });

    // =========================
    // DELETE PROGRAM
    // =========================
    $(document).on("click", ".wpt-delete-program", function (e) {
        e.stopPropagation();
        const programId = $(this).data("id");
        const programName = $(this).closest('.wpt-program-card').data("name");
        
        if (!confirm(`Are you sure you want to delete the program "${programName}"? This will also delete all exercises in this program.`)) {
            return;
        }
        
        $.post(
            wpt_ajax.ajax_url,
            {
                action: "wpt_delete_program",
                nonce: wpt_ajax.nonce,
                program_id: programId
            },
            function (res) {
                if (res.success) {
                    alert("Program deleted successfully!");
                    loadPrograms();
                } else {
                    alert("Error deleting program: " + (res.data || "Unknown error"));
                }
            }
        ).fail(function() {
            alert("Network error while deleting program");
        });
    });

    // =========================
    // DELETE EXERCISE
    // =========================
    $(document).on("click", ".wpt-delete-exercise", function (e) {
        e.stopPropagation();
        const exerciseId = $(this).data("id");
        const exerciseName = $(this).closest('.wpt-exercise-card').find('b').text();
        const programId = $("#wpt-program-view").data("id");
        
        if (!confirm(`Are you sure you want to delete the exercise "${exerciseName}"?`)) {
            return;
        }
        
        $.post(
            wpt_ajax.ajax_url,
            {
                action: "wpt_delete_exercise",
                nonce: wpt_ajax.nonce,
                exercise_id: exerciseId
            },
            function (res) {
                if (res.success) {
                    alert("Exercise deleted successfully!");
                    loadExercises(programId);
                } else {
                    alert("Error deleting exercise: " + (res.data || "Unknown error"));
                }
            }
        ).fail(function() {
            alert("Network error while deleting exercise");
        });
    });

    // =========================
    // Exercise Completion Tracking
    // =========================
    $("#wpt-track-completion").on("click", function() {
        const exerciseId = $("#wpt-exercise-select").val();
        const programId = $("#wpt-program-view").data("id");
        const setsCompleted = $("#wpt-sets-completed").val();
        const repsCompleted = $("#wpt-reps-completed").val();
        
        if (!exerciseId) {
            alert("Please select an exercise");
            return;
        }
        
        if (setsCompleted < 1 || repsCompleted < 1) {
            alert("Please enter valid sets and reps completed");
            return;
        }
        
        $.post(
            wpt_ajax.ajax_url,
            {
                action: "wpt_track_completion",
                nonce: wpt_ajax.nonce,
                exercise_id: exerciseId,
                program_id: programId,
                sets_completed: setsCompleted,
                reps_completed: repsCompleted
            },
            function (res) {
                if (res.success) {
                    $("#wpt-completion-message").html('<div style="color: green; font-weight: bold;">✅ ' + (res.data.message || 'Workout tracked successfully! Your coach has been notified.') + '</div>');
                    $("#wpt-sets-completed").val(0);
                    $("#wpt-reps-completed").val(0);
                } else {
                    $("#wpt-completion-message").html('<div style="color: red;">❌ Error: ' + (res.data || 'Error tracking workout. Please try again.') + '</div>');
                }
            }
        ).fail(function(xhr, status, error) {
            $("#wpt-completion-message").html('<div style="color: red;">❌ Network error: ' + error + '</div>');
        });
    });

    // Auto-fill sets/reps when exercise is selected
    $("#wpt-exercise-select").on("change", function() {
        const selectedOption = $(this).find(":selected");
        const targetSets = selectedOption.data("sets");
        const targetReps = selectedOption.data("reps");
        
        if (targetSets && targetReps) {
            $("#wpt-sets-completed").val(targetSets);
            $("#wpt-reps-completed").val(targetReps);
        }
    });

    // =========================
    // Load Muscle Groups
    // =========================
    function loadMuscleGroups(container, isProgramView = false) {
        $.post(wpt_ajax.ajax_url, { action: "wpt_get_muscle_groups" }, function (res) {
            if (res.success) {
                let html = "";
                for (const [group, exercises] of Object.entries(res.data)) {
                    html += `<div class="${isProgramView ? "pv" : "wpt"}-mg-card" data-group="${group}">
                                <h4>${group}</h4>
                            </div>`;
                }
                $(container).html(html);
            }
        });
    }

    // =========================
    // Step 2 Add Exercise Flow
    // =========================
    $("#wpt-toggle-mg").on("click", function () {
        $("#wpt-muscle-group-cards").toggle();
        loadMuscleGroups("#wpt-muscle-group-cards", false);
    });

    // REMOVED: Muscle group card click handler for wpt-mg-card

    // =========================
    // Program View Add Exercise
    // =========================
    $("#pv-toggle-mg").on("click", function () {
        $("#pv-muscle-group-cards").toggle();
        loadMuscleGroups("#pv-muscle-group-cards", true);
    });

    // REMOVED: Muscle group card click handler for pv-mg-card

    // =========================
    // Show Exercise Form
    // =========================
    function showExerciseForm(container, group, isProgramView) {
        $.post(wpt_ajax.ajax_url, { action: "wpt_get_muscle_groups" }, function (res) {
            if (res.success && res.data[group]) {
                let options = res.data[group]
                    .map((e) => `<option value="${e}">${e}</option>`)
                    .join("");
                let html = `<h4>${group} Exercises</h4>
                            <select id="ex-name">${options}</select>
                            <input type="number" id="ex-sets" placeholder="Sets">
                            <input type="number" id="ex-reps" placeholder="Reps">
                            <button id="save-ex" data-group="${group}" data-pv="${isProgramView ? 1 : 0}">Save Exercise</button>`;
                $(container).html(html).show();
            }
        });
    }

    $(document).on("click", "#save-ex", function () {
        let group = $(this).data("group");
        let isProgramView = $(this).data("pv") == 1;
        let programId = isProgramView ? $("#wpt-program-view").data("id") : null;
        let name = $("#ex-name").val();
        let sets = $("#ex-sets").val();
        let reps = $("#ex-reps").val();

        if (isProgramView) {
            $.post(
                wpt_ajax.ajax_url,
                {
                    action: "wpt_save_exercise",
                    nonce: wpt_ajax.nonce,
                    program_id: programId,
                    muscle_group: group,
                    exercise_name: name,
                    sets: sets,
                    reps: reps,
                },
                function (res) {
                    if (res.success) {
                        alert("Exercise added!");
                        $("#pv-exercise-form").hide();
                        $("#pv-back-btn").hide();
                        loadExercises(programId);
                    } else {
                        alert("Error saving exercise");
                    }
                }
            );
        } else {
            let html = `<div class="wpt-exercise-card wpt-non-clickable-exercise">
                            <b>${name}</b>
                            <p>${sets} sets × ${reps} reps</p>
                            <small>${group}</small>
                            <div class="wpt-exercise-actions">
                                <button class="wpt-delete-exercise" data-id="temp">🗑️ Delete</button>
                            </div>
                        </div>`;
            $("#wpt-exercise-list").append(html);
            $("#wpt-exercise-form").hide();
            $("#wpt-back-mg").hide();
        }
    });

    // =========================
    // View Muscle Groups Library
    // =========================
    $("#wpt-view-muscle-groups").on("click", function () {
        $("#wpt-main-view").hide();
        $("#wpt-muscle-groups-view").show();
        $.post(wpt_ajax.ajax_url, { action: "wpt_get_muscle_groups" }, function (res) {
            if (res.success) {
                let html = "";
                for (const [group, exercises] of Object.entries(res.data)) {
                    html += `<div class="wpt-program-card"><h4>${group}</h4><p>${exercises.join(", ")}</p></div>`;
                }
                $("#wpt-muscle-groups").html(html);
            }
        });
    });
});