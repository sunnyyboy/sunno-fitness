
<?php
/**
 * Dashboard Page with Header Menu (Text Only)
 *
 * @package frontend-dashboard
 */

$dashboard_container = new FED_Routes($_REQUEST);
$menu                = $dashboard_container->setDashboardMenuQuery();
do_action('fed_before_dashboard_container');

// Get notification bell using shortcode - NOW for BOTH coaches AND clients
$notification_bell = '';
if (is_user_logged_in()) {
    $current_user = wp_get_current_user();
    $user_roles = (array) $current_user->roles;
    
    // Show bell for BOTH coaches AND clients
    $is_coach = in_array('coach', $user_roles) || current_user_can('manage_options');
    $is_client = in_array('client', $user_roles);
    
    // Show bell for both roles
    if ($is_coach || $is_client) {
        if (shortcode_exists('coach_notifications_bell')) {
            $notification_bell = do_shortcode('[coach_notifications_bell]');
        } else {
            // Fallback: Try to use the function directly
            if (function_exists('central_coach_notifications_bell')) {
                $notification_bell = central_coach_notifications_bell();
            }
        }
    }
}

// Get current user data for profile picture
$current_user = wp_get_current_user();
$user_id = $current_user->ID;
$profile_picture = get_user_meta($user_id, 'profile_pictu', true); // Using the correct meta key
$display_name = $current_user->display_name;
$user_email = $current_user->user_email;

// Handle file URL if it's an attachment ID
if (is_numeric($profile_picture)) {
    $profile_picture = wp_get_attachment_url($profile_picture);
}

// Get current page info for active menu highlighting
$current_menu_slug = fed_get_data('menu_request.menu_slug', $menu);
$current_menu_type = fed_get_data('menu_request.menu_type', $menu);

// Build the EXACT profile URL that works
$profile_url = fed_get_dashboard_url() . '?menu_type=user&menu_slug=profile&menu_id=1&parent_id=user_1';
$profile_url = add_query_arg(array('fed_nonce' => wp_create_nonce('fed_nonce')), $profile_url);
?>

<style>
/* ===== Reset & Base Styles ===== */
.bc_fed.fed_dashboard_container {
    margin: 0;
    padding: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background: #000000; /* Main container background black */
}

/* ===== Header ===== */
.fed_dashboard_header {
    background: #000000; /* Changed to black */
    color: #fff;
    padding: 0 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 100;
}

.fed_header_content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 70px;
    max-width: 1200px;
    margin: 0 auto;
    width: 100%;
}

/* Logo/Brand Area */
.fed_header_brand {
    display: flex;
    align-items: center;
}

.fed_header_logo {
    font-size: 24px;
    font-weight: bold;
    color: #fff;
    text-decoration: none;
    display: flex;
    align-items: center;
}

.fed_header_logo:hover {
    opacity: 0.8;
}

.fed_header_logo img {
    height: 40px;
    width: auto;
    transition: all 0.3s ease;
}

/* Navigation Menu - Text Only */
.fed_header_nav ul {
    display: flex;
    list-style: none;
    margin: 0;
    padding: 0;
    gap: 20px;
}

.fed_header_nav li {
    margin: 0;
}

.fed_header_nav a {
    display: block;
    padding: 12px 20px;
    color: #fff;
    text-decoration: none;
    border-radius: 5px;
    transition: all 0.3s ease;
    font-weight: 500;
    font-size: 16px;
}

.fed_header_nav a:hover {
    background: rgba(255,255,255,0.1);
    color: #00ffff;
}

/* Active state for regular menu items */
.fed_header_nav li.active a {
    color: #00ffff;
    background: rgba(0,255,255,0.1);
}

/* COMPLETELY remove highlighting from profile and notifications menu items */
.fed_header_nav li.profile-menu-item a,
.fed_header_nav li.notifications-menu-item a {
    color: #fff !important;
    background: transparent !important;
}

/* Also remove hover effects for profile and notifications */
.fed_header_nav li.profile-menu-item a:hover,
.fed_header_nav li.notifications-menu-item a:hover {
    color: #fff !important;
    background: transparent !important;
}

/* Remove active state completely for profile and notifications */
.fed_header_nav li.profile-menu-item.active a,
.fed_header_nav li.notifications-menu-item.active a {
    color: #fff !important;
    background: transparent !important;
}

/* Notification Bell Styles */
.fed_header_notifications {
    display: flex;
    align-items: center;
    margin-left: 20px;
}

.notification-bell-shortcode {
    position: relative;
}

.notification-bell {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255,255,255,0.1);
    color: #fff;
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
    border: none;
    cursor: pointer;
}

.notification-bell:hover {
    background: rgba(255,255,255,0.2);
    color: #00ffff;
    transform: scale(1.05);
}

.bell-icon {
    font-size: 20px;
    line-height: 1;
}

.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff4444;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 12px;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #000000; /* Changed to black */
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* Header Actions Container */
.fed_header_actions {
    display: flex;
    align-items: center;
    gap: 15px;
}

/* Profile Picture Styles */
.profile-dropdown {
    position: relative;
}

.profile-trigger {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    overflow: hidden;
    border: 2px solid rgba(255, 255, 255, 0.3);
    cursor: pointer;
    transition: all 0.3s ease;
    background: rgba(255,255,255,0.1);
}

.profile-trigger:hover {
    border-color: #00ffff;
    transform: scale(1.05);
}

.profile-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.profile-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #00a8a8;
    color: white;
    font-size: 18px;
    font-weight: bold;
}

/* Dropdown Menu */
.profile-menu {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 10px;
    background: #1a1a1a; /* Dark background for dropdown */
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    width: 200px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
    z-index: 1000;
    border: 1px solid #333;
}

.profile-dropdown.active .profile-menu {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.profile-menu::before {
    content: '';
    position: absolute;
    top: -8px;
    right: 20px;
    width: 0;
    height: 0;
    border-left: 8px solid transparent;
    border-right: 8px solid transparent;
    border-bottom: 8px solid #1a1a1a; /* Match dropdown background */
}

.profile-header {
    padding: 15px;
    border-bottom: 1px solid #333;
    display: flex;
    align-items: center;
    gap: 10px;
}

.profile-header-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    overflow: hidden;
}

.profile-header-info {
    flex: 1;
}

.profile-name {
    font-weight: 600;
    font-size: 14px;
    color: #fff; /* White text */
}

.profile-email {
    font-size: 12px;
    color: #ccc; /* Light gray for email */
}

.profile-menu ul {
    list-style: none;
    padding: 8px 0;
}

.profile-menu li {
    margin: 0;
}

.profile-menu a {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    color: #ccc; /* Light gray text */
    text-decoration: none;
    transition: all 0.2s ease;
    font-size: 14px;
}

.profile-menu a:hover {
    background: #333; /* Darker background on hover */
    color: #00ffff; /* Cyan text on hover */
}

.profile-menu i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
    color: #777;
}

.profile-menu a:hover i {
    color: #00ffff; /* Cyan icons on hover */
}

.profile-divider {
    height: 1px;
    background: #333;
    margin: 5px 0;
}

/* Hide all icons */
.fed_header_nav a i,
.fed_header_nav a svg,
.fed_menu_items nav ul li a i,
.fed_menu_items nav ul li a svg {
    display: none !important;
}

/* Show menu titles */
.fed_menu_items nav ul li a span {
    display: inline !important;
    font-size: 16px;
    font-weight: 500;
}

/* ===== Content Area ===== */
.fed_dashboard_wrapper {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #000000; /* Wrapper background black */
}

.fed_dashboard_items {
    flex: 1;
    padding: 30px 20px;
    background: #000000; /* Main content area background black */
    color: #fff; /* White text for content */
    max-width: 1200px;
    margin: 0 auto;
    width: 100%;
    box-sizing: border-box;
}

/* ===== Dashboard Content Styling ===== */
.fed_dashboard_items .panel {
    background: #1a1a1a !important; /* Dark panels */
    border: 1px solid #333 !important;
    border-radius: 8px;
    margin-bottom: 20px;
}

.fed_dashboard_items .panel-heading {
    background: #2a2a2a !important; /* Darker panel header */
    border-bottom: 1px solid #333 !important;
    color: #fff !important;
    padding: 15px 20px;
}

.fed_dashboard_items .panel-title {
    color: #fff !important;
    font-weight: 600;
}

.fed_dashboard_items .panel-body {
    background: #1a1a1a !important;
    color: #fff !important;
    padding: 20px;
}

.fed_dashboard_items .form-control {
    background: #2a2a2a !important;
    border: 1px solid #444 !important;
    color: #fff !important;
}

.fed_dashboard_items .form-control:focus {
    background: #333 !important;
    border-color: #00ffff !important;
    color: #fff !important;
}

.fed_dashboard_items label {
    color: #fff !important;
}

.fed_dashboard_items .btn-primary {
    background: #007cba !important;
    border-color: #007cba !important;
    color: #fff !important;
}

.fed_dashboard_items .btn-primary:hover {
    background: #005a87 !important;
    border-color: #005a87 !important;
}

.fed_dashboard_items table {
    background: #1a1a1a !important;
    color: #fff !important;
    border: 1px solid #333 !important;
}

.fed_dashboard_items table th {
    background: #2a2a2a !important;
    color: #fff !important;
    border-color: #333 !important;
}

.fed_dashboard_items table td {
    background: #1a1a1a !important;
    color: #fff !important;
    border-color: #333 !important;
}

.fed_dashboard_items .alert {
    background: #2a2a2a !important;
    border: 1px solid #444 !important;
    color: #fff !important;
}

.fed_dashboard_items .alert-success {
    border-color: #00a32a !important;
}

.fed_dashboard_items .alert-info {
    border-color: #007cba !important;
}

.fed_dashboard_items .alert-warning {
    border-color: #ffb900 !important;
}

.fed_dashboard_items .alert-danger {
    border-color: #d63638 !important;
}

/* ===== Hide Old Menu & Footer ===== */
.fed_dashboard_menus,
.fed_collapse_menu,
.site-footer,
footer {
    display: none !important;
}

/* Mobile Responsiveness */
@media (max-width: 768px) {
    .fed_header_content {
        flex-wrap: wrap;
        height: auto;
        padding: 10px 0;
    }
    
    .fed_header_nav {
        order: 3;
        width: 100%;
        margin-top: 10px;
        overflow-x: auto;
    }
    
    .fed_header_nav ul {
        justify-content: flex-start;
        gap: 10px;
        padding: 0 10px;
    }
    
    .fed_header_nav a {
        padding: 10px 15px;
        font-size: 14px;
        white-space: nowrap;
    }
    
    .fed_header_actions {
        order: 2;
        margin-left: auto;
    }
    
    .fed_dashboard_items {
        padding: 20px 15px;
    }
    
    .fed_header_logo img {
        height: 35px;
    }
    
    .profile-menu {
        width: 180px;
        right: -10px;
    }
}

@media (max-width: 480px) {
    .fed_header_content {
        padding: 8px 0;
    }
    
    .fed_header_logo img {
        height: 30px;
    }
    
    .notification-bell,
    .profile-trigger {
        width: 40px;
        height: 40px;
    }
    
    .bell-icon {
        font-size: 18px;
    }
    
    .notification-badge {
        width: 18px;
        height: 18px;
        font-size: 10px;
    }
    
    .profile-menu {
        width: 160px;
    }
}
</style>

<div class="bc_fed fed_dashboard_container">
    <?php echo fed_loader(); ?>
    <?php do_action('fed_inside_dashboard_container_top'); ?>
    <?php echo fed_show_alert('fed_dashboard_top_message'); ?>

    <?php if (!$menu instanceof WP_Error) {
        do_action('fed_dashboard_content_outside_top');
        do_action('fed_dashboard_content_outside_top_' . fed_get_data('menu_request.menu_slug', $menu));
    ?>
        <!-- Header -->
        <header class="fed_dashboard_header">
            <div class="fed_header_content">
                <!-- Brand/Logo Area -->
                <div class="fed_header_brand">
                    <a href="<?php echo esc_url(home_url()); ?>" class="fed_header_logo">
                        <img src="https://sunnofitness.online/wp-content/uploads/2025/10/8-e1761965979759.png" alt="<?php bloginfo('name'); ?>">
                    </a>
                </div>
                
                <!-- Navigation Menu -->
                <nav class="fed_header_nav">
                    <ul>
                        <?php
                        $first_element_key = array_keys($menu['menu_items']);
                        $first_element     = $first_element_key[0];
                        $dashboard_url     = fed_get_dashboard_url();

                        foreach ($menu['menu_items'] as $index => $m) {
                            // Skip the logout menu item - we'll only show it in the dropdown
                            if ('logout_logout' === $index) {
                                continue;
                            }
                            
                            $menu_format  = fed_format_menu_items($m, $index, $first_element, $dashboard_url, $index);
                            $menu_url     = $menu_format['menu_url'];
                            
                            // Determine if this is a profile or notifications menu item
                            $is_profile_menu = false;
                            $is_notifications_menu = false;
                            
                            // Check if this is a profile menu item (using various indicators)
                            if (strpos(strtolower($m['menu']), 'profile') !== false || 
                                strpos(strtolower($m['menu']), 'account') !== false ||
                                strpos(strtolower($index), 'profile') !== false) {
                                $is_profile_menu = true;
                            }
                            
                            // Check if this is a notifications menu item
                            if (strpos(strtolower($m['menu']), 'notification') !== false ||
                                strpos(strtolower($index), 'notification') !== false) {
                                $is_notifications_menu = true;
                            }
                            
                            // Add appropriate CSS classes
                            $menu_classes = '';
                            if ($is_profile_menu) {
                                $menu_classes = 'profile-menu-item';
                            } elseif ($is_notifications_menu) {
                                $menu_classes = 'notifications-menu-item';
                            }
                            
                            // For profile and notifications items, NEVER add active class
                            // For other items, use the normal active logic
                            $active_class = '';
                            if (!$is_profile_menu && !$is_notifications_menu && !empty($menu_format['active'])) {
                                $active_class = 'active';
                            }
                            
                            ?>
                            <li class="<?php echo esc_attr(trim($menu_classes . ' ' . $active_class)); ?>">
                                <a href="<?php echo esc_url($menu_url); ?>" target="<?php echo esc_attr($menu_format['target']); ?>">
                                    <?php echo esc_html($m['menu']); ?>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </nav>
                
                <!-- Header Actions (Notification Bell & Profile) -->
                <div class="fed_header_actions">
                    <?php if (!empty($notification_bell)): ?>
                        <div class="fed_header_notifications">
                            <?php echo $notification_bell; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Profile Dropdown -->
                    <div class="profile-dropdown" id="profileDropdown">
                        <div class="profile-trigger" id="profileTrigger">
                            <div class="profile-img-container">
                                <?php if (!empty($profile_picture)): ?>
                                    <img src="<?php echo esc_url($profile_picture); ?>" alt="Profile" class="profile-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="profile-placeholder" style="display: none;">
                                        <?php echo substr($display_name, 0, 1); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="profile-placeholder">
                                        <?php echo substr($display_name, 0, 1); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="profile-menu">
                            <div class="profile-header">
                                <div class="profile-header-img">
                                    <?php if (!empty($profile_picture)): ?>
                                        <img src="<?php echo esc_url($profile_picture); ?>" alt="Profile" class="profile-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="profile-placeholder" style="display: none;">
                                            <?php echo substr($display_name, 0, 1); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="profile-placeholder">
                                            <?php echo substr($display_name, 0, 1); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="profile-header-info">
                                    <div class="profile-name"><?php echo esc_html($display_name); ?></div>
                                    <div class="profile-email"><?php echo esc_html($user_email); ?></div>
                                </div>
                            </div>
                            
                            <ul>
                                <!-- FIXED: Using the EXACT profile URL that works -->
                                <li><a href="<?php echo esc_url($profile_url); ?>"><i class="fas fa-user"></i> Profile</a></li>
                                <li class="profile-divider"></li>
                                <li><a href="<?php echo esc_url(wp_logout_url(fed_get_logout_redirect_url())); ?>"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <div class="fed_dashboard_wrapper">
            <div class="fed_dashboard_items">
                <?php
                do_action('fed_dashboard_content_top');
                do_action('fed_dashboard_content_top_' . fed_get_data('menu_request.menu_slug', $menu));
                $dashboard_container->getDashboardContent($menu);
                do_action('fed_dashboard_content_bottom');
                do_action('fed_dashboard_content_bottom_' . fed_get_data('menu_request.menu_slug', $menu));
                ?>
            </div>
        </div>
        
        <?php
        do_action('fed_dashboard_content_outside_bottom');
        do_action('fed_dashboard_content_outside_bottom_' . fed_get_data('menu_request.menu_slug', $menu));
    } else { ?>
        <div class="fed_dashboard_wrapper fed_error">
            <?php fed_get_403_error_page(); ?>
        </div>
    <?php } ?>

    <?php do_action('fed_inside_dashboard_container_bottom'); ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const profileDropdown = document.getElementById('profileDropdown');
    const profileTrigger = document.getElementById('profileTrigger');
    
    // Toggle dropdown on profile click
    if (profileTrigger) {
        profileTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            profileDropdown.classList.toggle('active');
        });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function() {
        if (profileDropdown) {
            profileDropdown.classList.remove('active');
        }
    });
    
    // Prevent dropdown from closing when clicking inside it
    const profileMenu = document.querySelector('.profile-menu');
    if (profileMenu) {
        profileMenu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    
    // Handle broken images
    const profileImages = document.querySelectorAll('.profile-img');
    profileImages.forEach(function(img) {
        img.addEventListener('error', function() {
            this.style.display = 'none';
            const placeholder = this.nextElementSibling;
            if (placeholder && placeholder.classList.contains('profile-placeholder')) {
                placeholder.style.display = 'flex';
            }
        });
    });
});
</script>
<?php
do_action('fed_after_dashboard_container');
