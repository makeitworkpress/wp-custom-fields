# wp-custom-fields-framework
The wp custom fields framework is an options framework for WordPress aimed at speeding-up plug-in and theme development. 

It can be used to add custom fields to various locations. This allows you to add fields to many locations in the WordPress back-end, and enable users to modify additional data. 

In addition, WP Custom Fields can output the data stored in these fields to css styles.

## Installation
For the installation procedure, look into [the Wiki of this Repository](https://github.com/makeitworkpress/wp-custom-fields/wiki)!

## Adding option pages, custom metaboxes and customizer fields
WP Custom Fields allows you to:
* Add amazing **custom option pages** in the admin dashboard
* Add awesome **custom metaboxes** to posts, taxonomies and users
* Add (custom) **customizer fields** and panels
* Easily develop custom integrations, fields and extensions for adding information to WordPress
* Have relational metaboxes, which can have two way connections between posts from the same post type, terms from the same taxonomies and users
* Output data to css styles on the front-end.

How to do this? Look into [the Wiki of this Repository](https://github.com/makeitworkpress/wp-custom-fields/wiki)!

## Requirements
* PHP 7.1 or higher (PHP 8.x is supported)
* WordPress 5.9 or higher

## Default values
A field's `default` value is shown in the field, and it is also saved to the database. This means `get_option()`, `get_post_meta()`, `get_term_meta()`, `get_user_meta()` and `get_theme_mod()` return the defaults before anything has been saved by hand. Generated CSS for fields with a `selector` includes these defaults too.

* **Option pages:** when an administrator loads the admin, a missing option is created with the default values. The defaults of fields added later are added to an existing option.
* **Metaboxes:** defaults are saved when a new post, term or user is created. For posts, this only applies to post types in the metabox `screen`. Existing objects get their values when they are saved.
* **Customizer:** after the customizer is saved, the defaults of untouched fields are stored as well.

Values that are already saved, including values that were deliberately emptied, are never overwritten. Relational fields are skipped. To disable this, add `'save_defaults' => false` to an option page, metabox or customizer configuration, or use the filter:

```php
add_filter( 'wp_custom_fields_save_defaults', function( $save, $frame, $type ) {
    return $type === 'options' ? $save : false; // $type is options, post, term, user or customizer
}, 10, 3 );
```

## Option page buttons
Option pages have a save button, a restore button (which restores the default values of the current section) and a reset button (which resets all settings). Restoring and resetting ask for a confirmation first, and pressing enter in a field always saves the settings. The texts can be changed in the `labels` of the option page configuration:

```php
'labels' => [
    'save'            => __('Save Settings', 'textdomain'),
    'restore'         => __('Restore Section', 'textdomain'),
    'restore_confirm' => __('Restore the default settings of this section?', 'textdomain'),
    'reset'           => __('Reset All Settings', 'textdomain'),
    'reset_confirm'   => __('Reset all settings to their defaults?', 'textdomain'),
],
```

## Admin assets
The framework's styles are only loaded on screens where it is used:
* option pages
* post edit screens of the post types in a metabox `screen`
* term edit screens of a metabox `taxonomy`
* user profile screens
* the customizer, when customizer fields are configured

The style handles use the `wpcf-` prefix: `wpcf-css`, `wpcf-material-css`, `wpcf-font-awesome-css`, `wpcf-flatpicker-css` and `wpcf-select2-css`. They were prefixed `wpc-` before, and `wpc-css` clashed with the WP Components stylesheet. If your theme dequeues one of the old `wpc-` handles, use the new `wpcf-` name instead.

Scripts are registered on every admin screen, but they are only enqueued when a frame or field is rendered. A frame rendered on any other screen enqueues the styles itself.

To load the assets on additional screens, use the `wp_custom_fields_load_assets` filter:

```php
add_filter( 'wp_custom_fields_load_assets', function( $load, $screen ) {
    return $load || ( $screen && $screen->id === 'my-custom-screen' );
}, 10, 2 );
```

## Security
WP Custom Fields escapes all output and sanitizes all saved values per field type. It also checks capabilities for the specific post, term or user that is being saved, and nonces for every form. Some behaviour worth knowing:

* **Imports.** Imported settings (the export field) are decoded without creating PHP objects, and are sanitized like regular input.
* **Code field.** It only keeps `<script>` and `<style>` tags for users with the `unfiltered_html` capability. Use the `wpcf_code_field_allowed_tags` filter to adjust the allowed tags.
* **Generated CSS.** Values from fields with a `selector` are stripped of characters that could break out of a CSS declaration or the `<style>` tag.
* **Relational fields.** Relations are only written to existing posts, terms or users of the configured source that the current user may edit.
* **Button field.** It posts to your own `wp_ajax_{action}` handler, sending `data` and a `nonce`. Your handler must verify both the nonce and the user's capabilities: `check_ajax_referer( 'wp-custom-fields', 'nonce' )` and `current_user_can( ... )`. The response `data` is shown as HTML, so escape anything that isn't trusted.

## Development
The JavaScript (TypeScript) and LESS sources live in `src/assets`. The compiled files in `public/` are committed, so the framework works without a build step.

```bash
npm install
npm run build      # Builds the minified public/js/wpcf.js and public/css/wp-custom-fields.min.css
npm run dev        # Watches and rebuilds with sourcemaps (also: npm run bundle)
npm run typecheck  # Type-checks the TypeScript sources
```

Node.js 20 or higher is required. Contributors and AI agents should read [AGENTS.md](AGENTS.md) first: it lists the backwards-compatibility contract (hooks, handles, keys and field names) and the security rules.

## Author & Usage
WP Custom Fields is maintained by Michiel from [Make it WorkPress](https://makeitwork.press/scripts/wp-custom-fields/). For usage and installation, please visit [the Wiki of this Repository](https://github.com/makeitworkpress/wp-custom-fields/wiki)
