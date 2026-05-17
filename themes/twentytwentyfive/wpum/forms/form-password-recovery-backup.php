<?php
/**
 * Custom Password Recovery Form Template for WPUM
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Recovery - SunnoFitness</title>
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
            border-radius: 8px;
            padding: 0;
            box-shadow: none;
        }

        .corner-logo img {
            width: 50px;
            height: auto;
            display: block;
        }

        /* Main container */
        .password-recovery-container {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            width: 100%;
            min-height: 80vh;
        }

        .password-recovery-right {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        /* Form wrapper */
        .wpum-password-recovery-form-wrapper {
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

        /* Logo */
        .form-logo {
            text-align: center;
            margin-bottom: 5px;
        }
        .form-logo img {
            max-width: 200px;
            height: auto;
            margin: 0 auto;
        }

        /* Headings */
        .password-recovery-heading {
            text-align: center;
            margin-bottom: 10px;
            font-size: clamp(24px, 4vw, 32px);
            font-weight: 700;
            color: #333;
            font-family: 'Agrandir Wide', sans-serif !important;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .password-recovery-subheading {
            text-align: center;
            margin-bottom: 30px;
            font-size: 16px;
            color: #666;
            font-family: 'Telegraf', sans-serif;
            line-height: 1.5;
        }

        /* Message styling */
        .form-message {
            background-color: rgba(0, 115, 170, 0.1);
            border-left: 4px solid #0073aa;
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 0 4px 4px 0;
            font-family: 'Telegraf', sans-serif;
        }

        .form-message p {
            margin: 0;
            color: #333;
        }

        /* Field Group Styling */
        fieldset {
            border: none;
            padding: 0;
            margin: 0 0 25px 0;
        }

        fieldset label {
            display: block;
            font-family: 'Telegraf', sans-serif;
            font-weight: 600;
            font-size: 14px;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .field {
            width: 100%;
        }

        .field input {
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
        }

        .field input:focus {
            outline: none;
            background: rgba(0, 115, 170, 0.02);
            border-color: #0073aa !important;
        }

        .wpum-required {
            color: #ff0000;
        }

        /* Checkbox field styling */
        .field-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .field-checkbox input[type="checkbox"] {
            margin-top: 3px;
        }

        .field-checkbox label {
            margin-bottom: 0;
            font-weight: normal;
            text-transform: none;
        }

        /* Submit button */
        .wpum-password-recovery-form-wrapper input[type="submit"] {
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

        .wpum-password-recovery-form-wrapper input[type="submit"]:hover {
            background: #005f8a;
            border-color: #005f8a !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 115, 170, 0.3);
        }

        /* Links */
        .password-recovery-links {
            margin-top: 20px;
            text-align: center;
            font-family: 'Telegraf', sans-serif;
        }

        .password-recovery-links a {
            color: #0073aa;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .password-recovery-links a:hover {
            color: #005f8a;
        }

        .password-recovery-links p {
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
            }
            
            .corner-logo img {
                width: 40px;
            }
            
            .password-recovery-container {
                padding: 15px;
            }
            
            .wpum-password-recovery-form-wrapper {
                padding: 30px 25px;
            }
            
            .form-logo img {
                max-width: 160px;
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
            
            .wpum-password-recovery-form-wrapper {
                padding: 25px 20px;
            }
            
            .form-logo img {
                max-width: 140px;
            }
        }
    </style>
</head>
<body>
    <!-- Small Logo in Upper Left Corner -->
    <div class="corner-logo">
        <img src="https://sunnofitness.online/wp-content/uploads/2025/10/8-e1761965979759.png" alt="SunnoFitness Logo">
    </div>

    <div class="password-recovery-container">
        <div class="password-recovery-right">
            <div class="wpum-password-recovery-form-wrapper">

                <!-- Logo -->
                <div class="form-logo">
                    <img src="https://sunnofitness.online/wp-content/uploads/2025/10/7-e1761912842216-1.png" alt="SunnoFitness Logo">
                </div>

                <!-- Heading -->
                <h3 class="password-recovery-heading">RESET YOUR PASSWORD</h3>
                <p class="password-recovery-subheading">Enter your email address and we'll send you a password reset link.</p>

                <?php do_action( 'wpum_before_password_recovery_form' ); ?>

                <?php if ( isset( $data->message ) && ! empty( $data->message ) ) : ?>
                    <div class="form-message">
                        <p><?php echo esc_html( $data->message ); ?></p>
                    </div>
                <?php endif; ?>

                <form action="<?php echo esc_url( $data->action ); ?>" method="post" id="wpum-submit-password-recovery-form" enctype="multipart/form-data">

                    <?php if ( ! empty( $data->fields ) ) : ?>
                        <?php foreach ( $data->fields as $key => $field ) : ?>
                            <fieldset class="fieldset-<?php echo esc_attr( $key ); ?>">

                                <?php if ( 'checkbox' === $field['type'] ) : ?>

                                    <div class="field-checkbox">
                                        <span class="field <?php echo $field['required'] ? 'required-field' : ''; ?>">
                                            <?php
                                            // Add the key to field.
                                            $field['key'] = $key;
                                            WPUM()->templates
                                                ->set_template_data( $field )
                                                ->get_template_part( 'form-fields/' . $field['type'], 'field' );
                                            ?>
                                        </span>
                                        <label for="<?php echo esc_attr( $key ); ?>">
                                            <?php echo esc_html( $field['label'] ); ?>
                                            <?php if ( isset( $field['required'] ) && $field['required'] ) : ?>
                                                <span class="wpum-required">*</span>
                                            <?php endif; ?>
                                        </label>
                                    </div>

                                <?php else : ?>

                                    <label for="<?php echo esc_attr( $key ); ?>">
                                        <?php echo esc_html( $field['label'] ); ?>
                                        <?php if ( isset( $field['required'] ) && $field['required'] ) : ?>
                                            <span class="wpum-required">*</span>
                                        <?php endif; ?>
                                    </label>
                                    <div class="field <?php echo $field['required'] ? 'required-field' : ''; ?>">
                                        <?php
                                        // Add the key to field.
                                        $field['key'] = $key;
                                        WPUM()->templates
                                            ->set_template_data( $field )
                                            ->get_template_part( 'form-fields/' . $field['type'], 'field' );
                                        ?>
                                    </div>

                                <?php endif; ?>

                            </fieldset>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <!-- Fallback email field if no fields are provided -->
                        <fieldset class="fieldset-email">
                            <label for="email">
                                Email Address
                                <span class="wpum-required">*</span>
                            </label>
                            <div class="field required-field">
                                <input type="email" name="email" id="email" required placeholder="Enter your email address">
                            </div>
                        </fieldset>
                    <?php endif; ?>

                    <input type="hidden" name="wpum_form" value="<?php echo esc_attr( $data->form ); ?>" />
                    <input type="hidden" name="step" value="<?php echo esc_attr( $data->step ); ?>" />
                    <?php wp_nonce_field( 'verify_password_recovery_form', 'password_recovery_nonce' ); ?>

                    <?php do_action( 'wpum_before_submit_button_password_recovery_form' ); ?>

                    <input type="submit" name="submit_password_recovery" class="button" value="Reset password" />

                </form>

                <!-- Links -->
                <div class="password-recovery-links">
                    <p><a href="<?php echo esc_url( get_permalink( wpum_get_core_page_id( 'login' ) ) ); ?>">« Back to Login</a></p>
                    <p>Don't have an account? <a href="<?php echo esc_url( get_permalink( wpum_get_core_page_id( 'register' ) ) ); ?>">Create one »</a></p>
                </div>

                <?php do_action( 'wpum_after_password_recovery_form' ); ?>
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
</body>
</html>