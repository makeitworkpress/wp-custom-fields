<?php
 /** 
  * Displays a repeatable field group
  */
namespace MakeitWorkPress\WP_Custom_Fields\Fields;
use MakeitWorkPress\WP_Custom_Fields\Field as Field;
use MakeitWorkPress\WP_Custom_Fields\Framework as Framework;

// Bail if accessed directly
if ( ! defined('ABSPATH') ) {
    die; 
}

class Repeatable implements Field {
    

    /**
     * Prepares the variables and renders the field
     * 
     * @param   array $field The array with field attributes data-alpha
     * @return  void
     */        
    public static function render( array $field = [] ): void {

        $configurations     = self::configurations();
        $add                = isset($field['labels']['add']) ? esc_html($field['labels']['add']) : $configurations['labels']['add'];
        $collapse           = isset($field['collapse']) ? $field['collapse'] : false;
        $remove             = isset($field['labels']['remove']) ? esc_html($field['labels']['remove']) : $configurations['labels']['remove'];
        $closed             = isset($field['closed']) && $field['closed'] ? ' hidden' : '';
        
        $field['fields']    = isset($field['fields']) && is_array($field['fields']) ? $field['fields'] : [];
        $groups             = [];
        
        // Prepare the array with data
        if( empty($field['values']) || ! is_array($field['values']) ) {
            $field['values'] = [];
            $groups[0] = $field['fields'];
        } else {
            
            // The values determine our groups
            foreach( $field['values'] as $key => $groupValues ) {
  
                // Link our fields to the values
                foreach($field['fields'] as $subkey => $subfield) {

                    if( ! isset($subfield['id']) ) {
                        continue;
                    }

                    $groups[$key][$subfield['id']]           = $subfield;    
                    $groups[$key][$subfield['id']]['values'] = is_array($groupValues) && isset($groupValues[$subfield['id']]) ? $groupValues[$subfield['id']] : '';

                }

            }
            
        } ?>
        
            <div class="wpcf-repeatable-container">

                <div class="wpcf-repeatable-groups">
        
                    <?php foreach( $groups as $key => $fields) { ?>

                        <div class="wpcf-repeatable-group">
                            <?php if( $collapse ) { ?>
                                <a class="wpcf-repeatable-toggle" href="#"><i class="material-icons">arrow_drop_down</i></a>
                            <?php } ?>
                            <i class="wpcf-repeatable-drag material-icons">drag_indicator</i>
                            <a class="wpcf-repeatable-remove-group" href="#"><i class="material-icons">clear</i></a>
                            <div class="wpcf-repeatable-fields grid flex<?php echo $closed; ?>">

                                <?php 
                                    // Loop through each of the saved fields
                                    foreach($fields as $subkey => $subfield) {

                                        // The type should be defined
                                        if( ! isset($subfield['type']) ) {
                                            continue;
                                        }

                                        // The ID should be defined
                                        if( ! isset($subfield['id']) ) {
                                            continue;
                                        }                

                                        // Render each field based upon the values
                                        $subfield['classes']        = isset($subfield['columns']) ? ' wpcf-' . esc_attr($subfield['columns']) : 'wpcf-full';
                                        $subfield['classes']       .= ' field-' . esc_attr($subfield['type']) . ' field-id-' . esc_attr($subfield['id']);
                                        $subfield['values']         = isset($subfield['values']) ? $subfield['values'] : '';
                                        $subfield['name']           = $field['name'] . '[' . $key . ']' . '[' . esc_attr($subfield['id']) . ']';
                                        $subfield['id']             = $field['id'] . '_' . esc_attr($key)  . '_' . esc_attr($subfield['id']);
                                        $subfield['dependency']     = isset($subfield['dependency']) ? $subfield['dependency'] : [];

                                        // Additional classes
                                        if( $subfield['dependency'] ) {
                                            $subfield['classes']   .= ' wpcf-dependent-field' . Framework::return_dependency_class($subfield['dependency'], [['fields' => $fields]], isset($field['values'][$key]) && is_array($field['values'][$key]) ? $field['values'][$key] : []);   
                                        }

                                        // Custom classes, in the same way as for fields that are not repeatable
                                        if( isset($subfield['class']) && $subfield['class'] ) {
                                            $subfield['classes']   .= ' ' . esc_attr($subfield['class']);
                                        }

                                        // If our dependency is fullfilled, the active class should be added
                                        $class                = 'MakeitWorkPress\WP_Custom_Fields\Fields\\' . ucfirst( $subfield['type'] );
                                    
                                    
                                    if( class_exists($class) ) { ?>
                                        <div class="wpcf-repeatable-field wpcf-field <?php echo $subfield['classes']; ?>">
                                            <?php if( isset($subfield['title']) ) { ?>
                                                <?php if($subfield['type'] === 'heading') { ?>
                                                    <h4><?php echo esc_html($subfield['title']); ?></h4>
                                                <?php } else { ?>
                                                    <h5><?php echo esc_html($subfield['title']); ?></h5>
                                                <?php } ?>
                                            <?php } ?>
                                            <div class="wpcf-repeatable-field-input" <?php foreach($subfield['dependency'] as $k => $v) { if( ! is_scalar($v) ) { continue; } ?> data-<?php echo sanitize_key($k); ?>="<?php echo esc_attr($v); ?>" <?php } ?>>
                                                <?php $class::render($subfield); ?>
                                            </div>
                                            <?php if( isset($subfield['description']) ) {  ?>
                                                <div class="wpcf-field-description"><p><?php echo esc_textarea($subfield['description']); ?></p></div>
                                            <?php } ?>
                                        </div>
                                    <?php }

                                } ?>
            
                            </div><!-- .wpcf-repeatable-fields -->
                        </div><!-- .wpcf-repeatable-group -->

                    <?php } ?>

                </div><!-- .wpcf-repeatable-groups -->           
        
                <div class="wpcf-repeatable-buttons">
                    <a href="#" class="button wpcf-repeatable-remove-latest" title="<?php echo esc_attr($configurations['labels']['remove_title']); ?>"><?php echo $remove; ?></a>
                    <a href="#" class="button wpcf-repeatable-add button-primary" title="<?php echo esc_attr($configurations['labels']['add_title']); ?>"><?php echo $add; ?></a>
                </div>

            </div><!-- ..wpcf-repeatable-container -->
        
        <?php
  
    }
    
    /**
     * Returns the global configurations for this field
     *
     * @return array $configurations The configurations
     */   
    public static function configurations(): array {
                
        $configurations = [
            'type'          => 'repeatable',
            'defaults'      => [],
            'labels'        => [
                'add'           => '<i class="dashicons dashicons-plus"></i>',
                'add_title'     => __('Add', 'wpcf'),
                'remove'        => '<i class="dashicons dashicons-minus"></i>',
                'remove_title'  => __('Remove', 'wpcf')
            ],            
        ];
            
        return apply_filters( 'wp_custom_fields_repeatable_config', $configurations );

    }
    
}