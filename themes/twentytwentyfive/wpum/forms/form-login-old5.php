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

<div class="login-container">
    <div class="login-right">
        <div class="wpum-login-form-wrapper">

            <!-- Logo -->
            <div class="form-logo">
                <img src="https://sunnofitness.online/wp-content/uploads/2025/09/cropped-Black-and-White-Minimalist-GYM-Center-Logo.png" alt="SunnoFitness Logo">
            </div>

            <!-- Heading -->
            <h2 class="login-heading">Welcome Back – Sign In</h2>

            <?php do_action( 'wpum_before_login_form' ); ?>

            <form action="<?php echo esc_url( $data->action ); ?>" method="post" id="wpum-submit-login-form">

                <?php if ( isset( $data->fields ) && is_array( $data->fields ) ) :
                    foreach ( $data->fields as $key => $field ) : ?>
                        <fieldset class="fieldset-<?php echo esc_attr( $key ); ?>">
                            <label for="<?php echo esc_attr( $key ); ?>">
                                <?php echo esc_html( $field['label'] ?? '' ); ?>
                                <?php if ( ! empty( $field['required'] ) ) : ?>
                                    <span class="wpum-required">*</span>
                                <?php endif; ?>
                            </label>
                            <div class="field <?php echo ! empty( $field['required'] ) ? 'required-field' : ''; ?>">
                                <?php
                                    $field['key'] = $key;
                                    WPUM()->templates
                                        ->set_template_data( $field )
                                        ->get_template_part( 'form-fields/' . $field['type'], 'field' );
                                ?>
                            </div>
                        </fieldset>
                <?php endforeach; endif; ?>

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

                <input type="submit" name="submit_login" class="button" value="<?php esc_html_e( 'Login', 'wp-user-manager' ); ?>" />
            </form>

            <!-- Links -->
            <div class="login-links">
                <p><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Lost your password?</a></p>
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
/* Hide WordPress header and default footer */
header, .site-header, #header, #masthead,
footer:not(.sunno-footer), .site-footer, #footer, #colophon {
    display: none !important;
}

/* Full page styling */
html, body {
    height: 100%;
    margin: 0;
    color: #fff;
}
body {
    background: url("https://sunnofitness.online/wp-content/uploads/2025/09/ambitious-studio-rick-barrett-w7jYaN7GqyA-unsplash.jpg") 
                no-repeat center center fixed !important;
    background-size: cover !important;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* Main content wrapper */
.login-container {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 5%;
    width: 100%;
}

/* Logo styling */
.form-logo {
    text-align: center;
    margin-bottom: 25px;
}
.form-logo img {
    max-width: 180px;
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
    background: rgba(255,255,255,0.95);
    padding: 4%;
    border-radius: 1rem;
    max-width: 500px;
    width: 100%;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    color: #333;
}
.login-heading {
    text-align: center;
    margin-bottom: 20px;
    font-size: clamp(22px, 4vw, 36px);
    font-weight: 600;
    color: #333;
}
.wpum-login-form-wrapper input,
.wpum-login-form-wrapper select {
    width: 100%;
    padding: clamp(10px, 2.5vw, 12px);
    margin: 10px 0 20px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: clamp(13px, 2.8vw, 14px);
    box-sizing: border-box;
}

/* Remember Me */
.rememberme-wrapper {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
    gap: 8px;
}
.rememberme-wrapper input[type="checkbox"] {
    width: 16px;
    height: 16px;
    margin: 0;
    flex-shrink: 0;
}
.rememberme-wrapper label {
    font-size: clamp(12px, 2.5vw, 14px);
    line-height: 1.4;
    margin: 0;
}

.wpum-login-form-wrapper input[type="submit"] {
    background: #0073aa;
    color: #fff;
    border: none;
    padding: clamp(12px, 3vw, 14px);
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
    font-size: clamp(14px, 3.5vw, 16px);
    transition: background 0.3s;
}
.wpum-login-form-wrapper input[type="submit"]:hover {
    background: #005f8a;
}
.login-links {
    margin-top: 15px;
    text-align: center;
}
.login-links a {
    color: #0073aa;
}
.login-links a:hover {
    color: #005f8a;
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
    padding: 30px 0 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    width: 100%;
    position: relative;
    z-index: 100;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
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
    margin: 10px 0;
}

.follow-text {
    font-weight: 600;
    font-size: 14px;
    color: #fff;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.social-icons {
    display: flex;
    gap: 12px;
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
    margin-top: 10px;
    text-align: center;
}

.footer-copyright p {
    margin: 0;
    font-size: 13px;
    color: rgba(255,255,255,0.7);
    font-weight: 400;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .login-container {
        padding: 20px;
    }
    
    .wpum-login-form-wrapper {
        padding: 6%;
    }
    
    .form-logo img {
        max-width: 150px;
    }
    
    .footer-container {
        padding: 0 15px;
        gap: 15px;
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
        gap: 10px;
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
    .footer-nav {
        flex-direction: column;
        gap: 8px;
    }
    
    .separator {
        display: none;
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