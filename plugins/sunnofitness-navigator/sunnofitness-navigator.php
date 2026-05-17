<?php
/**
 * Plugin Name: SunnoFitness 3-Level Workout Navigator (WITH PROGRAM BUILDER)
 * Description: Simple 3-level navigation system for workout tracking and program creation. FED Compatible.
 * Version: 2.3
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

    /** DB table for training programs */
    private $programs_table;
    
    /** DB table for exercises within programs */
    private $exercises_table;
    
    /** DB table for muscle groups (WP Workout Tracker model) */
    private $muscle_groups_table;
    
    /** ID of the global/coach template program */
    const TEMPLATE_PROGRAM_ID = 1;

	/** Constructor */
	public function __construct() {
		global $wpdb;
        $this->history_table = $wpdb->prefix . 'exercise_history';
        $this->set_table = $wpdb->prefix . 'exercise_sets';
        $this->programs_table = $wpdb->prefix . 'training_programs'; 
        $this->exercises_table = $wpdb->prefix . 'program_exercises'; 
        $this->muscle_groups_table = $wpdb->prefix . 'muscle_groups'; // NEW: WP Workout Tracker table

		// Activation (Will now include program tables)
		register_activation_hook( __FILE__, array( $this, 'on_activate' ) );

		// Init
		add_action( 'init', array( $this, 'init' ) );

		// Admin menu (Existing)
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );

		// Enqueue assets - FED COMPATIBLE VERSION (Existing)
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets_fed' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Shortcodes
		add_shortcode( 'workout_navigator', array( $this, 'shortcode_navigator_fed' ) ); 
        add_shortcode( 'coach_program_builder', array( $this, 'shortcode_program_builder' ) );

		// AJAX endpoints (Existing)
		add_action( 'wp_ajax_get_todays_exercises', array( $this, 'ajax_get_todays_exercises' ) );
		add_action( 'wp_ajax_save_exercise_data', array( $this, 'ajax_save_exercise_data' ) );
		add_action( 'wp_ajax_delete_exercise_log', array( $this, 'ajax_delete_exercise_log' ) );
		add_action( 'wp_ajax_sf_save_exercise_photo', array( $this, 'ajax_save_exercise_photo' ) );
		add_action( 'wp_ajax_sf_save_muscle_photo', array( $this, 'ajax_save_muscle_photo' ) );

        // AJAX endpoints (NEW Program Builder)
		add_action( 'wp_ajax_cfm_pb_get_programs', array( $this, 'ajax_pb_get_programs' ) );
        add_action( 'wp_ajax_cfm_pb_get_program', array( $this, 'ajax_pb_get_program' ) );
		add_action( 'wp_ajax_cfm_pb_save_program', array( $this, 'ajax_pb_save_program' ) );
        add_action( 'wp_ajax_cfm_pb_delete_program', array( $this, 'ajax_pb_delete_program' ) );
        add_action( 'wp_ajax_cfm_pb_get_exercises', array( $this, 'ajax_pb_get_exercises' ) );
        add_action( 'wp_ajax_cfm_pb_create_exercise', array( $this, 'ajax_pb_create_exercise' ) );
        add_action( 'wp_ajax_cfm_pb_add_exercise', array( $this, 'ajax_pb_add_exercise' ) );
        add_action( 'wp_ajax_cfm_pb_update_exercise', array( $this, 'ajax_pb_update_exercise' ) );
        add_action( 'wp_ajax_cfm_pb_remove_exercise', array( $this, 'ajax_pb_remove_exercise' ) );
	}

	/**
	 * Activation: create tables if needed
	 */
	public function on_activate() {
		$this->create_history_table();
		$this->create_set_table();
		$this->create_exercise_photos_table();
		$this->create_muscle_group_photos_table();
        // NEW TABLES FOR PROGRAM BUILDER & DATA
        $this->create_programs_table();
        $this->create_program_exercises_table();
        $this->create_muscle_groups_table(); // NEW: WP Workout Tracker table
        $this->populate_default_exercises(); // Populate Template Program (ID 1)
	}

	/**
	 * Create exercise history table if missing (Existing)
	 */
	private function create_history_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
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
	 * Create set-by-set logging table if missing (Existing)
	 */
	private function create_set_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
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
    
    /**
	 * Create exercise photos table (Existing)
	 */
	private function create_exercise_photos_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$table_name = $wpdb->prefix . 'exercise_photos';
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
		
		if (!$table_exists) {
			$sql = "CREATE TABLE {$table_name} (
				id mediumint(9) NOT NULL AUTO_INCREMENT,
				exercise_id mediumint(9) NOT NULL,
				photo_url varchar(500) NOT NULL,
				photo_thumb varchar(500) DEFAULT '',
				uploaded_by mediumint(9) NOT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY exercise_id (exercise_id),
				KEY uploaded_by (uploaded_by)
			) $charset_collate;";

			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}
	}

	/**
	 * Create muscle group photos table (Existing)
	 */
	private function create_muscle_group_photos_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$table_name = $wpdb->prefix . 'muscle_group_photos';
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'");
		
		if (!$table_exists) {
			$sql = "CREATE TABLE {$table_name} (
				id mediumint(9) NOT NULL AUTO_INCREMENT,
				muscle_group_name varchar(100) NOT NULL,
				photo_url varchar(500) NOT NULL,
				photo_thumb varchar(500) DEFAULT '',
				uploaded_by mediumint(9) NOT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY muscle_group_name (muscle_group_name),
				KEY uploaded_by (uploaded_by)
			) $charset_collate;";

			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}
	}
    
    /**
	 * Create programs table if missing (wp_training_programs) - ADAPTED TO EXISTING SCHEMA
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
            
            // Ensure the master template program exists (ID 1)
            $this->ensure_template_program();
		} else {
            // Add missing columns if upgrading from older version
            $cols = $wpdb->get_col("SHOW COLUMNS FROM {$table_name}");
            if (!in_array('difficulty', $cols)) $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN difficulty varchar(50) DEFAULT 'Medium'");
            if (!in_array('description', $cols)) $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN description text");
            $this->ensure_template_program();
        }
	}
    
    /**
	 * Ensures the Template Program (ID 1) exists. - ADAPTED TO EXISTING SCHEMA
	 */
    private function ensure_template_program() {
        global $wpdb;
        $table_name = $this->programs_table;
        
        $existing_template = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table_name} WHERE id = %d", self::TEMPLATE_PROGRAM_ID ) );
        if ( !$existing_template ) {
            $wpdb->insert(
                $table_name,
                array(
                    'id' => self::TEMPLATE_PROGRAM_ID,
                    'name' => 'Exercise Template Library',
                    'difficulty' => 'Reference',
                    'description' => 'Master repository for all exercises and their default sets/reps.',
                ),
                array( '%d', '%s', '%s', '%s' )
            );
        }
    }
    
    /**
	 * Create program exercises table if missing (wp_program_exercises)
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
		} else {
            // Ensure post_id column is correct for linking
            $cols = $wpdb->get_col("SHOW COLUMNS FROM {$table_name}");
            if (!in_array('post_id', $cols)) {
                 $wpdb->query("ALTER TABLE {$table_name} ADD COLUMN post_id mediumint(9) DEFAULT NULL");
            }
        }
	}

    /**
	 * Create muscle groups table (ADAPTED TO EXISTING SCHEMA)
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
     * Populate default muscle groups and exercises (ADAPTED TO EXISTING SCHEMA)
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
    
    /**
     * Populate default exercises into the TEMPLATE_PROGRAM_ID (ID 1)
     */
    private function populate_default_exercises() {
        global $wpdb;
        $table = $this->exercises_table;
        $template_id = self::TEMPLATE_PROGRAM_ID;
        
        $default_data = array(
            'Arms' => array('Bicep Curl', 'Tricep Extension', 'Hammer Curl'),
            'Back' => array('Pull Ups', 'Barbell Row', 'Lat Pulldown'),
            'Chest' => array('Incline Dumbbell Press', 'Push Ups', 'Bench Press'),
            'Core' => array('Crunches', 'Russian Twist', 'Plank'),
            'Legs' => array('Leg Press', 'Lunges', 'Squat'),
            'Shoulders' => array('Overhead Press', 'Lateral Raise')
        );
        
        // Check if data already exists in the template program
        $existing_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE program_id = %d", $template_id));
        
        if ($existing_count == 0) {
            foreach ($default_data as $group => $exercises) {
                foreach ($exercises as $exercise) {
                    // Try to find post ID before inserting
                    $post_id = $this->wpt_find_exercise_post_id($exercise);
                    
                    $wpdb->insert(
                        $table,
                        array(
                            'program_id' => $template_id,
                            'muscle_group' => $group,
                            'exercise_name' => $exercise,
                            'sets' => 3, 
                            'reps' => 10,
                            'post_id' => $post_id
                        ),
                        array('%d', '%s', '%s', '%d', '%d', '%d')
                    );
                }
            }
        }
    }
    
    /**
	 * Helper function to find post ID for exercise name (ADOPTED from Tracker)
	 */
	private function wpt_find_exercise_post_id($exercise_name) {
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

	public function add_admin_menu() {
		add_menu_page(
			'Workout Photos',
			'Workout Photos',
			'manage_options',
			'sunnofitness-photos',
			array( $this, 'admin_photos_page' ),
			'dashicons-format-image',
			30
		);
	}

	public function admin_photos_page() { 
        global $wpdb;
		
		// Handle photo deletion
		if ( isset( $_GET['delete_photo'] ) && isset( $_GET['exercise_id'] ) ) {
			$this->handle_exercise_photo_deletion( $_GET['exercise_id'] );
		}

		// Handle muscle group photo deletion
		if ( isset( $_GET['delete_muscle_photo'] ) && isset( $_GET['muscle_group_name'] ) ) {
			$this->handle_muscle_group_photo_deletion( $_GET['muscle_group_name'] );
		}

		// Get all muscle groups (Using the program_exercises table now)
		$muscle_groups = $wpdb->get_col("SELECT DISTINCT muscle_group FROM {$this->exercises_table} ORDER BY muscle_group");
		
		// Get muscle group photos
		$muscle_photos_table = $wpdb->prefix . 'muscle_group_photos';
		$muscle_photos = $wpdb->get_results("SELECT muscle_group_name, photo_url FROM {$muscle_photos_table}", ARRAY_A);
		$muscle_photos_map = [];
		foreach ($muscle_photos as $mp) {
			$muscle_photos_map[$mp['muscle_group_name']] = $mp['photo_url'];
		}
		?>
		<div class="wrap">
			<h1>Exercise Photos Management</h1>
			
			<div class="card">
				<h2>Upload Workout Photos</h2>
				<p>Manage photos for your muscle groups and exercises. Photos will be displayed in the workout navigator.</p>
			</div>

			<div class="card" style="margin-top: 20px;">
				<h2>Muscle Group Photos</h2>
				<p>Set photos for each muscle group. These will be displayed when viewing exercises for that muscle group.</p>
				
				<div class="sf-photos-grid">
					<?php foreach ( $muscle_groups as $muscle_group ): ?>
					<div class="sf-photo-item">
						<div class="sf-photo-card">
							<div class="sf-photo-preview">
								<?php if ( ! empty( $muscle_photos_map[$muscle_group] ) ): ?>
									<img src="<?php echo esc_url( $muscle_photos_map[$muscle_group] ); ?>" alt="<?php echo esc_attr( $muscle_group ); ?>" />
									<div class="sf-photo-actions">
										<a href="<?php echo esc_url( add_query_arg( array( 'delete_muscle_photo' => 1, 'muscle_group_name' => urlencode($muscle_group) ) ) ); ?>" class="button button-small button-link-delete" onclick="return confirm('Are you sure you want to delete this photo?')">Delete</a>
									</div>
								<?php else: ?>
									<div class="sf-photo-placeholder">
										<span class="dashicons dashicons-format-image"></span>
										<p>No Photo</p>
									</div>
								<?php endif; ?>
							</div>
							
							<div class="sf-photo-details">
								<strong style="font-size: 16px;"><?php echo esc_html( $muscle_group ); ?></strong>
								
								<div style="margin: 10px 0;">
									<button type="button" class="button sf-media-button" data-type="muscle" data-target="<?php echo esc_attr( $muscle_group ); ?>">
										<?php echo empty( $muscle_photos_map[$muscle_group] ) ? 'Select Photo from Media Library' : 'Change Photo'; ?>
									</button>
									<input type="hidden" id="muscle_photo_<?php echo esc_attr( sanitize_title($muscle_group) ); ?>" value="<?php echo esc_attr( $muscle_photos_map[$muscle_group] ?? '' ); ?>">
								</div>
							</div>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="card" style="margin-top: 20px;">
				<h2>Exercise Photos</h2>
				<p>Manage photos for individual exercises.</p>

				<?php 
				// Get all exercises from the Template Program
				$photos_table = $wpdb->prefix . 'exercise_photos';
				$exercises = $wpdb->get_results($wpdb->prepare("
					SELECT e.id, e.exercise_name, e.muscle_group, p.photo_url 
					FROM {$this->exercises_table} e 
					LEFT JOIN {$photos_table} p ON e.id = p.exercise_id 
                    WHERE e.program_id = %d
					ORDER BY e.muscle_group, e.exercise_name
				", self::TEMPLATE_PROGRAM_ID), ARRAY_A );
				
				// Group exercises by muscle group
				$grouped_exercises = [];
				foreach ( $exercises as $exercise ) {
					$muscle_group = $exercise['muscle_group'];
					if ( ! isset( $grouped_exercises[$muscle_group] ) ) {
						$grouped_exercises[$muscle_group] = [];
					}
					$grouped_exercises[$muscle_group][] = $exercise;
				}
				?>

				<?php foreach ( $grouped_exercises as $muscle_group => $muscle_exercises ): ?>
				<div style="margin-top: 30px; border-top: 2px solid #f0f0f0; padding-top: 20px;">
					<h3><?php echo esc_html( $muscle_group ); ?></h3>
					
					<div class="sf-photos-grid">
						<?php foreach ( $muscle_exercises as $exercise ): ?>
						<div class="sf-photo-item">
							<div class="sf-photo-card">
								<div class="sf-photo-preview">
									<?php if ( ! empty( $exercise['photo_url'] ) ): ?>
										<img src="<?php echo esc_url( $exercise['photo_url'] ); ?>" alt="<?php echo esc_attr( $exercise['exercise_name'] ); ?>" />
										<div class="sf-photo-actions">
											<a href="<?php echo esc_url( add_query_arg( array( 'delete_photo' => 1, 'exercise_id' => $exercise['id'] ) ) ); ?>" class="button button-small button-link-delete" onclick="return confirm('Are you sure you want to delete this photo?')">Delete</a>
										</div>
									<?php else: ?>
										<div class="sf-photo-placeholder">
											<span class="dashicons dashicons-format-image"></span>
											<p>No Photo</p>
										</div>
									<?php endif; ?>
								</div>
								
								<div class="sf-photo-details">
									<strong><?php echo esc_html( $exercise['exercise_name'] ); ?></strong>
									
									<div style="margin: 10px 0;">
										<button type="button" class="button sf-media-button" data-type="exercise" data-target="<?php echo esc_attr( $exercise['id'] ); ?>">
											<?php echo empty( $exercise['photo_url'] ) ? 'Select Photo from Media Library' : 'Change Photo'; ?>
										</button>
										<input type="hidden" id="exercise_photo_<?php echo esc_attr( $exercise['id'] ); ?>" value="<?php echo esc_attr( $exercise['photo_url'] ?? '' ); ?>">
									</div>
								</div>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>

		<style>
		.sf-photos-grid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
			gap: 20px;
			margin-top: 15px;
		}
		
		.sf-photo-card {
			border: 1px solid #ddd;
			border-radius: 8px;
			padding: 15px;
			background: #fff;
		}
		
		.sf-photo-preview {
			text-align: center;
			margin-bottom: 15px;
			position: relative;
		}
		
		.sf-photo-preview img {
			max-width: 100%;
			height: 150px;
			object-fit: cover;
			border-radius: 4px;
		}
		
		.sf-photo-placeholder {
			height: 150px;
			background: #f9f9f9;
			border: 2px dashed #ddd;
			border-radius: 4px;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			color: #999;
		}
		
		.sf-photo-placeholder .dashicons {
			font-size: 40px;
			width: 40px;
			height: 40px;
			margin-bottom: 10px;
		}
		
		.sf-photo-actions {
			position: absolute;
			top: 5px;
			right: 5px;
		}
		
		.sf-photo-details {
			text-align: center;
		}
		
		.sf-media-button {
			margin-top: 10px;
		}
		</style>

		<script type="text/javascript">
		jQuery(document).ready(function($) {
			var mediaFrame;
			
			// Media library handler
			$('.sf-media-button').on('click', function(e) {
				e.preventDefault();
				
				var button = $(this);
				var type = button.data('type');
				var target = button.data('target');
				
				// If media frame already exists, open it
				if (mediaFrame) {
					mediaFrame.open();
					return;
				}
				
				// Create media frame
				mediaFrame = wp.media({
					title: 'Select Photo',
					button: {
						text: 'Use this photo'
					},
					multiple: false
				});
				
				// Handle selection
				mediaFrame.on('select', function() {
					var attachment = mediaFrame.state().get('selection').first().toJSON();
					
					// Update the hidden input
					if (type === 'muscle') {
						$('#muscle_photo_' + target.replace(/[^a-z0-9]/gi, '_').toLowerCase()).val(attachment.url);
					} else if (type === 'exercise') {
						$('#exercise_photo_' + target).val(attachment.url);
					}
					
					// Save via AJAX
					$.ajax({
						url: ajaxurl,
						type: 'POST',
						data: {
							action: type === 'muscle' ? 'sf_save_muscle_photo' : 'sf_save_exercise_photo',
							[type === 'muscle' ? 'muscle_group_name' : 'exercise_id']: target,
							photo_url: attachment.url
						},
						success: function(response) {
							if (response.success) {
								// Reload page to show updated photo
								location.reload();
							} else {
								alert('Error saving photo: ' + response.data);
							}
						},
						error: function() {
							alert('Error saving photo');
						}
					});
				});
				
				// Open media frame
				mediaFrame.open();
			});
		});
		</script>
		<?php
    }

	private function handle_exercise_photo_deletion( $exercise_id ) {
		global $wpdb;
		$photos_table = $wpdb->prefix . 'exercise_photos';
		
		$deleted = $wpdb->delete(
			$photos_table,
			array( 'exercise_id' => $exercise_id ),
			array( '%d' )
		);
		
		if ( $deleted ) {
			echo '<div class="notice notice-success is-dismissible"><p>Exercise photo deleted successfully!</p></div>';
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>Error deleting exercise photo.</p></div>';
		}
	}

	private function handle_muscle_group_photo_deletion( $muscle_group_name ) {
		global $wpdb;
		$photos_table = $wpdb->prefix . 'muscle_group_photos';
		
		$deleted = $wpdb->delete(
			$photos_table,
			array( 'muscle_group_name' => $muscle_group_name ),
			array( '%s' )
		);
		
		if ( $deleted ) {
			echo '<div class="notice notice-success is-dismissible"><p>Muscle group photo deleted successfully!</p></div>';
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>Error deleting muscle group photo.</p></div>';
		}
	}

	public function ajax_save_exercise_photo() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$exercise_id = isset( $_POST['exercise_id'] ) ? intval( $_POST['exercise_id'] ) : 0;
		$photo_url = isset( $_POST['photo_url'] ) ? esc_url_raw( $_POST['photo_url'] ) : '';

		if ( $exercise_id <= 0 || empty( $photo_url ) ) {
			wp_send_json_error( 'Invalid data' );
		}

		global $wpdb;
		$photos_table = $wpdb->prefix . 'exercise_photos';
		
		// Check if photo already exists for this exercise
		$existing = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$photos_table} WHERE exercise_id = %d", $exercise_id
		) );
		
		if ( $existing ) {
			// Update existing
			$result = $wpdb->update(
				$photos_table,
				array(
					'photo_url' => $photo_url,
					'uploaded_by' => get_current_user_id(),
					'created_at' => current_time( 'mysql' )
				),
				array( 'exercise_id' => $exercise_id ),
				array( '%s', '%d', '%s' ),
				array( '%d' )
			);
		} else {
			// Insert new
			$result = $wpdb->insert(
				$photos_table,
				array(
					'exercise_id' => $exercise_id,
					'photo_url' => $photo_url,
					'uploaded_by' => get_current_user_id(),
					'created_at' => current_time( 'mysql' )
				),
				array( '%d', '%s', '%d', '%s' )
			);
		}
		
		if ( $result !== false ) {
			wp_send_json_success( 'Photo saved successfully' );
		} else {
			wp_send_json_error( 'Database error saving photo' );
		}
	}

	public function ajax_save_muscle_photo() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		$muscle_group_name = isset( $_POST['muscle_group_name'] ) ? sanitize_text_field( $_POST['muscle_group_name'] ) : '';
		$photo_url = isset( $_POST['photo_url'] ) ? esc_url_raw( $_POST['photo_url'] ) : '';

		if ( empty( $muscle_group_name ) || empty( $photo_url ) ) {
			wp_send_json_error( 'Invalid data' );
		}

		global $wpdb;
		$photos_table = $wpdb->prefix . 'muscle_group_photos';
		
		// Check if photo already exists for this muscle group
		$existing = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$photos_table} WHERE muscle_group_name = %s", $muscle_group_name
		) );
		
		if ( $existing ) {
			// Update existing
			$result = $wpdb->update(
				$photos_table,
				array(
					'photo_url' => $photo_url,
					'uploaded_by' => get_current_user_id(),
					'created_at' => current_time( 'mysql' )
				),
				array( 'muscle_group_name' => $muscle_group_name ),
				array( '%s', '%d', '%s' ),
				array( '%s' )
			);
		} else {
			// Insert new
			$result = $wpdb->insert(
				$photos_table,
				array(
					'muscle_group_name' => $muscle_group_name,
					'photo_url' => $photo_url,
					'uploaded_by' => get_current_user_id(),
					'created_at' => current_time( 'mysql' )
				),
				array( '%s', '%s', '%d', '%s' )
			);
		}
		
		if ( $result !== false ) {
			wp_send_json_success( 'Photo saved successfully' );
		} else {
			wp_send_json_error( 'Database error saving photo' );
		}
	}

	public function init() {
		// Nothing for now
	}

	public function enqueue_assets_fed() {
		// Only load CSS inline for FED compatibility
		$css = $this->get_css_fed();
		wp_add_inline_style( 'wp-block-library', $css );
		
		// Output JS in footer with FED compatibility
		add_action( 'wp_footer', array( $this, 'output_inline_js_fed' ), 20 );
        
        // Always load coach assets - FED compatible
        add_action( 'wp_footer', array( $this, 'output_coach_assets_fed' ), 25 );
	}

    /**
     * FED-compatible coach assets output
     */
    public function output_coach_assets_fed() {
        // Always output coach CSS
        $css = $this->get_css_coach();
        echo '<style type="text/css">' . $css . '</style>';
        
        // Output coach JS with FED compatibility
        $this->output_inline_js_coach_fed();
    }
    
    /**
     * FED-compatible coach JS output
     */
    public function output_inline_js_coach_fed() {
		$ajax_url = esc_url( admin_url( 'admin-ajax.php' ) );
		$nonce = wp_create_nonce( 'sf_pb_nonce' );

		$js = <<<JS
jQuery(document).ready(function($) {
    // FED Compatibility: Initialize when content loads
    function initProgramBuilder() {
        if ($("#sf-pb-list-view").length && !window.pbInitialized) {
            window.pbInitialized = true;
            window.sfProgramBuilderInit();
        }
    }
    
    // Initial load
    setTimeout(initProgramBuilder, 100);
    
    // Monitor for FED dynamic content loading
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length > 0) {
                setTimeout(initProgramBuilder, 300);
            }
        });
    });
    
    if (document.body) {
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
    // Main program builder functionality
    window.sfProgramBuilderInit = function() {
        const ajaxUrl = '{$ajax_url}';
        const nonce = '{$nonce}';
        
        // Global State Variables
        let currentProgramId = 0;
        let exerciseLibrary = {}; // Cache of all exercise names by muscle group
        let currentMuscleGroup = ''; // Track the selected muscle group for adding exercises
        
        // --- Helper Functions ---
        function showView(viewId) {
            $('#sf-pb-list-view, #sf-pb-editor-view, #sf-pb-selector-view, #sf-pb-creator-view').hide();
            $(viewId).show();
        }
        
        function showLoading(container, message = 'Loading...') {
            $(container).html('<div class="sf-loading">' + message + '</div>');
        }

        // --- State 0: Program List Logic ---
        function loadProgramList() {
            showView('#sf-pb-list-view');
            showLoading('#sf-program-list', 'Loading program list...');
            
            currentProgramId = 0;
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { action: 'cfm_pb_get_programs', nonce: nonce },
                success: function(response) {
                    if (response.success && response.data) {
                        displayProgramList(response.data);
                    } else {
                        $('#sf-program-list').html('<div class="sf-error">Error loading programs: ' + (response.data || 'Unknown error') + '</div>');
                    }
                },
                error: function() {
                    $('#sf-program-list').html('<div class="sf-error">AJAX error loading program list.</div>');
                }
            });
        }

        function displayProgramList(programs) {
            const listContainer = $('#sf-program-list');
            listContainer.empty();
            
            // Add the 'Create New' card (Aesthetic kept)
            const createCard = $('<div></div>')
                .addClass('sf-program-card sf-pb-create-new-card')
                .css('height', '200px') 
                .html('<span class="dashicons dashicons-plus-alt" style="font-size: 40px;"></span><br>Create New Program')
                .on('click', function() {
                    loadProgramEditor(0); // 0 indicates a new program
                });
            listContainer.append(createCard);
            
            // Add existing program cards (Aesthetic kept)
            programs.forEach(program => {
                const card = $('<div></div>')
                    .addClass('sf-program-card')
                    .html('<strong>' + program.name + '</strong><small>' + program.exercise_count + ' Exercises</small>')
                    .data('program-id', program.id)
                    .on('click', function() {
                        loadProgramEditor(program.id);
                    });
                listContainer.append(card);
            });
        }
        
        $('#sf-pb-create-new-program').on('click', function() {
            loadProgramEditor(0);
        });

        // --- State 1: Program Editor Logic ---
        function loadProgramEditor(programId) {
            currentProgramId = programId;
            showView('#sf-pb-editor-view');
            
            const editorView = $('#sf-pb-editor-view');
            const nameInput = $('#sf-program-name-input');
            const deleteButton = $('#sf-pb-delete-program');
            
            nameInput.prop('disabled', true);
            deleteButton.hide();

            if (programId === 0) {
                // New Program
                nameInput.val('New Training Program');
                deleteButton.hide();
                displayProgramExercises([]);
                nameInput.prop('disabled', false);
                editorView.find('.dashicons-edit').css('color', '#007cba');
            } else {
                // Existing Program
                showLoading('#sf-editor-exercises-list');
                deleteButton.show();
                
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: { action: 'cfm_pb_get_program', nonce: nonce, program_id: programId },
                    success: function(response) {
                        if (response.success && response.data) {
                            nameInput.val(response.data.program_name);
                            displayProgramExercises(response.data.exercises);
                            nameInput.prop('disabled', true);
                            editorView.find('.dashicons-edit').css('color', '#aaa');
                        } else {
                            $('#sf-editor-exercises-list').html('<div class="sf-error">Error loading program exercises.</div>');
                        }
                    },
                    error: function() {
                        $('#sf-editor-exercises-list').html('<div class="sf-error">AJAX error loading program data.</div>');
                    }
                });
            }
        }
        
        $('#sf-pb-back-to-list').on('click', loadProgramList);
        
        // Enable name edit on click
        $('#sf-pb-editor-view').on('click', '.dashicons-edit', function() {
            const nameInput = $('#sf-program-name-input');
            nameInput.prop('disabled', false).focus();
            $(this).css('color', '#007cba');
        });

        // Save Program (Name and ID creation) - SIMPLIFIED VERSION
        $('#sf-pb-save-program').on('click', function() {
            const button = $(this);
            const programName = $('#sf-program-name-input').val().trim();
            
            if (!programName) {
                alert('Program name cannot be empty.');
                return;
            }

            button.text('Saving...');
            button.prop('disabled', true);
            
            // Simple program data
            const programData = {
                action: 'cfm_pb_save_program', 
                nonce: nonce, 
                program_id: currentProgramId, 
                program_name: programName
            };
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: programData,
                success: function(response) {
                    if (response.success) {
                        button.text('Saved!');
                        // For a NEW program, update the ID and reload editor
                        if (currentProgramId === 0) {
                            currentProgramId = response.data.new_program_id;
                            loadProgramEditor(currentProgramId);
                            alert('Program created! Now add exercises.');
                        } else {
                            // Existing program, just show feedback
                            $('#sf-program-name-input').prop('disabled', true);
                            $('#sf-pb-editor-view').find('.dashicons-edit').css('color', '#aaa');
                            setTimeout(function() {
                                button.text('Save Program').prop('disabled', false);
                            }, 1000);
                        }
                    } else {
                        alert('Error saving program: ' + (response.data || 'Unknown error'));
                        button.text('Save Program').prop('disabled', false);
                    }
                },
                error: function() {
                    alert('AJAX error saving program.');
                    button.text('Save Program').prop('disabled', false);
                }
            });
        });

        // Delete Program
        $('#sf-pb-delete-program').on('click', function() {
            if (!confirm('Are you sure you want to delete this program and ALL its exercises? This cannot be undone.')) {
                return;
            }
            
            const button = $(this);
            button.text('Deleting...');
            button.prop('disabled', true);
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { action: 'cfm_pb_delete_program', nonce: nonce, program_id: currentProgramId },
                success: function(response) {
                    if (response.success) {
                        alert('Program deleted.');
                        loadProgramList(); // Go back to the list view
                    } else {
                        alert('Error deleting program: ' + (response.data || 'Unknown error'));
                        button.text('Delete').prop('disabled', false);
                    }
                },
                error: function() {
                    alert('AJAX error deleting program.');
                    button.text('Delete').prop('disabled', false);
                }
            });
        });
        
        function displayProgramExercises(exercises) {
            const listContainer = $('#sf-editor-exercises-list');
            listContainer.empty();
            
            if (exercises.length === 0) {
                listContainer.html('<div class="sf-empty">Click \\'Add Exercise\\' to begin building this program.</div>');
                return;
            }

            const header = $('<div class="sf-exercise-row" style="font-weight: bold; border-bottom: 2px solid #3a3a3a;">' +
                                '<span>Exercise Name / Muscle Group</span>' +
                                '<span>Sets</span>' +
                                '<span>Reps</span>' +
                                '<span></span>' +
                             '</div>');
            listContainer.append(header);

            exercises.forEach(ex => {
                const row = $('<div class="sf-exercise-row"></div>')
                    .data('ex-id', ex.id);
                
                row.append('<span><strong>' + ex.exercise_name + '</strong><br><small>' + ex.muscle_group + '</small></span>');
                
                // Sets Input
                const setsInput = $('<input type="number" value="' + ex.sets + '" min="1">')
                    .data('field', 'sets')
                    .on('change', updateExerciseDetails);
                row.append($('<span></span>').append(setsInput));
                
                // Reps Input
                const repsInput = $('<input type="number" value="' + ex.reps + '" min="1">')
                    .data('field', 'reps')
                    .on('change', updateExerciseDetails);
                row.append($('<span></span>').append(repsInput));

                // Remove Button
                const removeBtn = $('<button class="remove-btn" title="Remove Exercise"><span class="dashicons dashicons-trash"></span></button>')
                    .on('click', removeExercise);
                row.append($('<span></span>').append(removeBtn));

                listContainer.append(row);
            });
        }

        function updateExerciseDetails() {
            const input = $(this);
            const exerciseRow = input.closest('.sf-exercise-row');
            const exerciseId = exerciseRow.data('ex-id');
            const field = input.data('field');
            const value = parseInt(input.val());

            if (currentProgramId === 0) {
                alert('Please save the program name first.');
                input.val(input.data('original-value') || (field === 'sets' ? '3' : '10'));
                return;
            }
            
            // Temporarily disable to prevent rapid changes
            input.prop('disabled', true);
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cfm_pb_update_exercise', 
                    nonce: nonce, 
                    program_exercise_id: exerciseId, 
                    field: field, 
                    value: value 
                },
                success: function(response) {
                    if (response.success) {
                        input.data('original-value', value);
                    } else {
                        alert('Error updating exercise: ' + (response.data || 'Unknown error'));
                        // Revert to original value on error
                        input.val(input.data('original-value') || (field === 'sets' ? '3' : '10')); 
                    }
                    input.prop('disabled', false);
                },
                error: function() {
                    alert('AJAX error updating exercise.');
                    input.prop('disabled', false);
                }
            });
        }

        function removeExercise() {
            const exerciseRow = $(this).closest('.sf-exercise-row');
            const exerciseId = exerciseRow.data('ex-id');
            const exName = exerciseRow.find('strong').text();

            if (!confirm('Are you sure you want to remove "' + exName + '" from this program?')) {
                return;
            }
            
            exerciseRow.css('opacity', 0.5); // Visual cue for deletion
            
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cfm_pb_remove_exercise', 
                    nonce: nonce, 
                    program_exercise_id: exerciseId 
                },
                success: function(response) {
                    if (response.success) {
                        exerciseRow.remove();
                        // Reload editor to check for empty state
                        loadProgramEditor(currentProgramId);
                    } else {
                        alert('Error removing exercise: ' + (response.data || 'Unknown error'));
                        exerciseRow.css('opacity', 1);
                    }
                },
                error: function() {
                    alert('AJAX error removing exercise.');
                    exerciseRow.css('opacity', 1);
                }
            });
        }

        // --- State 2: Exercise Selector Logic (MODIFIED for WP Tracker Logic) ---
        $('#sf-pb-add-exercise').on('click', function() {
            if (currentProgramId === 0) {
                alert('Please save the program name first before adding exercises.');
                return;
            }
            loadExerciseSelector();
        });
        
        $('#sf-pb-back-to-editor').on('click', function() {
            loadProgramEditor(currentProgramId);
        });

        function loadExerciseSelector() {
            showView('#sf-pb-selector-view');
            showLoading('#sf-muscle-group-selector', 'Loading muscle groups...');
            showLoading('#sf-exercise-selector-grid', 'Waiting for muscle group selection...');
            
            // Hide old multi-select button
            $('#sf-pb-select-exercise-add').hide(); 

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { action: 'cfm_pb_get_exercises', nonce: nonce },
                success: function(response) {
                    if (response.success && response.data) {
                        exerciseLibrary = response.data.exercises; // Cache: {Muscle: [ExName1, ExName2, ...]}
                        const muscleGroupList = response.data.muscle_groups;
                        displayMuscleGroupButtons(muscleGroupList);
                        populateMuscleGroupDropdown(muscleGroupList); 
                    } else {
                        $('#sf-muscle-group-selector').html('<div class="sf-error">Error loading exercise library.</div>');
                        $('#sf-exercise-selector-grid').empty();
                    }
                },
                error: function() {
                    $('#sf-muscle-group-selector').html('<div class="sf-error">AJAX error loading exercise library.</div>');
                    $('#sf-exercise-selector-grid').empty();
                }
            });
        }
        
        function populateMuscleGroupDropdown(muscleGroups) {
            const select = $('#new-ex-muscle');
            select.empty();
            select.append('<option value="">-- Select Muscle Group --</option>');
            muscleGroups.forEach(mg => {
                select.append('<option value="' + mg + '">' + mg + '</option>');
            });
        }

        function displayMuscleGroupButtons(muscleGroups) {
            const container = $('#sf-muscle-group-selector');
            container.empty();
            
            muscleGroups.forEach(mg => {
                const button = $('<button class="sf-pb-button secondary" data-muscle="' + mg + '">' + mg + '</button>');
                button.on('click', function() {
                    $('.sf-muscle-group-selector button').removeClass('active');
                    $(this).addClass('active');
                    currentMuscleGroup = mg; // Set global muscle group
                    displayExercisesForMuscleGroup(mg);
                });
                container.append(button);
            });

            if (muscleGroups.length > 0) {
                container.find('button:first').click();
            }
        }
        
        // MODIFIED: Displays a single form to select an exercise and define sets/reps
        function displayExercisesForMuscleGroup(muscleGroup) {
            const grid = $('#sf-exercise-selector-grid');
            grid.empty();
            
            $('#sf-selector-muscle-group-name').text(muscleGroup);

            const exercises = exerciseLibrary[muscleGroup] || [];
            
            if (exercises.length === 0) {
                grid.html('<div class="sf-empty">No exercises found for ' + muscleGroup + '. Try creating a new one.</div>');
                return;
            }
            
            // Build the single-selection, define-sets/reps form
            const exerciseOptions = exercises.map(name => '<option value="' + name + '">' + name + '</option>').join('');
            
            const formHtml = 
                '<div style="grid-column: 1 / -1; background: #333; padding: 20px; border-radius: 8px;">' +
                    '<h4>Add Exercise to Program: ' + muscleGroup + '</h4>' +
                    '<label for="ex-name-select">Select Exercise Name</label>' +
                    '<select id="ex-name-select" class="sf-pb-input" style="width: 100%;">' +
                        exerciseOptions +
                    '</select>' +
                    
                    '<div class="form-row" style="margin-top: 15px;">' +
                        '<div>' +
                            '<label for="ex-sets-input">Sets (Target)</label>' +
                            '<input type="number" id="ex-sets-input" class="sf-pb-input" value="3" min="1">' +
                        '</div>' +
                        '<div>' +
                            '<label for="ex-reps-input">Reps (Target)</label>' +
                            '<input type="number" id="ex-reps-input" class="sf-pb-input" value="10" min="1">' +
                        '</div>' +
                    '</div>' +
                    '<button id="sf-pb-add-exercise-to-program" class="sf-pb-button" style="margin-top: 15px;">Add to Program</button>' +
                    '<div id="sf-selector-message" style="margin-top: 10px; color: #28a745;"></div>' +
                '</div>';
            
            grid.html(formHtml);
        }
        
        // NEW HANDLER: Add Exercise to Program from Selector (WP Tracker Logic)
        $(document).on('click', '#sf-pb-add-exercise-to-program', function() {
            const button = $(this);
            const exName = $('#ex-name-select').val();
            const sets = parseInt($('#ex-sets-input').val());
            const reps = parseInt($('#ex-reps-input').val());
            const msgDiv = $('#sf-selector-message');
            
            if (!exName || sets < 1 || reps < 1) {
                msgDiv.html('<span style="color: #d9534f;">Please select an exercise and enter valid sets/reps.</span>');
                return;
            }

            button.text('Adding...');
            button.prop('disabled', true);
            msgDiv.empty();

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cfm_pb_add_exercise', 
                    nonce: nonce, 
                    program_id: currentProgramId, 
                    muscle_group: currentMuscleGroup,
                    exercise_name: exName,
                    sets: sets, 
                    reps: reps 
                },
                success: function(response) {
                    if (response.success) {
                        msgDiv.html('✅ Exercise added!').show();
                        // Go back to editor view and reload exercises
                        setTimeout(() => {
                            loadProgramEditor(currentProgramId);
                        }, 1000);
                    } else {
                        msgDiv.html('<span style="color: #d9534f;">' + (response.data || 'Error adding exercise.') + '</span>');
                        button.text('Add to Program').prop('disabled', false);
                    }
                },
                error: function() {
                    msgDiv.html('<span style="color: #d9534f;">AJAX error adding exercises.</span>');
                    button.text('Add to Program').prop('disabled', false);
                }
            });
        });

        // --- State 3: New Exercise Creator Logic ---
        $('#sf-pb-create-new-ex').on('click', function() {
            showView('#sf-pb-creator-view');
            // Clear form
            $('#new-ex-name').val('');
            $('#new-ex-muscle').val('');
            $('#new-ex-sets').val('3');
            $('#new-ex-reps').val('10');
        });

        $('#sf-pb-back-to-selector-from-creator').on('click', loadExerciseSelector);

        $('#sf-pb-save-new-exercise').on('click', function() {
            const button = $(this);
            const name = $('#new-ex-name').val().trim();
            const muscle = $('#new-ex-muscle').val().trim();
            const sets = parseInt($('#new-ex-sets').val());
            const reps = parseInt($('#new-ex-reps').val());

            if (!name || !muscle || sets < 1 || reps < 1) {
                alert('Please fill out all fields correctly.');
                return;
            }

            button.text('Creating...');
            button.prop('disabled', true);

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: { 
                    action: 'cfm_pb_create_exercise', 
                    nonce: nonce, 
                    name: name,
                    muscle: muscle,
                    sets: sets,
                    reps: reps
                },
                success: function(response) {
                    if (response.success) {
                        button.text('Created!');
                        // Reload the selector view to include the new exercise
                        loadExerciseSelector();
                        // Auto-select the newly created muscle group
                        setTimeout(() => {
                            $('.sf-muscle-group-selector button[data-muscle="' + muscle + '"]').click();
                        }, 500); 
                    } else {
                        alert('Error creating exercise: ' + (response.data || 'Unknown error'));
                        button.text('Save Custom Exercise').prop('disabled', false);
                    }
                },
                error: function() {
                    alert('AJAX error creating exercise.');
                    button.text('Save Custom Exercise').prop('disabled', false);
                }
            });
        });

        // --- Initial Load ---
        loadProgramList();
    };
});
JS;

		echo '<script type="text/javascript">' . $js . '</script>';
	}

	public function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_sunnofitness-photos' !== $hook ) {
			return;
		}
		
		wp_enqueue_media();
		wp_enqueue_script( 'jquery' );
	}

	/**
	 * FED-compatible CSS (EXACT SAME AS VERSION 6)
	 */
	private function get_css_fed() {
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
		
		.sf-level-card:hover {
			transform: translateY(-2px);
			box-shadow: 0 6px 15px rgba(0,0,0,0.3);
		}
		
		.sf-level-card .card-content {
			flex: 1;
			display: flex;
			flex-direction: column;
			height: 100%;
			position: relative;
		}
		
		/* Image Container - Scaled image behind text */
		.sf-card-image-container {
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
		
		.sf-card-image-container img {
			width: 120%;
			height: 120%;
			object-fit: cover;
			opacity: 0.7;
			transition: all 0.3s ease;
			filter: brightness(0.8);
		}
		
		.sf-level-card:hover .sf-card-image-container img {
			transform: scale(1.1);
			opacity: 0.8;
		}
		
		.sf-card-image-container .image-placeholder {
			width: 100%;
			height: 100%;
			background: rgba(255,255,255,0.1);
			display: flex;
			align-items: center;
			justify-content: center;
			color: rgba(255,255,255,0.7);
		}
		
		.sf-card-image-container .image-placeholder .dashicons {
			font-size: 50px;
			width: 50px;
			height: 50px;
		}
		
		/* Text Overlay - Appears in front of image */
		.sf-card-text-overlay {
			position: relative;
			z-index: 2;
			flex: 1;
			display: flex;
			flex-direction: column;
			justify-content: flex-end;
			padding: 20px;
			background: linear-gradient(transparent 0%, rgba(0,0,0,0.8) 50%);
		}
		
		.sf-level-card .card-title {
			font-size: 18px;
			font-weight: bold;
			margin-bottom: 8px;
			line-height: 1.2;
			text-align: center;
			text-shadow: 1px 1px 3px rgba(0,0,0,0.8);
		}
		
		.sf-level-card .card-subtitle {
			font-size: 13px;
			color: #e0e0e0;
			display: block;
			margin-bottom: 10px;
			text-align: center;
			text-shadow: 1px 1px 2px rgba(0,0,0,0.8);
		}
		
		.sf-level-card .card-meta {
			margin-top: 8px;
			text-align: center;
		}
		
		.sf-level-card .card-meta span {
			background: #007cba;
			color: white;
			padding: 4px 8px;
			border-radius: 4px;
			font-size: 11px;
			margin: 0 2px;
			display: inline-block;
		}
		
		.sf-level-card .card-status {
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
		
		/* Photo Section */
		.sf-exercise-photo {
			text-align: center;
			margin: 20px 0;
			padding: 15px;
			background: #f8f9fa;
			border-radius: 8px;
		}
		
		.sf-exercise-photo img {
			max-width: 300px;
			max-height: 200px;
			width: auto;
			height: auto;
			border-radius: 6px;
			box-shadow: 0 2px 8px rgba(0,0,0,0.1);
		}
		
		.sf-exercise-photo .photo-placeholder {
			width: 300px;
			height: 200px;
			background: #e9ecef;
			border: 2px dashed #dee2e6;
			border-radius: 6px;
			display: flex;
			align-items: center;
			justify-content: center;
			color: #6c757d;
			font-style: italic;
			margin: 0 auto;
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
		
		.sf-save-button {
			background: #28a745;
			color: white;
			padding: 12px 30px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			font-size: 16px;
			font-weight: 600;
			transition: all 0.2s;
			margin-right: 10px;
		}
		
		.sf-save-button:hover {
			background: #218838;
			transform: translateY(-1px);
		}
		
		.sf-save-button.saved {
			background: #007cba;
		}
		
		.sf-delete-button {
			background: #d9534f;
			color: white;
			padding: 12px 20px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			font-size: 14px;
			transition: all 0.2s;
		}
		
		.sf-delete-button:hover {
			background: #c9302c;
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

    /**
	 * Coach-specific CSS for the Program Builder (Dark Theme) (NEW)
	 * This is separate and only loaded when coach builder is used
	 */
	private function get_css_coach() {
		return "
        /* --- Program Builder CSS (Dark Theme) --- */
        .sf-builder-wrap {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #1e1e1e; /* Dark background */
            color: #f0f0f0;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
        }
        
        .sf-builder-wrap h3 {
            color: #ffffff;
            font-size: 28px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 25px;
        }

        /* --- Global Elements --- */
        .sf-pb-button {
            background: #007cba;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s, transform 0.1s;
            margin-right: 10px;
        }
        
        .sf-pb-button:hover {
            background: #005a87;
            transform: translateY(-1px);
        }

        .sf-pb-button.secondary {
            background: #444;
            color: #f0f0f0;
        }
        
        .sf-pb-button.secondary:hover {
            background: #555;
        }

        .sf-pb-button.delete {
            background: #d9534f;
        }
        .sf-pb-button.delete:hover {
            background: #c9302c;
        }

        .sf-pb-input {
            width: 100%;
            padding: 10px;
            border: 1px solid #444;
            border-radius: 4px;
            background: #2a2a2a;
            color: #f0f0f0;
            font-size: 16px;
            margin-bottom: 15px;
            box-sizing: border-box;
        }
        .sf-pb-input:focus {
            outline: none;
            border-color: #007cba;
            box-shadow: 0 0 5px rgba(0, 124, 186, 0.5);
        }
        
        /* --- State 0: Program List --- */
        .sf-program-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .sf-program-card {
            background: #2a2a2a;
            border: 1px solid #3a3a3a;
            border-radius: 8px;
            padding: 20px;
            transition: box-shadow 0.2s, background 0.2s;
            cursor: pointer;
        }

        .sf-program-card:hover {
            background: #333;
            box-shadow: 0 0 10px rgba(0, 124, 186, 0.4);
        }
        
        .sf-program-card strong {
            font-size: 20px;
            display: block;
            margin-bottom: 5px;
        }

        .sf-program-card small {
            color: #aaa;
        }

        .sf-pb-create-new-card {
            background: #1e1e1e;
            border: 2px dashed #007cba;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #007cba;
            font-size: 18px;
            font-weight: bold;
        }

        /* --- State 1: Program Editor --- */
        .sf-editor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .sf-editor-name-wrap {
            display: flex;
            align-items: center;
            flex-grow: 1;
        }
        
        .sf-editor-name-wrap input {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
            padding: 5px;
            background: transparent;
            border: none;
            color: white;
            flex-grow: 1;
        }
        
        .sf-editor-name-wrap .dashicons {
            margin-left: 10px;
            cursor: pointer;
            color: #aaa;
        }
        
        .sf-editor-actions {
            display: flex;
            gap: 10px;
        }
        
        .sf-editor-exercises-list {
            border: 1px solid #3a3a3a;
            border-radius: 8px;
            padding: 15px;
            background: #2a2a2a;
        }
        
        .sf-exercise-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 50px;
            gap: 15px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px dashed #3a3a3a;
        }
        
        .sf-exercise-row:last-child {
            border-bottom: none;
        }
        
        .sf-exercise-row strong {
            font-size: 16px;
        }
        
        .sf-exercise-row input[type='number'] {
            width: 100%;
            text-align: center;
            padding: 8px;
            background: #3a3a3a;
            border: 1px solid #444;
            color: #f0f0f0;
            border-radius: 4px;
        }
        
        .sf-exercise-row .remove-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: #d9534f;
            padding: 0;
        }

        /* --- State 2 & 3: Selector/Creator --- */
        .sf-selector-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .sf-muscle-group-selector {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding-bottom: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid #333;
        }
        
        .sf-muscle-group-selector button {
            background: #444;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            white-space: nowrap;
        }

        .sf-muscle-group-selector button.active {
            background: #007cba;
            font-weight: bold;
        }

        .sf-exercise-selector-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }

        .sf-exercise-select-card {
            background: #2a2a2a;
            border: 1px solid #3a3a3a;
            border-radius: 8px;
            padding: 15px;
            transition: border-color 0.2s;
            cursor: pointer;
            position: relative;
        }

        .sf-exercise-select-card.selected {
            border-color: #007cba;
            box-shadow: 0 0 8px rgba(0, 124, 186, 0.7);
        }

        .sf-exercise-select-card .dashicons-yes {
            position: absolute;
            top: 5px;
            right: 5px;
            color: #28a745;
            font-size: 24px;
            background: rgba(40, 167, 69, 0.2);
            border-radius: 50%;
            padding: 3px;
        }

        .sf-exercise-select-card strong {
            display: block;
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .sf-exercise-select-card small {
            color: #aaa;
        }
        
        /* State 3: New Exercise Form */
        .sf-new-exercise-form .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
        }
        
        .sf-new-exercise-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .sf-new-exercise-form select {
            padding: 10px;
            border: 1px solid #444;
            border-radius: 4px;
            background: #2a2a2a;
            color: #f0f0f0;
            font-size: 16px;
            width: 100%;
            box-sizing: border-box;
        }
        
        /* Utility */
        .sf-builder-wrap .sf-loading, 
        .sf-builder-wrap .sf-error, 
        .sf-builder-wrap .sf-empty {
            text-align: center;
            padding: 50px;
            font-size: 18px;
            color: #aaa;
        }
        .sf-builder-wrap .sf-loading {
            color: #007cba;
        }
        .sf-builder-wrap .sf-error {
            color: #d9534f;
        }
        ";
	}

	/**
	 * FED-compatible JS output (EXACT SAME AS VERSION 6)
	 */
	public function output_inline_js_fed() {
		$ajax_url = esc_url( admin_url( 'admin-ajax.php' ) );
		$nonce = wp_create_nonce( 'sf_nonce' );

		$js = <<<JS
jQuery(document).ready(function($) {
    // FED Compatibility: Initialize when content loads
    function initWorkoutNavigator() {
        if (typeof window.sfInitialized === "undefined" && $("#sf-programs-view").length) {
            window.sfInitialized = true;
            window.sfWorkoutNavigatorInit();
        }
    }
    
    // Initial load
    setTimeout(initWorkoutNavigator, 100);
    
    // Monitor for FED dynamic content loading
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length > 0) {
                setTimeout(initWorkoutNavigator, 300);
            }
        });
    });
    
    if (document.body) {
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
    // Main navigator functionality
    window.sfWorkoutNavigatorInit = function() {
        const ajaxUrl = '{$ajax_url}';
        const nonce = '{$nonce}';

        // Global storage for schedule data
        let sfScheduleData = {};

        // --------- 3-LEVEL NAVIGATION SYSTEM ----------
        function loadWorkouts() {
            const programsView = document.getElementById('sf-programs-view');
            if (!programsView) return;
            
            showLoading(programsView, 'Loading today workouts...');
            hideElement('sf-muscles-view');
            hideElement('sf-exercises-view');

            fetch(ajaxUrl + '?action=get_todays_exercises&nonce=' + nonce)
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
                        '<div class="sf-card-image-container">' +
                            '<div class="image-placeholder">' +
                                '<span class="dashicons dashicons-portfolio"></span>' +
                            '</div>' +
                        '</div>' +
                        '<div class="sf-card-text-overlay">' +
                            '<div class="card-title">' + programName + '</div>' +
                            '<span class="card-subtitle">' + totalExercises + ' Exercises - ' + completedExercises + ' Completed</span>' +
                            '<div class="card-meta">' +
                                '<span>' + (program.muscles ? Object.keys(program.muscles).length : 0) + ' Groups</span>' +
                            '</div>' +
                        '</div>' +
                        '<div class="card-status">' + (completedExercises === totalExercises && totalExercises > 0 ? '✅' : '') + '</div>' +
                    '</div>';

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
                
                // Create image section
                let imageHtml = '';
                if (muscleData.muscle_photo_url) {
                    imageHtml = '<div class="sf-card-image-container"><img src="' + muscleData.muscle_photo_url + '" alt="' + mg + '" /></div>';
                } else {
                    imageHtml = '<div class="sf-card-image-container"><div class="image-placeholder"><span class="dashicons dashicons-format-image"></span></div></div>';
                }
                
                card.innerHTML = 
                    '<div class="card-content">' +
                        imageHtml +
                        '<div class="sf-card-text-overlay">' +
                            '<div class="card-title">' + mg + '</div>' +
                            '<span class="card-subtitle">' + totalEx + ' Exercises - ' + doneEx + ' Completed</span>' +
                        '</div>' +
                        '<div class="card-status">' + (doneEx === totalEx && totalEx > 0 ? '✅' : '') + '</div>' +
                    '</div>';
                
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
                
                // Create photo section
                let photoHtml = '';
                if (ex.photo_url) {
                    photoHtml = '<div class="sf-exercise-photo"><img src="' + ex.photo_url + '" alt="' + (ex.exercise_name || 'Exercise') + '" /></div>';
                } else {
                    photoHtml = '<div class="sf-exercise-photo"><div class="photo-placeholder">Exercise Photo</div></div>';
                }
                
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
                    const reps = setData ? setData.reps_done : '';
                    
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
                    photoHtml +
                    setsHtml +
                    '<div class="sf-exercise-actions">' +
                        '<button class="sf-save-button" data-ex-id="' + ex.id + '" data-program-id="' + programId + '" data-muscle="' + muscleGroup + '">' +
                            (ex.done ? 'Update Workout' : 'Save Workout') +
                        '</button>' +
                        (ex.done ? '<button class="sf-delete-button" data-ex-id="' + ex.id + '" data-program-id="' + programId + '" data-muscle="' + muscleGroup + '">Delete Log</button>' : '') +
                    '</div>';
                
                exercisesContainer.appendChild(exCard);
            });

            showElement(exercisesView);
            
            // Add click handlers
            exercisesContainer.querySelectorAll('.sf-save-button').forEach(btn => {
                btn.addEventListener('click', function() {
                    saveExerciseData(this);
                });
            });
            
            exercisesContainer.querySelectorAll('.sf-delete-button').forEach(btn => {
                btn.addEventListener('click', function() {
                    const exId = this.dataset.exId;
                    deleteExerciseLog(exId, this);
                });
            });
        }

        function saveExerciseData(button) {
            const exId = button.dataset.exId;
            const programId = button.dataset.programId;
            const muscleGroup = button.dataset.muscle;
            const exerciseCard = button.closest('.sf-exercise-card');
            
            // Collect set data - EACH SET CAN HAVE DIFFERENT VALUES!
            const setsData = [];
            const weightInputs = exerciseCard.querySelectorAll('.sf-set-input.weight');
            const repsInputs = exerciseCard.querySelectorAll('.sf-set-input.reps');
            
            let hasData = false;
            for (let i = 0; i < weightInputs.length; i++) {
                const setNumber = i + 1;
                const weight = parseFloat(weightInputs[i].value) || 0;
                const reps = parseInt(repsInputs[i].value) || 0;
                
                // Include all sets, even if they have 0 values (user can clear them)
                setsData.push({
                    set_number: setNumber,
                    weight: weight,
                    reps: reps
                });
                
                if (weight > 0 || reps > 0) {
                    hasData = true;
                }
            }
            
            if (!hasData) {
                if (!confirm('No weight or reps entered. Save empty workout?')) {
                    return;
                }
            }
            
            console.log('Saving exercise data:', setsData);
            
            // Send to server
            const formData = new FormData();
            formData.append('action', 'save_exercise_data');
            formData.append('nonce', nonce);
            formData.append('program_id', programId);
            formData.append('muscle_group', muscleGroup);
            formData.append('exercise_id', exId);
            formData.append('sets_data_json', JSON.stringify(setsData));

            button.textContent = 'Saving...';
            button.disabled = true;

            fetch(ajaxUrl, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    button.textContent = 'Saved!';
                    button.classList.add('saved');
                    
                    // Instead of reloading, navigate back to muscle groups
                    setTimeout(() => {
                        // Go back to muscle groups view for this program
                        const programData = sfScheduleData.find(p => p.id == programId);
                        if (programData) {
                            showMuscleGroups(programId, programData);
                        }
                    }, 1000);
                } else {
                    alert('Error saving workout: ' + (res.data || 'Unknown error'));
                    button.textContent = 'Save Workout';
                    button.disabled = false;
                }
            })
            .catch(error => {
                alert('Error saving workout');
                button.textContent = 'Save Workout';
                button.disabled = false;
            });
        }

        function deleteExerciseLog(exerciseId, button) {
            if (!confirm('Delete this workout log?')) {
                return;
            }
            
            // Get program ID and muscle group from the button data
            const programId = button.dataset.programId;
            const muscleGroup = button.dataset.muscle;
            
            var formData = new FormData();
            formData.append('action', 'delete_exercise_log');
            formData.append('nonce', nonce);
            formData.append('exercise_id', exerciseId);

            button.textContent = 'Deleting...';
            button.disabled = true;

            fetch(ajaxUrl, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    // Instead of reloading, navigate back to muscle groups
                    const programData = sfScheduleData.find(p => p.id == programId);
                    if (programData) {
                        showMuscleGroups(programId, programData);
                    }
                } else {
                    alert('Error deleting log');
                    button.textContent = 'Delete Log';
                    button.disabled = false;
                }
            })
            .catch(error => {
                alert('Error deleting log');
                button.textContent = 'Delete Log';
                button.disabled = false;
            });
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
        // Setup back buttons
        setupBackButtons();
        
        // Load workouts if navigator is present
        if (document.getElementById('sf-programs-view')) {
            loadWorkouts();
        }
    };
});
JS;

		echo '<script type="text/javascript">' . $js . '</script>';
	}

	/* ==================== SHORTCODES ==================== */

	/**
	 * FED-compatible shortcode (EXACT SAME AS VERSION 6)
	 */
	public function shortcode_navigator_fed() {
		if ( ! is_user_logged_in() ) {
			return '<div class="sunnofitness-navigator"><p>Please log in to view your workouts.</p></div>';
		}
		
		ob_start(); 
		?>
		<div class="sunnofitness-navigator">
			<h3>Today's Workouts</h3>
			
			<div id="sf-programs-view"></div>

			<div id="sf-muscles-view" style="display:none;">
				<button id="sf-back-to-programs" class="sf-back-button">← Back to Programs</button>
				<h4 id="sf-muscles-title"></h4>
				<div id="sf-muscles-container"></div>
			</div>

			<div id="sf-exercises-view" style="display:none;">
				<button id="sf-back-to-muscles" class="sf-back-button">← Back to Muscle Groups</button>
				<h4 id="sf-exercises-title"></h4>
				<div id="sf-exercises-container"></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

    /**
	 * Coach Program Builder Shortcode: [coach_program_builder] (NEW)
	 * REMOVED PERMISSION REQUIREMENT
	 */
	public function shortcode_program_builder() {
		// REMOVED permission check - anyone can access now
		ob_start(); 
		?>
		<div class="sf-builder-wrap">
			<h3>Program Builder</h3>
			
			<div id="sf-pb-list-view">
                <button id="sf-pb-create-new-program" class="sf-pb-button secondary" style="margin-bottom: 20px;">+ Create New Program</button>
                <div id="sf-program-list" class="sf-program-list">
                    <div class="sf-loading">Loading Programs...</div>
                </div>
            </div>

			<div id="sf-pb-editor-view" style="display:none;">
				<div class="sf-editor-header">
                    <div class="sf-editor-name-wrap">
                        <input type="text" id="sf-program-name-input" placeholder="Enter Program Name..." value="New Program">
                        <span class="dashicons dashicons-edit"></span>
                    </div>
                    <div class="sf-editor-actions">
                        <button id="sf-pb-add-exercise" class="sf-pb-button">+ Add Exercise</button>
                        <button id="sf-pb-save-program" class="sf-pb-button">Save Program</button>
                        <button id="sf-pb-delete-program" class="sf-pb-button delete" style="display:none;">Delete</button>
                        <button id="sf-pb-back-to-list" class="sf-pb-button secondary">← Back to List</button>
                    </div>
                </div>
                
                <h4>Exercises in Program</h4>
                <div id="sf-editor-exercises-list" class="sf-editor-exercises-list">
                    <div class="sf-empty">Click 'Add Exercise' to begin building this program.</div>
                </div>
			</div>

			<div id="sf-pb-selector-view" style="display:none;">
                <div class="sf-selector-header">
                    <h4>Select Exercises for <span id="sf-selector-muscle-group-name"></span></h4>
                    <div class="sf-editor-actions">
                        <button id="sf-pb-create-new-ex" class="sf-pb-button secondary">+ Create New Exercise</button>
                        <button id="sf-pb-select-exercise-add" class="sf-pb-button" disabled>Select (0)</button>
                        <button id="sf-pb-back-to-editor" class="sf-pb-button secondary">← Back to Editor</button>
                    </div>
                </div>

                <div id="sf-muscle-group-selector" class="sf-muscle-group-selector">
                    <div class="sf-loading">Loading Muscle Groups...</div>
                </div>
                
                <div id="sf-exercise-selector-grid" class="sf-exercise-selector-grid">
                    </div>
            </div>
            
            <div id="sf-pb-creator-view" style="display:none;">
                <div class="sf-selector-header">
                    <h4>Create New Exercise</h4>
                    <button id="sf-pb-back-to-selector-from-creator" class="sf-pb-button secondary">← Back to Selector</button>
                </div>
                
                <div class="sf-new-exercise-form">
                    <label for="new-ex-name">Exercise Name</label>
                    <input type="text" id="new-ex-name" class="sf-pb-input" placeholder="e.g., Heavy Sled Push">
                    
                    <div class="form-row">
                        <div>
                            <label for="new-ex-muscle">Muscle Group</label>
                            <select id="new-ex-muscle" class="sf-pb-input">
                                <option value="">-- Select Muscle Group --</option>
                                </select>
                        </div>
                        <div>
                            <label for="new-ex-sets">Default Sets</label>
                            <input type="number" id="new-ex-sets" class="sf-pb-input" value="3" min="1">
                        </div>
                        <div>
                            <label for="new-ex-reps">Default Reps</label>
                            <input type="number" id="new-ex-reps" class="sf-pb-input" value="10" min="1">
                        </div>
                    </div>
                    
                    <button id="sf-pb-save-new-exercise" class="sf-pb-button">Save Custom Exercise</button>
                </div>
            </div>
		</div>
		<?php
		return ob_get_clean();
	}

	// ... [All the AJAX handlers from both versions remain the same] ...

	public function ajax_get_todays_exercises() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			wp_send_json_error( 'Not logged in' );
		}

		check_ajax_referer( 'sf_nonce', 'nonce' );

		$today = date( 'Y-m-d' );
		$schedules_table = $wpdb->prefix . 'user_schedules';
		$exercises_table = $this->exercises_table;
		$programs_table = $this->programs_table;
		$exercise_photos_table = $wpdb->prefix . 'exercise_photos';
		$muscle_photos_table = $wpdb->prefix . 'muscle_group_photos';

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
			
			// Get muscle group photo
			$muscle_photo_url = $wpdb->get_var( $wpdb->prepare(
				"SELECT photo_url FROM {$muscle_photos_table} WHERE muscle_group_name = %s", $muscle_group
			) );
			
			// Initialize muscle group if not exists
			if (!isset($output[$program_id]['muscles'][$muscle_group])) {
				$output[$program_id]['muscles'][$muscle_group] = [
					'schedule_id' => $s['id'],
					'muscle_photo_url' => $muscle_photo_url ?: '',
					'exercises' => []
				];
			}

			// Get exercises for this scheduled muscle group
			$exercises = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT e.id, e.exercise_name, e.sets, e.reps, e.post_id, p.photo_url 
					 FROM {$exercises_table} e 
					 LEFT JOIN {$exercise_photos_table} p ON e.id = p.exercise_id 
					 WHERE e.program_id = %d AND e.muscle_group = %s",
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

public function ajax_save_exercise_data() {
    global $wpdb;
    $user_id = get_current_user_id();
    if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

    check_ajax_referer( 'sf_nonce', 'nonce' );

    $exercise_id = isset( $_POST['exercise_id'] ) ? intval( $_POST['exercise_id'] ) : 0;
    $program_id  = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
    $muscle      = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
    $sets_data_json = isset( $_POST['sets_data_json'] ) ? wp_unslash( $_POST['sets_data_json'] ) : '[]';
    $sets_data = json_decode( $sets_data_json, true );

    if ( $exercise_id <= 0 ) wp_send_json_error( 'Invalid exercise' );

    $today = date( 'Y-m-d' );
    $ok = false;

    // Get exercise name for history
    $exercise_name = $wpdb->get_var( $wpdb->prepare(
        "SELECT exercise_name FROM {$this->exercises_table} WHERE id = %d",
        $exercise_id
    ) );

    // 1. Check for existing master log entry
    $existing_history_id = $wpdb->get_var( $wpdb->prepare(
        "SELECT id FROM {$this->history_table} WHERE user_id = %d AND exercise_id = %d AND DATE(completed_at) = %s",
        $user_id, $exercise_id, $today
    ) );
    
    $history_id = 0;
    $is_new_entry = false;

    if ( $existing_history_id ) {
        $history_id = intval($existing_history_id);
        // Delete old set data first
        $wpdb->delete( $this->set_table, array( 'history_id' => $history_id ), array( '%d' ) );
        // Update master log
        $wpdb->update(
            $this->history_table,
            array(
                'completed_at' => current_time( 'mysql' )
            ),
            array( 'id' => $history_id, 'user_id' => $user_id ),
            array( '%s' ),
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
                'notes'        => 'Saved via workout navigator',
                'completed_at' => current_time( 'mysql' )
            ),
            array( '%d', '%d', '%s', '%d', '%s', '%s', '%s' )
        );
        
        if ($inserted) {
            $history_id = $wpdb->insert_id;
            $is_new_entry = true;
        } else {
            wp_send_json_error( 'Database error inserting history log: ' . $wpdb->last_error );
        }
    }
    
    if ($history_id) {
        // 3. Insert new set data - EACH SET CAN HAVE DIFFERENT WEIGHTS AND REPS!
        $sets_ok = true;
        $total_sets = 0;
        $total_reps = 0;
        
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
                if ($insert_set) {
                    $total_sets++;
                    $total_reps += $reps;
                } else {
                    $sets_ok = false;
                    break; 
                }
            }
        }

        if ($sets_ok) {
            // Update the main history record with totals
            $wpdb->update(
                $this->history_table,
                array(
                    'sets_done' => $total_sets,
                    'reps_done' => $total_reps
                ),
                array( 'id' => $history_id ),
                array( '%d', '%d' ),
                array( '%d' )
            );
            $ok = true;

            // NEW: Send notification to coach when exercise is completed
            if ($is_new_entry) {
                $this->send_exercise_completion_notification($user_id, $exercise_name, $muscle, $total_sets, $total_reps);
            }
        } else {
            wp_send_json_error( 'Database error inserting set data.' );
        }
    }

    if ( $ok ) wp_send_json_success();
    wp_send_json_error( 'Saving workout failed.' );
}

/**
 * NEW: Send notification to coach when client completes an exercise
 */
private function send_exercise_completion_notification($client_id, $exercise_name, $muscle_group, $sets_done, $reps_done) {
    // Check if Central Coach Notifications plugin is active
    if (!function_exists('add_central_coach_notification')) {
        error_log("SunnoFitness Navigator: Central Coach Notifications plugin not available");
        return false;
    }

    $client_user = get_userdata($client_id);
    $client_name = $client_user ? $client_user->display_name : 'Client ' . $client_id;

    $title = 'Workout Completed';
    $message = $client_name . ' completed ' . $exercise_name . ' (' . $muscle_group . ') - ' . $sets_done . ' sets x ' . $reps_done . ' reps';

    $data = array(
        'exercise_name' => $exercise_name,
        'muscle_group' => $muscle_group,
        'sets_done' => $sets_done,
        'reps_done' => $reps_done,
        'completed_at' => current_time('mysql')
    );

    // Send notification to coach
    return add_central_coach_notification(
        $client_id,
        'SunnoFitness Pro',
        'workout_completed',
        $title,
        $message,
        $data,
        'medium'
    );
}

public function ajax_delete_exercise_log() {
    global $wpdb;
    $user_id = get_current_user_id();
    if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

    check_ajax_referer( 'sf_nonce', 'nonce' );

    $exercise_id = isset( $_POST['exercise_id'] ) ? intval( $_POST['exercise_id'] ) : 0;
    if ( $exercise_id <= 0 ) wp_send_json_error( 'Invalid exercise' );

    $today = date( 'Y-m-d' );
    
    // Find the history ID and get exercise details before deletion
    $history_data = $wpdb->get_row( $wpdb->prepare(
        "SELECT h.id, h.exercise_name, h.muscle_group, h.sets_done, h.reps_done 
         FROM {$this->history_table} h 
         WHERE h.user_id = %d AND h.exercise_id = %d AND DATE(h.completed_at) = %s",
        $user_id, $exercise_id, $today
    ), ARRAY_A );

    if (!$history_data) wp_send_json_error( 'Log entry not found.' );

    $history_id = $history_data['id'];

    // 1. Delete set data
    $wpdb->delete( $this->set_table, array( 'history_id' => $history_id ), array( '%d' ) );

    // 2. Delete master log
    $deleted = $wpdb->delete( $this->history_table, array( 'id' => $history_id, 'user_id' => $user_id ), array( '%d', '%d' ) );
    
    if ( $deleted !== false ) {
        // NEW: Optionally send notification about deletion (you can remove this if not needed)
        // $this->send_exercise_deletion_notification($user_id, $history_data['exercise_name'], $history_data['muscle_group']);
        wp_send_json_success();
    } else {
        wp_send_json_error( 'Delete failed.' );
    }
}
    
    /* ==================== AJAX HANDLERS (NEW Program Builder) ==================== */

	/**
	 * AJAX: Get list of all non-template programs (ADAPTED TO EXISTING SCHEMA)
	 */
	public function ajax_pb_get_programs() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;
        
        // Show ALL programs (no is_template filter since column doesn't exist)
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
	 * AJAX: Get single program details (name and exercises) (ADAPTED TO EXISTING SCHEMA)
	 */
	public function ajax_pb_get_program() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;
        $program_id = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
        
        if ( $program_id <= 0 ) {
            wp_send_json_error( 'Invalid Program ID' );
        }

        $program = $wpdb->get_row( $wpdb->prepare(
            "SELECT id, name, difficulty, description FROM {$this->programs_table} WHERE id = %d",
            $program_id
        ), ARRAY_A );
        
        if ( !$program ) {
            wp_send_json_error( 'Program not found.' );
        }
        
        // Get all exercises for this program
        $exercises = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, exercise_name, muscle_group, sets, reps, post_id 
             FROM {$this->exercises_table} 
             WHERE program_id = %d 
             ORDER BY muscle_group, exercise_name",
            $program_id
        ), ARRAY_A );

		wp_send_json_success( array( 
            'program_name' => $program['name'], 
            'program_difficulty' => $program['difficulty'],
            'program_description' => $program['description'],
            'exercises' => $exercises 
        ) );
	}

	/**
	 * AJAX: Create or update a program's name (ADAPTED TO EXISTING SCHEMA)
	 */
	public function ajax_pb_save_program() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;
        $program_id   = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
        $program_name = isset( $_POST['program_name'] ) ? sanitize_text_field( $_POST['program_name'] ) : '';

		if ( empty( $program_name ) ) {
			wp_send_json_error( 'Program name is required' );
        }

        $ok = false;
        $new_id = $program_id;
        
        if ( $program_id > 0 ) {
            // Update existing program
            $ok = $wpdb->update(
                $this->programs_table,
                array( 'name' => $program_name ),
                array( 'id' => $program_id ),
                array( '%s' ),
                array( '%d' )
            );
        } else {
            // Insert new program - remove is_template since column doesn't exist
            $ok = $wpdb->insert(
                $this->programs_table,
                array( 
                    'name' => $program_name,
                    'difficulty' => 'Medium',
                    'description' => '',
                ),
                array( '%s', '%s', '%s' )
            );
            $new_id = $wpdb->insert_id;
        }

		if ( $ok !== false ) {
			wp_send_json_success( array( 'new_program_id' => $new_id ) );
		} else {
			wp_send_json_error( 'Database error saving program: ' . $wpdb->last_error );
		}
	}
    
    /**
	 * AJAX: Delete a program and all its exercises (ADAPTED TO EXISTING SCHEMA)
	 */
	public function ajax_pb_delete_program() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;
        $program_id = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;

		if ( $program_id <= 0 || $program_id == self::TEMPLATE_PROGRAM_ID ) {
			wp_send_json_error( 'Invalid or protected Program ID' );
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
            $wpdb->query( 'COMMIT' ); // Commit if program deleted
			wp_send_json_success();
		} else {
            $wpdb->query( 'ROLLBACK' ); // Rollback on error
			wp_send_json_error( 'Database error deleting program: ' . $wpdb->last_error );
		}
	}
    
    /**
	 * AJAX: Update sets/reps for an exercise in a specific program (NEW)
	 */
	public function ajax_pb_update_exercise() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;
        $ex_id = isset( $_POST['program_exercise_id'] ) ? intval( $_POST['program_exercise_id'] ) : 0;
        $field = isset( $_POST['field'] ) ? sanitize_key( $_POST['field'] ) : '';
        $value = isset( $_POST['value'] ) ? intval( $_POST['value'] ) : 0;
        
        if ( $ex_id <= 0 || !in_array($field, ['sets', 'reps']) || $value < 1 ) {
            wp_send_json_error( 'Invalid data' );
        }
        
        $set_data = ( $field === 'sets' ) ? array( 'sets' => $value ) : array( 'reps' => $value );
        $ok = $wpdb->update(
            $this->exercises_table,
            $set_data,
            array( 'id' => $ex_id ),
            array( '%d' ),
            array( '%d' )
        );

		if ( $ok !== false ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Database error updating exercise: ' . $wpdb->last_error );
		}
	}

    /**
	 * AJAX: Remove an exercise from a program (NEW)
	 */
	public function ajax_pb_remove_exercise() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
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
	 * AJAX: Get all exercises from the muscle groups table (ADAPTED TO EXISTING SCHEMA)
	 */
	public function ajax_pb_get_exercises() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;

		// Use 'group_name' instead of 'muscle_group_name' to match your database schema
		$all_exercises = $wpdb->get_results(
            "SELECT group_name, exercise_name 
             FROM {$this->muscle_groups_table} 
             ORDER BY group_name, exercise_name",
            ARRAY_A
        );
        
        $grouped_exercises = [];
        $muscle_groups = [];

        foreach ($all_exercises as $ex) {
            $mg = $ex['group_name']; // Use 'group_name' not 'muscle_group_name'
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
	 * AJAX: Create a new exercise and add it to the muscle groups table (ADAPTED TO EXISTING SCHEMA)
	 */
	public function ajax_pb_create_exercise() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;

        $name   = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $muscle = isset( $_POST['muscle'] ) ? sanitize_text_field( $_POST['muscle'] ) : '';
        $sets   = isset( $_POST['sets'] ) ? intval( $_POST['sets'] ) : 0;
        $reps   = isset( $_POST['reps'] ) ? intval( $_POST['reps'] ) : 0;

        if ( empty($name) || empty($muscle) || $sets < 1 || $reps < 1 ) {
            wp_send_json_error( 'Invalid exercise data.' );
        }
        
        // Use 'group_name' instead of 'muscle_group_name' to match your database schema
        $ok = $wpdb->insert(
            $this->muscle_groups_table,
            array(
                'group_name' => $muscle, // Use 'group_name' not 'muscle_group_name'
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
	 * AJAX: Add selected exercise to the current program (ADAPTED TO EXISTING SCHEMA)
	 */
	public function ajax_pb_add_exercise() {
        check_ajax_referer( 'sf_pb_nonce', 'nonce' );
		global $wpdb;

        $program_id     = isset( $_POST['program_id'] ) ? intval( $_POST['program_id'] ) : 0;
        $muscle_group   = isset( $_POST['muscle_group'] ) ? sanitize_text_field( $_POST['muscle_group'] ) : '';
        $exercise_name  = isset( $_POST['exercise_name'] ) ? sanitize_text_field( $_POST['exercise_name'] ) : '';
        $sets           = isset( $_POST['sets'] ) ? intval( $_POST['sets'] ) : 3;
        $reps           = isset( $_POST['reps'] ) ? intval( $_POST['reps'] ) : 10;

        if ( $program_id <= 0 || empty($muscle_group) || empty($exercise_name) || $sets < 1 || $reps < 1 ) {
            wp_send_json_error( 'Invalid program or exercise data.' );
        }
        
        // Try to find post ID for the exercise name
        $post_id = $this->wpt_find_exercise_post_id($exercise_name);

        // Add the exercise to the program_exercises table
        $ok = $wpdb->insert(
            $this->exercises_table,
            array(
                'program_id'    => $program_id,
                'exercise_name' => $exercise_name,
                'muscle_group'  => $muscle_group,
                'sets'          => $sets,
                'reps'          => $reps,
                'post_id'       => $post_id
            ),
            array( '%d', '%s', '%s', '%d', '%d', '%d' )
        );
        
        if ( $ok ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Database error adding exercise to program: ' . $wpdb->last_error );
		}
	}
}

// Initialize plugin
new SunnoFitness_Navigator();