
<?php
/**
 * Custom Registration Form Template with Role Selector
 *
 * Copy this file to: yourtheme/wpum/forms/form-registration.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Prevent WPUM default action links
remove_action( 'wpum_after_registration_form', 'wpum_action_links' );
?>

<div class="register-container">
    <div class="register-right">
        <div class="wpum-registration-form-wrapper">

            <!-- Logo -->
            <div class="form-logo">
                <img src="https://sunnofitness.online/wp-content/uploads/2025/09/cropped-Black-and-White-Minimalist-GYM-Center-Logo.png" alt="SunnoFitness Logo">
            </div>

            <?php do_action( 'wpum_before_registration_form', $data ); ?>

            <form method="post" action="<?php echo esc_url( $data->action ); ?>">

                <!-- Custom heading -->
                <h2 class="register-heading">Join SunnoFitness now by Creating an Account</h2>

                <!-- Email -->
                <label for="reg_email">Email <span class="required">*</span></label>
                <input type="email" name="user_email" id="reg_email" required>

                <!-- Username -->
                <label for="reg_username">Username <span class="required">*</span></label>
                <input type="text" name="user_login" id="reg_username" required>

                <!-- Password -->
                <label for="reg_password">Password <span class="required">*</span></label>
                <input type="password" name="user_password" id="reg_password" required>

                <!-- Role selector -->
                <label for="reg_role">Select Role <span class="required">*</span></label>
                <select name="role" id="reg_role" required>
                    <option value="">-- Select your user role --</option>
                    <option value="coach">Coach</option>
                    <option value="client">Client</option>
                </select>

                <!-- Privacy Policy -->
                <div class="privacy-wrapper">
                    <input type="checkbox" name="privacy" id="privacy" required>
                    <label for="privacy">
                        I have read and accept the <a href="/privacy-policy" target="_blank">privacy policy</a> 
                        and allow <strong>SunnoFitness</strong> to collect and store the data I submit through this form.
                    </label>
                </div>

                <!-- Hidden WPUM fields -->
                <input type="hidden" name="wpum_form" value="<?php echo esc_attr( $data->form ); ?>">
                <input type="hidden" name="step" value="<?php echo esc_attr( $data->step ); ?>">
                <?php wp_nonce_field( 'verify_registration_form', 'registration_nonce' ); ?>

                <!-- Submit button -->
                <input type="submit" name="submit_registration" value="Create Account">

            </form>

            <div class="register-links">
                <p>Already have an account? <a href="<?php echo esc_url( home_url('/login/') ); ?>">Sign In »</a></p>
                <p><a href="/lost-password">Lost your password?</a></p>
            </div>

            <?php do_action( 'wpum_after_registration_form', $data ); ?>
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
/* Hide WordPress header */
header, .site-header, #header, #masthead {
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
.register-container {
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
.register-right {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
}
.wpum-registration-form-wrapper {
    background: rgba(255,255,255,0.95);
    padding: 4%;
    border-radius: 1rem;
    max-width: 600px;
    width: 100%;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    color: #333;
}
.register-heading {
    text-align: center;
    margin-bottom: 20px;
    font-size: clamp(22px, 4vw, 40px);
    font-weight: 600;
    color: #333;
}
.wpum-registration-form-wrapper input,
.wpum-registration-form-wrapper select {
    width: 100%;
    padding: clamp(10px, 2.5vw, 12px);
    margin: 10px 0 20px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: clamp(13px, 2.8vw, 14px);
    box-sizing: border-box;
}
.privacy-wrapper {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
    gap: 8px;
}
.privacy-wrapper input[type="checkbox"] {
    width: 16px;
    height: 16px;
    margin: 0;
    flex-shrink: 0;
}
.privacy-wrapper label {
    font-size: clamp(12px, 2.5vw, 14px);
    line-height: 1.4;
    margin: 0;
}
.wpum-registration-form-wrapper input[type="submit"] {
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
.wpum-registration-form-wrapper input[type="submit"]:hover {
    background: #005f8a;
}
.register-links {
    margin-top: 15px;
    text-align: center;
}
.register-links a {
    color: #0073aa;
}
.register-links a:hover {
    color: #005f8a;
}

/* Professional Footer Styles */
.sunno-footer {
    background: rgba(0, 0, 0, 0.85);
    color: #fff;
    padding: 30px 0 20px;
    margin-top: auto;
    border-top: 1px solid rgba(255,255,255,0.1);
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
    .register-container {
        padding: 20px;
    }
    
    .wpum-registration-form-wrapper {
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
