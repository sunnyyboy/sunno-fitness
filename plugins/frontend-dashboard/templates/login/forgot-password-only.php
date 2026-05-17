<?php
/**
 * Custom Forgot Password Template
 *
 * Copy this file to: yourtheme/frontend-dashboard/templates/forgot-password-only.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$details  = fed_forgot_password_only();
$register = fed_get_registration_url();
$login    = fed_get_login_url();

do_action( 'fed_before_forgot_password_only_form' );
?>

<!-- Small Logo in Upper Left Corner -->
<div class="corner-logo">
    <img src="https://sunnofitness.online/wp-content/uploads/2025/10/7-e1761912842216-1.png" alt="SunnoFitness Logo">
</div>

<div class="forgot-container">
    <div class="forgot-right">
        <div class="fed-forgot-form-wrapper">

            <!-- Logo -->
            <div class="form-logo">
                <img src="https://sunnofitness.online/wp-content/uploads/2025/10/7-e1761912842216-1.png" alt="SunnoFitness Logo">
            </div>

            <!-- Headings -->
            <h1 class="main-heading">SUNNO</h1>
            <h2 class="sub-heading">FITNESS</h2>
            <h3 class="forgot-heading">RESET YOUR PASSWORD</h3>

            <?php
            //phpcs:ignore
            echo fed_loader();
            ?>

            <div class="fed_tab_content" data-id="<?php echo esc_attr( $details['menu']['id'] ); ?>">
                <form method="post" class="fed_form_post">
                    <?php
                    $contents = $details['content'];
                    uasort( $contents, 'fed_sort_by_order' );
                    
                    foreach ( $contents as $content ) {
                        // Check if this is the username/email field and ensure it has the correct attributes
                        if ( isset( $content['input_meta'] ) && ( $content['input_meta'] === 'user_login' || $content['input_meta'] === 'user_email' ) ) {
                            ?>
                            <div class="form-group">
                                <label>
                                    <?php
                                    //phpcs:ignore
                                    echo wp_kses_post( __( $content['name'], 'frontend-dashboard' ) );
                                    ?>
                                </label>
                                <?php
                                // Ensure the field has required attributes
                                $input_html = $content['input'];
                                
                                // Add required attribute if it's missing
                                if ( strpos( $input_html, 'required' ) === false ) {
                                    $input_html = str_replace( '<input ', '<input required ', $input_html );
                                }
                                
                                // Ensure it's type email for better validation
                                if ( strpos( $input_html, 'type="text"' ) !== false ) {
                                    $input_html = str_replace( 'type="text"', 'type="email"', $input_html );
                                }
                                
                                //phpcs:ignore
                                echo $input_html;
                                ?>
                            </div>
                            <?php
                        } else {
                            ?>
                            <div class="form-group">
                                <label>
                                    <?php
                                    //phpcs:ignore
                                    echo wp_kses_post( __( $content['name'], 'frontend-dashboard' ) );
                                    ?>
                                </label>
                                <?php
                                //phpcs:ignore
                                echo( $content['input'] );
                                ?>
                            </div>
                            <?php
                        }
                    }
                    ?>
                    
                    <?php wp_nonce_field( 'fed_forgot_password_nonce', 'fed_forgot_password_nonce' ); ?>
                    <input type="hidden" name="fed_forgot_password" value="true"/>
                    <input type="hidden" name="submit" value="forgot_password"/>
                    
                    <input type="submit" class="submit-button" value="RESET PASSWORD">
                    
                    <div class="forgot-links">
                        <?php if ( $login ) { ?>
                            <p><a href="<?php echo esc_url( $login ); ?>">Already have an account? Login</a></p>
                        <?php } ?>
                        
                        <?php if ( $register ) { ?>
                            <p><a href="<?php echo esc_url( $register ); ?>">Don't have an account? Create one</a></p>
                        <?php } ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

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

<style>
/* Import Telegraf Font */
@import url('https://fonts.googleapis.com/css2?family=Telegraf:wght@300;400;500;600;700;800&display=swap');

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
    background: rgba(255,255,255,0.9);
    border-radius: 8px;
    padding: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.corner-logo img {
    width: 40px;
    height: auto;
    display: block;
}

/* Main content wrapper */
.forgot-container {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    width: 100%;
    min-height: 80vh;
}

/* Logo styling */
.form-logo {
    text-align: center;
    margin-bottom: 5px;
}
.form-logo img {
    max-width: 120px;
    height: auto;
    margin: 0 auto;
}

/* Headings */
.main-heading {
    text-align: center;
    font-size: clamp(32px, 6vw, 48px);
    font-weight: 800;
    color: #333;
    margin: 0 0 5px 0;
    font-family: 'Telegraf', sans-serif;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.sub-heading {
    text-align: center;
    font-size: clamp(20px, 4vw, 28px);
    font-weight: 600;
    color: #0073aa;
    margin: 0 0 20px 0;
    font-family: 'Telegraf', sans-serif;
    letter-spacing: 1px;
    text-transform: uppercase;
}

/* Form styling */
.forgot-right {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
}
.fed-forgot-form-wrapper {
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
.forgot-heading {
    text-align: center;
    margin-bottom: 30px;
    font-size: clamp(18px, 3vw, 22px);
    font-weight: 600;
    color: #666;
    font-family: 'Telegraf', sans-serif;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Form Fields with Box Design */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-family: 'Telegraf', sans-serif;
    font-weight: 600;
    font-size: 14px;
    color: #333;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.fed-forgot-form-wrapper input[type="text"],
.fed-forgot-form-wrapper input[type="email"],
.fed-forgot-form-wrapper input[type="password"] {
    width: 100%;
    padding: 15px;
    border: 2px solid #000 !important;
    border-radius: 12px !important;
    font-size: 16px;
    box-sizing: border-box;
    font-family: 'Telegraf', sans-serif;
    font-weight: 600;
    background: #fff;
    transition: all 0.3s ease;
    margin: 0;
}

.fed-forgot-form-wrapper input:focus {
    outline: none;
    background: rgba(0, 115, 170, 0.02);
    border-color: #0073aa !important;
}

.submit-button {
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
.submit-button:hover {
    background: #005f8a;
    border-color: #005f8a !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 115, 170, 0.3);
}

.forgot-links {
    margin-top: 20px;
    text-align: center;
    font-family: 'Telegraf', sans-serif;
}
.forgot-links a {
    color: #0073aa;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s ease;
}
.forgot-links a:hover {
    color: #005f8a;
}
.forgot-links p {
    margin: 12px 0;
    font-weight: 500;
    color: #666;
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
        padding: 6px;
    }
    
    .corner-logo img {
        width: 35px;
    }
    
    .forgot-container {
        padding: 15px;
    }
    
    .fed-forgot-form-wrapper {
        padding: 30px 25px;
    }
    
    .form-logo img {
        max-width: 100px;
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
        padding: 5px;
    }
    
    .corner-logo img {
        width: 30px;
    }
    
    .footer-nav {
        flex-direction: column;
        gap: 6px;
    }
    
    .separator {
        display: none;
    }
    
    .fed-forgot-form-wrapper {
        padding: 25px 20px;
    }
    
    .form-logo img {
        max-width: 80px;
    }
}
</style>

<?php
do_action( 'fed_after_forgot_password_only_form' );
?>