<?php
/**
 * Title: Header
 * Slug: twentytwentyfive/header
 * Categories: header
 * Block Types: core/template-part/header
 * Description: Site header with site title and navigation.
 *
 * @package WordPress
 * @subpackage Twenty_Twenty_Five
 * @since Twenty Twenty-Five 1.0
 */

?>
<!-- wp:group {"align":"full","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull">
	<!-- wp:group {"layout":{"type":"constrained"}} -->
	<div class="wp-block-group">
		<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30"}}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
		<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)">
			<!-- wp:site-title {"level":0} /-->
			<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|10"}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"right"}} -->
			<div class="wp-block-group">
				<!-- wp:navigation {"overlayBackgroundColor":"base","overlayTextColor":"contrast","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} /-->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
<?php if ( is_page(11) ) : ?>
<style>
/* Register Page Background */
.page-id-11 {
    background: url("https://via.placeholder.com/1920x1080") no-repeat center center fixed;
    background-size: cover;
}

/* Flex container */
.register-container {
    display: flex;
    min-height: 100vh;
    align-items: center;
    justify-content: center;
    padding: 5%;
    gap: 5%;
}

/* Left side (logo) */
.register-left {
    flex: 40%;
    display: flex;
    justify-content: flex-start;
    align-items: flex-start;
    padding: 2%;
}
.register-left img {
    max-width: 50%;
    height: auto;
}

/* Right side (form) */
.register-right {
    flex: 60%;
    display: flex;
    justify-content: center;
    align-items: center;
}

/* Registration form wrapper */
.wpum-registration-form-wrapper {
    background: rgba(255,255,255,0.95);
    padding: 5%;
    border-radius: 1rem;
    max-width: 80%;
    width: 100%;
    box-shadow: 0 2% 5% rgba(0,0,0,0.2);
}

/* Inputs and dropdown */
.wpum-registration-form-wrapper input,
.wpum-registration-form-wrapper select {
    width: 100%;
    padding: 2%;
    margin: 2% 0;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 1rem;
}

/* Button */
.wpum-registration-form-wrapper input[type="submit"] {
    background: #0073aa;
    color: #fff;
    border: none;
    padding: 3%;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
    font-size: 1.1rem;
    transition: background 0.3s;
}
.wpum-registration-form-wrapper input[type="submit"]:hover {
    background: #005f8a;
}

/* Links under form */
.register-links {
    margin-top: 3%;
    text-align: center;
}

/* Responsive mobile layout */
@media (max-width: 768px) {
    .register-container {
        flex-direction: column;
    }
    .register-left {
        justify-content: center;
        margin-bottom: 5%;
    }
    .wpum-registration-form-wrapper {
        max-width: 100%;
        padding: 8%;
    }
}
</style>
<?php endif; ?>
