<?php
/**
 * Plugin Name: Sunno Fitness Profiles
 * Plugin URI: https://yourwebsite.com
 * Description: Coach and Client profile management with AJAX saving and profile pictures
 * Version: 1.0.0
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
    
    public function __construct() {
        add_action('init', array($this, 'init'));
    }
    
    public function init() {
        // Register shortcodes
        add_shortcode('coach_profile_form', array($this, 'coach_profile_form_shortcode'));
        add_shortcode('client_profile_form', array($this, 'client_profile_form_shortcode'));
        
        // Register AJAX handlers
        add_action('wp_ajax_save_coach_profile', array($this, 'save_coach_profile_data'));
        add_action('wp_ajax_save_client_profile', array($this, 'save_client_profile_data'));
        add_action('wp_ajax_save_profile_picture', array($this, 'save_profile_picture_data'));
        add_action('wp_ajax_remove_profile_picture', array($this, 'remove_profile_picture_data'));
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    // =================================================================
    // COACH PROFILE FORM SHORTCODE (WITH LEFT-HUGGING FIELDS)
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
        
        // Get profile picture (using same method as your dashboard)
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
                                <div class="profile-action-icons">
                                    <input type="file" id="coach_profile_picture" name="coach_profile_picture" accept="image/*" style="display: none;">
                                    <button type="button" class="edit-picture-btn" onclick="document.getElementById('coach_profile_picture').click()" title="Change Picture">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                    </button>
                                    <?php if (!empty($profile_picture)): ?>
                                        <button type="button" class="remove-picture-btn" data-user-type="coach" title="Remove Picture">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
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
                            
                            <!-- Second Row - Optional Info (Hugs Left) -->
                            <div class="form-row optional-info-row">
                                <div class="form-group compact-group">
                                    <label>Birthday:</label>
                                    <input type="text" name="coach_birthday" value="" class="compact-input">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Age:</label>
                                    <input type="text" name="coach_age" value="" class="compact-input">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Gender:</label>
                                    <input type="text" name="coach_gender" value="" class="compact-input">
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
                            <label>Certifications/License:</label>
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
    // CLIENT PROFILE FORM SHORTCODE (WITH LEFT-HUGGING FIELDS)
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
        
        // Get profile picture (using same method as your dashboard)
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
                                <div class="profile-action-icons">
                                    <input type="file" id="client_profile_picture" name="client_profile_picture" accept="image/*" style="display: none;">
                                    <button type="button" class="edit-picture-btn" onclick="document.getElementById('client_profile_picture').click()" title="Change Picture">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                    </button>
                                    <?php if (!empty($profile_picture)): ?>
                                        <button type="button" class="remove-picture-btn" data-user-type="client" title="Remove Picture">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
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
                            
                            <!-- Second Row - Optional Info (Hugs Left) -->
                            <div class="form-row optional-info-row">
                                <div class="form-group compact-group">
                                    <label>Birthday:</label>
                                    <input type="text" name="client_birthday" value="" class="compact-input">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Age:</label>
                                    <input type="text" name="client_age" value="" class="compact-input">
                                </div>
                                <div class="form-group compact-group">
                                    <label>Gender:</label>
                                    <input type="text" name="client_gender" value="" class="compact-input">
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
    // AJAX HANDLERS (UNCHANGED)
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
            '1.0.5'
        );
        
        // Enqueue JavaScript
        wp_enqueue_script(
            'sunno-profile-ajax',
            SUNNO_FITNESS_PLUGIN_URL . 'assets/sunno-profile-ajax.js',
            array('jquery'),
            '1.0.5',
            true
        );
        
        // Localize AJAX URL
        wp_localize_script(
            'sunno-profile-ajax',
            'ajax_object',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('update_profile_picture')
            )
        );
    }
}

// Initialize the plugin
new SunnoFitnessProfiles();