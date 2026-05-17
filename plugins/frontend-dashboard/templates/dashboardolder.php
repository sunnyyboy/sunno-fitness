
<?php
/**
 * Dashboard Page with Header Menu (Text Only)
 *
 * @package frontend-dashboard
 */

$dashboard_container = new FED_Routes($_REQUEST);
$menu                = $dashboard_container->setDashboardMenuQuery();
do_action('fed_before_dashboard_container');

// Get notification bell using shortcode - ONLY for coaches, not clients
$notification_bell = '';
if (is_user_logged_in()) {
    $current_user = wp_get_current_user();
    $user_roles = (array) $current_user->roles;
    
    // Show bell ONLY for coaches and admins, NOT for clients
    $is_coach = in_array('coach', $user_roles) || current_user_can('manage_options');
    $is_client = in_array('client', $user_roles);
    
    // Only show bell for coaches/admins, explicitly hide for clients
    if ($is_coach && !$is_client) {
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
?>

<style>
/* ===== Reset & Base Styles ===== */
.bc_fed.fed_dashboard_container {
    margin: 0;
    padding: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* ===== Header ===== */
.fed_dashboard_header {
    background: #003333;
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

.fed_header_nav li.active a {
    color: #00ffff;
    background: rgba(0,255,255,0.1);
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
    border: 2px solid #003333;
    animation: pulse 2s infinite;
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
}

.fed_dashboard_items {
    flex: 1;
    padding: 30px 20px;
    background: #f9f9f9;
    max-width: 1200px;
    margin: 0 auto;
    width: 100%;
    box-sizing: border-box;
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
}

@media (max-width: 480px) {
    .fed_header_content {
        padding: 8px 0;
    }
    
    .fed_header_logo img {
        height: 30px;
    }
    
    .notification-bell {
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
                            $menu_format  = fed_format_menu_items($m, $index, $first_element, $dashboard_url, $index);
                            $active_class = !empty($menu_format['active']) ? 'active' : '';
                            $menu_url     = ('logout_logout' === $index)
                                ? wp_logout_url(fed_get_logout_redirect_url())
                                : $menu_format['menu_url'];
                            ?>
                            <li class="<?php echo esc_attr($active_class); ?>">
                                <a href="<?php echo esc_url($menu_url); ?>" target="<?php echo esc_attr($menu_format['target']); ?>">
                                    <?php echo esc_html($m['menu']); ?>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </nav>
                
                <!-- Header Actions (Notification Bell) -->
                <div class="fed_header_actions">
                    <?php if (!empty($notification_bell)): ?>
                        <div class="fed_header_notifications">
                            <?php echo $notification_bell; ?>
                        </div>
                    <?php endif; ?>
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
<?php
do_action('fed_after_dashboard_container');
