<?php
 /** 
  * Displays an editor field
  */
namespace MakeitWorkPress\WP_Custom_Fields\Fields;
use MakeitWorkPress\WP_Custom_Fields\Field as Field;

// Bail if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    die; 
}

class Editor implements Field {
    
    /**
     * Prepares the variables and renders the field
     * 
     * @param   array $field The array with field attributes data-alpha
     * @return  void
     */     
    public static function render( array $field = [] ): void {

        $settings = [];

        // Implements the settings for the wp_editor as defined in the codex
        if( isset($field['settings']) && is_array($field['settings']) ) {
            foreach( $field['settings'] as $key => $setting ) {
                // The keys should be in the supported format
                if( ! in_array($key, ['wpautop', 'media_buttons', 'textarea_rows', 'tabindex', 'editor_css', 'editor_class', 'editor_height', 'teeny', 'dfw', 'tinymce', 'quicktags', 'drag_drop_upload']) ) {
                    continue;
                }

                $settings[$key] = $setting;
            }
        }
        
        // The textarea name matches the field name, so editors also save within repeatable fields
        $settings['textarea_name'] = isset($field['name']) && $field['name'] ? $field['name'] : $field['id'];
        
        wp_editor( isset($field['values']) && is_scalar($field['values']) ? (string) $field['values'] : '', $field['id'], $settings );
        
    }

    /**
     * Returns the global configurations for this field
     *
     * @return array $configurations The configurations
     */        
    public static function configurations(): array {

        $configurations = [
            'type'      => 'editor',
            'defaults'  => ''
        ];
            
        return apply_filters( 'wp_custom_fields_editor_config', $configurations );

    }
    
}