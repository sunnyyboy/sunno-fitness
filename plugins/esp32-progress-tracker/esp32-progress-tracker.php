<?php
/*
Plugin Name: ESP32 Data Endpoint
Description: REST API endpoint for ESP32 devices to send data securely and store in WordPress.
Version: 1.2
Author: SunnoFitness
*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Create table on plugin activation
 */
register_activation_hook( __FILE__, 'esp32_create_table' );
function esp32_create_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        device_id VARCHAR(100) NOT NULL,
        value FLOAT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

/**
 * Define secret API key
 */
define( 'ESP32_API_KEY', 'MY_SUPER_SECRET_KEY' );

/**
 * Register REST API route
 */
add_action( 'rest_api_init', function () {
    register_rest_route( 'esp32/v1', '/data', array(
        'methods'  => 'POST',
        'callback' => 'esp32_insert_data',
        'permission_callback' => function( $request ) {
            $key = $request->get_header('x-api-key');
            return $key === ESP32_API_KEY;
        }
    ));
});

/**
 * Handle incoming ESP32 data
 */
function esp32_insert_data( WP_REST_Request $request ) {
    global $wpdb;
    $table = $wpdb->prefix . 'esp32_data';

    $device_id = sanitize_text_field( $request->get_param('device_id') );
    $value     = floatval( $request->get_param('value') );

    if ( empty($device_id) ) {
        return new WP_REST_Response( array(
            'status'  => 'error',
            'message' => 'Missing device_id'
        ), 400 );
    }

    $wpdb->insert($table, array(
        'device_id' => $device_id,
        'value'     => $value,
        'created_at'=> current_time('mysql')
    ));

    return array(
        'status'    => 'success',
        'insert_id' => $wpdb->insert_id,
        'device_id' => $device_id,
        'value'     => $value
    );
}
