<?php
/**
 * Registers styles
 */

// Bail if accessed directly
if ( ! defined('ABSPATH') ) {
    die; 
}

// The version of our own styles is based on the file modification time, so browsers never use an outdated cached version
$wpcf_style_file = dirname( WP_CUSTOM_FIELDS_PATH ) . '/public/css/wp-custom-fields.min.css';

$styles[] = [
    'handle'    => 'wpcf-material-css',
    'src'       => 'https://fonts.googleapis.com/icon?family=Material+Icons',
    'deps'      => [],
    'ver'       => null,
    'media'     => 'all'
];  

$styles[] = [
    'handle'    => 'wpcf-font-awesome-css',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'css/vendor/font-awesome.min.css',
    'deps'      => [],
    'ver'       => null,
    'media'     => 'all'
];

$styles[] = [
    'handle'    => 'wp-color-picker',
    'src'       => '',
    'deps'      => [],
    'ver'       => '',
    'media'     => ''
];  

$styles[] = [
    'handle'    => 'wpcf-flatpicker-css',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'css/vendor/flatpicker.min.css',
    'deps'      => [],
    'ver'       => '',
    'media'     => ''
]; 

$styles[] = [
    'handle'    => 'wpcf-select2-css',
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'css/vendor/select2.min.css',
    'deps'      => [],
    'ver'       => '',
    'media'     => ''
]; 

$styles[] = [
    'handle'    => 'wpcf-css', // Previously wpc-css, which conflicted with the stylesheet of WP Components
    'src'       => WP_CUSTOM_FIELDS_ASSETS_URL . 'css/wp-custom-fields.min.css',
    'deps'      => [],
    'ver'       => file_exists( $wpcf_style_file ) ? (string) filemtime( $wpcf_style_file ) : null,
    'media'     => 'all'
];