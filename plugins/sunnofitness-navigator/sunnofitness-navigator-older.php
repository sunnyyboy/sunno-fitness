<?php
/**
 * Plugin Name: SunnoFitness 3-Level Workout Navigator
 * Description: Simple 3-level navigation system for workout tracking - Programs → Muscle Groups → Exercises
 * Version: 1.0
 * Author: Your Name
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SunnoFitness_Navigator {

    /** DB table for exercise history */
    private $history_table;
    
    /** DB table for set-by-set logging */
    private $set_table;

	/** Constructor */
	public function __construct() {
		global $wpdb;
        $this->history_table = $wpdb->prefix . 'exercise_history';
        $this->set_table = $wpdb->prefix . 'exercise_sets';

		// Activation
		register_activation_hook( __FILE__, array( $this, 'on_activate' ) );

		// Init
		add_action( 'init', array( $this, 'init' ) );

		// Enqueue assets
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Shortcode
		add_shortcode( 'workout_navigator', array( $this, 'shortcode_navigator' ) );

		// AJAX endpoints
		add_action( 'wp_ajax_get_todays_exercises', array( $this, 'ajax_get_todays_exercises' ) );
		add_action( 'wp_ajax_log_exercise', array( $this, 'ajax_log_exercise' ) );
		add_action( 'wp_ajax_delete_exercise_log', array( $this, 'ajax_delete_exercise_log' ) );
	}

	/**
	 * Activation: create tables if needed
	 */
	public function on_activate() {
		$this->create_history_table();
		$this->create_set_table();
	}

	/**
	 * Create exercise history table if missing
	 */
	private function create_history_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		// Check if table exists
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$this->history_table}'");
		
		if (!$table_exists) {
			$sql = "CREATE TABLE {$this->history_table} (
				id mediumint(9) NOT NULL AUTO_INCREMENT,
				user_id mediumint(9) NOT NULL,
				program_id mediumint(9) DEFAULT 0,
				muscle_group varchar(100) DEFAULT '',
				exercise_id mediumint(9) NOT NULL,
				exercise_name varchar(255) NOT NULL,
				sets_done smallint(5) DEFAULT 0,
				reps_done smallint(5) DEFAULT 0,
				notes text,
				completed_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY exercise_id (exercise_id),
				KEY completed_at (completed_at)
			) $charset_collate;";

			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}
	}

	/**
	 * Create set-by-set logging table if missing
	 */
	private function create_set_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		// Check if table exists
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$this->set_table}'");
		
		if (!$table_exists) {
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
		} else {
			// Check if created_at column exists, add if missing
			$column_exists = $wpdb->get_var("SHOW COLUMNS FROM {$this->set_table} LIKE 'created_at'");
			if (!$column_exists) {
				$wpdb->query("ALTER TABLE {$this->set_table} ADD COLUMN created_at datetime DEFAULT CURRENT_TIMESTAMP");
			}
		}
	}

	public function init() {
		// Nothing for now
	}

	public function enqueue_assets() {
		// Only load CSS, no external dependencies
		$css = $this->get_css();
		wp_add_inline_style( 'wp-block-library', $css );
		add_action( 'wp_footer', array( $this, 'output_inline_js' ), 20 );
	}

	public function output_inline_js() {
		$inline_js = $this->build_inline_js();
		echo '<script type="text/javascript">' . $inline_js . '</script>';
	}

	private function get_css() {
		return "
		.sunnofitness-navigator { 
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
			max-width: 1200px;
			margin: 0 auto;
			padding: 20px;
		}
		
		.sunnofitness-navigator h3 {
			color: #1e1e1e;
			margin-bottom: 20px;
			font-size: 24px;
			font-weight: 600;
		}
		
		/* Horizontal Card Layout */
		.sf-level-container {
			display: flex;
			flex-wrap: nowrap;
			overflow-x: auto;
			gap: 15px;
			padding: 10px 5px;
			-webkit-overflow-scrolling: touch;
		}
		
		.sf-level-card { 
			background: #1e1e1e;
			color: white; 
			border: 1px solid #333;
			padding: 20px;
			border-radius: 12px;
			box-shadow: 0 4px 10px rgba(0,0,0,0.2);
			transition: transform 0.2s, box-shadow 0.2s;
			cursor: pointer;
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			min-width: 280px;
			height: 140px;
			flex-shrink: 0;
		}
		
		.sf-level-card:hover {
			transform: translateY(-2px);
			box-shadow: 0 6px 15px rgba(0,0,0,0.3);
		}
		
		.sf-level-card .card-content {
			flex: 1;
			width: 100%;
		}
		
		.sf-level-card .card-title {
			font-size: 18px;
			font-weight: bold;
			margin-bottom: 8px;
			line-height: 1.2;
		}
		
		.sf-level-card .card-subtitle {
			font-size: 13px;
			color: #aaa;
			display: block;
			margin-bottom: 10px;
		}
		
		.sf-level-card .card-meta {
			margin-top: 8px;
		}
		
		.sf-level-card .card-meta span {
			background: #007cba;
			color: white;
			padding: 3px 6px;
			border-radius: 4px;
			font-size: 11px;
			margin-right: 6px;
		}
		
		.sf-level-card .card-status {
			align-self: flex-end;
			font-size: 16px;
			margin-top: 5px;
		}
		
		/* Exercise Cards - Set by Set */
		.sf-exercise-card {
			background: white;
			color: #1e1e1e;
			border: 1px solid #ddd;
			padding: 20px;
			margin-bottom: 20px;
			border-radius: 8px;
			box-shadow: 0 2px 5px rgba(0,0,0,0.1);
		}
		
		.sf-exercise-card.done {
			background: #e8ffe8;
		}
		
		.sf-exercise-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 20px;
			padding-bottom: 15px;
			border-bottom: 2px solid #f0f0f0;
		}
		
		.sf-exercise-name {
			font-size: 20px;
			font-weight: bold;
			color: #1e1e1e;
		}
		
		.sf-exercise-target {
			font-size: 16px;
			color: #666;
			background: #f8f9fa;
			padding: 8px 12px;
			border-radius: 6px;
		}
		
		/* Sets Grid */
		.sf-sets-grid {
			display: grid;
			grid-template-columns: 80px 1fr 1fr;
			gap: 12px;
			margin-bottom: 20px;
			align-items: center;
		}
		
		.sf-sets-header {
			font-weight: bold;
			color: #333;
			padding: 10px 0;
			border-bottom: 1px solid #e0e0e0;
		}
		
		.sf-set-row {
			display: contents;
		}
		
		.sf-set-number {
			font-weight: bold;
			color: #555;
			text-align: center;
			padding: 8px;
			background: #f8f9fa;
			border-radius: 4px;
		}
		
		.sf-set-input {
			padding: 10px;
			border: 2px solid #e0e0e0;
			border-radius: 6px;
			font-size: 14px;
			text-align: center;
			transition: border-color 0.2s;
		}
		
		.sf-set-input:focus {
			outline: none;
			border-color: #007cba;
		}
		
		.sf-set-input.weight {
			background: #fff9e6;
		}
		
		.sf-set-input.reps {
			background: #e6f7ff;
		}
		
		.sf-set-input.completed {
			background: #e8ffe8;
			border-color: #28a745;
		}
		
		.sf-log-button {
			padding: 12px 24px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			font-size: 14px;
			font-weight: 500;
			transition: all 0.2s;
			margin-right: 10px;
		}
		
		.sf-log-button.done {
			background: #d9534f;
			color: white;
		}
		
		.sf-log-button.not-done {
			background: #28a745;
			color: white;
		}
		
		.sf-log-button:hover {
			opacity: 0.9;
			transform: translateY(-1px);
		}
		
		.sf-save-sets-button {
			background: #007cba;
			color: white;
			padding: 10px 20px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			font-size: 14px;
			margin-right: 10px;
		}
		
		.sf-save-sets-button:hover {
			background: #005a87;
		}
		
		.sf-back-button {
			padding: 10px 20px;
			background: #555;
			color: white;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			margin-bottom: 20px;
			font-size: 14px;
		}
		
		.sf-back-button:hover {
			background: #666;
		}
		
		.sf-exercises-container {
			width: 100%;
		}
		
		.sf-exercise-actions {
			display: flex;
			justify-content: flex-end;
			align-items: center;
			gap: 10px;
			margin-top: 15px;
		}
		
		.sf-loading {
			text-align: center;
			padding: 40px;
			color: #666;
			font-size: 16px;
		}
		
		.sf-error {
			text-align: center;
			padding: 40px;
			color: #d9534f;
			font-size: 16px;
		}
		
		.sf-empty {
			text-align: center;
			padding: 40px;
			color: #666;
			font-size: 16px;
		}
		";
	}

	private function build_inline_js() {
		$ajax_url = esc_url( admin_url( 'admin-ajax.php' ) );

		$js = <<<JS
(function(){
    const ajaxUrl = '{$ajax_url}';

    // Global storage for schedule data
    let sfScheduleData = {};

    // --------- 3-LEVEL NAVIGATION SYSTEM ----------
    function loadWorkouts() {
        const programsView = document.getElementById('sf-programs-view');
        if (!programsView) return;
        
        showLoading(programsView, 'Loading today workouts...');
        hideElement('sf-muscles-view');
        hideElement('sf-exercises-view');

        fetch(ajaxUrl + '?action=get_todays_exercises')
        .then(r => r.json())
        .then(function(response){
            console.log('API Response:', response);
            
            if (!response || !response.success) {
                showEmpty(programsView, 'No workouts scheduled for today.');
                return;
            }

            const programs = response.data;
            sfScheduleData = programs;

            if (!programs || programs.length === 0) {
                showEmpty(programsView, 'No workouts scheduled for today.');
                return;
            }

            displayPrograms(programsView, programs);
        })
        .catch(function(error){
            console.error('Error loading workouts:', error);
            showError(programsView, 'Error loading today workouts.');
        });
    }

    function displayPrograms(container, programs) {
        container.innerHTML = '';
        container.className = 'sf-level-container';
        
        programs.forEach(function(program){
            const programId = program.id;
            const programName = program.name || 'Program ' + programId;
            
            // Calculate completion stats
            let totalExercises = 0;
            let completedExercises = 0;
            
            if (program.muscles) {
                Object.keys(program.muscles).forEach(mg => {
                    if (program.muscles[mg].exercises && Array.isArray(program.muscles[mg].exercises)) {
                        program.muscles[mg].exercises.forEach(ex => {
                            totalExercises++;
                            if (ex.done) completedExercises++;
                        });
                    }
                });
            }
            
            const card = document.createElement('div');
            card.className = 'sf-level-card';
            card.innerHTML = 
                '<div class="card-content">' +
                    '<div class="card-title">' + programName + '</div>' +
                    '<span class="card-subtitle">' + totalExercises + ' Exercises - ' + completedExercises + ' Completed</span>' +
                    '<div class="card-meta">' +
                        '<span>' + (program.muscles ? Object.keys(program.muscles).length : 0) + ' Muscle Groups</span>' +
                    '</div>' +
                '</div>' +
                '<div class="card-status">' + (completedExercises === totalExercises && totalExercises > 0 ? '✅' : '') + '</div>';

            card.addEventListener('click', function(){
                showMuscleGroups(programId, program);
            });

            container.appendChild(card);
        });
    }

    function showMuscleGroups(programId, programData) {
        hideElement('sf-programs-view');
        hideElement('sf-exercises-view');
        
        const musclesView = document.getElementById('sf-muscles-view');
        const musclesTitle = document.getElementById('sf-muscles-title');
        const musclesContainer = document.getElementById('sf-muscles-container');

        musclesTitle.textContent = programData.name || 'Program ' + programId;
        musclesContainer.innerHTML = '';

        if (!programData.muscles) {
            showEmpty(musclesContainer, 'No muscle groups scheduled for today.');
            showElement(musclesView);
            return;
        }

        musclesContainer.className = 'sf-level-container';
        
        Object.keys(programData.muscles).forEach(function(mg){
            const muscleData = programData.muscles[mg];
            if (!muscleData.exercises || !Array.isArray(muscleData.exercises)) return;
            
            const totalEx = muscleData.exercises.length;
            const doneEx = muscleData.exercises.filter(ex => ex.done).length;
            
            const card = document.createElement('div');
            card.className = 'sf-level-card';
            card.innerHTML = 
                '<div class="card-content">' +
                    '<div class="card-title">' + mg + '</div>' +
                    '<span class="card-subtitle">' + totalEx + ' Exercises - ' + doneEx + ' Completed</span>' +
                '</div>' +
                '<div class="card-status">' + (doneEx === totalEx && totalEx > 0 ? '✅' : '') + '</div>';
            
            card.addEventListener('click', function(){
                showExercises(programId, mg, muscleData);
            });
            
            musclesContainer.appendChild(card);
        });
        
        showElement(musclesView);
    }

    function showExercises(programId, muscleGroup, muscleData) {
        hideElement('sf-programs-view');
        hideElement('sf-muscles-view');
        
        const exercisesView = document.getElementById('sf-exercises-view');
        const exercisesTitle = document.getElementById('sf-exercises-title');
        const exercisesContainer = document.getElementById('sf-exercises-container');

        exercisesTitle.textContent = muscleGroup + ' Exercises';
        exercisesContainer.innerHTML = '';
        
        if (!muscleData.exercises || !Array.isArray(muscleData.exercises)) {
            showEmpty(exercisesContainer, 'No exercises found for this muscle group.');
            showElement(exercisesView);
            return;
        }
        
        exercisesContainer.className = 'sf-exercises-container';
        
        muscleData.exercises.forEach(function(ex){
            const exCard = document.createElement('div');
            exCard.className = 'sf-exercise-card' + (ex.done ? ' done' : '');
            
            // Create sets grid
            let setsHtml = '';
            const totalSets = ex.sets || 0;
            const targetReps = ex.reps || 0;
            
            // Header row
            setsHtml += '<div class="sf-sets-grid">';
            setsHtml += '<div class="sf-sets-header">Set</div>';
            setsHtml += '<div class="sf-sets-header">Weight (kg)</div>';
            setsHtml += '<div class="sf-sets-header">Reps</div>';
            
            // Set rows - EACH SET CAN HAVE DIFFERENT WEIGHTS AND REPS!
            for (let i = 1; i <= totalSets; i++) {
                const setData = ex.sets_data ? ex.sets_data.find(s => parseInt(s.set_number) === i) : null;
                const weight = setData ? setData.weight_kg : '';
                const reps = setData ? setData.reps_done : targetReps;
                
                setsHtml += '<div class="sf-set-row">';
                setsHtml += '<div class="sf-set-number">' + i + '</div>';
                setsHtml += '<input type="number" step="0.5" min="0" class="sf-set-input weight" data-set="' + i + '" value="' + weight + '" placeholder="0.0">';
                setsHtml += '<input type="number" min="0" class="sf-set-input reps" data-set="' + i + '" value="' + reps + '" placeholder="' + targetReps + '">';
                setsHtml += '</div>';
            }
            setsHtml += '</div>';
            
            exCard.innerHTML = 
                '<div class="sf-exercise-header">' +
                    '<div class="sf-exercise-name">' + (ex.exercise_name || 'Exercise') + '</div>' +
                    '<div class="sf-exercise-target">Target: ' + totalSets + ' x ' + targetReps + '</div>' +
                '</div>' +
                setsHtml +
                '<div class="sf-exercise-actions">' +
                    '<button class="sf-save-sets-button" data-ex-id="' + ex.id + '" data-program-id="' + programId + '" data-muscle="' + muscleGroup + '">Save Sets</button>' +
                    '<button class="sf-log-button ' + (ex.done ? 'done' : 'not-done') + '" ' +
                        'data-ex-id="' + ex.id + '" data-program-id="' + programId + '" data-muscle="' + muscleGroup + '">' +
                        (ex.done ? 'Mark Undone' : 'Mark Done') +
                    '</button>' +
                '</div>';
            
            exercisesContainer.appendChild(exCard);
        });

        showElement(exercisesView);
        
        // Add click handlers
        exercisesContainer.querySelectorAll('.sf-save-sets-button').forEach(btn => {
            btn.addEventListener('click', function() {
                saveExerciseSets(this);
            });
        });
        
        exercisesContainer.querySelectorAll('.sf-log-button').forEach(btn => {
            btn.addEventListener('click', function() {
                const exId = this.dataset.exId;
                const isDone = this.textContent.trim() === 'Mark Undone';
                toggleExerciseLog(exId, isDone, this);
            });
        });
    }

    function saveExerciseSets(button) {
        const exId = button.dataset.exId;
        const programId = button.dataset.programId;
        const muscleGroup = button.dataset.muscle;
        const exerciseCard = button.closest('.sf-exercise-card');
        
        // Collect set data - EACH SET CAN HAVE DIFFERENT VALUES!
        const setsData = [];
        const weightInputs = exerciseCard.querySelectorAll('.sf-set-input.weight');
        const repsInputs = exerciseCard.querySelectorAll('.sf-set-input.reps');
        
        for (let i = 0; i < weightInputs.length; i++) {
            const setNumber = i + 1;
            const weight = parseFloat(weightInputs[i].value) || 0;
            const reps = parseInt(repsInputs[i].value) || 0;
            
            // Only include sets that have values
            if (weight > 0 || reps > 0) {
                setsData.push({
                    set_number: setNumber,
                    weight: weight,
                    reps: reps
                });
            }
        }
        
        console.log('Saving sets data:', setsData);
        
        // Send to server
        const formData = new FormData();
        formData.append('action', 'log_exercise');
        formData.append('program_id', programId);
        formData.append('muscle_group', muscleGroup);
        formData.append('exercise_id', exId);
        formData.append('sets_data_json', JSON.stringify(setsData));
        formData.append('notes', 'Saved via set tracker');

        button.textContent = 'Saving...';
        button.disabled = true;

        fetch(ajaxUrl, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res && res.success) {
                button.textContent = 'Saved!';
                button.style.background = '#28a745';
                setTimeout(() => {
                    button.textContent = 'Save Sets';
                    button.style.background = '';
                    button.disabled = false;
                    // Reload to show updated completion status
                    loadWorkouts();
                }, 1500);
            } else {
                alert('Error saving sets: ' + (res.data || 'Unknown error'));
                button.textContent = 'Save Sets';
                button.disabled = false;
            }
        })
        .catch(error => {
            alert('Error saving sets');
            button.textContent = 'Save Sets';
            button.disabled = false;
        });
    }

    function toggleExerciseLog(exerciseId, isCurrentlyDone, button) {
        if (isCurrentlyDone) {
            // Delete log
            var formData = new FormData();
            formData.append('action', 'delete_exercise_log');
            formData.append('exercise_id', exerciseId);

            fetch(ajaxUrl, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    loadWorkouts(); // Reload everything
                } else {
                    alert('Error removing log');
                }
            });
        } else {
            // For marking done without sets, create basic log
            var formData = new FormData();
            formData.append('action', 'log_exercise');
            formData.append('program_id', button.dataset.programId || 0);
            formData.append('muscle_group', button.dataset.muscle || '');
            formData.append('exercise_id', exerciseId);
            formData.append('sets', 1);
            formData.append('reps', 1);
            formData.append('notes', 'Marked done via workout navigator');

            fetch(ajaxUrl, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    loadWorkouts(); // Reload everything
                } else {
                    alert('Error logging exercise');
                }
            });
        }
    }

    // --------- NAVIGATION HELPERS ----------
    function showElement(elementId) {
        const element = typeof elementId === 'string' ? document.getElementById(elementId) : elementId;
        if (element) element.style.display = 'block';
    }

    function hideElement(elementId) {
        const element = typeof elementId === 'string' ? document.getElementById(elementId) : elementId;
        if (element) element.style.display = 'none';
    }

    function showLoading(container, message) {
        container.innerHTML = '<div class="sf-loading">' + (message || 'Loading...') + '</div>';
    }

    function showError(container, message) {
        container.innerHTML = '<div class="sf-error">' + (message || 'Error loading data') + '</div>';
    }

    function showEmpty(container, message) {
        container.innerHTML = '<div class="sf-empty">' + (message || 'No data available') + '</div>';
    }

    // --------- BACK BUTTON HANDLERS ----------
    function setupBackButtons() {
        // Back to programs
        const backToPrograms = document.getElementById('sf-back-to-programs');
        if (backToPrograms) {
            backToPrograms.addEventListener('click', function() {
                hideElement('sf-muscles-view');
                showElement('sf-programs-view');
            });
        }
        
        // Back to muscles
        const backToMuscles = document.getElementById('sf-back-to-muscles');
        if (backToMuscles) {
            backToMuscles.addEventListener('click', function() {
                hideElement('sf-exercises-view');
                showElement('sf-muscles-view');
            });
        }
    }

    // --------- INITIALIZATION ----------
    document.addEventListener('DOMContentLoaded', function(){
        // Setup back buttons
        setupBackButtons();
        
        // Load workouts if navigator is present
        if (document.getElementById('sf-programs-view')) {
            loadWorkouts();
        }
    });

})();
JS;

		return $js;
	}

	/* ==================== SHORTCODE ==================== */

	public function shortcode_navigator() {
		if ( ! is_user_logged_in() ) {
			return '<div class="sunnofitness-navigator"><p>Please log in to view your workouts.</p></div>';
		}
		
		ob_start(); 
		?>
		<div class="sunnofitness-navigator">
			<h3>Today's Workouts</h3>
			
			<!-- Level 1: Programs -->
			<div id="sf-programs-view"></div>

			<!-- Level 2: Muscle Groups -->
			<div id="sf-muscles-view" style="display:none;">
				<button id="sf-back-to-programs" class="sf-back-button">← Back to Programs</button>
				<h4 id="sf-muscles-title"></h4>
				<div id="sf-muscles-container"></div>
			</div>

			<!-- Level 3: Exercises -->
			<div id="sf-exercises-view" style="display:none;">
				<button id="sf-back-to-muscles" class="sf-back-button">← Back to Muscle Groups</button>
				<h4 id="sf-exercises-title"></h4>
				<div id="sf-exercises-container"></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ==================== AJAX HANDLERS ==================== */

	/**
	 * Get today's scheduled exercises with set data
	 */
	public function ajax_get_todays_exercises() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			wp_send_json_error( 'Not logged in' );
		}

		$today = date( 'Y-m-d' );
		$schedules_table = $wpdb->prefix . 'user_schedules';
		$exercises_table = $wpdb->prefix . 'program_exercises';
		$programs_table = $wpdb->prefix . 'training_programs';

		// Get today's scheduled items
		$schedules = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, program_id, muscle_group FROM {$schedules_table} 
				 WHERE user_id = %d AND schedule_date = %s",
				$user_id, $today
			), ARRAY_A
		);

		if ( ! $schedules ) {
			wp_send_json_success( array() );
		}

		$output = array();
		
		foreach ( $schedules as $s ) {
			$program_id = $s['program_id'];
			$muscle_group = $s['muscle_group'];
			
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
					'schedule_id' => $s['id'],
					'exercises' => []
				];
			}

			// Get exercises for this scheduled muscle group
			$exercises = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, exercise_name, sets, reps, post_id FROM {$exercises_table} 
					 WHERE program_id = %d AND muscle_group = %s",
					$program_id, $muscle_group
				), ARRAY_A
			);
			
			if ( $exercises ) {
				foreach ( $exercises as $r ) {
					// Check if exercise is done today and get set data
					$history = $wpdb->get_row( $wpdb->prepare(
						"SELECT id FROM {$this->history_table} 
						 WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
						$user_id, $r['id'], $today
					), ARRAY_A );
					
					$r['done'] = (bool) $history;
					$r['sets_data'] = [];
					
					if ($history) {
						$history_id = $history['id'];
						// Get set data - EACH SET CAN HAVE DIFFERENT WEIGHTS AND REPS!
						$sets_data = $wpdb->get_results( $wpdb->prepare(
							"SELECT set_number, weight_kg, reps_done FROM {$this->set_table} 
							 WHERE history_id = %d ORDER BY set_number ASC",
							$history_id
						), ARRAY_A );
						$r['sets_data'] = $sets_data;
					}
					
					$output[$program_id]['muscles'][$muscle_group]['exercises'][] = $r;
				}
			}
		}

		// Convert to indexed array
		$final_output = array_values($output);
		wp_send_json_success( $final_output );
	}

	/**
	 * Log exercise with set data - SUPPORTS DIFFERENT WEIGHTS/REPS PER SET!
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

		if ( $exercise_id <= 0 ) wp_send_json_error( 'Invalid exercise' );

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
            // 3. Insert new set data - EACH SET CAN HAVE DIFFERENT WEIGHTS AND REPS!
            $sets_ok = true;
            foreach ($sets_data as $set) {
                $set_number = intval($set['set_number']);
                $weight = floatval($set['weight']);
                $reps = intval($set['reps']);
                
                if ($set_number > 0 && ($weight > 0 || $reps > 0)) {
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

	/**
	 * Delete exercise log
	 */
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
}

// Initialize plugin
new SunnoFitness_Navigator();