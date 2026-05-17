<?php
/*
Plugin Name: Central Coach Notifications
Description: Comprehensive centralized notification system for coach-client relationships across all fitness plugins
Version: 1.7
Author: Your Name
*/

if (!defined('ABSPATH')) exit;

class CentralCoachNotifications {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'create_tables'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    public function create_tables() {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        $relationships_table = $wpdb->prefix . 'coach_client_relationships';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Notifications table
        $sql1 = "CREATE TABLE $notifications_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            coach_id BIGINT(20) UNSIGNED NOT NULL,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            plugin_name VARCHAR(100) NOT NULL,
            notification_type VARCHAR(50) NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            data LONGTEXT,
            is_read TINYINT(1) DEFAULT 0,
            priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY coach_id (coach_id),
            KEY client_id (client_id),
            KEY plugin_name (plugin_name),
            KEY notification_type (notification_type),
            KEY is_read (is_read),
            KEY priority (priority),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Relationships table
        $sql2 = "CREATE TABLE IF NOT EXISTS $relationships_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            coach_id BIGINT(20) UNSIGNED NOT NULL,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
            assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_activity DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_relationship (coach_id, client_id),
            KEY coach_id (coach_id),
            KEY client_id (client_id),
            KEY status (status),
            KEY last_activity (last_activity)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql1);
        dbDelta($sql2);
    }
    
    public function enqueue_scripts() {
        if (is_user_logged_in() && self::is_user_coach(get_current_user_id())) {
            wp_enqueue_script('central-notifications-js', plugin_dir_url(__FILE__) . 'central-notifications.js', array('jquery'), '1.4', true);
            wp_enqueue_style('central-notifications-css', plugin_dir_url(__FILE__) . 'central-notifications.css', array(), '1.4');
            
            wp_localize_script('central-notifications-js', 'centralNotifications', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('central_notifications_nonce'),
                'coach_id' => get_current_user_id(),
                'notifications_page_url' => 'https://sunnofitness.online/?menu_type=user&menu_slug=notifications&menu_id=14&parent_id=user_14&fed_nonce=821fe2b765'
            ));
        }
    }
    
    public function init() {
        // AJAX handlers for coaches
        add_action('wp_ajax_get_coach_notifications', array($this, 'ajax_get_coach_notifications'));
        add_action('wp_ajax_mark_notification_read', array($this, 'ajax_mark_notification_read'));
        add_action('wp_ajax_mark_all_notifications_read', array($this, 'ajax_mark_all_notifications_read'));
        add_action('wp_ajax_clear_all_notifications', array($this, 'ajax_clear_all_notifications'));
        add_action('wp_ajax_delete_notification', array($this, 'ajax_delete_notification'));
        add_action('wp_ajax_get_notification_stats', array($this, 'ajax_get_notification_stats'));
        
        // NEW: AJAX handlers for enhanced client notifications
        add_action('wp_ajax_get_client_notifications_enhanced', array($this, 'ajax_get_client_notifications_enhanced'));
        add_action('wp_ajax_get_client_daily_reminders', array($this, 'ajax_get_client_daily_reminders'));
        add_action('wp_ajax_mark_client_notification_read', array($this, 'ajax_mark_client_notification_read'));
        add_action('wp_ajax_mark_all_client_notifications_read', array($this, 'ajax_mark_all_client_notifications_read'));
        
        // Add notification widget to coach dashboard
        add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));
        
        // Add notification bell to admin bar for coaches
        add_action('wp_before_admin_bar_render', array($this, 'add_admin_bar_notification_bell'));
        
        // Shortcodes
        add_shortcode('coach_notifications', array($this, 'notification_center_shortcode'));
        add_shortcode('coach_notifications_bell', array($this, 'notification_bell_shortcode'));
        add_shortcode('one_sentence_notifications', array($this, 'one_sentence_notifications_shortcode'));
        
        // NEW: Enhanced client notifications shortcode
        add_shortcode('client_notifications_enhanced', array($this, 'enhanced_client_notifications_shortcode'));
        
        // Client shortcodes - these will show blank for coaches
        add_shortcode('client_notifications_overview', array($this, 'client_notifications_overview_shortcode'));
        add_shortcode('client_notifications_full', array($this, 'client_notifications_full_shortcode'));
        
        // Automatic cleanup of old notifications
        add_action('central_notifications_daily_cleanup', array($this, 'cleanup_old_notifications'));
        if (!wp_next_scheduled('central_notifications_daily_cleanup')) {
            wp_schedule_event(time(), 'daily', 'central_notifications_daily_cleanup');
        }
        
        // ESP32 Integration Hook
        add_action('esp32_data_received', array($this, 'handle_esp32_data'), 10, 2);
        
        // Better Messages Integration Hook
        add_action('better_messages_new_message', array($this, 'handle_better_messages_notification'), 10, 3);
    }
    
    /**
     * Handle Better Messages notifications
     */
    public function handle_better_messages_notification($message_id, $thread_id, $sender_id) {
        global $wpdb;
        
        // Get message details
        $message = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}bp_messages_messages WHERE id = %d",
            $message_id
        ));
        
        if (!$message) return false;
        
        $sender_id = $message->sender_id;
        $thread_id = $message->thread_id;
        
        // Check if sender is a client and get their coach
        $coach_id = self::get_client_coach($sender_id);
        if (!$coach_id) return false;
        
        // Get thread participants to see if coach is in the conversation
        $participants = $wpdb->get_col($wpdb->prepare(
            "SELECT user_id FROM {$wpdb->prefix}bp_messages_recipients WHERE thread_id = %d",
            $thread_id
        ));
        
        // Only create notification if coach is not the sender and is in the conversation
        if ($sender_id != $coach_id && in_array($coach_id, $participants)) {
            $client_user = get_userdata($sender_id);
            $client_name = $client_user ? $client_user->display_name : 'Client ' . $sender_id;
            
            // Truncate long messages for notification
            $message_content = wp_strip_all_tags($message->message);
            if (strlen($message_content) > 100) {
                $message_content = substr($message_content, 0, 100) . '...';
            }
            
            return self::add_notification(
                $sender_id,
                'Better Messages',
                'new_message',
                'New Message from ' . $client_name,
                $message_content,
                array(
                    'message_id' => $message_id,
                    'thread_id' => $thread_id,
                    'sender_id' => $sender_id
                ),
                'medium'
            );
        }
        
        return false;
    }
    
    /**
     * MODIFIED: Handle ESP32 data and create notifications for CLIENTS instead of coaches
     */
    public function handle_esp32_data($user_id, $device_data) {
        if (empty($user_id) || empty($device_data)) {
            error_log("Central Coach Notifications: Invalid ESP32 data received");
            return false;
        }
        
        $client_user = get_userdata($user_id);
        $client_name = $client_user ? $client_user->display_name : 'Client ' . $user_id;
        
        $bodyfat_percent = isset($device_data['bodyfat_percent']) ? floatval($device_data['bodyfat_percent']) : 0;
        
        // Rename measurement sites
        if (isset($device_data['measurement_sites'])) {
            $sites = $device_data['measurement_sites'];
            if (is_array($sites) && count($sites) >= 3) {
                $device_data['measurement_sites'] = array(
                    'Site 1' => $sites[0] ?? '',
                    'Site 2' => $sites[1] ?? '',
                    'Site 3' => $sites[2] ?? ''
                );
            }
        }
        
        // Remove irrelevant fields
        $clean_data = array();
        $allowed_fields = array('bodyfat_percent', 'weight', 'height', 'measurement_sites', 'timestamp');
        foreach ($allowed_fields as $field) {
            if (isset($device_data[$field])) {
                $clean_data[$field] = $device_data[$field];
            }
        }
        
        // Determine message based on body fat percentage
        if ($bodyfat_percent > 30) {
            $message = "Your body composition reading of " . $bodyfat_percent . "% may require your attention";
            $priority = 'high';
        } elseif ($bodyfat_percent < 10) {
            $message = "Your body composition reading of " . $bodyfat_percent . "% may require your attention";
            $priority = 'high';
        } else {
            $message = "Your body composition reading of " . $bodyfat_percent . "% has been recorded";
            $priority = 'medium';
        }
        
        // Send notification to CLIENT (not coach)
        return self::add_client_notification(
            $user_id,
            'ESP32 Data Endpoint',
            'body_composition_update',
            'Body Composition Update',
            $message,
            $clean_data,
            $priority
        );
    }
    
    /**
     * Add a new notification
     */
    public static function add_notification($client_id, $plugin_name, $notification_type, $title, $message, $data = array(), $priority = 'medium') {
        global $wpdb;
        
        $coach_id = self::get_client_coach($client_id);
        if (!$coach_id) {
            error_log("Central Coach Notifications: No coach found for client ID: $client_id");
            return false;
        }
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        // Clean data - remove irrelevant fields
        if (is_array($data)) {
            $disallowed_fields = array('program_id', 'measurement_id', 'assigned_by', 'workout_tracker_id');
            foreach ($disallowed_fields as $field) {
                unset($data[$field]);
            }
        }
        
        $result = $wpdb->insert(
            $notifications_table,
            array(
                'coach_id' => $coach_id,
                'client_id' => $client_id,
                'plugin_name' => $plugin_name,
                'notification_type' => $notification_type,
                'title' => $title,
                'message' => $message,
                'data' => maybe_serialize($data),
                'priority' => $priority,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        // Update last activity for the relationship
        self::update_client_activity($client_id);
        
        // Trigger action for other plugins to hook into
        do_action('central_coach_notification_added', $coach_id, $client_id, $plugin_name, $notification_type, $title, $message, $data, $priority);
        
        return $result !== false;
    }
    
    /**
     * NEW: Add a notification specifically for clients (not coaches)
     */
    public static function add_client_notification($client_id, $plugin_name, $notification_type, $title, $message, $data = array(), $priority = 'medium') {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        // Clean data - remove irrelevant fields
        if (is_array($data)) {
            $disallowed_fields = array('program_id', 'measurement_id', 'assigned_by', 'workout_tracker_id');
            foreach ($disallowed_fields as $field) {
                unset($data[$field]);
            }
        }
        
        $result = $wpdb->insert(
            $notifications_table,
            array(
                'coach_id' => 0, // No coach association for client-only notifications
                'client_id' => $client_id,
                'plugin_name' => $plugin_name,
                'notification_type' => $notification_type,
                'title' => $title,
                'message' => $message,
                'data' => maybe_serialize($data),
                'priority' => $priority,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        // Trigger action for other plugins to hook into
        do_action('central_client_notification_added', $client_id, $plugin_name, $notification_type, $title, $message, $data, $priority);
        
        return $result !== false;
    }
    
    /**
     * Get coach for a client
     */
    public static function get_client_coach($client_id) {
        global $wpdb;
        
        // Method 1: Check relationship table
        $relationships_table = $wpdb->prefix . 'coach_client_relationships';
        $coach_id = $wpdb->get_var($wpdb->prepare(
            "SELECT coach_id FROM $relationships_table WHERE client_id = %d AND status = 'active' LIMIT 1",
            $client_id
        ));
        
        if ($coach_id) {
            return $coach_id;
        }
        
        // Method 2: Check user meta
        $coach_id = get_user_meta($client_id, 'assigned_coach', true);
        if ($coach_id) {
            // Create relationship record
            self::create_coach_relationship($coach_id, $client_id);
            return $coach_id;
        }
        
        // Method 3: Check SunnoFitness relationships table
        $sunno_table = $wpdb->prefix . 'coach_client_relationships';
        if ($wpdb->get_var("SHOW TABLES LIKE '$sunno_table'") === $sunno_table) {
            $coach_id = $wpdb->get_var($wpdb->prepare(
                "SELECT coach_id FROM $sunno_table WHERE client_id = %d AND status = 'active' LIMIT 1",
                $client_id
            ));
            
            if ($coach_id) {
                // Create relationship in central system
                self::create_coach_relationship($coach_id, $client_id);
                return $coach_id;
            }
        }
        
        return null;
    }
    
    /**
     * Create coach-client relationship
     */
    public static function create_coach_relationship($coach_id, $client_id, $status = 'active') {
        global $wpdb;
        
        $relationships_table = $wpdb->prefix . 'coach_client_relationships';
        
        $result = $wpdb->replace(
            $relationships_table,
            array(
                'coach_id' => $coach_id,
                'client_id' => $client_id,
                'status' => $status,
                'last_activity' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s')
        );
        
        do_action('central_coach_relationship_created', $coach_id, $client_id, $status);
        
        return $result;
    }
    
    /**
     * Update client activity timestamp
     */
    public static function update_client_activity($client_id) {
        global $wpdb;
        
        $coach_id = self::get_client_coach($client_id);
        if (!$coach_id) return false;
        
        $relationships_table = $wpdb->prefix . 'coach_client_relationships';
        
        return $wpdb->update(
            $relationships_table,
            array('last_activity' => current_time('mysql')),
            array('coach_id' => $coach_id, 'client_id' => $client_id),
            array('%s'),
            array('%d', '%d')
        );
    }
    
    /**
     * Get notifications for a coach with filters
     */
    public static function get_notifications($coach_id, $args = array()) {
        global $wpdb;
        
        $defaults = array(
            'limit' => 50,
            'offset' => 0,
            'unread_only' => false,
            'plugin_name' => null,
            'notification_type' => null,
            'priority' => null,
            'client_id' => null,
            'date_from' => null,
            'date_to' => null,
            'include_read' => true
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        $users_table = $wpdb->users;
        
        $where = array("n.coach_id = %d");
        $params = array($coach_id);
        
        if ($args['unread_only']) {
            $where[] = "n.is_read = 0";
        } elseif (!$args['include_read']) {
            $where[] = "n.is_read = 0";
        }
        
        if ($args['plugin_name']) {
            $where[] = "n.plugin_name = %s";
            $params[] = $args['plugin_name'];
        }
        
        if ($args['notification_type']) {
            $where[] = "n.notification_type = %s";
            $params[] = $args['notification_type'];
        }
        
        if ($args['priority']) {
            $where[] = "n.priority = %s";
            $params[] = $args['priority'];
        }
        
        if ($args['client_id']) {
            $where[] = "n.client_id = %d";
            $params[] = $args['client_id'];
        }
        
        if ($args['date_from']) {
            $where[] = "n.created_at >= %s";
            $params[] = $args['date_from'];
        }
        
        if ($args['date_to']) {
            $where[] = "n.created_at <= %s";
            $params[] = $args['date_to'];
        }
        
        $where_clause = implode(" AND ", $where);
        
        $query = $wpdb->prepare(
            "SELECT n.*, u.display_name as client_name, u.user_email as client_email
             FROM $notifications_table n
             LEFT JOIN $users_table u ON n.client_id = u.ID
             WHERE $where_clause
             ORDER BY 
                CASE n.priority 
                    WHEN 'urgent' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END,
                n.created_at DESC
             LIMIT %d, %d",
            array_merge($params, array($args['offset'], $args['limit']))
        );
        
        $results = $wpdb->get_results($query);
        
        if ($wpdb->last_error) {
            error_log("Central Coach Notifications Database Error: " . $wpdb->last_error);
            return array();
        }
        
        return $results;
    }
    
    /**
     * Get notifications for a client
     */
    public static function get_client_notifications($client_id, $args = array()) {
        global $wpdb;
        
        $defaults = array(
            'limit' => 50,
            'offset' => 0,
            'unread_only' => false,
            'plugin_name' => null,
            'notification_type' => null,
            'include_read' => true
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        $where = array("n.client_id = %d");
        $params = array($client_id);
        
        if ($args['unread_only']) {
            $where[] = "n.is_read = 0";
        } elseif (!$args['include_read']) {
            $where[] = "n.is_read = 0";
        }
        
        if ($args['plugin_name']) {
            $where[] = "n.plugin_name = %s";
            $params[] = $args['plugin_name'];
        }
        
        if ($args['notification_type']) {
            $where[] = "n.notification_type = %s";
            $params[] = $args['notification_type'];
        }
        
        $where_clause = implode(" AND ", $where);
        
        $query = $wpdb->prepare(
            "SELECT n.*
             FROM $notifications_table n
             WHERE $where_clause
             ORDER BY n.created_at DESC
             LIMIT %d, %d",
            array_merge($params, array($args['offset'], $args['limit']))
        );
        
        $results = $wpdb->get_results($query);
        
        if ($wpdb->last_error) {
            error_log("Central Coach Notifications Database Error: " . $wpdb->last_error);
            return array();
        }
        
        return $results;
    }
    
    /**
     * Get clients for a coach
     */
    public static function get_coach_clients($coach_id) {
        global $wpdb;
        
        $relationships_table = $wpdb->prefix . 'coach_client_relationships';
        $users_table = $wpdb->users;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT u.ID, u.display_name, u.user_email
             FROM $relationships_table r
             LEFT JOIN $users_table u ON r.client_id = u.ID
             WHERE r.coach_id = %d AND r.status = 'active'
             ORDER BY u.display_name ASC",
            $coach_id
        ));
    }
    
    /**
     * Get unread notification count
     */
    public static function get_unread_count($coach_id, $plugin_name = null) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        $where = "coach_id = %d AND is_read = 0";
        $params = array($coach_id);
        
        if ($plugin_name) {
            $where .= " AND plugin_name = %s";
            $params[] = $plugin_name;
        }
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $notifications_table WHERE $where",
            $params
        ));
    }
    
    /**
     * Get unread notification count for client
     */
    public static function get_client_unread_count($client_id, $plugin_name = null) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        $where = "client_id = %d AND is_read = 0";
        $params = array($client_id);
        
        if ($plugin_name) {
            $where .= " AND plugin_name = %s";
            $params[] = $plugin_name;
        }
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $notifications_table WHERE $where",
            $params
        ));
    }
    
    /**
     * Get notification statistics
     */
    public static function get_notification_stats($coach_id) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        $stats = array(
            'total' => 0,
            'unread' => 0,
            'by_plugin' => array(),
            'by_priority' => array(
                'urgent' => array('total' => 0, 'unread' => 0),
                'high' => array('total' => 0, 'unread' => 0),
                'medium' => array('total' => 0, 'unread' => 0),
                'low' => array('total' => 0, 'unread' => 0)
            ),
            'by_type' => array(),
            'by_client' => array()
        );
        
        // Total counts
        $stats['total'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $notifications_table WHERE coach_id = %d",
            $coach_id
        ));
        
        $stats['unread'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $notifications_table WHERE coach_id = %d AND is_read = 0",
            $coach_id
        ));
        
        // Count by plugin
        $plugin_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT plugin_name, COUNT(*) as count, 
                    SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_count
             FROM $notifications_table 
             WHERE coach_id = %d 
             GROUP BY plugin_name",
            $coach_id
        ));
        
        foreach ($plugin_stats as $plugin) {
            $stats['by_plugin'][$plugin->plugin_name] = array(
                'total' => $plugin->count,
                'unread' => $plugin->unread_count
            );
        }
        
        // Count by priority
        $priority_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT priority, COUNT(*) as count,
                    SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_count
             FROM $notifications_table 
             WHERE coach_id = %d 
             GROUP BY priority",
            $coach_id
        ));
        
        foreach ($priority_stats as $priority) {
            if (isset($stats['by_priority'][$priority->priority])) {
                $stats['by_priority'][$priority->priority] = array(
                    'total' => $priority->count,
                    'unread' => $priority->unread_count
                );
            }
        }
        
        return $stats;
    }
    
    /**
     * AJAX: Get coach notifications
     */
    public function ajax_get_coach_notifications() {
        check_ajax_referer('central_notifications_nonce', 'nonce');
        
        $coach_id = get_current_user_id();
        if (!self::is_user_coach($coach_id)) {
            wp_send_json_error('Access denied');
        }
        
        $args = array(
            'limit' => isset($_POST['limit']) ? intval($_POST['limit']) : 20,
            'offset' => isset($_POST['offset']) ? intval($_POST['offset']) : 0,
            'unread_only' => isset($_POST['unread_only']) ? boolval($_POST['unread_only']) : false,
            'plugin_name' => isset($_POST['plugin_name']) ? sanitize_text_field($_POST['plugin_name']) : null,
            'notification_type' => isset($_POST['notification_type']) ? sanitize_text_field($_POST['notification_type']) : null,
            'priority' => isset($_POST['priority']) ? sanitize_text_field($_POST['priority']) : null,
            'client_id' => isset($_POST['client_id']) ? intval($_POST['client_id']) : null,
            'include_read' => isset($_POST['include_read']) ? boolval($_POST['include_read']) : true
        );
        
        $notifications = self::get_notifications($coach_id, $args);
        $unread_count = self::get_unread_count($coach_id);
        
        // Format notifications for display
        $formatted_notifications = array();
        foreach ($notifications as $notification) {
            $data = maybe_unserialize($notification->data);
            
            // Clean data for display - remove irrelevant fields
            if (is_array($data)) {
                $disallowed_fields = array('program_id', 'measurement_id', 'assigned_by', 'workout_tracker_id');
                foreach ($disallowed_fields as $field) {
                    unset($data[$field]);
                }
            }
            
            // NEW: Use the new dedicated formatter
            $clean_message = $this->format_coach_notification_message($notification);
            
            $formatted_notifications[] = array(
                'id' => $notification->id,
                'client_id' => $notification->client_id,
                'client_name' => $notification->client_name ?: 'Unknown Client',
                'client_email' => $notification->client_email ?: '',
                'plugin_name' => $notification->plugin_name,
                'type' => $notification->notification_type,
                'title' => $notification->title,
                'message' => $clean_message,
                'data' => $data ?: array(),
                'priority' => $notification->priority,
                'is_read' => boolval($notification->is_read),
                // REMOVED DATE: Use a blank string for 'created_at' and 'timestamp' to remove all date formats
                'created_at' => '',
                'timestamp' => '',
                'icon' => $this->get_notification_icon($notification->plugin_name, $notification->notification_type)
            );
        }
        
        wp_send_json_success(array(
            'notifications' => $formatted_notifications,
            'unread_count' => $unread_count,
            'total_count' => count($notifications)
        ));
    }
    
    /**
     * NEW: Format coach notification message based on plugin and type.
     */
    private function format_coach_notification_message($notification) {
        $client_name = $notification->client_name ?: 'A client';
        $message_preview = $notification->message; // Use the message stored in DB as the base

        switch ($notification->plugin_name) {
            case 'ESP32 Data Endpoint':
                // Check if the original message contains 'may require attention'
                if (strpos($notification->message, 'may require attention') !== false) {
                    return "Your Client's Composition may require your attention. (" . esc_html($client_name) . ")";
                }
                // Check if the original message contains 'has been recorded'
                if (strpos($notification->message, 'has been recorded') !== false) {
                    // Extract body composition % from the message for display if possible (optional but good)
                    preg_match('/(\d+(\.\d+)?)%/', $notification->message, $matches);
                    $body_comp = isset($matches[1]) ? ' (' . $matches[1] . '%)' : '';
                    return "Your Client's body composition has been recorded" . $body_comp . ". (" . esc_html($client_name) . ")";
                }
                break;
            case 'Better Messages':
                // The DB message already contains the preview of the message content
                return "Your client " . esc_html($client_name) . " sent a new message: [" . esc_html($message_preview) . "]";
            case 'Nutrition Tracker':
                return "Your client " . esc_html($client_name) . " has recorded nutrition activity";
            case 'SunnoFitness Pro':
                return "Your client " . esc_html($client_name) . " has finished his workout activity";
        }
        
        // Fallback or general formatting (e.g., just the client name and original message)
        return esc_html($client_name) . ": " . esc_html($message_preview);
    }
    
    /**
     * AJAX: Get notification statistics
     */
    public function ajax_get_notification_stats() {
        check_ajax_referer('central_notifications_nonce', 'nonce');
        
        $coach_id = get_current_user_id();
        if (!self::is_user_coach($coach_id)) {
            wp_send_json_error('Access denied');
        }
        
        $stats = self::get_notification_stats($coach_id);
        wp_send_json_success($stats);
    }
    
    /**
     * AJAX: Mark notification as read
     */
    public function ajax_mark_notification_read() {
        check_ajax_referer('central_notifications_nonce', 'nonce');
        
        $notification_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : 0;
        $coach_id = get_current_user_id();
        
        if ($notification_id) {
            $result = $this->mark_notification_read($notification_id, $coach_id);
            $unread_count = self::get_unread_count($coach_id);
            wp_send_json_success(array(
                'success' => $result,
                'unread_count' => $unread_count
            ));
        } else {
            wp_send_json_error('Invalid notification ID');
        }
    }
    
    /**
     * AJAX: Mark all notifications as read
     */
    public function ajax_mark_all_notifications_read() {
        check_ajax_referer('central_notifications_nonce', 'nonce');
        
        $coach_id = get_current_user_id();
        
        $result = $this->mark_all_notifications_read($coach_id);
        $unread_count = self::get_unread_count($coach_id);
        
        wp_send_json_success(array(
            'success' => $result,
            'unread_count' => $unread_count
        ));
    }
    
    /**
     * AJAX: Clear all notifications
     */
    public function ajax_clear_all_notifications() {
        check_ajax_referer('central_notifications_nonce', 'nonce');
        
        $coach_id = get_current_user_id();
        
        $result = $this->clear_all_notifications($coach_id);
        
        wp_send_json_success(array('success' => $result));
    }
    
    /**
     * AJAX: Delete single notification
     */
    public function ajax_delete_notification() {
        check_ajax_referer('central_notifications_nonce', 'nonce');
        
        $notification_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : 0;
        $coach_id = get_current_user_id();
        
        if ($notification_id) {
            $result = $this->delete_notification($notification_id, $coach_id);
            $unread_count = self::get_unread_count($coach_id);
            wp_send_json_success(array(
                'success' => $result,
                'unread_count' => $unread_count
            ));
        } else {
            wp_send_json_error('Invalid notification ID');
        }
    }
    
    /**
     * NEW: AJAX: Get enhanced client notifications
     */
    public function ajax_get_client_notifications_enhanced() {
        check_ajax_referer('client_notifications_enhanced_nonce', 'nonce');
        
        $client_id = get_current_user_id();
        if (!$client_id) {
            wp_send_json_error('Not logged in');
        }
        
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        
        $notifications = self::get_client_notifications($client_id, array(
            'limit' => $limit,
            'offset' => $offset,
            'include_read' => true
        ));
        
        $unread_count = self::get_client_unread_count($client_id);
        
        // Format notifications for display
        $formatted_notifications = array();
        foreach ($notifications as $notification) {
            $formatted_message = $this->format_client_notification_message($notification);
            
            // Skip specific notification types for clients
            if ($this->should_skip_client_notification($notification, $formatted_message)) {
                continue;
            }
            
            $formatted_notifications[] = array(
                'id' => $notification->id,
                'plugin_name' => $notification->plugin_name,
                'notification_type' => $notification->notification_type,
                'message' => $formatted_message,
                'is_read' => boolval($notification->is_read),
                'time_ago' => $this->format_time_ago($notification->created_at)
            );
        }
        
        wp_send_json_success(array(
            'notifications' => $formatted_notifications,
            'unread_count' => $unread_count
        ));
    }
    
    /**
     * NEW: Check if notification should be skipped for clients
     */
    private function should_skip_client_notification($notification, $message) {
        // Skip nutrition tracker calorie logging notifications
        if ($notification->plugin_name === 'Nutrition Tracker' && 
            strpos($message, 'calories') !== false) {
            return true;
        }
        
        // Skip exercise completion notifications
        if ($notification->plugin_name === 'SunnoFitness Pro' && 
            strpos($message, 'completed exercise') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * NEW: Format client notification message
     */
    private function format_client_notification_message($notification) {
        $message = $notification->message;
        
        // Remove coach-specific text
        $message = preg_replace('/\s*-\s*Coach\s+[^-]+$/', '', $message);
        $message = preg_replace('/\s*-\s*[^-]+$/', '', $message);
        
        return trim($message);
    }
    
    /**
     * NEW: AJAX: Get client daily reminders
     */
    public function ajax_get_client_daily_reminders() {
        check_ajax_referer('client_daily_reminders_nonce', 'nonce');
        
        $client_id = get_current_user_id();
        if (!$client_id) {
            wp_send_json_error('Not logged in');
        }
        
        $reminders = $this->get_client_daily_reminders($client_id);
        
        wp_send_json_success(array(
            'reminders' => $reminders
        ));
    }
    
    /**
     * NEW: Get client daily reminders
     */
    private function get_client_daily_reminders($client_id) {
        $reminders = array();
        
        // Check for workout completion
        $todays_workout_completed = $this->check_todays_workout_completion($client_id);
        if (!$todays_workout_completed) {
            $reminders[] = array(
                'message' => 'Complete your scheduled workout for today',
                'icon' => '🏋️'
            );
        }
        
        // Check for nutrition logging
        $nutrition_logged = $this->check_todays_nutrition_logging($client_id);
        if (!$nutrition_logged) {
            $reminders[] = array(
                'message' => 'Log your nutrition for today',
                'icon' => '📊'
            );
        }
        
        // Check for body composition updates
        $recent_body_comp = $this->check_recent_body_composition($client_id);
        if (!$recent_body_comp) {
            $reminders[] = array(
                'message' => 'Update your body composition measurements',
                'icon' => '⚡'
            );
        }
        
        return $reminders;
    }
    
    /**
     * NEW: Check if client completed today's workout
     */
    private function check_todays_workout_completion($client_id) {
        global $wpdb;
        
        $today = date('Y-m-d');
        $workout_table = $wpdb->prefix . 'sf_workout_tracker';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$workout_table'") === $workout_table) {
            $completed = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $workout_table 
                 WHERE client_id = %d AND DATE(created_at) = %s AND status = 'completed'",
                $client_id, $today
            ));
            
            return $completed > 0;
        }
        
        return false;
    }
    
    /**
     * NEW: Check if client logged nutrition today
     */
    private function check_todays_nutrition_logging($client_id) {
        global $wpdb;
        
        $today = date('Y-m-d');
        $nutrition_table = $wpdb->prefix . 'nutrition_logs';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$nutrition_table'") === $nutrition_table) {
            $logged = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $nutrition_table 
                 WHERE client_id = %d AND DATE(log_date) = %s",
                $client_id, $today
            ));
            
            return $logged > 0;
        }
        
        return false;
    }
    
    /**
     * NEW: Check if client has recent body composition data
     */
    private function check_recent_body_composition($client_id) {
        global $wpdb;
        
        $seven_days_ago = date('Y-m-d', strtotime('-7 days'));
        $body_comp_table = $wpdb->prefix . 'body_composition_data';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$body_comp_table'") === $body_comp_table) {
            $recent = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $body_comp_table 
                 WHERE client_id = %d AND DATE(measurement_date) >= %s",
                $client_id, $seven_days_ago
            ));
            
            return $recent > 0;
        }
        
        return false;
    }
    
    /**
     * NEW: AJAX: Mark client notification as read
     */
    public function ajax_mark_client_notification_read() {
        check_ajax_referer('client_notifications_enhanced_nonce', 'nonce');
        
        $notification_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : 0;
        $client_id = get_current_user_id();
        
        if ($notification_id && $client_id) {
            $result = $this->mark_client_notification_read($notification_id, $client_id);
            wp_send_json_success(array('success' => $result));
        } else {
            wp_send_json_error('Invalid notification ID');
        }
    }
    
    /**
     * NEW: AJAX: Mark all client notifications as read
     */
    public function ajax_mark_all_client_notifications_read() {
        check_ajax_referer('client_notifications_enhanced_nonce', 'nonce');
        
        $client_id = get_current_user_id();
        
        if ($client_id) {
            $result = $this->mark_all_client_notifications_read($client_id);
            wp_send_json_success(array('success' => $result));
        } else {
            wp_send_json_error('Not logged in');
        }
    }
    
    /**
     * NEW: Mark client notification as read
     */
    private function mark_client_notification_read($notification_id, $client_id) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        return $wpdb->update(
            $notifications_table,
            array('is_read' => 1),
            array('id' => $notification_id, 'client_id' => $client_id),
            array('%d'),
            array('%d', '%d')
        );
    }
    
    /**
     * NEW: Mark all client notifications as read
     */
    private function mark_all_client_notifications_read($client_id) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        return $wpdb->update(
            $notifications_table,
            array('is_read' => 1),
            array('client_id' => $client_id),
            array('%d'),
            array('%d')
        );
    }
    
    /**
     * Mark notification as read
     */
    public function mark_notification_read($notification_id, $coach_id) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        return $wpdb->update(
            $notifications_table,
            array('is_read' => 1),
            array('id' => $notification_id, 'coach_id' => $coach_id),
            array('%d'),
            array('%d', '%d')
        );
    }
    
    /**
     * Mark all notifications as read
     */
    public function mark_all_notifications_read($coach_id) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        return $wpdb->update(
            $notifications_table,
            array('is_read' => 1),
            array('coach_id' => $coach_id, 'is_read' => 0),
            array('%d'),
            array('%d', '%d')
        );
    }
    
    /**
     * Clear all notifications
     */
    public function clear_all_notifications($coach_id) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        return $wpdb->delete(
            $notifications_table,
            array('coach_id' => $coach_id),
            array('%d')
        );
    }
    
    /**
     * Delete single notification
     */
    public function delete_notification($notification_id, $coach_id) {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        
        return $wpdb->delete(
            $notifications_table,
            array('id' => $notification_id, 'coach_id' => $coach_id),
            array('%d', '%d')
        );
    }
    
    /**
     * Format time ago
     */
    public function format_time_ago($datetime) {
        $time = strtotime($datetime);
        $diff = time() - $time;
        
        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' min' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } else {
            return date('M j, Y', $time);
        }
    }
    
    /**
     * Get notification icon
     */
    public function get_notification_icon($plugin_name, $type) {
        $icons = array(
            'ESP32 Data Endpoint' => array(
                'body_composition_update' => '⚡',
                'default' => '⚡'
            ),
            'Better Messages' => array(
                'new_message' => '💬',
                'default' => '💬'
            ),
            'SunnoFitness Pro' => array(
                'workout_scheduled' => '📅',
                'workout_cancelled' => '❌',
                'coach_scheduled_workout' => '👨‍💼',
                'default' => '🏋️'
            ),
            'Nutrition Tracker' => array(
                'goal_achieved' => '🎯',
                'default' => '📊'
            ),
            'default' => '🔔'
        );
        
        if (isset($icons[$plugin_name]) && isset($icons[$plugin_name][$type])) {
            return $icons[$plugin_name][$type];
        } elseif (isset($icons[$plugin_name]) && isset($icons[$plugin_name]['default'])) {
            return $icons[$plugin_name]['default'];
        } else {
            return $icons['default'];
        }
    }
    
    /**
     * Check if user is a coach
     */
    public static function is_user_coach($user_id) {
        $user = get_userdata($user_id);
        if (!$user) return false;
        
        // Check user roles
        $coach_roles = array('coach', 'administrator', 'editor', 'author');
        $user_roles = $user->roles;
        
        foreach ($user_roles as $role) {
            if (in_array($role, $coach_roles)) {
                return true;
            }
        }
        
        // Check user meta
        $is_coach = get_user_meta($user_id, 'is_coach', true);
        if ($is_coach) {
            return true;
        }
        
        // Check if user has any clients
        $clients = self::get_coach_clients($user_id);
        if (!empty($clients)) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Add dashboard widget for coaches
     */
    public function add_dashboard_widget() {
        $user_id = get_current_user_id();
        if (self::is_user_coach($user_id)) {
            wp_add_dashboard_widget(
                'central_coach_notifications_widget',
                'Coach Notifications',
                array($this, 'dashboard_widget_content')
            );
        }
    }
    
    /**
     * Dashboard widget content
     */
    public function dashboard_widget_content() {
        $coach_id = get_current_user_id();
        $unread_count = self::get_unread_count($coach_id);
        $recent_notifications = self::get_notifications($coach_id, array('limit' => 5));
        
        echo '<div class="central-notifications-widget">';
        
        if ($unread_count > 0) {
            echo '<div class="notification-alert">';
            echo '<span class="alert-count">' . $unread_count . '</span>';
            echo '<span class="alert-text">unread notification' . ($unread_count > 1 ? 's' : '') . '</span>';
            echo '</div>';
        } else {
            echo '<p>No unread notifications.</p>';
        }
        
        if (!empty($recent_notifications)) {
            echo '<ul class="recent-notifications">';
            foreach ($recent_notifications as $notification) {
                $icon = $this->get_notification_icon($notification->plugin_name, $notification->notification_type);
                $read_class = $notification->is_read ? 'read' : 'unread';
                
                echo '<li class="notification-item ' . $read_class . '">';
                echo '<span class="notification-icon">' . $icon . '</span>';
                echo '<span class="notification-message">' . esc_html($notification->message) . '</span>';
                echo '</li>';
            }
            echo '</ul>';
            
            echo '<div class="widget-actions">';
            echo '<a href="' . esc_url(admin_url('admin.php?page=coach-notifications')) . '" class="button button-primary">View All</a>';
            if ($unread_count > 0) {
                echo '<button class="button mark-all-read" data-coach-id="' . $coach_id . '">Mark All Read</button>';
            }
            echo '</div>';
        }
        
        echo '</div>';
        
        ?>
        <style>
        .central-notifications-widget {
            background: #000000;
            color: #ffffff;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #333333;
        }
        .central-notifications-widget .notification-alert {
            background: #1a1a1a;
            border: 1px solid #444444;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .central-notifications-widget .alert-count {
            background: #ffffff;
            color: #000000;
            padding: 2px 8px;
            border-radius: 10px;
            font-weight: bold;
            margin-right: 8px;
        }
        .central-notifications-widget .recent-notifications {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .central-notifications-widget .notification-item {
            padding: 8px 0;
            border-bottom: 1px solid #333333;
            display: flex;
            align-items: center;
        }
        .central-notifications-widget .notification-item:last-child {
            border-bottom: none;
        }
        .central-notifications-widget .notification-item.unread {
            font-weight: 600;
        }
        .central-notifications-widget .notification-icon {
            margin-right: 8px;
            font-size: 16px;
        }
        .central-notifications-widget .notification-message {
            flex: 1;
            font-size: 13px;
            color: #ffffff;
        }
        .central-notifications-widget .widget-actions {
            margin-top: 15px;
            display: flex;
            gap: 8px;
        }
        .central-notifications-widget .widget-actions .button {
            background: #ffffff;
            color: #000000;
            border: 1px solid #ffffff;
        }
        .central-notifications-widget .widget-actions .button:hover {
            background: #cccccc;
        }
        </style>
        <?php
    }
    
    /**
     * Add notification bell to admin bar
     */
    public function add_admin_bar_notification_bell() {
        if (!is_user_logged_in() || !self::is_user_coach(get_current_user_id())) {
            return;
        }
        
        global $wp_admin_bar;
        $coach_id = get_current_user_id();
        $unread_count = self::get_unread_count($coach_id);
        
        $wp_admin_bar->add_node(array(
            'id' => 'central-notifications',
            'title' => '🔔 ' . ($unread_count > 0 ? '<span class="notification-count">' . $unread_count . '</span>' : ''),
            'href' => 'https://sunnofitness.online/?menu_type=user&menu_slug=notifications&menu_id=14&parent_id=user_14&fed_nonce=821fe2b765',
            'meta' => array(
                'class' => 'central-notifications-bell'
            )
        ));
        
        // Add inline styles
        echo '<style>
        #wpadminbar .central-notifications-bell .notification-count {
            background: #ffffff;
            color: #000000;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 4px;
        }
        #wpadminbar .central-notifications-bell:hover .ab-item {
            background: #2c3338 !important;
        }
        </style>';
    }
    
    /**
     * Notification center shortcode
     */
    public function notification_center_shortcode($atts) {
        // STRICT ROLE CHECK: Only show for coaches
        if (!is_user_logged_in() || !self::is_user_coach(get_current_user_id())) {
            return ''; // Return empty for non-coaches
        }
        
        $coach_id = get_current_user_id();
        
        ob_start();
        ?>
        <div class="central-notifications-center">
            <div class="notifications-header">
                <h2>Coach Notifications</h2>
                <div class="header-actions">
                    <button class="btn-mark-all-read" data-coach-id="<?php echo $coach_id; ?>">
                        Mark All as Read
                    </button>
                    <button class="btn-clear-all" data-coach-id="<?php echo $coach_id; ?>">
                        Clear All
                    </button>
                </div>
            </div>
            
            <div class="notifications-filters">
                <select class="filter-plugin">
                    <option value="">All Plugins</option>
                    <option value="ESP32 Data Endpoint">ESP32 Data</option>
                    <option value="Better Messages">Messages</option>
                    <option value="SunnoFitness Pro">SunnoFitness</option>
                    <option value="Nutrition Tracker">Nutrition</option>
                </select>
                
                <select class="filter-priority">
                    <option value="">All Priorities</option>
                    <option value="urgent">Urgent</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select>
                
                <select class="filter-client">
                    <option value="">All Clients</option>
                    <?php
                    $clients = self::get_coach_clients($coach_id);
                    foreach ($clients as $client) {
                        echo '<option value="' . $client->ID . '">' . esc_html($client->display_name) . '</option>';
                    }
                    ?>
                </select>
                
                <button class="btn-apply-filters">Apply Filters</button>
                <button class="btn-reset-filters">Reset</button>
            </div>
            
            <div class="notifications-stats">
                <div class="stat-card">
                    <span class="stat-number" id="total-notifications">0</span>
                    <span class="stat-label">Total</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number" id="unread-notifications">0</span>
                    <span class="stat-label">Unread</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number" id="urgent-notifications">0</span>
                    <span class="stat-label">Urgent</span>
                </div>
            </div>
            
            <div class="notifications-list" id="notifications-list">
                <div class="loading-notifications">Loading notifications...</div>
            </div>
            
            <div class="notifications-pagination">
                <button class="btn-load-more" id="load-more">Load More</button>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            let currentPage = 1;
            let isLoading = false;
            let hasMore = true;
            
            // Load notifications
            function loadNotifications(resetPage = false) {
                if (isLoading) return;
                
                if (resetPage) {
                    currentPage = 1;
                    hasMore = true;
                    $('#notifications-list').html('<div class="loading-notifications">Loading notifications...</div>');
                }
                
                if (!hasMore) return;
                
                isLoading = true;
                
                const filters = {
                    plugin_name: $('.filter-plugin').val(),
                    priority: $('.filter-priority').val(),
                    client_id: $('.filter-client').val(),
                    limit: 20,
                    offset: (currentPage - 1) * 20
                };
                
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'get_coach_notifications',
                    nonce: '<?php echo wp_create_nonce('central_notifications_nonce'); ?>',
                    ...filters
                }, function(response) {
                    isLoading = false;
                    
                    if (response.success) {
                        displayNotifications(response.data.notifications, resetPage);
                        updateStats(response.data.unread_count, response.data.notifications.length);
                        
                        if (response.data.notifications.length < 20) {
                            hasMore = false;
                            $('.btn-load-more').hide();
                        } else {
                            $('.btn-load-more').show();
                        }
                    } else {
                        $('#notifications-list').html('<div class="error-message">Error loading notifications</div>');
                    }
                }).fail(function() {
                    isLoading = false;
                    $('#notifications-list').html('<div class="error-message">Error loading notifications</div>');
                });
            }
            
            // Display notifications
            function displayNotifications(notifications, resetPage) {
                const container = $('#notifications-list');
                
                if (resetPage) {
                    container.empty();
                }
                
                if (notifications.length === 0 && resetPage) {
                    container.html('<div class="no-notifications">No notifications found.</div>');
                    return;
                }
                
                let html = '';
                notifications.forEach(function(notification) {
                    const readClass = notification.is_read ? 'read' : 'unread';
                    const priorityClass = 'priority-' + notification.priority;
                    
                    html += `
                        <div class="notification-item ${readClass} ${priorityClass}" data-id="${notification.id}">
                            <div class="notification-icon">${notification.icon}</div>
                            <div class="notification-content">
                                <div class="notification-header">
                                    <span class="client-name">${notification.client_name}</span>
                                    </div>
                                <div class="notification-message">${notification.message}</div>
                                <div class="notification-meta">
                                    <span class="plugin-name">${notification.plugin_name}</span>
                                    <span class="notification-type">${notification.type}</span>
                                    <span class="notification-priority ${notification.priority}">${notification.priority}</span>
                                </div>
                            </div>
                            <div class="notification-actions">
                                ${!notification.is_read ? '<button class="btn-mark-read" title="Mark as read">✓</button>' : ''}
                                <button class="btn-delete" title="Delete">×</button>
                            </div>
                        </div>
                    `;
                });
                
                if (resetPage) {
                    container.html(html);
                } else {
                    container.append(html);
                }
                
                // Add event handlers
                $('.btn-mark-read').on('click', function() {
                    const notificationId = $(this).closest('.notification-item').data('id');
                    markNotificationRead(notificationId);
                });
                
                $('.btn-delete').on('click', function() {
                    const notificationId = $(this).closest('.notification-item').data('id');
                    deleteNotification(notificationId);
                });
            }
            
            // Update statistics
            function updateStats(unreadCount, newCount) {
                $('#unread-notifications').text(unreadCount);
                $('#total-notifications').text(parseInt($('#total-notifications').text()) + newCount);
                
                // Update urgent count (you might want to implement this separately)
                const urgentCount = $('.priority-urgent').length;
                $('#urgent-notifications').text(urgentCount);
            }
            
            // Mark notification as read
            function markNotificationRead(notificationId) {
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'mark_notification_read',
                    nonce: '<?php echo wp_create_nonce('central_notifications_nonce'); ?>',
                    notification_id: notificationId
                }, function(response) {
                    if (response.success) {
                        $('.notification-item[data-id="' + notificationId + '"]').removeClass('unread').addClass('read');
                        $('.notification-item[data-id="' + notificationId + '"] .btn-mark-read').remove();
                        updateStats(response.data.unread_count, 0);
                    }
                });
            }
            
            // Delete notification
            function deleteNotification(notificationId) {
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'delete_notification',
                    nonce: '<?php echo wp_create_nonce('central_notifications_nonce'); ?>',
                    notification_id: notificationId
                }, function(response) {
                    if (response.success) {
                        $('.notification-item[data-id="' + notificationId + '"]').remove();
                        updateStats(response.data.unread_count, 0);
                    }
                });
            }
            
            // Mark all as read
            $('.btn-mark-all-read').on('click', function() {
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'mark_all_notifications_read',
                    nonce: '<?php echo wp_create_nonce('central_notifications_nonce'); ?>'
                }, function(response) {
                    if (response.success) {
                        $('.notification-item').removeClass('unread').addClass('read');
                        $('.btn-mark-read').remove();
                        updateStats(0, 0);
                    }
                });
            });
            
            // Clear all notifications
            $('.btn-clear-all').on('click', function() {
                if (confirm('Are you sure you want to clear all notifications? This cannot be undone.')) {
                    $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                        action: 'clear_all_notifications',
                        nonce: '<?php echo wp_create_nonce('central_notifications_nonce'); ?>'
                    }, function(response) {
                        if (response.success) {
                            $('#notifications-list').html('<div class="no-notifications">No notifications found.</div>');
                            updateStats(0, 0);
                        }
                    });
                }
            });
            
            // Apply filters
            $('.btn-apply-filters').on('click', function() {
                loadNotifications(true);
            });
            
            // Reset filters
            $('.btn-reset-filters').on('click', function() {
                $('.notifications-filters select').val('');
                loadNotifications(true);
            });
            
            // Load more
            $('#load-more').on('click', function() {
                currentPage++;
                loadNotifications();
            });
            
            // Initial load
            loadNotifications(true);
        });
        </script>
        
        <style>
        .central-notifications-center {
            max-width: 1000px;
            margin: 0 auto;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            background: #000000;
            color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #333333;
        }
        
        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #333333;
        }
        
        .notifications-header h2 {
            margin: 0;
            color: #ffffff;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .header-actions button {
            padding: 8px 16px;
            border: 1px solid #ffffff;
            background: #000000;
            color: #ffffff;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .header-actions button:hover {
            background: #333333;
        }
        
        .notifications-filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .notifications-filters select {
            padding: 8px 12px;
            border: 1px solid #333333;
            border-radius: 4px;
            background: #000000;
            color: #ffffff;
            min-width: 150px;
        }
        
        .notifications-filters button {
            padding: 8px 16px;
            border: 1px solid #ffffff;
            background: #000000;
            color: #ffffff;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .notifications-filters button:hover {
            background: #333333;
        }
        
        .notifications-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            flex: 1;
            background: #1a1a1a;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #333333;
            text-align: center;
        }
        
        .stat-number {
            display: block;
            font-size: 24px;
            font-weight: bold;
            color: #ffffff;
        }
        
        .stat-label {
            font-size: 14px;
            color: #cccccc;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .notifications-list {
            background: #1a1a1a;
            border-radius: 8px;
            border: 1px solid #333333;
            max-height: 600px;
            overflow-y: auto;
        }
        
        .notification-item {
            display: flex;
            align-items: flex-start;
            padding: 15px;
            border-bottom: 1px solid #333333;
            transition: background-color 0.2s ease;
            gap: 12px;
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .notification-item.unread {
            background: #2a2a2a;
            border-left: 4px solid #ffffff;
        }
        
        .notification-item.read {
            opacity: 0.8;
            background: #1a1a1a;
        }
        
        .notification-item.priority-urgent {
            border-left-color: #ffffff;
        }
        
        .notification-item.priority-high {
            border-left-color: #cccccc;
        }
        
        .notification-item:hover {
            background: #2a2a2a;
        }
        
        .notification-icon {
            font-size: 20px;
            margin-top: 2px;
            flex-shrink: 0;
            width: 24px;
            text-align: center;
        }
        
        .notification-content {
            flex: 1;
            min-width: 0;
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }
        
        .client-name {
            font-weight: 600;
            color: #ffffff;
        }
        
        .notification-message {
            color: #ffffff;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 8px;
        }
        
        .notification-meta {
            display: flex;
            gap: 10px;
            font-size: 12px;
        }
        
        .plugin-name, .notification-type {
            background: #333333;
            padding: 2px 6px;
            border-radius: 3px;
            color: #ffffff;
        }
        
        .notification-priority {
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
        }
        
        .notification-priority.urgent {
            background: #ffffff;
            color: #000000;
        }
        
        .notification-priority.high {
            background: #cccccc;
            color: #000000;
        }
        
        .notification-priority.medium {
            background: #666666;
            color: #ffffff;
        }
        
        .notification-priority.low {
            background: #333333;
            color: #ffffff;
        }
        
        .notification-actions {
            display: flex;
            gap: 5px;
            flex-shrink: 0;
        }
        
        .notification-actions button {
            background: none;
            border: 1px solid #333333;
            border-radius: 3px;
            padding: 4px 8px;
            cursor: pointer;
            font-size: 12px;
            line-height: 1;
            color: #ffffff;
        }
        
        .notification-actions button:hover {
            background: #333333;
        }
        
        .btn-mark-read {
            color: #ffffff !important;
            border-color: #ffffff !important;
        }
        
        .btn-delete {
            color: #ffffff !important;
            border-color: #ffffff !important;
        }
        
        .loading-notifications, .no-notifications, .error-message {
            text-align: center;
            padding: 40px 20px;
            color: #cccccc;
            font-style: italic;
        }
        
        .notifications-pagination {
            text-align: center;
            margin-top: 20px;
        }
        
        .btn-load-more {
            padding: 10px 20px;
            border: 1px solid #ffffff;
            background: #000000;
            color: #ffffff;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .btn-load-more:hover {
            background: #333333;
        }
        
        /* Scrollbar styling */
        .notifications-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .notifications-list::-webkit-scrollbar-track {
            background: #1a1a1a;
            border-radius: 3px;
        }
        
        .notifications-list::-webkit-scrollbar-thumb {
            background: #333333;
            border-radius: 3px;
        }
        
        .notifications-list::-webkit-scrollbar-thumb:hover {
            background: #555555;
        }
        </style>
        <?php
        return ob_get_clean();
    }
    
    /**
     * FIXED: Notification bell shortcode - Now works for both coaches and clients
     */
    public function notification_bell_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '';
        }
        
        $user_id = get_current_user_id();
        
        // For coaches: show coach notifications count
        if (self::is_user_coach($user_id)) {
            $unread_count = self::get_unread_count($user_id);
        } 
        // For clients: show client notifications count
        else {
            $unread_count = self::get_client_unread_count($user_id);
        }
        
        ob_start();
        ?>
        <div class="central-notifications-bell-shortcode">
            <a href="https://sunnofitness.online/?menu_type=user&menu_slug=notifications&menu_id=14&parent_id=user_14&fed_nonce=821fe2b765" class="notification-bell-link">
                <span class="bell-icon">🔔</span>
                <?php if ($unread_count > 0): ?>
                    <span class="notification-count"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
        </div>
        
        <style>
        .central-notifications-bell-shortcode {
            display: inline-block;
        }
        
        .notification-bell-link {
            display: flex;
            align-items: center;
            text-decoration: none;
            padding: 8px 12px;
            background: #000000;
            border: 1px solid #333333;
            border-radius: 4px;
            transition: background-color 0.2s ease;
        }
        
        .notification-bell-link:hover {
            background: #333333;
        }
        
        .bell-icon {
            font-size: 18px;
            margin-right: 8px;
            color: #ffffff;
        }
        
        .notification-count {
            background: #ffffff;
            color: #000000;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: bold;
            min-width: 20px;
            text-align: center;
        }
        </style>
        <?php
        return ob_get_clean();
    }
    
    /**
     * One sentence notifications shortcode
     */
    public function one_sentence_notifications_shortcode($atts) {
        // STRICT ROLE CHECK: Only show for coaches
        if (!is_user_logged_in() || !self::is_user_coach(get_current_user_id())) {
            return ''; // Return empty for non-coaches
        }
        
        $coach_id = get_current_user_id();
        
        // MODIFIED: Fetch a slightly larger number of recent notifications, including both read and unread
        $recent_notifications = self::get_notifications($coach_id, array(
            'limit' => 20, // Fetch more to cover the recent activity
            // REMOVED 'unread_only' => true,
            'include_read' => true // Explicitly request all
        ));
        
        if (empty($recent_notifications)) {
             return '<span class="one-sentence-notifications">No recent notifications</span>';
        }
        
        $messages = array();
        $message_count = 0;
        
        // Loop through and format the top 3-5 distinct messages
        foreach ($recent_notifications as $notification) {
             if ($message_count >= 5) break; // Limit to a max of 5
            
            $messages[] = $this->format_one_sentence_message($notification);
            $message_count++;
        }
        
        // The one-sentence notification will only show the most recent, condensed messages.
        $message = implode('; ', $messages);
        
        return '<span class="one-sentence-notifications">' . esc_html($message) . '</span>';
    }
    
    /**
     * MODIFIED: Format one sentence message (The condensation logic)
     */
    private function format_one_sentence_message($notification) {
        $client_name = $notification->client_name ? explode(' ', $notification->client_name)[0] : 'Client'; // Use first name
        
        $bodyfat_percent = 0;
        $data = maybe_unserialize($notification->data);
        if (isset($data['bodyfat_percent'])) {
            $bodyfat_percent = round(floatval($data['bodyfat_percent']));
        }

        switch ($notification->plugin_name) {
            case 'ESP32 Data Endpoint':
                 if (strpos($notification->message, 'may require attention') !== false) {
                     return esc_html($client_name) . ": body comp " . $bodyfat_percent . "% needs review";
                 }
                 return esc_html($client_name) . ": body comp " . $bodyfat_percent . "% recorded";
            case 'Better Messages':
                 return esc_html($client_name) . ": sent message";
            case 'Nutrition Tracker':
                 return esc_html($client_name) . ": recorded nutrition";
            case 'SunnoFitness Pro':
                 return esc_html($client_name) . ": completed workout";
            default:
                 // Fallback: Use client name and plugin name
                 return esc_html($client_name) . ": " . esc_html($notification->plugin_name) . " activity";
        }
    }
    
    /**
     * Client notifications overview shortcode
     */
    public function client_notifications_overview_shortcode($atts) {
        // STRICT ROLE CHECK: Only show for clients, return empty for coaches
        if (!is_user_logged_in() || self::is_user_coach(get_current_user_id())) {
            return '';
        }
        
        $client_id = get_current_user_id();
        $unread_count = self::get_client_unread_count($client_id);
        $recent_notifications = self::get_client_notifications($client_id, array('limit' => 5));
        
        ob_start();
        ?>
        <div class="client-notifications-overview">
            <h3>My Notifications</h3>
            
            <?php if ($unread_count > 0): ?>
                <div class="client-notification-alert">
                    You have <?php echo $unread_count; ?> unread notification<?php echo $unread_count > 1 ? 's' : ''; ?>
                </div>
            <?php else: ?>
                <p>No unread notifications.</p>
            <?php endif; ?>
            
            <?php if (!empty($recent_notifications)): ?>
                <ul class="client-recent-notifications">
                    <?php foreach ($recent_notifications as $notification): ?>
                        <?php
                        $formatted_message = $this->format_client_notification_message($notification);
                        
                        // Skip specific notification types
                        if ($this->should_skip_client_notification($notification, $formatted_message)) {
                            continue;
                        }
                        ?>
                        <li class="client-notification-item <?php echo $notification->is_read ? 'read' : 'unread'; ?>">
                            <span class="notification-message"><?php echo esc_html($formatted_message); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        
        <style>
        .client-notifications-overview {
            background: #000000;
            color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #333333;
        }
        
        .client-notifications-overview h3 {
            margin-top: 0;
            color: #ffffff;
        }
        
        .client-notification-alert {
            background: #1a1a1a;
            border: 1px solid #444444;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .client-recent-notifications {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .client-notification-item {
            padding: 10px 0;
            border-bottom: 1px solid #333333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .client-notification-item:last-child {
            border-bottom: none;
        }
        
        .client-notification-item.unread {
            font-weight: 600;
        }
        
        .client-notification-item.read {
            opacity: 0.7;
        }
        
        .notification-message {
            flex: 1;
            font-size: 14px;
            color: #ffffff;
        }
        </style>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Client notifications full shortcode
     */
    public function client_notifications_full_shortcode($atts) {
        // STRICT ROLE CHECK: Only show for clients, return empty for coaches
        if (!is_user_logged_in() || self::is_user_coach(get_current_user_id())) {
            return '';
        }
        
        $client_id = get_current_user_id();
        
        ob_start();
        ?>
        <div class="client-notifications-full">
            <div class="client-notifications-header">
                <h2>My Notifications</h2>
                <button class="btn-mark-all-read-client">Mark All as Read</button>
            </div>
            
            <div class="client-notifications-list" id="client-notifications-list">
                <div class="loading-notifications">Loading notifications...</div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            function loadClientNotifications() {
                $('#client-notifications-list').html('<div class="loading-notifications">Loading notifications...</div>');
                
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'get_client_notifications_enhanced',
                    nonce: '<?php echo wp_create_nonce('client_notifications_enhanced_nonce'); ?>',
                    limit: 50
                }, function(response) {
                    if (response.success) {
                        displayClientNotifications(response.data.notifications);
                    } else {
                        $('#client-notifications-list').html('<div class="error-message">Error loading notifications</div>');
                    }
                }).fail(function() {
                    $('#client-notifications-list').html('<div class="error-message">Error loading notifications</div>');
                });
            }
            
            function displayClientNotifications(notifications) {
                const container = $('#client-notifications-list');
                
                if (notifications.length === 0) {
                    container.html('<div class="no-notifications">No notifications yet.</div>');
                    return;
                }
                
                let html = '';
                notifications.forEach(function(notification) {
                    const readClass = notification.is_read ? 'read' : 'unread';
                    
                    html += `
                        <div class="client-notification-item-full ${readClass}" data-id="${notification.id}">
                            <div class="client-notification-content">
                                <div class="client-notification-message">${notification.message}</div>
                                <div class="client-notification-meta">
                                    <span class="client-notification-source">${notification.plugin_name}</span>
                                </div>
                            </div>
                            ${!notification.is_read ? '<button class="btn-mark-read-client" title="Mark as read">✓</button>' : ''}
                        </div>
                    `;
                });
                
                container.html(html);
                
                // Add event handlers
                $('.btn-mark-read-client').on('click', function() {
                    const notificationId = $(this).closest('.client-notification-item-full').data('id');
                    markClientNotificationRead(notificationId);
                });
            }
            
            function markClientNotificationRead(notificationId) {
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'mark_client_notification_read',
                    nonce: '<?php echo wp_create_nonce('client_notifications_enhanced_nonce'); ?>',
                    notification_id: notificationId
                }, function(response) {
                    if (response.success) {
                        $('.client-notification-item-full[data-id="' + notificationId + '"]').removeClass('unread').addClass('read');
                        $('.client-notification-item-full[data-id="' + notificationId + '"] .btn-mark-read-client').remove();
                    }
                });
            }
            
            $('.btn-mark-all-read-client').on('click', function() {
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'mark_all_client_notifications_read',
                    nonce: '<?php echo wp_create_nonce('client_notifications_enhanced_nonce'); ?>'
                }, function(response) {
                    if (response.success) {
                        $('.client-notification-item-full').removeClass('unread').addClass('read');
                        $('.btn-mark-read-client').remove();
                    }
                });
            });
            
            // Initial load
            loadClientNotifications();
        });
        </script>
        
        <style>
        .client-notifications-full {
            max-width: 800px;
            margin: 0 auto;
            background: #000000;
            color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #333333;
        }
        
        .client-notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #333333;
        }
        
        .client-notifications-header h2 {
            margin: 0;
            color: #ffffff;
        }
        
        .btn-mark-all-read-client {
            padding: 8px 16px;
            border: 1px solid #ffffff;
            background: #000000;
            color: #ffffff;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .btn-mark-all-read-client:hover {
            background: #333333;
        }
        
        .client-notifications-list {
            background: #1a1a1a;
            border-radius: 8px;
            border: 1px solid #333333;
            max-height: 600px;
            overflow-y: auto;
        }
        
        .client-notification-item-full {
            display: flex;
            align-items: flex-start;
            padding: 15px;
            border-bottom: 1px solid #333333;
            transition: background-color 0.2s ease;
            gap: 12px;
        }
        
        .client-notification-item-full:last-child {
            border-bottom: none;
        }
        
        .client-notification-item-full.unread {
            background: #2a2a2a;
            border-left: 4px solid #ffffff;
        }
        
        .client-notification-item-full.read {
            opacity: 0.8;
            background: #1a1a1a;
        }
        
        .client-notification-item-full:hover {
            background: #2a2a2a;
        }
        
        .client-notification-content {
            flex: 1;
            min-width: 0;
        }
        
        .client-notification-message {
            color: #ffffff;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 8px;
        }
        
        .client-notification-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #cccccc;
        }
        
        .btn-mark-read-client {
            background: none;
            border: 1px solid #ffffff;
            color: #ffffff;
            border-radius: 3px;
            padding: 4px 8px;
            cursor: pointer;
            font-size: 12px;
            line-height: 1;
            flex-shrink: 0;
        }
        
        .btn-mark-read-client:hover {
            background: #ffffff;
            color: #000000;
        }
        
        .loading-notifications, .no-notifications, .error-message {
            text-align: center;
            padding: 40px 20px;
            color: #cccccc;
            font-style: italic;
        }
        </style>
        <?php
        return ob_get_clean();
    }
    
    /**
     * MODIFIED: Enhanced Client Notifications Shortcode - Shows client-specific notifications with reminders mixed in
     */
    public function enhanced_client_notifications_shortcode($atts) {
        // STRICT ROLE CHECK: Only show for clients, return empty for coaches
        if (!is_user_logged_in() || self::is_user_coach(get_current_user_id())) {
            return '';
        }
        
        $client_id = get_current_user_id();
        
        $atts = shortcode_atts(array(
            'limit' => 10,
            'show_reminders' => 'true'
        ), $atts);
        
        ob_start();
        ?>
        <div class="client-notifications-enhanced">
            <div class="client-notifications-header">
                <h3>My Notifications</h3>
            </div>
            
            <div class="client-notifications-list-enhanced" id="client-notifications-list-enhanced">
                <div class="client-loading-notifications">Loading your notifications...</div>
            </div>
        </div>

        <style>
        .client-notifications-enhanced {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            max-width: 800px;
            margin: 0 auto;
            background: #000000;
            color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #333333;
        }

        .client-notifications-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #333333;
        }

        .client-notifications-header h3 {
            margin: 0;
            color: #ffffff;
            font-size: 20px;
        }

        .client-notifications-list-enhanced {
            border: 1px solid #333333;
            border-radius: 8px;
            background: #1a1a1a;
            max-height: 500px;
            overflow-y: auto;
        }

        .client-notification-item-enhanced {
            display: flex;
            align-items: flex-start;
            padding: 15px;
            border-bottom: 1px solid #333333;
            background: #000000;
            transition: background-color 0.2s ease;
            gap: 12px;
        }

        .client-notification-item-enhanced:last-child {
            border-bottom: none;
        }

        .client-notification-item-enhanced.unread {
            background: #2a2a2a;
            border-left: 4px solid #ffffff;
        }

        .client-notification-item-enhanced.read {
            opacity: 0.8;
            background: #1a1a1a;
        }

        .client-notification-item-enhanced.reminder {
            background: #000000;
            border-left: 4px solid #ffffff;
        }

        .client-notification-item-enhanced:hover {
            background: #2a2a2a;
        }

        .client-notification-icon {
            font-size: 18px;
            margin-top: 2px;
            flex-shrink: 0;
            width: 24px;
            text-align: center;
            color: #ffffff;
        }

        .client-notification-content {
            flex: 1;
            min-width: 0;
        }

        .client-notification-message {
            color: #ffffff;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 4px;
        }

        .client-notification-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #cccccc;
        }

        .client-notification-time {
            font-style: italic;
        }

        .client-notification-type {
            background: #333333;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 11px;
            color: #ffffff;
        }

        .no-notifications {
            text-align: center;
            padding: 40px 20px;
            color: #cccccc;
            font-style: italic;
        }

        /* Scrollbar styling */
        .client-notifications-list-enhanced::-webkit-scrollbar {
            width: 6px;
        }

        .client-notifications-list-enhanced::-webkit-scrollbar-track {
            background: #1a1a1a;
            border-radius: 3px;
        }

        .client-notifications-list-enhanced::-webkit-scrollbar-thumb {
            background: #333333;
            border-radius: 3px;
        }

        .client-notifications-list-enhanced::-webkit-scrollbar-thumb:hover {
            background: #555555;
        }
        </style>

        <script>
        jQuery(document).ready(function($) {
            let currentPage = 1;
            const limit = <?php echo intval($atts['limit']); ?>;

            // Load client notifications
            function loadClientNotificationsEnhanced() {
                $('#client-notifications-list-enhanced').html('<div class="client-loading-notifications">Loading your notifications...</div>');
                
                // Load both notifications and reminders
                $.when(
                    // Load regular notifications
                    $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                        action: 'get_client_notifications_enhanced',
                        limit: limit,
                        offset: (currentPage - 1) * limit,
                        nonce: '<?php echo wp_create_nonce('client_notifications_enhanced_nonce'); ?>'
                    }),
                    // Load daily reminders
                    $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                        action: 'get_client_daily_reminders',
                        nonce: '<?php echo wp_create_nonce('client_daily_reminders_nonce'); ?>'
                    })
                ).then(function(notificationsResponse, remindersResponse) {
                    const notifications = notificationsResponse[0].success ? notificationsResponse[0].data.notifications : [];
                    const reminders = remindersResponse[0].success ? remindersResponse[0].data.reminders : [];
                    
                    // Mix reminders with regular notifications
                    const allItems = mixRemindersWithNotifications(notifications, reminders);
                    displayAllItems(allItems);
                }).fail(function() {
                    $('#client-notifications-list-enhanced').html('<div class="no-notifications">Error loading notifications</div>');
                });
            }

            // Mix reminders with notifications (reminders first, then notifications)
            function mixRemindersWithNotifications(notifications, reminders) {
                // Convert reminders to notification format
                const reminderItems = reminders.map(function(reminder, index) {
                    return {
                        id: 'reminder-' + index,
                        plugin_name: 'Daily Reminder',
                        notification_type: 'reminder',
                        message: reminder.message,
                        is_read: false,
                        time_ago: 'Today',
                        icon: reminder.icon,
                        is_reminder: true
                    };
                });

                // Combine both arrays (reminders first)
                return [...reminderItems, ...notifications];
            }

            // Display all items mixed together
            function displayAllItems(allItems) {
                const container = $('#client-notifications-list-enhanced');
                
                if (allItems.length === 0) {
                    container.html('<div class="no-notifications">No notifications yet.</div>');
                    return;
                }

                let html = '';
                allItems.forEach(function(item) {
                    const readClass = item.is_read ? 'read' : 'unread';
                    const reminderClass = item.is_reminder ? 'reminder' : '';
                    const icon = item.is_reminder ? item.icon : getNotificationIcon(item.plugin_name, item.notification_type);
                    const type = item.is_reminder ? 'Reminder' : item.plugin_name;
                    
                    html += `
                        <div class="client-notification-item-enhanced ${readClass} ${reminderClass}">
                            <div class="client-notification-icon">${icon}</div>
                            <div class="client-notification-content">
                                <div class="client-notification-message">${item.message}</div>
                                <div class="client-notification-meta">
                                    <span class="client-notification-time">${item.time_ago}</span>
                                    <span class="client-notification-type">${type}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });

                container.html(html);
            }

            // Get notification icon
            function getNotificationIcon(pluginName, type) {
                const icons = {
                    'ESP32 Data Endpoint': { 
                        'body_composition_update': '⚡',
                        'default': '⚡'
                    },
                    'Better Messages': { 
                        'new_message': '💬',
                        'default': '💬'
                    },
                    'SunnoFitness Pro': { 
                        'workout_scheduled': '📅',
                        'workout_cancelled': '❌',
                        'coach_scheduled_workout': '👨‍💼',
                        'default': '🏋️'
                    },
                    'Nutrition Tracker': { 
                        'goal_achieved': '🎯', 
                        'default': '📊' 
                    },
                    'default': '🔔'
                };
                
                if (icons[pluginName] && icons[pluginName][type]) {
                    return icons[pluginName][type];
                }
                if (icons[pluginName] && icons[pluginName]['default']) {
                    return icons[pluginName]['default'];
                }
                return icons['default'];
            }

            // Initial load
            loadClientNotificationsEnhanced();
        });
        </script>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Cleanup old notifications
     */
    public function cleanup_old_notifications() {
        global $wpdb;
        
        $notifications_table = $wpdb->prefix . 'coach_notifications';
        $thirty_days_ago = date('Y-m-d H:i:s', strtotime('-30 days'));
        
        $result = $wpdb->query($wpdb->prepare(
            "DELETE FROM $notifications_table WHERE created_at < %s",
            $thirty_days_ago
        ));
        
        error_log("Central Coach Notifications: Cleaned up " . $result . " old notifications");
        
        return $result;
    }
}

// Initialize the plugin
CentralCoachNotifications::get_instance();

// Helper functions for other plugins to use
if (!function_exists('add_central_coach_notification')) {
    function add_central_coach_notification($client_id, $plugin_name, $notification_type, $title, $message, $data = array(), $priority = 'medium') {
        return CentralCoachNotifications::add_notification($client_id, $plugin_name, $notification_type, $title, $message, $data, $priority);
    }
}

// NEW: Helper function for client-only notifications
if (!function_exists('add_central_client_notification')) {
    function add_central_client_notification($client_id, $plugin_name, $notification_type, $title, $message, $data = array(), $priority = 'medium') {
        return CentralCoachNotifications::add_client_notification($client_id, $plugin_name, $notification_type, $title, $message, $data, $priority);
    }
}