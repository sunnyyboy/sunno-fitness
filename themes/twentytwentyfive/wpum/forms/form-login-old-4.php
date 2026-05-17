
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

        </div>
    </div>
</div>

<style>
/* Hide WordPress header */
header, .site-header, #header, #masthead {
    display: none !important;
}

/* Fullscreen background */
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
.login-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 5%;
}

/* Form box */
.wpum-login-form-wrapper {
    background: rgba(255,255,255,0.95);
    padding: 4%;
    border-radius: 1rem;
    max-width: 500px;
    width: 100%;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    color: #333;
}

/* Heading */
.login-heading {
    text-align: center;
    margin-bottom: 20px;
    font-size: clamp(22px, 4vw, 36px);
    font-weight: 600;
    color: #333;
}

/* Inputs */
.wpum-login-form-wrapper input[type="text"],
.wpum-login-form-wrapper input[type="password"],
.wpum-login-form-wrapper input[type="email"] {
    width: 100%;
    padding: clamp(10px, 2.5vw, 12px);
    margin: 10px 0 20px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: clamp(13px, 2.8vw, 14px);
    box-sizing: border-box;
}

/* Submit button */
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

/* Remember Me */
.rememberme-wrapper {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 10px 0 20px;
    font-size: 14px;
    color: #333;
}
.rememberme-wrapper input[type="checkbox"] {
    width: 16px;
    height: 16px;
    margin: 0;
    flex-shrink: 0;
    cursor: pointer;
}
.rememberme-wrapper label {
    cursor: pointer;
    user-select: none;
}

/* Links */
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

/* Mobile adjustments */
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
}

/* Hide page title and thumbnails */
.entry-header,
.entry-title,
.post-thumbnail {
    display: none !important;
}
</style>
