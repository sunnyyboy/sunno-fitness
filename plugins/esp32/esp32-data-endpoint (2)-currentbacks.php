<?php
/*
Plugin Name: ESP32 Data Endpoint
Description: Custom REST API endpoint for ESP32 devices to send data securely with coach notifications and manual client assignment.
Version: 1.4
Author: Your Name
*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// 🔹 Create table on plugin activation
register_activation_hook( __FILE__, 'esp32_create_table' );
function esp32_create_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        device_id VARCHAR(100) NOT NULL,
        thigh FLOAT NOT NULL,
        suprailiac FLOAT NOT NULL,
        triceps FLOAT NOT NULL,
        bodyfat_percent FLOAT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        user_id BIGINT(20) UNSIGNED DEFAULT NULL,
        measured_by BIGINT(20) UNSIGNED DEFAULT NULL,
        status ENUM('pending', 'assigned', 'rejected') DEFAULT 'pending',
        assigned_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id),
        KEY device_id (device_id),
        KEY user_id (user_id),
        KEY measured_by (measured_by),
        KEY status (status),
        KEY created_at (created_at)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

// 🔑 Define your secret key (change this to something unique!)
define('ESP32_API_KEY', 'MY_SUPER_SECRET_KEY');

// NEW: Simple function to check coach access
function esp32_check_coach_access() {
    if (!is_user_logged_in()) return false;
    
    $user = wp_get_current_user();
    
    // Allow administrators
    if (in_array('administrator', $user->roles)) return true;
    
    // Allow coach role users
    if (in_array('coach', $user->roles)) return true;
    
    // Fallback to original capability check
    return current_user_can('coach_role');
}

// 🔹 Register REST API route
add_action( 'rest_api_init', function () {
    register_rest_route( 'esp32/v1', '/data', array(
        'methods'  => 'POST',
        'callback' => 'esp32_insert_data',
        'permission_callback' => function( $request ) {
            $key = $request->get_header('x-api-key');
            return $key === ESP32_API_KEY;
        }
    ));
    
    // Get client data for coaches
    register_rest_route( 'esp32/v1', '/client-data/(?P<client_id>\d+)', array(
        'methods'  => 'GET',
        'callback' => 'esp32_get_client_data',
        'permission_callback' => function( $request ) {
            return esp32_check_coach_access();
        }
    ));
    
    // NEW: Assign measurement to client
    register_rest_route( 'esp32/v1', '/assign-measurement', array(
        'methods'  => 'POST',
        'callback' => 'esp32_assign_measurement',
        'permission_callback' => function( $request ) {
            return esp32_check_coach_access();
        }
    ));
    
    // NEW: Get pending measurements for coach - FIXED VERSION
    register_rest_route( 'esp32/v1', '/pending-measurements', array(
        'methods'  => 'GET',
        'callback' => 'esp32_get_pending_measurements',
        'permission_callback' => function( $request ) {
            return esp32_check_coach_access();
        }
    ));
    
    // Add this temporary debug route to see what clients are available
    register_rest_route( 'esp32/v1', '/debug-clients', array(
        'methods'  => 'GET',
        'callback' => 'esp32_debug_clients',
        'permission_callback' => function( $request ) {
            return esp32_check_coach_access();
        }
    ));
});

// 🔹 Handle incoming data - MODIFIED for coach assignment
function esp32_insert_data( WP_REST_Request $request ) {
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';

    $device_id = sanitize_text_field( $request->get_param('device_id') );
    $thigh = floatval( $request->get_param('thigh') );
    $suprailiac = floatval( $request->get_param('suprailiac') );
    $triceps = floatval( $request->get_param('triceps') );
    $bodyfat_percent = floatval( $request->get_param('bodyfat_percent') );
    
    // NEW: Store without user_id initially, marked as pending
    $result = $wpdb->insert($table, array(
        'device_id' => $device_id,
        'thigh' => $thigh,
        'suprailiac' => $suprailiac,
        'triceps' => $triceps,
        'bodyfat_percent' => $bodyfat_percent,
        'user_id' => NULL, // Will be assigned later by coach
        'status' => 'pending',
        'created_at' => current_time('mysql')
    ));

    if ($result) {
        $insert_id = $wpdb->insert_id;
        
        // NEW: Trigger notification for all coaches about pending measurement
        $coaches = get_users(array('role' => 'coach'));
        foreach ($coaches as $coach) {
            $notification_data = array(
                'measurement_id' => $insert_id,
                'bodyfat_percent' => $bodyfat_percent,
                'thigh' => $thigh,
                'suprailiac' => $suprailiac,
                'triceps' => $triceps,
                'device_id' => $device_id
            );
            
            // Use the central notification system
            if (function_exists('cn_add_notification')) {
                cn_add_notification(
                    $coach->ID, // Coach receives the notification
                    'ESP32 Data Endpoint',
                    'pending_measurement',
                    'New Body Fat Measurement Available',
                    "A new body fat measurement ({$bodyfat_percent}%) is pending assignment.",
                    $notification_data,
                    'medium'
                );
            }
        }

        return array(
            'status' => 'success',
            'insert_id' => $insert_id,
            'device_id' => $device_id,
            'thigh' => $thigh,
            'suprailiac' => $suprailiac,
            'triceps' => $triceps,
            'bodyfat_percent' => $bodyfat_percent,
            'message' => 'Measurement stored successfully. Awaiting coach assignment.'
        );
    } else {
        return new WP_Error('db_error', 'Failed to insert data', array('status' => 500));
    }
}

// NEW: Assign measurement to client
function esp32_assign_measurement( WP_REST_Request $request ) {
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';
    
    $measurement_id = intval( $request->get_param('measurement_id') );
    $client_id = intval( $request->get_param('client_id') );
    $coach_id = get_current_user_id();
    
    // Verify coach-client relationship
    if (!verify_coach_client_relationship($coach_id, $client_id)) {
        return new WP_Error('unauthorized', 'You are not authorized to assign measurements to this client', array('status' => 403));
    }
    
    // Update the measurement
    $result = $wpdb->update(
        $table,
        array(
            'user_id' => $client_id,
            'measured_by' => $coach_id,
            'status' => 'assigned',
            'assigned_at' => current_time('mysql')
        ),
        array('id' => $measurement_id, 'status' => 'pending'),
        array('%d', '%d', '%s', '%s'),
        array('%d', '%s')
    );
    
    if ($result) {
        // Get the measurement data
        $measurement = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $measurement_id));
        
        // Send notification to client
        if (function_exists('cn_add_notification')) {
            $client_data = array(
                'measurement_id' => $measurement_id,
                'bodyfat_percent' => $measurement->bodyfat_percent,
                'thigh' => $measurement->thigh,
                'suprailiac' => $measurement->suprailiac,
                'triceps' => $measurement->triceps,
                'assigned_by' => $coach_id
            );
            
            cn_add_notification(
                $client_id,
                'ESP32 Data Endpoint',
                'measurement_assigned',
                'New Body Fat Measurement',
                "Your coach has assigned you a new body fat measurement of {$measurement->bodyfat_percent}%.",
                $client_data,
                'medium'
            );
        }
        
        return array(
            'success' => true,
            'message' => 'Measurement successfully assigned to client',
            'measurement_id' => $measurement_id,
            'client_id' => $client_id
        );
    } else {
        return new WP_Error('update_failed', 'Failed to assign measurement', array('status' => 500));
    }
}

// NEW: Get pending measurements for coach - FIXED VERSION
function esp32_get_pending_measurements( WP_REST_Request $request ) {
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';
    
    $coach_id = get_current_user_id();
    $limit = intval( $request->get_param('limit') ) ?: 50;
    $offset = intval( $request->get_param('offset') ) ?: 0;
    
    // Get coach's clients - FIXED: Use direct database query
    $clients = array();
    $relationship_table = $wpdb->prefix . 'coach_client_relationships';
    
    $client_ids = $wpdb->get_results($wpdb->prepare("
        SELECT client_id 
        FROM $relationship_table 
        WHERE coach_id = %d 
        AND status = 'active'
    ", $coach_id));
    
    if ($client_ids) {
        foreach ($client_ids as $client_row) {
            $client_user = get_userdata($client_row->client_id);
            if ($client_user) {
                $clients[] = array(
                    'ID' => $client_user->ID,
                    'display_name' => $client_user->display_name,
                    'user_email' => $client_user->user_email
                );
            }
        }
    }
    
    // Get pending measurements
    $measurements = $wpdb->get_results($wpdb->prepare("
        SELECT * FROM $table 
        WHERE status = 'pending'
        ORDER BY created_at DESC
        LIMIT %d OFFSET %d
    ", $limit, $offset));
    
    return array(
        'pending_measurements' => $measurements,
        'available_clients' => $clients,
        'total_pending' => count($measurements)
    );
}

// Debug function to check clients
function esp32_debug_clients( WP_REST_Request $request ) {
    global $wpdb;
    $coach_id = get_current_user_id();
    $relationship_table = $wpdb->prefix . 'coach_client_relationships';
    
    $client_ids = $wpdb->get_results($wpdb->prepare("
        SELECT client_id 
        FROM $relationship_table 
        WHERE coach_id = %d 
        AND status = 'active'
    ", $coach_id));
    
    $clients = array();
    if ($client_ids) {
        foreach ($client_ids as $client_row) {
            $client_user = get_userdata($client_row->client_id);
            if ($client_user) {
                $clients[] = array(
                    'ID' => $client_user->ID,
                    'display_name' => $client_user->display_name,
                    'user_email' => $client_user->user_email,
                    'roles' => $client_user->roles
                );
            }
        }
    }
    
    return array(
        'coach_id' => $coach_id,
        'clients_found' => $client_ids,
        'clients_processed' => $clients,
        'total_clients' => count($clients)
    );
}

// Get client data for coaches
function esp32_get_client_data( WP_REST_Request $request ) {
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';
    
    $client_id = intval( $request->get_param('client_id') );
    $days = intval( $request->get_param('days') ) ?: 30;
    
    // Verify coach-client relationship
    $coach_id = get_current_user_id();
    if (!verify_coach_client_relationship($coach_id, $client_id)) {
        return new WP_Error('unauthorized', 'You are not authorized to view this client data', array('status' => 403));
    }
    
    $data = $wpdb->get_results($wpdb->prepare("
        SELECT * FROM $table 
        WHERE user_id = %d 
        AND status = 'assigned'
        AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
        ORDER BY created_at DESC
    ", $client_id, $days));
    
    return array(
        'client_id' => $client_id,
        'data_points' => count($data),
        'readings' => $data
    );
}

// Helper function to verify coach-client relationship
function verify_coach_client_relationship($coach_id, $client_id) {
    global $wpdb;
    
    // Check coach-client relationship table if it exists
    $relationship_table = $wpdb->prefix . 'coach_client_relationships';
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$relationship_table'") == $relationship_table;
    
    if ($table_exists) {
        $relationship = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $relationship_table 
            WHERE coach_id = %d AND client_id = %d AND status = 'active'
        ", $coach_id, $client_id));
        
        if ($relationship) return true;
    }
    
    // Fallback to user meta
    $assigned_coach = get_user_meta($client_id, 'assigned_coach', true);
    return $assigned_coach == $coach_id;
}

// NEW: Shortcode for coach to assign measurements - REVISED TO MATCH DESIGN
function esp32_coach_assign_shortcode($atts) {
    if (!is_user_logged_in() || !esp32_check_coach_access()) {
        return '<p class="dark-theme-message">You must be logged in as a coach to assign measurements.</p>';
    }

    ob_start();
    ?>
    <div id="esp32-coach-assign" class="esp32-coach-assign dark-theme-container">
        <h3>Body Fat Measurements (Pending Assignment)</h3>
        
        <div id="pending-measurements-list" class="pending-measurements-list">
            <div class="loading">Loading pending measurements...</div>
        </div>
        
    </div>
    
    <style>
    /* Dark Theme Base */
    .dark-theme-container {
        background-color: #000; 
        color: #fff;
        padding: 20px;
        border-radius: 10px;
        margin: 20px 0;
    }
    .dark-theme-container h3 {
        color: #fff;
        font-size: 24px;
        margin-bottom: 20px;
        border-bottom: 1px solid #333;
        padding-bottom: 10px;
    }

    /* Pending Measurements List */
    .pending-measurements-list {
        display: flex;
        flex-direction: column;
        gap: 20px; /* Spacing between the measurement cards */
    }
    
    /* Measurement Card - Dark background for each card */
    .measurement-card {
        background: #1a1a1a; /* Slightly lighter black than container */
        border: 1px solid #333;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 5px rgba(255, 255, 255, 0.1);
    }
    
    /* Data Row - Flex layout for horizontal data display */
    .measurement-data-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        flex-wrap: wrap; /* Allows wrapping on smaller screens */
    }
    
    .data-item {
        flex: 1; /* Equal spacing */
        min-width: 150px; /* Ensure space for each item */
        margin-right: 15px;
        font-size: 16px;
    }
    
    .data-item strong {
        display: block;
        font-weight: 400; /* Lighter weight for label */
        color: #999;
        font-size: 12px;
        margin-bottom: 3px;
    }
    .data-item span {
        font-weight: 700;
        color: #fff;
    }
    
    /* Action Bar - Matches image layout */
    .action-bar {
        display: flex;
        justify-content: flex-start;
        align-items: center;
        gap: 10px;
        padding-top: 15px;
        border-top: 1px solid #333;
    }
    
    .assign-client-select {
        flex-grow: 1;
        max-width: 300px; /* Constrain select box width */
        padding: 8px;
        border-radius: 4px;
        background-color: #333; /* Darker dropdown background */
        color: #fff;
        border: 1px solid #555;
    }
    
    /* Buttons - Matching the colors from the image */
    .assign-btn {
        background: #00cc00; /* Bright Green for Assign */
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 4px;
        cursor: pointer;
        font-weight: bold;
        text-transform: uppercase;
        transition: background 0.2s;
    }
    .assign-btn:hover {
        background: #00a600;
    }

    .cancel-btn {
        background: #cc0000; /* Bright Red for Cancel */
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 4px;
        cursor: pointer;
        font-weight: bold;
        text-transform: uppercase;
        transition: background 0.2s;
    }
    .cancel-btn:hover {
        background: #a60000;
    }

    /* Debug info for empty dropdown */
    .no-clients-message {
        color: #ff6b6b;
        font-size: 14px;
        margin-top: 10px;
        padding: 10px;
        background: rgba(255, 107, 107, 0.1);
        border-radius: 4px;
        border-left: 3px solid #ff6b6b;
    }

    .assign-client-select:has(option[disabled]) {
        border-color: #ff6b6b;
    }

    /* Small screen adjustments */
    @media (max-width: 768px) {
        .measurement-data-row {
            flex-direction: column;
            align-items: flex-start;
        }
        .data-item {
            width: 100%;
            margin-right: 0;
            margin-bottom: 10px;
        }
        .action-bar {
            flex-wrap: wrap;
        }
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        
        // Load pending measurements
        function loadPendingMeasurements() {
            $.ajax({
                url: '<?php echo rest_url('esp32/v1/pending-measurements'); ?>',
                method: 'GET',
                beforeSend: function(xhr) {
                    // Nonce is required for authenticated REST API calls
                    xhr.setRequestHeader('X-WP-Nonce', '<?php echo wp_create_nonce('wp_rest'); ?>');
                },
                success: function(response) {
                    displayPendingMeasurements(response);
                },
                error: function(xhr, status, error) {
                    console.error("Failed to load measurements:", error);
                    $('#pending-measurements-list').html('<div class="error" style="color:red;">Failed to load measurements. Check console for details.</div>');
                }
            });
        }
        
        // Display pending measurements - FIXED VERSION
        function displayPendingMeasurements(data) {
            const container = $('#pending-measurements-list');
            
            if (!data.pending_measurements || data.pending_measurements.length === 0) {
                container.html('<div class="no-measurements">No pending measurements</div>');
                return;
            }
            
            let html = '';
            data.pending_measurements.forEach(measurement => {
                
                // Build the client dropdown HTML string
                let clientSelectHtml = '<select class="assign-client-select">';
                clientSelectHtml += '<option value="">-Select Client-</option>';
                
                // Check if clients exist and are in correct format
                if (data.available_clients && data.available_clients.length > 0) {
                    data.available_clients.forEach(client => {
                        // Handle both object formats
                        const clientId = client.ID || client.id || client.user_id;
                        const displayName = client.display_name || client.name || client.user_nicename || 'Unknown Client';
                        
                        if (clientId && displayName) {
                            clientSelectHtml += `<option value="${clientId}">${displayName}</option>`;
                        }
                    });
                } else {
                    clientSelectHtml += '<option value="" disabled>No clients available</option>';
                }
                clientSelectHtml += '</select>';
                
                // Card structure matching the design
                html += `
                    <div class="measurement-card" data-measurement-id="${measurement.id}">
                        <div class="measurement-data-row">
                            <div class="data-item">
                                <strong>Date</strong>
                                <span>${new Date(measurement.created_at).toLocaleDateString('en-US', {month: '2-digit', day: '2-digit', year: 'numeric'})}</span>
                            </div>
                            <div class="data-item">
                                <strong>Body Fat %</strong>
                                <span>${parseFloat(measurement.bodyfat_percent).toFixed(2)} %</span>
                            </div>
                            <div class="data-item">
                                <strong>Site 1</strong>
                                <span>${parseFloat(measurement.thigh).toFixed(2)} mm</span>
                            </div>
                            <div class="data-item">
                                <strong>Site 2</strong>
                                <span>${parseFloat(measurement.suprailiac).toFixed(2)} mm</span>
                            </div>
                            <div class="data-item">
                                <strong>Site 3</strong>
                                <span>${parseFloat(measurement.triceps).toFixed(2)} mm</span>
                            </div>
                        </div>
                        
                        <div class="action-bar">
                            ${clientSelectHtml}
                            <button class="assign-btn" data-measurement-id="${measurement.id}">
                                Assign
                            </button>
                            <button class="cancel-btn">
                                Cancel
                            </button>
                        </div>
                    </div>
                `;
            });
            
            container.html(html);
            
            // Debug log to check what clients are available
            console.log('Available clients:', data.available_clients);
        }
        
        // Handle assignment click event
        $(document).on('click', '.assign-btn', function() {
            const button = $(this);
            const measurementId = button.data('measurement-id');
            const card = button.closest('.measurement-card');
            const clientId = card.find('.assign-client-select').val();
            
            if (!clientId) {
                alert('Please select a client before assigning.');
                return;
            }
            
            // Disable buttons during AJAX
            button.prop('disabled', true).text('Assigning...');
            card.find('.cancel-btn').prop('disabled', true);
            
            $.ajax({
                url: '<?php echo rest_url('esp32/v1/assign-measurement'); ?>',
                method: 'POST',
                data: {
                    measurement_id: measurementId,
                    client_id: clientId
                },
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', '<?php echo wp_create_nonce('wp_rest'); ?>');
                },
                success: function(response) {
                    if (response.success) {
                        alert('Measurement assigned successfully!');
                        loadPendingMeasurements(); // Reload list
                    } else {
                         alert('Assignment failed: ' + response.message);
                    }
                },
                error: function() {
                    alert('An error occurred during assignment.');
                    button.prop('disabled', false).text('Assign'); // Re-enable on error
                    card.find('.cancel-btn').prop('disabled', false);
                }
            });
        });
        
        // Handle cancel click event (simple reload for now)
        $(document).on('click', '.cancel-btn', function() {
            alert('Cancel functionality not fully implemented. Reloading to clear selection.');
            loadPendingMeasurements();
        });
        
        // Initial load
        loadPendingMeasurements();
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('esp32_coach_assign', 'esp32_coach_assign_shortcode');

// Client data shortcode with dark theme and site labels
function esp32_client_data_shortcode($atts) {
    if (!is_user_logged_in()) {
        return '<p>Please log in to view your device data.</p>';
    }
    
    $user_id = get_current_user_id();
    $atts = shortcode_atts(array(
        'days' => 30,
        'show_chart' => 'yes'
    ), $atts);
    
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';
    
    $data = $wpdb->get_results($wpdb->prepare("
        SELECT * FROM $table 
        WHERE user_id = %d 
        AND status = 'assigned'
        AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
        ORDER BY created_at ASC
    ", $user_id, $atts['days']));
    
    ob_start();

    // Latest reading is the last element (due to ASC order query)
    $latest_reading = end($data);
    $previous_reading = $data[count($data) - 2] ?? null;

    $latest_bfp = $latest_reading ? number_format($latest_reading->bodyfat_percent, 1) : 'N/A';
    $latest_date = $latest_reading ? date('M j Y', strtotime($latest_reading->created_at)) : 'N/A';
    $previous_bfp = $previous_reading ? number_format($previous_reading->bodyfat_percent, 1) : 'N/A';
    $previous_date = $previous_reading ? date('M j Y', strtotime($previous_reading->created_at)) : 'N/A';
    $data_points = count($data);

    // Re-order data for table (latest first)
    $table_data = array_reverse(array_slice($data, -10));
    
    // Prepare chart data (oldest first)
    $chart_data = array_slice($data, -10); 
    $chart_labels = json_encode(array_map(function($d){ return date('m/d/y',strtotime($d->created_at)); }, $chart_data));
    $bfp_data = json_encode(array_map(function($d){ return floatval($d->bodyfat_percent); }, $chart_data));
    ?>
    
    <div class="esp32-client-data dark-theme-container">
        <h3>Body Fat Percentage</h3>
        
        <?php if ($data): ?>
            
            <ul class="stats-box stats-grid-bodyfat">
                <li>
                    <strong>Latest Body Fat %</strong>
                    <span class="stat-date"><?php echo $latest_date; ?></span>
                    <span class="stat-value-bfp"><?php echo $latest_bfp; ?></span>
                    <span class="stat-unit-bfp">%</span>
                </li>
                <li>
                    <strong>Previous Body Fat %</strong>
                    <span class="stat-date"><?php echo $previous_date; ?></span>
                    <span class="stat-value-bfp"><?php echo $previous_bfp; ?></span>
                    <span class="stat-unit-bfp">%</span>
                </li>
                <li>
                    <strong>Data Points</strong>
                    <span class="stat-value-bfp"><?php echo $data_points; ?></span>
                    <span class="stat-unit-bfp"></span>
                </li>
            </ul>

            <?php if ($atts['show_chart'] === 'yes'): ?>
            <div class="charts-container">
                <div class="chart-wrapper">
                    <h4>Body Fat % Trend</h4>
                    <div class="esp32-chart-container">
                        <canvas id="esp32-bodyfat-chart"></canvas>
                    </div>
                </div>
            </div>
            
            <script>
            jQuery(document).ready(function($) {
                const bfpCtx = document.getElementById('esp32-bodyfat-chart');
                if (bfpCtx) {
                    new Chart(bfpCtx.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: <?php echo $chart_labels; ?>,
                            datasets: [{
                                label: 'Body Fat %',
                                data: <?php echo $bfp_data; ?>,
                                borderColor: '#fff', // White line
                                backgroundColor: 'rgba(255, 255, 255, 0.1)',
                                tension: 0.5,
                                fill: false, // Only line, not area
                                pointRadius: 4, 
                                pointBackgroundColor: '#fff',
                                pointBorderColor: '#fff',
                                pointHitRadius: 8,
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                title: { display: false }
                            },
                            scales: {
                                y: {
                                    beginAtZero: false,
                                    grid: { color: 'rgba(255, 255, 255, 0.1)' },
                                    ticks: { color: 'white' },
                                    title: { display: true, text: 'BFP (%)', color: 'white' }
                                },
                                x: {
                                    grid: { display: false },
                                    ticks: { color: 'white', maxRotation: 45 }
                                }
                            },
                            interaction: {
                                mode: 'nearest',
                                intersect: false,
                                axis: 'x'
                            }
                        }
                    });
                }
            });
            </script>
            <?php endif; ?>
            
            <div class="esp32-data-table nt-table-container">
                <table class="nt-table dark-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Body Fat %</th>
                            <th>Site 1 (mm)</th>
                            <th>Site 2 (mm)</th>
                            <th>Site 3 (mm)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($table_data as $reading): ?>
                        <tr>
                            <td><?php echo date('m/d/Y', strtotime($reading->created_at)); ?></td>
                            <td><strong><?php echo number_format($reading->bodyfat_percent, 1); ?>%</strong></td>
                            <td><?php echo number_format($reading->thigh, 1); ?></td>
                            <td><?php echo number_format($reading->suprailiac, 1); ?></td>
                            <td><?php echo number_format($reading->triceps, 1); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        <?php else: ?>
            <p style="color: white;">No device data available yet. Your coach will assign measurements to you.</p>
        <?php endif; ?>
    </div>
    
    <style>
    /* Dark Theme Container */
    .esp32-client-data.dark-theme-container {
        background-color: #000; 
        color: #fff;
        padding: 20px;
        border-radius: 10px;
        margin: 20px 0;
    }
    .esp32-client-data.dark-theme-container h3 {
        color: #fff;
        font-size: 24px;
        margin-bottom: 20px;
        border-bottom: 1px solid #333;
        padding-bottom: 10px;
    }
    .esp32-client-data.dark-theme-container h4 {
        color: #fff;
        font-size: 18px;
        margin: 0 0 15px 0;
    }

    /* --- METRIC CARDS (3-column layout) --- */
    .stats-box { 
        padding: 0;
        margin: 20px 0;
        list-style: none;
    }
    .stats-grid-bodyfat { 
        display: grid; 
        grid-template-columns: repeat(3, 1fr); 
        gap: 15px; 
    }
    .stats-box li { 
        padding: 15px; 
        background: #1a1a1a; 
        border-radius: 10px; 
        box-shadow: 0 4px 8px rgba(0,0,0,0.5); 
        height: 100px; 
        display: flex; 
        flex-direction: column;
        justify-content: space-between;
    }
    .stats-box li strong { 
        display: block; 
        font-weight: 400; 
        font-size: 13px; 
        color: #999; 
    }
    .stats-box li .stat-date { 
        font-size: 10px; 
        color: #999; 
    }
    .stat-value-bfp {
        font-size: 40px; 
        font-weight: 700; 
        color: #fff; 
        line-height: 1;
    }
    .stat-unit-bfp {
        font-size: 16px; 
        font-weight: 400; 
        color: #ccc; 
        margin-left: 5px;
    }

    /* --- CHART CONTAINER --- */
    .charts-container { 
        margin: 25px 0; 
    }
    .chart-wrapper { 
        background: #1a1a1a; 
        border-radius: 10px; 
        box-shadow: 0 0 10px rgba(0,0,0,0.5); 
        padding: 20px; 
    }
    .chart-wrapper h4 { 
        border-bottom: 1px solid #333; 
        padding-bottom: 10px; 
        margin-bottom: 15px;
    }
    .esp32-chart-container {
        height: 250px;
    }
    .esp32-chart-container canvas {
        max-height: 250px;
    }

    /* --- HISTORY TABLE --- */
    .nt-table-container {
        overflow-x: auto;
        margin-top: 20px;
    }
    .nt-table {
        width: 100%;
        border-collapse: collapse;
        background: #1a1a1a;
        color: #fff;
        border-radius: 8px;
        overflow: hidden;
    }
    .nt-table th, .nt-table td {
        border: 1px solid #333;
        padding: 12px;
        text-align: center;
    }
    .nt-table thead th {
        background-color: #2c2c2c;
        color: #fff;
        font-weight: 700;
    }
    .nt-table tbody tr:nth-child(even) {
        background-color: #222;
    }
    .nt-table tbody tr:hover {
        background-color: #2a2a2a;
    }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode('esp32_client_data', 'esp32_client_data_shortcode');
?>