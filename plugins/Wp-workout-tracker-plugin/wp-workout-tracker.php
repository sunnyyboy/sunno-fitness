<?php
/*
Plugin Name: WP Workout Tracker
Description: Manage training programs with exercises and muscle group library. Integrated with SunnoFitness Pro.
Version: 2.6
Author: SunnoFitness
*/

if (!defined('ABSPATH')) exit;

// ✅ Enqueue scripts & styles
function wpt_enqueue_scripts() {
    wp_enqueue_script('jquery');
    
    // Output CSS and JS directly
    add_action('wp_head', 'wpt_output_css');
    add_action('wp_footer', 'wpt_output_js');
}
add_action('wp_enqueue_scripts', 'wpt_enqueue_scripts');

// ✅ Output CSS
function wpt_output_css() {
    ?>
    <style>
    .wpt-container {
        max-width: 700px;
        margin: auto;
        font-family: Arial, sans-serif;
    }

    /* Program Cards (always clickable) */
    .wpt-program-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        padding: 15px;
        margin-bottom: 12px;
        transition: 0.3s;
        cursor: pointer;
    }
    .wpt-program-card:hover { 
        transform: scale(1.02); 
        background: #f0f8ff;
    }
    .wpt-program-card h4 { margin: 0; }
    .wpt-program-card small { color: #666; }

    /* Exercise Cards Base Style */
    .wpt-exercise-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        padding: 15px;
        margin-bottom: 12px;
        transition: 0.3s;
    }
    .wpt-exercise-card h4 { margin: 0; }
    .wpt-exercise-card small { color: #666; }

    .wpt-cards {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .wpt-mg-card, .pv-mg-card {
        width: 100%;
        text-align: left;
        padding: 15px;
        background: #f9f9f9;
        border: 2px solid #0073aa;
        border-radius: 8px;
        cursor: pointer;
        transition: 0.3s;
    }
    .wpt-mg-card:hover, .pv-mg-card:hover {
        background: #0073aa;
        color: white;
    }

    /* Clickable exercise cards (when post_id is NOT NULL) */
    .wpt-clickable-exercise {
        cursor: pointer !important;
        border-left: 4px solid #0073aa;
        background: #f8fdff;
        pointer-events: auto !important;
    }

    .wpt-clickable-exercise:hover {
        background: #e6f7ff;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,115,170,0.15);
    }

    .wpt-clickable-exercise:hover b {
        color: #0073aa;
    }

    .wpt-exercise-link {
        font-size: 12px;
        color: #0073aa;
        margin-top: 8px;
        font-style: italic;
    }

    /* Non-clickable exercise cards (when post_id is NULL) */
    .wpt-non-clickable-exercise {
        cursor: default !important;
        border-left: 4px solid #e0e0e0;
        background: #fafafa;
        pointer-events: none !important;
    }

    .wpt-non-clickable-exercise:hover {
        transform: none;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .wpt-non-clickable-exercise b {
        color: #666;
    }

    .wpt-non-clickable-exercise .wpt-exercise-link {
        color: #999;
        font-style: italic;
    }

    button {
        padding: 8px 14px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        background: #0073aa;
        color: white;
        margin-top: 5px;
    }
    button:hover { background: #005f8d; }
    </style>
    <?php
}

// ✅ Create necessary tables on plugin activation
function wpt_create_tables() {
    global $wpdb;
    
    $training_programs_table = $wpdb->prefix . 'training_programs';
    $program_exercises_table = $wpdb->prefix . 'program_exercises';
    $muscle_groups_table = $wpdb->prefix . 'muscle_groups';
    // REMOVED: workout_sessions table - using exercise_history instead
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Training programs table
    $sql1 = "CREATE TABLE $training_programs_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        difficulty varchar(50) NOT NULL,
        description text,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    
    // Program exercises table (with post_id column)
    $sql2 = "CREATE TABLE $program_exercises_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        program_id mediumint(9) NOT NULL,
        muscle_group varchar(100) NOT NULL,
        exercise_name varchar(255) NOT NULL,
        post_id bigint(20) DEFAULT NULL,
        sets int NOT NULL,
        reps int NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    
    // Muscle groups table
    $sql3 = "CREATE TABLE $muscle_groups_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        group_name varchar(100) NOT NULL,
        exercise_name varchar(255) NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql1);
    dbDelta($sql2);
    dbDelta($sql3);
    
    // Populate default muscle groups and exercises
    wpt_populate_default_data();
}
register_activation_hook(__FILE__, 'wpt_create_tables');

// ✅ Populate default muscle groups and exercises
function wpt_populate_default_data() {
    global $wpdb;
    
    $muscle_groups_table = $wpdb->prefix . 'muscle_groups';
    
    $default_data = array(
        'Arms' => array('Bicep Curl', 'Tricep Extension', 'Hammer Curl'),
        'Back' => array('Pull Ups', 'Barbell Row', 'Lat Pulldown'),
        'Chest' => array('Incline Dumbbell Press', 'Push Ups', 'Bench Press'),
        'Core' => array('Crunches', 'Russian Twist', 'Plank'),
        'Legs' => array('Leg Press', 'Lunges', 'Squat'),
        'Shoulders' => array('Overhead Press', 'Lateral Raise')
    );
    
    // Check if data already exists
    $existing_count = $wpdb->get_var("SELECT COUNT(*) FROM $muscle_groups_table");
    
    if ($existing_count == 0) {
        foreach ($default_data as $group => $exercises) {
            foreach ($exercises as $exercise) {
                $wpdb->insert(
                    $muscle_groups_table,
                    array(
                        'group_name' => $group,
                        'exercise_name' => $exercise
                    ),
                    array('%s', '%s')
                );
            }
        }
    }
}

// ✅ Save Program
function wpt_save_program() {
    check_ajax_referer('wpt_nonce', 'nonce');
    global $wpdb;
    $table = $wpdb->prefix . 'training_programs';
    $wpdb->insert($table, [
        'name' => sanitize_text_field($_POST['name']),
        'difficulty' => sanitize_text_field($_POST['difficulty']),
        'description' => sanitize_textarea_field($_POST['description'])
    ]);
    $id = $wpdb->insert_id;
    $id ? wp_send_json_success(['id' => $id]) : wp_send_json_error();
}
add_action('wp_ajax_wpt_save_program', 'wpt_save_program');
add_action('wp_ajax_nopriv_wpt_save_program', 'wpt_save_program');

// ✅ Save Exercise
function wpt_save_exercise() {
    check_ajax_referer('wpt_nonce', 'nonce');
    global $wpdb;
    $table = $wpdb->prefix . 'program_exercises';
    
    // Try to find post ID for the exercise name
    $exercise_name = sanitize_text_field($_POST['exercise_name']);
    $post_id = wpt_find_exercise_post_id($exercise_name);
    
    $wpdb->insert($table, [
        'program_id' => intval($_POST['program_id']),
        'muscle_group' => sanitize_text_field($_POST['muscle_group']),
        'exercise_name' => $exercise_name,
        'post_id' => $post_id,
        'sets' => intval($_POST['sets']),
        'reps' => intval($_POST['reps'])
    ]);
    $id = $wpdb->insert_id;
    $id ? wp_send_json_success(['id' => $id]) : wp_send_json_error();
}
add_action('wp_ajax_wpt_save_exercise', 'wpt_save_exercise');
add_action('wp_ajax_nopriv_wpt_save_exercise', 'wpt_save_exercise');

// ✅ FIXED: Track exercise completion - USES exercise_history TABLE
function wpt_track_exercise_completion() {
    // Check nonce first
    if (!check_ajax_referer('wpt_nonce', 'nonce', false)) {
        wp_send_json_error('Security verification failed');
        return;
    }
    
    $user_id = get_current_user_id();
    if (!$user_id) {
        wp_send_json_error('User not logged in');
        return;
    }
    
    $exercise_id = isset($_POST['exercise_id']) ? intval($_POST['exercise_id']) : 0;
    $program_id = isset($_POST['program_id']) ? intval($_POST['program_id']) : 0;
    $sets_completed = isset($_POST['sets_completed']) ? intval($_POST['sets_completed']) : 0;
    $reps_completed = isset($_POST['reps_completed']) ? intval($_POST['reps_completed']) : 0;
    
    // Validate input
    if ($exercise_id <= 0) {
        wp_send_json_error('Invalid exercise ID');
        return;
    }
    if ($program_id <= 0) {
        wp_send_json_error('Invalid program ID');
        return;
    }
    if ($sets_completed < 0 || $reps_completed < 0) {
        wp_send_json_error('Invalid sets or reps value');
        return;
    }
    
    global $wpdb;
    $table = $wpdb->prefix . 'exercise_history'; // CHANGED: Use exercise_history table
    
    // Debug: Log the data being inserted
    error_log("WP Workout Tracker - Inserting: user_id=$user_id, exercise_id=$exercise_id, program_id=$program_id, sets=$sets_completed, reps=$reps_completed");
    
    // Get exercise name and muscle group for the history
    $exercise_data = $wpdb->get_row($wpdb->prepare(
        "SELECT exercise_name, muscle_group FROM {$wpdb->prefix}program_exercises WHERE id = %d",
        $exercise_id
    ));
    
    if (!$exercise_data) {
        wp_send_json_error('Exercise not found');
        return;
    }
    
    $result = $wpdb->insert(
        $table, 
        [
            'user_id' => $user_id,
            'program_id' => $program_id,
            'muscle_group' => $exercise_data->muscle_group,
            'exercise_id' => $exercise_id,
            'sets_done' => $sets_completed,
            'reps_done' => $reps_completed,
            'notes' => 'Completed via workout tracker',
            'completed_at' => current_time('mysql')
        ],
        ['%d', '%d', '%s', '%d', '%d', '%d', '%s', '%s']
    );
    
    // FIXED: Check the result directly instead of insert_id
    if ($result !== false) {
        $session_id = $wpdb->insert_id;
        
        // Send notification to coach if available
        if (function_exists('cn_add_notification')) {
            // Check if cn_get_client_coach function exists
            if (function_exists('cn_get_client_coach')) {
                $coach_id = cn_get_client_coach($user_id);
                if ($coach_id) {
                    $user = get_userdata($user_id);
                    
                    cn_add_notification(
                        $user_id,
                        'WP Workout Tracker',
                        'workout_completed',
                        'Workout Completed',
                        'Client ' . $user->display_name . ' completed ' . $exercise_data->exercise_name . ' (' . $sets_completed . ' sets × ' . $reps_completed . ' reps)',
                        array(
                            'client_id' => $user_id,
                            'client_name' => $user->display_name,
                            'exercise_name' => $exercise_data->exercise_name,
                            'sets_done' => $sets_completed,
                            'reps_done' => $reps_completed,
                            'program_id' => $program_id
                        ),
                        'medium'
                    );
                }
            }
        }
        
        error_log("WP Workout Tracker - Success: Session ID $session_id created");
        wp_send_json_success([
            'session_id' => $session_id,
            'message' => 'Workout tracked successfully!'
        ]);
    } else {
        // Log detailed error information
        $error_msg = $wpdb->last_error ?: 'Unknown database error';
        error_log("WP Workout Tracker - Database insert failed: " . $error_msg);
        
        // Check if table exists
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'");
        if (!$table_exists) {
            error_log("WP Workout Tracker - Table $table does not exist!");
            wp_send_json_error('Database table missing. Please reactivate the SunnoFitness Pro plugin.');
        } else {
            wp_send_json_error('Database error: ' . $error_msg);
        }
    }
}
add_action('wp_ajax_wpt_track_completion', 'wpt_track_exercise_completion');
add_action('wp_ajax_nopriv_wpt_track_completion', 'wpt_track_exercise_completion');

// ✅ Helper function to find post ID for exercise name
function wpt_find_exercise_post_id($exercise_name) {
    // Search for posts with the exercise name in title
    $posts = get_posts(array(
        'post_type' => 'any',
        'title' => $exercise_name,
        'post_status' => 'publish',
        'numberposts' => 1
    ));
    
    if (!empty($posts)) {
        return $posts[0]->ID;
    }
    
    // If not found by exact title, try searching in content
    $posts = get_posts(array(
        'post_type' => 'any',
        's' => $exercise_name,
        'post_status' => 'publish',
        'numberposts' => 1
    ));
    
    if (!empty($posts)) {
        return $posts[0]->ID;
    }
    
    return null;
}

// ✅ Get Programs
function wpt_get_programs() {
    global $wpdb;
    $table = $wpdb->prefix . 'training_programs';
    $programs = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC");
    wp_send_json_success($programs);
}
add_action('wp_ajax_wpt_get_programs', 'wpt_get_programs');
add_action('wp_ajax_nopriv_wpt_get_programs', 'wpt_get_programs');

// ✅ Get Exercises (Updated with post URLs - ONLY when post_id is NOT NULL)
function wpt_get_exercises() {
    global $wpdb;
    $table = $wpdb->prefix . 'program_exercises';
    $program_id = intval($_POST['program_id']);
    $exercises = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE program_id=%d", $program_id));
    
    // Add post URLs to exercises ONLY when post_id is NOT NULL and valid
    foreach ($exercises as $exercise) {
        if ($exercise->post_id && get_post_status($exercise->post_id)) {
            $exercise->post_url = get_permalink($exercise->post_id);
            $exercise->has_post = true;
        } else {
            $exercise->post_url = '';
            $exercise->has_post = false;
        }
    }
    
    wp_send_json_success($exercises);
}
add_action('wp_ajax_wpt_get_exercises', 'wpt_get_exercises');
add_action('wp_ajax_nopriv_wpt_get_exercises', 'wpt_get_exercises');

// ✅ Get Muscle Groups & Exercises
function wpt_get_muscle_groups() {
    global $wpdb;
    $table = $wpdb->prefix . 'muscle_groups';
    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY group_name ASC");

    $grouped = [];
    foreach ($rows as $r) {
        $grouped[$r->group_name][] = $r->exercise_name;
    }
    wp_send_json_success($grouped);
}
add_action('wp_ajax_wpt_get_muscle_groups', 'wpt_get_muscle_groups');
add_action('wp_ajax_nopriv_wpt_get_muscle_groups', 'wpt_get_muscle_groups');

// ✅ Admin function to manually link exercises to posts
function wpt_link_exercise_to_post($exercise_id, $post_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'program_exercises';
    
    $result = $wpdb->update(
        $table,
        array('post_id' => $post_id),
        array('id' => $exercise_id),
        array('%d'),
        array('%d')
    );
    
    return $result !== false;
}

// ✅ Shortcode
function wpt_display_tracker() {
    ob_start(); ?>
    <div id="wpt-container" class="wpt-container">
       
        <!-- Main programs list -->
        <div id="wpt-main-view">
            <button id="wpt-create-program-btn">➕ Create New Program</button>
            <button id="wpt-view-muscle-groups">📋 View Muscle Groups</button>
            <div id="wpt-programs" class="wpt-programs"></div>
        </div>

        <!-- Program creation -->
        <div id="wpt-create-view" style="display:none;">
            <div id="wpt-step1">
                <h3>Step 1: Program Info</h3>
                <input type="text" id="wpt-name" placeholder="Program Name">
                <select id="wpt-difficulty">
                    <option value="Easy">Easy</option>
                    <option value="Medium">Medium</option>
                    <option value="Hard">Hard</option>
                </select>
                <textarea id="wpt-description" placeholder="Program Description"></textarea>
                <button id="wpt-next-step">Next</button>
                <button id="wpt-back-main">⬅ Back</button>
            </div>

            <div id="wpt-step2" style="display:none;">
                <h3>Step 2: Add Exercises</h3>
                <div id="wpt-exercise-list"></div>
                <button id="wpt-toggle-mg">➕ Add Exercise</button>
                <div id="wpt-muscle-group-cards" class="wpt-cards" style="display:none;"></div>
                <div id="wpt-exercise-form" style="display:none;"></div>
                <br>
                <button id="wpt-finish">Finish & Save</button>
                <button id="wpt-back-step1">⬅ Back</button>
                <button id="wpt-back-mg" style="display:none;">⬅ Back</button>
            </div>
        </div>

        <!-- Program details -->
        <div id="wpt-program-view" style="display:none;">
            <button id="wpt-back-btn">⬅ Back</button>
            <h3 id="wpt-program-title"></h3>
            <p id="wpt-program-desc"></p>
            <div id="wpt-exercise-cards"></div>

            <!-- NEW: Exercise completion tracking -->
            <div class="wpt-completion-section" style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px;">
                <h4>Track Your Workout</h4>
                <p>Select an exercise to mark as completed:</p>
                <select id="wpt-exercise-select" style="width: 100%; padding: 8px; margin-bottom: 10px;">
                    <option value="">-- Select Exercise --</option>
                </select>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                    <div>
                        <label>Sets Completed:</label>
                        <input type="number" id="wpt-sets-completed" value="0" min="0" style="width: 100%; padding: 8px;">
                    </div>
                    <div>
                        <label>Reps Completed:</label>
                        <input type="number" id="wpt-reps-completed" value="0" min="0" style="width: 100%; padding: 8px;">
                    </div>
                </div>
                <button id="wpt-track-completion" class="button button-primary">Mark as Completed</button>
                <div id="wpt-completion-message" style="margin-top: 10px;"></div>
            </div>

            <button id="pv-toggle-mg">➕ Add Exercise</button>
            <div id="pv-muscle-group-cards" class="wpt-cards" style="display:none;"></div>
            <div id="pv-exercise-form" style="display:none;"></div>
            <button id="pv-back-btn" style="display:none;">⬅ Back</button>
        </div>

        <!-- Muscle Group Library -->
        <div id="wpt-muscle-groups-view" style="display:none;">
            <button id="wpt-back-main-btn">⬅ Back</button>
            <h3>Muscle Groups & Exercises</h3>
            <div id="wpt-muscle-groups"></div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('workout_tracker', 'wpt_display_tracker');

// ✅ Output JavaScript
function wpt_output_js() {
    ?>
    <script>
    jQuery(document).ready(function ($) {
        // AJAX URL and nonce - FIXED: Properly defined here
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
            let name = $("#wpt-name").val().trim(),
                diff = $("#wpt-difficulty").val(),
                desc = $("#wpt-description").val();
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
            let id = $(this).data("id"),
                name = $(this).data("name"),
                desc = $(this).data("desc");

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
                        // Populate exercise select for completion tracking
                        let selectHtml = '<option value="">-- Select Exercise --</option>';
                        
                        res.data.forEach((ex) => {
                            // Only make clickable if exercise has a post
                            const hasPost = ex.has_post && ex.post_url && ex.post_url !== '';
                            
                            if (hasPost) {
                                // Clickable exercise with post link
                                html += `<div class="wpt-exercise-card wpt-clickable-exercise" data-post-url="${ex.post_url}">
                                            <b>${ex.exercise_name}</b>
                                            <p>${ex.sets} sets × ${ex.reps} reps</p>
                                            <small>${ex.muscle_group}</small>
                                            <div class="wpt-exercise-link">🔗 Click to view exercise details</div>
                                        </div>`;
                            } else {
                                // Non-clickable exercise (no post)
                                html += `<div class="wpt-exercise-card wpt-non-clickable-exercise">
                                            <b>${ex.exercise_name}</b>
                                            <p>${ex.sets} sets × ${ex.reps} reps</p>
                                            <small>${ex.muscle_group}</small>
                                        </div>`;
                            }
                            
                            // Add to completion tracking dropdown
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
            e.preventDefault();
            e.stopPropagation();
            const postUrl = $(this).data('post-url');
            if (postUrl) {
                window.open(postUrl, '_blank');
            }
        });

        // =========================
        // NEW: Exercise Completion Tracking - FIXED VERSION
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
            
            console.log("Sending completion data:", {
                exerciseId: exerciseId,
                programId: programId,
                setsCompleted: setsCompleted,
                repsCompleted: repsCompleted
            });
            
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
                    console.log("Completion response:", res);
                    if (res.success) {
                        $("#wpt-completion-message").html('<div style="color: green; font-weight: bold;">✅ Workout tracked successfully! Your coach has been notified.</div>');
                        // Reset form
                        $("#wpt-sets-completed").val(0);
                        $("#wpt-reps-completed").val(0);
                        // Clear message after 5 seconds
                        setTimeout(function() {
                            $("#wpt-completion-message").html('');
                        }, 5000);
                    } else {
                        let errorMsg = res.data || 'Error tracking workout. Please try again.';
                        $("#wpt-completion-message").html('<div style="color: red;">❌ ' + errorMsg + '</div>');
                    }
                }
            ).fail(function(xhr, status, error) {
                console.error("AJAX error:", status, error);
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

        $(document).on("click", ".wpt-mg-card", function () {
            let group = $(this).data("group");
            showExerciseForm("#wpt-exercise-form", group, false);
            $("#wpt-muscle-group-cards").hide();
            $("#wpt-back-mg").show();
        });

        // =========================
        // Program View Add Exercise
        // =========================
        $("#pv-toggle-mg").on("click", function () {
            $("#pv-muscle-group-cards").toggle();
            loadMuscleGroups("#pv-muscle-group-cards", true);
        });

        $(document).on("click", ".pv-mg-card", function () {
            let group = $(this).data("group");
            showExerciseForm("#pv-exercise-form", group, true);
            $("#pv-muscle-group-cards").hide();
            $("#pv-back-btn").show();
        });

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
            let group = $(this).data("group"),
                isProgramView = $(this).data("pv") == 1,
                programId = isProgramView ? $("#wpt-program-view").data("id") : null,
                name = $("#ex-name").val(),
                sets = $("#ex-sets").val(),
                reps = $("#ex-reps").val();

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
                // Append temp in create flow
                let html = `<div class="wpt-exercise-card wpt-non-clickable-exercise">
                                <b>${name}</b>
                                <p>${sets} sets × ${reps} reps</p>
                                <small>${group}</small>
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
    </script>
    <?php
}

// ✅ Admin menu for exercise-post linking
function wpt_admin_menu() {
    add_options_page(
        'Workout Tracker Settings',
        'Workout Tracker',
        'manage_options',
        'wpt-settings',
        'wpt_settings_page'
    );
}
add_action('admin_menu', 'wpt_admin_menu');

// ✅ Settings page for manual exercise-post linking
function wpt_settings_page() {
    global $wpdb;
    
    if (isset($_POST['wpt_link_exercise']) && check_admin_referer('wpt_link_exercise')) {
        $exercise_id = intval($_POST['exercise_id']);
        $post_id = intval($_POST['post_id']);
        
        if ($exercise_id && $post_id) {
            if (wpt_link_exercise_to_post($exercise_id, $post_id)) {
                echo '<div class="notice notice-success"><p>Exercise successfully linked to post!</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>Failed to link exercise to post.</p></div>';
            }
        }
    }
    
    // Get all exercises without post links
    $exercises_table = $wpdb->prefix . 'program_exercises';
    $unlinked_exercises = $wpdb->get_results("
        SELECT * FROM $exercises_table 
        WHERE post_id IS NULL OR post_id = 0
        ORDER BY program_id, exercise_name
    ");
    
    // Get all published posts for linking
    $posts = get_posts(array(
        'post_type' => 'any',
        'post_status' => 'publish',
        'numberposts' => -1
    ));
    
    ?>
    <div class="wrap">
        <h1>Workout Tracker Settings</h1>
        
        <h2>Link Exercises to Posts</h2>
        <p>Manually link exercises to existing posts to make them clickable in the workout tracker.</p>
        
        <form method="post">
            <?php wp_nonce_field('wpt_link_exercise'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">Select Exercise</th>
                    <td>
                        <select name="exercise_id" required>
                            <option value="">-- Select Exercise --</option>
                            <?php foreach ($unlinked_exercises as $exercise): ?>
                                <option value="<?php echo $exercise->id; ?>">
                                    <?php echo esc_html($exercise->exercise_name); ?> 
                                    (Program ID: <?php echo $exercise->program_id; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Select Post</th>
                    <td>
                        <select name="post_id" required>
                            <option value="">-- Select Post --</option>
                            <?php foreach ($posts as $post): ?>
                                <option value="<?php echo $post->ID; ?>">
                                    <?php echo esc_html($post->post_title); ?> 
                                    (<?php echo get_post_type($post); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>
            <?php submit_button('Link Exercise to Post', 'primary', 'wpt_link_exercise'); ?>
        </form>
    </div>
    <?php
}
?>