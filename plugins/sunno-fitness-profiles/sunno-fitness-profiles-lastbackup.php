<?php
/**
 * Plugin Name: Sunno Fitness Profiles
 * Plugin URI: https://yourwebsite.com
 * Description: Coach and Client profile management with AJAX saving and profile pictures + Coach client management + Metabolic Profile
 * Version: 1.2.0
 * Author: Your Name
 * License: GPL v2 or later
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SUNNO_FITNESS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SUNNO_FITNESS_PLUGIN_PATH', plugin_dir_path(__FILE__));

class SunnoFitnessProfiles {
    
    /** DB table for coach-client relationships */
    private $coach_table;
    
    public function __construct() {
        global $wpdb;
        $this->coach_table = $wpdb->prefix . 'coach_client_relationships';
        
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
    }
    
    public function activate() {
        $this->create_coach_client_table();
    }
    
    private function create_coach_client_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->coach_table} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            coach_id mediumint(9) NOT NULL,
            client_id mediumint(9) NOT NULL,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY coach_client (coach_id, client_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function init() {
        // Register shortcodes
        add_shortcode('coach_profile_form', array($this, 'coach_profile_form_shortcode'));
        add_shortcode('client_profile_form', array($this, 'client_profile_form_shortcode'));
        add_shortcode('coach_client_management', array($this, 'coach_client_management_shortcode'));
        
        // Register AJAX handlers
        add_action('wp_ajax_save_coach_profile', array($this, 'save_coach_profile_data'));
        add_action('wp_ajax_save_client_profile', array($this, 'save_client_profile_data'));
        add_action('wp_ajax_save_profile_picture', array($this, 'save_profile_picture_data'));
        add_action('wp_ajax_remove_profile_picture', array($this, 'remove_profile_picture_data'));
        add_action('wp_ajax_cfm_register_client', array($this, 'ajax_cfm_register_client'));
        add_action('wp_ajax_cfm_remove_client', array($this, 'ajax_cfm_remove_client'));
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    // =================================================================
    // COACH CLIENT MANAGEMENT SHORTCODE (COMBINED VIEW)
    // =================================================================
    public function coach_client_management_shortcode() {
        if (!is_user_logged_in()) {
            return '<p>Please log in to access coach features.</p>';
        }
        
        $uid = get_current_user_id();
        if (!$this->is_user_coach($uid)) {
            return '<p>Coach features are only available for Coach role users. Please contact an administrator to get coach privileges.</p>';
        }

        ob_start();
        ?>
        <div id="cfm-panel" class="cfm-context">
            <h2>Client Management</h2>
            
            <!-- Register New Client Section -->
            <div class="cfm-registration-form profile-section">
                <h3>Register New Client</h3>
                <form id="cfm-register-client-form">
                    <?php wp_nonce_field('cfm_register_client_nonce', 'cfm_client_nonce'); ?>
                    <div class="form-group">
                        <label for="cfm_client_email">Client Email Address:</label>
                        <input type="email" id="cfm_client_email" name="client_email" required placeholder="Enter client's registered email">
                    </div>
                    <button type="submit" class="save-profile-btn">Register Client</button>
                </form>
                <div id="cfm-registration-message" class="profile-status-message"></div>
            </div>
            
            <!-- My Clients List -->
            <div class="cfm-client-list profile-section">
                <h3>My Clients</h3>
                <div id="cfm-client-list-container"><?php echo $this->get_coach_clients_list($uid); ?></div>
            </div>
            
            <!-- Client Profiles Section -->
            <div class="client-profiles-section profile-section">
                <h3>Client Profiles</h3>
                <div id="client-profiles-container">
                    <?php echo $this->get_client_profiles_list($uid); ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    // =================================================================
    // CLIENT PROFILES DISPLAY (NON-EDITABLE)
    // =================================================================
    private function get_client_profiles_list($coach_id) {
        global $wpdb;
        $clients = $wpdb->get_results($wpdb->prepare(
            "SELECT u.ID, u.user_email, u.display_name 
             FROM {$this->coach_table} r 
             LEFT JOIN {$wpdb->users} u ON r.client_id = u.ID 
             WHERE r.coach_id = %d AND r.status = 'active' 
             ORDER BY u.display_name ASC", 
            $coach_id
        ));
        
        if (!$clients) {
            return '<p>No clients registered yet. Register clients above to view their profiles.</p>';
        }
        
        $output = '<div class="client-profiles-grid">';
        
        foreach ($clients as $client) {
            $output .= $this->get_client_profile_display($client->ID, $coach_id);
        }
        
        $output .= '</div>';
        return $output;
    }
    
    private function get_client_profile_display($client_id, $coach_id) {
        $user = get_userdata($client_id);
        if (!$user) return '';
        
        // Personal Info
        $name = $user->display_name;
        $email = $user->user_email;
        $phone = get_user_meta($client_id, 'client_phone_number', true);

        // Fitness Vitals
        $weight = get_user_meta($client_id, 'client_weight', true);
        $height = get_user_meta($client_id, 'client_height', true);
        $activity = get_user_meta($client_id, 'client_activity_level', true);
        $goal = get_user_meta($client_id, 'client_fitness_goal', true);
        $health_note = get_user_meta($client_id, 'client_health_note', true);
        
        // Metabolic Profile
        $birthday = get_user_meta($client_id, 'client_birthday', true);
        $age = get_user_meta($client_id, 'client_age', true);
        $gender = get_user_meta($client_id, 'client_gender', true);
        $sex = get_user_meta($client_id, 'client_sex', true);
        
        // Get profile picture
        $profile_picture = get_user_meta($client_id, 'profile_pictu', true);
        if (is_numeric($profile_picture)) {
            $profile_picture = wp_get_attachment_url($profile_picture);
        }
        $display_name = $user->display_name;

        // Calculate BMR/TDEE for display
        $bmr = $tdee = $calories = null;
        if ($weight && $height && $age && $sex) {
            if ($sex === 'male') { 
                $bmr = 88.36 + (13.4 * $weight) + (4.8 * $height) - (5.7 * $age); 
            } else { 
                $bmr = 447.6 + (9.2 * $weight) + (3.1 * $height) - (4.3 * $age); 
            }
            $factors = ['sedentary' => 1.2, 'light' => 1.375, 'moderate' => 1.55, 'active' => 1.725, 'very' => 1.9];
            $factor = $factors[$activity] ?? 1.2;
            $tdee = $bmr * $factor;
            if ($goal === 'lose') { 
                $calories = $tdee - 500; 
            } elseif($goal === 'gain') { 
                $calories = $tdee + 500; 
            } else { 
                $calories = $tdee; 
            }
        }

        ob_start();
        ?>
        <div class="client-profile-card">
            <!-- Profile Header with Picture -->
            <div class="client-profile-header">
                <div class="client-profile-picture">
                    <?php if (!empty($profile_picture)): ?>
                        <img src="<?php echo esc_url($profile_picture); ?>" alt="Profile" class="profile-img">
                    <?php else: ?>
                        <div class="profile-placeholder">
                            <?php echo substr($display_name, 0, 1); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="client-profile-info">
                    <h4><?php echo esc_html($name); ?></h4>
                    <p class="client-email"><?php echo esc_html($email); ?></p>
                    <?php if (!empty($phone)): ?>
                        <p class="client-phone"><?php echo esc_html($phone); ?></p>
                    <?php endif; ?>
                    <button type="button" class="remove-client-btn" data-client-id="<?php echo esc_attr($client_id); ?>" data-coach-id="<?php echo esc_attr($coach_id); ?>">
                        Remove as Client
                    </button>
                </div>
            </div>
            
            <!-- Personal Information -->
            <div class="client-personal-info">
                <h5>Personal Information</h5>
                <div class="personal-info-grid">
                    <?php if (!empty($birthday)): ?>
                        <div class="info-item">
                            <label>Birthday:</label>
                            <span><?php echo esc_html($birthday); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($age)): ?>
                        <div class="info-item">
                            <label>Age:</label>
                            <span><?php echo esc_html($age); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($gender)): ?>
                        <div class="info-item">
                            <label>Gender:</label>
                            <span><?php echo esc_html($gender); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Fitness Vitals -->
            <div class="client-fitness-vitals">
                <h5>Fitness Vitals</h5>
                <div class="vitals-grid">
                    <?php if (!empty($weight)): ?>
                        <div class="vital-item">
                            <label>Weight:</label>
                            <span><?php echo esc_html($weight); ?> kg</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($height)): ?>
                        <div class="vital-item">
                            <label>Height:</label>
                            <span><?php echo esc_html($height); ?> cm</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($activity)): ?>
                        <div class="vital-item">
                            <label>Activity Level:</label>
                            <span><?php echo esc_html(ucfirst($activity)); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($goal)): ?>
                        <div class="vital-item">
                            <label>Fitness Goal:</label>
                            <span><?php echo esc_html(ucfirst($goal)); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($health_note)): ?>
                    <div class="health-notes">
                        <label>Health Considerations:</label>
                        <p><?php echo esc_html($health_note); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Metabolic Profile -->
            <?php if ($bmr && $tdee && $calories): ?>
            <div class="client-metabolic-profile">
                <h5>Metabolic Profile</h5>
                <div class="metabolic-grid">
                    <div class="metabolic-item">
                        <label>BMR:</label>
                        <span><?php echo number_format($bmr, 0); ?> kcal/day</span>
                    </div>
                    <div class="metabolic-item">
                        <label>TDEE:</label>
                        <span><?php echo number_format($tdee, 0); ?> kcal/day</span>
                    </div>
                    <div class="metabolic-item">
                        <label>Suggested Calories:</label>
                        <span><?php echo number_format($calories, 0); ?> kcal/day</span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    // =================================================================
    // COACH PROFILE FORM
    // =================================================================
    public function coach_profile_form_shortcode() {
        if (!is_user_logged_in()) {
            return '<p>You must be logged in to view this profile.</p>';
        }
        
        $user_id = get_current_user_id();
        $user = get_userdata($user_id);
        
        // Fetch data
        $name = $user->display_name;
        $email = $user->user_email;
        $phone = get_user_meta($user_id, 'coach_phone_number', true);
        $certifications = get_user_meta($user_id, 'coach_certifications', true);
        $experience = get_user_meta($user_id, 'coach_years_experience', true);
        $specialization = get_user_meta($user_id, 'coach_specialization', true);
        $philosophy = get_user_meta($user_id, 'coach_philosophy', true);
        
        // Metabolic Profile Fields
        $birthday = get_user_meta($user_id, 'coach_birthday', true);
        $age = get_user_meta($user_id, 'coach_age', true);
        $gender = get_user_meta($user_id, 'coach_gender', true);
        $height = get_user_meta($user_id, 'coach_height', true);
        $weight = get_user_meta($user_id, 'coach_weight', true);
        $sex = get_user_meta($user_id, 'coach_sex', true);
        $activity_level = get_user_meta($user_id, 'coach_activity_level', true);
        $fitness_goal = get_user_meta($user_id, 'coach_fitness_goal', true);
        
        // Get profile picture
        $profile_picture = get_user_meta($user_id, 'profile_pictu', true);
        if (is_numeric($profile_picture)) {
            $profile_picture = wp_get_attachment_url($profile_picture);
        }
        $display_name = $user->display_name;

        ob_start();
        ?>
        <form id="coach-profile-update-form" class="profile-form" method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('update_coach_profile', 'coach_profile_nonce_field'); ?>
            
            <!-- Personal Information Section with Profile Picture -->
            <div class="profile-section personal-info-section">
                <h3>Personal Information:</h3>
                <div class="personal-info-container">
                    <!-- Profile Picture Column -->
                    <div class="profile-picture-column">
                        <div class="profile-picture-wrapper">
                            <div class="profile-img-container" id="coachProfileImgContainer">
                                <?php if (!empty($profile_picture)): ?>
                                    <img src="<?php echo esc_url($profile_picture); ?>" alt="Profile" class="profile-img" id="coachProfileImg" onerror="this.style.display='none'; document.getElementById('coachProfilePlaceholder').style.display='flex';">
                                    <div class="profile-placeholder" id="coachProfilePlaceholder" style="display: none;">
                                        <?php echo substr($display_name, 0, 1); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="profile-placeholder" id="coachProfilePlaceholder">
                                        <?php echo substr($display_name, 0, 1); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Action Icons -->
                                <div class="profile-action-overlay">
                                    <input type="file" id="coach_profile_picture" name="coach_profile_picture" accept="image/*" style="display: none;">
                                    <button type="button" class="edit-picture-btn" onclick="document.getElementById('coach_profile_picture').click()" title="Change Picture">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                    </button>
                                    <?php if (!empty($profile_picture)): ?>
                                        <button type="button" class="remove-picture-btn" data-user-type="coach" title="Remove Picture">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path>
                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            </svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div id="coach-picture-message" class="picture-status-message"></div>
                        </div>
                    </div>
                    
                    <!-- Personal Info Fields Column -->
                    <div class="personal-info-fields">
                        <div class="info-grid">
                            <!-- First Row - Main Info -->
                            <div class="form-row main-info-row">
                                <div class="form-group">
                                    <label>Name:</label>
                                    <input type="text" id="coach_name" name="coach_name" value="<?php echo esc_attr($name); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Email:</label>
                                    <input type="email" id="coach_email" name="coach_email" value="<?php echo esc_attr($email); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Phone No.:</label>
                                    <input type="tel" id="coach_phone" name="coach_phone" value="<?php echo esc_attr($phone); ?>">
                                </div>
                            </div>
                            
                            <!-- Second Row - Metabolic Profile Info -->
                            <div class="form-row metabolic-info-row">
                                <div class="form-group compact-group">
                                    <label>Birthday:</label>
                                    <input type="date" name="coach_birthday" value="<?php echo esc_attr($birthday); ?>" class="compact-input">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Age:</label>
                                    <select name="coach_age" class="compact-input">
                                        <option value="">Select Age</option>
                                        <?php for ($i = 18; $i <= 80; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php selected($age, $i); ?>><?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group compact-group">
                                    <label>Gender:</label>
                                    <select name="coach_gender" class="compact-input">
                                        <option value="">Select Gender</option>
                                        <option value="Male" <?php selected($gender, 'Male'); ?>>Male</option>
                                        <option value="Female" <?php selected($gender, 'Female'); ?>>Female</option>
                                        <option value="Other" <?php selected($gender, 'Other'); ?>>Other</option>
                                        <option value="Prefer not to say" <?php selected($gender, 'Prefer not to say'); ?>>Prefer not to say</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Third Row - Additional Metabolic Info -->
                            <div class="form-row additional-metabolic-row">
                                <div class="form-group compact-group">
                                    <label>Height (cm):</label>
                                    <input type="number" name="coach_height" value="<?php echo esc_attr($height); ?>" class="compact-input" placeholder="Height">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Weight (kg):</label>
                                    <input type="number" step="0.1" name="coach_weight" value="<?php echo esc_attr($weight); ?>" class="compact-input" placeholder="Weight">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Sex:</label>
                                    <select name="coach_sex" class="compact-input">
                                        <option value="">Select Sex</option>
                                        <option value="male" <?php selected($sex, 'male'); ?>>Male</option>
                                        <option value="female" <?php selected($sex, 'female'); ?>>Female</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Fourth Row - Activity and Goals -->
                            <div class="form-row activity-goal-row">
                                <div class="form-group activity-level-mobile">
                                    <label>Activity Level:</label>
                                    <select name="coach_activity_level" class="compact-input">
                                        <option value="">Select Activity Level</option>
                                        <option value="sedentary" <?php selected($activity_level, 'sedentary'); ?>>Sedentary</option>
                                        <option value="light" <?php selected($activity_level, 'light'); ?>>Light</option>
                                        <option value="moderate" <?php selected($activity_level, 'moderate'); ?>>Moderate</option>
                                        <option value="active" <?php selected($activity_level, 'active'); ?>>Active</option>
                                        <option value="very" <?php selected($activity_level, 'very'); ?>>Very Active</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Fitness Goal:</label>
                                    <select name="coach_fitness_goal" class="compact-input">
                                        <option value="">Select Goal</option>
                                        <option value="maintain" <?php selected($fitness_goal, 'maintain'); ?>>Maintain</option>
                                        <option value="lose" <?php selected($fitness_goal, 'lose'); ?>>Lose Weight</option>
                                        <option value="gain" <?php selected($fitness_goal, 'gain'); ?>>Gain Muscle</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Professional Details Section -->
            <div class="profile-section professional-details-section">
                <h3>Professional Details:</h3>
                <div class="details-flex">
                    <div class="details-left">
                        <div class="detail-row">
                            <label>Certifications:</label>
                            <input type="text" id="coach_cert" name="coach_cert" value="<?php echo esc_attr($certifications); ?>">
                        </div>
                        <div class="detail-row">
                            <label>Years of Experience:</label>
                            <input type="text" id="coach_experience" name="coach_experience" value="<?php echo esc_attr($experience); ?>">
                        </div>
                        <div class="detail-row">
                            <label>Specialization:</label>
                            <input type="text" id="coach_specialization" name="coach_specialization" value="<?php echo esc_attr($specialization); ?>">
                        </div>
                    </div>
                    
                    <div class="details-right">
                        <label for="coach_philosophy">Fitness Philosophy:</label>
                        <textarea id="coach_philosophy" name="coach_philosophy"><?php echo esc_textarea($philosophy); ?></textarea>
                    </div>
                </div>
            </div>
            
            <div class="save-button-container">
                <button type="submit" class="save-profile-btn">Save Profile</button>
            </div>
        </form>
        <div id="coach-profile-message" class="profile-status-message"></div>
        <?php
        return ob_get_clean();
    }
    
    // =================================================================
    // CLIENT PROFILE FORM
    // =================================================================
    public function client_profile_form_shortcode() {
        if (!is_user_logged_in()) {
            return '<p>You must be logged in to view this profile.</p>';
        }
        
        $user_id = get_current_user_id();
        $user = get_userdata($user_id);
        
        // Personal Info
        $name = $user->display_name;
        $email = $user->user_email;
        $phone = get_user_meta($user_id, 'client_phone_number', true);

        // Fitness Vitals
        $weight = get_user_meta($user_id, 'client_weight', true);
        $height = get_user_meta($user_id, 'client_height', true);
        $activity = get_user_meta($user_id, 'client_activity_level', true);
        $goal = get_user_meta($user_id, 'client_fitness_goal', true);
        $health_note = get_user_meta($user_id, 'client_health_note', true );
        
        // Metabolic Profile Fields
        $birthday = get_user_meta($user_id, 'client_birthday', true);
        $age = get_user_meta($user_id, 'client_age', true);
        $gender = get_user_meta($user_id, 'client_gender', true);
        $sex = get_user_meta($user_id, 'client_sex', true);
        
        // Get profile picture
        $profile_picture = get_user_meta($user_id, 'profile_pictu', true);
        if (is_numeric($profile_picture)) {
            $profile_picture = wp_get_attachment_url($profile_picture);
        }
        $display_name = $user->display_name;

        ob_start();
        ?>
        <form id="client-profile-update-form" class="profile-form" method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('update_client_profile', 'client_profile_nonce_field'); ?>
            
            <!-- Personal Information Section with Profile Picture -->
            <div class="profile-section personal-info-section">
                <h3>Personal Information:</h3>
                <div class="personal-info-container">
                    <!-- Profile Picture Column -->
                    <div class="profile-picture-column">
                        <div class="profile-picture-wrapper">
                            <div class="profile-img-container" id="clientProfileImgContainer">
                                <?php if (!empty($profile_picture)): ?>
                                    <img src="<?php echo esc_url($profile_picture); ?>" alt="Profile" class="profile-img" id="clientProfileImg" onerror="this.style.display='none'; document.getElementById('clientProfilePlaceholder').style.display='flex';">
                                    <div class="profile-placeholder" id="clientProfilePlaceholder" style="display: none;">
                                        <?php echo substr($display_name, 0, 1); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="profile-placeholder" id="clientProfilePlaceholder">
                                        <?php echo substr($display_name, 0, 1); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Action Icons -->
                                <div class="profile-action-overlay">
                                    <input type="file" id="client_profile_picture" name="client_profile_picture" accept="image/*" style="display: none;">
                                    <button type="button" class="edit-picture-btn" onclick="document.getElementById('client_profile_picture').click()" title="Change Picture">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                    </button>
                                    <?php if (!empty($profile_picture)): ?>
                                        <button type="button" class="remove-picture-btn" data-user-type="client" title="Remove Picture">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path>
                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            </svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div id="client-picture-message" class="picture-status-message"></div>
                        </div>
                    </div>
                    
                    <!-- Personal Info Fields Column -->
                    <div class="personal-info-fields">
                        <div class="info-grid">
                            <!-- First Row - Main Info -->
                            <div class="form-row main-info-row">
                                <div class="form-group">
                                    <label>Name:</label>
                                    <input type="text" id="client_name" name="client_name" value="<?php echo esc_attr($name); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Email:</label>
                                    <input type="email" id="client_email" name="client_email" value="<?php echo esc_attr($email); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Phone No.:</label>
                                    <input type="tel" id="client_phone" name="client_phone" value="<?php echo esc_attr($phone); ?>">
                                </div>
                            </div>
                            
                            <!-- Second Row - Metabolic Profile Info -->
                            <div class="form-row metabolic-info-row">
                                <div class="form-group compact-group">
                                    <label>Birthday:</label>
                                    <input type="date" name="client_birthday" value="<?php echo esc_attr($birthday); ?>" class="compact-input">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Age:</label>
                                    <select name="client_age" class="compact-input">
                                        <option value="">Select Age</option>
                                        <?php for ($i = 18; $i <= 80; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php selected($age, $i); ?>><?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group compact-group">
                                    <label>Gender:</label>
                                    <select name="client_gender" class="compact-input">
                                        <option value="">Select Gender</option>
                                        <option value="Male" <?php selected($gender, 'Male'); ?>>Male</option>
                                        <option value="Female" <?php selected($gender, 'Female'); ?>>Female</option>
                                        <option value="Other" <?php selected($gender, 'Other'); ?>>Other</option>
                                        <option value="Prefer not to say" <?php selected($gender, 'Prefer not to say'); ?>>Prefer not to say</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Third Row - Additional Metabolic Info -->
                            <div class="form-row additional-metabolic-row">
                                <div class="form-group compact-group">
                                    <label>Height (cm):</label>
                                    <input type="number" name="client_height" value="<?php echo esc_attr($height); ?>" class="compact-input" placeholder="Height">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Weight (kg):</label>
                                    <input type="number" step="0.1" name="client_weight" value="<?php echo esc_attr($weight); ?>" class="compact-input" placeholder="Weight">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Sex:</label>
                                    <select name="client_sex" class="compact-input">
                                        <option value="">Select Sex</option>
                                        <option value="male" <?php selected($sex, 'male'); ?>>Male</option>
                                        <option value="female" <?php selected($sex, 'female'); ?>>Female</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Fourth Row - Activity and Goals -->
                            <div class="form-row activity-goal-row">
                                <div class="form-group activity-level-mobile">
                                    <label>Activity Level:</label>
                                    <select name="client_activity_level" class="compact-input">
                                        <option value="">Select Activity Level</option>
                                        <option value="sedentary" <?php selected($activity, 'sedentary'); ?>>Sedentary</option>
                                        <option value="light" <?php selected($activity, 'light'); ?>>Light</option>
                                        <option value="moderate" <?php selected($activity, 'moderate'); ?>>Moderate</option>
                                        <option value="active" <?php selected($activity, 'active'); ?>>Active</option>
                                        <option value="very" <?php selected($activity, 'very'); ?>>Very Active</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Fitness Goal:</label>
                                    <select name="client_fitness_goal" class="compact-input">
                                        <option value="">Select Goal</option>
                                        <option value="maintain" <?php selected($goal, 'maintain'); ?>>Maintain</option>
                                        <option value="lose" <?php selected($goal, 'lose'); ?>>Lose Weight</option>
                                        <option value="gain" <?php selected($goal, 'gain'); ?>>Gain Muscle</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fitness Vitals Section -->
            <div class="profile-section fitness-vitals-section">
                <h3>Fitness Vitals:</h3>
                <div class="details-flex">
                    <div class="vitals-left">
                        <div class="vital-row">
                            <label>Weight:</label>
                            <input type="text" id="client_weight" name="client_weight" value="<?php echo esc_attr($weight); ?>">
                        </div>
                        <div class="vital-row">
                            <label>Height:</label>
                            <input type="text" id="client_height" name="client_height" value="<?php echo esc_attr($height); ?>">
                        </div>
                        <div class="vital-row">
                            <label>Activity Level:</label>
                            <input type="text" id="client_activity" name="client_activity" value="<?php echo esc_attr($activity); ?>">
                        </div>
                    </div>
                    
                    <div class="vitals-right">
                        <div class="vital-row">
                            <label>Fitness Goal:</label>
                            <input type="text" id="client_goal" name="client_goal" value="<?php echo esc_attr($goal); ?>">
                        </div>
                        <label for="client_health_note">Health Consideration:</label>
                        <textarea id="client_health_note" name="client_health_note"><?php echo esc_textarea($health_note); ?></textarea>
                    </div>
                </div>
            </div>
            
            <div class="save-button-container">
                <button type="submit" class="save-profile-btn">Save Profile</button>
            </div>
        </form>
        <div id="client-profile-message" class="profile-status-message"></div>
        <?php
        return ob_get_clean();
    }
    
    // =================================================================
    // HELPER METHODS
    // =================================================================
    private function is_user_coach($user_id) {
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }
        // Use role 'coach' explicitly (site already has this role)
        return in_array('coach', (array) $user->roles) || user_can($user_id, 'manage_options');
    }

    private function get_coach_clients_list($coach_id) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT r.*, u.user_email, u.display_name 
             FROM {$this->coach_table} r 
             LEFT JOIN {$wpdb->users} u ON r.client_id = u.ID 
             WHERE r.coach_id = %d AND r.status = 'active' 
             ORDER BY r.created_at DESC", 
            $coach_id
        ));
        
        if (!$rows) {
            return '<p>No clients registered yet.</p>';
        }
        
        $out = '<div class="cfm-clients">';
        foreach ($rows as $c) {
            $out .= '<div class="cfm-client-item"><strong>' . esc_html($c->display_name) . '</strong> (' . esc_html($c->user_email) . ')<br><small>Registered: ' . esc_html(date('M j, Y', strtotime($c->created_at))) . '</small></div>';
        }
        $out .= '</div>';
        return $out;
    }

    private function get_coach_clients($coach_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT u.ID, u.user_email, u.display_name 
             FROM {$this->coach_table} r 
             LEFT JOIN {$wpdb->users} u ON r.client_id = u.ID 
             WHERE r.coach_id = %d AND r.status = 'active' 
             ORDER BY u.display_name ASC", 
            $coach_id
        ));
    }
    
    // =================================================================
    // AJAX HANDLERS
    // =================================================================
    public function ajax_cfm_register_client() {
        if (!isset($_POST['client_nonce']) || !wp_verify_nonce($_POST['client_nonce'], 'cfm_register_client_nonce')) {
            wp_send_json_error('Security verification failed');
        }
        
        global $wpdb;
        $coach_id = get_current_user_id();
        if (!$coach_id) wp_send_json_error('Not logged in');
        if (!$this->is_user_coach($coach_id)) wp_send_json_error('Insufficient permissions');

        $client_email = isset($_POST['client_email']) ? sanitize_email($_POST['client_email']) : '';
        if (!is_email($client_email)) wp_send_json_error('Invalid email address');

        $client = get_user_by('email', $client_email);
        if (!$client) wp_send_json_error('No user found with that email address');
        $client_id = $client->ID;

        if ($coach_id == $client_id) wp_send_json_error('You cannot register yourself as a client');

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->coach_table} WHERE coach_id = %d AND client_id = %d", 
            $coach_id, $client_id
        ));
        
        if ($existing) wp_send_json_error('This client is already registered with you');

        $result = $wpdb->insert(
            $this->coach_table,
            array(
                'coach_id'  => $coach_id,
                'client_id' => $client_id,
                'status'    => 'active',
                'created_at'=> current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%s')
        );

        if ($result) {
            // Create relationship in central notifications system
            if (function_exists('cn_create_coach_relationship')) {
                cn_create_coach_relationship($coach_id, $client_id);
            }
            
            $html = $this->get_coach_clients_list($coach_id);
            $profiles_html = $this->get_client_profiles_list($coach_id);
            wp_send_json_success(array(
                'message' => 'Client registered successfully!', 
                'html' => $html,
                'profiles_html' => $profiles_html
            ));
        } else {
            wp_send_json_error('Database error. Please try again.');
        }
    }
    
    // Remove client AJAX handler
    public function ajax_cfm_remove_client() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cfm_remove_client_nonce')) {
            wp_send_json_error('Security verification failed');
        }
        
        global $wpdb;
        $coach_id = get_current_user_id();
        if (!$coach_id) wp_send_json_error('Not logged in');
        if (!$this->is_user_coach($coach_id)) wp_send_json_error('Insufficient permissions');

        $client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : 0;
        if (!$client_id) wp_send_json_error('Invalid client ID');

        $result = $wpdb->update(
            $this->coach_table,
            array('status' => 'removed'),
            array('coach_id' => $coach_id, 'client_id' => $client_id),
            array('%s'),
            array('%d', '%d')
        );

        if ($result !== false) {
            $html = $this->get_coach_clients_list($coach_id);
            $profiles_html = $this->get_client_profiles_list($coach_id);
            wp_send_json_success(array(
                'message' => 'Client removed successfully!', 
                'html' => $html,
                'profiles_html' => $profiles_html
            ));
        } else {
            wp_send_json_error('Database error. Please try again.');
        }
    }
    
    // =================================================================
    // UPDATED AJAX HANDLERS TO SAVE METABOLIC PROFILE FIELDS
    // =================================================================
    public function save_coach_profile_data() {
        // Security check
        if (!isset($_POST['coach_profile_nonce_field']) || !wp_verify_nonce($_POST['coach_profile_nonce_field'], 'update_coach_profile')) {
            wp_send_json_error(array('message' => 'Security check failed.'));
        }
        
        $user_id = get_current_user_id();
        
        // Sanitize data
        $name = sanitize_text_field($_POST['coach_name']);
        $email = sanitize_email($_POST['coach_email']);
        $phone = sanitize_text_field($_POST['coach_phone']);
        $certifications = sanitize_text_field($_POST['coach_cert']);
        $experience = sanitize_text_field($_POST['coach_experience']);
        $specialization = sanitize_text_field($_POST['coach_specialization']);
        $philosophy = sanitize_textarea_field($_POST['coach_philosophy']);
        
        // Metabolic Profile Fields
        $birthday = sanitize_text_field($_POST['coach_birthday']);
        $age = sanitize_text_field($_POST['coach_age']);
        $gender = sanitize_text_field($_POST['coach_gender']);
        $height = sanitize_text_field($_POST['coach_height']);
        $weight = sanitize_text_field($_POST['coach_weight']);
        $sex = sanitize_text_field($_POST['coach_sex']);
        $activity_level = sanitize_text_field($_POST['coach_activity_level']);
        $fitness_goal = sanitize_text_field($_POST['coach_fitness_goal']);
        
        // Save data
        wp_update_user(array(
            'ID' => $user_id,
            'display_name' => $name,
            'user_email' => $email
        ));
        
        update_user_meta($user_id, 'coach_phone_number', $phone);
        update_user_meta($user_id, 'coach_certifications', $certifications);
        update_user_meta($user_id, 'coach_years_experience', $experience);
        update_user_meta($user_id, 'coach_specialization', $specialization);
        update_user_meta($user_id, 'coach_philosophy', $philosophy);
        
        // Save Metabolic Profile Fields
        update_user_meta($user_id, 'coach_birthday', $birthday);
        update_user_meta($user_id, 'coach_age', $age);
        update_user_meta($user_id, 'coach_gender', $gender);
        update_user_meta($user_id, 'coach_height', $height);
        update_user_meta($user_id, 'coach_weight', $weight);
        update_user_meta($user_id, 'coach_sex', $sex);
        update_user_meta($user_id, 'coach_activity_level', $activity_level);
        update_user_meta($user_id, 'coach_fitness_goal', $fitness_goal);
        
        wp_send_json_success(array('message' => 'Coach Profile updated successfully!'));
    }
    
    public function save_client_profile_data() {
        // Security check
        if (!isset($_POST['client_profile_nonce_field']) || !wp_verify_nonce($_POST['client_profile_nonce_field'], 'update_client_profile')) {
            wp_send_json_error(array('message' => 'Security check failed.'));
        }
        
        $user_id = get_current_user_id();
        
        // Sanitize data
        $name = sanitize_text_field($_POST['client_name']);
        $email = sanitize_email($_POST['client_email']);
        $phone = sanitize_text_field($_POST['client_phone']);
        $weight = sanitize_text_field($_POST['client_weight']);
        $height = sanitize_text_field($_POST['client_height']);
        $activity = sanitize_text_field($_POST['client_activity']);
        $goal = sanitize_text_field($_POST['client_goal']);
        $health_note = sanitize_textarea_field($_POST['client_health_note']);
        
        // Metabolic Profile Fields
        $birthday = sanitize_text_field($_POST['client_birthday']);
        $age = sanitize_text_field($_POST['client_age']);
        $gender = sanitize_text_field($_POST['client_gender']);
        $sex = sanitize_text_field($_POST['client_sex']);
        $activity_level = sanitize_text_field($_POST['client_activity_level']);
        $fitness_goal = sanitize_text_field($_POST['client_fitness_goal']);
        
        // Save data
        wp_update_user(array(
            'ID' => $user_id,
            'display_name' => $name,
            'user_email' => $email
        ));
        
        update_user_meta($user_id, 'client_phone_number', $phone);
        update_user_meta($user_id, 'client_weight', $weight);
        update_user_meta($user_id, 'client_height', $height);
        update_user_meta($user_id, 'client_activity_level', $activity);
        update_user_meta($user_id, 'client_fitness_goal', $goal);
        update_user_meta($user_id, 'client_health_note', $health_note);
        
        // Save Metabolic Profile Fields
        update_user_meta($user_id, 'client_birthday', $birthday);
        update_user_meta($user_id, 'client_age', $age);
        update_user_meta($user_id, 'client_gender', $gender);
        update_user_meta($user_id, 'client_sex', $sex);
        update_user_meta($user_id, 'client_activity_level', $activity_level);
        update_user_meta($user_id, 'client_fitness_goal', $fitness_goal);
        
        wp_send_json_success(array('message' => 'Client Profile updated successfully!'));
    }
    
    public function save_profile_picture_data() {
        // Security check
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'update_profile_picture')) {
            wp_send_json_error(array('message' => 'Security check failed.'));
        }
        
        $user_id = get_current_user_id();
        
        // Handle file upload
        if (!empty($_FILES['profile_picture'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            
            $attachment_id = media_handle_upload('profile_picture', 0);
            
            if (is_wp_error($attachment_id)) {
                wp_send_json_error(array('message' => 'Error uploading file: ' . $attachment_id->get_error_message()));
            } else {
                // Save the attachment ID to user meta (using the same key as your dashboard)
                update_user_meta($user_id, 'profile_pictu', $attachment_id);
                $image_url = wp_get_attachment_url($attachment_id);
                
                wp_send_json_success(array(
                    'message' => 'Profile picture updated successfully!',
                    'image_url' => $image_url
                ));
            }
        } else {
            wp_send_json_error(array('message' => 'No file selected.'));
        }
    }
    
    public function remove_profile_picture_data() {
        // Security check
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'update_profile_picture')) {
            wp_send_json_error(array('message' => 'Security check failed.'));
        }
        
        $user_id = get_current_user_id();
        
        // Remove profile picture
        delete_user_meta($user_id, 'profile_pictu');
        
        wp_send_json_success(array('message' => 'Profile picture removed successfully!'));
    }
    
    // =================================================================
    // ENQUEUE SCRIPTS AND STYLES
    // =================================================================
    public function enqueue_scripts() {
        // Enqueue CSS
        wp_enqueue_style(
            'sunno-profile-style',
            SUNNO_FITNESS_PLUGIN_URL . 'assets/sunno-profile-style.css',
            array(),
            '1.2.0'
        );
        
        // Enqueue JavaScript
        wp_enqueue_script(
            'sunno-profile-ajax',
            SUNNO_FITNESS_PLUGIN_URL . 'assets/sunno-profile-ajax.js',
            array('jquery'),
            '1.2.0',
            true
        );
        
        // Localize AJAX URL
        wp_localize_script(
            'sunno-profile-ajax',
            'ajax_object',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('update_profile_picture'),
                'cfm_remove_nonce' => wp_create_nonce('cfm_remove_client_nonce')
            )
        );
        
        // Add inline JavaScript for client registration and removal
        $this->add_client_management_js();
    }
    
    private function add_client_management_js() {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($){
            // Client Registration
            $('#cfm-register-client-form').on('submit', function(e){
                e.preventDefault();
                var email = $('#cfm_client_email').val();
                var nonce = $('#cfm_client_nonce').val();
                $('#cfm-registration-message').html('<p style="color:blue;">Registering...</p>');
                
                $.post(ajax_object.ajax_url, {
                    action: 'cfm_register_client',
                    client_email: email,
                    client_nonce: nonce
                }, function(res){
                    if(res.success){
                        $('#cfm-registration-message').html('<p style="color:green;">'+res.data.message+'</p>');
                        $('#cfm-client-list-container').html(res.data.html);
                        $('#client-profiles-container').html(res.data.profiles_html);
                        $('#cfm_client_email').val('');
                    }else{
                        $('#cfm-registration-message').html('<p style="color:red;">'+res.data+'</p>');
                    }
                }).fail(function(){ 
                    $('#cfm-registration-message').html('<p style="color:red;">Network error</p>'); 
                });
            });
            
            // Client Removal
            $(document).on('click', '.remove-client-btn', function(){
                if (!confirm('Are you sure you want to remove this client?')) {
                    return;
                }
                
                var $btn = $(this);
                var clientId = $btn.data('client-id');
                var coachId = $btn.data('coach-id');
                
                $btn.prop('disabled', true).text('Removing...');
                
                $.post(ajax_object.ajax_url, {
                    action: 'cfm_remove_client',
                    client_id: clientId,
                    coach_id: coachId,
                    nonce: ajax_object.cfm_remove_nonce
                }, function(res){
                    if(res.success){
                        $('#cfm-client-list-container').html(res.data.html);
                        $('#client-profiles-container').html(res.data.profiles_html);
                    }else{
                        alert('Error: ' + res.data);
                        $btn.prop('disabled', false).text('Remove as Client');
                    }
                }).fail(function(){ 
                    alert('Network error');
                    $btn.prop('disabled', false).text('Remove as Client');
                });
            });
        });
        </script>
        <?php
    }
}

// Initialize the plugin
new SunnoFitnessProfiles();