<?php
/**
 * Plugin Name: SunnoFitness Coach Manager
 * Description: Calendar, To-Do checklist, History and Graph with program/muscle scheduling and checkbox-driven logging.
 * Version: 1.3
 * Author: Your Name
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Add database table for coach-client relationships
register_activation_hook( __FILE__, 'sunnofitness_create_coach_tables' );
function sunnofitness_create_coach_tables() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'coach_client_relationships';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        coach_id mediumint(9) NOT NULL,
        client_id mediumint(9) NOT NULL,
        status varchar(20) DEFAULT 'active',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_relationship (coach_id, client_id)
    ) $charset_collate;";
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

/** 
 * -----------------------------------------------------------------------
 * Enqueue scripts & styles (Chart.js, FullCalendar) + inline frontend JS
 * -----------------------------------------------------------------------
 */
add_action( 'wp_enqueue_scripts', 'sunnofitness_enqueue_assets' );
function sunnofitness_enqueue_assets() {
    // Chart.js
    wp_enqueue_script( 'sfn-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array( 'jquery' ), null, true );
    
    // FullCalendar global build
    wp_enqueue_style( 'sfn-fullcalendar-css', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css', array(), null );
    wp_enqueue_script( 'sfn-fullcalendar-js', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js', array( 'jquery' ), null, true );
    
    // Basic UI styles
    $css = "
    /* To-do cards */
    .sunnofitness-todo-card { border:1px solid #e0e0e0; padding:12px; margin:8px 0; border-radius:8px; background:#fafafa; display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .sunnofitness-todo-card .left { flex:1; }
    .sunnofitness-todo-card.done { background:#e8ffe8; text-decoration:line-through; color:#666; }
    .sunnofitness-todo-muscle { font-size:12px; color:#666; margin-bottom:6px; display:block; }
    #exerciseCards { margin-top:12px; }
    /* History table small tweaks */
    #exerciseHistory { margin-top:12px; width:100%; border-collapse:collapse; }
    #exerciseHistory th, #exerciseHistory td { padding:8px; border:1px solid #ddd; text-align:left; }
    #sunnofitnessScheduleModal { z-index:99999; }
    /* Adjust buttons */
    .sfn-adjust-btn { padding:2px 6px; margin:0 2px; border:1px solid #ccc; border-radius:4px; background:#fff; cursor:pointer; font-size:12px; }
    .sfn-adjust-btn:active { transform:translateY(1px); }
    /* Coach specific styles */
    .coach-client-select { margin-bottom: 20px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
    .client-registration-form { max-width: 500px; margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
    .client-registration-form input[type='email'] { width: 100%; padding: 8px; margin: 5px 0; }
    .client-list { margin: 20px 0; }
    .client-item { padding: 10px; border-bottom: 1px solid #eee; }
    ";
    wp_add_inline_style( 'sfn-fullcalendar-css', $css );
    
    // Inline JS: we'll add minimal inline script that refers to admin-ajax.php
    $inline_js = sunnofitness_build_inline_js();
    wp_add_inline_script( 'sfn-chartjs', $inline_js );
}

/**
 * Build inline JS string (kept in PHP for easier Ajax URL insertion)
 */
function sunnofitness_build_inline_js() {
    $ajax = esc_url( admin_url( 'admin-ajax.php' ) );
    return <<<JS
// ... (keep your existing JS code the same) ...
JS;
}

/**
 * -----------------------------------------------------------------------
 * NEW: Coach Client Registration Shortcode
 * -----------------------------------------------------------------------
 */
add_shortcode( 'sunnofitness_coach_register_client', 'sunnofitness_coach_register_client_shortcode' );
function sunnofitness_coach_register_client_shortcode() {
    if (!is_user_logged_in()) {
        return '<p>Please log in to access coach features.</p>';
    }
    
    $current_user_id = get_current_user_id();
    
    // Check if user is a coach (you might want to add role checking here)
    
    ob_start();
    ?>
    <div id="sunnofitness-coach-panel">
        <h3>Client Registration</h3>
        
        <div class="client-registration-form">
            <h4>Register New Client</h4>
            <form id="register-client-form">
                <label for="client_email">Client Email:</label>
                <input type="email" id="client_email" name="client_email" required>
                <button type="submit">Register Client</button>
            </form>
        </div>
        
        <div class="client-list">
            <h4>My Clients</h4>
            <div id="client-list-container">
                <?php echo sunnofitness_get_coach_clients_list($current_user_id); ?>
            </div>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#register-client-form').on('submit', function(e) {
            e.preventDefault();
            var clientEmail = $('#client_email').val();
            
            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'sunnofitness_register_client',
                client_email: clientEmail
            }, function(response) {
                if (response.success) {
                    alert('Client registered successfully!');
                    $('#client_email').val('');
                    $('#client-list-container').html(response.data.html);
                } else {
                    alert('Error: ' + response.data);
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

/**
 * Get coach's clients list
 */
function sunnofitness_get_coach_clients_list($coach_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'coach_client_relationships';
    
    $clients = $wpdb->get_results($wpdb->prepare("
        SELECT r.*, u.user_email, u.display_name 
        FROM $table_name r 
        LEFT JOIN {$wpdb->users} u ON r.client_id = u.ID 
        WHERE r.coach_id = %d AND r.status = 'active'
    ", $coach_id));
    
    if (empty($clients)) {
        return '<p>No clients registered yet.</p>';
    }
    
    $html = '<div class="client-items">';
    foreach ($clients as $client) {
        $html .= '<div class="client-item">';
        $html .= '<strong>' . esc_html($client->display_name) . '</strong> (' . esc_html($client->user_email) . ')';
        $html .= ' - Registered: ' . date('M j, Y', strtotime($client->created_at));
        $html .= '</div>';
    }
    $html .= '</div>';
    
    return $html;
}

/**
 * -----------------------------------------------------------------------
 * NEW: Coach Calendar View Shortcode
 * -----------------------------------------------------------------------
 */
add_shortcode( 'sunnofitness_coach_calendar', 'sunnofitness_coach_calendar_shortcode' );
function sunnofitness_coach_calendar_shortcode() {
    if (!is_user_logged_in()) {
        return '<p>Please log in to access coach features.</p>';
    }
    
    $coach_id = get_current_user_id();
    $clients = sunnofitness_get_coach_clients($coach_id);
    
    ob_start();
    ?>
    <div id="sunnofitness-coach-calendar">
        <h3>Coach Calendar View</h3>
        
        <div class="coach-client-select">
            <label for="coach-client-filter">View Schedule for:</label>
            <select id="coach-client-filter">
                <option value="all">All Clients</option>
                <option value="my_events">My Scheduled Events Only</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?php echo esc_attr($client->ID); ?>">
                        <?php echo esc_html($client->display_name . ' (' . $client->user_email . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div id="coach-calendar-container"></div>
    </div>
    
    <script>
    (function(){
        const ajaxUrl = '<?php echo esc_url(admin_url('admin-ajax.php')); ?>';
        
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('coach-calendar-container');
            if (!calendarEl) return;
            
            var clientFilter = document.getElementById('coach-client-filter');
            var calendar;
            
            function initializeCalendar() {
                calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    events: function(fetchInfo, successCallback, failureCallback) {
                        var selectedClient = clientFilter.value;
                        
                        fetch(ajaxUrl + '?action=sunnofitness_get_coach_events&client_id=' + encodeURIComponent(selectedClient))
                            .then(response => response.json())
                            .then(data => {
                                successCallback(data);
                            })
                            .catch(error => {
                                failureCallback(error);
                            });
                    },
                    eventClick: function(info) {
                        var event = info.event;
                        var props = event.extendedProps;
                        
                        // Only allow deletion if the current user created this event
                        if (props.created_by == <?php echo $coach_id; ?>) {
                            if (confirm('Delete this schedule?')) {
                                var fd = new FormData();
                                fd.append('action', 'sunnofitness_delete_coach_event');
                                fd.append('event_id', props.schedule_id);
                                
                                fetch(ajaxUrl, {
                                    method: 'POST',
                                    body: fd
                                })
                                .then(r => r.json())
                                .then(data => {
                                    if (data && data.success) {
                                        calendar.refetchEvents();
                                    } else {
                                        alert('Error deleting schedule');
                                    }
                                });
                            }
                        } else {
                            alert('You can only delete events that you created.');
                        }
                    }
                });
                
                calendar.render();
            }
            
            // Initialize calendar
            initializeCalendar();
            
            // Refresh calendar when client filter changes
            clientFilter.addEventListener('change', function() {
                calendar.refetchEvents();
            });
        });
    })();
    </script>
    <?php
    return ob_get_clean();
}

/**
 * Get coach's clients
 */
function sunnofitness_get_coach_clients($coach_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'coach_client_relationships';
    
    return $wpdb->get_results($wpdb->prepare("
        SELECT u.ID, u.user_email, u.display_name 
        FROM $table_name r 
        LEFT JOIN {$wpdb->users} u ON r.client_id = u.ID 
        WHERE r.coach_id = %d AND r.status = 'active'
    ", $coach_id));
}

/**
 * -----------------------------------------------------------------------
 * AJAX: Register client
 * -----------------------------------------------------------------------
 */
add_action('wp_ajax_sunnofitness_register_client', 'sunnofitness_register_client');
function sunnofitness_register_client() {
    global $wpdb;
    
    $coach_id = get_current_user_id();
    if (!$coach_id) {
        wp_send_json_error('Not logged in');
    }
    
    $client_email = sanitize_email($_POST['client_email']);
    if (!is_email($client_email)) {
        wp_send_json_error('Invalid email address');
    }
    
    $client = get_user_by('email', $client_email);
    if (!$client) {
        wp_send_json_error('No user found with that email address');
    }
    
    $client_id = $client->ID;
    
    // Check if relationship already exists
    $table_name = $wpdb->prefix . 'coach_client_relationships';
    $existing = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) FROM $table_name 
        WHERE coach_id = %d AND client_id = %d
    ", $coach_id, $client_id));
    
    if ($existing) {
        wp_send_json_error('This client is already registered with you');
    }
    
    // Create relationship
    $result = $wpdb->insert($table_name, array(
        'coach_id' => $coach_id,
        'client_id' => $client_id,
        'status' => 'active',
        'created_at' => current_time('mysql')
    ), array('%d', '%d', '%s', '%s'));
    
    if ($result) {
        $html = sunnofitness_get_coach_clients_list($coach_id);
        wp_send_json_success(array('html' => $html));
    } else {
        wp_send_json_error('Database error');
    }
}

/**
 * -----------------------------------------------------------------------
 * AJAX: Get coach events (all clients or specific client)
 * -----------------------------------------------------------------------
 */
add_action('wp_ajax_sunnofitness_get_coach_events', 'sunnofitness_get_coach_events');
function sunnofitness_get_coach_events() {
    global $wpdb;
    
    $coach_id = get_current_user_id();
    if (!$coach_id) {
        wp_send_json(array());
    }
    
    $client_id = isset($_GET['client_id']) ? sanitize_text_field($_GET['client_id']) : 'all';
    $table_schedules = $wpdb->prefix . 'user_schedules';
    $table_programs = $wpdb->prefix . 'training_programs';
    $table_clients = $wpdb->prefix . 'coach_client_relationships';
    $table_users = $wpdb->users;
    
    // Build query based on filter
    if ($client_id === 'all') {
        // Get all clients' schedules
        $sql = $wpdb->prepare("
            SELECT s.*, p.name AS program_name, u.display_name AS client_name, 
                   CASE WHEN s.user_id = %d THEN 1 ELSE 0 END AS created_by_coach
            FROM $table_schedules s
            LEFT JOIN $table_programs p ON s.program_id = p.id
            LEFT JOIN $table_users u ON s.user_id = u.ID
            WHERE s.user_id IN (
                SELECT client_id FROM $table_clients 
                WHERE coach_id = %d AND status = 'active'
            ) OR s.user_id = %d
            ORDER BY s.schedule_date ASC
        ", $coach_id, $coach_id, $coach_id);
    } elseif ($client_id === 'my_events') {
        // Get only events created by the coach
        $sql = $wpdb->prepare("
            SELECT s.*, p.name AS program_name, u.display_name AS client_name, 1 AS created_by_coach
            FROM $table_schedules s
            LEFT JOIN $table_programs p ON s.program_id = p.id
            LEFT JOIN $table_users u ON s.user_id = u.ID
            WHERE s.user_id = %d
            ORDER BY s.schedule_date ASC
        ", $coach_id);
    } else {
        // Get specific client's schedules
        $client_id = intval($client_id);
        $sql = $wpdb->prepare("
            SELECT s.*, p.name AS program_name, u.display_name AS client_name,
                   CASE WHEN s.user_id = %d THEN 1 ELSE 0 END AS created_by_coach
            FROM $table_schedules s
            LEFT JOIN $table_programs p ON s.program_id = p.id
            LEFT JOIN $table_users u ON s.user_id = u.ID
            WHERE s.user_id = %d
            ORDER BY s.schedule_date ASC
        ", $coach_id, $client_id);
    }
    
    $rows = $wpdb->get_results($sql);
    $events = array();
    
    if ($rows) {
        foreach ($rows as $r) {
            $title = $r->muscle_group . ' (' . ($r->program_name ?: 'Program') . ')';
            if (!empty($r->note)) $title .= ' - ' . $r->note;
            
            // Add client name for events not created by coach
            if (!$r->created_by_coach) {
                $title = $r->client_name . ': ' . $title;
            }
            
            $events[] = array(
                'id' => 'coach_' . $r->id,
                'title' => $title,
                'start' => date('Y-m-d', strtotime($r->schedule_date)),
                'color' => $r->created_by_coach ? '#3788d8' : '#ff6b6b',
                'extendedProps' => array(
                    'schedule_id' => $r->id,
                    'created_by' => $r->created_by_coach ? $coach_id : $r->user_id,
                    'client_name' => $r->client_name,
                    'program_id' => $r->program_id,
                    'muscle_group' => $r->muscle_group,
                    'note' => $r->note,
                )
            );
        }
    }
    
    wp_send_json($events);
}

/**
 * -----------------------------------------------------------------------
 * AJAX: Delete coach event (only if created by coach)
 * -----------------------------------------------------------------------
 */
add_action('wp_ajax_sunnofitness_delete_coach_event', 'sunnofitness_delete_coach_event');
function sunnofitness_delete_coach_event() {
    global $wpdb;
    
    $coach_id = get_current_user_id();
    if (!$coach_id) {
        wp_send_json_error('Not logged in');
    }
    
    $event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
    if ($event_id <= 0) {
        wp_send_json_error('Invalid event');
    }
    
    $table_schedules = $wpdb->prefix . 'user_schedules';
    
    // Verify the event belongs to the coach
    $event = $wpdb->get_row($wpdb->prepare("
        SELECT * FROM $table_schedules WHERE id = %d AND user_id = %d
    ", $event_id, $coach_id));
    
    if (!$event) {
        wp_send_json_error('Event not found or you do not have permission to delete it');
    }
    
    $deleted = $wpdb->delete($table_schedules, array('id' => $event_id, 'user_id' => $coach_id), array('%d', '%d'));
    
    if ($deleted) {
        wp_send_json_success();
    } else {
        wp_send_json_error('Delete failed');
    }
}