<?php 
/** 
 * This class is responsible for controlling the display of the theme options page
 * 
 * @author Michiel
 * @since 1.0.0
 */
namespace MakeitWorkPress\WP_Custom_Fields;

// Bail if accessed directly
if ( ! defined( 'ABSPATH' ) )
    die;

class Options { 
    
    /**
     * Use our validation functions
     */
    use Validate;    
     
    /**
     * Contains the option values for each of the option pages
     * 
     * @var array
     * @access public
     */
    public $option_page;

    /**
     * Contains the location of the option page
     * 
     * @var string
     * @access public
     */
    public $location;    

    /**
     * Examines if we have validated
     * 
     * @var bool
     * @access public
     */
    public $validated = false;    
        
    /**
     * Constructor
     *
     * @param array $group The array with settings, sections and fields
     * @return WP_Error|void An WP Error if we encounter a configuration error, otherwise nothing
     */    
    public function __construct( $group = [] ) {

        // This can only be executed in admin context
        if( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Limiting access for network pages
        if ( isset($group['context']) && $group['context'] == 'network' && ! current_user_can( 'manage_network_options' ) ) {
            return;
        }

        $this->option_page  = $group;

        $allowed            = ['menu', 'submenu', 'dashboard', 'posts', 'media', 'links', 'pages', 'comments', 'theme', 'users', 'management', 'options'];
        $this->location     = isset( $this->option_page['location'] ) && in_array( $this->option_page['location'], $allowed ) ? $this->option_page['location'] : 'menu';
        
        // Validate our configurations and return if we don't
        switch( $this->location ) {
            case 'menu':
                $this->validated = $this->validate_configurations( $group, ['title', 'menu_title', 'capability', 'id', 'menu_icon', 'menu_position'] );
                break;
            case 'submenu':
                $this->validated = $this->validate_configurations( $group, ['title', 'menu_title', 'capability', 'id', 'slug'] );                         
                break;
            default:
                $this->validated = $this->validate_configurations( $group, ['title', 'menu_title', 'capability', 'id'] );       
        } 
        
        if( is_wp_error($this->validated) ) {
            return;
        }        

        $this->register_hooks();

    }
    
    /**
     * Register WordPress Hooks
     */
    protected function register_hooks() {

        if( isset($this->option_page['context']) && $this->option_page['context'] == 'network' ) {
            $this->option_page['action'] = isset($this->option_page['action']) ? $this->option_page['action'] : 'edit.php?action=wpcf_update';
            add_action( 'network_admin_menu', [$this, 'add_page'] );
            add_action( 'network_admin_menu', [$this, 'save_defaults'] );
            add_action( 'network_admin_edit_wpcf_update', [$this, 'save_network'] );
        } else {
            add_action( 'admin_init', [$this, 'add_settings'] );
            add_action( 'admin_menu', [$this, 'add_page'] );
        }

    }
    
    /**
     * Controls the display of the options page
     */
    public function add_page() {
  
        // Check if a proper ID is set and add a menu page
        if( ! isset($this->option_page['id']) || ! $this->option_page['id'] ) {
            return new \WP_Error( 'wrong', __( 'Your options configurations require an id.', 'wpcf' ) );
        } 
          
        $add_page   = 'add_' . $this->location . '_page';
        
        switch( $this->location ) {
            case 'menu':
                add_menu_page(
                    $this->option_page['title'], 
                    $this->option_page['menu_title'], 
                    $this->option_page['capability'], 
                    $this->option_page['id'], 
                    [$this, 'render_page'], 
                    $this->option_page['menu_icon'],
                    $this->option_page['menu_position']                
                );
                break;
            case 'submenu':
                add_submenu_page( 
                    $this->option_page['slug'], 
                    $this->option_page['title'], 
                    $this->option_page['menu_title'], 
                    $this->option_page['capability'], 
                    $this->option_page['id'], 
                    [$this, 'render_page'] 
                );                
                break;
            default:
                $add_page( 
                    $this->option_page['title'], 
                    $this->option_page['menu_title'], 
                    $this->option_page['capability'], 
                    $this->option_page['id'], 
                    [$this, 'render_page'] 
                );                 
        }

    }    
    
    /**
     * Adds the settings using the settings api
     */
    public function add_settings() {
    
        // Check if a proper ID is set
        if( ! isset($this->option_page['id']) || empty($this->option_page['id']) )
            return;

        // Register the setting so it can be retrieved under a single option name. Sanitization is done on field level and executed by the sanitize method.
        register_setting( $this->option_page['id'] . '_group', $this->option_page['id'], ['sanitize_callback' => [$this, 'sanitize']] );

        // Saves the default values of fields, so they are also available before the option page is saved for the first time
        $this->save_defaults();

        if( ! isset($this->option_page['sections']) || ! is_array($this->option_page['sections']) ) {
            return;
        }

        foreach( $this->option_page['sections'] as $section ) {

            if( ! isset($section['id']) || empty($section['id']) )
                continue;                

            // Add the settings sections. We use a custom function for displaying the sections
            add_settings_section( $section['id'], isset($section['title']) ? $section['title'] : '', [$this, 'renderSection'], $this->option_page['id'] );

            if( ! isset($section['fields']) || ! is_array($section['fields']) ) {
                continue;
            }

            // Add the settings per field
            foreach($section['fields'] as $field) {

                if( ! isset($field['id']) )
                    continue;

                add_settings_field( $field['id'], isset($field['title']) ? $field['title'] : '', [$this, 'renderField'], $this->option_page['id'], $section['id'] );

            }                        

        }
        
    }
    
    
    /**
     * Renders the option page
     * 
     * @parram array $args The arguments passed to this callback.
     */
    public function render_page( $args ) {

        // Again, check the access for users
        if( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wpcf' ), 403 );
            return;
        }

        // Limiting access for network pages
        if ( isset($this->option_page['context']) && $this->option_page['context'] == 'network' && ! current_user_can( 'manage_network_options' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wpcf' ), 403 );
            return;
        }        
                        
        $page_ID                        = $this->option_page['id'];
        $values                         = isset($this->option_page['context']) && $this->option_page['context'] == 'network' ? get_site_option( $page_ID ) : get_option( $page_ID );
        
        $frame                          = new Frame( $this->option_page, $values );
        $frame->option_props['action']  = isset($this->option_page['action']) ? $this->option_page['action'] : 'options.php';
        $frame->type                    = 'options';

        // Network pages handle errors differently
        if ( isset($this->option_page['context']) && $this->option_page['context'] == 'network' ) {
            if( isset($_GET['wpcf-action']) ) {
                $this->add_network_error_message($this->option_page, sanitize_key($_GET['wpcf-action']));
            }
        }

        // Errors - they are already implemented automatically at option screens.
        $screen                 = get_current_screen();
        if( ! $screen || $screen->parent_base != 'options-general' ) {
            ob_start();
            settings_errors( $page_ID ); 
            $frame->option_props['errors'] = ob_get_clean();
        }

        /**
         * Buttons
         */
        $labels = [
            'save'      => isset($this->option_page['labels']['save']) ? $this->option_page['labels']['save'] : __( 'Save Settings', 'wpcf' ),
            'reset'     => isset($this->option_page['labels']['reset']) ? $this->option_page['labels']['reset'] : __( 'Reset All Settings', 'wpcf' ),
            'restore'   => isset($this->option_page['labels']['restore']) ? $this->option_page['labels']['restore'] : __( 'Restore Section', 'wpcf' )
        ];

        // Save Button
        ob_start();
        submit_button( $labels['save'], 'primary button-hero wp-custom-fields-save', $page_ID . '_save', false );
        $frame->option_props['save_button']             = ob_get_clean();

        ob_start();
        submit_button( $labels['save'], 'primary button-hero wp-custom-fields-save', $page_ID . '_save_bottom', false );
        $frame->option_props['save_button_bottom']      = ob_get_clean();


        /**
         * Pressing enter in a field submits the form with its first submit button, which would be the restore button.
         * This hidden save button comes first in the form, so enter always saves the settings.
         */
        $frame->option_props['default_button'] = '<button type="submit" class="wpcf-default-submit" name="' . esc_attr($page_ID . '_save') . '" value="1" tabindex="-1" aria-hidden="true">' . esc_html($labels['save']) . '</button>';

        // Restoring and resetting can't be undone, so these need to be confirmed
        $confirm = [
            'restore'   => isset($this->option_page['labels']['restore_confirm']) ? $this->option_page['labels']['restore_confirm'] : __( 'Are you sure you want to restore the default settings of this section? Your current settings in this section will be lost.', 'wpcf' ),
            'reset'     => isset($this->option_page['labels']['reset_confirm']) ? $this->option_page['labels']['reset_confirm'] : __( 'Are you sure you want to reset all settings to their defaults? All your current settings will be lost.', 'wpcf' )
        ];

        // Restore Button
        ob_start();
        submit_button( $labels['restore'], 'delete button-hero wp-custom-fields-reset-section', $page_ID . '_restore', false, ['data-wpcf-confirm' => $confirm['restore']] );
        $frame->option_props['restore_button']          = ob_get_clean();

        // Restore Button
        ob_start();
        submit_button( $labels['restore'], 'delete button-hero wp-custom-fields-reset-section', $page_ID . '_restore_bottom', false, ['data-wpcf-confirm' => $confirm['restore']] );
        $frame->option_props['restore_button_bottom']   = ob_get_clean();        

 
        // Reset Button
        ob_start();
        submit_button( $labels['reset'], 'delete button-hero wp-custom-fields-reset', $page_ID . '_reset', false, ['data-wpcf-confirm' => $confirm['reset']] );
        $frame->option_props['reset_button']            = ob_get_clean();       

        // Setting Fields
        ob_start();
        settings_fields( $page_ID . '_group' );
        $frame->settings_fields         = ob_get_clean();

        // Render our options page;
        $frame->render();
        
        return; 
 
    }  
    
    /**
     * Handles the saving of options within network admin pages
     * 
     * Could also be converted to a generic save function if we incorporate update_option
     */
    public function save_network() {

        // All network option pages share the same action, so only handle the request that is meant for this page
        if( ! $this->is_submitted() ) {
            return;
        }

        // Checks the security nonce
        check_admin_referer( $this->option_page['id'] . '_group-options');

        // Checks if the user has the correct capabilities
        if( ! current_user_can( 'manage_network_options' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to save data.', 'wpcf' ), 403 );
            return;
        }

        // Sanitizes the $_POST global variable and saves the site option
        $values = $this->sanitize(); 
        update_site_option( $this->option_page['id'], $values);

        // Determines our slug to display custom error messages for network pages
        if( isset($_POST[$this->option_page['id'] . '_restore']) ) {
            $action = 'restore';
        } elseif( isset($_POST[$this->option_page['id'] . '_reset']) ) {
            $action = 'reset';
        } elseif( isset($_POST['import_submit']) ) {
            $action = 'import';
        } else {
            $action = 'update';
        }

        // Redirects back to the given page
        $page = 'admin.php';
        wp_safe_redirect( add_query_arg( 'wpcf-action', $action, network_admin_url( $page . '?page=' . rawurlencode($this->option_page['id']) ) ) );
        
        // Exits
        exit();        

    }
    
    /**
     * Function for sanitizing the saved data. Hooks upon sanitizing the option directly.
     * The submitted option page is formatted from the $_POST data. If the option is updated programmatically (with update_option),
     * the given value is returned untouched, as it is not related to a submitted form.
     *
     * @param   mixed $value The value as passed by the sanitize_option filter
     * @return  mixed The sanitized value
     */
    public function sanitize( $value = null ) {

        if( ! $this->is_submitted() ) {
            return $value;
        }
        
        return $this->format( $this->option_page, $_POST, 'options' );

    }

    /**
     * Saves the default values of fields to the database.
     * If the option does not exist yet, it is created with the default values. If it exists, only the defaults of fields
     * without a saved value (such as fields that are added later on) are added. Saved values are never overwritten.
     */
    public function save_defaults(): void {

        // Never interfere with a submitted option page, as the submitted values are saved
        if( ! isset($this->option_page['id']) || $this->is_submitted() || ! self::should_save_defaults($this->option_page, 'options') ) {
            return;
        }

        $defaults = self::get_default_values( $this->option_page );

        if( ! $defaults ) {
            return;
        }

        $id         = $this->option_page['id'];
        $network    = isset($this->option_page['context']) && $this->option_page['context'] == 'network';
        $current    = $network ? get_site_option( $id, null ) : get_option( $id, null );

        // The option does not exist yet
        if( $current === null ) {

            if( $network ) {
                add_site_option( $id, $defaults );
                return;
            }

            add_option( $id, $defaults );

            // Adding an option does not trigger the updated_option hook, so we generate the styling for our default values manually
            Styling::instance()->save_fields( $id, 'updated_option' );
            return;

        }

        $values = self::merge_default_values( $current, $defaults );

        if( $values === false ) {
            return;
        }

        // The styling is updated through the updated_option hook
        $network ? update_site_option( $id, $values ) : update_option( $id, $values );

    }

    /**
     * Checks if the current request submits this specific option page
     *
     * @return bool
     */
    private function is_submitted(): bool {
        return isset($_POST['option_page']) && is_string($_POST['option_page']) && wp_unslash($_POST['option_page']) === $this->option_page['id'] . '_group';
    }
    
    /**
     * Renders a section, as possible callback for do_settings_sections. Not used at the moment as everything is rendered in a single frame.
     */
    public function renderSection() {}
    
    /**
     * Renders a field, as possible callback for do_settings_fields. Not used at the moment as everything is rendered in a single frame.
     */
    public function renderField() {}

    
}