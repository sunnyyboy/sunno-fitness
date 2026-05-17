<?php
/**
 * Plugin Name: SunnoFitness 3-Level Workout Navigator
 * Description: Simple 3-level navigation system for workout tracking - Programs → Muscle Groups → Exercises
 * Version: 1.9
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

		// Admin menu
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );

		// Enqueue assets - UPDATED FOR FED COMPATIBILITY
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Shortcode
		add_shortcode( 'workout_navigator', array( $this, 'shortcode_navigator' ) );

		// AJAX endpoints
		add_action( 'wp_ajax_get_todays_exercises', array( $this, 'ajax_get_todays_exercises' ) );
		add_action( 'wp_ajax_save_exercise_data', array( $this, 'ajax_save_exercise_data' ) );
		add_action( 'wp_ajax_delete_exercise_log', array( $this, 'ajax_delete_exercise_log' ) );
		add_action( 'wp_ajax_sf_save_exercise_photo', array( $this, 'ajax_save_exercise_photo' ) );
		add_action( 'wp_ajax_sf_save_muscle_photo', array( $this, 'ajax_save_muscle_photo' ) );
	}

	/**
	 * Activation: create tables if needed
	 */
	public function on_activate() {
		$this->create_history_table();
		$this->create_set_table();
		$this->create_exercise_photos_table();
		$this->create_muscle_group_photos_table();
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

	/**
	 * Create exercise photos table
	 */
	private function create_exercise_photos_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$table_name = $wpdb->prefix . 'exercise_photos';

		// Check if table exists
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
	 * Create muscle group photos table
	 */
	private function create_muscle_group_photos_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$table_name = $wpdb->prefix . 'muscle_group_photos';

		// Check if table exists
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
	 * Add admin menu
	 */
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

	/**
	 * Admin photos page
	 */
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

		// Get all muscle groups
		$exercises_table = $wpdb->prefix . 'program_exercises';
		$muscle_groups = $wpdb->get_col("SELECT DISTINCT muscle_group FROM {$exercises_table} ORDER BY muscle_group");
		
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

			<!-- Muscle Groups Photos Section -->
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

			<!-- Exercise Photos Section -->
			<div class="card" style="margin-top: 20px;">
				<h2>Exercise Photos</h2>
				<p>Manage photos for individual exercises.</p>

				<?php 
				// Get all exercises
				$photos_table = $wpdb->prefix . 'exercise_photos';
				$exercises = $wpdb->get_results("
					SELECT e.id, e.exercise_name, e.muscle_group, p.photo_url 
					FROM {$exercises_table} e 
					LEFT JOIN {$photos_table} p ON e.id = p.exercise_id 
					ORDER BY e.muscle_group, e.exercise_name
				", ARRAY_A );
				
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

	/**
	 * Handle exercise photo deletion
	 */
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

	/**
	 * Handle muscle group photo deletion
	 */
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

	/**
	 * AJAX handler for saving exercise photo
	 */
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

	/**
	 * AJAX handler for saving muscle group photo
	 */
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

	/**
	 * Enqueue assets - UPDATED FOR FED COMPATIBILITY
	 */
	public function enqueue_assets() {
		// Only load CSS, no external dependencies
		$css = $this->get_css();
		wp_add_inline_style( 'wp-block-library', $css );
		
		// Add FED compatibility script
		add_action( 'wp_footer', array( $this, 'output_fed_compatibility_js' ), 20 );
	}

	/**
	 * FED Compatibility Script - Similar to Nutrition Tracker
	 */
	public function output_fed_compatibility_js() {
		$ajax_url = esc_url( admin_url( 'admin-ajax.php' ) );
		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// FED Compatibility: Re-initialize when content loads dynamically
			function initWorkoutNavigator() {
				if ($("#sf-programs-view").length && typeof window.sfInitialized === "undefined") {
					window.sfInitialized = true;
					console.log('Initializing Workout Navigator in FED...');
					
					// Your existing initialization code here
					if (typeof window.sfInitialize === "function") {
						window.sfInitialize();
					}
					
					// Load workouts
					if (typeof loadWorkouts === "function") {
						loadWorkouts();
					}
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
			
			// Also listen for FED-specific events
			$(document).on('fed_content_loaded', initWorkoutNavigator);
			$(window).on('hashchange', initWorkoutNavigator);
		});
		</script>
		<?php
		
		// Also output the main JS functionality
		$this->output_inline_js();
	}

	/**
	 * Enqueue admin assets
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_sunnofitness-photos' !== $hook ) {
			return;
		}
		
		wp_enqueue_media();
		wp_enqueue_script( 'jquery' );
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
			color: #e0e0e0;
			background: #1e1e1e;
		}
		
		.sunnofitness-navigator h3 {
			color: #ffffff;
			margin-bottom: 20px;
			font-size: 24px;
			font-weight: 600;
		}
		
		.sunnofitness-navigator h4 {
			color: #ffffff;
			margin-bottom: 20px;
			font-size: 20px;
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
			background: #2d2d2d;
			color: white; 
			border: 1px solid #444;
			padding: 0;
			border-radius: 12px;
			box-shadow: 0 4px 10px rgba(0,0,0,0.3);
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
			box-shadow: 0 6px 15px rgba(0,0,0,0.4);
			background: #363636;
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
			background: rgba(255,255,255,0.05);
			display: flex;
			align-items: center;
			justify-content: center;
			color: rgba(255,255,255,0.5);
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
			color: #ffffff;
		}
		
		.sf-level-card .card-subtitle {
			font-size: 13px;
			color: #b0b0b0;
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
			background: #2d2d2d;
			color: #e0e0e0;
			border: 1px solid #444;
			padding: 20px;
			margin-bottom: 20px;
			border-radius: 8px;
			box-shadow: 0 2px 8px rgba(0,0,0,0.3);
		}
		
		.sf-exercise-card.done {
			background: #1e3a1e;
			border-color: #2d5a2d;
		}
		
		.sf-exercise-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 20px;
			padding-bottom: 15px;
			border-bottom: 2px solid #444;
		}
		
		.sf-exercise-name {
			font-size: 20px;
			font-weight: bold;
			color: #ffffff;
		}
		
		.sf-exercise-target {
			font-size: 16px;
			color: #b0b0b0;
			background: #363636;
			padding: 8px 12px;
			border-radius: 6px;
			border: 1px solid #555;
		}
		
		/* Photo Section */
		.sf-exercise-photo {
			text-align: center;
			margin: 20px 0;
			padding: 15px;
			background: #363636;
			border-radius: 8px;
			border: 1px solid #444;
		}
		
		.sf-exercise-photo img {
			max-width: 300px;
			max-height: 200px;
			width: auto;
			height: auto;
			border-radius: 6px;
			box-shadow: 0 2px 8px rgba(0,0,0,0.3);
		}
		
		.sf-exercise-photo .photo-placeholder {
			width: 300px;
			height: 200px;
			background: #2d2d2d;
			border: 2px dashed #555;
			border-radius: 6px;
			display: flex;
			align-items: center;
			justify-content: center;
			color: #888;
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
			color: #ffffff;
			padding: 10px 0;
			border-bottom: 1px solid #444;
		}
		
		.sf-set-row {
			display: contents;
		}
		
		.sf-set-number {
			font-weight: bold;
			color: #b0b0b0;
			text-align: center;
			padding: 8px;
			background: #363636;
			border-radius: 4px;
			border: 1px solid #444;
		}
		
		.sf-set-input {
			padding: 10px;
			border: 2px solid #555;
			border-radius: 6px;
			font-size: 14px;
			text-align: center;
			transition: border-color 0.2s;
			background: #2d2d2d;
			color: #e0e0e0;
		}
		
		.sf-set-input:focus {
			outline: none;
			border-color: #007cba;
			background: #363636;
		}
		
		.sf-set-input::placeholder {
			color: #888;
		}
		
		.sf-set-input.weight {
			background: #3d2e1a;
			border-color: #66543a;
		}
		
		.sf-set-input.weight:focus {
			border-color: #ffa500;
		}
		
		.sf-set-input.reps {
			background: #1a2e3d;
			border-color: #3a5466;
		}
		
		.sf-set-input.reps:focus {
			border-color: #008cba;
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
			border: 1px solid #2e8b57;
		}
		
		.sf-save-button:hover {
			background: #218838;
			transform: translateY(-1px);
			border-color: #218838;
		}
		
		.sf-save-button.saved {
			background: #007cba;
			border-color: #005a87;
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
			border: 1px solid #c9302c;
		}
		
		.sf-delete-button:hover {
			background: #c9302c;
			border-color: #ac2925;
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
			border: 1px solid #666;
		}
		
		.sf-back-button:hover {
			background: #666;
			border-color: #777;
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
			color: #b0b0b0;
			font-size: 16px;
			background: #2d2d2d;
			border-radius: 8px;
			border: 1px solid #444;
		}
		
		.sf-error {
			text-align: center;
			padding: 40px;
			color: #e74c3c;
			font-size: 16px;
			background: #2d2d2d;
			border-radius: 8px;
			border: 1px solid #444;
		}
		
		.sf-empty {
			text-align: center;
			padding: 40px;
			color: #888;
			font-size: 16px;
			background: #2d2d2d;
			border-radius: 8px;
			border: 1px solid #444;
		}
		
		/* Scrollbar styling for dark theme */
		.sf-level-container::-webkit-scrollbar {
			height: 8px;
		}
		
		.sf-level-container::-webkit-scrollbar-track {
			background: #2d2d2d;
			border-radius: 4px;
		}
		
		.sf-level-container::-webkit-scrollbar-thumb {
			background: #555;
			border-radius: 4px;
		}
		
		.sf-level-container::-webkit-scrollbar-thumb:hover {
			background: #666;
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
    
    // Make functions globally available for FED
    window.loadWorkouts = loadWorkouts;
    window.showMuscleGroups = showMuscleGroups;
    window.showExercises = showExercises;
    window.saveExerciseData = saveExerciseData;
    window.deleteExerciseLog = deleteExerciseLog;
    
    // Global initializer for FED
    window.sfInitialize = function() {
        console.log('Workout Navigator Global Initializer Called');
        setupBackButtons();
        loadWorkouts();
    };

    // Force reinitialization function
    function forceReinitialize() {
        if ($('#sf-programs-view').length) {
            console.log('Force reinitializing workout navigator');
            window.sfInitialized = false;
            setTimeout(function() {
                if (typeof window.sfInitialize === "function") {
                    window.sfInitialize();
                }
                if (typeof loadWorkouts === "function") {
                    loadWorkouts();
                }
            }, 500);
        }
    }

    // --------- 3-LEVEL NAVIGATION SYSTEM ----------
    function loadWorkouts() {
        const programsView = document.getElementById('sf-programs-view');
        if (!programsView) {
            console.log('Programs view not found, waiting for FED...');
            return;
        }
        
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

    // --------- FED COMPATIBILITY ----------
    // Try multiple initialization methods
    $(document).ready(function() {
        setTimeout(forceReinitialize, 100);
        setTimeout(forceReinitialize, 1000);
        setTimeout(forceReinitialize, 2000);
    });
    
    $(window).on('load', forceReinitialize);
    $(window).on('popstate', forceReinitialize);

    // FED specific events
    $(document).on('fed_page_changed', forceReinitialize);
    $(document).on('ajaxComplete', forceReinitialize);

    // Initial setup
    setupBackButtons();
    
    // If navigator is already present, initialize it
    if (document.getElementById('sf-programs-view')) {
        console.log('Workout Navigator found, initializing...');
        loadWorkouts();
    }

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
	 * Get today's scheduled exercises with set data and photos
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

	/**
	 * Save exercise data - ONE BUTTON SAVES EVERYTHING!
	 */
	public function ajax_save_exercise_data() {
		global $wpdb;
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) wp_send_json_error( 'Not logged in' );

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
            } else {
                wp_send_json_error( 'Database error inserting set data.' );
            }
        }

		if ( $ok ) wp_send_json_success();
		wp_send_json_error( 'Saving workout failed.' );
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