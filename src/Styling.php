<?php
/**
 * Converts setting values with a style attribute to inline styling on the frontend
 *
 * @todo Too much responsibility. Split up classes according to their responsibilities in the WP Customizer and normal front-end.
 * @todo Might merge $value and $properties into one variable in the format_field method
 */
namespace MakeitWorkPress\WP_Custom_Fields;

// Bail if accessed directly
if ( ! defined( 'ABSPATH' ) ) 
    die;

class Styling extends Base {
    
    /**
     * Contains our fields that have CSS selectors
     * 
     * @var array
     * @access private
     */
    private $fields;
    
    /**
     * Contains an option frame, whether it is a customizer, options page or meta box frame
     * 
     * @var array
     * @access private
     */
    private $frame;   
    
    /**
     * Contains our custom fonts
     * 
     * @var array
     * @access private
     */
    private $fonts;        
    
    /**
     * Constructor
     */
    public function initialize(): void {}
    
    /**
     * Adds functions to WordPress hooks - is automatically performed at a new instance
     */
    protected function register_hooks(): void {  

        $this->actions = [
            ['save_post', 'save_fields', 20, 1],
            ['updated_option', 'save_fields', 20, 1],
            ['customize_save_after', 'save_fields', 20, 1],
            ['wp_head', 'retrieve_fields'],                  // Retrieve the fields
            ['wp_head', 'output_CSS', 20],                   // Render the output
            ['wp_enqueue_scripts', 'custom_fonts'],          // Enqueue fonts, if necessary
            ['customize_preview_init', 'customizer_JS']      // Enqueue JS for customizer, if necessary
        ];

    }

    /**
     * Retrieves all frames, converts them into fields with css properties and saves this array within the database
     * 
     * @param mixed     $key    A certain key, id (which can be an option page id) or hooked argument, based upon the hook
     * @param string    $hook   A hook string, to manually trigger a certain save action from outside the hooks
     */
    public function save_fields( $key, string $hook = '' ): void {

        // If we're saving fields, look what hook we're in
        $hook       = $hook ? $hook : current_filter();
        $option_ids = [];

        // We're updating a theme mod via the updated_option hook. That needs to be ignored.
        if( ! is_object($key) && strpos((string) $key, 'theme_mods') !== false ) {
            return;
        }

        /**
         * We're updating an option that's not in our set of option frames. Skip it!
         */
        if( $hook == 'updated_option' ) {

            // First, get the option pages from our settings
            $optionFrames = Framework::instance()->get('options');

            if( is_array($optionFrames) ) {
                foreach( $optionFrames as $page ) {
                    $option_ids[] = $page['id'];
                }
            }
            
            // Then, if our option is not in the array, we return!
            if( ! in_array($key, $option_ids) ) {
                return;
            }

        }

        /**
         * Generates the fields with the correct css properties from all configurations
         */
        $this->set_fields( $hook, $key );

        // Do we have fields any fields at all?
        if( ! isset($this->fields) ) {
            return;
        }  

        // Save the fields depending on their context
        switch( $hook ) {
            case 'updated_option':
                // Check our user capabilities
                if( ! current_user_can('manage_options', $key) ) {
                    return;
                }

                update_option('wpcf_options_css_fields_' . $key, $this->fields, 'no');
                break;
            case 'customize_save_after':
                // Check our user capabilities before doing something
                if( ! current_user_can('manage_options', $key) ) {
                    return;
                }              

                update_option('wpcf_customizer_css_fields', $this->fields, 'no');            
                break;
            case 'save_post':
                // Check our user capabilities
                if( ! current_user_can('edit_posts', $key) || ! current_user_can('edit_pages', $key) || ! current_user_can('edit_post', $key) ) {
                    return;
                }

                update_post_meta( $key, 'wpcf_singular_css_fields', $this->fields );            
                break;
        }

    }
    
    /**
     * Examines the frames for CSS related suggestions and sets the correct fields
     * @param string    $hook   The hook by which the parent function was triggered. Accepts 'customize_save_after', 'updated_option' or 'save_post'
     * @param mixed     $id    Possible post id, option key or WP Customizer object
     */
    private function set_fields( string $hook = '', $id = '' ): void {

        // A hook is mandatory
        if( ! $hook ) {
            return;
        }

        // Sanitize our key
        $id    = is_object($id) ? '' : $id;

        // We're updating a theme mod via updated option, ignore that
        if( strpos((string) $id, 'theme_mods') !== false ) {
            return;
        }
        
        // Retrieve the array of groups with fields
        switch( $hook ) {
            case 'customize_save_after':
                $this->frame = Framework::instance()->get('customizer');
                break;
            case 'updated_option':
                $this->frame = Framework::instance()->get('options');
                break; 
            case 'save_post':
                $this->frame = Framework::instance()->get('meta');
                break;

        }
        
        // We don't have any frames or properly formatted frames
        if( ! isset($this->frame) || ! $this->frame || ! is_array($this->frame) ) {
            return;
        }

        foreach( $this->frame as $group ) {
                
            // Each group should have any id
            if( ! isset($group['id']) || ! isset($group['sections']) || ! is_array($group['sections']) ) {
                continue;
            }
            
            foreach( $group['sections'] as $section ) {
                
                if( ! isset($section['id']) || ! isset($section['fields']) || ! is_array($section['fields']) )
                    continue;  
            
                // Loop through our fields and see if some have a CSS target defined
                foreach( $section['fields'] as $key => $field ) {

                    // A selector should be defined. A selector supports selector, size (for the background thumbnail size), max-width (for the max-width media query), property
                    if( ! isset($field['selector']) || ! isset($field['id']) || ! isset($field['type']) ) {
                        continue;
                    }

                    // Save the id per group so we can retrieve the values later.
                    $css_fields[$field['id']] = [
                        'selector'  => $field['selector'],
                        'type'      => $field['type']
                    ];

                    if( $hook == 'customize_save_after' ) {
                        $css_fields[$field['id']]['group']       = $group['id'];
                        $css_fields[$field['id']]['transport']   = isset($field['transport']) ? true : false;
                    }

                }
                
            }
            
            /**
             * Now, retrieve our values from the database, but ony if we have fieldswith a selector specified
             */
            if( ! isset($css_fields) ) {
                continue;
            }

            // Retrieve the actual values of our fields
            switch( $hook ) {
                case 'customize_save_after':
                    // Customizer panels with the option type are saved as an option with the panel id
                    if( isset($group['option']) && $group['option'] === 'option' ) {
                        $values = get_option($group['id']);
                    } else {
                        $values = isset($group['option']) ? get_option($group['option']) : get_theme_mod($group['id']);
                    }
                    break;
                case 'updated_option':
                    $values     = get_option($group['id']);
                    break; 
                case 'save_post':

                    // Single metaboxes
                    if( isset($group['single']) && $group['single'] && is_array($group['sections']) ) {
                        
                        $values = [];
                        foreach( $group['sections'] as $section ) {
                            
                            if( ! isset($section['fields']) || ! is_array($section['fields']) ) {
                                continue;    
                            }

                            foreach( $section['fields'] as $field ) {
                                
                                if( ! isset($field['id']) || ! isset($field['selector']) ) {
                                    continue;    
                                }

                                $values[$field['id']] = get_metadata( isset($group['type']) ? $group['type'] : 'post', $id, $field['id'], true );

                            }
                                
                        } 

                    // Default metaboxes
                    } else {
                        $values     = get_metadata( isset($group['type']) ? $group['type'] : 'post', $id, $group['id'], true );
                    }

                    break; 
                default:
                    $values = [];   
            } 
            
           

            /**
             * Loop again through our fields and see if we have values. 
             * If similar field ids exist in the same frame, only the first one can be used.
             */
            foreach( $css_fields as $field_ID => $field ) {

                if( isset( $values[$field_ID] ) && $values[$field_ID] ) {
                    $field['values'] = $values[$field_ID];
                }
                
                // Because we loop through all our frames looking for values, we might add the same field twice. 
                if( isset($this->fields[$field_ID]) ) {
                    continue;
                }

                $this->fields[$field_ID] = $field;

            }                 
            
        }

        // By now, we should have fields with styles
        if( ! isset($this->fields) || ! $this->fields ) {
            return;
        }
        
        // Formats the fields, an also strips unnecessary keys (at the given point)
        foreach( $this->fields as $field_ID => $field ) {     
            
            $this->format_field($field, $field_ID);

        }        
 
    }


   /**
     * Formats the css based upon a fields type values
     *
     * @param array    $field   The field type, including its values
     * @param string   $field_ID The string for the field id
     */
    private function format_field( $field, $field_ID ): void {
        
        // Default values;
        $uniques            = [];
        $properties         = [];
        $field['values']    = isset($field['values']) && $field['values'] ? $field['values'] : '';
        
        // Switch types
        switch( $field['type'] ) {
                
            // Background field
            case 'background':
                
                if( $field['values'] && is_array($field['values']) ) {
                
                    foreach( $field['values'] as $key => $content  ) {
                        
                        if( ! $content || ! is_scalar($content) || $key == 'upload' ) {
                            continue;
                        }

                        $properties['background-' . $key] = $content;

                    }

                    // Upload fields
                    if( isset($field['values']['upload']) && $field['values']['upload'] ) {

                        // Only uses the first one as media
                        $media  = explode( ',', (string) $field['values']['upload'] );
                        $src    = wp_get_attachment_image_url( intval($media[0]), isset($field['selector']['size']) ? $field['selector']['size'] : 'full' );

                        if( $src ) {
                            $properties['background-image'] = 'url("' . $src . '")';
                        }

                    }
                    
                } else {
                    $properties['background'] = $field['values'];
                }
                
                break;

            // Background field
            case 'background-properties': 

                if( $field['values'] && is_array($field['values']) ) {
                    foreach( ['repeat', 'attachment', 'size', 'position'] as $property ) {
                        
                        // Fields should have values
                        if( ! isset($field['values'][$property]) || ! $field['values'][$property] ) {
                            continue;
                        }

                        $properties['background-' . $property] = $field['values'][$property];

                    }
                } else {
                    $properties['background-repeat'] = $field['values']; // Default values
                }

                break;               
                
            // Boxshadow field    
            case 'boxshadow':
                
                $properties['box-shadow'] = '';

                if( ! is_array($field['values']) ) {
                    break;
                }

                // Only output a shadow if at least an offset, blur or spread is defined. Zero values are kept so the position of values remains correct.
                $lengths = [];
                $has_shadow = false;
                foreach( ['x', 'y', 'blur', 'spread'] as $bsp ) {
                    $length     = isset($field['values'][$bsp]) && is_numeric($field['values'][$bsp]) ? intval($field['values'][$bsp]) : 0;
                    $has_shadow = $has_shadow || $length;
                    $lengths[]  = $length . 'px';
                }

                if( ! $has_shadow ) {
                    break;
                }

                $properties['box-shadow'] = implode(' ', $lengths);

                if( ! empty($field['values']['color']) && is_scalar($field['values']['color']) ) {
                    $properties['box-shadow'] .= ' ' . $field['values']['color'];
                }

                if( ! empty($field['values']['type']) && is_scalar($field['values']['type']) ) {
                    $properties['box-shadow'] .= ' ' . $field['values']['type'];
                }
                
                break; 
                
            // Border field 
            case 'border':
                
                if( ! $field['values'] ) {
                    $properties['border'] = '';
                } else {
                
                    if( ! is_array($field['values']) ) {
                        $properties['border'] = '';
                    } elseif( isset($field['borders']) ) {

                        foreach( $field['values'] as $key => $values ) {
                            if( ! in_array($key, ['top', 'right', 'bottom', 'left']) || ! is_array($values) ) {
                                continue;
                            }
                            $properties['border-' . $key] = $this->format_border( $values );
                        }

                    } else {
                        $properties['border'] = $this->format_border( $field['values'] );
                    }
                    
                }
                
                break;
                    
            // Color picker field (including customizer)    
            case 'colorpicker':
                
                $properties['color'] = $field['values'];
                break;               
                
            // Dimensions field. Defaults to padding, but may be overwritten by custom properties within a field settings.
            case 'dimension':
            case 'dimensions':
                
                $properties['padding'] = '';
                
                if( ! $field['values'] ) {
                    $properties['padding'] = '';
                } else {
                
                    if( ! is_array($field['values']) ) {
                        $properties['padding'] = '';
                    } elseif( isset($field['borders']) ) {

                        foreach( $field['values'] as $key => $values ) {
                            if( is_array($values) && isset($values['amount']) && $values['amount'] && isset($values['unit']) && $values['unit'] ) {
                                $properties['padding'] .= $values['amount'] . $values['unit'] . ' ';
                            }
                        }

                        $properties['padding'] = rtrim($properties['padding']);

                    } elseif( isset($field['values']['amount']) && $field['values']['amount'] && isset($field['values']['unit']) && $field['values']['unit'] ) {
                        $properties['padding'] = $field['values']['amount'] . $field['values']['unit'];
                    }  
                    
                }
                
                break;
            
            // Media field (customizer)
            case 'media':
                
                if( ! $field['values'] || ! is_scalar($field['values']) ) {
                    break;
                }

                // Only uses the first one as media
                $media  = explode( ',', (string) $field['values'] );
                $src    = wp_get_attachment_image_url( intval($media[0]), isset($field['selector']['size']) ? $field['selector']['size'] : 'full' );
                
                if( $src ) {
                    $properties['background-image'] = 'url("' . $src . '")';     
                } 

                break;
           
            // Upload or image field (customizer)          
            case 'cropped-image':   
            case 'image':
            case 'upload':

                if( $field['values'] && is_scalar($field['values']) ) {
                    $properties['background-image'] = 'url("' . esc_url_raw($field['values']) . '")';
                }

                break;            
                
            // Typographic field
            case 'typography':
                
                if( ! $field['values'] || ! is_array($field['values']) ) {
                    $properties['font-family'] = '';
                } else {

                    // Retrieve the fonts from our framework of not set
                    if( ! isset($this->fonts) ) {
                        $this->fonts = Framework::$fonts;  
                    }                     
                
                    foreach( (array) $this->fonts as $fonts ) {
                        
                        foreach( (array) $fonts as $family => $font ) {
                            
                            // Family found!
                            if( isset($properties['font-family']) && $properties['font-family'] )
                                break;
                            
                            $properties['font-family'] = isset($field['values']['font']) && $family == $field['values']['font'] && isset($font['family']) ? $font['family'] : '';
                            
                        }
                       
                    }

                    // Add additional properties
                    if( ! empty($field['values']['size']['amount']) && isset($field['values']['size']['unit']) ) {
                        $properties['font-size']     = $field['values']['size']['amount'] . $field['values']['size']['unit'];
                    }

                    if( ! empty($field['values']['line_spacing']['amount']) && isset($field['values']['line_spacing']['unit']) ) {
                        $properties['line-height']   = $field['values']['line_spacing']['amount'] . $field['values']['line_spacing']['unit'];
                    }

                    if( isset($field['values']['font_weight']) && $field['values']['font_weight'] ) {
                        $properties['font-weight']   = $field['values']['font_weight'];
                    }

                    if( isset($field['values']['color']) && $field['values']['color'] ) {
                        $properties['color']         = $field['values']['color'];
                    }                

                    // Text styles
                    $styles = [
                        'italic'        => 'font-style', 
                        'line_through'  => 'text-decoration', 
                        'underline'     => 'text-decoration', 
                        'uppercase'     => 'text-transform', 
                        'text_align'    => 'text-align'
                    ];

                    foreach( $styles as $key => $property ) {
                        
                        if( ! isset($field['values'][$key]) ) {
                            continue;
                        }                        

                        if( ! $field['values'][$key] ) {
                            continue;
                        }

                        $properties[$property] = $key == 'text_align' ? $field['values'][$key] : str_replace( '_', '-', $key );

                    }
                    
                }
                
                break;
               
        }
        
        /**
         * If we have a custom string or array property for the CSS, we us it with the values from the properties
         * This thus only works with some of the fields which have single properties (box-shadow, dimensions, colorpicker, media, image, upload) and not all fields
         */
        if( isset($field['selector']['property']) && count($properties) == 1 ) {
            $values     = implode('', $properties);
            $properties = [];

            if( is_array($field['selector']['property']) ) {
                foreach( $field['selector']['property'] as $property ) {
                    $properties[$property] = $values;
                }
            } else {
                $properties[$field['selector']['property']] = $values;
            }
        }
        
        // Only unique properties. Similar properties are overwritten by the last one for the given selector.
        foreach($properties as $property => $value) {
            $uniques[$property] = $value;
        }

        // Save the final properties to the fields array. This is then later processed to output css.
        $this->fields[$field_ID]['properties'] = $uniques;
        
    }

    /**
     * Formats the values of a border field into a border shorthand
     *
     * @param   array   $values The values for the border, containing a width, style and color
     * @return  string  The border shorthand
     */
    private function format_border( array $values ): string {

        $amount = isset($values['width']['amount']) && is_scalar($values['width']['amount']) ? $values['width']['amount'] : '';
        $unit   = isset($values['width']['unit']) && is_scalar($values['width']['unit']) ? $values['width']['unit'] : '';
        $style  = isset($values['style']) && is_scalar($values['style']) ? $values['style'] : '';
        $color  = isset($values['color']) && is_scalar($values['color']) ? $values['color'] : '';

        return $amount . $unit . ' ' . $style . ' ' . $color;

    }

    /**
     * Sanitizes a css value, so it can not break out of a declaration, rule or style tag
     *
     * @param   mixed   $value  The css value
     * @return  string  The sanitized value
     */
    private static function sanitize_css_value( $value ): string {

        if( ! is_scalar($value) ) {
            return '';
        }

        return trim( str_replace( ['{', '}', '<', '>', ';'], '', (string) $value ) );

    }

    /**
     * Sanitizes a css selector or media query value, so it can not break out of a rule or style tag
     *
     * @param   mixed   $selector  The css selector
     * @return  string  The sanitized selector
     */
    private static function sanitize_css_selector( $selector ): string {

        if( ! is_scalar($selector) ) {
            return '';
        }

        return trim( str_replace( ['{', '}', '<', ';'], '', (string) $selector ) );

    }

    /**
     * Retrieves our css fields and properties from the database.
     * Also used in later functions (custom_fonts and customizer_JS) to load specific assets.
     */
    public function retrieve_fields(): void {

        /**
         * Load our customizer fields manually if we're previewing. 
         * This enables us to output JS binding functions even before these fields have been added
         * to the database, and also render this output before these fields have been saved.
         * 
         * Otherwise, we just load the values from the database
         */
        if( is_customize_preview() ) {
            $this->set_fields('customize_save_after');
            $this->fields       = isset($this->fields) && is_array($this->fields) ? $this->fields : [];
        } else {
            $customizerValues   = Framework::maybe_unserialize( get_option('wpcf_customizer_css_fields') );
            $this->fields       = is_array($customizerValues) ? $customizerValues : [];
        }

        /**
         * Loads our option page fields
         */
        $optionFrames = Framework::instance()->get('options');

        if( is_array($optionFrames) ) {
            foreach( $optionFrames as $page ) {
                $optionValues   = isset($page['id']) && $page['id'] ? Framework::maybe_unserialize( get_option('wpcf_options_css_fields_' . $page['id']) ) : [];
                $optionFields   = is_array($optionValues) ? $optionValues : [];
                $this->fields   = $optionFields + $this->fields; // Customizerfields precede over optionFields
            }
        }         

        /**
         * Loads the fields for singular templates
         */
        if( is_singular() && get_queried_object_id() ) {
            $metaValues     = get_post_meta( get_queried_object_id(), 'wpcf_singular_css_fields', true );
            $metaFields     = is_array($metaValues) ? $metaValues : [];
            $this->fields   = $metaFields + $this->fields;
        }

    }    
    
    /**
     * Retrieve values if we have css fields for them.
     */
    public function output_CSS(): void {

        // We should have fields with styles
        if( ! isset($this->fields) || ! $this->fields ) {
            return;            
        }
             
        $style      = '';
        
        // Loop through our fields that have CSS attributes and values
        foreach( $this->fields as $key => $field ) {
            
            $properties = '';            
            
            // Some fields are used in the customizer to update content. Those are skipped here.
            if( ! is_array($field) || ! isset($field['selector']) || isset($field['selector']['html']) || isset($field['selector']['attr']) ) {
                continue;
            }

            if( ! isset($field['properties']) || ! is_array($field['properties']) ) {
                continue;
            }

            // Only add the style if we have values for it 
            foreach( $field['properties'] as $property => $value ) {

                // Values may never break out of their declaration
                $property   = preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) $property );
                $value      = self::sanitize_css_value( $value );

                // Skip properties without value
                if( ! $value || ! $property ) {
                    continue;
                }

                $properties  .= $property . ':' . $value . ';';

            }
        
            // And save our styles with a filter, so developers can filter the style output if they want.
            $properties = apply_filters( 'wp_custom_fields_css_properties', $properties, $field ); 
            
            // If we don't have properties, go to the following field
            if( ! $properties ) {
                continue;
            }

            // If we have a media query for a maximum width
            if( isset($field['selector']['max-width'])  || isset($field['selector']['min-width']) ) {
                $value      = isset($field['selector']['max-width']) ? $field['selector']['max-width'] : $field['selector']['min-width'];
                $width      = isset($field['selector']['max-width']) ? 'max-width:' : 'min-width:';
                $style     .= '@media screen and (' . $width  . ' ' . str_replace( ['(', ')'], '', self::sanitize_css_selector($value) ) . ') {';
            }               
            
            // Add our styling accordingly.
            $selector   = self::sanitize_css_selector( isset( $field['selector']['selector'] ) ? $field['selector']['selector'] : $field['selector'] );            
            $style     .= $selector . '{' . $properties . '}';

            // Close our media query
            if( isset($field['selector']['max-width']) || isset($field['selector']['min-width']) ) {
                $style     .= '}';
            }             
            
        }
        
        // Filtered properties may never close the style tag
        $style = $style ? '<style type="text/css">' . str_ireplace( '</style', '<\/style', $style ) . '</style>' : '';
        
        echo $style;
        
    }
    
    /**
     * Determine the enqueueing of our custom fonts
     */
    public function custom_fonts(): void {
        
        // We should have fields with styles
        if( ! isset($this->fields) || ! $this->fields ) {
            return;            
        }
        
        $styles     = [];
        $weights    = [];
        
        // Build our styles.
        foreach( $this->fields as $field ) {
            
            // Only typographic fields are supported
            if( ! isset($field['type']) || $field['type'] != 'typography' || ! isset($field['values']) || ! is_array($field['values']) ) {
                continue;
            }

            // Retrieve the fonts from our framework
            if( ! isset($this->fonts) ) {
                $this->fonts = Framework::$fonts;  
            }              
            
            foreach( (array) $this->fonts as $key => $set ) {
                
                if( ! isset($field['values']['font']) || ! isset($set[$field['values']['font']]) ) {
                    continue;
                }
                
                // Google fonts. Supports multiple fonts.
                if( $key == 'google' ) {

                    // Font weights, grouped per font so we can support multiple fonts settings with the same fonts, but different weights.
                    $font_weights = isset($set[$field['values']['font']]['weights']) ? (array) $set[$field['values']['font']]['weights'] : [];
                    $font_styles  = isset($set[$field['values']['font']]['styles']) ? (array) $set[$field['values']['font']]['styles'] : [];

                    if( isset($field['values']['font_weight']) && $field['values']['font_weight'] && in_array($field['values']['font_weight'], $font_weights) ) {
                        $italic = isset($field['values']['italic']) && $field['values']['italic'] && in_array('italic', $font_styles) ? 'i' : '';
                        $weights[$field['values']['font']][] = $field['values']['font_weight'] . $italic; 
                    } else {
                        $weights[$field['values']['font']][] = 400;    
                    }
                    
                    /**
                     * Include all font weights overwrites previous weights
                     */
                    $italics = [];
                    $normals = [];
                    
                    // Normal fonts
                    if( isset($field['values']['load']['normal']) && $field['values']['load']['normal'] ) {
                        $normals = $font_weights;
                        
                        // Weights are merged because we might have another italic weight.
                        $weights[$field['values']['font']] = array_merge( $weights[$field['values']['font']], $normals ); 
                    }  

                    // Italic fonts, if available
                    if( isset($field['values']['load']['italic']) && $field['values']['load']['italic'] && in_array('italic', $font_styles) ) { 
                        foreach( $font_weights as $weight ) {
                            $italics[] = $weight . 'i'; 
                        }
                        
                        // Weights are merged because we might have another non-italic weight.
                        $weights[$field['values']['font']] = array_merge( $weights[$field['values']['font']], $italics ); 
                    }
                    
                    // Merge if we have them both
                    if( $normals && $italics ) {
                        $weights[$field['values']['font']] = array_merge( $normals, $italics );       
                    }
                    
                    // Our definite url. Updated if we have more loops....
                    $variants = implode(',', array_unique($weights[$field['values']['font']]) );
                    $styles[$field['values']['font']] = $set[$field['values']['font']]['name'] . ':' . $variants;
                 
                // Custom urls    
                } elseif( isset($set[$field['values']['font']]['url']) ) {    
                    $styles[$field['values']['font']] = $set[$field['values']['font']]['url'];
                }
            }
            
        }
        
        // Enqueue the styles.
        if( $styles ) {
            wp_enqueue_style( 'wp-custom-fields-fonts', 'https://fonts.googleapis.com/css?family=' . implode('|', $styles) );
        }
     
    }
    
    /**
     * Custom Javascript for Transported fields. For now, only works for fields with single values. But is quite awesome nevertheless. 
     */
    public function customizer_JS(): void {
        
        // Are we in the customizer preview?
        if( ! is_customize_preview() ) {
            return; 
        }   
        
        add_action('wp_footer', function() {
            
            // We should have fields
            if( ! isset($this->fields) || ! $this->fields ) {
                return;
            }
        
            $script = '';

            // Format our fields
            foreach( $this->fields as $id => $field ) {
                
                // The messages should be transported
                if( ! isset($field['transport']) || ! $field['transport'] ) {
                    continue;
                }
                
                $bind       = '';
                
                // The field should have properties, unless we have a content or attribute field
                if( ! empty($field['properties']) || isset($field['selector']['html']) || isset($field['selector']['attr']) ) {
                
                    // All dynamic strings are JSON encoded, so they can not break out of the script
                    $selector   = self::js_string( isset( $field['selector']['selector'] ) ? $field['selector']['selector'] : $field['selector'] );
                    $setting    = ( isset($field['group']) ? $field['group'] : '' ) . '[' . $id . ']';
                    
                    // The output might differ per field type
                    if( isset($field['selector']['html']) ) {
                        $target = 'html(newValue)';    
                    } elseif( isset( $field['selector']['attr']) ) {
                        $target = 'attr(' . self::js_string($field['selector']['attr']) . ', newValue)';
                    } elseif($field['properties']) {
                        $target = 'css(' . self::js_string(array_keys($field['properties'])[0]) . ', newValue)';
                    }

                    switch( $field['type'] ) {
                        case 'dimension':                       
                            $script .= 'wp.customize( ' . self::js_string($setting . '[unit]') . ', function( value ) {
                                value.bind( function( newValue ) {
                                    newValue = wp.customize( ' . self::js_string($setting . '[amount]') . ' )._value + newValue;
                                    $(' . $selector . ').' . $target . ';
                                } );
                            } );';
                            $script .= 'wp.customize( ' . self::js_string($setting . '[amount]') . ', function( value ) {
                                value.bind( function( newValue ) {
                                    newValue = newValue + wp.customize( ' . self::js_string($setting . '[unit]') . ' )._value;
                                    $(' . $selector . ').' . $target . ';
                                } );
                            } );';                             
                            break;
                        default:
                            $script .= 'wp.customize( ' . self::js_string($setting) . ', function( value ) {
                                value.bind( function( newValue ) {
                                    $(' . $selector . ').' . $target . ';
                                } );
                            } );';                      
                    }

                }

            }

            // Our bindings script
            if( $script ) {
                echo '<script type="text/javascript" id="wp-custom-fields-customizer-js">( function( $ ) {' . $script . '} )( jQuery );</script>';
            }
            
        }, 100);
     
    }

    /**
     * Encodes a value as a JavaScript string literal that can safely be used within inline scripts
     *
     * @param   mixed   $value  The value to encode
     * @return  string  The encoded string, including quotes
     */
    private static function js_string( $value ): string {
        $encoded = wp_json_encode( is_scalar($value) ? (string) $value : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
        return $encoded ? $encoded : '""';
    }    
    
}