<?php
/**
 * Registers scripts
 */

// Bail if accessed directly
if ( ! defined('ABSPATH') ) {
    die; 
}

// The version of our own scripts is based on the file modification time, so browsers never use an outdated cached version
$wpcf_script_file = dirname( WP_CUSTOM_FIELDS_PATH ) . '/public/js/wpcf.js';

$scripts[] = [
    'handle'    => 'alpha-color-picker',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'js/vendor/alpha-color-picker.min.js',
    'deps'      => ['jquery', 'wp-color-picker' ],
    'ver'       => '',
    'in_footer' => 'true', 
    'action'    => 'register',
];

$scripts[] = [
    'handle'    => 'wp-custom-fields-js',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'js/wpcf.js',
    'deps'      => ['jquery', 'wp-color-picker' ],
    'ver'       => file_exists( $wpcf_script_file ) ? (string) filemtime( $wpcf_script_file ) : null,
    'in_footer' => true, 
    'action'    => 'register',
    'localize'  => [
        'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
        'debug'     => defined('WP_DEBUG') && WP_DEBUG ? true : false,
        'nonce'     => wp_create_nonce('wp-custom-fields') 
    ],
    'object'    => 'wpcf'
];  

$scripts[] = [
    'handle'    => 'google-maps-js',
    'src'       => 'https://maps.googleapis.com/maps/api/js?libraries=places&key=' . rawurlencode( (string) GOOGLE_MAPS_KEY ),
    'deps'      => [],
    'ver'       => '3',
    'in_footer' => true,  
    'action'    => 'register'
]; 

$scripts[] = [
    'handle'    => 'flatpicker-js',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'js/vendor/flatpicker.min.js',
    'deps'      => [],
    'ver'       => null,
    'in_footer' => true,  
    'action'    => 'register'
];

$scripts[] = [
    'handle'    => 'flatpicker-i18n-nl',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'js/vendor/flatpicker-i18n/nl.js',
    'deps'      => [],
    'ver'       => null,
    'in_footer' => true,  
    'action'    => 'register'
];

$scripts[] = [
    'handle'    => 'select2-js',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'js/vendor/select2.min.js',
    'deps'      => [],
    'ver'       => null,
    'in_footer' => true,  
    'action'    => 'register'
];