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

    /** DB table for set-by-set logging */
    private $set_table;

    /** DB table for exercise history */
    private $history_table;

	/** Constructor */
	public function __construct() {
		global $wpdb;
		$this->coach_table = $wpdb->prefix . 'coach_client_relationships';
        $this->set_table = $wpdb->prefix . 'exercise_sets';
        $this->history_table = $wpdb->prefix . 'exercise_history';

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
		$this->create_set_table();
		$this->update_exercise_table();
		$this->populate_exercises();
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
	}

	/**
	 * Create set-by-set logging table
	 */
	private function create_set_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$this->set_table} (
			id mediumint(9) NOT NULL AUTO_INCREMENT,
			history_id mediumint(9) NOT NULL,
			set_number smallint(5) NOT NULL,
			weight_kg decimal(8,2) DEFAULT 0.00,
			reps_done smallint(5) DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY history_id (history_id),
			UNIQUE KEY unique_set_entry (history_id, set_number)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );
	}

	/**
	 * Update exercise table to include post_id
	 */
	private function update_exercise_table() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'program_exercises';
		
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
		
		$exercises = array(
			array('Arms', 'Bicep Curl', 3, 12),
			array('Arms', 'Tricep Extension', 3, 12),
			array('Arms', 'Hammer Curl', 3, 12),
			array('Back', 'Pull Ups', 3, 10),
			array('Back', 'Barbell Row', 4, 8),
			array('Back', 'Lat Pulldown', 3, 12),
			array('Chest', 'Incline Dumbbell Press', 4, 8),
			array('Chest', 'Push Ups', 3, 15),
			array('Chest', 'Bench Press', 4, 8),
			array('Core', 'Crunches', 3, 20),
			array('Core', 'Russian Twist', 3, 15),
			array('Core', 'Plank', 3, 60),
			array('Legs', 'Leg Press', 4, 10),
			array('Legs', 'Lunges', 3, 12),
			array('Legs', 'Squat', 4, 8),
			array('Shoulders', 'Overhead Press', 4, 8),
			array('Shoulders', 'Lateral Raise', 3, 12),
		);
		
		$default_program_id = 1;
		
		foreach ($exercises as $exercise) {
			list($muscle_group, $exercise_name, $sets, $reps) = $exercise;
			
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

	public function init() {
		// Nothing for now
	}

	public function enqueue_assets() {
		wp_enqueue_script( 'sfp-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true );
		wp_enqueue_style( 'sfp-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css', array(), '6.1.9' );
		wp_enqueue_script( 'sfp-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js', array( 'jquery' ), '6.1.9', true );

		$css = $this->get_combined_css();
		wp_add_inline_style( 'sfp-fullcalendar', $css );

		add_action( 'wp_footer', array( $this, 'output_inline_js' ), 20 );
	}

	public function output_inline_js() {
		$inline_js = $this->build_combined_inline_js();
		echo '<script type="text/javascript">' . $inline_js . '</script>';
	}

	private function get_combined_css() {
		return "
		.sunnofitness-todo-card { border:1px solid #e0e0e0; padding:12px; margin:8px 0; border-radius:8px; background:#fafafa; display:flex; align-items:center; justify-content:space-between; gap:12px; }
		.sunnofitness-todo-card .left { flex:1; }
		.sunnofitness-todo-card.done { background:#e8ffe8; text-decoration:line-through; color:#666; }
		.sunnofitness-todo-muscle { font-size:12px; color:#666; margin-bottom:6px; display:block; }
		#exerciseCards { margin-top:12px; }
		#exerciseHistory { margin-top:12px; width:100%; border-collapse:collapse; }
		#exerciseHistory th, #exerciseHistory td { padding:8px; border:1px solid #ddd; text-align:left; }
		#sunnofitnessScheduleModal { z-index:99999; }
		.sfn-adjust-btn { padding:2px 6px; margin:0 2px; border:1px solid #ccc; border-radius:4px; background:#fff; cursor:pointer; font-size:12px; }
		.sfn-adjust-btn:active { transform:translateY(1px); }

		.sunnofitness-todo-card .left a { color:#0073aa; text-decoration:none; transition:color 0.3s ease; }
		.sunnofitness-todo-card .left a:hover { color:#005a87; text-decoration:underline; }
		.sunnofitness-todo-card.done .left a { color:#666; text-decoration:line-through; }
		.sunnofitness-todo-card.done .left a:hover { color:#555; text-decoration:line-through underline; }
		
		.sunnofitness-program-card { 
			background: #1e1e1e;
			color: white; 
			border: 1px solid #333;
			padding: 15px; 
			margin: 10px;
			border-radius: 12px;
			box-shadow: 0 4px 10px rgba(0,0,0,0.2);
			transition: transform 0.2s, box-shadow 0.2s;
			flex-direction: column;
			align-items: flex-start;
			justify-content: space-between;
			min-height: 100px;
			gap: 0;
		}
		.sunnofitness-program-card:hover {
			transform: translateY(-2px);
			box-shadow: 0 6px 15px rgba(0,0,0,0.3);
		}
		.sunnofitness-program-card .left a { color: #f5f5f5; }
		.sunnofitness-program-card .sunnofitness-todo-status { color: #aaa !important; }

		.cfm-client-select { margin-bottom:20px; padding:15px; border:1px solid #ddd; border-radius:5px; background:#f9f9f9; }
		.cfm-client-select label { font-weight:bold; margin-right:10px; }
		.cfm-client-select select { padding:8px; border:1px solid #ccc; border-radius:4px; min-width:200px; }
		.cfm-registration-form { max-width:500px; margin:20px 0; padding:20px; border:1px solid #ddd; border-radius:5px; background:#f9f9f9; }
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
		
		.cfm-coach-registration-form { max-width:500px; margin:20px 0; padding:20px; border:1px solid #ddd; border-radius:5px; background:#f9f9f9; }
		.cfm-coach-registration-form input[type='email'] { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:4px; }
		.cfm-coach-registration-form button { padding:10px 20px; background:#28a745; color:white; border:none; border-radius:4px; cursor:pointer; }
		.cfm-coach-registration-form button:hover { background:#218838; }
		.cfm-coach-list { margin:20px 0; }
		.cfm-coach-item { padding:12px; border-bottom:1px solid #eee; background:white; }
		.cfm-coach-item:nth-child(odd) { background:#f5f5f5; }
		";
	}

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

    var initializedFunctions = {
        todo: false,
        history: false,
        graph: false,
        userCalendar: false,
        coachCalendar: false,
        coachForm: false,
        clientForm: false
    };

    let sfnScheduleData = {}; 

    // --------- 3-LEVEL TODO SYSTEM ----------
    function loadTodo() {
        if (initializedFunctions.todo && document.getElementById('sfn-programs-view') && document.getElementById('sfn-programs-view').children.length > 0) return;
        
        var programsView = document.getElementById('sfn-programs-view');
        if (!programsView) return;
        
        programsView.innerHTML = '<p>Loading today\\\\'s workouts...</p>';
        document.getElementById('sfn-muscles-view').style.display = 'none';
        document.getElementById('sfn-exercise-detail-view').style.display = 'none';
        initializedFunctions.todo = false; 

        console.log('Loading today\\\\'s workouts...');
        
        fetch(ajaxUrl + '?action=sunnofitness_get_todays_exercises')
        .then(r => {
            if (!r.ok) {
                throw new Error('Network response was not ok: ' + r.statusText);
            }
            return r.json();
        })
        .then(function(programs){
            console.log('Received programs data:', programs);
            programsView.innerHTML = '';
            sfnScheduleData = programs;

            if (!programs || programs.length === 0) {
                programsView.innerHTML = '<p>No workouts scheduled for today.</p>';
                initializedFunctions.todo = true;
                return;
            }

            programs.forEach(function(programData){
                const programId = programData.id;
                const programName = programData.name || window.sunnofitnessProgramMap[programId] || 'Program ' + programId;
                
                let totalExercises = 0;
                let completedExercises = 0;
                
                // Safely count exercises
                if (programData.muscles && typeof programData.muscles === 'object') {
                    Object.keys(programData.muscles).forEach(mg => {
                        if (programData.muscles[mg].exercises && Array.isArray(programData.muscles[mg].exercises)) {
                            programData.muscles[mg].exercises.forEach(ex => {
                                totalExercises++;
                                if (ex.done) completedExercises++;
                            });
                        }
                    });
                }
                
                const card = document.createElement('div');
                card.className = 'sunnofitness-todo-card sunnofitness-program-card'; 
                card.style.cursor = 'pointer'; 
                card.style.width = '220px'; 
                card.style.margin = '10px';

                card.innerHTML = 
                    '<div style="flex:1; width:100%;">' +
                        '<div style="font-size:20px; font-weight:bold;">' + programName + '</div>' +
                        '<span style="font-size:12px; color:#aaa; display:block;">' + totalExercises + ' Exercises - ' + completedExercises + ' Completed</span>' +
                        '<div style="margin-top:8px;">' +
                            '<span style="background:#007cba; color:white; padding:2px 6px; border-radius:4px; font-size:10px;">' + (programData.muscles ? Object.keys(programData.muscles).length : 0) + ' Muscle Groups</span>' +
                        '</div>' +
                    '</div>' +
                    '<div style="align-self: flex-end;">' + (completedExercises === totalExercises && totalExercises > 0 ? '✅' : '') + '</div>';

                card.addEventListener('click', function(){
                    showMuscleGroupView(programId, programData);
                });

                programsView.appendChild(card);
            });
            
            programsView.style.display = 'flex';
            programsView.style.flexWrap = 'wrap';
            initializedFunctions.todo = true;
        })
        .catch(function(error){
            console.error('Error loading workouts:', error);
            programsView.innerHTML = '<p style="color:red;">Error loading today\\\\'s workouts: ' + error.message + '</p>';
            initializedFunctions.todo = true;
        });
    }

    function showMuscleGroupView(programId, programData) {
        document.getElementById('sfn-programs-view').style.display = 'none';
        document.getElementById('sfn-exercise-detail-view').style.display = 'none';
        
        const musclesView = document.getElementById('sfn-muscles-view');
        const musclesTitle = document.getElementById('sfn-muscles-title');
        const musclesContainer = document.getElementById('sfn-muscle-group-cards');

        musclesTitle.textContent = programData.name || window.sunnofitnessProgramMap[programId] || 'Program ' + programId;
        musclesContainer.innerHTML = '';

        if (!programData.muscles) {
            musclesContainer.innerHTML = '<p>No muscle groups found.</p>';
            return;
        }

        Object.keys(programData.muscles).forEach(function(mg){
            const muscleData = programData.muscles[mg];
            if (!muscleData.exercises || !Array.isArray(muscleData.exercises)) {
                return;
            }
            
            const totalEx = muscleData.exercises.length;
            const doneEx = muscleData.exercises.filter(ex => ex.done).length;
            
            const card = document.createElement('div');
            card.className = 'sunnofitness-todo-card sunnofitness-program-card'; 
            card.style.cursor = 'pointer'; 
            card.style.width = 'calc(50% - 20px)';
            card.style.margin = '10px';

            card.innerHTML = 
                '<div style="flex:1; width:100%;">' +
                    '<div style="font-weight:600; font-size:16px;">' + mg + '</div>' +
                    '<span style="font-size:12px; color:#aaa; display:block;">' + totalEx + ' Exercises - ' + doneEx + ' Completed</span>' +
                '</div>' +
                '<div style="align-self: flex-end;">' + (doneEx === totalEx && totalEx > 0 ? '✅' : '') + '</div>';
            
            card.addEventListener('click', function(){
                showExerciseDetailView(programId, mg, muscleData);
            });
            
            musclesContainer.appendChild(card);
        });
        
        musclesContainer.style.display = 'flex';
        musclesContainer.style.flexWrap = 'wrap';
        musclesView.style.display = 'block';

        document.getElementById('sfn-back-to-programs').onclick = function() {
            musclesView.style.display = 'none';
            document.getElementById('sfn-programs-view').style.display = 'flex';
        };
    }

    function showExerciseDetailView(programId, muscleGroup, muscleData) {
        document.getElementById('sfn-programs-view').style.display = 'none';
        document.getElementById('sfn-muscles-view').style.display = 'none';
        
        const detailView = document.getElementById('sfn-exercise-detail-view');
        const detailTitle = document.getElementById('sfn-exercise-title');
        const exerciseList = document.getElementById('sfn-exercise-list');

        detailTitle.textContent = muscleGroup + ' Exercises';
        exerciseList.innerHTML = '';
        
        if (!muscleData.exercises || !Array.isArray(muscleData.exercises)) {
            exerciseList.innerHTML = '<p>No exercises found.</p>';
            return;
        }
        
        muscleData.exercises.forEach(function(ex){
            ex.sets = ex.sets || 0;
            ex.reps = ex.reps || 0;
            
            const loggedSets = ex.sets_data || []; 
            
            const exCard = document.createElement('div');
            exCard.className = 'sunnofitness-todo-card sfn-exercise-detail-card'; 
            if (ex.done) exCard.classList.add('done');
            
            let setsHtml = '';
            for (let i = 1; i <= ex.sets; i++) {
                const setLog = loggedSets.find(s => parseInt(s.set_number) === i) || {};
                const currentReps = setLog.reps_done || ex.reps; 
                const currentWeight = setLog.weight_kg || '';
                
                setsHtml += 
                    '<div style="display:grid; grid-template-columns: 1fr 2fr 2fr; gap:10px; padding:8px 0; border-bottom: 1px dashed #444; align-items:center;">' +
                        '<span style="font-weight:bold;">' + i + '</span>' +
                        '<input type="number" min="0" step="0.5" value="' + currentWeight + '" data-set-num="' + i + '" class="sfn-set-weight" style="width:100%; padding:5px; border:1px solid #555; background:none; color:white; border-radius:4px;">' +
                        '<input type="number" min="0" value="' + currentReps + '" data-set-num="' + i + '" class="sfn-set-reps" style="width:100%; padding:5px; border:1px solid #555; background:none; color:white; border-radius:4px;">' +
                    '</div>';
            }
            
            exCard.innerHTML = 
                '<div style="width:100%; color:white; background:#1e1e1e; padding:15px; border-radius:8px; margin-bottom:15px;">' +
                    '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">' +
                        '<div style="font-size:20px; font-weight:bold;">' +
                            (ex.exercise_name || 'Exercise') + 
                            (ex.post_url ? '<a href="' + ex.post_url + '" target="_blank" style="font-size:12px; margin-left:8px; color:#3788d8; text-decoration:none;">(Details)</a>' : '') +
                        '</div>' +
                        '<div style="font-size:14px; color:#aaa;">Target: ' + ex.sets + ' x ' + ex.reps + '</div>' +
                    '</div>' +
                    
                    '<div style="display:grid; grid-template-columns: 1fr 2fr 2fr; gap:10px; font-weight:bold; padding-bottom:5px; border-bottom:1px solid #555;">' +
                        '<span>Set #</span>' +
                        '<span>Weight (kg)</span>' +
                        '<span>Reps</span>' +
                    '</div>' +
                    '<div class="sfn-set-list">' +
                        setsHtml +
                    '</div>' +

                    '<div style="margin-top:15px; text-align:right;">' +
                        '<button class="sfn-log-done-btn" data-ex-id="' + ex.id + '"' + 
                            ' data-program-id="' + programId + '" data-muscle="' + muscleGroup + '"' + 
                            ' style="padding:8px 15px; background:' + (ex.done ? '#d9534f' : '#28a745') + '; color:white; border:none; border-radius:4px; cursor:pointer;">' +
                            (ex.done ? 'Unmark' : 'Log Workout') +
                        '</button>' +
                    '</div>' +
                '</div>';
            
            exerciseList.appendChild(exCard);
        });

        detailView.style.display = 'block';

        document.getElementById('sfn-back-to-muscles').onclick = function() {
            detailView.style.display = 'none';
            const programData = sfnScheduleData.find(p => p.id === programId);
            if (programData) {
                showMuscleGroupView(programId, programData);
            } else {
                loadTodo();
            }
        };
        
        exerciseList.querySelectorAll('.sfn-log-done-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const exId = this.dataset.exId;
                const card = this.closest('.sfn-exercise-detail-card');
                const isDone = this.textContent.trim() === 'Unmark';
                
                if (isDone) {
                    var fd = new FormData();
                    fd.append('action','sunnofitness_delete_exercise_log');
                    fd.append('exercise_id', exId);

                    fetch(ajaxUrl, { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(res => {
                        if (res && res.success) {
                            initializedFunctions.todo = false; 
                            loadTodo(); 
                        } else {
                            alert('Error removing log');
                        }
                    });
                } else {
                    const setWeights = card.querySelectorAll('.sfn-set-weight');
                    const setReps = card.querySelectorAll('.sfn-set-reps');
                    
                    if (setReps.length === 0) {
                        alert('Cannot log: No sets defined for this exercise.');
                        return;
                    }
                    
                    const setsData = [];
                    setReps.forEach((repInput, index) => {
                        const weightInput = setWeights[index];
                        setsData.push({
                            set_number: index + 1,
                            weight: parseFloat(weightInput.value) || 0.00,
                            reps: parseInt(repInput.value, 10) || 0
                        });
                    });

                    var fd = new FormData();
                    fd.append('action','sunnofitness_log_exercise');
                    fd.append('program_id', this.dataset.programId || 0);
                    fd.append('muscle_group', this.dataset.muscle || '');
                    fd.append('exercise_id', exId);
                    fd.append('sets_data_json', JSON.stringify(setsData)); 
                    fd.append('notes', 'Logged via detail view');

                    fetch(ajaxUrl, { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(res => {
                        if (res && res.success) {
                            initializedFunctions.todo = false; 
                            loadTodo(); 
                        } else {
                            alert('Error logging exercise: ' + (res.data || 'Unknown Error'));
                        }
                    });
                }
            });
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

        if (typeof Chart === 'undefined') {
            setTimeout(loadGraph, 500);
            return;
        }

        fetch(ajaxUrl + '?action=sunnofitness_get_graph') 
        .then(r => r.json())
        .then(function(rows){
             if (!rows || rows.length === 0) {
                if (sfnChart) { sfnChart.destroy(); sfnChart = null; }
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
                            ticks: { stepSize: 1 }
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

    // --------- USER CALENDAR ----------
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
                muscleSelect.innerHTML = '<option value=\"'+ (props.muscle_group || '') +'\">' + (props.muscle_group || '') + '</option>';
                noteInput.value = props.note || '';
                dateInput.value = info.event.startStr;
                deleteBtn.style.display = 'inline-block';
                modal.style.display = 'block';
            },
            events: ajaxUrl + '?action=sunnofitness_get_events'
        });
        calendar.render();

        cancelBtn.addEventListener('click', function(){ modal.style.display = 'none'; });

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var fd = new FormData(form);
            fd.append('action','sunnofitness_add_event');
            fetch(ajaxUrl, { method: 'POST', body: fd })
            .then(r=>r.json())
            .then(data=>{
                if (data && data.success) {
                    calendar.refetchEvents();
                    modal.style.display = 'none';
                } else {
                    alert('Error saving schedule');
                }
            })
            .catch(err=>{
                console.error('Save error', err);
                alert('Error saving schedule');
            });
        });

        deleteBtn.addEventListener('click', function() {
            var id = eventIdInput.value;
            if (!id) return;
            if (!confirm('Delete this schedule?')) return;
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
                } else {
                    alert('Error deleting schedule');
                }
            })
            .catch(err=>{
                console.error('Delete error', err);
                alert('Error deleting schedule');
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

    // --------- COACH FEATURES ----------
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

        var coachModal = document.getElementById('cfmScheduleModal');
        if (!coachModal) return;
        
        var coachForm = document.getElementById('cfmScheduleForm');
        var coachClientSelect = document.getElementById('cfm_schedule_client');
        var coachProgramSelect = document.getElementById('cfm_schedule_program');
        var coachMuscleSelect = document.getElementById('cfm_schedule_muscle');
        var coachNoteInput = document.getElementById('cfm_schedule_note');
        var coachDateInput = document.getElementById('cfm_schedule_date');
        var coachEventIdInput = document.getElementById('cfm_schedule_event_id');
        var coachDeleteBtn = document.getElementById('cfmDeleteBtn');
        var coachCancelBtn = document.getElementById('cfmCancelBtn');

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
                coachEventIdInput.value = '';
                coachDeleteBtn.style.display = 'none';
                coachDateInput.value = info.dateStr;
                if (clientFilter && clientFilter.value && clientFilter.value !== 'all') {
                    var cf = clientFilter.value;
                    coachClientSelect.value = cf;
                } else {
                    if (coachClientSelect.querySelector('option[value=\"my_events\"]')) {
                        coachClientSelect.value = 'my_events';
                    } else {
                        coachClientSelect.selectedIndex = 0;
                    }
                }
                coachProgramSelect.value = '';
                coachMuscleSelect.innerHTML = '<option value=\"\">-- Select Muscle Group --</option>';
                coachModal.style.display = 'block';
            },
            eventClick: function(info) {
                var p = info.event.extendedProps || {};
                if (p.created_by_coach && p.created_by_coach === true && p.created_by_user_id && p.created_by_user_id === p.coach_current_user_id) {
                    if (!coachModal) return;
                    coachForm.reset();
                    coachEventIdInput.value = p.schedule_id || '';
                    coachDeleteBtn.style.display = 'inline-block';
                    coachDateInput.value = info.event.startStr;
                    var uid = p.user_id || '';
                    if (coachClientSelect.querySelector('option[value=\"my_events\"]') && uid === p.coach_current_user_id) {
                        coachClientSelect.value = 'my_events';
                    } else {
                        if (coachClientSelect.querySelector('option[value=\"'+uid+'\"]')) {
                            coachClientSelect.value = uid;
                        }
                    }
                    if (p.program_id) {
                        coachProgramSelect.value = p.program_id;
                        var ev = new Event('change');
                        coachProgramSelect.dispatchEvent(ev);
                        setTimeout(function(){
                            if (p.muscle_group && coachMuscleSelect.querySelector('option[value=\"'+p.muscle_group+'\"]')) {
                                coachMuscleSelect.value = p.muscle_group;
                            }
                        }, 250);
                    }
                    coachNoteInput.value = p.note || '';
                    coachModal.style.display = 'block';
                } else {
                    var msg = 'Schedule Details:\\\\n';
                    msg += 'Client: ' + (p.client_name || 'Unknown') + '\\\\n';
                    msg += 'Program: ' + (p.program_name || '') + '\\\\n';
                    msg += 'Muscle: ' + (p.muscle_group || '') + '\\\\n';
                    msg += 'Date: ' + info.event.start.toLocaleDateString() + '\\\\n';
                    if (p.note) msg += 'Note: ' + p.note + '\\\\n';
                    alert(msg);
                }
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
                    } else {
                        alert('Error saving schedule: ' + (res.data || res.message || 'Unknown'));
                    }
                }).catch(function(err){
                    console.error('Coach save error', err);
                    alert('Error saving schedule');
                });
            });
        }

        if (coachCancelBtn) coachCancelBtn.addEventListener('click', function(){ if (coachModal) coachModal.style.display = 'none'; });
        if (coachDeleteBtn) coachDeleteBtn.addEventListener('click', function(){
            var id = coachEventIdInput.value || 0;
            if (!id) return;
            if (!confirm('Delete this schedule?')) return;
            var fd = new FormData();
            fd.append('action','cfm_delete_event');
            fd.append('event_id', id);
            fd.append('_wpnonce','{$nonce_cfm_delete}');
            fetch(ajaxUrl, { method:'POST', body: fd })
            .then(r => r.json())
            .then(function(d){ if (d && d.success) { calendar.refetchEvents(); coachModal.style.display = 'none'; } else alert('Delete failed'); })
            .catch(function(){ alert('Error deleting'); });
        });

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

    // --------- INITIALIZATION ----------
    function checkAndInitFunctions() {
        if (!initializedFunctions.todo && typeof loadTodo === 'function' && document.getElementById('sfn-programs-view')) {
            loadTodo();
        }
        
        if (!initializedFunctions.history && typeof loadHistory === 'function' && document.querySelector('#exerciseHistory tbody')) {
            loadHistory();
        }
        
        if (!initializedFunctions.graph && typeof loadGraph === 'function' && document.getElementById('exerciseGraph')) {
            loadGraph();
        }
        
        if (!initializedFunctions.userCalendar && typeof initUserCalendar === 'function' && document.getElementById('calendar')) {
            initUserCalendar();
        }
        
        if (!initializedFunctions.coachCalendar && typeof initCoachCalendar === 'function' && document.getElementById('cfm-calendar-container')) {
            initCoachCalendar();
        }
        
        if (!initializedFunctions.coachForm && typeof initCoachClientForm === 'function' && document.getElementById('cfm-register-client-form')) {
            initCoachClientForm();
        }
        
        if (!initializedFunctions.clientForm && typeof initClientCoachForm === 'function' && document.getElementById('cfm-register-coach-form')) {
            initClientCoachForm();
        }
    }

    document.addEventListener('DOMContentLoaded', function(){
        setTimeout(checkAndInitFunctions, 100);
        
        var observer = new MutationObserver(function(mutations) {
            var shouldReinit = false;
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length > 0 && 
                    (mutation.target.id === 'sunnofitnessTodoPanel' || mutation.target.closest('#sunnofitnessTodoPanel'))) {
                    shouldReinit = true;
                }
            });
            if (shouldReinit) {
                setTimeout(checkAndInitFunctions, 300);
            }
        });
        
        if (document.body) {
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    });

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

	/* ==================== SHORTCODES ==================== */

	public function shortcode_todo() {
		if ( ! is_user_logged_in() ) {
			return '<p>Please log in to view today\'s schedule.</p>';
		}
		
		ob_start(); 
		global $wpdb;
		$programs_table = $wpdb->prefix . 'training_programs';
		$programs = $wpdb->get_results( "SELECT id, name FROM {$programs_table}" );
		
		$program_map = [];
		foreach($programs as $p) {
			$program_map[$p->id] = esc_html($p->name);
		}
		$program_json = json_encode($program_map);
		
		?>
		<div id="sunnofitnessTodoPanel">
			<h3>Today's Workouts</h3>
			
			<div id="sfn-programs-view"></div>

			<div id="sfn-muscles-view" style="display:none;">
				<button id="sfn-back-to-programs" class="sfn-adjust-btn" style="margin-bottom: 12px; background: #555; color: white; border: none;">← Back to Programs</button>
				<h4 id="sfn-muscles-title"></h4>
				<div id="sfn-muscle-group-cards"></div>
			</div>

			<div id="sfn-exercise-detail-view" style="display:none;">
				<button id="sfn-back-to-muscles" class="sfn-adjust-btn" style="margin-bottom: 12px; background: #555; color: white; border: none;">← Back to Muscle Groups</button>
				<h4 id="sfn-exercise-title"></h4>
				<div id="sfn-exercise-list"></div>
			</div>
			
			<script>
				const sunnofitnessProgramMap = <?php echo $program_json; ?>;
			</script>
		</div>
		<?php
		return ob_get_clean();
	}

	public function shortcode_history() {
		ob_start(); ?>
		<div id="sunnofitnessHistoryPanel">
			<h3>Workout History</h3>
			<table id="exerciseHistory">
				<thead>
					<tr>
						<th>Date</th>
						<th>Exercise</th>
						<th>Sets x Reps (Aggregated)</th>
						<th>Notes</th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}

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

	public function shortcode_calendar() {
		global $wpdb;
		ob_start();
		$programs_table = $wpdb->prefix . 'training_programs';
		$programs = $wpdb->get_results( "SELECT id, name FROM {$programs_table}" );
		?>
		<div id="calendar"></div>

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

	/* ==================== HELPER METHODS ==================== */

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

	/* ==================== AJAX HANDLERS ==================== */

	/**
	 * FIXED: Get today's exercises with proper 3-level structure
	 */
	public function ajax_get_todays_exercises() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			wp_send_json_error( 'Not logged in' );
			return;
		}

		$today = date( 'Y-m-d' );
		$schedules_table = $wpdb->prefix . 'user_schedules';
		$exercises_table = $wpdb->prefix . 'program_exercises';
		$programs_table = $wpdb->prefix . 'training_programs';

		// 1. Get all scheduled items for today
		$schedules = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, program_id, muscle_group FROM {$schedules_table} WHERE user_id = %d AND schedule_date = %s",
				$user_id, $today
			), ARRAY_A
		);

		if ( ! $schedules ) {
			wp_send_json( array() );
			return;
		}

		$output = array();
		
		foreach ( $schedules as $s ) {
			$program_id = $s['program_id'];
			$muscle_group = $s['muscle_group'];
			$schedule_id = $s['id'];
			
			// Get program name
			$program_name = $wpdb->get_var(
				$wpdb->prepare("SELECT name FROM {$programs_table} WHERE id = %d", $program_id)
			);
			
			// Initialize program if not exists
			if (!isset($output[$program_id])) {
				$output[$program_id] = [
					'id' => $program_id,
					'name' => $program_name ?: 'Program ' . $program_id,
					'muscles' => []
				];
			}
			
			// Initialize muscle group if not exists
			if (!isset($output[$program_id]['muscles'][$muscle_group])) {
				$output[$program_id]['muscles'][$muscle_group] = [
					'schedule_id' => $schedule_id,
					'exercises' => []
				];
			}

			// 2. Get exercises for this program and muscle group
			$exercises = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, exercise_name, sets, reps, post_id FROM {$exercises_table} WHERE program_id = %d AND muscle_group = %s",
					$program_id, $muscle_group
				), ARRAY_A
			);
			
			if ( $exercises ) {
				foreach ( $exercises as $r ) {
					// 3. Check history for today's log
					$history = $wpdb->get_row( $wpdb->prepare(
						"SELECT id FROM {$this->history_table} WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
						$user_id, $r['id'], $today
					), ARRAY_A );
					
					$r['done'] = (bool) $history;
					$r['sets_data'] = [];

					if ($history) {
						$history_id = $history['id'];
						// 4. Fetch set-by-set data
						$sets_data = $wpdb->get_results( $wpdb->prepare(
							"SELECT set_number, weight_kg, reps_done FROM {$this->set_table} WHERE history_id = %d ORDER BY set_number ASC",
							$history_id
						), ARRAY_A );
						$r['sets_data'] = $sets_data;
					}
					
					// Get post URL if post_id exists
					if ( $r['post_id'] && get_post_status( $r['post_id'] ) ) {
						$r['post_url'] = get_permalink( $r['post_id'] );
					} else {
						$r['post_url'] = '';
					}
					
					$output[$program_id]['muscles'][$muscle_group]['exercises'][] = $r;
				}
			}
		}

		// Convert to indexed array for JSON
		$final_output = array_values($output);
		wp_send_json( $final_output );
	}

	/**
	 * FIXED: Log exercise with set-by-set data
	 */
	public function ajax_log_exercise() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$exercise_id = isset( $_POST['exercise_id'] ) ? intval( $_POST['exercise_id'] ) : 0;
		$program_id  = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
		$muscle      = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
        $sets_data_json = isset( $_POST['sets_data_json'] ) ? wp_unslash( $_POST['sets_data_json'] ) : '[]';
        $sets_data = json_decode( $sets_data_json, true );
        $notes       = isset( $_POST['notes'] ) ? sanitize_text_field( $_POST['notes'] ) : '';

		if ( $exercise_id <= 0 || !is_array($sets_data) ) wp_send_json_error( 'Invalid exercise or set data.' );

		$today = date( 'Y-m-d' );
        $ok = false;

        // Get exercise name for history
        $exercise_name = $wpdb->get_var( $wpdb->prepare(
            "SELECT exercise_name FROM {$wpdb->prefix}program_exercises WHERE id = %d",
            $exercise_id
        ) );

        // 1. Check for existing master log entry
		$existing_history_id = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$this->history_table} WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
			$user_id, $exercise_id, $today
		) );
        
        $history_id = 0;

        if ( $existing_history_id ) {
            $history_id = intval($existing_history_id);
            // Delete old set data first
            $wpdb->delete( $this->set_table, array( 'history_id' => $history_id ), array( '%d' ) );
            // Update master log
            $wpdb->update(
                $this->history_table,
                array(
                    'notes'        => $notes,
                    'completed_at' => current_time( 'mysql' )
                ),
                array( 'id' => $history_id, 'user_id' => $user_id ),
                array( '%s', '%s' ),
                array( '%d', '%d' )
            );
        } else {
            // 2. Insert new master log entry
            $inserted = $wpdb->insert(
                $this->history_table,
                array(
                    'user_id'      => $user_id,
                    'program_id'   => $program_id,
                    'muscle_group' => $muscle,
                    'exercise_id'  => $exercise_id,
                    'exercise_name'=> $exercise_name,
                    'notes'        => $notes,
                    'completed_at' => current_time( 'mysql' )
                ),
                array( '%d', '%d', '%s', '%d', '%s', '%s', '%s' )
            );
            
            if ($inserted) {
                $history_id = $wpdb->insert_id;
            } else {
                wp_send_json_error( 'Database error inserting history log: ' . $wpdb->last_error );
            }
        }
        
        if ($history_id) {
            // 3. Insert new set data
            $sets_ok = true;
            foreach ($sets_data as $set) {
                $set_number = intval($set['set_number']);
                $weight = floatval($set['weight']);
                $reps = intval($set['reps']);
                
                if ($set_number > 0) {
                    $insert_set = $wpdb->insert(
                        $this->set_table,
                        array(
                            'history_id' => $history_id,
                            'set_number' => $set_number,
                            'weight_kg'  => $weight,
                            'reps_done'  => $reps
                        ),
                        array( '%d', '%d', '%f', '%d' )
                    );
                    if (!$insert_set) {
                        $sets_ok = false;
                        break; 
                    }
                }
            }

            if ($sets_ok) {
                $ok = true;
            } else {
                wp_send_json_error( 'Database error inserting set data.' );
            }
        }

		if ( $ok ) wp_send_json_success();
		wp_send_json_error( 'Logging failed.' );
	}
    
    // delete today's exercise log
	public function ajax_delete_exercise_log() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$exercise_id = isset( $_POST['exercise_id'] ) ? intval( $_POST['exercise_id'] ) : 0;
		if ( $exercise_id <= 0 ) wp_send_json_error( 'Invalid exercise' );

		$today = date( 'Y-m-d' );
        
        // Find the history ID
        $history_id = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$this->history_table} WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
			$user_id, $exercise_id, $today
		) );

        if (!$history_id) wp_send_json_error( 'Log entry not found.' );

        // 1. Delete set data
        $wpdb->delete( $this->set_table, array( 'history_id' => $history_id ), array( '%d' ) );

        // 2. Delete master log
		$deleted = $wpdb->delete( $this->history_table, array( 'id' => $history_id, 'user_id' => $user_id ), array( '%d', '%d' ) );
        
        if ( $deleted !== false ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Delete failed.' );
		}
	}

	// history (top 50) - MODIFIED FOR SET LOGGING AGGREGATION
	public function ajax_get_history() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$ex_table = $wpdb->prefix . 'program_exercises';

        // Fetch history entries and aggregate sets/reps on the fly
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 
                    h.id, 
                    h.completed_at, 
                    h.notes, 
                    e.exercise_name,
                    COUNT(s.id) as sets_done,
                    SUM(s.reps_done) as reps_done
				 FROM {$this->history_table} h
				 LEFT JOIN {$ex_table} e ON h.exercise_id = e.id
                 LEFT JOIN {$this->set_table} s ON h.id = s.history_id
				 WHERE h.user_id = %d
                 GROUP BY h.id, e.exercise_name, h.completed_at, h.notes
				 ORDER BY h.completed_at DESC
				 LIMIT 50",
				$user_id
			)
		);

		wp_send_json( $rows );
	}

	// graph data (aggregate) - MODIFIED FOR SET LOGGING AGGREGATION
	public function ajax_get_graph() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

		$ex_table = $wpdb->prefix . 'program_exercises';

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 
                    e.exercise_name, 
                    COUNT(s.id) as total_sets, 
                    SUM(s.reps_done) as total_reps
				 FROM {$this->history_table} h
				 LEFT JOIN {$ex_table} e ON h.exercise_id = e.id
                 LEFT JOIN {$this->set_table} s ON h.id = s.history_id
				 WHERE h.user_id = %d
				 GROUP BY h.exercise_id, e.exercise_name
				 ORDER BY total_sets DESC",
				$user_id
			)
		);

		wp_send_json( $rows );
	}

	// ... (other AJAX methods for calendar, coach features remain the same as in your working version)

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

		$deleted = $wpdb->delete( $table_schedules, array( 'id' => $event_id, 'user_id' => $user_id ), array( '%d', '%d' ) );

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

	// ... (other coach AJAX methods remain the same as in your working version)

}

// Initialize plugin
new SunnoFitness_Pro();