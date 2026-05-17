<?php
/**
 * Plugin Name: SunnoFitness Pro (User + Coach merged)
 * Description: Unified SunnoFitness with Coach features — workout calendar, todo, history, graphs and coach client management + multi-client calendar with coach create/edit/delete capabilities (coach role = 'coach'). Integrated with Central Coach Notifications.
 * Version: 2.3
 * Author: Your Name
 * Text Domain: sunnofitness-pro
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SunnoFitness_Pro {

	/** DB table for coach-client relationships */
	private $coach_table;

	/** Constructor */
	public function __construct() {
		global $wpdb;
		$this->coach_table = $wpdb->prefix . 'coach_client_relationships';

		// Activation
		register_activation_hook( __FILE__, array( $this, 'on_activate' ) );

		// Init
		add_action( 'init', array( $this, 'init' ) );

		// Enqueue front-end assets when shortcodes present
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Shortcodes - user
		add_shortcode( 'sunnofitness_todo', array( $this, 'shortcode_todo' ) );
		add_shortcode( 'sunnofitness_history', array( $this, 'shortcode_history' ) );
		add_shortcode( 'sunnofitness_graph', array( $this, 'shortcode_graph' ) );
		add_shortcode( 'sunnofitness_calendar', array( $this, 'shortcode_calendar' ) );

		// Shortcodes - coach
		add_shortcode( 'coach_register_client', array( $this, 'shortcode_coach_register' ) );
		add_shortcode( 'coach_calendar_view', array( $this, 'shortcode_coach_calendar' ) );
		
		// NEW: Client registration shortcode
		add_shortcode( 'client_register_coach', array( $this, 'shortcode_client_register' ) );

		// AJAX - SunnoFitness user endpoints
		add_action( 'wp_ajax_sunnofitness_get_events', array( $this, 'ajax_get_events' ) );
		add_action( 'wp_ajax_nopriv_sunnofitness_get_events', array( $this, 'ajax_get_events' ) );

		add_action( 'wp_ajax_sunnofitness_add_event', array( $this, 'ajax_add_event' ) );
		add_action( 'wp_ajax_sunnofitness_delete_event', array( $this, 'ajax_delete_event' ) );

		add_action( 'wp_ajax_sunnofitness_get_muscles', array( $this, 'ajax_get_muscles' ) );
		add_action( 'wp_ajax_nopriv_sunnofitness_get_muscles', array( $this, 'ajax_get_muscles' ) );

		add_action( 'wp_ajax_sunnofitness_get_todays_exercises', array( $this, 'ajax_get_todays_exercises' ) );
		add_action( 'wp_ajax_sunnofitness_log_exercise', array( $this, 'ajax_log_exercise' ) );
		add_action( 'wp_ajax_sunnofitness_delete_exercise_log', array( $this, 'ajax_delete_exercise_log' ) );
		add_action( 'wp_ajax_sunnofitness_get_history', array( $this, 'ajax_get_history' ) );
		add_action( 'wp_ajax_sunnofitness_get_graph', array( $this, 'ajax_get_graph' ) );

		// AJAX - Coach endpoints (namespaced with cfm_)
		add_action( 'wp_ajax_cfm_register_client', array( $this, 'ajax_cfm_register_client' ) );
		add_action( 'wp_ajax_cfm_get_events', array( $this, 'ajax_cfm_get_events' ) );
		add_action( 'wp_ajax_cfm_add_event', array( $this, 'ajax_cfm_add_event' ) );
		add_action( 'wp_ajax_cfm_update_event', array( $this, 'ajax_cfm_update_event' ) );
		add_action( 'wp_ajax_cfm_delete_event', array( $this, 'ajax_cfm_delete_event' ) );
		
		// NEW: Client registration AJAX
		add_action( 'wp_ajax_cfm_register_coach', array( $this, 'ajax_cfm_register_coach' ) );
	}

	/**
	 * Activation: create coach table & (DO NOT create role 'coach' because site already has Coach)
	 */
	public function on_activate() {
		$this->create_coach_table();
		$this->update_exercise_table();
		$this->populate_exercises();
		// intentionally do not create a role named 'coach' — user already has it
	}

	/**
	 * Create coach-client relationship table
	 */
	private function create_coach_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$this->coach_table} (
			id mediumint(9) NOT NULL AUTO_INCREMENT,
			coach_id mediumint(9) NOT NULL,
			client_id mediumint(9) NOT NULL,
			status varchar(20) DEFAULT 'active',
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY unique_relationship (coach_id, client_id)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );

		if ( $wpdb->last_error ) {
			error_log( 'SunnoFitness Pro: create_coach_table DB error: ' . $wpdb->last_error );
		}
	}

	/**
	 * Update exercise table to include post_id
	 */
	private function update_exercise_table() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'program_exercises';
		
		// Check if post_id column exists
		$column_exists = $wpdb->get_var( "SHOW COLUMNS FROM {$table_name} LIKE 'post_id'" );
		
		if ( ! $column_exists ) {
			$wpdb->query( "ALTER TABLE {$table_name} ADD COLUMN post_id BIGINT(20) DEFAULT NULL" );
		}
	}

	/**
	 * Populate all exercises into the database
	 */
	private function populate_exercises() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'program_exercises';
		
		// Define all exercises with their muscle groups and default sets/reps
		$exercises = array(
			// Arms exercises
			array('Arms', 'Bicep Curl', 3, 12),
			array('Arms', 'Tricep Extension', 3, 12),
			array('Arms', 'Hammer Curl', 3, 12),
			
			// Back exercises
			array('Back', 'Pull Ups', 3, 10),
			array('Back', 'Barbell Row', 4, 8),
			array('Back', 'Lat Pulldown', 3, 12),
			
			// Chest exercises
			array('Chest', 'Incline Dumbbell Press', 4, 8),
			array('Chest', 'Push Ups', 3, 15),
			array('Chest', 'Bench Press', 4, 8),
			
			// Core exercises
			array('Core', 'Crunches', 3, 20),
			array('Core', 'Russian Twist', 3, 15),
			array('Core', 'Plank', 3, 60),
			
			// Legs exercises
			array('Legs', 'Leg Press', 4, 10),
			array('Legs', 'Lunges', 3, 12),
			array('Legs', 'Squat', 4, 8),
			
			// Shoulders exercises
			array('Shoulders', 'Overhead Press', 4, 8),
			array('Shoulders', 'Lateral Raise', 3, 12),
		);
		
		// Default program ID (you can modify this as needed)
		$default_program_id = 1;
		
		foreach ($exercises as $exercise) {
			list($muscle_group, $exercise_name, $sets, $reps) = $exercise;
			
			// Check if exercise already exists
			$exists = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE program_id = %d AND muscle_group = %s AND exercise_name = %s",
				$default_program_id, $muscle_group, $exercise_name
			));
			
			if (!$exists) {
				$wpdb->insert(
					$table_name,
					array(
						'program_id' => $default_program_id,
						'muscle_group' => $muscle_group,
						'exercise_name' => $exercise_name,
						'sets' => $sets,
						'reps' => $reps,
						'post_id' => NULL
					),
					array('%d', '%s', '%s', '%d', '%d', '%d')
				);
			}
		}
	}

	/**
	 * init hook
	 */
	public function init() {
		// Nothing for now
	}

	/**
	 * Enqueue combined assets (ALWAYS load - no conditions for FED compatibility)
	 */
	public function enqueue_assets() {
		// ✅ REMOVED ALL CONDITIONS - ALWAYS LOAD ASSETS
		
		// Chart.js (user) - Load with proper dependency
		wp_enqueue_script( 'sfp-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true );

		// FullCalendar
		wp_enqueue_style( 'sfp-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css', array(), '6.1.9' );
		wp_enqueue_script( 'sfp-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js', array( 'jquery' ), '6.1.9', true );

		// Inline combined CSS
		$css = $this->get_combined_css();
		wp_add_inline_style( 'sfp-fullcalendar', $css );

		// Inline combined JS - Load in footer after dependencies
		add_action( 'wp_footer', array( $this, 'output_inline_js' ), 20 );
	}

	// New method to output JS in footer
	public function output_inline_js() {
		$inline_js = $this->build_combined_inline_js();
		echo '<script type="text/javascript">' . $inline_js . '</script>';
	}

	/**
	 * Combined CSS for user + coach UI
	 */
	private function get_combined_css() {
		return "
		/* SunnoFitness UI */
		.sunnofitness-todo-card { border:1px solid #e0e0e0; padding:12px; margin:8px 0; border-radius:8px; background:#fafafa; display:flex; align-items:center; justify-content:space-between; gap:12px; }
		.sunnofitness-todo-card .left { flex:1; }
		.sunnofitness-todo-card.done { background:#e8ffe8; text-decoration:line-through; color:#666; }
		.sunnofitness-todo-muscle { font-size:12px; color:#666; margin-bottom:6px; display:block; }
		#exerciseCards { margin-top:12px; }
		#exerciseHistory { margin-top:12px; width:100%; border-collapse:collapse; }
		#exerciseHistory th, #exerciseHistory td { padding:8px; border:1px solid #ddd; text-align:left; }
		#sunnofitnessScheduleModal, #cfmScheduleModal { z-index:99999; }
		.sfn-adjust-btn { padding:2px 6px; margin:0 2px; border:1px solid #ccc; border-radius:4px; background:#fff; cursor:pointer; font-size:12px; }
		.sfn-adjust-btn:active { transform:translateY(1px); }

		/* Clickable exercise cards */
		.sunnofitness-todo-card .left a { color:#0073aa; text-decoration:none; transition:color 0.3s ease; }
		.sunnofitness-todo-card .left a:hover { color:#005a87; text-decoration:underline; }
		.sunnofitness-todo-card.done .left a { color:#666; text-decoration:line-through; }
		.sunnofitness-todo-card.done .left a:hover { color:#555; text-decoration:line-through underline; }

		/* Coach UI */
		/* FIXED: Coach Client Select - Dark Theme */
	.cfm-client-select {
		margin-bottom: 20px;
		padding: 15px;
		border: 1px solid #444 !important;
		border-radius: 5px;
		background: #1a1a1a !important;
		color: #fff !important;
	}
	.cfm-client-select label {
		font-weight: bold;
		margin-right: 10px;
		color: #fff !important;
	}
	.cfm-client-select select {
		padding: 8px;
		border: 1px solid #555 !important;
		border-radius: 4px;
		min-width: 200px;
		background: #333 !important;
		color: #fff !important;
	}
	.cfm-client-select option {
		background: #333 !important;
		color: #fff !important;
	}	.cfm-registration-form { max-width:500px; margin:20px 0; padding:20px; border:1px solid #ddd; border-radius:5px; background:#f9f9f9; }
		.cfm-registration-form input[type='email'] { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:4px; }
		.cfm-registration-form button { padding:10px 20px; background:#007cba; color:white; border:none; border-radius:4px; cursor:pointer; }
		.cfm-registration-form button:hover { background:#005a87; }
		.cfm-client-list { margin:20px 0; }
		.cfm-client-item { padding:12px; border-bottom:1px solid #eee; background:white; }
		.cfm-client-item:nth-child(odd) { background:#f5f5f5; }
		.cfm-event-mine { background:#3788d8 !important; border-color:#2563ac !important; }
		.cfm-event-client { background:#ff6b6b !important; border-color:#e05555 !important; }
		#cfm-calendar-container { margin-top:20px; }
		.fc-event { cursor:pointer; }
		
		/* NEW: Client Registration Styles */
		.cfm-coach-registration-form { max-width:500px; margin:20px 0; padding:20px; border:1px solid #ddd; border-radius:5px; background:#f9f9f9; }
		.cfm-coach-registration-form input[type='email'] { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:4px; }
		.cfm-coach-registration-form button { padding:10px 20px; background:#28a745; color:white; border:none; border-radius:4px; cursor:pointer; }
		.cfm-coach-registration-form button:hover { background:#218838; }
		.cfm-coach-list { margin:20px 0; }
		.cfm-coach-item { padding:12px; border-bottom:1px solid #eee; background:white; }
		.cfm-coach-item:nth-child(odd) { background:#f5f5f5; }

		/* NEW: FullCalendar Dark Style to fit concept image */
		.fc, .fc-scrollgrid, .fc-theme-standard {
			background-color: #000 !important;
			color: #fff !important;
			border-color: #333 !important;
		}
		.fc-daygrid-day, .fc-timegrid-cols, .fc-timegrid-slot, .fc-col-header-cell {
			background-color: #000 !important;
			border-color: #333 !important;
		}
		.fc-toolbar-title, .fc-col-header-cell-c, .fc-daygrid-day-number, .fc-day-other .fc-daygrid-day-number {
			color: #fff !important;
		}
		.fc-button {
			background-color: #333 !important;
			border-color: #555 !important;
			color: #fff !important;
		}
		.fc-button:hover {
			background-color: #555 !important;
			border-color: #777 !important;
		}
		.fc-event-main-frame {
			color: #fff !important; /* Ensure event text is visible */
		}

		/* FIXED: Coach Calendar Container - Remove white background */
		#cfm-calendar-wrapper {
			background: #000 !important;
			padding: 15px;
			border-radius: 8px;
		}
		#cfm-calendar-container {
			background: #000 !important;
		}

		/* Modal Dark Style */
		#sunnofitnessScheduleModal, #cfmScheduleModal {
			background:#1a1a1a !important;
			color:#fff !important;
			border:1px solid #444 !important;
			border-radius: 8px;
			box-shadow: 0 10px 30px rgba(0,0,0,0.5);
		}
		#sunnofitnessScheduleModal input, #sunnofitnessScheduleModal select,
		#cfmScheduleModal input, #cfmScheduleModal select {
			background:#333 !important;
			color:#fff !important;
			border:1px solid #555 !important;
			border-radius: 4px;
			padding: 8px;
		}
		#sunnofitnessScheduleModal label, #cfmScheduleModal label {
			color: #fff !important;
			font-weight: 600;
			margin-bottom: 5px;
			display: block;
		}
		
		/* Delete button style for modal */
		#sunnofitnessDeleteBtn, #cfmDeleteBtn {
			background: #f44336 !important; /* Red */
			border-color: #d32f2f !important;
			color: white !important;
			padding: 8px 16px;
			border-radius: 4px;
			cursor: pointer;
		}
		#sunnofitnessDeleteBtn:hover, #cfmDeleteBtn:hover {
			background: #d32f2f !important;
		}
		
		/* Save button style */
		#sunnofitnessScheduleForm button[type='submit'], 
		#cfmScheduleForm button[type='submit'] {
			background: #4CAF50 !important;
			color: white !important;
			padding: 8px 16px;
			border-radius: 4px;
			cursor: pointer;
			border: none;
		}
		#sunnofitnessScheduleForm button[type='submit']:hover, 
		#cfmScheduleForm button[type='submit']:hover {
			background: #45a049 !important;
		}
		
		/* Cancel button style */
		#sunnofitnessCancelBtn, #cfmCancelBtn {
			background: #666 !important;
			color: white !important;
			padding: 8px 16px;
			border-radius: 4px;
			cursor: pointer;
			border: none;
			margin-left: 8px;
		}
		#sunnofitnessCancelBtn:hover, #cfmCancelBtn:hover {
			background: #555 !important;
		}
		
		/* Modal overlay */
		.fc .fc-popover {
			background: #1a1a1a !important;
			color: #fff !important;
			border: 1px solid #444 !important;
		}

		/* FIXED: Additional calendar elements that might have white backgrounds */
		.fc-view-harness, .fc-view-harness-active {
			background: #000 !important;
		}
		.fc-daygrid-body, .fc-daygrid-day-frame {
			background: #000 !important;
		}
		.fc-scrollgrid-section-body td {
			background: #000 !important;
		}
		.fc-day-today {
			background-color: #333 !important;
		/* FIXED: Coach Client Select - Dark Theme */
	.cfm-client-select {
		margin-bottom: 20px;
		padding: 15px;
		border: 1px solid #444 !important;
		border-radius: 5px;
		background: #1a1a1a !important;
		color: #fff !important;
	}
	.cfm-client-select label {
		font-weight: bold;
		margin-right: 10px;
		color: #fff !important;
	}
	.cfm-client-select select {
		padding: 8px;
		border: 1px solid #555 !important;
		border-radius: 4px;
		min-width: 200px;
		background: #333 !important;
		color: #fff !important;
	}
	.cfm-client-select option {
		background: #333 !important;
		color: #fff !important;
	}	
		}
		";
	}

	/**
	 * Combined inline JS string (user + coach) with FED compatibility
	 */
	private function build_combined_inline_js() {
		$ajax = esc_url( admin_url( 'admin-ajax.php' ) );
		$nonce_delete_event = wp_create_nonce( 'sfp_delete_event' );
		$nonce_cfm_delete = wp_create_nonce( 'cfm_delete_event' );
		$nonce_cfm_add = wp_create_nonce( 'cfm_add_event' );
		$nonce_cfm_update = wp_create_nonce( 'cfm_update_event' );
		$nonce_cfm_register_coach = wp_create_nonce( 'cfm_register_coach_nonce' );

		$js = <<<JS
(function(){
    const ajaxUrl = '{$ajax}';

    /* ---------- USER: TODO / HISTORY / GRAPH / CALENDAR ---------- */

    // Helpers
    function safeJson(res){ try { return res.json(); } catch(e) { return Promise.resolve([]); } }

    // Track initialization state to prevent multiple calls
    var initializedFunctions = {
        todo: false,
        history: false,
        graph: false,
        userCalendar: false,
        coachCalendar: false,
        coachForm: false,
        clientForm: false
    };

    // --------- TODO (Today's workouts) ----------
    function loadTodo() {
        // Prevent multiple calls
        if (initializedFunctions.todo && document.querySelector('.sunnofitness-todo-card')) return;
        
        var container = document.getElementById('exerciseCards');
        if (!container) return;
        container.innerHTML = '<p>Loading today\\'s workouts...</p>';

        fetch(ajaxUrl + '?action=sunnofitness_get_todays_exercises')
        .then(r => r.json())
        .then(function(rows){
            container.innerHTML = '';
            if (!rows || rows.length === 0) {
                container.innerHTML = '<p>No workouts scheduled for today.</p>';
                initializedFunctions.todo = true;
                return;
            }

            // group by muscle_group
            var groups = {};
            rows.forEach(function(r){
                var mg = r.muscle_group || 'General';
                if (!groups[mg]) groups[mg] = [];
                groups[mg].push(r);
            });

            Object.keys(groups).forEach(function(mg){
                var header = document.createElement('h4');
                header.textContent = mg;
                container.appendChild(header);

                groups[mg].forEach(function(ex){
                    ex.sets = (typeof ex.sets === 'undefined' || ex.sets === null) ? 0 : parseInt(ex.sets, 10);
                    ex.reps = (typeof ex.reps === 'undefined' || ex.reps === null) ? 0 : parseInt(ex.reps, 10);

                    var card = document.createElement('div');
                    card.className = 'sunnofitness-todo-card';
                    if (ex.done) card.classList.add('done');

                    var left = document.createElement('div');
                    left.className = 'left';

                    var titleDiv = document.createElement('div');
                    titleDiv.style.fontWeight = '600';

                    // Make exercise name clickable if we have a post URL
                    if (ex.post_url) {
                        var titleLink = document.createElement('a');
                        titleLink.href = ex.post_url;
                        titleLink.textContent = ex.exercise_name || 'Exercise';
                        titleLink.style.textDecoration = 'none';
                        titleLink.style.color = 'inherit';
                        titleLink.style.cursor = 'pointer';
                        titleLink.target = '_blank';
                        titleDiv.appendChild(titleLink);
                    } else {
                        titleDiv.textContent = ex.exercise_name || 'Exercise';
                    }

                    var srSpan = document.createElement('span');
                    srSpan.className = 'sunnofitness-todo-muscle';
                    srSpan.textContent = 'Sets: ' + (ex.sets || 0) + ' × Reps: ' + (ex.reps || 0);

                    var adjustDiv = document.createElement('div');
                    adjustDiv.innerHTML = ''
                        + '<small>'
                        + 'Sets: <button class=\"sfn-adjust-btn\" data-type=\"sets\" data-dir=\"-\">-</button> '
                        + '<span class=\"sfn-val-sets\">' + (ex.sets || 0) + '</span> '
                        + '<button class=\"sfn-adjust-btn\" data-type=\"sets\" data-dir=\"+\">+</button> '
                        + '&nbsp; Reps: '
                        + '<button class=\"sfn-adjust-btn\" data-type=\"reps\" data-dir=\"-\">-</button> '
                        + '<span class=\"sfn-val-reps\">' + (ex.reps || 0) + '</span> '
                        + '<button class=\"sfn-adjust-btn\" data-type=\"reps\" data-dir=\"+\">+</button>'
                        + '</small>';

                    left.appendChild(titleDiv);
                    left.appendChild(srSpan);
                    left.appendChild(adjustDiv);

                    var right = document.createElement('div');
                    right.style.whiteSpace = 'nowrap';

                    var checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.dataset.exerciseId = ex.id;
                    checkbox.dataset.programId = ex.program_id || 0;
                    checkbox.dataset.muscle = ex.muscle_group || '';
                    if (ex.done) checkbox.checked = true;

                    var label = document.createElement('label');
                    label.style.marginLeft = '8px';
                    label.textContent = 'Done';

                    right.appendChild(checkbox);
                    right.appendChild(label);

                    card.appendChild(left);
                    card.appendChild(right);
                    container.appendChild(card);

                    // adjust handlers
                    adjustDiv.querySelectorAll('.sfn-adjust-btn').forEach(function(btn){
                        btn.addEventListener('click', function(e){
                            e.preventDefault();
                            var type = this.dataset.type;
                            var dir = this.dataset.dir;
                            if (type === 'sets') {
                                ex.sets = Math.max(0, (parseInt(ex.sets,10) || 0) + (dir === '+' ? 1 : -1));
                                adjustDiv.querySelector('.sfn-val-sets').textContent = ex.sets;
                            } else {
                                ex.reps = Math.max(0, (parseInt(ex.reps,10) || 0) + (dir === '+' ? 1 : -1));
                                adjustDiv.querySelector('.sfn-val-reps').textContent = ex.reps;
                            }
                            srSpan.textContent = 'Sets: ' + ex.sets + ' × Reps: ' + ex.reps;
                        });
                    });

                    // checkbox handler
                    checkbox.addEventListener('change', function(){
                        if (this.checked) {
                            var fd = new FormData();
                            fd.append('action','sunnofitness_log_exercise');
                            fd.append('program_id', this.dataset.programId || 0);
                            fd.append('muscle_group', this.dataset.muscle || '');
                            fd.append('exercise_id', this.dataset.exerciseId);
                            fd.append('sets', ex.sets || 0);
                            fd.append('reps', ex.reps || 0);
                            fd.append('notes', 'Completed via workout tracker');

                            fetch(ajaxUrl, { method: 'POST', body: fd })
                            .then(r => r.json())
                            .then(function(res){
                                if (res && res.success) {
                                    card.classList.add('done');
                                    loadHistory();
                                    loadGraph();
                                } else {
                                    alert('Error logging exercise');
                                    checkbox.checked = false;
                                }
                            }).catch(function(){
                                alert('Error logging exercise');
                                checkbox.checked = false;
                            });
                        } else {
                            var fd = new FormData();
                            fd.append('action','sunnofitness_delete_exercise_log');
                            fd.append('exercise_id', this.dataset.exerciseId);

                            fetch(ajaxUrl, { method: 'POST', body: fd })
                            .then(r => r.json())
                            .then(function(res){
                                if (res && res.success) {
                                    card.classList.remove('done');
                                    loadHistory();
                                    loadGraph();
                                } else {
                                    alert('Error removing log');
                                    checkbox.checked = true;
                                }
                            }).catch(function(){
                                alert('Error removing log');
                                checkbox.checked = true;
                            });
                        }
                    });
                });
            });
            initializedFunctions.todo = true;
        })
        .catch(function(){
            if (document.getElementById('exerciseCards')) document.getElementById('exerciseCards').innerHTML = '<p style=\"color:red;\">Error loading today\\'s workouts.</p>';
            initializedFunctions.todo = true;
        });
    }

    // --------- HISTORY ----------
    function loadHistory() {
        if (initializedFunctions.history && document.querySelector('#exerciseHistory tbody').children.length > 1) return;
        
        var t = document.querySelector('#exerciseHistory tbody');
        if (!t) return;
        t.innerHTML = '<tr><td colspan=\"4\">Loading...</td></tr>';

        fetch(ajaxUrl + '?action=sunnofitness_get_history')
        .then(r => r.json())
        .then(function(rows){
            t.innerHTML = '';
            if (!rows || rows.length === 0) {
                t.innerHTML = '<tr><td colspan=\"4\" style=\"text-align:center;\">No workout history found.</td></tr>';
                initializedFunctions.history = true;
                return;
            }
            rows.forEach(function(r){
                var tr = document.createElement('tr');
                tr.innerHTML = '<td>' + (r.completed_at || '') + '</td>' +
                               '<td>' + (r.exercise_name || '') + '</td>' +
                               '<td>' + (r.sets_done || '0') + ' x ' + (r.reps_done || '0') + '</td>' +
                               '<td>' + (r.notes || '') + '</td>';
                t.appendChild(tr);
            });
            initializedFunctions.history = true;
        }).catch(function(){
            if (t) t.innerHTML = '<tr><td colspan=\"4\" style=\"color:red; text-align:center;\">Error loading history.</td></tr>';
            initializedFunctions.history = true;
        });
    }

    // --------- GRAPH ----------
    var sfnChart = null;
    function loadGraph() {
        if (initializedFunctions.graph && sfnChart !== null) return;
        
        var ctx = document.getElementById('exerciseGraph');
        if (!ctx) return;

        // Wait for Chart.js to be available
        if (typeof Chart === 'undefined') {
            console.log('Chart.js not loaded yet, retrying in 500ms');
            setTimeout(loadGraph, 500);
            return;
        }

        fetch(ajaxUrl + '?action=sunnofitness_get_graph')
        .then(r => r.json())
        .then(function(rows){
            if (!rows || rows.length === 0) {
                if (sfnChart) { sfnChart.destroy(); sfnChart = null; }
                // Show message if no data
                ctx.innerHTML = '<p>No graph data available yet. Complete some workouts to see your progress!</p>';
                initializedFunctions.graph = true;
                return;
            }
            
            var labels = rows.map(r => r.exercise_name);
            var sets = rows.map(r => parseInt(r.total_sets) || 0);
            var reps = rows.map(r => parseInt(r.total_reps) || 0);

            if (sfnChart) sfnChart.destroy();
            
            sfnChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        { 
                            label: 'Sets', 
                            data: sets,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)'
                        },
                        { 
                            label: 'Reps', 
                            data: reps,
                            backgroundColor: 'rgba(255, 99, 132, 0.8)'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { 
                        y: { 
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        } 
                    }
                }
            });
            initializedFunctions.graph = true;
        })
        .catch(function(err){
            console.error('Error loading graph data:', err);
            var ctx = document.getElementById('exerciseGraph');
            if (ctx) {
                ctx.innerHTML = '<p style="color: red;">Error loading graph data. Please try refreshing the page.</p>';
            }
            initializedFunctions.graph = true;
        });
    }

    // --------- USER CALENDAR (sunnofitness_calendar) ----------
    function initUserCalendar() {
        if (initializedFunctions.userCalendar) return;
        
        var calendarEl = document.getElementById('calendar');
        if (!calendarEl || typeof FullCalendar === 'undefined') return;

        var modal = document.getElementById('sunnofitnessScheduleModal');
        var form = document.getElementById('sunnofitnessScheduleForm');
        var programSelect = document.getElementById('sunnofitness_program');
        var muscleSelect = document.getElementById('sunnofitness_muscle');
        var noteInput = document.getElementById('sunnofitness_note');
        var dateInput = document.getElementById('sunnofitness_schedule_date');
        var eventIdInput = document.getElementById('sunnofitness_event_id');
        var deleteBtn = document.getElementById('sunnofitnessDeleteBtn');
        var cancelBtn = document.getElementById('sunnofitnessCancelBtn');

        // Function to handle the actual deletion for the user's event
        function handleUserDelete(id) {
            if (!confirm('Are you sure you want to delete this scheduled workout?')) return;
            var fd = new FormData();
            fd.append('action','sunnofitness_delete_event');
            fd.append('event_id', id);
            fd.append('_wpnonce', '{$nonce_delete_event}');
            fetch(ajaxUrl, { method: 'POST', body: fd })
            .then(r=>r.json())
            .then(data=>{
                if (data && data.success) {
                    calendar.refetchEvents();
                    modal.style.display = 'none';
                    alert('Schedule deleted successfully.');
                } else {
                    alert('Error deleting schedule.');
                }
            })
            .catch(err=>{
                console.error('Delete error', err);
                alert('Error deleting schedule (network error).');
            });
        }

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            dateClick: function(info) {
                document.getElementById('sunnofitnessModalTitle').innerText = 'Schedule Workout';
                form.reset();
                eventIdInput.value = '';
                deleteBtn.style.display = 'none';
                dateInput.value = info.dateStr;
                muscleSelect.innerHTML = '<option value=\"\">-- Select Muscle Group --</option>';
                modal.style.display = 'block';
            },
            eventClick: function(info) {
                const props = info.event.extendedProps || {};
                document.getElementById('sunnofitnessModalTitle').innerText = 'Edit Workout';
                eventIdInput.value = props.id || info.event.id || '';
                if (props.program_id) programSelect.value = props.program_id;
                
                // Keep the muscle group in the select field
                muscleSelect.innerHTML = '<option value=\"'+ (props.muscle_group || '') +'\">' + (props.muscle_group || '-- Select Muscle Group --') + '</option>';
                noteInput.value = props.note || '';
                dateInput.value = info.event.startStr;
                deleteBtn.style.display = 'inline-block';
                modal.style.display = 'block';
            },
            events: ajaxUrl + '?action=sunnofitness_get_events'
        });
        calendar.render();

        cancelBtn.addEventListener('click', function(){ modal.style.display = 'none'; });
        deleteBtn.addEventListener('click', function() { handleUserDelete(eventIdInput.value); }); // Use new delete function

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var fd = new FormData(form);
            
            // If event_id exists, it's an update, otherwise it's an add/insert
            var action = eventIdInput.value ? 'sunnofitness_add_event' : 'sunnofitness_add_event'; // Same endpoint handles both
            fd.append('action', action);
            
            fetch(ajaxUrl, { method: 'POST', body: fd })
            .then(r=>r.json())
            .then(data=>{
                if (data && data.success) {
                    calendar.refetchEvents();
                    modal.style.display = 'none';
                    alert('Schedule saved successfully!');
                } else {
                    alert('Error saving schedule');
                }
            })
            .catch(err=>{
                console.error('Save error', err);
                alert('Error saving schedule');
            });
        });

        programSelect.addEventListener('change', function() {
            var programId = this.value;
            muscleSelect.innerHTML = '<option value=\"\">Loading...</option>';
            if (!programId) {
                muscleSelect.innerHTML = '<option value=\"\">-- Select Muscle Group --</option>';
                return;
            }
            fetch(ajaxUrl + '?action=sunnofitness_get_muscles&program_id=' + encodeURIComponent(programId))
            .then(r => r.json())
            .then(data => {
                muscleSelect.innerHTML = '<option value=\"\">-- Select Muscle Group --</option>';
                if (Array.isArray(data)) {
                    data.forEach(function(item) {
                        var mg = (typeof item === 'string') ? item : (item.muscle_group || item.group_name || '');
                        if (mg) {
                            var opt = document.createElement('option');
                            opt.value = mg;
                            opt.textContent = mg;
                            muscleSelect.appendChild(opt);
                        }
                    });
                } else {
                    muscleSelect.innerHTML = '<option value=\"\">No muscle groups</option>';
                }
            })
            .catch(err=>{
                console.error('Muscle load error', err);
                muscleSelect.innerHTML = '<option value=\"\">Error loading</option>';
            });
        });
        
        initializedFunctions.userCalendar = true;
    }

    /* ---------- COACH: register client & calendar (cfm_...) ---------- */

    function initCoachClientForm() {
        if (initializedFunctions.coachForm) return;
        
        jQuery(document).ready(function($){
            $('#cfm-register-client-form').on('submit', function(e){
                e.preventDefault();
                var email = $('#cfm_client_email').val();
                var nonce = $('#cfm_client_nonce').val();
                $('#cfm-registration-message').html('<p style=\"color:blue;\">Registering...</p>');
                $.post(ajaxUrl, {
                    action:'cfm_register_client',
                    client_email:email,
                    client_nonce:nonce
                }, function(res){
                    if(res.success){
                        $('#cfm-registration-message').html('<p style=\"color:green;\">'+res.data.message+'</p>');
                        $('#cfm-client-list-container').html(res.data.html);
                        $('#cfm_client_email').val('');
                    }else{
                        $('#cfm-registration-message').html('<p style=\"color:red;\">'+res.data+'</p>');
                    }
                }).fail(function(){ $('#cfm-registration-message').html('<p style=\"color:red;\">Network error</p>'); });
            });
        });
        initializedFunctions.coachForm = true;
    }

    /* ---------- NEW: CLIENT REGISTER COACH FORM ---------- */
    function initClientCoachForm() {
        if (initializedFunctions.clientForm) return;
        
        jQuery(document).ready(function($){
            $('#cfm-register-coach-form').on('submit', function(e){
                e.preventDefault();
                var email = $('#cfm_coach_email').val();
                var nonce = $('#cfm_coach_nonce').val();
                $('#cfm-coach-registration-message').html('<p style=\"color:blue;\">Registering...</p>');
                $.post(ajaxUrl, {
                    action:'cfm_register_coach',
                    coach_email:email,
                    coach_nonce:nonce
                }, function(res){
                    if(res.success){
                        $('#cfm-coach-registration-message').html('<p style=\"color:green;\">'+res.data.message+'</p>');
                        $('#cfm-coach-list-container').html(res.data.html);
                        $('#cfm_coach_email').val('');
                    }else{
                        $('#cfm-coach-registration-message').html('<p style=\"color:red;\">'+res.data+'</p>');
                    }
                }).fail(function(){ $('#cfm-coach-registration-message').html('<p style=\"color:red;\">Network error</p>'); });
            });
        });
        initializedFunctions.clientForm = true;
    }

    function initCoachCalendar() {
        if (initializedFunctions.coachCalendar) return;
        
        var calEl = document.getElementById('cfm-calendar-container');
        var clientFilter = document.getElementById('cfm-client-filter');
        if (!calEl || typeof FullCalendar === 'undefined') return;

        // elements for the coach modal
        var coachModal = document.getElementById('cfmScheduleModal');
        if (!coachModal) {
            console.warn('Coach modal not found in DOM');
        }
        var coachForm = document.getElementById('cfmScheduleForm');
        var coachClientSelect = document.getElementById('cfm_schedule_client');
        var coachProgramSelect = document.getElementById('cfm_schedule_program');
        var coachMuscleSelect = document.getElementById('cfm_schedule_muscle');
        var coachNoteInput = document.getElementById('cfm_schedule_note');
        var coachDateInput = document.getElementById('cfm_schedule_date');
        var coachEventIdInput = document.getElementById('cfm_schedule_event_id');
        var coachDeleteBtn = document.getElementById('cfmDeleteBtn');
        var coachCancelBtn = document.getElementById('cfmCancelBtn');

        // Function to handle the actual deletion for the coach's event
        function handleCoachDelete(id) {
            if (!confirm('Are you sure you want to delete this scheduled workout?')) return;
            var fd = new FormData();
            fd.append('action','cfm_delete_event');
            fd.append('event_id', id);
            fd.append('_wpnonce','{$nonce_cfm_delete}');
            fetch(ajaxUrl, { method:'POST', body: fd })
            .then(r => r.json())
            .then(function(d){ 
                if (d && d.success) { 
                    calendar.refetchEvents(); 
                    coachModal.style.display = 'none'; 
                    alert('Schedule deleted successfully.');
                } else {
                    alert('Delete failed: ' + (d.data || 'You do not have permission to delete this event.')); 
                }
            })
            .catch(function(){ alert('Error deleting (network error)'); });
        }

        var calendar = new FullCalendar.Calendar(calEl, {
            initialView: 'dayGridMonth',
            headerToolbar: { left:'prev,next today', center:'title', right:'dayGridMonth,timeGridWeek,timeGridDay' },
            events: function(fetchInfo, success, failure) {
                var cid = clientFilter ? encodeURIComponent(clientFilter.value) : 'all';
                fetch(ajaxUrl + '?action=cfm_get_events&client_id=' + cid)
                .then(r => r.json())
                .then(function(data){ success(data); })
                .catch(function(err){ failure(err); });
            },
            dateClick: function(info) {
                if (!coachModal) return;
                coachForm.reset();
                document.getElementById('cfmModalTitle').innerText = 'Schedule For Client';
                coachEventIdInput.value = '';
                coachDeleteBtn.style.display = 'none';
                coachDateInput.value = info.dateStr;
                
                // Set default client selection
                if (clientFilter && clientFilter.value && clientFilter.value !== 'all') {
                    coachClientSelect.value = clientFilter.value;
                } else {
                    coachClientSelect.value = 'my_events';
                }
                
                coachProgramSelect.value = '';
                coachMuscleSelect.innerHTML = '<option value=\"\">-- Select Muscle Group --</option>';
                coachModal.style.display = 'block';
            },
            eventClick: function(info) {
                var p = info.event.extendedProps || {};
                
                // Always show the modal for all events, but only enable delete for coach's clients' events
                if (!coachModal) return;
                coachForm.reset();
                document.getElementById('cfmModalTitle').innerText = 'Schedule Details';
                coachEventIdInput.value = p.schedule_id || '';
                
                // Show delete button for ALL events (coach can delete any schedule for their clients)
                coachDeleteBtn.style.display = 'inline-block';
                coachDateInput.value = info.event.startStr;
                
                var uid = p.user_id || '';
                if (coachClientSelect.querySelector('option[value=\"'+uid+'\"]')) {
                     coachClientSelect.value = uid;
                } else if (uid === p.coach_current_user_id && coachClientSelect.querySelector('option[value=\"my_events\"]')) {
                    coachClientSelect.value = 'my_events';
                }

                if (p.program_id) {
                    coachProgramSelect.value = p.program_id;
                    var ev = new Event('change');
                    coachProgramSelect.dispatchEvent(ev);
                    // Delay muscle group population to ensure it loads after program change
                    setTimeout(function(){
                        if (p.muscle_group && coachMuscleSelect.querySelector('option[value=\"'+p.muscle_group+'\"]')) {
                            coachMuscleSelect.value = p.muscle_group;
                        }
                    }, 250);
                }
                coachNoteInput.value = p.note || '';
                
                // Make form read-only for client-created events that coach didn't create
                if (!p.created_by_coach && p.user_id !== p.coach_current_user_id) {
                    coachForm.querySelectorAll('input, select').forEach(function(el) {
                        el.disabled = true;
                    });
                    coachDeleteBtn.disabled = false; // But still allow delete
                    document.getElementById('cfmModalTitle').innerText = 'View Schedule (Read Only)';
                } else {
                    coachForm.querySelectorAll('input, select').forEach(function(el) {
                        el.disabled = false;
                    });
                }
                
                coachModal.style.display = 'block';
                info.jsEvent.preventDefault();
            },
            eventDidMount: function(info) {
                if (info.event.extendedProps && info.event.extendedProps.created_by_coach) {
                    info.el.classList.add('cfm-event-mine');
                } else {
                    info.el.classList.add('cfm-event-client');
                }
            }
        });
        calendar.render();

        if (clientFilter) clientFilter.addEventListener('change', function(){ calendar.refetchEvents(); });

        if (coachForm) {
            coachForm.addEventListener('submit', function(e){
                e.preventDefault();
                var formData = new FormData(coachForm);
                var eventId = coachEventIdInput.value || '';
                
                if (eventId) {
                    formData.append('action','cfm_update_event');
                    formData.append('_wpnonce','{$nonce_cfm_update}');
                } else {
                    formData.append('action','cfm_add_event');
                    formData.append('_wpnonce','{$nonce_cfm_add}');
                }
                
                fetch(ajaxUrl, { method:'POST', body: formData })
                .then(r => r.json())
                .then(function(res){
                    if (res && res.success) {
                        calendar.refetchEvents();
                        coachModal.style.display = 'none';
                        alert('Schedule saved successfully!');
                    } else {
                        alert('Error saving schedule: ' + (res.data || res.message || 'Unknown'));
                    }
                }).catch(function(err){
                    console.error('Coach save error', err);
                    alert('Error saving schedule (network error)');
                });
            });
        }

        if (coachCancelBtn) coachCancelBtn.addEventListener('click', function(){ if (coachModal) coachModal.style.display = 'none'; });
        if (coachDeleteBtn) coachDeleteBtn.addEventListener('click', function(){ handleCoachDelete(coachEventIdInput.value); }); // Use new delete function

        if (coachProgramSelect) {
            coachProgramSelect.addEventListener('change', function(){
                var pid = this.value;
                coachMuscleSelect.innerHTML = '<option>Loading...</option>';
                if (!pid) {
                    coachMuscleSelect.innerHTML = '<option value=\"\">-- Select Muscle Group --</option>';
                    return;
                }
                fetch(ajaxUrl + '?action=sunnofitness_get_muscles&program_id=' + encodeURIComponent(pid))
                .then(r => r.json())
                .then(function(rows){
                    coachMuscleSelect.innerHTML = '<option value=\"\">-- Select Muscle Group --</option>';
                    if (Array.isArray(rows)) {
                        rows.forEach(function(it){
                            var mg = it.muscle_group || '';
                            if (mg) {
                                var o = document.createElement('option');
                                o.value = mg; o.textContent = mg;
                                coachMuscleSelect.appendChild(o);
                            }
                        });
                    }
                }).catch(function(){ coachMuscleSelect.innerHTML = '<option value=\"\">Error</option>'; });
            });
        }
        
        initializedFunctions.coachCalendar = true;
    }

    /* ---------- FED COMPATIBILITY: Smart initialization ---------- */
    
    function checkAndInitFunctions() {
        // Check and init Todo
        if (!initializedFunctions.todo && typeof loadTodo === 'function' && document.getElementById('exerciseCards')) {
            loadTodo();
        }
        
        // Check and init History
        if (!initializedFunctions.history && typeof loadHistory === 'function' && document.querySelector('#exerciseHistory tbody')) {
            loadHistory();
        }
        
        // Check and init Graph
        if (!initializedFunctions.graph && typeof loadGraph === 'function' && document.getElementById('exerciseGraph')) {
            loadGraph();
        }
        
        // Check and init User Calendar
        if (!initializedFunctions.userCalendar && typeof initUserCalendar === 'function' && document.getElementById('calendar')) {
            initUserCalendar();
        }
        
        // Check and init Coach Calendar
        if (!initializedFunctions.coachCalendar && typeof initCoachCalendar === 'function' && document.getElementById('cfm-calendar-container')) {
            initCoachCalendar();
        }
        
        // Check and init Coach Form
        if (!initializedFunctions.coachForm && typeof initCoachClientForm === 'function' && document.getElementById('cfm-register-client-form')) {
            initCoachClientForm();
        }
        
        // NEW: Check and init Client Form
        if (!initializedFunctions.clientForm && typeof initClientCoachForm === 'function' && document.getElementById('cfm-register-coach-form')) {
            initClientCoachForm();
        }
    }

    /* ---------- INIT on DOM ready ---------- */
    document.addEventListener('DOMContentLoaded', function(){
        // Initial load with delay for FED
        setTimeout(checkAndInitFunctions, 100);
        
        // Monitor for dynamic content loading (FED compatibility)
        var observer = new MutationObserver(function(mutations) {
            var shouldReinit = false;
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length > 0) {
                    shouldReinit = true;
                }
            });
            if (shouldReinit) {
                setTimeout(checkAndInitFunctions, 300);
            }
        });
        
        // Start observing
        if (document.body) {
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    });

    // expose refresh hooks
    window.sunnofitnessPro = {
        todo: loadTodo,
        history: loadHistory,
        graph: loadGraph,
        calendar: initUserCalendar,
        coachCalendar: initCoachCalendar,
        reinit: checkAndInitFunctions
    };

})();
JS;

		return $js;
	}

	/* ---------------------------
	 * SHORTCODES: markup output
	 * --------------------------- */

	// User TODO shortcode
	public function shortcode_todo() {
		ob_start(); ?>
		<div id="sunnofitnessTodoPanel">
			<h3>Today's Workouts</h3>
			<div id="exerciseCards"></div>
		</div>
		<?php
		return ob_get_clean();
	}

	// User HISTORY shortcode
	public function shortcode_history() {
		ob_start(); ?>
		<div id="sunnofitnessHistoryPanel">
			<h3>Workout History</h3>
			<table id="exerciseHistory">
				<thead>
					<tr>
						<th>Date</th>
						<th>Exercise</th>
						<th>Sets x Reps</th>
						<th>Notes</th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}

	// User GRAPH shortcode
	public function shortcode_graph() {
		ob_start(); ?>
		<div id="sunnofitnessGraphPanel" style="width:100%; max-width:100%; overflow-x:auto;">
			<h3>Progress Graph</h3>
			<div id="graphContainer" style="position:relative; height:300px; width:100%;">
				<canvas id="exerciseGraph"></canvas>
				<div id="graphMessage" style="position:absolute; top:50%; left:50%;
					 transform:translate(-50%,-50%); color:#666; display:none; text-align:center; max-width:90%;">
					No graph data available yet. Complete some workouts to see your progress!
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	// User CALENDAR shortcode
	public function shortcode_calendar() {
		global $wpdb;
		ob_start();
		$programs_table = $wpdb->prefix . 'training_programs';
		$programs = $wpdb->get_results( "SELECT id, name FROM {$programs_table}" );
		?>
		<div id="calendar"></div>

		<!-- Modal -->
		<div id="sunnofitnessScheduleModal" style="display:none; position:fixed; top:8%; left:50%; transform:translateX(-50%); background:#fff; padding:18px; border:1px solid #ccc; z-index:99999; max-width:480px; width:92%; box-shadow:0 8px 24px rgba(0,0,0,0.15); border-radius:8px;">
			<h3 id="sunnofitnessModalTitle">Schedule Workout</h3>
			<form id="sunnofitnessScheduleForm" style="display:block;">
				<label for="sunnofitness_program">Program:</label><br>
				<select id="sunnofitness_program" name="program_id" required style="width:100%; padding:6px;">
					<option value="">-- Select Program --</option>
					<?php foreach ( $programs as $p ) : ?>
						<option value="<?php echo intval( $p->id ); ?>"><?php echo esc_html( $p->name ); ?></option>
					<?php endforeach; ?>
				</select><br><br>

				<label for="sunnofitness_muscle">Muscle Group:</label><br>
				<select id="sunnofitness_muscle" name="muscle_group" required style="width:100%; padding:6px;">
					<option value="">-- Select Muscle Group --</option>
				</select><br><br>

				<label for="sunnofitness_note">Note:</label><br>
				<input id="sunnofitness_note" name="note" type="text" style="width:100%; padding:6px;" placeholder="Optional note (e.g. Legs day)"><br><br>

				<input type="hidden" id="sunnofitness_schedule_date" name="schedule_date">
				<input type="hidden" id="sunnofitness_event_id" name="event_id" value="">

				<button type="submit" style="padding:8px 12px; background:#0073aa; color:#fff; border:none; border-radius:6px;">Save</button>
				<button type="button" id="sunnofitnessDeleteBtn" style="padding:8px 12px; background:#d9534f; color:#fff; border:none; border-radius:6px; display:none; margin-left:8px;">Delete</button>
				<button type="button" id="sunnofitnessCancelBtn" style="padding:8px 12px; margin-left:8px;">Cancel</button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	// Coach: register client shortcode
	public function shortcode_coach_register() {
		if ( ! is_user_logged_in() ) {
			return '<p>Please log in to access coach features.</p>';
		}
		$uid = get_current_user_id();
		if ( ! $this->is_user_coach( $uid ) ) {
			return '<p>Coach features are only available for Coach role users. Please contact an administrator to get coach privileges.</p>';
		}

		ob_start();
		?>
		<div id="cfm-panel">
			<h3>Client Management</h3>
			<div class="cfm-registration-form">
				<h4>Register New Client</h4>
				<form id="cfm-register-client-form">
					<?php wp_nonce_field( 'cfm_register_client_nonce', 'cfm_client_nonce' ); ?>
					<label for="cfm_client_email">Client Email Address:</label>
					<input type="email" id="cfm_client_email" name="client_email" required placeholder="Enter client's registered email">
					<button type="submit">Register Client</button>
				</form>
				<div id="cfm-registration-message" style="margin-top:10px;"></div>
			</div>
			<div class="cfm-client-list">
				<h4>My Clients</h4>
				<div id="cfm-client-list-container"><?php echo $this->get_coach_clients_list( $uid ); ?></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	// NEW: Client register coach shortcode
	public function shortcode_client_register() {
		if ( ! is_user_logged_in() ) {
			return '<p>Please log in to register with a coach.</p>';
		}
		$uid = get_current_user_id();
		
		// Check if user is already a coach (coaches shouldn't register with other coaches)
		if ( $this->is_user_coach( $uid ) ) {
			return '<p>Coaches cannot register with other coaches. Use the coach panel to manage your clients.</p>';
		}

		ob_start();
		?>
		<div id="cfm-client-panel">
			<h3>Coach Registration</h3>
			<div class="cfm-coach-registration-form">
				<h4>Register with a Coach</h4>
				<form id="cfm-register-coach-form">
					<?php wp_nonce_field( 'cfm_register_coach_nonce', 'cfm_coach_nonce' ); ?>
					<label for="cfm_coach_email">Coach Email Address:</label>
					<input type="email" id="cfm_coach_email" name="coach_email" required placeholder="Enter coach's registered email">
					<button type="submit">Register with Coach</button>
				</form>
				<div id="cfm-coach-registration-message" style="margin-top:10px;"></div>
			</div>
			<div class="cfm-coach-list">
				<h4>My Coaches</h4>
				<div id="cfm-coach-list-container"><?php echo $this->get_client_coaches_list( $uid ); ?></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	// Coach: calendar shortcode
	public function shortcode_coach_calendar() {
		if ( ! is_user_logged_in() ) {
			return '<p>Please log in to access coach features.</p>';
		}
		$uid = get_current_user_id();
		if ( ! $this->is_user_coach( $uid ) ) {
			return '<p>Coach calendar is only available for Coach role users. Please contact an administrator to get coach privileges.</p>';
		}

		$clients = $this->get_coach_clients( $uid );
		global $wpdb;
		$programs_table = $wpdb->prefix . 'training_programs';
		$programs = $wpdb->get_results( "SELECT id, name FROM {$programs_table}" );

		// Build a client select list: include "All", "My Events" and client user IDs
		ob_start();
		?>
		<div id="cfm-calendar-wrapper">
			<h3>Coach Calendar View</h3>
			<div class="cfm-client-select">
				<label for="cfm-client-filter">View Schedule for:</label>
				<select id="cfm-client-filter">
					<option value="all">All Clients</option>
					<option value="my_events">My Events Only</option>
					<?php if ( ! empty( $clients ) ) : ?>
						<?php foreach ( $clients as $client ) : ?>
							<option value="<?php echo esc_attr( $client->ID ); ?>"><?php echo esc_html( $client->display_name . ' (' . $client->user_email . ')' ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</div>
			<div id="cfm-calendar-container"></div>
		</div>

		<!-- Coach modal: used for add & edit by coach -->
		<div id="cfmScheduleModal" style="display:none; position:fixed; top:6%; left:50%; transform:translateX(-50%); background:#fff; padding:18px; border:1px solid #ccc; z-index:100000; max-width:520px; width:94%; box-shadow:0 8px 26px rgba(0,0,0,0.18); border-radius:10px;">
			<h3 id="cfmModalTitle">Schedule For Client</h3>
			<form id="cfmScheduleForm">
				<label for="cfm_schedule_client">Client:</label><br>
				<select id="cfm_schedule_client" name="client_id" required style="width:100%; padding:6px;">
					<option value="my_events">My Events</option>
					<?php if ( ! empty( $clients ) ) : foreach ( $clients as $c ) : ?>
						<option value="<?php echo esc_attr( $c->ID ); ?>"><?php echo esc_html( $c->display_name . ' (' . $c->user_email . ')' ); ?></option>
					<?php endforeach; endif; ?>
				</select><br><br>

				<label for="cfm_schedule_program">Program:</label><br>
				<select id="cfm_schedule_program" name="program_id" required style="width:100%; padding:6px;">
					<option value="">-- Select Program --</option>
					<?php foreach ( $programs as $p ) : ?>
						<option value="<?php echo intval( $p->id ); ?>"><?php echo esc_html( $p->name ); ?></option>
					<?php endforeach; ?>
				</select><br><br>

				<label for="cfm_schedule_muscle">Muscle Group:</label><br>
				<select id="cfm_schedule_muscle" name="muscle_group" required style="width:100%; padding:6px;">
					<option value="">-- Select Muscle Group --</option>
				</select><br><br>

				<label for="cfm_schedule_note">Note:</label><br>
				<input id="cfm_schedule_note" name="note" type="text" style="width:100%; padding:6px;" placeholder="Optional note (e.g. PT session)"><br><br>

				<input type="hidden" id="cfm_schedule_date" name="schedule_date">
				<input type="hidden" id="cfm_schedule_event_id" name="event_id" value="">
				<button type="submit" style="padding:8px 12px; background:#0073aa; color:#fff; border:none; border-radius:6px;">Save</button>
				<button type="button" id="cfmDeleteBtn" style="padding:8px 12px; background:#d9534f; color:#fff; border:none; border-radius:6px; display:none; margin-left:8px;">Delete</button>
				<button type="button" id="cfmCancelBtn" style="padding:8px 12px; margin-left:8px;">Cancel</button>
			</form>
		</div>

		<?php
		return ob_get_clean();
	}

	/* ---------------------------
	 * Helper methods
	 * --------------------------- */

	private function is_user_coach( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}
		// Use role 'coach' explicitly (site already has this role)
		return in_array( 'coach', (array) $user->roles ) || user_can( $user_id, 'manage_options' );
	}

	private function get_coach_clients_list( $coach_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT r.*,u.user_email,u.display_name FROM {$this->coach_table} r LEFT JOIN {$wpdb->users} u ON r.client_id=u.ID WHERE r.coach_id=%d AND r.status='active' ORDER BY r.created_at DESC", $coach_id ) );
		if ( ! $rows ) {
			return '<p>No clients registered yet.</p>';
		}
		$out = '<div class="cfm-clients">';
		foreach ( $rows as $c ) {
			$out .= '<div class="cfm-client-item"><strong>' . esc_html( $c->display_name ) . '</strong> (' . esc_html( $c->user_email ) . ')<br><small>Registered: ' . esc_html( date( 'M j, Y', strtotime( $c->created_at ) ) ) . '</small></div>';
		}
		$out .= '</div>';
		return $out;
	}

	// NEW: Get coaches for a client
	private function get_client_coaches_list( $client_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT r.*,u.user_email,u.display_name FROM {$this->coach_table} r LEFT JOIN {$wpdb->users} u ON r.coach_id=u.ID WHERE r.client_id=%d AND r.status='active' ORDER BY r.created_at DESC", $client_id ) );
		if ( ! $rows ) {
			return '<p>No coaches registered yet.</p>';
		}
		$out = '<div class="cfm-coaches">';
		foreach ( $rows as $c ) {
			$out .= '<div class="cfm-coach-item"><strong>' . esc_html( $c->display_name ) . '</strong> (' . esc_html( $c->user_email ) . ')<br><small>Registered: ' . esc_html( date( 'M j, Y', strtotime( $c->created_at ) ) ) . '</small></div>';
		}
		$out .= '</div>';
		return $out;
	}

	private function get_coach_clients( $coach_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT u.ID,u.user_email,u.display_name FROM {$this->coach_table} r LEFT JOIN {$wpdb->users} u ON r.client_id=u.ID WHERE r.coach_id=%d AND r.status='active' ORDER BY u.display_name ASC", $coach_id ) );
	}

	/* ---------------------------
	 * AJAX Handlers - SunnoFitness (existing)
	 * --------------------------- */

	// get events for the logged-in user
	public function ajax_get_events() {
		global $wpdb;
		$user_id = get_current_user_id();
		$table_schedules = $wpdb->prefix . 'user_schedules';
		$table_programs = $wpdb->prefix . 'training_programs';

		if ( $user_id <= 0 ) {
			wp_send_json( array() );
		}

		$sql = $wpdb->prepare(
			"SELECT s.id, s.schedule_date, s.muscle_group, s.note, s.program_id, p.name AS program
			 FROM {$table_schedules} s
			 LEFT JOIN {$table_programs} p ON s.program_id = p.id
			 WHERE s.user_id = %d",
			$user_id
		);

		$rows = $wpdb->get_results( $sql );
		$events = array();
		if ( $rows ) {
			foreach ( $rows as $r ) {
				$title = $r->muscle_group . ' (' . ( $r->program ?: 'Program' ) . ')';
				if ( ! empty( $r->note ) ) {
					$title .= ' - ' . $r->note;
				}
				$events[] = array(
					'id'           => $r->id,
					'title'        => $title,
					'start'        => date( 'Y-m-d', strtotime( $r->schedule_date ) ),
					'program_id'   => $r->program_id,
					'muscle_group' => $r->muscle_group,
					'note'         => $r->note,
				);
			}
		}

		wp_send_json( $events );
	}

	// add/update event for logged-in user
	public function ajax_add_event() {
		global $wpdb;
		$user_id = get_current_user_id();
		$table_schedules = $wpdb->prefix . 'user_schedules';

		if ( $user_id <= 0 ) {
			wp_send_json( array( 'success' => false, 'message' => 'Not logged in' ) );
		}

		$event_id = isset( $_POST['event_id'] ) ? intval( $_POST['event_id'] ) : 0;
		$program_id = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
		$muscle = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
		$note = isset( $_POST['note'] ) ? sanitize_text_field( $_POST['note'] ) : '';
		$schedule_date = isset( $_POST['schedule_date'] ) ? sanitize_text_field( $_POST['schedule_date'] ) : '';

		if ( $event_id > 0 ) {
			$updated = $wpdb->update(
				$table_schedules,
				array(
					'program_id'   => $program_id,
					'muscle_group' => $muscle,
					'note'         => $note,
					'schedule_date'=> $schedule_date,
				),
				array( 'id' => $event_id, 'user_id' => $user_id ),
				array( '%d', '%s', '%s', '%s' ),
				array( '%d', '%d' )
			);
			$ok = ( $updated !== false );
		} else {
			$inserted = $wpdb->insert(
				$table_schedules,
				array(
					'user_id'      => $user_id,
					'program_id'   => $program_id,
					'muscle_group' => $muscle,
					'note'         => $note,
					'schedule_date'=> $schedule_date,
				),
				array( '%d', '%d', '%s', '%s', '%s' )
			);
			$ok = ( $inserted !== false );
		}

		// Send notification to coach
		if ($ok && function_exists('cn_add_notification')) {
			$user = get_userdata($user_id);
			$coach_id = cn_get_client_coach($user_id);
			
			if ($coach_id) {
				cn_add_notification(
					$user_id,
					'SunnoFitness Pro',
					'workout_scheduled',
					'Workout Scheduled',
					'Client ' . $user->display_name . ' scheduled a ' . $muscle . ' workout for ' . $schedule_date,
					array(
						'client_id' => $user_id,
						'client_name' => $user->display_name,
						'muscle_group' => $muscle,
						'schedule_date' => $schedule_date,
						'program_id' => $program_id,
						'note' => $note
					),
					'low'
				);
			}
		}

		wp_send_json( array( 'success' => (bool) $ok ) );
	}

	// delete user event
	public function ajax_delete_event() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'sfp_delete_event' ) ) {
			wp_send_json( array( 'success' => false, 'message' => 'Security check failed' ) );
		}
		global $wpdb;
		$user_id = get_current_user_id();
		$table_schedules = $wpdb->prefix . 'user_schedules';

		if ( $user_id <= 0 ) {
			wp_send_json( array( 'success' => false, 'message' => 'Not logged in' ) );
		}

		$event_id = isset( $_POST['event_id'] ) ? intval( $_POST['event_id'] ) : 0;
		if ( $event_id <= 0 ) {
			wp_send_json( array( 'success' => false ) );
		}

		// Get event details before deletion for notification
		$event = $wpdb->get_row($wpdb->prepare(
			"SELECT * FROM {$table_schedules} WHERE id = %d AND user_id = %d",
			$event_id, $user_id
		));

		$deleted = $wpdb->delete( $table_schedules, array( 'id' => $event_id, 'user_id' => $user_id ), array( '%d', '%d' ) );

		// Send notification to coach
		if ($deleted && $event && function_exists('cn_add_notification')) {
			$user = get_userdata($user_id);
			$coach_id = cn_get_client_coach($user_id);
			
			if ($coach_id) {
				cn_add_notification(
					$user_id,
					'SunnoFitness Pro',
					'workout_cancelled',
					'Workout Cancelled',
					'Client ' . $user->display_name . ' cancelled a ' . $event->muscle_group . ' workout scheduled for ' . $event->schedule_date,
					array(
						'client_id' => $user_id,
						'client_name' => $user->display_name,
						'muscle_group' => $event->muscle_group,
						'schedule_date' => $event->schedule_date,
						'program_id' => $event->program_id
					),
					'low'
				);
			}
		}

		wp_send_json( array( 'success' => ( $deleted !== false && $deleted > 0 ) ) );
	}

	// get muscle groups for a program
	public function ajax_get_muscles() {
		global $wpdb;
		$program_id = isset( $_GET['program_id'] ) ? intval( $_GET['program_id'] ) : 0;
		if ( $program_id <= 0 ) {
			wp_send_json( array() );
		}

		$table = $wpdb->prefix . 'program_exercises';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT muscle_group FROM {$table} WHERE program_id = %d ORDER BY muscle_group ASC", $program_id ) );

		$muscles = array();
		if ( $rows ) {
			foreach ( $rows as $r ) {
				$muscles[] = array( 'muscle_group' => $r->muscle_group );
			}
		}
		wp_send_json( $muscles );
	}

	// today's exercises (based on schedule) - UPDATED VERSION
	public function ajax_get_todays_exercises() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json( array() );

		$today = date( 'Y-m-d' );
		$schedules_table = $wpdb->prefix . 'user_schedules';
		$exercises_table = $wpdb->prefix . 'program_exercises';
		$history_table = $wpdb->prefix . 'exercise_history';

		$schedules = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT program_id, muscle_group FROM {$schedules_table} WHERE user_id = %d AND schedule_date = %s",
				$user_id, $today
			)
		);

		if ( ! $schedules ) {
			wp_send_json( array() );
		}

		$output = array();
		foreach ( $schedules as $s ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, exercise_name, sets, reps, muscle_group, post_id FROM {$exercises_table} WHERE program_id = %d AND muscle_group = %s",
					$s->program_id, $s->muscle_group
				)
			);
			if ( $rows ) {
				foreach ( $rows as $r ) {
					$exists = $wpdb->get_var( $wpdb->prepare(
						"SELECT COUNT(1) FROM {$history_table} WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
						$user_id, $r->id, $today
					) );
					$r->done = ( $exists && intval( $exists ) > 0 ) ? true : false;
					
					// Get post URL if post_id exists
					if ( $r->post_id && get_post_status( $r->post_id ) ) {
						$r->post_url = get_permalink( $r->post_id );
					} else {
						$r->post_url = '';
					}
					
					$output[] = $r;
				}
			}
		}

		wp_send_json( $output );
	}

	// log exercise (insert or update)
	public function ajax_log_exercise() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$exercise_id = isset( $_POST['exercise_id'] ) ? intval( $_POST['exercise_id'] ) : 0;
		$program_id  = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
		$muscle      = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
		$sets_done   = isset( $_POST['sets'] ) ? intval( $_POST['sets'] ) : 0;
		$reps_done   = isset( $_POST['reps'] ) ? intval( $_POST['reps'] ) : 0;
		$notes       = isset( $_POST['notes'] ) ? sanitize_text_field( $_POST['notes'] ) : '';

		if ( $exercise_id <= 0 ) wp_send_json_error( 'Invalid exercise' );

		$history_table = $wpdb->prefix . 'exercise_history';
		$today = date( 'Y-m-d' );

		$existing_id = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$history_table} WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
			$user_id, $exercise_id, $today
		) );

		if ( $existing_id ) {
			$updated = $wpdb->update(
				$history_table,
				array(
					'sets_done'    => $sets_done,
					'reps_done'    => $reps_done,
					'notes'        => $notes,
					'completed_at' => current_time( 'mysql' )
				),
				array( 'id' => $existing_id, 'user_id' => $user_id ),
				array( '%d', '%d', '%s', '%s' ),
				array( '%d', '%d' )
			);
			$ok = ( $updated !== false );
		} else {
			$inserted = $wpdb->insert(
				$history_table,
				array(
					'user_id'      => $user_id,
					'program_id'   => $program_id,
					'muscle_group' => $muscle,
					'exercise_id'  => $exercise_id,
					'sets_done'    => $sets_done,
					'reps_done'    => $reps_done,
					'notes'        => $notes,
					'completed_at' => current_time( 'mysql' )
				),
				array( '%d', '%d', '%s', '%d', '%d', '%d', '%s', '%s' )
			);
			$ok = ( $inserted !== false );
		}

		// Send notification to coach
		if ($ok && function_exists('cn_add_notification')) {
			$user = get_userdata($user_id);
			$coach_id = cn_get_client_coach($user_id);
			
			if ($coach_id) {
				// Get exercise name
				$exercise = $wpdb->get_row($wpdb->prepare(
					"SELECT exercise_name FROM {$wpdb->prefix}program_exercises WHERE id = %d",
					$exercise_id
				));
				
				$exercise_name = $exercise ? $exercise->exercise_name : 'Unknown Exercise';
				
				cn_add_notification(
					$user_id,
					'SunnoFitness Pro',
					'workout_completed',
					'Workout Completed',
					'Client ' . $user->display_name . ' completed ' . $exercise_name . ' (' . $sets_done . ' sets × ' . $reps_done . ' reps)',
					array(
						'client_id' => $user_id,
						'client_name' => $user->display_name,
						'exercise_name' => $exercise_name,
						'muscle_group' => $muscle,
						'sets_done' => $sets_done,
						'reps_done' => $reps_done,
						'notes' => $notes,
						'program_id' => $program_id
					),
					'medium'
				);
			}
		}

		if ( $ok ) wp_send_json_success();
		wp_send_json_error( 'Database error' );
	}

	// delete today's exercise log
	public function ajax_delete_exercise_log() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$exercise_id = isset( $_POST['exercise_id'] ) ? intval( $_POST['exercise_id'] ) : 0;
		if ( $exercise_id <= 0 ) wp_send_json_error( 'Invalid exercise' );

		$history_table = $wpdb->prefix . 'exercise_history';
		$today = date( 'Y-m-d' );

		// Get exercise details before deletion for notification
		$exercise = $wpdb->get_row($wpdb->prepare(
			"SELECT e.exercise_name, h.sets_done, h.reps_done 
			 FROM {$history_table} h 
			 LEFT JOIN {$wpdb->prefix}program_exercises e ON h.exercise_id = e.id 
			 WHERE h.user_id = %d AND h.exercise_id = %d AND DATE(h.completed_at) = %s",
			$user_id, $exercise_id, $today
		));

		$deleted = $wpdb->query( $wpdb->prepare(
			"DELETE FROM {$history_table} WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
			$user_id, $exercise_id, $today
		) );

		// Send notification to coach
		if ($deleted !== false && $exercise && function_exists('cn_add_notification')) {
			$user = get_userdata($user_id);
			$coach_id = cn_get_client_coach($user_id);
			
			if ($coach_id) {
				cn_add_notification(
					$user_id,
					'SunnoFitness Pro',
					'workout_unmarked',
					'Workout Unmarked',
					'Client ' . $user->display_name . ' unmarked ' . $exercise->exercise_name . ' as completed',
					array(
						'client_id' => $user_id,
						'client_name' => $user->display_name,
						'exercise_name' => $exercise->exercise_name,
						'sets_done' => $exercise->sets_done,
						'reps_done' => $exercise->reps_done
					),
					'medium'
				);
			}
		}

		if ( $deleted !== false ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Delete failed' );
		}
	}

	// history (top 50)
	public function ajax_get_history() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$table = $wpdb->prefix . 'exercise_history';
		$ex_table = $wpdb->prefix . 'program_exercises';

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT h.id, h.completed_at, h.sets_done, h.reps_done, h.notes, e.exercise_name
				 FROM {$table} h
				 LEFT JOIN {$ex_table} e ON h.exercise_id = e.id
				 WHERE h.user_id = %d
				 ORDER BY h.completed_at DESC
				 LIMIT 50",
				$user_id
			)
		);

		wp_send_json( $rows );
	}

	// graph data (aggregate)
	public function ajax_get_graph() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$table = $wpdb->prefix . 'exercise_history';
		$ex_table = $wpdb->prefix . 'program_exercises';

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT e.exercise_name, SUM(h.sets_done) as total_sets, SUM(h.reps_done) as total_reps
				 FROM {$table} h
				 LEFT JOIN {$ex_table} e ON h.exercise_id = e.id
				 WHERE h.user_id = %d
				 GROUP BY h.exercise_id
				 ORDER BY total_sets DESC",
				$user_id
			)
		);

		wp_send_json( $rows );
	}

	/* ---------------------------
	 * AJAX Handlers - Coach (cfm_)
	 * --------------------------- */

	// Register client for coach
	public function ajax_cfm_register_client() {
		if ( ! isset( $_POST['client_nonce'] ) || ! wp_verify_nonce( $_POST['client_nonce'], 'cfm_register_client_nonce' ) ) {
			wp_send_json_error( 'Security verification failed' );
		}
		global $wpdb;
		$coach_id = get_current_user_id();
		if ( ! $coach_id ) wp_send_json_error( 'Not logged in' );
		if ( ! $this->is_user_coach( $coach_id ) ) wp_send_json_error( 'Insufficient permissions' );

		$client_email = isset( $_POST['client_email'] ) ? sanitize_email( $_POST['client_email'] ) : '';
		if ( ! is_email( $client_email ) ) wp_send_json_error( 'Invalid email address' );

		$client = get_user_by( 'email', $client_email );
		if ( ! $client ) wp_send_json_error( 'No user found with that email address' );
		$client_id = $client->ID;

		if ( $coach_id == $client_id ) wp_send_json_error( 'You cannot register yourself as a client' );

		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$this->coach_table} WHERE coach_id = %d AND client_id = %d", $coach_id, $client_id ) );
		if ( $existing ) wp_send_json_error( 'This client is already registered with you' );

		$result = $wpdb->insert(
			$this->coach_table,
			array(
				'coach_id'  => $coach_id,
				'client_id' => $client_id,
				'status'    => 'active',
				'created_at'=> current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s' )
		);

		if ( $result ) {
			// Create relationship in central notifications system
			if (function_exists('cn_create_coach_relationship')) {
				cn_create_coach_relationship($coach_id, $client_id);
			}
			
			$html = $this->get_coach_clients_list( $coach_id );
			wp_send_json_success( array( 'message' => 'Client registered successfully!', 'html' => $html ) );
		} else {
			wp_send_json_error( 'Database error. Please try again.' );
		}
	}

	// NEW: Register coach for client - IMMEDIATE registration (no confirmation needed)
	public function ajax_cfm_register_coach() {
		if ( ! isset( $_POST['coach_nonce'] ) || ! wp_verify_nonce( $_POST['coach_nonce'], 'cfm_register_coach_nonce' ) ) {
			wp_send_json_error( 'Security verification failed' );
		}
		global $wpdb;
		$client_id = get_current_user_id();
		if ( ! $client_id ) wp_send_json_error( 'Not logged in' );

		$coach_email = isset( $_POST['coach_email'] ) ? sanitize_email( $_POST['coach_email'] ) : '';
		if ( ! is_email( $coach_email ) ) wp_send_json_error( 'Invalid email address' );

		$coach = get_user_by( 'email', $coach_email );
		if ( ! $coach ) wp_send_json_error( 'No coach found with that email address' );
		$coach_id = $coach->ID;

		// Verify the user is actually a coach
		if ( ! $this->is_user_coach( $coach_id ) ) {
			wp_send_json_error( 'The email provided does not belong to a registered coach' );
		}

		if ( $coach_id == $client_id ) wp_send_json_error( 'You cannot register with yourself' );

		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$this->coach_table} WHERE coach_id = %d AND client_id = %d", $coach_id, $client_id ) );
		if ( $existing ) wp_send_json_error( 'You are already registered with this coach' );

		$result = $wpdb->insert(
			$this->coach_table,
			array(
				'coach_id'  => $coach_id,
				'client_id' => $client_id,
				'status'    => 'active',
				'created_at'=> current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s' )
		);

		if ( $result ) {
			// Create relationship in central notifications system
			if (function_exists('cn_create_coach_relationship')) {
				cn_create_coach_relationship($coach_id, $client_id);
			}
			
			$html = $this->get_client_coaches_list( $client_id );
			wp_send_json_success( array( 'message' => 'Successfully registered with coach!', 'html' => $html ) );
		} else {
			wp_send_json_error( 'Database error. Please try again.' );
		}
	}

	// Coach: get events (for coach calendar view)
	public function ajax_cfm_get_events() {
		global $wpdb;
		$coach_id = get_current_user_id();
		if ( ! $coach_id ) {
			wp_send_json( array() );
		}

		$client_id = isset( $_GET['client_id'] ) ? sanitize_text_field( $_GET['client_id'] ) : 'all';

		$schedules_table = $wpdb->prefix . 'user_schedules';
		$table_programs = $wpdb->prefix . 'training_programs';
		$table_users = $wpdb->users;

		// Build queries
		if ( $client_id === 'all' ) {
			$sql = $wpdb->prepare(
				"SELECT s.*, p.name AS program_name, u.display_name AS client_name,
					CASE WHEN s.user_id = %d THEN 1 ELSE 0 END AS created_by_coach,
					s.user_id AS user_id,
					(SELECT ID FROM {$wpdb->users} WHERE ID = %d) AS coach_current_user_id
				 FROM {$schedules_table} s
				 LEFT JOIN {$table_programs} p ON s.program_id = p.id
				 LEFT JOIN {$table_users} u ON s.user_id = u.ID
				 WHERE s.user_id IN (SELECT client_id FROM {$this->coach_table} WHERE coach_id = %d AND status = 'active') OR s.user_id = %d
				 ORDER BY s.schedule_date ASC",
				$coach_id,
				$coach_id,
				$coach_id,
				$coach_id
			);
		} elseif ( $client_id === 'my_events' ) {
			$sql = $wpdb->prepare(
				"SELECT s.*, p.name AS program_name, u.display_name AS client_name, 1 AS created_by_coach, s.user_id AS user_id, %d AS coach_current_user_id
				 FROM {$schedules_table} s
				 LEFT JOIN {$table_programs} p ON s.program_id = p.id
				 LEFT JOIN {$table_users} u ON s.user_id = u.ID
				 WHERE s.user_id = %d
				 ORDER BY s.schedule_date ASC",
				$coach_id,
				$coach_id
			);
		} else {
			$cid = intval( $client_id );
			$sql = $wpdb->prepare(
				"SELECT s.*, p.name AS program_name, u.display_name AS client_name,
					CASE WHEN s.user_id = %d THEN 1 ELSE 0 END AS created_by_coach,
					s.user_id AS user_id,
					%d AS coach_current_user_id
				 FROM {$schedules_table} s
				 LEFT JOIN {$table_programs} p ON s.program_id = p.id
				 LEFT JOIN {$table_users} u ON s.user_id = u.ID
				 WHERE s.user_id = %d
				 ORDER BY s.schedule_date ASC",
				$coach_id,
				$coach_id,
				$cid
			);
		}

		$rows = $wpdb->get_results( $sql );
		$events = array();

		if ( $rows ) {
			foreach ( $rows as $r ) {
				$title = $r->muscle_group . ' (' . ( $r->program_name ?: 'Program' ) . ')';
				if ( ! empty( $r->note ) ) $title .= ' - ' . $r->note;

				$created_by_coach = (bool) $r->created_by_coach;

				$events[] = array(
					'id'    => 'cfm_' . $r->id,
					'title' => $title,
					'start' => date( 'Y-m-d', strtotime( $r->schedule_date ) ),
					'extendedProps' => array(
						'schedule_id'      => $r->id,
						'created_by_coach' => $created_by_coach,
						'client_name'      => $r->client_name ?: 'Unknown Client',
						'program_name'     => $r->program_name ?: 'Unknown Program',
						'muscle_group'     => $r->muscle_group ?: 'General',
						'note'             => $r->note ?: '',
						'user_id'          => $r->user_id,
						'created_by_user_id' => $r->user_id, // who the schedule belongs to
						'created_by_user_display' => $r->client_name,
						'created_by_user' => $r->user_id,
						'created_by_user_is_coach' => $created_by_coach,
						'created_by_user_raw' => $r->user_id,
						'created_by_user_id' => $r->user_id,
						'created_by_coach_user_id' => $r->user_id,
						// include the current coach ID so JS can compare
						'coach_current_user_id' => isset($r->coach_current_user_id) ? intval($r->coach_current_user_id) : 0,
						'program_id' => isset($r->program_id) ? intval($r->program_id) : 0,
					)
				);
			}
		}

		wp_send_json( $events );
	}

	// Coach: add event (coach creating for themselves or for a client)
	public function ajax_cfm_add_event() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'cfm_add_event' ) ) {
			wp_send_json_error( 'Security verification failed' );
		}
		global $wpdb;
		$coach_id = get_current_user_id();
		if ( ! $coach_id ) wp_send_json_error( 'Not logged in' );
		if ( ! $this->is_user_coach( $coach_id ) ) wp_send_json_error( 'Insufficient permissions' );

		// Inputs
		$client_selection = isset( $_POST['client_id'] ) ? sanitize_text_field( $_POST['client_id'] ) : 'my_events';
		$program_id = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
		$muscle = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
		$note = isset( $_POST['note'] ) ? sanitize_text_field( $_POST['note'] ) : '';
		$schedule_date = isset( $_POST['schedule_date'] ) ? sanitize_text_field( $_POST['schedule_date'] ) : '';

		// Determine target user_id: if client_selection == 'my_events' -> coach_id else intval(client_selection)
		if ( $client_selection === 'my_events' ) {
			$target_user_id = $coach_id;
		} else {
			$target_user_id = intval( $client_selection );
			// verify that the selected client is actually registered under this coach
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$this->coach_table} WHERE coach_id = %d AND client_id = %d AND status = 'active'", $coach_id, $target_user_id ) );
			if ( ! $exists ) {
				wp_send_json_error( 'Selected client is not registered to you' );
			}
		}

		$table_schedules = $wpdb->prefix . 'user_schedules';

		$inserted = $wpdb->insert(
			$table_schedules,
			array(
				'user_id'      => $target_user_id,
				'program_id'   => $program_id,
				'muscle_group' => $muscle,
				'note'         => $note,
				'schedule_date'=> $schedule_date,
			),
			array( '%d', '%d', '%s', '%s', '%s' )
		);

		// Send notification if coach is scheduling for a client (not for themselves)
		if ($inserted !== false && $target_user_id !== $coach_id && function_exists('cn_add_notification')) {
			$coach_user = get_userdata($coach_id);
			$client_user = get_userdata($target_user_id);
			
			cn_add_notification(
				$target_user_id,
				'SunnoFitness Pro',
				'coach_scheduled_workout',
				'Coach Scheduled Workout',
				'Your coach ' . $coach_user->display_name . ' scheduled a ' . $muscle . ' workout for you on ' . $schedule_date,
				array(
					'coach_id' => $coach_id,
					'coach_name' => $coach_user->display_name,
					'client_id' => $target_user_id,
					'client_name' => $client_user->display_name,
					'muscle_group' => $muscle,
					'schedule_date' => $schedule_date,
					'program_id' => $program_id,
					'note' => $note
				),
				'medium'
			);
		}

		if ( $inserted !== false ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Database error' );
		}
	}

	// Coach: update event (allowed for coach's own events and client events)
	public function ajax_cfm_update_event() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'cfm_update_event' ) ) {
			wp_send_json_error( 'Security verification failed' );
		}
		global $wpdb;
		$coach_id = get_current_user_id();
		if ( ! $coach_id ) wp_send_json_error( 'Not logged in' );
		if ( ! $this->is_user_coach( $coach_id ) ) wp_send_json_error( 'Insufficient permissions' );

		$event_id = isset( $_POST['event_id'] ) ? intval( $_POST['event_id'] ) : 0;
		$client_selection = isset( $_POST['client_id'] ) ? sanitize_text_field( $_POST['client_id'] ) : 'my_events';
		$program_id = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
		$muscle = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
		$note = isset( $_POST['note'] ) ? sanitize_text_field( $_POST['note'] ) : '';
		$schedule_date = isset( $_POST['schedule_date'] ) ? sanitize_text_field( $_POST['schedule_date'] ) : '';

		if ( $event_id <= 0 ) wp_send_json_error( 'Invalid event' );

		$table_schedules = $wpdb->prefix . 'user_schedules';

		// Verify the event belongs to coach or one of their clients
		$event = $wpdb->get_row( $wpdb->prepare( 
			"SELECT * FROM {$table_schedules} 
			WHERE id = %d 
			AND (user_id = %d OR user_id IN (SELECT client_id FROM {$this->coach_table} WHERE coach_id = %d AND status = 'active'))",
			$event_id, $coach_id, $coach_id
		) );
		
		if ( ! $event ) {
			wp_send_json_error( 'Event not found or you do not have permission to edit it' );
		}

		// Determine target user id
		if ( $client_selection === 'my_events' ) {
			$target_user_id = $coach_id;
		} else {
			$target_user_id = intval( $client_selection );
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$this->coach_table} WHERE coach_id = %d AND client_id = %d AND status = 'active'", $coach_id, $target_user_id ) );
			if ( ! $exists ) {
				wp_send_json_error( 'Selected client is not registered to you' );
			}
		}

		$updated = $wpdb->update(
			$table_schedules,
			array(
				'user_id'      => $target_user_id,
				'program_id'   => $program_id,
				'muscle_group' => $muscle,
				'note'         => $note,
				'schedule_date'=> $schedule_date,
			),
			array( 'id' => $event_id ),
			array( '%d', '%d', '%s', '%s', '%s' ),
			array( '%d' )
		);

		if ( $updated !== false ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Update failed or no changes made' );
		}
	}

	// Coach delete event (can delete any schedule for their clients or their own events)
	public function ajax_cfm_delete_event() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'cfm_delete_event' ) ) {
			wp_send_json_error( 'Security verification failed' );
		}
		global $wpdb;
		$coach_id = get_current_user_id();
		if ( ! $coach_id ) wp_send_json_error( 'Not logged in' );

		$event_id = isset( $_POST['event_id'] ) ? intval( $_POST['event_id'] ) : 0;
		if ( $event_id <= 0 ) wp_send_json_error( 'Invalid event' );

		$table_schedules = $wpdb->prefix . 'user_schedules';

		// Verify the coach has permission to delete this event:
		// - Either the event belongs to the coach (user_id = coach_id)
		// - OR the event belongs to one of the coach's clients
		$event = $wpdb->get_row( $wpdb->prepare( 
			"SELECT s.* FROM {$table_schedules} s 
			WHERE s.id = %d 
			AND (s.user_id = %d OR s.user_id IN (SELECT client_id FROM {$this->coach_table} WHERE coach_id = %d AND status = 'active'))",
			$event_id, $coach_id, $coach_id
		) );
		
		if ( ! $event ) {
			wp_send_json_error( 'Event not found or you do not have permission to delete it' );
		}

		// Get event details before deletion for notification
		$user = get_userdata($event->user_id);
		$muscle_group = $event->muscle_group;
		$schedule_date = $event->schedule_date;

		$deleted = $wpdb->delete( $table_schedules, array( 'id' => $event_id ), array( '%d' ) );
		
		// Send notification if coach deleted a client's schedule
		if ($deleted && $event->user_id !== $coach_id && function_exists('cn_add_notification')) {
			$coach_user = get_userdata($coach_id);
			
			cn_add_notification(
				$event->user_id,
				'SunnoFitness Pro',
				'coach_deleted_workout',
				'Workout Deleted by Coach',
				'Your coach ' . $coach_user->display_name . ' deleted your ' . $muscle_group . ' workout scheduled for ' . $schedule_date,
				array(
					'coach_id' => $coach_id,
					'coach_name' => $coach_user->display_name,
					'client_id' => $event->user_id,
					'client_name' => $user->display_name,
					'muscle_group' => $muscle_group,
					'schedule_date' => $schedule_date,
					'program_id' => $event->program_id
				),
				'medium'
			);
		}

		if ( $deleted ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Delete failed' );
		}
	}
}

// Initialize plugin
new SunnoFitness_Pro();