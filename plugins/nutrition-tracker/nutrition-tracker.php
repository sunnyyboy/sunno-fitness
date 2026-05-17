<?php
/*
Plugin Name: Nutrition Tracker
Description: Track daily macros and calories with progress tracking and history. Integrated with Central Coach Notifications.
Version: 2.8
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
    wp_enqueue_style('nt-style', plugin_dir_url(__FILE__) . 'style.css', array(), '2.8');
    
    // Chart.js - Load with proper dependency handling
    wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true);
    
    // Main script - Load in footer after dependencies
    wp_enqueue_script('nt-script', plugin_dir_url(__FILE__) . 'script.js', array('jquery', 'chartjs'), '2.8', true);
    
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
        <div class="nutrition-history-container">
            <table class="nutrition-history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Protein (g)</th>
                        <th>Carbs (g)</th>
                        <th>Fat (g)</th>
                        <th>Total Calories</th>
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
                            <td><?php echo $totals['protein']; ?>g</td>
                            <td><?php echo $totals['carbs']; ?>g</td>
                            <td><?php echo $totals['fat']; ?>g</td>
                            <td><?php echo $totals['calories']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No history records found.</td>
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

// Helper function to generate meal row HTML - SIMPLIFIED WITH ONLY ADD/REMOVE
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
    
    ob_start();
    ?>
    <tr <?php echo $row_attributes; ?>>
        <td><input type="text" class="nt-meal" value="<?php echo esc_attr($meal['meal']); ?>" placeholder="Meal Name"></td>
        <td><input type="time" class="nt-time" value="<?php echo esc_attr($meal['time']); ?>"></td>
        <td><input type="text" class="nt-food" value="<?php echo esc_attr($meal['food']); ?>" <?php echo $placeholder_text; ?>></td>
        <td><input type="number" class="nt-protein" value="<?php echo esc_attr($meal['protein']); ?>" step="0.1" min="0"></td>
        <td><input type="number" class="nt-carbs" value="<?php echo esc_attr($meal['carbs']); ?>" step="0.1" min="0"></td>
        <td><input type="number" class="nt-fat" value="<?php echo esc_attr($meal['fat']); ?>" step="0.1" min="0"></td>
        <td><input type="number" class="nt-calories" value="<?php echo esc_attr($meal['calories']); ?>" step="0.1" min="0"></td>
        <td><input type="text" class="nt-notes" value="<?php echo esc_attr($meal['notes']); ?>" placeholder="Notes"></td>
        <td>
            <div class="nt-action-buttons">
                <button class="nt-save-meal button button-small button-primary">Save</button>
                <button class="nt-remove button button-small button-danger">Remove</button>
            </div>
        </td>
    </tr>
    <?php
    return ob_get_clean();
}

// Main tracker render function - UPDATED WITH NUTRITION HISTORY
function nt_render_tracker($is_admin = true) {
    global $wpdb;
    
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
    
    // Get nutrition history for the table
    $table_name = $wpdb->prefix . 'nutrition_history';
    $history = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table_name WHERE user_id = %d ORDER BY date DESC LIMIT 10",
        $user_id
    ));
    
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

        <!-- Save Status -->
        <div class="nt-save-status" style="display: none;"></div>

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
            <?php foreach (['protein', 'carbs', 'fat', 'calories'] as $macro): 
                $target = isset($data['daily_target'][$macro]) ? $data['daily_target'][$macro] : 1;
                $consumed = isset($totals[$macro]) ? $totals[$macro] : 0;
                $percentage = $target > 0 ? min(100, ($consumed / $target) * 100) : 0;
                $remaining = max(0, $target - $consumed);
                $unit = ($macro === 'calories') ? '' : 'g';
                $left_text = ($macro === 'calories') ? 'left' : 'g left';
            ?>
            <div class="nt-progress-item">
                <div class="nt-progress-label">
                    <span><?php echo ucfirst($macro); ?></span>
                    <span><?php echo $consumed; ?>/<?php echo $target; ?><?php echo $unit; ?> (<?php echo $remaining; ?> <?php echo $left_text; ?>)</span>
                </div>
                <div class="nt-progress-bar">
                    <div class="nt-progress-fill" data-macro="<?php echo $macro; ?>" style="width: <?php echo $percentage; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- COMPLETE FOOD INPUT SYSTEM -->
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
        
        <!-- SINGLE Mobile Add Button -->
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

        <!-- NUTRITION HISTORY SECTION -->
        <div class="nutrition-history-container">
            <h3>Nutrition History</h3>
            <table class="nutrition-history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Protein (g)</th>
                        <th>Carbs (g)</th>
                        <th>Fat (g)</th>
                        <th>Total Calories</th>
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
                            <td><?php echo $totals['protein']; ?>g</td>
                            <td><?php echo $totals['carbs']; ?>g</td>
                            <td><?php echo $totals['fat']; ?>g</td>
                            <td><?php echo $totals['calories']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No nutrition history found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($is_admin): ?>
            <div class="nt-buttons">
                <a href="<?php echo admin_url('admin.php?page=nutrition-history'); ?>" class="button">View Full History</a>
            </div>
        <?php endif; ?>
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

    // ✅ NEW: SEND NOTIFICATION TO COACH WHEN MEALS ARE ADDED
    if (!empty($meals)) {
        // Count new meals added in this save
        $new_meals_count = count($meals);
        
        // Get the most recent meal for details
        $latest_meal = end($meals);
        
        // Send notification to coach
        if (function_exists('add_central_coach_notification')) {
            $notification_sent = add_central_coach_notification(
                $user_id, // client_id
                'Nutrition Tracker', // plugin_name
                'nutrition_logged', // notification_type
                'Nutrition Activity Recorded', // title
                "Client recorded {$new_meals_count} meal(s) including: " . esc_html($latest_meal['food']), // message
                array( // data
                    'meal_count' => $new_meals_count,
                    'total_calories' => $totals['calories'],
                    'total_protein' => $totals['protein'],
                    'date' => $date
                ),
                'medium' // priority
            );
            
            if ($notification_sent) {
                error_log("Nutrition Tracker: Notification sent to coach for user {$user_id}");
            } else {
                error_log("Nutrition Tracker: Failed to send notification for user {$user_id}");
            }
        } else {
            error_log("Nutrition Tracker: Central Coach Notifications function not available");
        }
    }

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
        $totals = maybe_unserialize($record->totals);
        
        if (!is_array($daily_target)) $daily_target = array('protein' => 150, 'fat' => 50, 'carbs' => 200, 'calories' => 2000);
        if (!is_array($meals)) $meals = array();
        if (!is_array($totals)) $totals = array('calories' => 0, 'protein' => 0, 'fat' => 0, 'carbs' => 0);
        
        $data = array(
            'daily_target' => $daily_target,
            'meals' => $meals,
            'totals' => $totals
        );
    } else {
        // Return default data for new dates
        $data = array(
            'daily_target' => array('protein' => 150, 'fat' => 50, 'carbs' => 200, 'calories' => 2000),
            'meals' => array(),
            'totals' => array('calories' => 0, 'protein' => 0, 'fat' => 0, 'carbs' => 0)
        );
    }

    // Update current session data
    update_user_meta($user_id, 'nt_current_data', $data);

    wp_send_json_success($data);
}