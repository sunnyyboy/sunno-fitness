<?php
/**
 * Custom template for password reset request success message
 *
 * This template can be overridden by copying it to yourtheme/wpum/messages/password-reset-request-success.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get the masked email and sender info from WPUM
$masked_email = wpum_mask_email_address( $data->email );
$sender_email = antispambot( $data->from );
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Your Email - SunnoFitness</title>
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
        .password-reset-container {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            width: 100%;
            min-height: 80vh;
        }

        .password-reset-right {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        /* Form wrapper */
        .wpum-password-reset-wrapper {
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
            text-align: center;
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

        /* Success Icon */
        .success-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: #0073aa;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .success-icon::before {
            content: '';
            width: 30px;
            height: 15px;
            border: 4px solid white;
            border-top: none;
            border-right: none;
            transform: rotate(-45deg);
            position: absolute;
            top: 28px;
        }

        /* Headings */
        .password-reset-heading {
            text-align: center;
            margin-bottom: 10px;
            font-size: clamp(24px, 4vw, 32px);
            font-weight: 700;
            color: #333;
            font-family: 'Agrandir Wide', sans-serif !important;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .password-reset-subheading {
            text-align: center;
            margin-bottom: 30px;
            font-size: 16px;
            color: #666;
            font-family: 'Telegraf', sans-serif;
            line-height: 1.5;
        }

        /* Message styling */
        .reset-instructions {
            background-color: rgba(0, 115, 170, 0.1);
            border-left: 4px solid #0073aa;
            padding: 20px;
            margin-bottom: 25px;
            border-radius: 0 8px 8px 0;
            font-family: 'Telegraf', sans-serif;
            text-align: left;
        }

        .reset-instructions p {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 15px;
            line-height: 1.6;
        }

        .reset-instructions p:last-child {
            margin-bottom: 0;
        }

        .email-masked {
            font-weight: 700;
            color: #0073aa;
            font-size: 16px;
        }

        .sender-email {
            background: rgba(0, 115, 170, 0.1);
            padding: 8px 12px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 14px;
            color: #0073aa;
            display: inline-block;
            margin-top: 5px;
        }

        /* Spam notice */
        .spam-notice {
            background-color: rgba(255, 193, 7, 0.1);
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 0 8px 8px 0;
            font-family: 'Telegraf', sans-serif;
            text-align: left;
        }

        .spam-notice p {
            margin: 0;
            color: #856404;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .spam-icon {
            color: #ffc107;
            font-weight: bold;
            font-size: 16px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        /* Action buttons */
        .reset-actions {
            display: flex;
            gap: 15px;
            margin: 25px 0;
            justify-content: center;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 0;
            text-decoration: none;
            font-weight: 600;
            font-family: 'Telegraf', sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            border: 2px solid;
            cursor: pointer;
            display: inline-block;
        }

        .btn-primary {
            background: #0073aa;
            color: white;
            border-color: #0073aa;
        }

        .btn-primary:hover {
            background: #005f8a;
            border-color: #005f8a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 115, 170, 0.3);
        }

        .btn-secondary {
            background: transparent;
            color: #0073aa;
            border-color: #0073aa;
        }

        .btn-secondary:hover {
            background: rgba(0, 115, 170, 0.1);
            transform: translateY(-2px);
        }

        /* Links */
        .password-reset-links {
            margin-top: 20px;
            text-align: center;
            font-family: 'Telegraf', sans-serif;
        }

        .password-reset-links a {
            color: #0073aa;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .password-reset-links a:hover {
            color: #005f8a;
        }

        .password-reset-links p {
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
            
            .password-reset-container {
                padding: 15px;
            }
            
            .wpum-password-reset-wrapper {
                padding: 30px 25px;
            }
            
            .form-logo img {
                max-width: 160px;
            }
            
            .reset-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
                text-align: center;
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
            
            .wpum-password-reset-wrapper {
                padding: 25px 20px;
            }
            
            .form-logo img {
                max-width: 140px;
            }
            
            .success-icon {
                width: 60px;
                height: 60px;
            }
            
            .success-icon::before {
                width: 20px;
                height: 10px;
                top: 22px;
            }
        }
    </style>
</head>
<body>
    <!-- Small Logo in Upper Left Corner -->
    <div class="corner-logo">
        <img src="https://sunnofitness.online/wp-content/uploads/2025/10/8-e1761965979759.png" alt="SunnoFitness Logo">
    </div>

    <div class="password-reset-container">
        <div class="password-reset-right">
            <div class="wpum-password-reset-wrapper">

                <!-- Logo -->
                <div class="form-logo">
                    <img src="https://sunnofitness.online/wp-content/uploads/2025/10/7-e1761912842216-1.png" alt="SunnoFitness Logo">
                </div>

                <!-- Success Icon -->
                <div class="success-icon"></div>

                <!-- Heading -->
                <h3 class="password-reset-heading">CHECK YOUR EMAIL</h3>
                <p class="password-reset-subheading">We've sent password reset instructions to your email address</p>

                <!-- Instructions -->
                <div class="reset-instructions">
                    <p>We've sent an email to <span class="email-masked"><?php echo esc_html( $masked_email ); ?></span> with password reset instructions.</p>
                    
                    <div class="spam-notice">
                        <p>
                            <span class="spam-icon">!</span>
                            If the email doesn't show up soon, check your spam folder. We sent it from <span class="sender-email"><?php echo esc_html( $sender_email ); ?></span>.
                        </p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="reset-actions">
                    <a href="mailto:" class="btn btn-primary">Open Email App</a>
                    <a href="<?php echo esc_url( get_permalink( wpum_get_core_page_id( 'login' ) ) ); ?>" class="btn btn-secondary">Back to Login</a>
                </div>

                <!-- Additional Options -->
                <div class="password-reset-links">
                    <p>Didn't receive the email? <a href="<?php echo esc_url( get_permalink( wpum_get_core_page_id( 'password-recovery' ) ) ); ?>">Try again</a></p>
                    <p>Still having trouble? <a href="/contact">Contact Support</a></p>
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
</body>
</html>