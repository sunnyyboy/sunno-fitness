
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

/* Container */
.register-container {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 5%;
}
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
}

/* Hide page title and thumbnails */
.page-id-11 .entry-title,
.page-id-11 .post-thumbnail,
.entry-header,
.entry-title {
    display: none !important;
}
</style>
