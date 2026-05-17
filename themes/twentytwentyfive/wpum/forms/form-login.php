<?php
/**
 * Custom Login Form Template (clean remember me + styled aesthetics).
 *
 * Paste to: yourtheme/wpum/forms/form-login.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Optional: prevent default WPUM action links
remove_action( 'wpum_after_login_form', 'wpum_action_links' );

$referrer = wp_get_referer();
$redirect_to = filter_input( INPUT_GET, 'redirect_to' );
if ( $redirect_to ) {
    $referrer = wp_validate_redirect( esc_url( $redirect_to ) );
}

// ----------- Remove auto-injected Remember Me fields -------------
if ( isset( $data->fields ) && is_array( $data->fields ) ) {
    foreach ( $data->fields as $fkey => $fval ) {
        $is_remember = false;
        if ( is_array( $fval ) ) {
            if ( isset( $fval['name'] ) && in_array( strtolower( $fval['name'] ), [ 'remember', 'rememberme', 'remember_me', 'wpum_remember' ], true ) ) {
                $is_remember = true;
            }
            if ( isset( $fval['key'] ) && in_array( strtolower( $fval['key'] ), [ 'remember', 'rememberme', 'remember_me', 'wpum_remember' ], true ) ) {
                $is_remember = true;
            }
            if ( isset( $fval['label'] ) && stripos( $fval['label'], 'remember' ) !== false ) {
                $is_remember = true;
            }
        }
        if ( $is_remember ) {
            unset( $data->fields[ $fkey ] );
        }
    }
}
?>

<!-- Small Logo in Upper Left Corner -->
<div class="corner-logo">
    <img src="https://sunnofitness.online/wp-content/uploads/2025/10/8-e1761965979759.png" alt="SunnoFitness Logo">
</div>

<div class="login-container">
    <div class="login-right">
        <div class="wpum-login-form-wrapper">

            <!-- Logo -->
            <div class="form-logo">
                <img src="https://sunnofitness.online/wp-content/uploads/2025/10/7-e1761912842216-1.png" alt="SunnoFitness Logo">
            </div>

            <!-- Heading -->
            <h3 class="login-heading">WELCOME BACK!</h3>

            <?php do_action( 'wpum_before_login_form' ); ?>

            <form action="<?php echo esc_url( $data->action ); ?>" method="post" id="wpum-submit-login-form">

                <!-- Single Big Square Box Container for Username/Email and Password -->
                <div class="login-fields-container">
                    
                    <!-- Username or Email Address Field -->
                    <div class="field-group">
                        <label for="username">Username or Email Address</label>
                        <div class="input-wrapper">
                            <input type="text" name="username" id="username" required>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="field-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <input type="password" name="password" id="password" required>
                        </div>
                    </div>

                </div>

                <?php do_action( 'wpum_login_form_fields' ); ?>

                <!-- Clean Remember Me -->
                <div class="rememberme-wrapper">
                    <label for="rememberme">
                        <input type="checkbox" name="rememberme" id="rememberme" value="forever" />
                        Remember Me
                    </label>
                </div>

                <input type="hidden" name="wpum_form" value="<?php echo esc_attr( $data->form ); ?>" />
                <input type="hidden" name="step" value="<?php echo esc_attr( $data->step ); ?>" />
                <input type="hidden" name="submit_referrer" value="<?php echo esc_url( $referrer ); ?>" />
                <?php wp_nonce_field( 'verify_login_form', 'login_nonce' ); ?>

                <input type="submit" name="submit_login" class="button" value="LOGIN" />
            </form>

            <!-- Links -->
            <div class="login-links">
                <p><a href="<?php echo esc_url( get_permalink( wpum_get_core_page_id( 'password' ) ) ); ?>">Lost your password?</a></p>
                <p>Don't have an account? <a href="<?php echo esc_url( get_permalink( wpum_get_core_page_id( 'register' ) ) ); ?>">Create one »</a></p>
            </div>

            <?php do_action( 'wpum_after_login_form' ); ?>
        </div>
    </div>
</div>

<?php
// Add the footer directly to the page
add_action('wp_footer', function() {
?>
<!-- Professional Footer -->
<footer class="sunno-footer">
    <div class="footer-container">
        <!-- Navigation Links -->
        <div class="footer-nav">
            <a href="/about">About</a>
            <span class="separator">|</span>
            <a href="/contact">Contact</a>
            <span class="separator">|</span>
            <a href="/support">Support</a>
            <span class="separator">|</span>
            <a href="/privacy-policy">Privacy Policy</a>
        </div>
        
        <!-- Social Media Section -->
        <div class="footer-social">
            <span class="follow-text">FOLLOW US</span>
            <div class="social-icons">
                <a href="https://www.instagram.com/sunnofitness/" target="_blank" class="social-icon" aria-label="Instagram">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                    </svg>
                </a>
                <a href="https://www.facebook.com/share/1JZFMuDjwK/" target="_blank" class="social-icon" aria-label="Facebook">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                </a>
            </div>
        </div>
        
        <!-- Copyright -->
        <div class="footer-copyright">
            <p>&copy; 2025 Sunno Fitness. All Rights Reserved.</p>
        </div>
    </div>
</footer>
<?php
}, 999); // High priority to ensure it's added last
?>

<style>
/* Import Agrandir Wide Font */
@import url('https://fonts.cdnfonts.com/css/agrandir');
/* Import Telegraf Font */
@import url('https://fonts.googleapis.com/css2?family=Telegraf:wght@300;400;500;600;700;800&display=swap');

/* Hide WordPress header and default footer */
header, .site-header, #header, #masthead,
footer:not(.sunno-footer), .site-footer, #footer, #colophon {
    display: none !important;
}

/* Full page styling - FIXED */
html, body {
    height: 100%;
    margin: 0;
    color: #fff;
    overflow: auto;
    font-family: 'Telegraf', sans-serif;
}
body {
    background: url("https://sunnofitness.online/wp-content/uploads/2025/09/ambitious-studio-rick-barrett-w7jYaN7GqyA-unsplash.jpg") 
                no-repeat center center fixed !important;
    background-size: cover !important;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    position: relative;
}

/* Small Logo in Upper Left Corner */
.corner-logo {
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1000;
    /* Removed white background */
    border-radius: 8px;
    padding: 0;
    box-shadow: none;
}

.corner-logo img {
    width: 50px;
    height: auto;
    display: block;
}

/* Main content wrapper - FIXED */
.login-container {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    width: 100%;
    min-height: 80vh;
}

/* Logo styling - BIG */
.form-logo {
    text-align: center;
    margin-bottom: 5px;
}
.form-logo img {
    max-width: 200px; /* Bigger logo */
    height: auto;
    margin: 0 auto;
}

/* Form styling */
.login-right {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
}
.wpum-login-form-wrapper {
    background: rgba(255,255,255,0.98);
    padding: 40px;
    border-radius: 12px;
    max-width: 480px;
    width: 100%;
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    color: #333;
    font-family: 'Telegraf', sans-serif;
    position: relative;
    border: 1px solid rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
}

/* Single Big Square Box Container for Username/Email and Password */
.login-fields-container {
    border: 2px solid #000;
    border-radius: 0px !important;
    padding: 20px;
    margin-bottom: 20px;
    background: #fff;
    overflow: hidden;
}

.field-group {
    margin-bottom: 20px;
}

.field-group:last-child {
    margin-bottom: 0;
}

.field-group label {
    display: block;
    font-family: 'Telegraf', sans-serif;
    font-weight: 600;
    font-size: 14px;
    color: #333;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.input-wrapper {
    width: 100%;
}

.input-wrapper input {
    width: 100%;
    padding: 15px;
    border: 2px solid #000 !important;
    border-radius: 12px !important; /* Round bounding boxes */
    font-size: 16px;
    box-sizing: border-box;
    font-family: 'Telegraf', sans-serif;
    font-weight: 600;
    background: #fff;
    transition: all 0.3s ease;
}

.input-wrapper input:focus {
    outline: none;
    background: rgba(0, 115, 170, 0.02);
    border-color: #0073aa !important;
}

.login-heading {
    text-align: center;
    margin-bottom: 30px;
    font-size: clamp(24px, 4vw, 32px);
    font-weight: 700;
    color: #333;
    font-family: 'Agrandir Wide', sans-serif !important;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Remember Me */
.rememberme-wrapper {
    display: flex;
    align-items: center;
    margin-bottom: 25px;
    gap: 10px;
    font-family: 'Telegraf', sans-serif;
}
.rememberme-wrapper input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin: 0;
    flex-shrink: 0;
    border: 2px solid #000 !important;
    border-radius: 0px !important;
}
.rememberme-wrapper label {
    font-size: 14px;
    line-height: 1.4;
    margin: 0;
    font-weight: 500;
    font-family: 'Telegraf', sans-serif;
    color: #666;
    text-transform: none;
}

.wpum-login-form-wrapper input[type="submit"] {
    background: #0073aa;
    color: #fff;
    border: none;
    padding: 16px;
    border-radius: 0px !important;
    cursor: pointer;
    width: 100%;
    font-size: 16px;
    transition: all 0.3s ease;
    font-family: 'Telegraf', sans-serif;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 20px;
    border: 2px solid #0073aa !important;
}
.wpum-login-form-wrapper input[type="submit"]:hover {
    background: #005f8a;
    border-color: #005f8a !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 115, 170, 0.3);
}
.login-links {
    margin-top: 20px;
    text-align: center;
    font-family: 'Telegraf', sans-serif;
}
.login-links a {
    color: #0073aa;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s ease;
}
.login-links a:hover {
    color: #005f8a;
}
.login-links p {
    margin: 12px 0;
    font-weight: 500;
    color: #666;
}

/* Hide any stray auto-injected remember fields */
.wpum-remember-me,
p.wpum-remember-me,
p.forgetmenot,
.forgetmenot {
    display: none !important;
}

/* Professional Footer Styles */
.sunno-footer {
    background: rgba(0, 0, 0, 0.85);
    color: #fff;
    padding: 20px 0 12px;
    border-top: 1px solid rgba(255,255,255,0.1);
    width: 100%;
    position: relative;
    z-index: 1;
    font-family: 'Telegraf', sans-serif;
    margin-top: auto;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
}

/* Navigation Links */
.footer-nav {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    justify-content: center;
    gap: 5px;
}

.footer-nav a {
    color: #fff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    padding: 5px 10px;
    transition: color 0.3s ease;
    font-family: 'Telegraf', sans-serif;
}

.footer-nav a:hover {
    color: #0073aa;
}

.separator {
    color: rgba(255,255,255,0.5);
    font-size: 14px;
}

/* Social Media Section */
.footer-social {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 6px 0;
    position: relative;
    z-index: 1;
}

.follow-text {
    font-weight: 600;
    font-size: 14px;
    color: #fff;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-family: 'Telegraf', sans-serif;
    position: relative;
    z-index: 2;
}

.social-icons {
    display: flex;
    gap: 12px;
    position: relative;
    z-index: 1;
}

.social-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255,255,255,0.1);
    color: white;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 1px solid rgba(255,255,255,0.2);
    position: relative;
    z-index: 1;
}

.social-icon:hover {
    transform: translateY(-2px);
    background: rgba(255,255,255,0.15);
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}

.social-icon svg {
    width: 18px;
    height: 18px;
}

/* Copyright */
.footer-copyright {
    margin-top: 6px;
    text-align: center;
    position: relative;
    z-index: 2;
}

.footer-copyright p {
    margin: 0;
    font-size: 13px;
    color: rgba(255,255,255,0.7);
    font-weight: 400;
    font-family: 'Telegraf', sans-serif;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .corner-logo {
        top: 15px;
        left: 15px;
    }
    
    .corner-logo img {
        width: 40px;
    }
    
    .login-container {
        padding: 15px;
    }
    
    .wpum-login-form-wrapper {
        padding: 30px 25px;
    }
    
    .form-logo img {
        max-width: 160px;
    }
    
    .login-fields-container {
        padding: 15px;
    }
    
    .footer-container {
        padding: 0 15px;
        gap: 10px;
    }
    
    .footer-nav {
        gap: 3px;
    }
    
    .footer-nav a {
        font-size: 13px;
        padding: 5px 8px;
    }
    
    .footer-social {
        flex-direction: column;
        gap: 6px;
    }
    
    .social-icons {
        gap: 10px;
    }
    
    .social-icon {
        width: 36px;
        height: 36px;
    }
}

@media (max-width: 480px) {
    .corner-logo {
        top: 10px;
        left: 10px;
    }
    
    .corner-logo img {
        width: 35px;
    }
    
    .footer-nav {
        flex-direction: column;
        gap: 6px;
    }
    
    .separator {
        display: none;
    }
    
    .wpum-login-form-wrapper {
        padding: 25px 20px;
    }
    
    .form-logo img {
        max-width: 140px;
    }
    
    .login-fields-container {
        padding: 12px;
    }
}

/* Hide page title and thumbnails */
.page-id-11 .entry-title,
.page-id-11 .post-thumbnail,
.entry-header,
.entry-title {
    display: none !important;
}
</style>