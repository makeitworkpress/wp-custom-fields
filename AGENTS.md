# AGENTS.md: instructions for AI agents and contributors

WP Custom Fields (`MakeitWorkPress\WP_Custom_Fields`) is an options framework that many existing **themes and plugins** depend on. It adds:

- option pages
- metaboxes for posts, terms and users
- customizer fields

It can also output the saved values as front-end CSS.

**The most important rule:** never break backwards compatibility. Public classes, methods, hooks, handles, option/meta keys, field configuration keys and HTML field names must keep working exactly as before. If a fix needs a behavioural change, make it additive, opt-in or strictly a bug/security fix, and document it.

## Repository layout

```
src/
  Base.php            Per-class singleton base (instance(), register_hooks(), $actions/$filters)
  Framework.php       Entry point: constants, configuration filters, frame creation, asset enqueueing,
                      return_dependency_class(), maybe_unserialize() (safe, no objects)
  Frame.php           Prepares a frame (sections and fields) and renders templates/frame.php
  Options.php         Option pages (Settings API) and network option pages
  Meta.php            Post, term and user metaboxes, including relational select fields
  Customizer.php      Customizer panels, sections, settings and controls
  Styling.php         Generates and outputs CSS from fields with a `selector`, loads Google fonts, customizer preview JS
  Validate.php        Trait: format() and sanitization of all field types, settings messages
  Field.php           Interface for fields: render( array $field ): void, configurations(): array
  Fields/*.php        Field types (class name = ucfirst(type))
  Fields/Customizer/  Custom WP_Customize_Control classes
  config/             scripts.php, styles.php (asset registration), fonts.php, icons.php (data)
  templates/          frame.php, nothing.php
  assets/js/          TypeScript source (bundled into public/js/wpcf.js)
  assets/less/        LESS source (compiled into public/css/wp-custom-fields.min.css)
public/               Built assets and vendor libraries (select2, flatpickr, alpha-color-picker, font-awesome)
build.mjs             Build script (esbuild + less)
```

## Backwards-compatibility contract (do not rename or remove)

### Classes and methods
- `Framework::instance( $params )`
- `->get( $type )`, `->add( $type, $values )`, `->edit( ... )`
- `Framework::$icons`, `Framework::$fonts`
- `Framework::return_dependency_class()`, `->enqueue()`, `->enqueue_styles()`, `->is_framework_screen()`
- `Styling::instance()`, `->save_fields( $key, $hook )`
- The `Validate` trait methods: `format()`, `add_error_message()`, `add_network_error_message()`, `sanitize_customizer_field()`, `validate_configurations()`, `get_default_values()`, `should_save_defaults()`, `merge_default_values()`
- `save_defaults()` on `Options`, `Meta` and `Customizer`
- The `Field` interface
- Every field class (`Fields\Input`, `Fields\Select`, …) and its static `render()` / `configurations()`

### Filters
- `wp_custom_fields_icons`, `wp_custom_fields_fonts`
- `wp_custom_fields_frames`, `wp_custom_fields_frame_{type}`
- `wp_custom_fields_field_class`, `wp_custom_fields_field_form`
- `wp_custom_fields_sanitized_value`, `wpcf_code_field_allowed_tags`
- `wp_custom_fields_css_properties`
- `wp_custom_fields_{type}_config` (for each field type)
- `wp_custom_fields_select_field_js`, `wp_custom_fields_code_field_js`, `wp_custom_fields_datepicker_field_js`, `wp_custom_fields_location_field_js`
- `wp_custom_fields_displayed_icon`
- `wp_custom_fields_save_defaults` (`$save, $frame, $type`)
- `wp_custom_fields_load_assets` (`$load, $screen`)

### Actions
- `wcf_before_field`, `wcf_after_field`

### Constants
- `WP_CUSTOM_FIELDS_ASSETS_URL`, `WP_CUSTOM_FIELDS_PATH`, `GOOGLE_MAPS_KEY`

### Script handles
- `alpha-color-picker`
- `wp-custom-fields-js`, localized as `wpcf` with `ajaxUrl`, `debug` and `nonce` (nonce action `wp-custom-fields`)
- `google-maps-js`, `flatpicker-js`, `flatpicker-i18n-nl`, `select2-js`

### Style handles
- `wpcf-css` (main stylesheet), `wpcf-material-css`, `wpcf-font-awesome-css`, `wpcf-flatpicker-css`, `wpcf-select2-css`, and the core `wp-color-picker`
- These were prefixed `wpc-` before, the prefix of WP Components, and `wpc-css` clashed with the WP Components stylesheet. Always use the `wpcf-` prefix for handles in this library.
- `wp-custom-fields-fonts` (front-end)

### Built files
- `public/js/wpcf.js`
- `public/css/wp-custom-fields.min.css`

### Stored data
| Key | What it stores |
| --- | --- |
| option `{options page id}` | Option page values (network pages use site options) |
| meta `{metabox id}` | Grouped metabox values |
| meta `{field id}` | Metabox values when `single => true` |
| theme mod or option `{customizer id}` | Customizer values |
| `wpcf_options_css_fields_{id}`, `wpcf_customizer_css_fields` (options) | Generated CSS fields |
| `wpcf_singular_css_fields` (post meta) | Generated CSS fields for a single post |
| transient `wp_custom_fields_current_section_{id}` | The active tab |

Stored value formats must stay the same. Two examples:
- Media values are comma separated ids with a trailing comma (`"5,9,"`).
- Option values are saved from the slashed `$_POST` data.

### Form and request names
- Hidden input `wp_custom_fields_section_{id}`
- Buttons `{id}_save`, `{id}_restore`, `{id}_reset`. A hidden `{id}_save` button (`default_button`) is the first submit button of the form, so pressing enter saves instead of restoring. Restore and reset buttons have a `data-wpcf-confirm` text, confirmed in `options.layout.ts`.
- Import fields `import_value` / `import_submit`
- Metabox nonce `wp-custom-fields-metaboxes-{id}`, posted as `wp-custom-fields-metaboxes-nonce-{id}`
- Settings group `{id}_group`
- Network save action `wpcf_update`

### Other contract items
- **Field configuration keys:** `id`, `type`, `title`, `description`, `default`, `columns`, `class`, `dependency`, `selector`, `labels`, `options`, `multiple`, `subtype`, `relational`, `object`, `source`, etc.
- **CSS classes:** classes prefixed with `wpcf-` that are used by themes, the JS or the LESS.
- **Text domain:** the code uses `wpcf`.

## Admin assets

`Framework::enqueue()` runs on `admin_enqueue_scripts` and `customize_controls_enqueue_scripts`. The customizer never fires `admin_enqueue_scripts`.
- **Scripts** are registered on every admin screen and enqueued by frames and fields when they render.
- **Styles** are registered and enqueued only when `is_framework_screen()` is true, or when a `Frame` is constructed.
- **Keep registration lazy.** Registering handles only where they are used avoids claiming them on screens where other plugins or themes might register the same handle. WordPress ignores a second registration of a handle, so the first registration wins.
- **New screen types:** when you add a new kind of frame, extend `is_framework_screen()`.

## Default values

Configured `default` values are saved to the database. They are only ever added for missing keys and never overwrite saved values:

| Frame | Method | Hook | When |
| --- | --- | --- | --- |
| Option pages | `Options::save_defaults()` | `admin_init` (via `add_settings`), `network_admin_menu` for network pages | Every admin request; skipped while the page itself is being submitted |
| Post metaboxes | `Meta::save_defaults()` | `save_post` (priority 5, before CSS generation) | New posts of the metabox `screen` post types |
| Term metaboxes | `Meta::save_defaults()` | `created_{taxonomy}` | New terms |
| User metaboxes | `Meta::save_defaults()` | `user_register` | New users |
| Customizer | `Customizer::save_defaults()` | `customize_save_after` (priority 10, before Styling at 20) | After a save |

Fields without a `default` and relational fields are skipped. To opt out, set `'save_defaults' => false` on the frame, or use the `wp_custom_fields_save_defaults` filter.

## Security rules

1. **Escape late, on output.**
   - Use `esc_attr()` for attributes, `esc_html()` for text, `esc_textarea()` for `<textarea>` content and `esc_url()` for URLs.
   - Use `esc_attr( wp_json_encode() )` for JSON in `data-*` attributes.
   - Never echo configuration or saved values raw. Developer-provided labels are escaped too.
   - Default labels that intentionally contain markup (for example the repeatable `add`/`remove` labels) are the only exception.
2. **Never instantiate objects from stored or user data.**
   - Use `Framework::maybe_unserialize()`, or `unserialize( $value, ['allowed_classes' => false] )`.
   - Never use `maybe_unserialize()` or plain `unserialize()` on values that may come from users (this includes imports).
3. **Check capabilities on the object level when saving:** `edit_post`, `edit_term` or `edit_user` with the object id, in addition to the existing generic checks. Also check the nonce for every form.
4. **Sanitize everything in `Validate::sanitize_field()`.**
   - Guard every array access, because input can be any shape (string, array or missing). A missing guard is a fatal `TypeError` on PHP 8.
   - `script`/`style` tags in the code field are only allowed for users with `unfiltered_html`.
5. **Keep generated CSS and JS inert.**
   - Strip `{ } < > ;` from CSS values. Selectors may not contain `{ } < ;`.
   - Use `wp_json_encode()` for any string placed inside inline JavaScript.
6. **AJAX buttons:** the Button field posts to a developer's `wp_ajax_{action}` handler with the `wpcf.nonce` (action `wp-custom-fields`). Handlers must call `check_ajax_referer( 'wp-custom-fields', 'nonce' )` and check capabilities. The response `data` is inserted as HTML.
7. **Datepicker:** the `date-format` data attribute is intentionally not applied in JS. Values have always been stored as unix timestamps (`U`), and applying it would make existing values unreadable.
8. **Option pages:** `Options::sanitize()` only formats `$_POST` when that specific settings group is submitted. Programmatic `update_option()` calls keep their value.

## Coding conventions

- PHP 7.1+ compatible, and must run on PHP 8.x without warnings. WordPress polyfills `str_contains`; do not use PHP 8-only syntax.
- Code style: follow the existing 4-space indentation, `if( ... ) {` spacing and doc blocks on every method.
- New behaviour must be optional through a configuration key or filter, with a default that keeps the old behaviour.
- Fields: add a class in `src/Fields/` implementing `Field`. Its `configurations()` must return `type` and `defaults` and run them through `wp_custom_fields_{type}_config`. Add sanitization in `Validate`.
- TypeScript:
  - Every module receives the framework element and must scope its queries and listeners to it. Several frameworks can exist on one page, and `FieldsModule` is executed again for new repeatable groups.
  - Modules are wrapped in a `try/catch` in `fields.module.ts`, so a missing library never breaks the other fields.

## Build and verification

```bash
npm install
npm run build      # production: minified public/js/wpcf.js and public/css/wp-custom-fields.min.css
npm run dev        # watch mode with inline sourcemaps (also available as: npm run bundle)
npm run typecheck  # tsc, no emit
```

- **Always run `npm run build` before committing.** The built files are committed, because consumers use the repository directly. Never commit a watch build, because it contains sourcemaps and is not minified.
- **Lint PHP:** `find src -name '*.php' -exec php -l {} \;`
- **Behaviour check:** there is no automated test suite. When changing rendering or sanitization, compare the rendered HTML and the output of `format()` before and after, using a small script that loads WordPress. The output may only differ where a fix was intended.
- **Manual testing:** test in a WordPress install with an option page, a post metabox (single and grouped), a term and user metabox, the customizer, and relational and repeatable fields.
