<?php
/**
 * Plugin Name: SunnoFitness Program Builder (Card-Based)
 * Description: Card-based program and exercise builder with horizontal scrolling layout. Connected to workout navigator data.
 * Version: 1.0
 * Author: Your Name
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SunnoFitness_CardBuilder {

    /** DB table for training programs */
    private $programs_table;
    
    /** DB table for exercises within programs */
    private $exercises_table;
    
    /** DB table for muscle groups */
    private $muscle_groups_table;
    
    /** DB table for exercise photos */
    private $exercise_photos_table;
    
    /** DB table for muscle group photos */
    private $muscle_photos_table;

	/** Constructor */
	public function __construct() {
		global $wpdb;
        $this->programs_table = $wpdb->prefix . 'training_programs'; 
        $this->exercises_table = $wpdb->prefix . 'program_exercises'; 
        $this->muscle_groups_table = $wpdb->prefix . 'muscle_groups';
        $this->exercise_photos_table = $wpdb->prefix . 'exercise_photos';
        $this->muscle_photos_table = $wpdb->prefix . 'muscle_group_photos';

		// Activation
		register_activation_hook( __FILE__, array( $this, 'on_activate' ) );

		// Init
		add_action( 'init', array( $this, 'init' ) );

		// Enqueue assets - FED COMPATIBLE
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets_fed' ) );

		// Shortcodes
		add_shortcode( 'card_program_builder', array( $this, 'shortcode_card_builder' ) );

        // AJAX endpoints
		add_action( 'wp_ajax_cb_get_programs', array( $this, 'ajax_get_programs' ) );
        add_action( 'wp_ajax_cb_get_exercises', array( $this, 'ajax_get_exercises' ) );
		add_action( 'wp_ajax_cb_save_program', array( $this, 'ajax_save_program' ) );
        add_action( 'wp_ajax_cb_delete_program', array( $this, 'ajax_delete_program' ) );
        add_action( 'wp_ajax_cb_create_exercise', array( $this, 'ajax_create_exercise' ) );
        add_action( 'wp_ajax_cb_add_exercise_to_program', array( $this, 'ajax_add_exercise_to_program' ) );
        add_action( 'wp_ajax_cb_remove_exercise_from_program', array( $this, 'ajax_remove_exercise_from_program' ) );
        add_action( 'wp_ajax_cb_get_program_exercises', array( $this, 'ajax_get_program_exercises' ) );
        add_action( 'wp_ajax_cb_get_exercise_photo', array( $this, 'ajax_get_exercise_photo' ) );
        add_action( 'wp_ajax_cb_get_muscle_photo', array( $this, 'ajax_get_muscle_photo' ) );
	}

	/**
	 * Activation: create tables if needed
	 */
	public function on_activate() {
		$this->create_programs_table();
        $this->create_program_exercises_table();
        $this->create_muscle_groups_table();
        // Photos tables should already exist from main plugin
	}

    /**
	 * Create programs table if missing
	 */
	private function create_programs_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
        $table_name = $this->programs_table;
		
		if ( $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") != $table_name ) {
			$sql = "CREATE TABLE {$table_name} (
				id mediumint(9) NOT NULL AUTO_INCREMENT,
				name varchar(255) NOT NULL,
                difficulty varchar(50) DEFAULT 'Medium',
                description text,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id)
			) $charset_collate;";

			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}
	}
    
    /**
	 * Create program exercises table if missing
	 */
	private function create_program_exercises_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
        $table_name = $this->exercises_table;
		
		if ( $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") != $table_name ) {
			$sql = "CREATE TABLE {$table_name} (
				id mediumint(9) NOT NULL AUTO_INCREMENT,
				program_id mediumint(9) NOT NULL,
				exercise_name varchar(255) NOT NULL,
				muscle_group varchar(100) NOT NULL,
				sets smallint(5) DEFAULT 0,
				reps smallint(5) DEFAULT 0,
				post_id mediumint(9) DEFAULT NULL, 
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY program_id (program_id),
				KEY muscle_group (muscle_group)
			) $charset_collate;";

			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}
	}

    /**
	 * Create muscle groups table
	 */
	private function create_muscle_groups_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
        $table_name = $this->muscle_groups_table;
		
		if ( $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") != $table_name ) {
			$sql = "CREATE TABLE {$table_name} (
				id mediumint(9) NOT NULL AUTO_INCREMENT,
				group_name varchar(100) NOT NULL,
				exercise_name varchar(255) NOT NULL,
				PRIMARY KEY  (id)
			) $charset_collate;";

			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
            
            // Populate default muscle groups and exercises
            $this->populate_default_muscle_groups();
        }
	}
    
    /**
     * Populate default muscle groups and exercises
     */
    private function populate_default_muscle_groups() {
        global $wpdb;
        $table = $this->muscle_groups_table;
        
        $default_data = array(
            'Arms' => array('Bicep Curl', 'Tricep Extension', 'Hammer Curl'),
            'Back' => array('Pull Ups', 'Barbell Row', 'Lat Pulldown'),
            'Chest' => array('Incline Dumbbell Press', 'Push Ups', 'Bench Press'),
            'Core' => array('Crunches', 'Russian Twist', 'Plank'),
            'Legs' => array('Leg Press', 'Lunges', 'Squat'),
            'Shoulders' => array('Overhead Press', 'Lateral Raise')
        );
        
        // Check if data already exists
        $existing_count = $wpdb->get_var("SELECT COUNT(*) FROM $table");
        
        if ($existing_count == 0) {
            foreach ($default_data as $group => $exercises) {
                foreach ($exercises as $exercise) {
                    $wpdb->insert(
                        $table,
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

	public function init() {
		// Nothing for now
	}

	public function enqueue_assets_fed() {
		// Only load CSS inline for FED compatibility
		$css = $this->get_css();
		wp_add_inline_style( 'wp-block-library', $css );
		
		// Output JS in footer with FED compatibility
		add_action( 'wp_footer', array( $this, 'output_inline_js_fed' ), 20 );
	}

	/**
	 * CSS for card-based builder
	 */
		/**
	 * CSS for card-based builder
	 */
		/**
	 * CSS for card-based builder
	 */
	private function get_css() {
		return "
		.sunnofitness-cardbuilder { 
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
			max-width: 1400px;
			margin: 0 auto;
			padding: 20px;
		}
		
		.sunnofitness-cardbuilder h3 {
			color: #1e1e1e;
			margin-bottom: 20px;
			font-size: 24px;
			font-weight: 600;
		}
		
		/* Horizontal Card Layout */
		.cb-level-container {
			display: flex;
			flex-wrap: nowrap;
			overflow-x: auto;
			gap: 15px;
			padding: 10px 5px;
			margin-bottom: 30px;
			-webkit-overflow-scrolling: touch;
		}
		
		/* Black scrollbar for Chrome, Safari and Opera */
		.cb-level-container::-webkit-scrollbar {
			height: 8px;
		}
		
		.cb-level-container::-webkit-scrollbar-track {
			background: #1e1e1e;
			border-radius: 4px;
		}
		
		.cb-level-container::-webkit-scrollbar-thumb {
			background: #333;
			border-radius: 4px;
		}
		
		.cb-level-container::-webkit-scrollbar-thumb:hover {
			background: #555;
		}
		
		/* Black scrollbar for Firefox */
		.cb-level-container {
			scrollbar-width: thin;
			scrollbar-color: #333 #1e1e1e;
		}
		
		.cb-level-card { 
			background: #1e1e1e;
			color: white; 
			border: 1px solid #333;
			padding: 0;
			border-radius: 12px;
			box-shadow: 0 4px 10px rgba(0,0,0,0.2);
			transition: transform 0.2s, box-shadow 0.2s;
			cursor: pointer;
			display: flex;
			flex-direction: column;
			min-width: 280px;
			height: 200px;
			flex-shrink: 0;
			position: relative;
			overflow: hidden;
		}
		
		.cb-level-card:hover {
			transform: translateY(-2px);
			box-shadow: 0 6px 15px rgba(0,0,0,0.3);
		}
		
		.cb-level-card .card-content {
			flex: 1;
			display: flex;
			flex-direction: column;
			height: 100%;
			position: relative;
		}
		
		/* Image Container - Scaled image behind text */
		.cb-card-image-container {
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			display: flex;
			align-items: center;
			justify-content: center;
			overflow: hidden;
			z-index: 1;
		}
		
		.cb-card-image-container img {
			width: 120%;
			height: 120%;
			object-fit: cover;
			opacity: 0.7;
			transition: all 0.3s ease;
			filter: brightness(0.8);
		}
		
		.cb-level-card:hover .cb-card-image-container img {
			transform: scale(1.1);
			opacity: 0.8;
		}
		
		.cb-card-image-container .image-placeholder {
			width: 100%;
			height: 100%;
			background: rgba(255,255,255,0.1);
			display: flex;
			align-items: center;
			justify-content: center;
			color: rgba(255,255,255,0.7);
		}
		
		.cb-card-image-container .image-placeholder .dashicons {
			font-size: 50px;
			width: 50px;
			height: 50px;
		}
		
		/* Text Overlay - Appears in front of image */
		.cb-card-text-overlay {
			position: relative;
			z-index: 2;
			flex: 1;
			display: flex;
			flex-direction: column;
			justify-content: flex-end;
			padding: 20px;
			background: linear-gradient(transparent 0%, rgba(0,0,0,0.8) 50%);
		}
		
		.cb-level-card .card-title {
			font-size: 18px;
			font-weight: bold;
			margin-bottom: 8px;
			line-height: 1.2;
			text-align: center;
			text-shadow: 1px 1px 3px rgba(0,0,0,0.8);
		}
		
		.cb-level-card .card-subtitle {
			font-size: 13px;
			color: #e0e0e0;
			display: block;
			margin-bottom: 10px;
			text-align: center;
			text-shadow: 1px 1px 2px rgba(0,0,0,0.8);
		}
		
		.cb-level-card .card-meta {
			margin-top: 8px;
			text-align: center;
		}
		
		.cb-level-card .card-meta span {
			background: #333;
			color: white;
			padding: 4px 8px;
			border-radius: 4px;
			font-size: 11px;
			margin: 0 2px;
			display: inline-block;
		}
		
		.cb-level-card .card-status {
			position: absolute;
			top: 10px;
			right: 10px;
			font-size: 16px;
			background: rgba(0,0,0,0.7);
			border-radius: 50%;
			width: 28px;
			height: 28px;
			display: flex;
			align-items: center;
			justify-content: center;
			z-index: 3;
		}

		/* Section Headers */
		.cb-section-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 15px;
			padding-bottom: 10px;
			border-bottom: 2px solid #333;
		}

		.cb-section-header h4 {
			margin: 0;
			color: #1e1e1e;
			font-size: 20px;
		}

		.cb-button {
			background: #333;
			color: white;
			padding: 10px 20px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			font-size: 14px;
			font-weight: 600;
			transition: background 0.2s, transform 0.1s;
		}
		
		.cb-button:hover {
			background: #555;
			transform: translateY(-1px);
		}

		.cb-button.secondary {
			background: #666;
		}
		
		.cb-button.secondary:hover {
			background: #888;
		}

		.cb-button.delete {
			background: #d9534f;
		}
		.cb-button.delete:hover {
			background: #c9302c;
		}

		/* Form Styles */
		.cb-form-overlay {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background: rgba(0,0,0,0.7);
			display: flex;
			align-items: center;
			justify-content: center;
			z-index: 1000;
		}

		.cb-form-container {
			background: #1e1e1e;
			padding: 30px;
			border-radius: 12px;
			box-shadow: 0 10px 30px rgba(0,0,0,0.3);
			width: 90%;
			max-width: 500px;
			max-height: 90vh;
			overflow-y: auto;
			color: white;
		}

		.cb-form-container h4 {
			margin-top: 0;
			margin-bottom: 20px;
			color: white;
			font-size: 24px;
		}

		.cb-form-group {
			margin-bottom: 20px;
		}

		.cb-form-group label {
			display: block;
			margin-bottom: 8px;
			font-weight: 600;
			color: #e0e0e0;
		}

		.cb-form-input {
			width: 100%;
			padding: 12px;
			border: 2px solid #333;
			border-radius: 6px;
			font-size: 16px;
			box-sizing: border-box;
			transition: border-color 0.2s;
			background: #2a2a2a;
			color: white;
		}

		.cb-form-input:focus {
			outline: none;
			border-color: #555;
		}

		.cb-form-select {
			width: 100%;
			padding: 12px;
			border: 2px solid #333;
			border-radius: 6px;
			font-size: 16px;
			background: #2a2a2a;
			color: white;
			box-sizing: border-box;
		}

		.cb-form-row {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 15px;
		}

		.cb-form-actions {
			display: flex;
			gap: 10px;
			justify-content: flex-end;
			margin-top: 25px;
		}

		/* Program Exercises View */
		.cb-program-exercises {
			background: #2a2a2a;
			border-radius: 8px;
			padding: 20px;
			margin-top: 20px;
		}

		.cb-exercise-item {
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 15px;
			background: #333;
			border-radius: 6px;
			margin-bottom: 10px;
			border: 1px solid #444;
			color: white;
		}

		.cb-exercise-info {
			flex: 1;
		}

		.cb-exercise-name {
			font-weight: bold;
			font-size: 16px;
			color: white;
		}

		.cb-exercise-meta {
			font-size: 14px;
			color: #ccc;
			margin-top: 5px;
		}

		.cb-exercise-actions {
			display: flex;
			gap: 10px;
		}

		.cb-small-button {
			padding: 6px 12px;
			font-size: 12px;
			border: none;
			border-radius: 4px;
			cursor: pointer;
			background: #555;
			color: white;
		}

		.cb-small-button:hover {
			background: #666;
		}

		.cb-small-button.delete {
			background: #d9534f;
		}
		
		.cb-small-button.delete:hover {
			background: #c9302c;
		}

		/* Utility */
		.cb-loading {
			text-align: center;
			padding: 40px;
			color: #ccc;
			font-size: 16px;
		}
		
		.cb-error {
			text-align: center;
			padding: 40px;
			color: #d9534f;
			font-size: 16px;
		}
		
		.cb-empty {
			text-align: center;
			padding: 40px;
			color: #ccc;
			font-size: 16px;
		}

		.hidden {
			display: none !important;
		}
		";
	}
	/**
	 * FED-compatible JS output
	 */
	public function output_inline_js_fed() {
		$ajax_url = esc_url( admin_url( 'admin-ajax.php' ) );
		$nonce = wp_create_nonce( 'cb_nonce' );

		$js = <<<JS
jQuery(document).ready(function($) {
    // FED Compatibility: Initialize when content loads
    function initCardBuilder() {
        if (typeof window.cbInitialized === "undefined" && $("#cb-programs-view").length) {
            window.cbInitialized = true;
            window.sfCardBuilderInit();
        }
    }
    
    // Initial load
    setTimeout(initCardBuilder, 100);
    
    // Monitor for FED dynamic content loading
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length > 0) {
                setTimeout(initCardBuilder, 300);
            }
        });
    });
    
    if (document.body) {
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
    // Main card builder functionality
    window.sfCardBuilderInit = function() {
        const ajaxUrl = '{$ajax_url}';
        const nonce = '{$nonce}';

        // Global state
        let currentProgramId = 0;
        let exerciseLibrary = {};
        let currentProgramExercises = [];
        let exercisePhotos = {};
        let musclePhotos = {};

        // --------- MAIN FUNCTIONS ----------
        function loadProgramsAndExercises() {
            showLoading('#cb-programs-view', 'Loading programs...');
            showLoading('#cb-exercises-view', 'Loading exercises...');
            
            // Load programs
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { action: 'cb_get_programs', nonce: nonce },
                success: function(response) {
                    if (response.success && response.data) {
                        // Load muscle photos for programs
                        loadMusclePhotos().then(() => {
                            displayPrograms(response.data);
                        });
                    } else {
                        showError('#cb-programs-view', 'Error loading programs');
                    }
                },
                error: function() {
                    showError('#cb-programs-view', 'AJAX error loading programs');
                }
            });

            // Load exercises
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { action: 'cb_get_exercises', nonce: nonce },
                success: function(response) {
                    if (response.success && response.data) {
                        exerciseLibrary = response.data.exercises;
                        // Load exercise photos
                        loadExercisePhotos().then(() => {
                            displayExercises(response.data.muscle_groups, response.data.exercises);
                        });
                    } else {
                        showError('#cb-exercises-view', 'Error loading exercises');
                    }
                },
                error: function() {
                    showError('#cb-exercises-view', 'AJAX error loading exercises');
                }
            });
        }

        function loadExercisePhotos() {
            return new Promise((resolve) => {
                // We'll load photos on demand for now
                resolve();
            });
        }

        function loadMusclePhotos() {
            return new Promise((resolve) => {
                // We'll load photos on demand for now
                resolve();
            });
        }

        function getExercisePhotoUrl(exerciseName, muscleGroup) {
            // This will be handled via AJAX when needed
            return '';
        }

        function getMusclePhotoUrl(muscleGroup) {
            // This will be handled via AJAX when needed
            return '';
        }

        function displayPrograms(programs) {
            const container = $('#cb-programs-view');
            container.empty();
            
            // Add Create Program card
            const createCard = createProgramCard({
                id: 0,
                name: 'Create New Program',
                exercise_count: 'Click to create',
                is_create: true
            });
            container.append(createCard);
            
            // Add program cards
            programs.forEach(program => {
                const card = createProgramCard(program);
                container.append(card);
            });
        }

        function createProgramCard(program) {
            const card = $('<div class="cb-level-card"></div>');
            const isCreate = program.is_create;
            
            // Get muscle photo for program (use first muscle group if available)
            let imageHtml = '';
            if (isCreate) {
                imageHtml = '<div class="cb-card-image-container"><div class="image-placeholder"><span class="dashicons dashicons-plus-alt"></span></div></div>';
            } else {
                // Try to get a muscle group photo for this program
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: { action: 'cb_get_muscle_photo', nonce: nonce, muscle_group: 'Arms' }, // Default muscle
                    success: function(response) {
                        if (response.success && response.data) {
                            card.find('.cb-card-image-container').html('<img src="' + response.data + '" alt="Program">');
                        }
                    }
                });
                
                imageHtml = '<div class="cb-card-image-container"><div class="image-placeholder"><span class="dashicons dashicons-portfolio"></span></div></div>';
            }
            
            const cardHtml = 
                '<div class="card-content">' +
                    imageHtml +
                    '<div class="cb-card-text-overlay">' +
                        '<div class="card-title">' + program.name + '</div>' +
                        '<span class="card-subtitle">' + (isCreate ? 'Add new program' : program.exercise_count + ' Exercises') + '</span>' +
                        '<div class="card-meta">' +
                            (isCreate ? '' : '<span>' + program.difficulty + '</span>') +
                        '</div>' +
                    '</div>' +
                '</div>';
            
            card.html(cardHtml);
            
            if (isCreate) {
                card.on('click', showCreateProgramForm);
            } else {
                card.on('click', function() {
                    showProgramExercises(program.id, program.name);
                });
            }
            
            return card;
        }

        function displayExercises(muscleGroups, exercises) {
            const container = $('#cb-exercises-view');
            container.empty();
            
            // Add Create Exercise card
            const createCard = createExerciseCard({
                name: 'Create New Exercise',
                muscle_group: 'Click to create',
                is_create: true
            });
            container.append(createCard);
            
            // Add exercise cards (show one from each muscle group as examples)
            muscleGroups.forEach(muscleGroup => {
                const groupExercises = exercises[muscleGroup];
                if (groupExercises && groupExercises.length > 0) {
                    // Show 2 exercises per muscle group
                    const exercisesToShow = groupExercises.slice(0, 2);
                    exercisesToShow.forEach(exerciseName => {
                        const exercise = {
                            name: exerciseName,
                            muscle_group: muscleGroup,
                            is_sample: true
                        };
                        const card = createExerciseCard(exercise);
                        container.append(card);
                    });
                }
            });
        }

        function createExerciseCard(exercise) {
            const card = $('<div class="cb-level-card"></div>');
            const isCreate = exercise.is_create;
            const isSample = exercise.is_sample;
            
            let imageHtml = '';
            if (isCreate) {
                imageHtml = '<div class="cb-card-image-container"><div class="image-placeholder"><span class="dashicons dashicons-plus-alt"></span></div></div>';
            } else {
                // Try to get exercise photo
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: { action: 'cb_get_exercise_photo', nonce: nonce, exercise_name: exercise.name },
                    success: function(response) {
                        if (response.success && response.data) {
                            card.find('.cb-card-image-container').html('<img src="' + response.data + '" alt="' + exercise.name + '">');
                        } else {
                            // Try muscle group photo as fallback
                            $.ajax({
                                url: ajaxUrl,
                                type: 'POST',
                                data: { action: 'cb_get_muscle_photo', nonce: nonce, muscle_group: exercise.muscle_group },
                                success: function(muscleResponse) {
                                    if (muscleResponse.success && muscleResponse.data) {
                                        card.find('.cb-card-image-container').html('<img src="' + muscleResponse.data + '" alt="' + exercise.muscle_group + '">');
                                    }
                                }
                            });
                        }
                    }
                });
                
                imageHtml = '<div class="cb-card-image-container"><div class="image-placeholder"><span class="dashicons dashicons-heart"></span></div></div>';
            }
            
            const cardHtml = 
                '<div class="card-content">' +
                    imageHtml +
                    '<div class="cb-card-text-overlay">' +
                        '<div class="card-title">' + exercise.name + '</div>' +
                        '<span class="card-subtitle">' + (isCreate ? 'Add new exercise' : exercise.muscle_group) + '</span>' +
                        '<div class="card-meta">' +
                            (isSample ? '<span>Sample</span>' : '') +
                        '</div>' +
                    '</div>' +
                '</div>';
            
            card.html(cardHtml);
            
            if (isCreate) {
                card.on('click', showCreateExerciseForm);
            }
            
            return card;
        }

        function showProgramExercises(programId, programName) {
            currentProgramId = programId;
            
            // Hide main views
            $('#cb-main-views').addClass('hidden');
            
            // Show program exercises view
            $('#cb-program-exercises-view').removeClass('hidden');
            $('#cb-program-exercises-title').text(programName + ' - Exercises');
            
            loadProgramExercises(programId);
        }

        function loadProgramExercises(programId) {
            showLoading('#cb-program-exercises-list', 'Loading exercises...');
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { action: 'cb_get_program_exercises', nonce: nonce, program_id: programId },
                success: function(response) {
                    if (response.success && response.data) {
                        currentProgramExercises = response.data;
                        displayProgramExercises(response.data);
                    } else {
                        showError('#cb-program-exercises-list', 'Error loading program exercises');
                    }
                },
                error: function() {
                    showError('#cb-program-exercises-list', 'AJAX error loading program exercises');
                }
            });
        }

        function displayProgramExercises(exercises) {
            const container = $('#cb-program-exercises-list');
            container.empty();
            
            if (exercises.length === 0) {
                container.html('<div class="cb-empty">No exercises in this program yet. Click \\'Add Exercise\\' to add some.</div>');
                return;
            }
            
            exercises.forEach(exercise => {
                const exerciseItem = $('<div class="cb-exercise-item"></div>');
                
                exerciseItem.html(
                    '<div class="cb-exercise-info">' +
                        '<div class="cb-exercise-name">' + exercise.exercise_name + '</div>' +
                        '<div class="cb-exercise-meta">' + exercise.muscle_group + ' | ' + exercise.sets + ' sets × ' + exercise.reps + ' reps</div>' +
                    '</div>' +
                    '<div class="cb-exercise-actions">' +
                        '<button class="cb-small-button cb-button delete" data-exercise-id="' + exercise.id + '">Remove</button>' +
                    '</div>'
                );
                
                container.append(exerciseItem);
            });
            
            // Add click handlers for remove buttons
            container.find('.cb-small-button.delete').on('click', function() {
                const exerciseId = $(this).data('exercise-id');
                removeExerciseFromProgram(exerciseId);
            });
        }

        // --------- FORM HANDLERS ----------
        function showCreateProgramForm() {
            const formHtml = 
                '<div class="cb-form-overlay">' +
                    '<div class="cb-form-container">' +
                        '<h4>Create New Program</h4>' +
                        '<div class="cb-form-group">' +
                            '<label for="cb-program-name">Program Name</label>' +
                            '<input type="text" id="cb-program-name" class="cb-form-input" placeholder="Enter program name">' +
                        '</div>' +
                        '<div class="cb-form-group">' +
                            '<label for="cb-program-difficulty">Difficulty</label>' +
                            '<select id="cb-program-difficulty" class="cb-form-select">' +
                                '<option value="Beginner">Beginner</option>' +
                                '<option value="Medium" selected>Medium</option>' +
                                '<option value="Advanced">Advanced</option>' +
                            '</select>' +
                        '</div>' +
                        '<div class="cb-form-group">' +
                            '<label for="cb-program-description">Description (Optional)</label>' +
                            '<textarea id="cb-program-description" class="cb-form-input" placeholder="Program description" rows="3"></textarea>' +
                        '</div>' +
                        '<div class="cb-form-actions">' +
                            '<button type="button" class="cb-button secondary" id="cb-cancel-program">Cancel</button>' +
                            '<button type="button" class="cb-button" id="cb-save-program">Create Program</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            
            $('body').append(formHtml);
            
            $('#cb-cancel-program').on('click', function() {
                $('.cb-form-overlay').remove();
            });
            
            $('#cb-save-program').on('click', saveProgram);
        }

        function showCreateExerciseForm() {
            // Build muscle group options
            let muscleOptions = '<option value="">Select Muscle Group</option>';
            Object.keys(exerciseLibrary).forEach(muscleGroup => {
                muscleOptions += '<option value="' + muscleGroup + '">' + muscleGroup + '</option>';
            });
            
            const formHtml = 
                '<div class="cb-form-overlay">' +
                    '<div class="cb-form-container">' +
                        '<h4>Create New Exercise</h4>' +
                        '<div class="cb-form-group">' +
                            '<label for="cb-exercise-name">Exercise Name</label>' +
                            '<input type="text" id="cb-exercise-name" class="cb-form-input" placeholder="Enter exercise name">' +
                        '</div>' +
                        '<div class="cb-form-group">' +
                            '<label for="cb-exercise-muscle">Muscle Group</label>' +
                            '<select id="cb-exercise-muscle" class="cb-form-select">' + muscleOptions + '</select>' +
                        '</div>' +
                        '<div class="cb-form-row">' +
                            '<div class="cb-form-group">' +
                                '<label for="cb-exercise-sets">Default Sets</label>' +
                                '<input type="number" id="cb-exercise-sets" class="cb-form-input" value="3" min="1">' +
                            '</div>' +
                            '<div class="cb-form-group">' +
                                '<label for="cb-exercise-reps">Default Reps</label>' +
                                '<input type="number" id="cb-exercise-reps" class="cb-form-input" value="10" min="1">' +
                            '</div>' +
                        '</div>' +
                        '<div class="cb-form-actions">' +
                            '<button type="button" class="cb-button secondary" id="cb-cancel-exercise">Cancel</button>' +
                            '<button type="button" class="cb-button" id="cb-save-exercise">Create Exercise</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            
            $('body').append(formHtml);
            
            $('#cb-cancel-exercise').on('click', function() {
                $('.cb-form-overlay').remove();
            });
            
            $('#cb-save-exercise').on('click', saveExercise);
        }

        function showAddExerciseToProgramForm() {
            // Build exercise options by muscle group
            let exerciseOptions = '';
            Object.keys(exerciseLibrary).forEach(muscleGroup => {
                exerciseOptions += '<optgroup label="' + muscleGroup + '">';
                exerciseLibrary[muscleGroup].forEach(exercise => {
                    exerciseOptions += '<option value="' + exercise + '">' + exercise + '</option>';
                });
                exerciseOptions += '</optgroup>';
            });
            
            const formHtml = 
                '<div class="cb-form-overlay">' +
                    '<div class="cb-form-container">' +
                        '<h4>Add Exercise to Program</h4>' +
                        '<div class="cb-form-group">' +
                            '<label for="cb-add-exercise-name">Exercise</label>' +
                            '<select id="cb-add-exercise-name" class="cb-form-select">' + exerciseOptions + '</select>' +
                        '</div>' +
                        '<div class="cb-form-row">' +
                            '<div class="cb-form-group">' +
                                '<label for="cb-add-exercise-sets">Sets</label>' +
                                '<input type="number" id="cb-add-exercise-sets" class="cb-form-input" value="3" min="1">' +
                            '</div>' +
                            '<div class="cb-form-group">' +
                                '<label for="cb-add-exercise-reps">Reps</label>' +
                                '<input type="number" id="cb-add-exercise-reps" class="cb-form-input" value="10" min="1">' +
                            '</div>' +
                        '</div>' +
                        '<div class="cb-form-actions">' +
                            '<button type="button" class="cb-button secondary" id="cb-cancel-add-exercise">Cancel</button>' +
                            '<button type="button" class="cb-button" id="cb-save-add-exercise">Add to Program</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            
            $('body').append(formHtml);
            
            $('#cb-cancel-add-exercise').on('click', function() {
                $('.cb-form-overlay').remove();
            });
            
            $('#cb-save-add-exercise').on('click', addExerciseToProgram);
        }

        // --------- AJAX HANDLERS ----------
        function saveProgram() {
            const name = $('#cb-program-name').val().trim();
            const difficulty = $('#cb-program-difficulty').val();
            const description = $('#cb-program-description').val().trim();

            if (!name) {
                alert('Please enter a program name');
                return;
            }

            $('#cb-save-program').text('Creating...').prop('disabled', true);

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cb_save_program', 
                    nonce: nonce, 
                    name: name,
                    difficulty: difficulty,
                    description: description
                },
                success: function(response) {
                    if (response.success) {
                        $('.cb-form-overlay').remove();
                        loadProgramsAndExercises();
                        alert('Program created successfully!');
                    } else {
                        alert('Error creating program: ' + (response.data || 'Unknown error'));
                        $('#cb-save-program').text('Create Program').prop('disabled', false);
                    }
                },
                error: function() {
                    alert('AJAX error creating program');
                    $('#cb-save-program').text('Create Program').prop('disabled', false);
                }
            });
        }

        function saveExercise() {
            const name = $('#cb-exercise-name').val().trim();
            const muscle = $('#cb-exercise-muscle').val();
            const sets = $('#cb-exercise-sets').val();
            const reps = $('#cb-exercise-reps').val();

            if (!name || !muscle || sets < 1 || reps < 1) {
                alert('Please fill out all fields correctly');
                return;
            }

            $('#cb-save-exercise').text('Creating...').prop('disabled', true);

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cb_create_exercise', 
                    nonce: nonce, 
                    name: name,
                    muscle: muscle,
                    sets: sets,
                    reps: reps
                },
                success: function(response) {
                    if (response.success) {
                        $('.cb-form-overlay').remove();
                        loadProgramsAndExercises();
                        alert('Exercise created successfully!');
                    } else {
                        alert('Error creating exercise: ' + (response.data || 'Unknown error'));
                        $('#cb-save-exercise').text('Create Exercise').prop('disabled', false);
                    }
                },
                error: function() {
                    alert('AJAX error creating exercise');
                    $('#cb-save-exercise').text('Create Exercise').prop('disabled', false);
                }
            });
        }

        function addExerciseToProgram() {
            const exerciseName = $('#cb-add-exercise-name').val();
            const sets = $('#cb-add-exercise-sets').val();
            const reps = $('#cb-add-exercise-reps').val();

            if (!exerciseName || sets < 1 || reps < 1) {
                alert('Please select an exercise and enter valid sets/reps');
                return;
            }

            $('#cb-save-add-exercise').text('Adding...').prop('disabled', true);

            // Find muscle group for the selected exercise
            let muscleGroup = '';
            Object.keys(exerciseLibrary).forEach(mg => {
                if (exerciseLibrary[mg].includes(exerciseName)) {
                    muscleGroup = mg;
                }
            });

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cb_add_exercise_to_program', 
                    nonce: nonce, 
                    program_id: currentProgramId,
                    exercise_name: exerciseName,
                    muscle_group: muscleGroup,
                    sets: sets,
                    reps: reps
                },
                success: function(response) {
                    if (response.success) {
                        $('.cb-form-overlay').remove();
                        loadProgramExercises(currentProgramId);
                        alert('Exercise added to program!');
                    } else {
                        alert('Error adding exercise: ' + (response.data || 'Unknown error'));
                        $('#cb-save-add-exercise').text('Add to Program').prop('disabled', false);
                    }
                },
                error: function() {
                    alert('AJAX error adding exercise');
                    $('#cb-save-add-exercise').text('Add to Program').prop('disabled', false);
                }
            });
        }

        function removeExerciseFromProgram(exerciseId) {
            if (!confirm('Are you sure you want to remove this exercise from the program?')) {
                return;
            }

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cb_remove_exercise_from_program', 
                    nonce: nonce, 
                    program_exercise_id: exerciseId
                },
                success: function(response) {
                    if (response.success) {
                        loadProgramExercises(currentProgramId);
                        alert('Exercise removed from program');
                    } else {
                        alert('Error removing exercise: ' + (response.data || 'Unknown error'));
                    }
                },
                error: function() {
                    alert('AJAX error removing exercise');
                }
            });
        }

        // --------- NAVIGATION ----------
        function showBackToMain() {
            $('#cb-program-exercises-view').addClass('hidden');
            $('#cb-main-views').removeClass('hidden');
            currentProgramId = 0;
        }

        // --------- UTILITY FUNCTIONS ----------
        function showLoading(container, message) {
            $(container).html('<div class="cb-loading">' + message + '</div>');
        }

        function showError(container, message) {
            $(container).html('<div class="cb-error">' + message + '</div>');
        }

        function showEmpty(container, message) {
            $(container).html('<div class="cb-empty">' + message + '</div>');
        }

        // --------- EVENT BINDINGS ----------
        $('#cb-back-to-main').on('click', showBackToMain);
        $('#cb-add-exercise-to-program').on('click', showAddExerciseToProgramForm);
        $('#cb-delete-program').on('click', function() {
            if (confirm('Are you sure you want to delete this program and all its exercises?')) {
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: { 
                        action: 'cb_delete_program', 
                        nonce: nonce, 
                        program_id: currentProgramId
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Program deleted successfully');
                            showBackToMain();
                            loadProgramsAndExercises();
                        } else {
                            alert('Error deleting program: ' + (response.data || 'Unknown error'));
                        }
                    },
                    error: function() {
                        alert('AJAX error deleting program');
                    }
                });
            }
        });

        // --------- INITIALIZATION ----------
        loadProgramsAndExercises();
    };
});
JS;

		echo '<script type="text/javascript">' . $js . '</script>';
	}

	/* ==================== SHORTCODES ==================== */

	/**
	 * Card-based builder shortcode
	 */
	public function shortcode_card_builder() {
		ob_start(); 
		?>
		<div class="sunnofitness-cardbuilder">
			<h3>Program Builder</h3>
			
			<div id="cb-main-views">
				<!-- Programs Section -->
				<div class="cb-section-header">
					<h4>Training Programs</h4>
					<button class="cb-button" onclick="window.sfCardBuilderInit().showCreateProgramForm()">Create Program</button>
				</div>
				<div id="cb-programs-view" class="cb-level-container">
					<div class="cb-loading">Loading programs...</div>
				</div>

				<!-- Exercises Section -->
				<div class="cb-section-header">
					<h4>Exercise Library</h4>
					<button class="cb-button" onclick="window.sfCardBuilderInit().showCreateExerciseForm()">Create Exercise</button>
				</div>
				<div id="cb-exercises-view" class="cb-level-container">
					<div class="cb-loading">Loading exercises...</div>
				</div>
			</div>

			<!-- Program Exercises View -->
			<div id="cb-program-exercises-view" class="hidden">
				<div class="cb-section-header">
					<h4 id="cb-program-exercises-title">Program Exercises</h4>
					<div>
						<button class="cb-button secondary" id="cb-back-to-main">← Back to Programs</button>
						<button class="cb-button" id="cb-add-exercise-to-program">+ Add Exercise</button>
						<button class="cb-button delete" id="cb-delete-program">Delete Program</button>
					</div>
				</div>
				<div class="cb-program-exercises">
					<div id="cb-program-exercises-list">
						<div class="cb-loading">Loading program exercises...</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ==================== AJAX HANDLERS ==================== */

	/**
	 * AJAX: Get list of all programs
	 */
	public function ajax_get_programs() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;
        
        $programs = $wpdb->get_results(
            "SELECT p.id, p.name, p.difficulty, p.description, COUNT(e.id) AS exercise_count
             FROM {$this->programs_table} p
             LEFT JOIN {$this->exercises_table} e ON p.id = e.program_id
             GROUP BY p.id, p.name, p.difficulty, p.description
             ORDER BY p.id DESC",
            ARRAY_A
        );

		wp_send_json_success( $programs );
	}

	/**
	 * AJAX: Get all exercises from the muscle groups table
	 */
	public function ajax_get_exercises() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;

		$all_exercises = $wpdb->get_results(
            "SELECT group_name, exercise_name 
             FROM {$this->muscle_groups_table} 
             ORDER BY group_name, exercise_name",
            ARRAY_A
        );
        
        $grouped_exercises = [];
        $muscle_groups = [];

        foreach ($all_exercises as $ex) {
            $mg = $ex['group_name'];
            if (!isset($grouped_exercises[$mg])) {
                $grouped_exercises[$mg] = [];
                $muscle_groups[] = $mg;
            }
            $grouped_exercises[$mg][] = $ex['exercise_name'];
        }

		wp_send_json_success( array( 
            'muscle_groups' => $muscle_groups,
            'exercises' => $grouped_exercises 
        ) );
	}

	/**
	 * AJAX: Create or update a program's name
	 */
	public function ajax_save_program() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;
        $name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $difficulty = isset( $_POST['difficulty'] ) ? sanitize_text_field( $_POST['difficulty'] ) : 'Medium';
        $description = isset( $_POST['description'] ) ? sanitize_textarea_field( $_POST['description'] ) : '';

		if ( empty( $name ) ) {
			wp_send_json_error( 'Program name is required' );
        }

        $ok = $wpdb->insert(
            $this->programs_table,
            array( 
                'name' => $name,
                'difficulty' => $difficulty,
                'description' => $description,
            ),
            array( '%s', '%s', '%s' )
        );

		if ( $ok !== false ) {
			wp_send_json_success( array( 'new_program_id' => $wpdb->insert_id ) );
		} else {
			wp_send_json_error( 'Database error saving program: ' . $wpdb->last_error );
		}
	}

	/**
	 * AJAX: Delete a program and all its exercises
	 */
	public function ajax_delete_program() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;
        $program_id = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;

		if ( $program_id <= 0 ) {
			wp_send_json_error( 'Invalid Program ID' );
		}
        
        // Start Transaction
        $wpdb->query( 'START TRANSACTION' );

        // 1. Delete all associated exercises
        $exercises_deleted = $wpdb->delete(
            $this->exercises_table,
            array( 'program_id' => $program_id ),
            array( '%d' )
        );

        // 2. Delete the program itself
        $program_deleted = $wpdb->delete(
            $this->programs_table,
            array( 'id' => $program_id ),
            array( '%d' )
        );
        
        if ( $program_deleted !== false ) {
            $wpdb->query( 'COMMIT' );
			wp_send_json_success();
		} else {
            $wpdb->query( 'ROLLBACK' );
			wp_send_json_error( 'Database error deleting program: ' . $wpdb->last_error );
		}
	}

	/**
	 * AJAX: Create a new exercise and add it to the muscle groups table
	 */
	public function ajax_create_exercise() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;

        $name   = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $muscle = isset( $_POST['muscle'] ) ? sanitize_text_field( $_POST['muscle'] ) : '';
        $sets   = isset( $_POST['sets'] ) ? intval( $_POST['sets'] ) : 0;
        $reps   = isset( $_POST['reps'] ) ? intval( $_POST['reps'] ) : 0;

        if ( empty($name) || empty($muscle) || $sets < 1 || $reps < 1 ) {
            wp_send_json_error( 'Invalid exercise data.' );
        }
        
        $ok = $wpdb->insert(
            $this->muscle_groups_table,
            array(
                'group_name' => $muscle,
                'exercise_name' => $name
            ),
            array( '%s', '%s' )
        );

		if ( $ok ) {
			wp_send_json_success( array( 'new_exercise_id' => $wpdb->insert_id ) );
		} else {
			wp_send_json_error( 'Database error creating exercise: ' . $wpdb->last_error );
		}
	}

	/**
	 * AJAX: Add selected exercise to the current program
	 */
	public function ajax_add_exercise_to_program() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;

        $program_id     = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
        $muscle_group   = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
        $exercise_name  = isset( $_POST['exercise_name'] ) ? sanitize_text_field( $_POST['exercise_name'] ) : '';
        $sets           = isset( $_POST['sets'] ) ? intval( $_POST['sets'] ) : 3;
        $reps           = isset( $_POST['reps'] ) ? intval( $_POST['reps'] ) : 10;

        if ( $program_id <= 0 || empty($muscle_group) || empty($exercise_name) || $sets < 1 || $reps < 1 ) {
            wp_send_json_error( 'Invalid program or exercise data.' );
        }

        // Add the exercise to the program_exercises table
        $ok = $wpdb->insert(
            $this->exercises_table,
            array(
                'program_id'    => $program_id,
                'exercise_name' => $exercise_name,
                'muscle_group'  => $muscle_group,
                'sets'          => $sets,
                'reps'          => $reps,
                'post_id'       => null
            ),
            array( '%d', '%s', '%s', '%d', '%d', '%d' )
        );
        
        if ( $ok ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Database error adding exercise to program: ' . $wpdb->last_error );
		}
	}

	/**
	 * AJAX: Remove an exercise from a program
	 */
	public function ajax_remove_exercise_from_program() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;
        $ex_id = isset( $_POST['program_exercise_id'] ) ? intval( $_POST['program_exercise_id'] ) : 0;

		if ( $ex_id <= 0 ) {
			wp_send_json_error( 'Invalid Program Exercise ID' );
		}
        
        $deleted = $wpdb->delete(
            $this->exercises_table,
            array( 'id' => $ex_id ),
            array( '%d' )
        );
        
        if ( $deleted !== false ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Delete failed.' );
		}
	}

	/**
	 * AJAX: Get exercises for a specific program
	 */
	public function ajax_get_program_exercises() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;
        $program_id = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
        
        if ( $program_id <= 0 ) {
            wp_send_json_error( 'Invalid Program ID' );
        }

        // Get all exercises for this program
        $exercises = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, exercise_name, muscle_group, sets, reps, post_id 
             FROM {$this->exercises_table} 
             WHERE program_id = %d 
             ORDER BY muscle_group, exercise_name",
            $program_id
        ), ARRAY_A );

		wp_send_json_success( $exercises );
	}

	/**
	 * AJAX: Get exercise photo URL
	 */
	public function ajax_get_exercise_photo() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;
        $exercise_name = isset( $_POST['exercise_name'] ) ? sanitize_text_field( $_POST['exercise_name'] ) : '';

        if ( empty($exercise_name) ) {
            wp_send_json_error( 'Exercise name required' );
        }

        // Find exercise ID first
        $exercise_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$this->exercises_table} WHERE exercise_name = %s LIMIT 1",
            $exercise_name
        ) );

        if ($exercise_id) {
            // Get photo URL
            $photo_url = $wpdb->get_var( $wpdb->prepare(
                "SELECT photo_url FROM {$this->exercise_photos_table} WHERE exercise_id = %d",
                $exercise_id
            ) );

            if ($photo_url) {
                wp_send_json_success( $photo_url );
            }
        }

        wp_send_json_error( 'No photo found' );
	}

	/**
	 * AJAX: Get muscle group photo URL
	 */
	public function ajax_get_muscle_photo() {
        check_ajax_referer( 'cb_nonce', 'nonce' );
		global $wpdb;
        $muscle_group = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';

        if ( empty($muscle_group) ) {
            wp_send_json_error( 'Muscle group required' );
        }

        // Get muscle group photo
        $photo_url = $wpdb->get_var( $wpdb->prepare(
            "SELECT photo_url FROM {$this->muscle_photos_table} WHERE muscle_group_name = %s",
            $muscle_group
        ) );

        if ($photo_url) {
            wp_send_json_success( $photo_url );
        }

        wp_send_json_error( 'No photo found' );
	}
}

// Initialize plugin
new SunnoFitness_CardBuilder();