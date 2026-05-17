<?php
/*
Plugin Name: Nutrition Tracker
Description: Track daily macros and calories with progress tracking and history. Integrated with Central Coach Notifications.
Version: 2.6
Author: You
*/

if (!defined('ABSPATH')) exit;

// Create database table on plugin activation
register_activation_hook(__FILE__, 'nt_create_tables');
function nt_create_tables() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'nutrition_history';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        user_id mediumint(9) NOT NULL,
        date date NOT NULL,
        daily_target longtext NOT NULL,
        meals longtext NOT NULL,
        totals longtext NOT NULL,
        created datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY user_id (user_id),
        KEY date (date)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Enqueue scripts and styles - FED COMPATIBLE VERSION
add_action('wp_enqueue_scripts', 'nt_frontend_enqueue_scripts');
function nt_frontend_enqueue_scripts() {
    // ✅ ALWAYS LOAD - No conditions for FED compatibility
    wp_enqueue_style('nt-style', plugin_dir_url(__FILE__) . 'style.css', array(), '2.6');
    
    // Chart.js - Load with proper dependency handling
    wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true);
    
    // Main script - Load in footer after dependencies
    wp_enqueue_script('nt-script', plugin_dir_url(__FILE__) . 'script.js', array('jquery', 'chartjs'), '2.6', true);
    
    wp_localize_script('nt-script', 'nt_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('nt_nonce')
    ));
    
    // ✅ FED Compatibility: Output inline script in footer
    add_action('wp_footer', 'nt_output_inline_compatibility', 20);
}

function nt_output_inline_compatibility() {
    echo '<script type="text/javascript">
    jQuery(document).ready(function($) {
        // FED Compatibility: Re-initialize when content loads dynamically
        function initNutritionTracker() {
            if (typeof window.ntInitialized === "undefined" && $("#nt-current-date").length) {
                window.ntInitialized = true;
                
                // Wait for Chart.js to be available
                function waitForChartJS(callback) {
                    if (typeof Chart !== "undefined") {
                        callback();
                    } else {
                        setTimeout(function() { waitForChartJS(callback); }, 100);
                    }
                }
                
                waitForChartJS(function() {
                    // Initialize main functionality
                    if (typeof window.ntInitialize === "function") {
                        window.ntInitialize();
                    }
                    
                    // Initialize charts if on history page
                    if (typeof ntHistoryData !== "undefined" && typeof initializeCharts === "function") {
                        initializeCharts();
                    }
                });
            }
        }
        
        // Initial load
        setTimeout(initNutritionTracker, 100);
        
        // Monitor for FED dynamic content loading
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length > 0) {
                    setTimeout(initNutritionTracker, 300);
                }
            });
        });
        
        if (document.body) {
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    });
    </script>';
}

// Create admin menu
add_action('admin_menu', 'nt_create_menu');
function nt_create_menu() {
    add_menu_page('Nutrition Tracker', 'Nutrition Tracker', 'read', 'nutrition-tracker', 'nt_admin_page', 'dashicons-carrot', 6);
    add_submenu_page('nutrition-tracker', 'Nutrition History', 'History', 'read', 'nutrition-history', 'nt_history_page');
}

// Shortcode for frontend - FED COMPATIBLE
add_shortcode('nutrition_tracker', 'nt_shortcode');
function nt_shortcode($atts) {
    if (!is_user_logged_in()) {
        return '<p>Please log in to use the nutrition tracker.</p>';
    }

    ob_start();
    nt_render_tracker(false);
    return ob_get_clean();
}

// NEW: Coach shortcode to edit user targets
add_shortcode('nutrition_coach', 'nt_coach_shortcode');
function nt_coach_shortcode($atts) {
    if (!is_user_logged_in()) {
        return '<p>Please log in to access coach features.</p>';
    }
    
    // Check if user has coach capabilities
    if (!current_user_can('edit_users')) {
        return '<p>You do not have permission to access coach features.</p>';
    }

    ob_start();
    nt_render_coach_interface();
    return ob_get_clean();
}

// Coach interface function
function nt_render_coach_interface() {
    $users = get_users(array(
        'role__in' => array('subscriber', 'client'),
        'orderby' => 'display_name',
        'order' => 'ASC'
    ));
    
    $selected_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    $selected_user = $selected_user_id ? get_userdata($selected_user_id) : null;
    ?>
    
    <div class="nt-container nt-coach-container">
        <h2>Nutrition Coach Dashboard</h2>
        
        <div class="nt-user-selector">
            <label for="nt-coach-user-select"><strong>Select Client:</strong></label>
            <select id="nt-coach-user-select">
                <option value="">Select a client...</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user->ID; ?>" <?php selected($selected_user_id, $user->ID); ?>>
                        <?php echo esc_html($user->display_name); ?> (<?php echo esc_html($user->user_email); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button id="nt-load-user-data" class="button button-primary">Load Client Data</button>
        </div>
        
        <?php if ($selected_user): ?>
        <div class="nt-target-editor">
            <h3>Edit Daily Targets for <?php echo esc_html($selected_user->display_name); ?></h3>
            
            <?php
            // Get user's current targets
            $user_data = get_user_meta($selected_user_id, 'nt_current_data', true);
            $current_targets = array(
                'protein' => 150,
                'carbs' => 200,
                'fat' => 50,
                'calories' => 2000
            );
            
            if ($user_data && isset($user_data['daily_target']) && is_array($user_data['daily_target'])) {
                $current_targets = array_merge($current_targets, $user_data['daily_target']);
            }
            ?>
            
            <div class="nt-target-input-group">
                <div class="nt-target-input">
                    <label for="nt-coach-protein">Protein (g)</label>
                    <input type="number" id="nt-coach-protein" value="<?php echo esc_attr($current_targets['protein']); ?>" min="0" step="1">
                </div>
                <div class="nt-target-input">
                    <label for="nt-coach-carbs">Carbs (g)</label>
                    <input type="number" id="nt-coach-carbs" value="<?php echo esc_attr($current_targets['carbs']); ?>" min="0" step="1">
                </div>
                <div class="nt-target-input">
                    <label for="nt-coach-fat">Fat (g)</label>
                    <input type="number" id="nt-coach-fat" value="<?php echo esc_attr($current_targets['fat']); ?>" min="0" step="1">
                </div>
                <div class="nt-target-input">
                    <label for="nt-coach-calories">Calories</label>
                    <input type="number" id="nt-coach-calories" value="<?php echo esc_attr($current_targets['calories']); ?>" min="0" step="1">
                </div>
            </div>
            
            <div class="nt-buttons">
                <button id="nt-save-targets" class="button button-primary" data-user-id="<?php echo $selected_user_id; ?>">
                    Save Targets for Client
                </button>
                <button id="nt-view-client-tracker" class="button button-secondary">
                    View Client Tracker
                </button>
            </div>
        </div>
        
        <div class="nt-client-history">
            <h3>Client Nutrition History</h3>
            <?php echo nt_render_user_history($selected_user_id); ?>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#nt-coach-user-select').change(function() {
            var userId = $(this).val();
            if (userId) {
                window.location.href = '?user_id=' + userId;
            }
        });
        
        $('#nt-save-targets').click(function() {
            var userId = $(this).data('user-id');
            var targets = {
                protein: $('#nt-coach-protein').val(),
                carbs: $('#nt-coach-carbs').val(),
                fat: $('#nt-coach-fat').val(),
                calories: $('#nt-coach-calories').val()
            };
            
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'nt_save_coach_targets',
                nonce: '<?php echo wp_create_nonce('nt_coach_nonce'); ?>',
                user_id: userId,
                targets: targets
            }, function(response) {
                if (response.success) {
                    alert('Targets saved successfully!');
                } else {
                    alert('Error saving targets.');
                }
            });
        });
        
        $('#nt-view-client-tracker').click(function() {
            var userId = $('#nt-coach-user-select').val();
            if (userId) {
                window.open('<?php echo home_url(); ?>?nt_client_view=' + userId, '_blank');
            }
        });
    });
    </script>
    <?php
}

// AJAX handler for coach to save targets
add_action('wp_ajax_nt_save_coach_targets', 'nt_save_coach_targets');
function nt_save_coach_targets() {
    check_ajax_referer('nt_coach_nonce', 'nonce');
    
    if (!current_user_can('edit_users')) {
        wp_send_json_error('Insufficient permissions');
    }
    
    $user_id = intval($_POST['user_id']);
    $targets = array_map('floatval', $_POST['targets']);
    
    // Get existing user data
    $user_data = get_user_meta($user_id, 'nt_current_data', true);
    if (!$user_data || !is_array($user_data)) {
        $user_data = array('daily_target' => array(), 'meals' => array());
    }
    
    // Update targets
    $user_data['daily_target'] = $targets;
    
    // Save back to user meta
    update_user_meta($user_id, 'nt_current_data', $user_data);
    
    wp_send_json_success('Targets updated successfully');
}

// Function to render user history for coach
function nt_render_user_history($user_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'nutrition_history';
    
    $history = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d ORDER BY date DESC LIMIT 30",
        $user_id
    ));
    
    ob_start();
    ?>
    <div class="nt-table-container">
        <table class="nt-history-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Protein (g)</th>
                    <th>Carbs (g)</th>
                    <th>Fat (g)</th>
                    <th>Total Calories</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($history): ?>
                    <?php foreach ($history as $record): 
                        $totals = maybe_unserialize($record->totals);
                        if (!is_array($totals)) $totals = array('calories' => 0, 'protein' => 0, 'fat' => 0, 'carbs' => 0);
                    ?>
                    <tr>
                        <td><?php echo date('M j, Y', strtotime($record->date)); ?></td>
                        <td><?php echo $totals['protein']; ?></td>
                        <td><?php echo $totals['carbs']; ?></td>
                        <td><?php echo $totals['fat']; ?></td>
                        <td><?php echo $totals['calories']; ?> cal</td>
                        <td>
                            <button class="button button-small nt-view-detail" data-date="<?php echo $record->date; ?>" data-user-id="<?php echo $user_id; ?>">View Details</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No history records found for this client.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    return ob_get_clean();
}

// Admin page
function nt_admin_page() {
    nt_render_tracker(true);
}

// History page with enhanced charts
function nt_history_page() {
    global $wpdb;
    $user_id = get_current_user_id();
    $table_name = $wpdb->prefix . 'nutrition_history';
    
    // Get last 30 days of history
    $history = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d ORDER BY date DESC LIMIT 30",
        $user_id
    ));
    ?>
    <div class="nt-container">
        <h2>Nutrition History</h2>
        
        <div class="nt-history-charts">
            <div class="nt-chart-container">
                <h3>Calorie Intake Over Time</h3>
                <div class="nt-chart-wrapper">
                    <canvas id="nt-calories-chart" width="400" height="250"></canvas>
                </div>
            </div>
            
            <div class="nt-chart-container">
                <h3>Macro Distribution</h3>
                <div class="nt-chart-wrapper">
                    <canvas id="nt-macros-chart" width="400" height="250"></canvas>
                </div>
            </div>
        </div>

        <h3>Daily Records</h3>
        <div class="nt-table-container">
            <table class="nt-history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Protein (g)</th>
                        <th>Carbs (g)</th>
                        <th>Fat (g)</th>
                        <th>Total Calories</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($history): ?>
                        <?php foreach ($history as $record): 
                            $totals = maybe_unserialize($record->totals);
                            if (!is_array($totals)) $totals = array('calories' => 0, 'protein' => 0, 'fat' => 0, 'carbs' => 0);
                        ?>
                        <tr>
                            <td><?php echo date('M j, Y', strtotime($record->date)); ?></td>
                            <td><?php echo $totals['protein']; ?></td>
                            <td><?php echo $totals['carbs']; ?></td>
                            <td><?php echo $totals['fat']; ?></td>
                            <td><?php echo $totals['calories']; ?> cal</td>
                            <td>
                                <button class="button button-small nt-view-detail" data-date="<?php echo $record->date; ?>">View Details</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No history records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
    var ntHistoryData = <?php echo nt_prepare_chart_data($history); ?>;
    </script>
    <?php
}

function nt_prepare_chart_data($history) {
    $data = array(
        'dates' => array(),
        'calories' => array(),
        'protein' => array(),
        'fat' => array(),
        'carbs' => array(),
        'calorieTargets' => array(),
        'proteinTargets' => array(),
        'fatTargets' => array(),
        'carbTargets' => array()
    );
    
    if ($history) {
        foreach (array_reverse($history) as $record) {
            $totals = maybe_unserialize($record->totals);
            $targets = maybe_unserialize($record->daily_target);
            
            if (!is_array($totals)) $totals = array('calories' => 0, 'protein' => 0, 'fat' => 0, 'carbs' => 0);
            if (!is_array($targets)) $targets = array('calories' => 0, 'protein' => 0, 'fat' => 0, 'carbs' => 0);
            
            $data['dates'][] = date('M j', strtotime($record->date));
            $data['calories'][] = $totals['calories'];
            $data['protein'][] = $totals['protein'];
            $data['fat'][] = $totals['fat'];
            $data['carbs'][] = $totals['carbs'];
            $data['calorieTargets'][] = $targets['calories'];
            $data['proteinTargets'][] = $targets['protein'];
            $data['fatTargets'][] = $targets['fat'];
            $data['carbTargets'][] = $targets['carbs'];
        }
    }
    
    return json_encode($data);
}

// Mobile meal cards render function
function nt_render_mobile_meals($meals) {
    if (empty($meals)) {
        return '<div class="nt-no-meals">No meals added yet.</div>';
    }
    
    $output = '<div class="nt-meals-mobile">';
    
    foreach ($meals as $index => $meal) {
        $output .= '
        <div class="nt-meal-card">
            <div class="nt-meal-card-header">
                <div class="nt-meal-card-title">' . esc_html($meal['meal']) . ' • ' . esc_html($meal['time']) . '</div>
                <button class="nt-remove-mobile button button-small" data-index="' . $index . '">×</button>
            </div>
            <div class="nt-meal-card-food"><strong>' . esc_html($meal['food']) . '</strong></div>
            <div class="nt-meal-card-macros">
                <div class="nt-macro-item">
                    <span>Protein:</span>
                    <span class="nt-macro-value">' . floatval($meal['protein']) . 'g</span>
                </div>
                <div class="nt-macro-item">
                    <span>Fat:</span>
                    <span class="nt-macro-value">' . floatval($meal['fat']) . 'g</span>
                </div>
                <div class="nt-macro-item">
                    <span>Carbs:</span>
                    <span class="nt-macro-value">' . floatval($meal['carbs']) . 'g</span>
                </div>
                <div class="nt-macro-item">
                    <span>Calories:</span>
                    <span class="nt-macro-value">' . floatval($meal['calories']) . '</span>
                </div>
            </div>
            ' . (!empty($meal['notes']) ? '<div class="nt-meal-card-notes">' . esc_html($meal['notes']) . '</div>' : '') . '
        </div>';
    }
    
    $output .= '</div>';
    return $output;
}

// Helper function to generate meal row HTML - ADDED BACK
function nt_get_meal_row_html($meal = null, $is_template = false) {
    $meal = wp_parse_args($meal, array(
        'meal' => $is_template ? 'Meal' : '',
        'time' => $is_template ? date('H:i') : '',
        'food' => '',
        'protein' => 0,
        'carbs' => 0,
        'fat' => 0,
        'calories' => 0,
        'notes' => ''
    ));
    
    $row_attributes = $is_template ? 'id="nt-meal-template-row" style="display: none;"' : 'class="nt-meal-row"';
    $placeholder_text = $is_template ? 'placeholder="Food Item"' : '';
    $status_icon = $is_template ? '...' : '✅';
    
    ob_start();
    ?>
    <tr <?php echo $row_attributes; ?>>
        <td><input type="text" class="nt-meal nt-auto-save" value="<?php echo esc_attr($meal['meal']); ?>" placeholder="Meal Name"></td>
        <td><input type="time" class="nt-time nt-auto-save" value="<?php echo esc_attr($meal['time']); ?>"></td>
        <td><input type="text" class="nt-food nt-auto-save" value="<?php echo esc_attr($meal['food']); ?>" <?php echo $placeholder_text; ?>></td>
        <td><input type="number" class="nt-protein nt-auto-save" value="<?php echo esc_attr($meal['protein']); ?>" step="0.1" min="0"></td>
        <td><input type="number" class="nt-carbs nt-auto-save" value="<?php echo esc_attr($meal['carbs']); ?>" step="0.1" min="0"></td>
        <td><input type="number" class="nt-fat nt-auto-save" value="<?php echo esc_attr($meal['fat']); ?>" step="0.1" min="0"></td>
        <td><input type="number" class="nt-calories nt-auto-save" value="<?php echo esc_attr($meal['calories']); ?>" step="0.1" min="0"></td>
        <td><input type="text" class="nt-notes nt-auto-save" value="<?php echo esc_attr($meal['notes']); ?>" placeholder="Notes"></td>
        <td>
            <button class="nt-remove button button-small button-danger">Remove</button>
            <span class="nt-save-status" style="margin-left:5px;"><?php echo $status_icon; ?></span>
        </td>
    </tr>
    <?php
    return ob_get_clean();
}

// Main tracker render function - UPDATED WITH COMPLETE FOOD INPUT SYSTEM
function nt_render_tracker($is_admin = true) {
    $user_id = get_current_user_id();
    $today = date('Y-m-d');
    
    // Get today's data
    $data = get_user_meta($user_id, 'nt_current_data', true);
    if (!$data || !is_array($data)) {
        $data = array(
            'daily_target' => array(
                'protein' => 150, 
                'fat' => 50, 
                'carbs' => 200, 
                'calories' => 2000
            ), 
            'meals' => array()
        );
    }
    
    // Ensure arrays exist
    if (!isset($data['daily_target']) || !is_array($data['daily_target'])) {
        $data['daily_target'] = array('protein' => 150, 'fat' => 50, 'carbs' => 200, 'calories' => 2000);
    }
    if (!isset($data['meals']) || !is_array($data['meals'])) {
        $data['meals'] = array();
    }
    
    // Calculate totals
    $totals = nt_calculate_totals($data['meals']);
    
    // Calculate calorie percentages for intake display
    $calorie_target = isset($data['daily_target']['calories']) ? $data['daily_target']['calories'] : 2000;
    $calorie_consumed = $totals['calories'];
    $calorie_percentage = $calorie_target > 0 ? min(100, ($calorie_consumed / $calorie_target) * 100) : 0;
    $calories_remaining = max(0, $calorie_target - $calorie_consumed);
    ?>
    <div class="nt-container">
        <?php if (!$is_admin): ?>
            <h2>My Nutrition Tracker</h2>
        <?php endif; ?>
        
        <div class="nt-date-selector">
            <label for="nt-current-date">Tracking Date:</label>
            <input type="date" id="nt-current-date" value="<?php echo $today; ?>">
            <div class="nt-date-navigation">
                <button id="nt-prev-date" class="button">← Previous</button>
                <button id="nt-load-date" class="button">Load Date</button>
                <button id="nt-next-date" class="button">Next →</button>
            </div>
        </div>

        <!-- CALORIES INTAKE SECTION -->
        <div class="nt-calories-intake-section">
            <h2>Calories Intake</h2>
            <div class="nt-calories-display">
                <div class="nt-calories-main">
                    <div class="nt-calories-consumed">
                        <span class="nt-calories-number"><?php echo $calorie_consumed; ?></span>
                        <span class="nt-calories-label">Calories Consumed</span>
                    </div>
                    <div class="nt-calories-target">
                        <span class="nt-calories-number"><?php echo $calorie_target; ?></span>
                        <span class="nt-calories-label">Daily Target</span>
                    </div>
                    <div class="nt-calories-remaining">
                        <span class="nt-calories-number"><?php echo $calories_remaining; ?></span>
                        <span class="nt-calories-label">Remaining</span>
                    </div>
                </div>
                <div class="nt-calories-progress">
                    <div class="nt-calories-progress-bar">
                        <div class="nt-calories-progress-fill" style="width: <?php echo $calorie_percentage; ?>%"></div>
                    </div>
                    <div class="nt-calories-percentage"><?php echo round($calorie_percentage); ?>%</div>
                </div>
            </div>
        </div>

        <h2>Daily Target Macros</h2>
        <div class="nt-progress-container">
            <?php foreach (['protein', 'carbs', 'fat'] as $macro): 
                $target = isset($data['daily_target'][$macro]) ? $data['daily_target'][$macro] : 1;
                $consumed = isset($totals[$macro]) ? $totals[$macro] : 0;
                $percentage = $target > 0 ? min(100, ($consumed / $target) * 100) : 0;
                $remaining = max(0, $target - $consumed);
            ?>
            <div class="nt-progress-item">
                <div class="nt-progress-label">
                    <span><?php echo ucfirst($macro); ?></span>
                    <span><?php echo $consumed; ?>/<?php echo $target; ?>g (<?php echo $remaining; ?>g left)</span>
                </div>
                <div class="nt-progress-bar">
                    <div class="nt-progress-fill" data-macro="<?php echo $macro; ?>" style="width: <?php echo $percentage; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- COMPLETE FOOD INPUT SYSTEM - ADDED BACK -->
        <h2>Food Intake</h2>
        
        <div class="nt-table-container nt-meals-table-container">
            <table class="nt-table desktop-only" id="nt-meals">
                <thead>
                    <tr>
                        <th>Meal</th>
                        <th>Time</th>
                        <th>Food</th>
                        <th>Protein (g)</th>
                        <th>Carbs (g)</th>
                        <th>Fat (g)</th>
                        <th>Calories</th>
                        <th>Notes</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['meals'])): ?>
                        <?php foreach ($data['meals'] as $meal): ?>
                            <?php echo nt_get_meal_row_html($meal); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <?php echo nt_get_meal_row_html(null, true); ?>
                    
                    <tr id="nt-new-meal-placeholder" style="display: none;"></tr>
                </tbody>
            </table>
            
            <div class="nt-add-meal-inline">
                <button id="nt-add-meal-desktop" class="button button-link">
                    <span aria-hidden="true" class="dashicons dashicons-plus-alt"></span> Add Meal
                </button>
            </div>
        </div>
        
        <!-- Mobile Cards -->
        <div class="nt-mobile-view">
            <?php echo nt_render_mobile_meals($data['meals']); ?>
        </div>
        
        <div class="nt-mobile-actions">
            <button id="nt-add-meal-mobile" class="button button-primary">Add New Meal</button>
        </div>
        
        <div class="nt-totals">
            <h3>Daily Totals: 
                <span id="nt-total-calories"><?php echo $totals['calories']; ?></span> calories, 
                <span id="nt-total-protein"><?php echo $totals['protein']; ?></span>g protein, 
                <span id="nt-total-fat"><?php echo $totals['fat']; ?></span>g fat, 
                <span id="nt-total-carbs"><?php echo $totals['carbs']; ?></span>g carbs
            </h3>
        </div>
        
        <div class="nt-buttons">
            <button id="nt-save" class="button button-primary">Save All Data</button>
            <button id="nt-calculate" class="button button-secondary">Calculate Calories</button>
            <?php if ($is_admin): ?>
                <a href="<?php echo admin_url('admin.php?page=nutrition-history'); ?>" class="button">View History</a>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

// Helper functions
function nt_calculate_totals($meals) {
    $totals = array('protein' => 0, 'fat' => 0, 'carbs' => 0, 'calories' => 0);
    
    if (!is_array($meals)) {
        return $totals;
    }
    
    foreach ($meals as $meal) {
        $totals['protein'] += floatval($meal['protein'] ?? 0);
        $totals['fat'] += floatval($meal['fat'] ?? 0);
        $totals['carbs'] += floatval($meal['carbs'] ?? 0);
        $totals['calories'] += floatval($meal['calories'] ?? 0);
    }
    
    return $totals;
}

// Send notification to coach when nutrition data is saved
function nt_send_coach_notification($user_id, $date, $totals, $targets) {
    if (!function_exists('cn_add_notification')) {
        return; // Central notifications plugin not active
    }
    
    $user = get_userdata($user_id);
    $coach_id = cn_get_client_coach($user_id);
    
    if (!$coach_id) {
        return; // No coach assigned
    }
    
    // Calculate progress percentages
    $progress = array();
    foreach ($totals as $macro => $value) {
        $target = isset($targets[$macro]) ? $targets[$macro] : 1;
        $progress[$macro] = $target > 0 ? min(100, ($value / $target) * 100) : 0;
    }
    
    // Determine priority based on calorie intake
    $calorie_ratio = isset($targets['calories']) && $targets['calories'] > 0 ? $totals['calories'] / $targets['calories'] : 0;
    $priority = 'medium';
    
    if ($calorie_ratio < 0.5 || $calorie_ratio > 1.5) {
        $priority = 'high';
    } elseif ($calorie_ratio < 0.7 || $calorie_ratio > 1.3) {
        $priority = 'medium';
    } else {
        $priority = 'low';
    }
    
    cn_add_notification(
        $user_id,
        'Nutrition Tracker',
        'nutrition_logged',
        'Nutrition Data Logged',
        'Client ' . $user->display_name . ' logged ' . $totals['calories'] . ' calories for ' . $date . ' (' . round($progress['calories']) . '% of target)',
        array(
            'client_id' => $user_id,
            'client_name' => $user->display_name,
            'date' => $date,
            'calories' => $totals['calories'],
            'protein' => $totals['protein'],
            'fat' => $totals['fat'],
            'carbs' => $totals['carbs'],
            'calorie_target' => isset($targets['calories']) ? $targets['calories'] : 0,
            'protein_target' => isset($targets['protein']) ? $targets['protein'] : 0,
            'fat_target' => isset($targets['fat']) ? $targets['fat'] : 0,
            'carb_target' => isset($targets['carbs']) ? $targets['carbs'] : 0,
            'calorie_progress' => round($progress['calories']),
            'protein_progress' => round($progress['protein']),
            'fat_progress' => round($progress['fat']),
            'carb_progress' => round($progress['carbs'])
        ),
        $priority
    );
}

// AJAX handlers
add_action('wp_ajax_nt_save', 'nt_save_data');
function nt_save_data() {
    check_ajax_referer('nt_nonce', 'nonce');

    $user_id = get_current_user_id();
    $date = sanitize_text_field($_POST['date'] ?? date('Y-m-d'));
    
    // Sanitize daily target
    $daily_target = array();
    if (isset($_POST['daily_target']) && is_array($_POST['daily_target'])) {
        foreach ($_POST['daily_target'] as $key => $value) {
            $daily_target[$key] = floatval($value);
        }
    }
    
    // Sanitize meals
    $meals = array();
    if (isset($_POST['meals']) && is_array($_POST['meals'])) {
        foreach ($_POST['meals'] as $meal) {
            $meals[] = array(
                'meal' => sanitize_text_field($meal['meal'] ?? ''),
                'time' => sanitize_text_field($meal['time'] ?? ''),
                'food' => sanitize_text_field($meal['food'] ?? ''),
                'protein' => floatval($meal['protein'] ?? 0),
                'fat' => floatval($meal['fat'] ?? 0),
                'carbs' => floatval($meal['carbs'] ?? 0),
                'calories' => floatval($meal['calories'] ?? 0),
                'notes' => sanitize_text_field($meal['notes'] ?? '')
            );
        }
    }

    $totals = nt_calculate_totals($meals);
    
    // Save to user meta for current session
    update_user_meta($user_id, 'nt_current_data', array(
        'daily_target' => $daily_target,
        'meals' => $meals
    ));

    // Save to history table
    global $wpdb;
    $table_name = $wpdb->prefix . 'nutrition_history';
    
    // Check if record exists for this date
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $table_name WHERE user_id = %d AND date = %s",
        $user_id, $date
    ));

    $data = array(
        'user_id' => $user_id,
        'date' => $date,
        'daily_target' => serialize($daily_target),
        'meals' => serialize($meals),
        'totals' => serialize($totals)
    );

    if ($existing) {
        $wpdb->update($table_name, $data, array('id' => $existing));
    } else {
        $wpdb->insert($table_name, $data);
    }

    // Send notification to coach
    nt_send_coach_notification($user_id, $date, $totals, $daily_target);

    wp_send_json_success('Data saved successfully!');
}

add_action('wp_ajax_nt_load_date', 'nt_load_date_data');
function nt_load_date_data() {
    check_ajax_referer('nt_nonce', 'nonce');

    $user_id = get_current_user_id();
    $date = sanitize_text_field($_POST['date']);

    global $wpdb;
    $table_name = $wpdb->prefix . 'nutrition_history';
    
    $record = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d AND date = %s",
        $user_id, $date
    ));

    if ($record) {
        $daily_target = maybe_unserialize($record->daily_target);
        $meals = maybe_unserialize($record->meals);
        
        if (!is_array($daily_target)) $daily_target = array('protein' => 150, 'fat' => 50, 'carbs' => 200, 'calories' => 2000);
        if (!is_array($meals)) $meals = array();
        
        $data = array(
            'daily_target' => $daily_target,
            'meals' => $meals
        );
    } else {
        // Return default data for new dates
        $data = array(
            'daily_target' => array('protein' => 150, 'fat' => 50, 'carbs' => 200, 'calories' => 2000),
            'meals' => array()
        );
    }

    // Update current session data
    update_user_meta($user_id, 'nt_current_data', $data);

    wp_send_json_success($data);
}
?>