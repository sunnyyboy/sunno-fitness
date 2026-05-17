<?php
/**
 * Plugin Name: SunnoFitness Exercise Editor
 * Description: Advanced editor for managing muscle groups, exercises, and post associations for SunnoFitness Pro.
 * Version: 1.0
 * Author: Your Name
 * Text Domain: sunnofitness-editor
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SunnoFitness_Exercise_Editor {

	private $exercises_table;

	public function __construct() {
		global $wpdb;
		$this->exercises_table = $wpdb->prefix . 'program_exercises';

		// Activation hook
		register_activation_hook( __FILE__, array( $this, 'on_activate' ) );

		// Admin menu
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		
		// Admin scripts
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		
		// AJAX handlers
		add_action( 'wp_ajax_sf_add_muscle_group', array( $this, 'ajax_add_muscle_group' ) );
		add_action( 'wp_ajax_sf_delete_muscle_group', array( $this, 'ajax_delete_muscle_group' ) );
		add_action( 'wp_ajax_sf_add_exercise', array( $this, 'ajax_add_exercise' ) );
		add_action( 'wp_ajax_sf_edit_exercise', array( $this, 'ajax_edit_exercise' ) );
		add_action( 'wp_ajax_sf_delete_exercise', array( $this, 'ajax_delete_exercise' ) );
		add_action( 'wp_ajax_sf_update_exercise_post', array( $this, 'ajax_update_exercise_post' ) );
		add_action( 'wp_ajax_sf_search_posts', array( $this, 'ajax_search_posts' ) );
		
		// Shortcode
		add_shortcode( 'sunnofitness_exercise_editor', array( $this, 'shortcode_editor' ) );
	}

	/**
	 * Activation: Check if required tables exist
	 */
	public function on_activate() {
		$this->check_tables_exist();
	}

	/**
	 * Check if required tables exist
	 */
	private function check_tables_exist() {
		global $wpdb;
		
		// Check if exercises table exists
		$exercises_table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$this->exercises_table}'" ) === $this->exercises_table;
		
		if ( ! $exercises_table_exists ) {
			// Deactivate plugin and show error
			deactivate_plugins( plugin_basename( __FILE__ ) );
			wp_die( 
				'<strong>SunnoFitness Exercise Editor</strong> requires the main SunnoFitness Pro plugin to be installed and activated first. Please install and activate SunnoFitness Pro before activating this plugin.',
				'Plugin Dependency Error',
				array( 'back_link' => true )
			);
		}
	}

	/**
	 * Check if tables exist (silent version)
	 */
	private function check_tables_exist_silent() {
		global $wpdb;
		return $wpdb->get_var( "SHOW TABLES LIKE '{$this->exercises_table}'" ) === $this->exercises_table;
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_menu_page(
			'SunnoFitness Exercise Editor',
			'Exercise Editor',
			'manage_options',
			'sunnofitness-editor',
			array( $this, 'admin_page' ),
			'dashicons-editor-table',
			30
		);
	}

	/**
	 * Enqueue admin scripts and styles
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'toplevel_page_sunnofitness-editor' !== $hook ) {
			return;
		}

		// Inline CSS
		add_action( 'admin_head', array( $this, 'admin_inline_css' ) );
		
		// Inline JS
		add_action( 'admin_footer', array( $this, 'admin_inline_js' ) );
	}

	/**
	 * Admin inline CSS
	 */
	public function admin_inline_css() {
		?>
		<style>
		/* SunnoFitness Exercise Editor Styles */
		.sf-editor-container {
			margin-top: 20px;
		}

		.sf-section {
			margin-bottom: 40px;
		}

		.sf-card {
			background: #fff;
			border: 1px solid #ccd0d4;
			border-radius: 4px;
			padding: 20px;
			margin-bottom: 20px;
		}

		.sf-card h3 {
			margin-top: 0;
			border-bottom: 1px solid #eee;
			padding-bottom: 10px;
		}

		.sf-form-row {
			margin-bottom: 15px;
			display: flex;
			align-items: center;
			gap: 10px;
		}

		.sf-form-row label {
			min-width: 120px;
			font-weight: 600;
		}

		.sf-form-row input[type="text"],
		.sf-form-row input[type="number"],
		.sf-form-row select {
			margin-right: 10px;
		}

		.sf-grid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
			gap: 10px;
			margin-top: 15px;
		}

		.sf-muscle-group-item {
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 10px;
			background: #f8f9fa;
			border: 1px solid #dee2e6;
			border-radius: 4px;
		}

		.sf-table-container {
			overflow-x: auto;
		}

		/* Post Search Styles */
		.post-search-container {
			position: relative;
			min-width: 250px;
		}

		.post-search-input {
			width: 100%;
		}

		.post-search-results {
			position: absolute;
			top: 100%;
			left: 0;
			right: 0;
			background: white;
			border: 1px solid #ccc;
			border-top: none;
			max-height: 200px;
			overflow-y: auto;
			z-index: 1000;
			display: none;
		}

		.post-search-result-item {
			padding: 8px 12px;
			cursor: pointer;
			border-bottom: 1px solid #eee;
		}

		.post-search-result-item:hover {
			background: #f0f0f0;
		}

		.post-search-result-item:last-child {
			border-bottom: none;
		}

		.post-actions {
			margin-top: 5px;
			display: flex;
			gap: 5px;
		}

		.instance-count {
			background: #007cba;
			color: white;
			border-radius: 12px;
			padding: 2px 8px;
			font-size: 12px;
			margin-left: 8px;
		}

		/* Modal Styles */
		.sf-modal {
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;
			background: rgba(0, 0, 0, 0.5);
			display: flex;
			align-items: center;
			justify-content: center;
			z-index: 9999;
		}

		.sf-modal-content {
			background: white;
			border-radius: 8px;
			width: 90%;
			max-width: 600px;
			max-height: 90vh;
			overflow-y: auto;
		}

		.sf-modal-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 20px;
			border-bottom: 1px solid #eee;
		}

		.sf-modal-close {
			font-size: 24px;
			cursor: pointer;
			color: #666;
		}

		.sf-modal-body {
			padding: 20px;
		}

		/* Button Styles */
		.button-small {
			padding: 4px 8px;
			font-size: 12px;
		}

		.button-danger {
			background: #dc3545;
			border-color: #dc3545;
			color: white;
		}

		.button-danger:hover {
			background: #c82333;
			border-color: #bd2130;
		}

		/* Responsive */
		@media (max-width: 768px) {
			.sf-form-row {
				flex-direction: column;
				align-items: flex-start;
			}
			
			.sf-form-row label {
				min-width: auto;
				margin-bottom: 5px;
			}
			
			.post-actions {
				flex-direction: column;
			}
		}
		</style>
		<?php
	}

	/**
	 * Admin inline JavaScript
	 */
	public function admin_inline_js() {
		$nonce = wp_create_nonce( 'sf_editor_nonce' );
		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Add Muscle Group
			$('#add_muscle_group').on('click', function() {
				const muscleGroup = $('#new_muscle_group').val().trim();
				
				if (!muscleGroup) {
					alert('Please enter a muscle group name.');
					return;
				}
				
				$.post('<?php echo admin_url('admin-ajax.php'); ?>', {
					action: 'sf_add_muscle_group',
					muscle_group: muscleGroup,
					nonce: '<?php echo $nonce; ?>'
				}, function(response) {
					if (response.success) {
						alert(response.data.message);
						$('#new_muscle_group').val('');
						location.reload();
					} else {
						alert(response.data);
					}
				}).fail(function() {
					alert('Network error occurred.');
				});
			});

			// Delete Muscle Group
			$(document).on('click', '.delete-muscle-group', function() {
				if (!confirm('Are you sure you want to delete this muscle group? This will delete all exercises in this group.')) {
					return;
				}
				
				const muscleGroup = $(this).data('muscle');
				
				$.post('<?php echo admin_url('admin-ajax.php'); ?>', {
					action: 'sf_delete_muscle_group',
					muscle_group: muscleGroup,
					nonce: '<?php echo $nonce; ?>'
				}, function(response) {
					if (response.success) {
						alert(response.data.message);
						location.reload();
					} else {
						alert(response.data);
					}
				}).fail(function() {
					alert('Network error occurred.');
				});
			});

			// Add Exercise
			$('#add_exercise_form').on('submit', function(e) {
				e.preventDefault();
				
				const exerciseName = $('#exercise_name').val().trim();
				const muscleGroup = $('#exercise_muscle_group').val();
				
				if (!exerciseName) {
					alert('Please enter an exercise name.');
					return;
				}
				
				if (!muscleGroup) {
					alert('Please select a muscle group.');
					return;
				}
				
				$.post('<?php echo admin_url('admin-ajax.php'); ?>', {
					action: 'sf_add_exercise',
					muscle_group: muscleGroup,
					exercise_name: exerciseName,
					sets: $('#exercise_sets').val(),
					reps: $('#exercise_reps').val(),
					nonce: '<?php echo $nonce; ?>'
				}, function(response) {
					if (response.success) {
						alert(response.data.message);
						$('#add_exercise_form')[0].reset();
						location.reload();
					} else {
						alert(response.data);
					}
				}).fail(function() {
					alert('Network error occurred.');
				});
			});

			// Edit Exercise - Open Modal
			$(document).on('click', '.edit-exercise', function() {
				const exerciseName = $(this).data('exercise-name');
				const muscleGroup = $(this).data('muscle-group');
				const row = $(this).closest('tr');
				
				$('#edit_exercise_name').val(exerciseName);
				$('#edit_exercise_muscle_group').val(muscleGroup);
				$('#edit_exercise_name_display').val(exerciseName);
				$('#edit_exercise_muscle_group_display').val(muscleGroup);
				
				const setsReps = row.find('.sets-reps').text().split(' x ');
				$('#edit_exercise_sets').val(setsReps[0]);
				$('#edit_exercise_reps').val(setsReps[1]);
				
				$('#edit_exercise_modal').show();
			});

			// Edit Exercise - Submit
			$('#edit_exercise_form').on('submit', function(e) {
				e.preventDefault();
				
				const oldExerciseName = $('#edit_exercise_name').val();
				const oldMuscleGroup = $('#edit_exercise_muscle_group').val();
				const newExerciseName = $('#edit_exercise_name_display').val();
				const newMuscleGroup = $('#edit_exercise_muscle_group_display').val();
				const newSets = $('#edit_exercise_sets').val();
				const newReps = $('#edit_exercise_reps').val();
				
				$.post('<?php echo admin_url('admin-ajax.php'); ?>', {
					action: 'sf_edit_exercise',
					old_exercise_name: oldExerciseName,
					old_muscle_group: oldMuscleGroup,
					new_exercise_name: newExerciseName,
					new_muscle_group: newMuscleGroup,
					sets: newSets,
					reps: newReps,
					nonce: '<?php echo $nonce; ?>'
				}, function(response) {
					if (response.success) {
						alert(response.data.message);
						$('#edit_exercise_modal').hide();
						location.reload();
					} else {
						alert(response.data);
					}
				}).fail(function() {
					alert('Network error occurred.');
				});
			});

			// Delete Exercise
			$(document).on('click', '.delete-exercise', function() {
				if (!confirm('Are you sure you want to delete this exercise? This will delete ALL instances of this exercise across all programs.')) {
					return;
				}
				
				const exerciseName = $(this).data('exercise-name');
				const muscleGroup = $(this).data('muscle-group');
				
				$.post('<?php echo admin_url('admin-ajax.php'); ?>', {
					action: 'sf_delete_exercise',
					exercise_name: exerciseName,
					muscle_group: muscleGroup,
					nonce: '<?php echo $nonce; ?>'
				}, function(response) {
					if (response.success) {
						alert(response.data.message);
						location.reload();
					} else {
						alert(response.data);
					}
				}).fail(function() {
					alert('Network error occurred.');
				});
			});

			// Post Search
			$(document).on('input', '.post-search-input', function() {
				const input = $(this);
				const searchTerm = input.val();
				const resultsContainer = input.siblings('.post-search-results');
				
				if (searchTerm.length < 2) {
					resultsContainer.hide().empty();
					return;
				}
				
				$.post('<?php echo admin_url('admin-ajax.php'); ?>', {
					action: 'sf_search_posts',
					search: searchTerm,
					nonce: '<?php echo $nonce; ?>'
				}, function(response) {
					if (response.success) {
						resultsContainer.empty();
						
						if (response.data.posts.length > 0) {
							response.data.posts.forEach(function(post) {
								resultsContainer.append(
									`<div class="post-search-result-item" data-post-id="${post.id}">
										<strong>${post.title}</strong> (${post.type})
									</div>`
								);
							});
							resultsContainer.show();
						} else {
							resultsContainer.hide();
						}
					}
				});
			});

			// Select Post from Search Results
			$(document).on('click', '.post-search-result-item', function() {
				const postId = $(this).data('post-id');
				const postTitle = $(this).find('strong').text();
				const input = $(this).closest('.post-search-container').find('.post-search-input');
				const exerciseName = input.data('exercise-name');
				const muscleGroup = input.data('muscle-group');
				
				input.val(postTitle);
				input.data('post-id', postId);
				$(this).closest('.post-search-results').hide().empty();
				
				// Update the association for ALL instances of this exercise
				updateExercisePostAssociation(exerciseName, muscleGroup, postId, input);
			});

			// Clear Post Association
			$(document).on('click', '.clear-post', function() {
				const exerciseName = $(this).data('exercise-name');
				const muscleGroup = $(this).data('muscle-group');
				const input = $(this).closest('.post-search-container').find('.post-search-input');
				
				if (confirm('Are you sure you want to clear the post association for ALL instances of this exercise?')) {
					updateExercisePostAssociation(exerciseName, muscleGroup, 0, input);
				}
			});

			// Modal Close
			$('.sf-modal-close').on('click', function() {
				$('#edit_exercise_modal').hide();
			});

			// Close modal when clicking outside
			$(window).on('click', function(e) {
				if ($(e.target).hasClass('sf-modal')) {
					$('.sf-modal').hide();
				}
			});

			// Helper function to update exercise post association for ALL instances
			function updateExercisePostAssociation(exerciseName, muscleGroup, postId, input) {
				$.post('<?php echo admin_url('admin-ajax.php'); ?>', {
					action: 'sf_update_exercise_post',
					exercise_name: exerciseName,
					muscle_group: muscleGroup,
					post_id: postId,
					nonce: '<?php echo $nonce; ?>'
				}, function(response) {
					if (response.success) {
						const container = input.closest('.post-search-container');
						
						if (postId > 0) {
							// Update all instances of this exercise
							$(`input[data-exercise-name="${exerciseName}"][data-muscle-group="${muscleGroup}"]`).each(function() {
								const $this = $(this);
								$this.val(response.data.post_title);
								$this.data('post-id', postId);
								
								// Add post actions if not present
								const $container = $this.closest('.post-search-container');
								if ($container.find('.post-actions').length === 0) {
									$container.append(`
										<div class="post-actions">
											<a href="${response.data.post_link}" target="_blank" class="button button-small">View</a>
											<a href="${response.data.edit_link}" target="_blank" class="button button-small">Edit</a>
											<button type="button" class="button button-small button-danger clear-post" 
													data-exercise-name="${exerciseName}" data-muscle-group="${muscleGroup}">
												Clear
											</button>
										</div>
									`);
								}
							});
						} else {
							// Clear post actions from all instances
							$(`input[data-exercise-name="${exerciseName}"][data-muscle-group="${muscleGroup}"]`).each(function() {
								const $this = $(this);
								$this.val('');
								$this.data('post-id', '');
								$this.closest('.post-search-container').find('.post-actions').remove();
							});
						}
					} else {
						alert(response.data);
					}
				}).fail(function() {
					alert('Network error occurred.');
				});
			}
		});
		</script>
		<?php
	}

	/**
	 * Admin page content
	 */
	public function admin_page() {
		global $wpdb;
		
		// Check if tables exist
		if ( ! $this->check_tables_exist_silent() ) {
			echo '<div class="error"><p>The required database tables are missing. Please ensure the main SunnoFitness Pro plugin is activated.</p></div>';
			return;
		}
		
		// Get all unique muscle groups
		$muscle_groups = $wpdb->get_results( "SELECT DISTINCT muscle_group FROM {$this->exercises_table} ORDER BY muscle_group" );
		
		// Get unique exercises with instance counts
		$exercises = $wpdb->get_results("
			SELECT 
				exercise_name,
				muscle_group,
				MIN(sets) as sets,
				MIN(reps) as reps,
				MIN(post_id) as post_id,
				COUNT(*) as instance_count,
				p.post_title
			FROM {$this->exercises_table} e 
			LEFT JOIN {$wpdb->posts} p ON e.post_id = p.ID 
			GROUP BY exercise_name, muscle_group
			ORDER BY muscle_group, exercise_name
		");
		
		?>
		<div class="wrap">
			<h1>SunnoFitness Exercise Editor</h1>
			
			<div class="sf-editor-container">
				<!-- Muscle Groups Management -->
				<div class="sf-section">
					<h2>Muscle Groups Management</h2>
					<div class="sf-card">
						<h3>Add New Muscle Group</h3>
						<div class="sf-form-row">
							<input type="text" id="new_muscle_group" placeholder="Enter new muscle group name" class="regular-text">
							<button type="button" id="add_muscle_group" class="button button-primary">Add Muscle Group</button>
						</div>
						
						<h3>Existing Muscle Groups</h3>
						<div id="muscle_groups_list" class="sf-grid">
							<?php foreach ( $muscle_groups as $group ) : ?>
								<div class="sf-muscle-group-item" data-muscle="<?php echo esc_attr( $group->muscle_group ); ?>">
									<span><?php echo esc_html( $group->muscle_group ); ?></span>
									<button type="button" class="button button-small button-danger delete-muscle-group" 
											data-muscle="<?php echo esc_attr( $group->muscle_group ); ?>">
										Delete
									</button>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<!-- Exercises Management -->
				<div class="sf-section">
					<h2>Exercises Management</h2>
					
					<!-- Add Exercise Form -->
					<div class="sf-card">
						<h3>Add New Exercise</h3>
						<form id="add_exercise_form">
							<div class="sf-form-row">
								<label for="exercise_muscle_group">Muscle Group:</label>
								<select id="exercise_muscle_group" name="muscle_group" required>
									<option value="">Select Muscle Group</option>
									<?php foreach ( $muscle_groups as $group ) : ?>
										<option value="<?php echo esc_attr( $group->muscle_group ); ?>">
											<?php echo esc_html( $group->muscle_group ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							
							<div class="sf-form-row">
								<label for="exercise_name">Exercise Name:</label>
								<input type="text" id="exercise_name" name="exercise_name" required class="regular-text">
							</div>
							
							<div class="sf-form-row">
								<label for="exercise_sets">Sets:</label>
								<input type="number" id="exercise_sets" name="sets" value="3" min="1" max="20">
								
								<label for="exercise_reps">Reps:</label>
								<input type="number" id="exercise_reps" name="reps" value="10" min="1" max="100">
							</div>
							
							<div class="sf-form-row">
								<button type="submit" class="button button-primary">Add Exercise</button>
							</div>
						</form>
					</div>

					<!-- Exercises List -->
					<div class="sf-card">
						<h3>All Exercises</h3>
						<div class="sf-table-container">
							<table class="wp-list-table widefat fixed striped">
								<thead>
									<tr>
										<th>Exercise Name</th>
										<th>Muscle Group</th>
										<th>Sets x Reps</th>
										<th>Instances</th>
										<th>Associated Post</th>
										<th>Actions</th>
									</tr>
								</thead>
								<tbody id="exercises_list">
									<?php foreach ( $exercises as $exercise ) : ?>
										<tr>
											<td class="exercise-name"><?php echo esc_html( $exercise->exercise_name ); ?></td>
											<td class="muscle-group"><?php echo esc_html( $exercise->muscle_group ); ?></td>
											<td class="sets-reps"><?php echo esc_html( $exercise->sets . ' x ' . $exercise->reps ); ?></td>
											<td class="instance-count">
												<span class="instance-count" title="<?php echo $exercise->instance_count; ?> program instances"><?php echo $exercise->instance_count; ?></span>
											</td>
											<td class="post-association">
												<div class="post-search-container">
													<input type="text" 
														   class="post-search-input" 
														   placeholder="Search posts..." 
														   value="<?php echo $exercise->post_title ? esc_attr( $exercise->post_title ) : ''; ?>"
														   data-post-id="<?php echo esc_attr( $exercise->post_id ); ?>"
														   data-exercise-name="<?php echo esc_attr( $exercise->exercise_name ); ?>"
														   data-muscle-group="<?php echo esc_attr( $exercise->muscle_group ); ?>">
													<div class="post-search-results"></div>
													<?php if ( $exercise->post_id ) : ?>
														<div class="post-actions">
															<a href="<?php echo get_permalink( $exercise->post_id ); ?>" target="_blank" class="button button-small">View</a>
															<a href="<?php echo get_edit_post_link( $exercise->post_id ); ?>" target="_blank" class="button button-small">Edit</a>
															<button type="button" class="button button-small button-danger clear-post" 
																	data-exercise-name="<?php echo esc_attr( $exercise->exercise_name ); ?>" 
																	data-muscle-group="<?php echo esc_attr( $exercise->muscle_group ); ?>">
																Clear
															</button>
														</div>
													<?php endif; ?>
												</div>
											</td>
											<td class="exercise-actions">
												<button type="button" class="button button-small edit-exercise" 
														data-exercise-name="<?php echo esc_attr( $exercise->exercise_name ); ?>"
														data-muscle-group="<?php echo esc_attr( $exercise->muscle_group ); ?>">
													Edit
												</button>
												<button type="button" class="button button-small button-danger delete-exercise" 
														data-exercise-name="<?php echo esc_attr( $exercise->exercise_name ); ?>"
														data-muscle-group="<?php echo esc_attr( $exercise->muscle_group ); ?>">
													Delete
												</button>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Edit Exercise Modal -->
		<div id="edit_exercise_modal" class="sf-modal" style="display: none;">
			<div class="sf-modal-content">
				<div class="sf-modal-header">
					<h3>Edit Exercise</h3>
					<span class="sf-modal-close">&times;</span>
				</div>
				<div class="sf-modal-body">
					<form id="edit_exercise_form">
						<input type="hidden" id="edit_exercise_name" name="exercise_name">
						<input type="hidden" id="edit_exercise_muscle_group" name="muscle_group">
						
						<div class="sf-form-row">
							<label for="edit_exercise_name_display">Exercise Name:</label>
							<input type="text" id="edit_exercise_name_display" name="exercise_name_display" required class="regular-text" readonly>
						</div>
						
						<div class="sf-form-row">
							<label for="edit_exercise_muscle_group_display">Muscle Group:</label>
							<input type="text" id="edit_exercise_muscle_group_display" name="muscle_group_display" required class="regular-text" readonly>
						</div>
						
						<div class="sf-form-row">
							<label for="edit_exercise_sets">Sets:</label>
							<input type="number" id="edit_exercise_sets" name="sets" value="3" min="1" max="20">
							
							<label for="edit_exercise_reps">Reps:</label>
							<input type="number" id="edit_exercise_reps" name="reps" value="10" min="1" max="100">
						</div>
						
						<div class="sf-form-row">
							<button type="submit" class="button button-primary">Update Exercise</button>
							<button type="button" class="button sf-modal-close">Cancel</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Shortcode for frontend editor
	 */
	public function shortcode_editor( $atts ) {
		// Just show the admin page content to everyone
		ob_start();
		$this->admin_page();
		return ob_get_clean();
	}

	/**
	 * AJAX: Add muscle group
	 */
	public function ajax_add_muscle_group() {
		$this->verify_nonce();
		
		global $wpdb;
		
		$muscle_group = sanitize_text_field( $_POST['muscle_group'] );
		
		// Check if muscle group already exists
		$existing = $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(*) FROM {$this->exercises_table} WHERE muscle_group = %s",
			$muscle_group
		));
		
		if ($existing) {
			wp_send_json_error('This muscle group already exists.');
		}
		
		// Add a sample exercise to create the muscle group
		$result = $wpdb->insert(
			$this->exercises_table,
			array(
				'program_id' => 1,
				'muscle_group' => $muscle_group,
				'exercise_name' => 'Sample Exercise - Delete Me',
				'sets' => 3,
				'reps' => 10,
				'post_id' => NULL
			),
			array( '%d', '%s', '%s', '%d', '%d', '%d' )
		);
		
		if ( $result ) {
			wp_send_json_success( array( 
				'message' => 'Muscle group added successfully.'
			) );
		} else {
			wp_send_json_error( 'Failed to add muscle group.' );
		}
	}

	/**
	 * AJAX: Delete muscle group
	 */
	public function ajax_delete_muscle_group() {
		$this->verify_nonce();
		
		global $wpdb;
		$muscle_group = sanitize_text_field( $_POST['muscle_group'] );
		
		$result = $wpdb->delete(
			$this->exercises_table,
			array( 'muscle_group' => $muscle_group ),
			array( '%s' )
		);
		
		if ( $result !== false ) {
			wp_send_json_success( array( 
				'message' => 'Muscle group and all its exercises deleted successfully.'
			) );
		} else {
			wp_send_json_error( 'Failed to delete muscle group.' );
		}
	}

	/**
	 * AJAX: Add exercise
	 */
	public function ajax_add_exercise() {
		$this->verify_nonce();
		
		global $wpdb;
		
		$exercise_data = array(
			'program_id' => 1, // Default to first program
			'muscle_group' => sanitize_text_field( $_POST['muscle_group'] ),
			'exercise_name' => sanitize_text_field( $_POST['exercise_name'] ),
			'sets' => intval( $_POST['sets'] ),
			'reps' => intval( $_POST['reps'] ),
			'post_id' => NULL
		);
		
		// Check if exercise already exists
		$existing = $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(*) FROM {$this->exercises_table} WHERE exercise_name = %s AND muscle_group = %s",
			$exercise_data['exercise_name'],
			$exercise_data['muscle_group']
		));
		
		if ($existing) {
			wp_send_json_error('This exercise already exists in this muscle group.');
		}
		
		$result = $wpdb->insert(
			$this->exercises_table,
			$exercise_data,
			array( '%d', '%s', '%s', '%d', '%d', '%d' )
		);
		
		if ( $result ) {
			wp_send_json_success( array( 
				'message' => 'Exercise added successfully.'
			) );
		} else {
			wp_send_json_error( 'Failed to add exercise.' );
		}
	}

	/**
	 * AJAX: Edit exercise
	 */
	public function ajax_edit_exercise() {
		$this->verify_nonce();
		
		global $wpdb;
		
		$old_exercise_name = sanitize_text_field( $_POST['old_exercise_name'] );
		$old_muscle_group = sanitize_text_field( $_POST['old_muscle_group'] );
		$new_exercise_name = sanitize_text_field( $_POST['new_exercise_name'] );
		$new_muscle_group = sanitize_text_field( $_POST['new_muscle_group'] );
		$sets = intval( $_POST['sets'] );
		$reps = intval( $_POST['reps'] );
		
		// Update ALL instances of this exercise
		$result = $wpdb->update(
			$this->exercises_table,
			array( 
				'exercise_name' => $new_exercise_name,
				'muscle_group' => $new_muscle_group,
				'sets' => $sets,
				'reps' => $reps
			),
			array( 
				'exercise_name' => $old_exercise_name,
				'muscle_group' => $old_muscle_group
			),
			array( '%s', '%s', '%d', '%d' ),
			array( '%s', '%s' )
		);
		
		if ( $result !== false ) {
			wp_send_json_success( array( 
				'message' => 'Exercise updated successfully for all instances.'
			) );
		} else {
			wp_send_json_error( 'Failed to update exercise.' );
		}
	}

	/**
	 * AJAX: Delete exercise
	 */
	public function ajax_delete_exercise() {
		$this->verify_nonce();
		
		global $wpdb;
		$exercise_name = sanitize_text_field( $_POST['exercise_name'] );
		$muscle_group = sanitize_text_field( $_POST['muscle_group'] );
		
		$result = $wpdb->delete(
			$this->exercises_table,
			array( 
				'exercise_name' => $exercise_name,
				'muscle_group' => $muscle_group
			),
			array( '%s', '%s' )
		);
		
		if ( $result !== false ) {
			wp_send_json_success( array( 
				'message' => 'Exercise deleted successfully from all programs.'
			) );
		} else {
			wp_send_json_error( 'Failed to delete exercise.' );
		}
	}

	/**
	 * AJAX: Update exercise post association for ALL instances
	 */
	public function ajax_update_exercise_post() {
		$this->verify_nonce();
		
		global $wpdb;
		$exercise_name = sanitize_text_field( $_POST['exercise_name'] );
		$muscle_group = sanitize_text_field( $_POST['muscle_group'] );
		$post_id = intval( $_POST['post_id'] );
		
		// Update ALL instances of this exercise
		$result = $wpdb->update(
			$this->exercises_table,
			array( 'post_id' => $post_id ),
			array( 
				'exercise_name' => $exercise_name,
				'muscle_group' => $muscle_group
			),
			array( '%d' ),
			array( '%s', '%s' )
		);
		
		if ( $result !== false ) {
			$post_title = $post_id ? get_the_title( $post_id ) : '';
			$post_link = $post_id ? get_permalink( $post_id ) : '';
			$edit_link = $post_id ? get_edit_post_link( $post_id ) : '';
			
			wp_send_json_success( array( 
				'message' => 'Post association updated successfully for all instances.',
				'post_title' => $post_title,
				'post_id' => $post_id,
				'post_link' => $post_link,
				'edit_link' => $edit_link
			) );
		} else {
			wp_send_json_error( 'Failed to update post association.' );
		}
	}

	/**
	 * AJAX: Search posts
	 */
	public function ajax_search_posts() {
		$this->verify_nonce();
		
		$search_term = sanitize_text_field( $_POST['search'] );
		
		$args = array(
			'post_type' => array('post', 'page'),
			'post_status' => 'publish',
			's' => $search_term,
			'posts_per_page' => 10
		);
		
		$query = new WP_Query( $args );
		$posts = array();
		
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$posts[] = array(
					'id' => get_the_ID(),
					'title' => get_the_title(),
					'type' => get_post_type()
				);
			}
		}
		
		wp_reset_postdata();
		
		wp_send_json_success( array( 'posts' => $posts ) );
	}

	/**
	 * Verify nonce for AJAX requests
	 */
	private function verify_nonce() {
		if ( ! wp_verify_nonce( $_POST['nonce'], 'sf_editor_nonce' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}
	}
}

// Initialize the plugin
new SunnoFitness_Exercise_Editor();