<?php
/**
 * Main admin styles class with custom color scheme support
 */

namespace PublishPress\Capabilities;

defined('ABSPATH') || exit;

require_once __DIR__ . '/admin-styles-api.php';

class PP_Capabilities_Admin_Styles
{
    use AdminStylesApi;

    private static $instance = null;

    public $settings = [];
    public $defaults = [];
    private $current_role = '';

    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new PP_Capabilities_Admin_Styles();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_action('init', [$this, 'init']);
    }

    public function init()
    {
        if (!pp_capabilities_feature_enabled('admin-styles')) {
            return;
        }

        $this->defaults = [
            // WordPress Builtin Features
            'admin_color_scheme' => 'fresh',
            'admin_font_family' => '',
            'admin_font_size' => '',
            'admin_font_size_unit' => 'px',
            'admin_typography' => [
                'headings' => [
                    'font_family' => '',
                    'font_size' => '',
                    'font_size_unit' => 'px',
                ],
                'body_text' => [
                    'font_family' => '',
                    'font_size' => '',
                    'font_size_unit' => 'px',
                ],
                'links' => [
                    'font_family' => '',
                    'font_size' => '',
                    'font_size_unit' => 'px',
                ],
                'admin_menu' => [
                    'font_family' => '',
                    'font_size' => '',
                    'font_size_unit' => 'px',
                ],
                'admin_bar' => [
                    'font_family' => '',
                    'font_size' => '',
                    'font_size_unit' => 'px',
                ],
                'form_fields' => [
                    'font_family' => '',
                    'font_size' => '',
                    'font_size_unit' => 'px',
                ],
                'buttons' => [
                    'font_family' => '',
                    'font_size' => '',
                    'font_size_unit' => 'px',
                ],
            ],
            'admin_custom_footer_text' => '',

            // Custom CSS based features
            'hide_color_scheme_ui' => false,
            'force_role_settings' => false,
            'admin_replace_howdy' => '',

            // Image based features
            'admin_logo' => '',
            'admin_favicon' => '',

            // Custom color scheme settings
            'custom_scheme_base' => '',
            'custom_scheme_text' => '',
            'custom_scheme_highlight' => '',
            'custom_scheme_notification' => '',
            'custom_scheme_background' => '',
            'custom_scheme_name' => '',

            // Element-specific colors
            'element_colors' => [
                'links' => [
                    'link_default' => '',
                    'link_hover' => '',
                    'link_delete' => '',
                    'link_trash' => '',
                    'link_spam' => '',
                    'link_inactive' => ''
                ],
                'tables' => [
                    'table_header_bg' => '',
                    'table_header_text' => '',
                    'table_row_bg' => '',
                    'table_row_color' => '',
                    'table_row_hover_bg' => '',
                    'table_border' => '',
                    'table_alt_row_bg' => '',
                    'table_alt_row_color' => ''
                ],
                'forms' => [
                    'input_border' => '',
                    'input_focus_border' => '',
                    'input_background' => '',
                    'input_text' => '',
                    'input_placeholder' => ''
                ],
                'buttons' => [
                    'button_primary_bg' => '',
                    'button_primary_text' => '',
                    'button_primary_hover_bg' => '',
                    'button_secondary_bg' => '',
                    'button_secondary_text' => '',
                    'button_secondary_hover_bg' => ''
                ],
                'admin_menu' => [
                    'menu_bg' => '',
                    'menu_text' => '',
                    'menu_icon' => '',
                    'menu_hover_bg' => '',
                    'menu_hover_text' => '',
                    'menu_current_bg' => '',
                    'menu_current_text' => '',
                    'menu_submenu_bg' => '',
                    'menu_submenu_text' => ''
                ],
                'admin_bar' => [
                    'adminbar_bg' => '',
                    'adminbar_text' => '',
                    'adminbar_icon' => '',
                    'adminbar_hover_bg' => '',
                    'adminbar_hover_text' => ''
                ],
                'dashboard_widgets' => [
                    'widget_bg' => '',
                    'widget_border' => '',
                    'widget_header_bg' => '',
                    'widget_title_text' => '',
                    'widget_body_text' => '',
                    'widget_link' => '',
                    'widget_link_hover' => ''
                ]
            ],

            // Version for cache busting
            'custom_scheme_version' => 0
        ];

        // Get current role from URL or default
        global $capsman;
        $this->current_role = isset($_GET['role']) ? sanitize_key($_GET['role']) : '';
        if (empty($this->current_role) && !empty($capsman)) {
            $this->current_role = $capsman->get_last_role();
        }

        // Load settings for current role
        $this->load_settings_for_role($this->current_role);

        // Register all custom schemes
        add_action('admin_init', [$this, 'register_all_custom_schemes'], 1);

        // Form submission handler
        add_action('admin_init', [$this, 'handle_form_submission']);

        // Apply settings
        $this->apply_settings();

        // Admin interface hooks
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
    }

    /**
     * Get merged settings for a user based on all their roles
     */
    private function get_user_settings($user_roles)
    {
        $all_role_settings = $this->getRoleSettings();

        // Start with global settings
        $user_settings = $this->defaults;

        // Define which settings should be overridden by roles
        $override_settings = [
            'admin_color_scheme',
            'admin_font_family',
            'admin_font_size',
            'admin_font_size_unit',
            'admin_typography',
            'admin_custom_footer_text',
            'hide_color_scheme_ui',
            'force_role_settings',
            'admin_replace_howdy',
            'admin_logo',
            'admin_favicon'
        ];

        // Check each role in reverse order (last role wins for conflicting settings)
        foreach (array_reverse($user_roles) as $role) {
            if (isset($all_role_settings[$role])) {
                $role_setting = $all_role_settings[$role];

                // Only override if the role has a non-empty/non-default value
                foreach ($override_settings as $key) {
                    if (isset($role_setting[$key])) {
                        // For checkboxes, check if true
                        if (
                            in_array($key, [
                                'hide_color_scheme_ui',
                                'force_role_settings'
                            ])
                        ) {
                            if (!empty($role_setting[$key])) {
                                $user_settings[$key] = $role_setting[$key];
                            }
                        }
                        // For text/color fields, check if not empty
                        elseif (!empty($role_setting[$key])) {
                            $user_settings[$key] = $role_setting[$key];
                        }
                    }
                }
            }
        }

        return $user_settings;
    }


    /**
     * Apply admin styles for specific settings
     */
    public function apply_admin_styles_for_settings($settings)
    {
        $css = '';
        $global_typography_selectors = $this->get_global_typography_selectors();
        $global_selector_string = implode(",\n                ", $global_typography_selectors);

        // Custom admin logo
        if (!empty($settings['admin_logo'])) {
            $logo_url = esc_url($settings['admin_logo']);

            $css .= '
                /* Hide the entire WordPress logo icon container */
                #wpadminbar #wp-admin-bar-wp-logo > .ab-item .ab-icon {
                    display: none !important;
                }

                /* Use the parent menu item as logo container */
                #wpadminbar #wp-admin-bar-wp-logo > .ab-item {
                    background-image: url("' . $logo_url . '") !important;
                    background-position: center center !important;
                    background-size: 20px 20px !important;
                    background-repeat: no-repeat !important;
                    min-width: 20px !important;
                    min-height: 32px !important;
                    padding: 0 7px !important;
                    position: relative !important;
                }

                /* Add overlay to hide any remaining dashicon */
                #wpadminbar #wp-admin-bar-wp-logo > .ab-item:after {
                    content: "" !important;
                    position: absolute !important;
                    top: 0 !important;
                    left: 0 !important;
                    right: 0 !important;
                    bottom: 0 !important;
                    background: inherit !important;
                    z-index: 1 !important;
                }

                /* Ensure the dashicon text is hidden */
                #wpadminbar #wp-admin-bar-wp-logo > .ab-item .screen-reader-text {
                    display: none !important;
                }

                /* Mobile */
                @media screen and (max-width: 782px) {
                    #wpadminbar #wp-admin-bar-wp-logo > .ab-item {
                        background-size: 26px 26px !important;
                        min-width: 30px !important;
                        min-height: 46px !important;
                        padding: 0 10px !important;
                    }
                }
            ';
        }

        if (!empty($settings['admin_font_family'])) {
            $font_family = $settings['admin_font_family'];

            $css .= "\n                " . $global_selector_string . " {\n                    font-family: " . $font_family . " !important;\n                }\n            ";
        }

        if (!empty($settings['admin_font_size'])) {
            $font_size = $this->format_admin_font_size_value($settings['admin_font_size'] ?? '');

            if (!empty($font_size)) {
                $css .= "\n                " . $global_selector_string . " {\n                    font-size: " . $font_size . " !important;\n                }\n            ";
            }
        }

        if (!empty($settings['admin_typography']) && is_array($settings['admin_typography'])) {
            $typography_selectors = $this->get_typography_target_selectors();

            foreach ($typography_selectors as $target_key => $selectors) {
                if (empty($settings['admin_typography'][$target_key]) || !is_array($settings['admin_typography'][$target_key])) {
                    continue;
                }

                $target_settings = $settings['admin_typography'][$target_key];
                $selector_string = implode(",\n                ", $selectors);

                if (!empty($target_settings['font_family'])) {
                    $css .= "\n                " . $selector_string . " {\n                    font-family: " . $target_settings['font_family'] . " !important;\n                }\n            ";
                }

                if (!empty($target_settings['font_size'])) {
                    $target_font_size = $this->format_admin_font_size_value($target_settings['font_size'] ?? '');

                    if (!empty($target_font_size)) {
                        $css .= "\n                " . $selector_string . " {\n                    font-size: " . $target_font_size . " !important;\n                }\n            ";
                    }
                }
            }
        }

        // Apply custom CSS
        if (!empty($css)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS values are sanitized while the stylesheet is generated.
            echo '<style id="pp-capabilities-admin-styles">' . $css . '</style>';
        }
    }

    /**
     * Apply color scheme filters for specific settings
     */
    private function apply_color_scheme_filters_for_settings($settings)
    {
        // If force role settings is enabled, always override
        if (!empty($settings['force_role_settings'])) {
            add_filter('get_user_option_admin_color', function ($color_scheme) use ($settings) {
                return $settings['admin_color_scheme'];
            }, 999);
            return;
        }

        // If a specific color scheme is set and not 'fresh', apply it
        if (!empty($settings['admin_color_scheme']) && $settings['admin_color_scheme'] !== 'fresh') {
            add_filter('get_user_option_admin_color', function ($color_scheme) use ($settings) {
                return $settings['admin_color_scheme'];
            }, 999);
        }
    }

    /**
     * Custom footer text for specific settings
     */
    public function custom_footer_text_for_settings($text, $settings)
    {

        if (!empty($settings['admin_custom_footer_text'])) {
            return wp_kses_post($settings['admin_custom_footer_text']);
        }

        return $text;
    }

    /**
     * Replace "Howdy" text for specific settings
     */
    public function replace_howdy_text_for_settings($translated, $text, $domain, $settings)
    {
        if ('default' === $domain && 'Howdy, %s' === $text && !empty($settings['admin_replace_howdy'])) {
            $current_user = wp_get_current_user();
            if ($current_user->display_name) {
                return sprintf($settings['admin_replace_howdy'] . ', %s', $current_user->display_name);
            }
        }
        return $translated;
    }

    /**
     * Add favicon for specific settings
     */
    public function add_favicon_for_settings($settings)
    {
        echo '<link rel="icon" href="' . esc_url($settings['admin_favicon']) . '" sizes="32x32" />' . "\n";
        echo '<link rel="icon" href="' . esc_url($settings['admin_favicon']) . '" sizes="192x192" />' . "\n";
        echo '<link rel="apple-touch-icon" href="' . esc_url($settings['admin_favicon']) . '" />' . "\n";
        echo '<meta name="msapplication-TileImage" content="' . esc_url($settings['admin_favicon']) . '" />' . "\n";
    }

    /**
     * Read role settings as arrays so invalid stored data cannot break style saves.
     *
     * @since 2.53.0
     */
    private function getRoleSettings(): array
    {
        $roleSettings = get_option('pp_capabilities_admin_styles_roles', []);

        if (is_string($roleSettings)) {
            $roleSettings = pp_capabilities_safe_unserialize($roleSettings);
        }

        if (!is_array($roleSettings)) {
            return [];
        }

        return array_filter($roleSettings, 'is_array');
    }

    /**
     * Load settings for a specific role
     */
    public function load_settings_for_role($role)
    {
        // Get all role settings
        $all_role_settings = $this->getRoleSettings();

        // Get settings for this specific role
        if (isset($all_role_settings[$role])) {
            $this->settings = wp_parse_args($all_role_settings[$role], $this->defaults);
        } else {
            // Fallback to global settings
            $this->settings = $this->defaults;
        }

        return $this->settings;
    }

    /**
     * Generate CSS URL for custom style
     */
    private function generate_custom_style_url($style_slug, $style = [])
    {
        $stored_style_slug = (string) $style_slug;
        $style_slug = sanitize_key($style_slug);

        if (empty($style_slug)) {
            return '';
        }

        if (empty($style)) {
            $custom_styles = $this->get_custom_styles();
            if (isset($custom_styles[$stored_style_slug])) {
                $style = $custom_styles[$stored_style_slug];
            } else {
                $style = isset($custom_styles[$style_slug]) ? $custom_styles[$style_slug] : [];
            }
        }

        $css_url = $this->get_generated_custom_style_url($style_slug, $style);

        if (empty($css_url) && !empty($style)) {
            $style = $this->generate_custom_style_css_file($style_slug, $style);
            $css_url = $this->get_generated_custom_style_url($style_slug, $style);

            if (!empty($css_url) && !empty($style['css_file'])) {
                $custom_styles = $this->get_custom_styles();
                $option_style_slug = isset($custom_styles[$stored_style_slug]) ? $stored_style_slug : $style_slug;

                if (isset($custom_styles[$option_style_slug])) {
                    $custom_styles[$option_style_slug]['css_file'] = $style['css_file'];
                    $custom_styles[$option_style_slug]['css_file_hash'] = $style['css_file_hash'];
                    $custom_styles[$option_style_slug]['css_file_updated'] = $style['css_file_updated'];
                    $this->save_custom_styles($custom_styles);
                }
            }
        }

        $version = (isset($style['custom_scheme_version']) ? $style['custom_scheme_version'] : time());

        if (!empty($css_url)) {
            return add_query_arg('ver', $version, $css_url);
        }

        $plugin_url = plugin_dir_url(__FILE__);

        return $plugin_url . 'admin-styles-css.php?ppc_custom_scheme=1&ppc_custom_style=' . urlencode($style_slug) . '&css_ver=' . $version;
    }

    /**
     * Get uploads directory data for generated admin style CSS files.
     */
    private function get_admin_styles_upload_dir()
    {
        $uploads = wp_upload_dir(null, false);

        if (!empty($uploads['error'])) {
            return false;
        }

        $relative_dir = 'publishpress/capabilities/admin-styles';

        $upload_dir = [
            'path' => trailingslashit($uploads['basedir']) . $relative_dir,
            'url' => trailingslashit($uploads['baseurl']) . $relative_dir,
            'relative_dir' => $relative_dir,
        ];

        return apply_filters('pp_capabilities_admin_styles_upload_dir', $upload_dir, $uploads);
    }

    /**
     * Generate the stable CSS file name for a custom admin style.
     */
    private function get_custom_style_css_file_name($style_slug, $css = '')
    {
        $style_slug = sanitize_key($style_slug);
        $file_name = $style_slug;

        if ($css !== '') {
            $file_name .= '-' . substr(md5($css), 0, 12);
        }

        return sanitize_file_name($file_name . '.css');
    }

    /**
     * Initialize the WordPress filesystem API.
     */
    private function init_wp_filesystem()
    {
        global $wp_filesystem;

        if (!empty($wp_filesystem)) {
            return true;
        }

        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        return WP_Filesystem();
    }

    /**
     * Load the reusable CSS generator functions.
     */
    private function load_custom_style_css_generator()
    {
        if (!function_exists('ppc_generate_custom_scheme_css')) {
            if (!defined('PPC_ADMIN_STYLES_CSS_LIBRARY')) {
                define('PPC_ADMIN_STYLES_CSS_LIBRARY', true);
            }

            require_once __DIR__ . '/admin-styles-css.php';
        }

        return function_exists('ppc_generate_custom_scheme_css');
    }

    /**
     * Build the color array expected by the CSS generator.
     */
    private function get_custom_style_css_colors($style)
    {
        return [
            'base' => $style['custom_scheme_base'] ?? '',
            'text' => $style['custom_scheme_text'] ?? '',
            'highlight' => $style['custom_scheme_highlight'] ?? '',
            'notification' => $style['custom_scheme_notification'] ?? '',
            'background' => $style['custom_scheme_background'] ?? '',
            'element_colors' => (isset($style['element_colors']) && is_array($style['element_colors'])) ? $style['element_colors'] : [],
            'advanced_rules' => (isset($style['advanced_rules']) && is_array($style['advanced_rules'])) ? $style['advanced_rules'] : [],
        ];
    }

    /**
     * Generate a physical CSS file for a custom admin style.
     */
    private function generate_custom_style_css_file($style_slug, $style)
    {
        $style_slug = sanitize_key($style_slug);

        if (empty($style_slug) || empty($style) || !$this->load_custom_style_css_generator()) {
            return $style;
        }

        $upload_dir = $this->get_admin_styles_upload_dir();

        if (empty($upload_dir) || !wp_mkdir_p($upload_dir['path']) || !$this->init_wp_filesystem()) {
            return $style;
        }

        global $wp_filesystem;

        $css = ppc_generate_custom_scheme_css($this->get_custom_style_css_colors($style));
        $css_hash = substr(md5($css), 0, 12);
        $file_name = $this->get_custom_style_css_file_name($style_slug, $css);

        if (empty($file_name) || validate_file($file_name) !== 0) {
            return $style;
        }

        $file_path = trailingslashit($upload_dir['path']) . $file_name;
        $current_file = !empty($style['css_file']) ? sanitize_file_name(wp_basename($style['css_file'])) : '';
        $file_exists = $wp_filesystem->exists($file_path);
        $file_exists = apply_filters('pp_capabilities_admin_styles_css_file_exists', $file_exists, $file_path, $style_slug, $file_name, $style, $upload_dir);

        if ($current_file === $file_name && !empty($style['css_file_hash']) && $style['css_file_hash'] === $css_hash && $file_exists) {
            return $style;
        }

        $chmod = defined('FS_CHMOD_FILE') ? FS_CHMOD_FILE : 0644;

        if ($wp_filesystem->put_contents($file_path, $css, $chmod) && $wp_filesystem->exists($file_path)) {
            $style['css_file'] = $file_name;
            $style['css_file_hash'] = $css_hash;
            $style['css_file_updated'] = current_time('timestamp');
            $this->delete_custom_style_css_files($style_slug, $style, $file_name);
        } else {
            unset($style['css_file'], $style['css_file_hash'], $style['css_file_updated']);
            $this->delete_custom_style_css_files($style_slug, $style);
        }

        return $style;
    }

    /**
     * Get the URL for a generated custom admin style CSS file.
     */
    private function get_generated_custom_style_url($style_slug, $style)
    {
        $upload_dir = $this->get_admin_styles_upload_dir();

        if (empty($upload_dir)) {
            return '';
        }

        $file_name = !empty($style['css_file'])
            ? sanitize_file_name(wp_basename($style['css_file']))
            : $this->get_custom_style_css_file_name($style_slug);

        if (empty($file_name) || validate_file($file_name) !== 0) {
            return '';
        }

        $file_path = trailingslashit($upload_dir['path']) . $file_name;

        $file_exists = false;

        if ($this->init_wp_filesystem()) {
            global $wp_filesystem;

            $file_exists = $wp_filesystem->exists($file_path);
        }

        $file_exists = apply_filters('pp_capabilities_admin_styles_css_file_exists', $file_exists, $file_path, $style_slug, $file_name, $style, $upload_dir);

        if (!$file_exists) {
            return '';
        }

        $css_url = trailingslashit($upload_dir['url']) . $file_name;

        return apply_filters('pp_capabilities_admin_styles_css_url', $css_url, $style_slug, $file_name, $style, $upload_dir);
    }

    /**
     * Delete generated CSS files for a custom admin style.
     */
    private function delete_custom_style_css_files($style_slug, $style = [], $preserve_file = '')
    {
        $style_slug = sanitize_key($style_slug);
        $upload_dir = $this->get_admin_styles_upload_dir();

        if (empty($style_slug) || empty($upload_dir)) {
            return;
        }

        $files = [$this->get_custom_style_css_file_name($style_slug)];

        if (!empty($style['css_file'])) {
            $files[] = sanitize_file_name(wp_basename($style['css_file']));
        }

        if ($this->init_wp_filesystem()) {
            global $wp_filesystem;

            $dirlist = $wp_filesystem->dirlist($upload_dir['path']);
            $prefix = preg_quote(sanitize_file_name($style_slug), '/');

            if (is_array($dirlist)) {
                foreach (array_keys($dirlist) as $file_name) {
                    if (preg_match('/^' . $prefix . '(-[a-f0-9]{8,32})?\.css$/', $file_name)) {
                        $files[] = sanitize_file_name($file_name);
                    }
                }
            }
        }

        $base_path = wp_normalize_path(trailingslashit($upload_dir['path']));

        $preserve_file = !empty($preserve_file) ? sanitize_file_name(wp_basename($preserve_file)) : '';

        foreach (array_unique(array_filter($files)) as $file_name) {
            if (!empty($preserve_file) && $file_name === $preserve_file) {
                continue;
            }

            if (validate_file($file_name) !== 0) {
                continue;
            }

            $file_path = trailingslashit($upload_dir['path']) . $file_name;
            $normalized_path = wp_normalize_path($file_path);

            if (strpos($normalized_path, $base_path) === 0 && is_file($file_path)) {
                wp_delete_file($file_path);
            }
        }
    }

    /**
     * Generate missing custom admin style CSS files and persist their metadata.
     */
    private function ensure_custom_styles_css_files($custom_styles = [])
    {
        if (empty($custom_styles)) {
            $custom_styles = $this->get_custom_styles();
        }

        if (empty($custom_styles) || !is_array($custom_styles)) {
            return [];
        }

        $updated = false;

        foreach ($custom_styles as $stored_style_slug => $style) {
            if (empty($style) || !is_array($style)) {
                continue;
            }

            $style_slug = sanitize_key($stored_style_slug);

            if (empty($style_slug)) {
                continue;
            }

            $generated_style = $this->generate_custom_style_css_file($style_slug, $style);

            if (!empty($generated_style['css_file']) && (
                empty($style['css_file'])
                || empty($style['css_file_hash'])
                || $generated_style['css_file'] !== $style['css_file']
                || $generated_style['css_file_hash'] !== $style['css_file_hash']
            )) {
                $custom_styles[$stored_style_slug] = $generated_style;
                $updated = true;
            }
        }

        if ($updated) {
            $this->save_custom_styles($custom_styles);
        }

        return $custom_styles;
    }

    /**
     * Apply settings based on current user's roles
     */
    private function apply_settings()
    {
        // Get current user and their roles
        $current_user = wp_get_current_user();
        $user_roles = $current_user->roles;

        if (empty($user_roles)) {
            return;
        }

        // Get merged settings for all user roles
        $user_settings = $this->get_user_settings($user_roles);

        // Apply admin styles via CSS
        add_action('admin_head', function () use ($user_settings) {
            $this->apply_admin_styles_for_settings($user_settings);
        }, 1);

        add_action('login_head', function () use ($user_settings) {
            $this->apply_admin_styles_for_settings($user_settings);
        });

        // Hide color scheme UI from user profiles if enabled
        if (!empty($user_settings['hide_color_scheme_ui'])) {
            add_action('admin_head-profile.php', [$this, 'hide_color_scheme_ui']);
            add_action('admin_head-user-edit.php', [$this, 'hide_color_scheme_ui']);
        }

        // Determine which color scheme filter to apply
        $this->apply_color_scheme_filters_for_settings($user_settings);

        // Custom footer text (with removal option)
        add_filter('admin_footer_text', function ($text) use ($user_settings) {
            return $this->custom_footer_text_for_settings($text, $user_settings);
        }, 9999);

        // Replace "Howdy" text
        if (!empty($user_settings['admin_replace_howdy'])) {
            add_filter('gettext', function ($translated, $text, $domain) use ($user_settings) {
                return $this->replace_howdy_text_for_settings($translated, $text, $domain, $user_settings);
            }, 10, 3);
        }

        // Add favicon
        if (!empty($user_settings['admin_favicon'])) {
            add_action('admin_head', function () use ($user_settings) {
                $this->add_favicon_for_settings($user_settings);
            });
            add_action('login_head', function () use ($user_settings) {
                $this->add_favicon_for_settings($user_settings);
            });
        }
    }

    /**
     * Hide color scheme UI from user profile pages
     */
    public function hide_color_scheme_ui()
    {
        ?>
        <style type="text/css">
            .user-admin-color-wrap,
            tr.user-admin-color-wrap,
            .user-admin-color-options,
            .user-admin-color-wrap+.description {
                display: none !important;
            }
        </style>
        <?php
    }

    /**
     * Handle form submission
     */
    public function handle_form_submission()
    {

        // Only process if it's our form submission
        if (!isset($_POST['_wpnonce']) || !isset($_POST['page']) || $_POST['page'] !== 'pp-capabilities-admin-styles') {
            return;
        }

        // Check for our specific form submissions
        $is_custom_style_submit = isset($_POST['custom_style_action']) && in_array($_POST['custom_style_action'], ['save', 'delete']);
        $is_admin_styles_submit = isset($_POST['admin-styles-submit']) || isset($_POST['admin-styles-all-submit']);

        if (!$is_custom_style_submit && !$is_admin_styles_submit) {
            return;
        }

        // Verify nonce
        if (!wp_verify_nonce(wp_unslash($_REQUEST['_wpnonce']), 'pp-capabilities-admin-styles')) {
            wp_die('<strong>' . esc_html__('Security check failed.', 'capability-manager-enhanced') . '</strong>');
        }

        // Check permissions
        if ((!is_multisite() || !is_super_admin()) && !current_user_can('administrator') && !current_user_can('manage_capabilities_admin_styles')) {
            wp_die('<strong>' . esc_html__('You do not have permission to manage admin styles.', 'capability-manager-enhanced') . '</strong>');
        }

        // Handle custom style save/delete
        if ($is_custom_style_submit) {
            $this->handle_custom_style_action();

            $redirect_url = add_query_arg([
                'page' => 'pp-capabilities-admin-styles',
                'settings-updated' => 'true',
                'role' => isset($_POST['ppc-admin-styles-role']) ? sanitize_text_field($_POST['ppc-admin-styles-role']) : ''
            ], admin_url('admin.php'));
            wp_safe_redirect($redirect_url);
            exit;
        }

        // Handle regular admin styles save
        if ($is_admin_styles_submit) {
            // Get the target role
            $target_role = isset($_POST['ppc-admin-styles-role']) ? sanitize_key($_POST['ppc-admin-styles-role']) : '';
            // Check if saving for all roles
            $save_for_all = isset($_POST['admin-styles-all-submit']);
            // Get settings from POST
            $settings = isset($_POST['settings']) ? (array) wp_unslash($_POST['settings']) : [];
            // Ensure all general and element color fields are copied from element_colors/general and element_colors/* tabs
            if (!empty($settings['element_colors'])) {
                // Copy general tab colors
                if (!empty($settings['element_colors']['general'])) {
                    $gen = $settings['element_colors']['general'];
                    foreach (['custom_scheme_base','custom_scheme_text','custom_scheme_highlight','custom_scheme_notification','custom_scheme_background','custom_scheme_name'] as $key) {
                        if (isset($gen[$key])) {
                            $settings[$key] = $gen[$key];
                        }
                    }
                }
                // Copy all element color tabs
                foreach ($settings['element_colors'] as $tab => $colors) {
                    if ($tab === 'general') continue;
                    foreach ($colors as $color_key => $color_val) {
                        if (!isset($settings['element_colors'][$tab][$color_key]))  {
                            continue;
                        }
                        $settings['element_colors'][$tab][$color_key] = $color_val;
                    }
                }
            }
            // Update version timestamp
            $settings['custom_scheme_version'] = time();
            // Sanitize settings
            $settings = $this->sanitize_settings($settings);
            // Save role
            if (!empty($target_role)) {
                $this->set_current_role($target_role);
            }

            if ($save_for_all) {
                $all_roles = wp_roles()->role_names;
                $role_settings = $this->getRoleSettings();
                foreach (array_keys($all_roles) as $role_name) {
                    $role_settings[$role_name] = $settings;
                }
                update_option('pp_capabilities_admin_styles_roles', $role_settings);
            } else {
                if (empty($target_role)) {
                    wp_die('<strong>' . esc_html__('No role specified.', 'capability-manager-enhanced') . '</strong>');
                }
                $role_settings = $this->getRoleSettings();
                $role_settings[$target_role] = $settings;
                update_option('pp_capabilities_admin_styles_roles', $role_settings);
                if ($target_role === $this->current_role) {
                    $this->settings = $settings;
                }
            }
            $this->load_settings_for_role($target_role ?: $this->current_role);
            $this->register_all_custom_schemes();
            $redirect_url = admin_url('admin.php?page=pp-capabilities-admin-styles');
            if (!empty($target_role)) {
                $redirect_url = add_query_arg('role', $target_role, $redirect_url);
            }
            set_transient('ppc_admin_styles_saved_' . get_current_user_id(), 'true', 30);
            wp_safe_redirect($redirect_url);
            exit;
        }
    }


    /**
     * Handle custom style actions (save, delete)
     */
    private function handle_custom_style_action()
    {
        $action = sanitize_key(wp_unslash($_POST['custom_style_action']));

        if ($action === 'save') {
            $style_name = isset($_POST['custom_style_name']) ? sanitize_text_field(wp_unslash($_POST['custom_style_name'])) : '';
            $style_slug = isset($_POST['custom_style_slug']) ? sanitize_key(wp_unslash($_POST['custom_style_slug'])) : '';

            // Validate that name is not empty
            if (empty(trim($style_name))) {
                $redirect_url = admin_url('admin.php?page=pp-capabilities-admin-styles');
                if (isset($_POST['ppc-admin-styles-role']) && !empty($_POST['ppc-admin-styles-role'])) {
                    $redirect_url = add_query_arg('role', sanitize_text_field(wp_unslash($_POST['ppc-admin-styles-role'])), $redirect_url);
                }

                // Set transient for error message
                set_transient('ppc_custom_style_error_' . get_current_user_id(), 'empty_style_name', 30);

                wp_safe_redirect($redirect_url);
                exit;
            }

            // Handle user custom styles
            $custom_styles = $this->get_custom_styles();

            // Generate slug if not provided or if it's 'new'
            if (empty($style_slug) || $style_slug === 'new') {
                $style_slug = $this->generate_unique_slug($style_name, $custom_styles);
            }

            // Ensure slug has our prefix
            if (strpos($style_slug, 'ppc-custom-style-') !== 0) {
                $style_slug = 'ppc-custom-style-' . $style_slug;

                // Re-check uniqueness with new prefix
                $style_slug = $this->generate_unique_slug($style_slug, $custom_styles);
            }


            if (!defined('PUBLISHPRESS_CAPS_PRO_VERSION')
                && count($custom_styles) > 0
                && !isset($custom_styles[$style_slug])
            ) {
                // Free user are not allowed to add more than one custom admin styles
                $redirect_url = admin_url('admin.php?page=pp-capabilities-admin-styles');
                if (isset($_POST['ppc-admin-styles-role']) && !empty($_POST['ppc-admin-styles-role'])) {
                        $redirect_url = add_query_arg('role', sanitize_text_field(wp_unslash($_POST['ppc-admin-styles-role'])), $redirect_url);
                }

                wp_safe_redirect($redirect_url);
                exit;
            }

            // Get custom style colors
            $custom_style = [
                'name' => $style_name,
                'custom_scheme_base' => sanitize_hex_color(wp_unslash($_POST['custom_style_custom_scheme_base'] ?? '')),
                'custom_scheme_text' => sanitize_hex_color(wp_unslash($_POST['custom_style_custom_scheme_text'] ?? '')),
                'custom_scheme_highlight' => sanitize_hex_color(wp_unslash($_POST['custom_style_custom_scheme_highlight'] ?? '')),
                'custom_scheme_notification' => sanitize_hex_color(wp_unslash($_POST['custom_style_custom_scheme_notification'] ?? '')),
                'custom_scheme_background' => sanitize_hex_color(wp_unslash($_POST['custom_style_custom_scheme_background'] ?? '')),
                'element_colors' => [],
                'advanced_rules' => [],
                'custom_scheme_version' => time(),
                'template_color_version' => 1,
                'created' => current_time('mysql')
            ];

            // Extract element colors
            $element_tabs = $this->get_element_color_tabs();
            foreach ($element_tabs as $tab_key => $tab_data) {
                if ($tab_key === 'general') {
                    // General colors are already handled above
                    continue;
                }

                $custom_style['element_colors'][$tab_key] = [];

                foreach ($tab_data['colors'] as $color_key => $color_config) {
                    $post_key = 'custom_style_' . $color_key;
                    $color_value = isset($_POST[$post_key]) ? sanitize_hex_color(wp_unslash($_POST[$post_key])) : '';
                    $custom_style['element_colors'][$tab_key][$color_key] = $color_value;
                }
            }

            $custom_style['advanced_rules'] = $this->sanitize_advanced_rules(
                isset($_POST['custom_style_advanced_rules']) ? (array) wp_unslash($_POST['custom_style_advanced_rules']) : []
            );

            $custom_style = $this->generate_custom_style_css_file($style_slug, $custom_style);

            // Save custom style and move to top
            if (isset($custom_styles[$style_slug])) {
                unset($custom_styles[$style_slug]);
            }
            $custom_styles = array_merge([$style_slug => $custom_style], $custom_styles);
            $this->save_custom_styles($custom_styles);

            // Update the color scheme selection to use this new custom style if it's selected
            if (isset($_POST['settings']['admin_color_scheme']) && $_POST['settings']['admin_color_scheme'] === 'new') {
                $_POST['settings']['admin_color_scheme'] = $style_slug;
            }

            // Ensure the new custom style is active for the selected role
            $target_role = isset($_POST['ppc-admin-styles-role']) ? sanitize_key($_POST['ppc-admin-styles-role']) : '';
            if (!empty($target_role)) {
                $role_settings = $this->getRoleSettings();
                $role_settings[$target_role] = isset($role_settings[$target_role]) && is_array($role_settings[$target_role])
                    ? $role_settings[$target_role]
                    : [];
                $role_settings[$target_role]['admin_color_scheme'] = $style_slug;
                update_option('pp_capabilities_admin_styles_roles', $role_settings);
                if ($target_role === $this->current_role) {
                    $this->settings['admin_color_scheme'] = $style_slug;
                }
            }

            // Redirect
            $redirect_url = admin_url('admin.php?page=pp-capabilities-admin-styles');
            if (isset($_POST['ppc-admin-styles-role']) && !empty($_POST['ppc-admin-styles-role'])) {
                    $redirect_url = add_query_arg('role', sanitize_text_field(wp_unslash($_POST['ppc-admin-styles-role'])), $redirect_url);
            }

            // Set transient for success message
            set_transient('ppc_custom_style_saved_' . get_current_user_id(), $style_name, 30);

            wp_safe_redirect($redirect_url);
            exit;

        } elseif ($action === 'delete' && isset($_POST['custom_style_slug'])) {
            $style_slug = sanitize_key($_POST['custom_style_slug']);

            if (!empty($style_slug)) {
                $custom_styles = $this->get_custom_styles();

                if (isset($custom_styles[$style_slug])) {
                    $style_name = $custom_styles[$style_slug]['name'];
                    $this->delete_custom_style_css_files($style_slug, $custom_styles[$style_slug]);
                    unset($custom_styles[$style_slug]);
                    $this->save_custom_styles($custom_styles);

                    // If the deleted style was selected in settings, reset to default
                    if (isset($_POST['settings']['admin_color_scheme']) && $_POST['settings']['admin_color_scheme'] === $style_slug) {
                        $_POST['settings']['admin_color_scheme'] = 'fresh';
                    }

                    // Redirect
                    $redirect_url = admin_url('admin.php?page=pp-capabilities-admin-styles');
                    if (isset($_POST['ppc-admin-styles-role']) && !empty($_POST['ppc-admin-styles-role'])) {
                    $redirect_url = add_query_arg('role', sanitize_text_field(wp_unslash($_POST['ppc-admin-styles-role'])), $redirect_url);
                    }

                    set_transient('ppc_custom_style_deleted_' . get_current_user_id(), $style_name, 30);

                    wp_safe_redirect($redirect_url);
                    exit;
                }
            }
        }
    }

    public function set_current_role($role_name)
    {
        global $current_user;

        if ($role_name && !empty($current_user) && !empty($current_user->ID)) {
            update_option("capsman_last_role_{$current_user->ID}", $role_name);
        }
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook)
    {

        if ($hook !== 'capabilities_page_pp-capabilities-admin-styles') {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style('wp-color-picker');

        $asset_suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

        // Enqueue CSS
        wp_enqueue_style(
            'pp-capabilities-admin-styles',
            plugin_dir_url(__FILE__) . "assets/css/admin-styles{$asset_suffix}.css",
            [],
            CAPSMAN_VERSION
        );

        if (!defined('PUBLISHPRESS_CAPS_PRO_VERSION')) {
            wp_enqueue_style(
                'pp-capabilities-admin-core',
                plugin_dir_url(CME_FILE) . "includes-core/admin-core{$asset_suffix}.css",
                [],
                PUBLISHPRESS_CAPS_VERSION,
                'all'
            );
        }

        // Enqueue JavaScript
        wp_enqueue_script(
            'pp-capabilities-admin-styles',
            plugin_dir_url(__FILE__) . "assets/js/admin-styles{$asset_suffix}.js",
            ['jquery', 'wp-color-picker'],
            CAPSMAN_VERSION,
            true
        );

        $color_schemes = $this->get_color_schemes_data();
        $custom_styles = $this->ensure_custom_styles_css_files($this->get_custom_styles());

        // Localize script
        wp_localize_script('pp-capabilities-admin-styles', 'ppCapabilitiesAdminStyles', [
            'nonce' => wp_create_nonce('pp_capabilities_admin_styles'),
            'adminUrl' => admin_url('admin.php?page=pp-capabilities-admin-styles'),
            'moduleUrl' => plugin_dir_url(__FILE__),
            'colorSchemes' => $color_schemes,
            'customStyles' => $custom_styles,
            'customStylesCounts' => is_array($custom_styles) ? count($custom_styles) : 0,
            'styleTemplates' => $this->get_style_templates(),
            'proInstalled' => defined('PUBLISHPRESS_CAPS_PRO_VERSION') ? 1 : 0,
            'labels' => [
                'selectImage' => __('Select Image', 'capability-manager-enhanced'),
                'useImage' => __('Use this Image', 'capability-manager-enhanced'),
                'saving' => __('Saving...', 'capability-manager-enhanced'),
                'saved' => __('Settings saved.', 'capability-manager-enhanced'),
                'saveForRole' => __('Save for %s', 'capability-manager-enhanced'),
                'currentLogoPreview' => __('Current logo preview', 'capability-manager-enhanced'),
                'adminLogoPreview' => __('Admin logo preview', 'capability-manager-enhanced'),
                'adminFaviconPreview' => __('Admin favicon preview', 'capability-manager-enhanced'),
                'addCustomStyle' => __('Add New Custom Style', 'capability-manager-enhanced'),
                'editCustomStyle' => __('Edit Custom Style', 'capability-manager-enhanced'),
                'confirmDeleteCustomStyle' => __('Are you sure you want to delete "%s" custom style?', 'capability-manager-enhanced'),
                'thisCustomStyle' => __('this custom style', 'capability-manager-enhanced'),
                'primaryButton' => __('Primary Button', 'capability-manager-enhanced'),
                'hoverState' => __('Hover State', 'capability-manager-enhanced'),
                'notification' => __('Notification', 'capability-manager-enhanced'),
                'livePreview' => __('Live preview of your custom color scheme', 'capability-manager-enhanced'),
                'styleNameRequired' => __('Custom Style Name is required.', 'capability-manager-enhanced'),
                'mainAdminColorRequired' => __('Main Admin Color is required.', 'capability-manager-enhanced'),
                'publishpressCustom' => __('PublishPress Custom', 'capability-manager-enhanced'),
                'displayName' => __('Display Name', 'capability-manager-enhanced'),
                'displayNameDescription' => __('Change how this style is displayed', 'capability-manager-enhanced'),
                'styleNameDescription' => __('Enter a name for your custom style', 'capability-manager-enhanced'),
                'styleName' => __('Custom Style Name', 'capability-manager-enhanced'),
            ]
        ]);
    }


    /**
     * Get built-in custom style templates
     */
    public function get_style_templates()
    {
        return [
            'forest' => [
                'name' => __('Forest', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#14532d',
                    'text' => '#ecfdf3',
                    'highlight' => '#22c55e',
                    'notification' => '#ef4444',
                    'background' => '#f0fdf4',
                    'surface' => '#ffffff',
                    'surface_alt' => '#dcfce7',
                    'border' => '#bbf7d0',
                    'muted' => '#166534',
                    'accent' => '#16a34a',
                    'accent_alt' => '#4ade80',
                    'danger' => '#ef4444'
                ]
            ],
            'mint-breeze' => [
                'name' => __('Mint Breeze', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#0f766e',
                    'text' => '#ecfeff',
                    'highlight' => '#14b8a6',
                    'notification' => '#ef4444',
                    'background' => '#f0fdfa',
                    'surface' => '#ffffff',
                    'surface_alt' => '#ccfbf1',
                    'border' => '#99f6e4',
                    'muted' => '#0f766e',
                    'accent' => '#0ea5a5',
                    'accent_alt' => '#22d3ee',
                    'danger' => '#ef4444'
                ]
            ],
            'cherry' => [
                'name' => __('Cherry', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#7f1d1d',
                    'text' => '#fef2f2',
                    'highlight' => '#ef4444',
                    'notification' => '#f97316',
                    'background' => '#fff1f2',
                    'surface' => '#ffffff',
                    'surface_alt' => '#fee2e2',
                    'border' => '#fecaca',
                    'muted' => '#b91c1c',
                    'accent' => '#dc2626',
                    'accent_alt' => '#f87171',
                    'danger' => '#b91c1c'
                ]
            ],
            'graphite' => [
                'name' => __('Graphite', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#111827',
                    'text' => '#f9fafb',
                    'highlight' => '#4b5563',
                    'notification' => '#f59e0b',
                    'background' => '#f8fafc',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e2e8f0',
                    'border' => '#cbd5f5',
                    'muted' => '#6b7280',
                    'accent' => '#374151',
                    'accent_alt' => '#94a3b8',
                    'danger' => '#ef4444'
                ]
            ],
            'midnight-teal' => [
                'name' => __('Midnight Teal', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#0b3b3c',
                    'text' => '#ecfeff',
                    'highlight' => '#2dd4bf',
                    'notification' => '#f97316',
                    'background' => '#f0fdfa',
                    'surface' => '#ffffff',
                    'surface_alt' => '#ccfbf1',
                    'border' => '#99f6e4',
                    'muted' => '#0f766e',
                    'accent' => '#14b8a6',
                    'accent_alt' => '#5eead4',
                    'danger' => '#f97316'
                ]
            ],
            'sunrise' => [
                'name' => __('Sunrise', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#7c2d12',
                    'text' => '#fff7ed',
                    'highlight' => '#f97316',
                    'notification' => '#dc2626',
                    'background' => '#fffbf5',
                    'surface' => '#ffffff',
                    'surface_alt' => '#ffe8d6',
                    'border' => '#fed7aa',
                    'muted' => '#9a3412',
                    'accent' => '#ea580c',
                    'accent_alt' => '#fb923c',
                    'danger' => '#dc2626'
                ]
            ],
            'desert-sand' => [
                'name' => __('Desert Sand', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#7a4a1a',
                    'text' => '#fff7ed',
                    'highlight' => '#f59e0b',
                    'notification' => '#ef4444',
                    'background' => '#fffbf5',
                    'surface' => '#ffffff',
                    'surface_alt' => '#ffedd5',
                    'border' => '#fed7aa',
                    'muted' => '#9a3412',
                    'accent' => '#f97316',
                    'accent_alt' => '#fdba74',
                    'danger' => '#ef4444'
                ]
            ],
            'amber-glow' => [
                'name' => __('Amber Glow', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#92400e',
                    'text' => '#fffbeb',
                    'highlight' => '#f59e0b',
                    'notification' => '#dc2626',
                    'background' => '#fffbf0',
                    'surface' => '#ffffff',
                    'surface_alt' => '#fef3c7',
                    'border' => '#fde68a',
                    'muted' => '#b45309',
                    'accent' => '#d97706',
                    'accent_alt' => '#fbbf24',
                    'danger' => '#dc2626'
                ]
            ],
            'citrus' => [
                'name' => __('Citrus', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#365314',
                    'text' => '#f7fee7',
                    'highlight' => '#84cc16',
                    'notification' => '#f97316',
                    'background' => '#f7fee7',
                    'surface' => '#ffffff',
                    'surface_alt' => '#ecfccb',
                    'border' => '#d9f99d',
                    'muted' => '#4d7c0f',
                    'accent' => '#65a30d',
                    'accent_alt' => '#a3e635',
                    'danger' => '#f97316'
                ]
            ],
            'ocean-deep' => [
                'name' => __('Ocean Deep', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#0f172a',
                    'text' => '#e2e8f0',
                    'highlight' => '#38bdf8',
                    'notification' => '#f97316',
                    'background' => '#f1f5f9',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e2e8f0',
                    'border' => '#cbd5e1',
                    'muted' => '#64748b',
                    'accent' => '#0284c7',
                    'accent_alt' => '#0ea5e9',
                    'danger' => '#ea580c'
                ]
            ],
            'sage' => [
                'name' => __('Sage', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#365314',
                    'text' => '#f7fee7',
                    'highlight' => '#4d7c0f',
                    'notification' => '#f97316',
                    'background' => '#f7fee7',
                    'surface' => '#ffffff',
                    'surface_alt' => '#ecfccb',
                    'border' => '#d9f99d',
                    'muted' => '#4d7c0f',
                    'accent' => '#65a30d',
                    'accent_alt' => '#bef264',
                    'danger' => '#f97316'
                ]
            ],
            'modern-slate' => [
                'name' => __('Modern Slate', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#1f2937',
                    'text' => '#f9fafb',
                    'highlight' => '#3b82f6',
                    'notification' => '#ef4444',
                    'background' => '#f3f4f6',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e5e7eb',
                    'border' => '#d1d5db',
                    'muted' => '#6b7280',
                    'accent' => '#2563eb',
                    'accent_alt' => '#0ea5e9',
                    'danger' => '#dc2626'
                ]
            ],
            'royal-plum' => [
                'name' => __('Royal Plum', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#4c1d95',
                    'text' => '#f5f3ff',
                    'highlight' => '#8b5cf6',
                    'notification' => '#ef4444',
                    'background' => '#f5f3ff',
                    'surface' => '#ffffff',
                    'surface_alt' => '#ede9fe',
                    'border' => '#ddd6fe',
                    'muted' => '#6d28d9',
                    'accent' => '#7c3aed',
                    'accent_alt' => '#a78bfa',
                    'danger' => '#ef4444'
                ]
            ],
            'nordic' => [
                'name' => __('Nordic', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#0f172a',
                    'text' => '#e2e8f0',
                    'highlight' => '#22d3ee',
                    'notification' => '#fb7185',
                    'background' => '#f8fafc',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e2e8f0',
                    'border' => '#cbd5f5',
                    'muted' => '#64748b',
                    'accent' => '#0ea5e9',
                    'accent_alt' => '#38bdf8',
                    'danger' => '#fb7185'
                ]
            ],
            'lagoon' => [
                'name' => __('Lagoon', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#0f172a',
                    'text' => '#e0f2fe',
                    'highlight' => '#38bdf8',
                    'notification' => '#f97316',
                    'background' => '#f0f9ff',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e0f2fe',
                    'border' => '#bae6fd',
                    'muted' => '#64748b',
                    'accent' => '#0284c7',
                    'accent_alt' => '#7dd3fc',
                    'danger' => '#f97316'
                ]
            ],
            'ink' => [
                'name' => __('Ink', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#111827',
                    'text' => '#e5e7eb',
                    'highlight' => '#6366f1',
                    'notification' => '#f87171',
                    'background' => '#f9fafb',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e5e7eb',
                    'border' => '#d1d5db',
                    'muted' => '#6b7280',
                    'accent' => '#4f46e5',
                    'accent_alt' => '#a5b4fc',
                    'danger' => '#ef4444'
                ]
            ],
            'orchid' => [
                'name' => __('Orchid', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#5b21b6',
                    'text' => '#f5f3ff',
                    'highlight' => '#c084fc',
                    'notification' => '#f97316',
                    'background' => '#faf5ff',
                    'surface' => '#ffffff',
                    'surface_alt' => '#f3e8ff',
                    'border' => '#e9d5ff',
                    'muted' => '#7c3aed',
                    'accent' => '#a855f7',
                    'accent_alt' => '#d8b4fe',
                    'danger' => '#f97316'
                ]
            ],
            'cobalt' => [
                'name' => __('Cobalt', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#1e3a8a',
                    'text' => '#eff6ff',
                    'highlight' => '#60a5fa',
                    'notification' => '#f97316',
                    'background' => '#f8fafc',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e0e7ff',
                    'border' => '#c7d2fe',
                    'muted' => '#4f46e5',
                    'accent' => '#3b82f6',
                    'accent_alt' => '#93c5fd',
                    'danger' => '#f97316'
                ]
            ],
            'stone' => [
                'name' => __('Stone', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#3f3f46',
                    'text' => '#f5f5f4',
                    'highlight' => '#a3a3a3',
                    'notification' => '#f59e0b',
                    'background' => '#fafafa',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e7e5e4',
                    'border' => '#d6d3d1',
                    'muted' => '#78716c',
                    'accent' => '#52525b',
                    'accent_alt' => '#d4d4d8',
                    'danger' => '#ef4444'
                ]
            ],
            'facebook-classic' => [
                'name' => __('Facebook Classic', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#3b5998',
                    'text' => '#ffffff',
                    'highlight' => '#4e71ba',
                    'notification' => '#d63638',
                    'background' => '#f5f6f7',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e9ebee',
                    'border' => '#ccd0d5',
                    'muted' => '#8b9dc3',
                    'accent' => '#3b5998',
                    'accent_alt' => '#6d84b4',
                    'danger' => '#d63638'
                ]
            ],
            'twitter-classic' => [
                'name' => __('Twitter Classic', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#1da1f2',
                    'text' => '#ffffff',
                    'highlight' => '#1a91da',
                    'notification' => '#e0245e',
                    'background' => '#f5f8fa',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e1e8ed',
                    'border' => '#ccd6dd',
                    'muted' => '#657786',
                    'accent' => '#1da1f2',
                    'accent_alt' => '#71c9f8',
                    'danger' => '#e0245e'
                ]
            ],
            'twitter-modern' => [
                'name' => __('Twitter Modern', 'capability-manager-enhanced'),
                'palette' => [
                    'base' => '#000000',
                    'text' => '#ffffff',
                    'highlight' => '#1d9bf0',
                    'notification' => '#f91880',
                    'background' => '#f7f9f9',
                    'surface' => '#ffffff',
                    'surface_alt' => '#e6ecf0',
                    'border' => '#dbe3ea',
                    'muted' => '#536471',
                    'accent' => '#1d9bf0',
                    'accent_alt' => '#6cc7ff',
                    'danger' => '#f91880'
                ]
            ]
        ];
    }

    /**
     * Get all color schemes data for JavaScript
     */
    private function get_color_schemes_data()
    {
        global $_wp_admin_css_colors;

        $schemes = [];

        // Add user custom styles
        $custom_styles = $this->ensure_custom_styles_css_files($this->get_custom_styles());

        foreach ($custom_styles as $slug => $style) {
            if (!empty($style['name'])) {
                $css_url = $this->generate_custom_style_url($slug, $style);
                $menu_icon = $style['element_colors']['admin_menu']['menu_icon'] ?? '';
                $menu_hover_text = $style['element_colors']['admin_menu']['menu_hover_text'] ?? '';
                $menu_current_text = $style['element_colors']['admin_menu']['menu_current_text'] ?? '';
                $icon_base = $menu_icon ?: ($style['custom_scheme_text'] ?? '');
                $icon_focus = $menu_hover_text ?: $icon_base;
                $icon_current = $menu_current_text ?: $icon_base;

                $schemes[$slug] = [
                    'name' => $style['name'],
                    'url' => $css_url,
                    'colors' => [
                        $style['custom_scheme_base'] ?? '',
                        $style['custom_scheme_text'] ?? '',
                        $style['custom_scheme_highlight'] ?? '',
                        $style['custom_scheme_notification'] ?? '',
                        $style['custom_scheme_background'] ?? ''
                    ],
                    'icon_colors' => [
                        'base' => $icon_base,
                        'focus' => $icon_focus,
                        'current' => $icon_current
                    ],
                    'element_colors' => $style['element_colors'] ?? []
                ];
            }
        }

        // Add WordPress built-in schemes
        if (!empty($_wp_admin_css_colors)) {
            foreach ($_wp_admin_css_colors as $key => $scheme) {
                if (empty($scheme->name)) {
                    continue;
                }

                $schemes[$key] = [
                    'name' => $scheme->name,
                    'url' => $scheme->url,
                    'colors' => $scheme->colors,
                    'icon_colors' => isset($scheme->icon_colors) ? $scheme->icon_colors : []
                ];
            }
        }

        return $schemes;
    }

    /**
     * Sanitize settings
     */
    private function sanitize_settings($input)
    {
        $sanitized = [];

        foreach ($this->defaults as $key => $default) {
            if (!isset($input[$key])) {
                // For checkboxes, set to false if not submitted
                if (in_array($key, ['hide_color_scheme_ui', 'force_role_settings'])) {
                    $sanitized[$key] = false;
                } else {
                    $sanitized[$key] = $default;
                }
                continue;
            }

            $value = $input[$key];

            switch ($key) {
                case 'admin_custom_footer_text':
                    $sanitized[$key] = wp_kses_post($value);
                    break;

                case 'admin_font_family':
                    $sanitized[$key] = $this->sanitize_font_family($value);
                    break;

                case 'admin_font_size':
                    $sanitized[$key] = $this->sanitize_admin_font_size_choice($value);
                    break;

                case 'admin_font_size_unit':
                    $sanitized[$key] = $this->sanitize_font_size_unit($value);
                    break;

                case 'admin_typography':
                    $sanitized[$key] = $this->sanitize_typography_settings($value);
                    break;

                case 'custom_scheme_base':
                case 'custom_scheme_text':
                case 'custom_scheme_highlight':
                case 'custom_scheme_notification':
                case 'custom_scheme_background':
                    $sanitized[$key] = sanitize_hex_color($value);
                    break;

                case 'element_colors':
                    $sanitized[$key] = $this->sanitize_element_colors($value);
                    break;

                case 'custom_scheme_version':
                    $sanitized[$key] = absint($value);
                    break;

                case 'hide_color_scheme_ui':
                case 'force_role_settings':
                    $sanitized[$key] = (bool) $value;
                    break;

                case 'admin_logo':
                case 'admin_favicon':
                    $sanitized[$key] = esc_url_raw($value);
                    break;

                default:
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize font family stack.
     */
    private function sanitize_font_family($font_family)
    {
        $font_family = trim(wp_strip_all_tags((string) $font_family));

        if ($font_family === '') {
            return '';
        }

        if (strpos($font_family, '{') !== false || strpos($font_family, '}') !== false || strpos($font_family, ';') !== false) {
            return '';
        }

        $font_family = preg_replace('/\s+/', ' ', $font_family);
        $font_family = preg_replace('/[^A-Za-z0-9\-_\,\"\'\s]/', '', $font_family);
        $font_family = trim($font_family);

        if (strlen($font_family) > 150) {
            $font_family = substr($font_family, 0, 150);
        }

        return $font_family;
    }

    /**
     * Sanitize font size value.
     */
    private function sanitize_font_size($font_size)
    {
        if (!is_scalar($font_size)) {
            return '';
        }

        $font_size = str_replace(',', '.', trim((string) $font_size));

        if ($font_size === '' || !is_numeric($font_size)) {
            return '';
        }

        $font_size = (float) $font_size;

        if ($font_size <= 0) {
            return '';
        }

        if ($font_size > 72) {
            $font_size = 72;
        }

        $font_size = rtrim(rtrim(number_format($font_size, 2, '.', ''), '0'), '.');

        return $font_size;
    }

    /**
     * Allowed CSS keyword values for admin font size.
     */
    private function get_admin_font_size_keywords()
    {
        return ['xx-small', 'x-small', 'small', 'medium', 'large', 'x-large', 'xx-large'];
    }

    /**
     * Sanitize admin font size setting (CSS keyword or numeric).
     */
    private function sanitize_admin_font_size_choice($font_size)
    {
        if (!is_scalar($font_size)) {
            return '';
        }

        $font_size = trim((string) $font_size);

        if ($font_size === '') {
            return '';
        }

        if (in_array($font_size, $this->get_admin_font_size_keywords(), true)) {
            return $font_size;
        }

        return $this->sanitize_font_size($font_size);
    }

    /**
     * Compile admin font size as CSS value.
     */
    private function format_admin_font_size_value($font_size, $unit = 'px')
    {
        $font_size = $this->sanitize_admin_font_size_choice($font_size);

        if ($font_size === '') {
            return '';
        }

        if (in_array($font_size, $this->get_admin_font_size_keywords(), true)) {
            return $font_size;
        }

        $unit = $this->sanitize_font_size_unit($unit);

        if (in_array($unit, ['rem', 'em'], true)) {
            return $font_size . $unit;
        }

        return $font_size . 'px';
    }

    /**
     * Sanitize font size unit.
     */
    private function sanitize_font_size_unit($unit)
    {
        $unit = sanitize_key((string) $unit);

        if (!in_array($unit, ['px', 'rem', 'em'], true)) {
            return 'px';
        }

        return $unit;
    }

    /**
     * Sanitize typography target settings.
     */
    private function sanitize_typography_settings($typography)
    {
        $defaults = $this->defaults['admin_typography'];

        if (!is_array($typography)) {
            return $defaults;
        }

        $sanitized = [];

        foreach ($defaults as $target => $target_defaults) {
            $target_input = isset($typography[$target]) && is_array($typography[$target]) ? $typography[$target] : [];

            $sanitized[$target] = [
                'font_family' => $this->sanitize_font_family($target_input['font_family'] ?? ''),
                'font_size' => $this->sanitize_admin_font_size_choice($target_input['font_size'] ?? ''),
                'font_size_unit' => 'px',
            ];
        }

        return $sanitized;
    }

    /**
     * Map typography targets to admin selectors.
     */
    private function get_typography_target_selectors()
    {
        return [
            'body_text' => [
                'body.wp-admin p',
                'body.wp-admin li',
                'body.wp-admin td',
                'body.wp-admin th',
                'body.wp-admin label',
                'body.wp-admin .description',
            ],
            'links' => [
                'body.wp-admin a',
            ],
            'headings' => [
                'body.wp-admin h1',
                'body.wp-admin h2',
                'body.wp-admin h3',
                'body.wp-admin h4',
                'body.wp-admin h5',
                'body.wp-admin h6',
            ],
            'admin_menu' => [
                'body.wp-admin #adminmenu a',
                'body.wp-admin #adminmenu .wp-submenu a',
            ],
            'admin_bar' => [
                'body.wp-admin #wpadminbar .ab-item',
                'body.wp-admin #wpadminbar .ab-label',
            ],
            'form_fields' => [
                'body.wp-admin input',
                'body.wp-admin select',
                'body.wp-admin textarea',
            ],
            'buttons' => [
                'body.wp-admin button',
                'body.wp-admin .button',
                'body.wp-admin .button-primary',
                'body.wp-admin .button-secondary',
            ],
        ];
    }

    /**
     * Global typography selectors for admin-wide font family / size rules.
     * Includes baseline admin wrappers plus all Typography Overrides selectors.
     */
    private function get_global_typography_selectors()
    {
        $base_selectors = [
            'body.wp-admin',
            'body.wp-admin #wpwrap',
            'body.wp-admin .wrap',
            'body.wp-admin .notice',
            'body.wp-admin .wp-list-table',
        ];

        $typography_selectors = $this->get_typography_target_selectors();
        $flattened_typography_selectors = [];

        foreach ($typography_selectors as $selectors) {
            if (!is_array($selectors)) {
                continue;
            }

            foreach ($selectors as $selector) {
                $flattened_typography_selectors[] = $selector;
            }
        }

        return array_values(array_unique(array_merge($base_selectors, $flattened_typography_selectors)));
    }

    /**
     * Sanitize element colors recursively
     */
    private function sanitize_element_colors($element_colors)
    {
        if (!is_array($element_colors)) {
            return $this->defaults['element_colors'];
        }

        $sanitized = [];

        foreach ($this->defaults['element_colors'] as $category => $colors) {
            if (!isset($element_colors[$category])) {
                $sanitized[$category] = $colors;
                continue;
            }

            $sanitized[$category] = [];

            foreach ($colors as $color_key => $default_color) {
                $sanitized[$category][$color_key] = '';

                if (isset($element_colors[$category][$color_key])) {
                    $value = $element_colors[$category][$color_key];

                    // Only sanitize if not empty
                    if (!empty($value)) {
                        $sanitized[$category][$color_key] = sanitize_hex_color($value);
                    }
                }
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize advanced selector rules
     */
    private function sanitize_advanced_rules($rules)
    {
        if (!is_array($rules)) {
            return [];
        }

        $sanitized = [];

        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                continue;
            }

            $selector = isset($rule['selector']) ? $this->sanitize_advanced_selector($rule['selector']) : '';
            $variation = isset($rule['variation']) ? $this->sanitize_advanced_variation($rule['variation']) : 'background';
            $color = isset($rule['color']) ? sanitize_hex_color($rule['color']) : '';

            if (empty($selector) || empty($color)) {
                continue;
            }

            $sanitized[] = [
                'selector' => $selector,
                'variation' => $variation,
                'color' => $color,
            ];
        }

        return $sanitized;
    }

    /**
     * Sanitize CSS selector for advanced rules
     */
    private function sanitize_advanced_selector($selector)
    {
        $selector = trim(wp_strip_all_tags((string) $selector));

        if (empty($selector)) {
            return '';
        }

        if (strpos($selector, '{') !== false || strpos($selector, '}') !== false || strpos($selector, ';') !== false) {
            return '';
        }

        $selector = preg_replace('/\s+/', ' ', $selector);
        $selector = preg_replace('/[^A-Za-z0-9\-_\.\#\s>\+\~\:\[\]\=\"\'\(\),\*]/', '', $selector);
        $selector = trim($selector);

        if (strlen($selector) > 180) {
            $selector = substr($selector, 0, 180);
        }

        return $selector;
    }

    /**
     * Sanitize advanced style variation
     */
    private function sanitize_advanced_variation($variation)
    {
        $variation = sanitize_key((string) $variation);

        if (!in_array($variation, ['background', 'text', 'border'], true)) {
            return 'background';
        }

        return $variation;
    }

    /**
     * Get element color tabs configuration
     * Returns structure for UI tabs in custom style form
     */
    public function get_element_color_tabs()
    {
        return [
            'general' => [
                'label' => __('General', 'capability-manager-enhanced'),
                'description' => __('Main Admin Color settings', 'capability-manager-enhanced'),
                'colors' => [
                    'custom_scheme_base' => [
                        'label' => __('Main Admin Color', 'capability-manager-enhanced'),
                        'description' => __('Primary brand color', 'capability-manager-enhanced')
                    ],
                    'custom_scheme_text' => [
                        'label' => __('Text Color', 'capability-manager-enhanced'),
                        'description' => __('Primary text color', 'capability-manager-enhanced')
                    ],
                    'custom_scheme_highlight' => [
                        'label' => __('Highlight Color', 'capability-manager-enhanced'),
                        'description' => __('Used for hovers and highlights', 'capability-manager-enhanced')
                    ],
                    'custom_scheme_notification' => [
                        'label' => __('Notification Color', 'capability-manager-enhanced'),
                        'description' => __('Used for alerts and notifications', 'capability-manager-enhanced')
                    ],
                    'custom_scheme_background' => [
                        'label' => __('Background Color', 'capability-manager-enhanced'),
                        'description' => __('Page background color', 'capability-manager-enhanced')
                    ]
                ]
            ],
            'links' => [
                'label' => __('Links', 'capability-manager-enhanced'),
                'description' => __('Link element colors', 'capability-manager-enhanced'),
                'colors' => [
                    'link_default' => [
                        'label' => __('Default Link Color', 'capability-manager-enhanced'),
                        'description' => __('Standard link color', 'capability-manager-enhanced')
                    ],
                    'link_hover' => [
                        'label' => __('Link Hover Color', 'capability-manager-enhanced'),
                        'description' => __('Color on hover', 'capability-manager-enhanced')
                    ],
                    'link_delete' => [
                        'label' => __('Delete Link Color', 'capability-manager-enhanced'),
                        'description' => __('Color for delete/trash actions', 'capability-manager-enhanced')
                    ],
                    'link_trash' => [
                        'label' => __('Trash Link Color', 'capability-manager-enhanced'),
                        'description' => __('Color for trash actions', 'capability-manager-enhanced')
                    ],
                    'link_spam' => [
                        'label' => __('Spam Link Color', 'capability-manager-enhanced'),
                        'description' => __('Color for spam actions', 'capability-manager-enhanced')
                    ],
                    'link_inactive' => [
                        'label' => __('Inactive Link Color', 'capability-manager-enhanced'),
                        'description' => __('Color for inactive items', 'capability-manager-enhanced')
                    ]
                ]
            ],
            'tables' => [
                'label' => __('Tables', 'capability-manager-enhanced'),
                'description' => __('Table element colors', 'capability-manager-enhanced'),
                'colors' => [
                    'table_header_bg' => [
                        'label' => __('Table Header Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'table_header_text' => [
                        'label' => __('Table Header Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'table_row_bg' => [
                        'label' => __('Table Row Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'table_row_color' => [
                        'label' => __('Table Row Text Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'table_row_hover_bg' => [
                        'label' => __('Row Hover Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'table_border' => [
                        'label' => __('Table Border Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'table_alt_row_bg' => [
                        'label' => __('Alternate Row Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'table_alt_row_color' => [
                        'label' => __('Alternate Row Text Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ]
                ]
            ],
            'forms' => [
                'label' => __('Forms', 'capability-manager-enhanced'),
                'description' => __('Form input colors', 'capability-manager-enhanced'),
                'colors' => [
                    'input_border' => [
                        'label' => __('Input Border Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'input_focus_border' => [
                        'label' => __('Input Focus Border', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'input_background' => [
                        'label' => __('Input Background Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'input_text' => [
                        'label' => __('Input Text Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'input_placeholder' => [
                        'label' => __('Placeholder Text Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ]
                ]
            ],
            'buttons' => [
                'label' => __('Buttons', 'capability-manager-enhanced'),
                'description' => __('Button colors', 'capability-manager-enhanced'),
                'colors' => [
                    'button_primary_bg' => [
                        'label' => __('Primary Button Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'button_primary_text' => [
                        'label' => __('Primary Button Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'button_primary_hover_bg' => [
                        'label' => __('Primary Button Hover', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'button_secondary_bg' => [
                        'label' => __('Secondary Button Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'button_secondary_text' => [
                        'label' => __('Secondary Button Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'button_secondary_hover_bg' => [
                        'label' => __('Secondary Button Hover', 'capability-manager-enhanced'),
                        'description' => ''
                    ]
                ]
            ],
            'admin_menu' => [
                'label' => __('Admin Menu', 'capability-manager-enhanced'),
                'description' => __('Admin menu colors', 'capability-manager-enhanced'),
                'colors' => [
                    'menu_bg' => [
                        'label' => __('Menu Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_text' => [
                        'label' => __('Menu Text Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_icon' => [
                        'label' => __('Menu Icon Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_hover_bg' => [
                        'label' => __('Menu Hover Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_hover_text' => [
                        'label' => __('Menu Hover Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_current_bg' => [
                        'label' => __('Current Menu Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_current_text' => [
                        'label' => __('Current Menu Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_submenu_bg' => [
                        'label' => __('Submenu Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'menu_submenu_text' => [
                        'label' => __('Submenu Text Color', 'capability-manager-enhanced'),
                        'description' => ''
                    ]
                ]
            ],
            'admin_bar' => [
                'label' => __('Admin Bar', 'capability-manager-enhanced'),
                'description' => __('Admin bar colors', 'capability-manager-enhanced'),
                'colors' => [
                    'adminbar_bg' => [
                        'label' => __('Admin Bar Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'adminbar_text' => [
                        'label' => __('Admin Bar Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'adminbar_icon' => [
                        'label' => __('Admin Bar Icon', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'adminbar_hover_bg' => [
                        'label' => __('Admin Bar Hover Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'adminbar_hover_text' => [
                        'label' => __('Admin Bar Hover Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ]
                ]
            ],
            'dashboard_widgets' => [
                'label' => __('Dashboard Widgets', 'capability-manager-enhanced'),
                'description' => __('Dashboard widget colors', 'capability-manager-enhanced'),
                'colors' => [
                    'widget_bg' => [
                        'label' => __('Widget Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'widget_border' => [
                        'label' => __('Widget Border', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'widget_header_bg' => [
                        'label' => __('Widget Header Background', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'widget_title_text' => [
                        'label' => __('Widget Title Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'widget_body_text' => [
                        'label' => __('Widget Body Text', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'widget_link' => [
                        'label' => __('Widget Link', 'capability-manager-enhanced'),
                        'description' => ''
                    ],
                    'widget_link_hover' => [
                        'label' => __('Widget Link Hover', 'capability-manager-enhanced'),
                        'description' => ''
                    ]
                ]
            ],
            'advanced' => [
                'label' => __('Advanced', 'capability-manager-enhanced'),
                'description' => __('Custom selector color rules', 'capability-manager-enhanced'),
                'colors' => []
            ]
        ];
    }

    /**
     * Get WordPress built-in color schemes plus custom option
     */
    public function get_color_schemes()
    {
        global $_wp_admin_css_colors;

        $built_in_schemes = [];
        $custom_schemes = [];

        if (!empty($_wp_admin_css_colors)) {
            foreach ($_wp_admin_css_colors as $key => $scheme) {
                if (empty($scheme->name)) {
                    continue;
                }

                if (strpos($key, 'ppc-custom-style-') === 0) {
                    $custom_schemes[$key] = $scheme->name;
                } else {
                    $built_in_schemes[$key] = $scheme->name;
                }
            }
        }

        // Always include the default scheme
        if (!isset($built_in_schemes['fresh'])) {
            $built_in_schemes['fresh'] = __('Default', 'capability-manager-enhanced');
        }

        $insert_at = min(2, count($built_in_schemes));
        $schemes = array_slice($built_in_schemes, 0, $insert_at, true);
        $schemes += $custom_schemes;
        $schemes += array_slice($built_in_schemes, $insert_at, null, true);

        return $schemes;
    }


    /**
     * Get custom admin styles
     */
    public function get_custom_styles()
    {
        $custom_styles = get_option('pp_capabilities_custom_admin_styles', []);
        if (is_string($custom_styles)) {
            $custom_styles = pp_capabilities_safe_unserialize($custom_styles);
        }
        if (!is_array($custom_styles)) {
            return [];
        }

        return $custom_styles;
    }

    /**
     * Repair saved template colors during the 2.53.0 installer upgrade.
     *
     * @since 2.53.0
     */
    public function migrateTemplateColors(): void
    {
        $custom_styles = $this->get_custom_styles();
        $updated_styles = $this->repairTemplateColors($custom_styles);
        if ($updated_styles !== $custom_styles) {
            $this->save_custom_styles($updated_styles);
        }
    }

    /**
     * Repair legacy template surface colors without overwriting customized values.
     *
     * @since 2.53.0
     */
    private function repairTemplateColors(array $styles): array
    {
        foreach ($styles as &$style) {
            if (!is_array($style) || !empty($style['template_color_version'])) {
                continue;
            }
            foreach ($this->get_style_templates() as $template) {
                $palette = $template['palette'];
                foreach (['base', 'text', 'highlight', 'notification', 'background'] as $key) {
                    if (($style['custom_scheme_' . $key] ?? '') !== $palette[$key]) {
                        continue 2;
                    }
                }

                $hover = '#' . implode('', array_map(function ($offset) use ($palette) {
                    return sprintf('%02x', max(0, hexdec(substr($palette['highlight'], $offset, 2)) - 26));
                }, [1, 3, 5]));
                $primaryText = $this->getReadableTemplateText($palette['highlight'], $hover);
                $legacyLuminance = (0.299 * hexdec(substr($palette['highlight'], 1, 2))
                    + 0.587 * hexdec(substr($palette['highlight'], 3, 2))
                    + 0.114 * hexdec(substr($palette['highlight'], 5, 2))) / 255;
                $legacyPrimaryText = $legacyLuminance > 0.6 ? '#111827' : '#f9fafb';
                if (empty($style['element_colors']) || !is_array($style['element_colors'])) {
                    $style['element_colors'] = [];
                }
                $elements = $style['element_colors'];
                $primaryBackground = $elements['buttons']['button_primary_bg'] ?? $palette['highlight'];
                $primaryHover = $elements['buttons']['button_primary_hover_bg'] ?? $hover;
                $primaryText = $this->getReadableTemplateText($primaryBackground ?: $palette['highlight'], $primaryHover);
                $defaults = [
                    'tables' => [
                        'table_header_bg' => $palette['surface'],
                        'table_header_text' => $this->getReadableTemplateText($elements['tables']['table_header_bg'] ?? $palette['surface']),
                        'table_row_bg' => $palette['surface'],
                        'table_row_color' => $this->getReadableTemplateText($elements['tables']['table_row_bg'] ?? $palette['surface']),
                        'table_alt_row_bg' => $palette['surface_alt'],
                        'table_alt_row_color' => $this->getReadableTemplateText($elements['tables']['table_alt_row_bg'] ?? $palette['surface_alt']),
                        'table_row_hover_bg' => $palette['surface_alt'],
                        'table_border' => $palette['border'],
                    ],
                    'buttons' => [
                        'button_primary_bg' => $palette['highlight'],
                        'button_primary_text' => $primaryText,
                        'button_primary_hover_bg' => $hover,
                        'button_secondary_bg' => $palette['surface'],
                        'button_secondary_text' => $this->getReadableTemplateText(
                            $elements['buttons']['button_secondary_bg'] ?? $palette['surface'],
                            $elements['buttons']['button_secondary_hover_bg'] ?? $palette['surface_alt']
                        ),
                        'button_secondary_hover_bg' => $palette['surface_alt'],
                    ],
                    'forms' => [
                        'input_background' => $palette['surface'],
                        'input_text' => $this->getReadableTemplateText($elements['forms']['input_background'] ?? $palette['surface']),
                        'input_border' => $palette['border'],
                        'input_focus_border' => $palette['highlight'],
                        'input_placeholder' => '#6b7280',
                    ],
                    'dashboard_widgets' => [
                        'widget_bg' => $palette['surface'],
                        'widget_border' => $palette['border'],
                        'widget_header_bg' => $palette['surface_alt'],
                        'widget_title_text' => $this->getReadableTemplateText(
                            ($elements['dashboard_widgets']['widget_header_bg'] ?? '') ?: $palette['surface_alt']
                        ),
                        'widget_body_text' => $this->getReadableTemplateText(
                            ($elements['dashboard_widgets']['widget_bg'] ?? '') ?: $palette['surface']
                        ),
                        'widget_link' => $palette['accent'],
                        'widget_link_hover' => $palette['highlight'],
                    ],
                ];
                foreach ($defaults as $tab => $colors) {
                    foreach ($colors as $key => $value) {
                        $existing = $style['element_colors'][$tab][$key] ?? null;
                        $legacyText = in_array($key, ['table_row_color', 'table_alt_row_color'], true)
                            && $existing === $palette['text'];
                        $legacyButtonText = $key === 'button_primary_text'
                            && ($style['element_colors']['buttons']['button_primary_bg'] ?? '') === $palette['highlight']
                            && $existing === $legacyPrimaryText;
                        // Widget fields were left empty by the original template builder.
                        if ($existing === null || $legacyText || $legacyButtonText
                            || ($tab === 'dashboard_widgets' && $existing === '')
                        ) {
                            if ($legacyText) {
                                $backgroundKey = $key === 'table_alt_row_color' ? 'table_alt_row_bg' : 'table_row_bg';
                                $value = $this->getReadableTemplateText(
                                    $style['element_colors'][$tab][$backgroundKey] ?? $palette['surface']
                                );
                            }
                            $style['element_colors'][$tab][$key] = $value;
                        }
                    }
                }
                $style['template_color_version'] = 1;
                break;
            }
        }
        unset($style);
        return $styles;
    }

    /**
     * Choose text with the strongest minimum contrast across button states.
     *
     * @since 2.53.0
     */
    private function getReadableTemplateText(string $background, string $alternate = ''): string
    {
        $luminance = static function (string $hex): float {
            if (!preg_match('/^#[0-9a-f]{6}$/i', $hex)) {
                return 1.0;
            }
            $channels = [];
            foreach ([1, 3, 5] as $offset) {
                $value = hexdec(substr($hex, $offset, 2)) / 255;
                $channels[] = $value <= 0.04045 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
            }
            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };
        // Empty saved fields are valid: treat an unspecified surface like the light admin canvas.
        $backgrounds = [$background ?: '#ffffff'];
        if ($alternate !== '') {
            $backgrounds[] = $alternate;
        }
        $contrast = static function (string $text) use ($backgrounds, $luminance): float {
            $foreground = $luminance($text);
            $ratios = [];
            foreach ($backgrounds as $color) {
                $surface = $luminance($color);
                $ratios[] = (max($foreground, $surface) + 0.05) / (min($foreground, $surface) + 0.05);
            }
            return min($ratios);
        };
        return $contrast('#111827') >= $contrast('#f9fafb') ? '#111827' : '#f9fafb';
    }

    /**
     * Save custom admin styles
     */
    public function save_custom_styles($styles)
    {
        return update_option('pp_capabilities_custom_admin_styles', $styles);
    }

    /**
     * Get color scheme data including custom ones
     */
    public function get_color_scheme_data($scheme)
    {
        global $_wp_admin_css_colors;

        $data = [
            'name' => '',
            'colors' => [],
            'icons' => []
        ];

        // Check WordPress built-in schemes first
        if (isset($_wp_admin_css_colors[$scheme])) {
            $data['name'] = $_wp_admin_css_colors[$scheme]->name;
            $data['colors'] = $_wp_admin_css_colors[$scheme]->colors;
            if (isset($_wp_admin_css_colors[$scheme]->icon_colors)) {
                $data['icons'] = $_wp_admin_css_colors[$scheme]->icon_colors;
            }
        } else {
            // Check if it's a user custom style
            $custom_styles = $this->get_custom_styles();
            if (isset($custom_styles[$scheme])) {
                $style = $custom_styles[$scheme];
                $data['name'] = $style['name'];
                $data['colors'] = [
                    $style['custom_scheme_base'] ?? '',
                    $style['custom_scheme_text'] ?? '',
                    $style['custom_scheme_highlight'] ?? '',
                    $style['custom_scheme_notification'] ?? '',
                    $style['custom_scheme_background'] ?? ''
                ];
                $menu_icon = $style['element_colors']['admin_menu']['menu_icon'] ?? '';
                $menu_hover_text = $style['element_colors']['admin_menu']['menu_hover_text'] ?? '';
                $menu_current_text = $style['element_colors']['admin_menu']['menu_current_text'] ?? '';
                $icon_base = $menu_icon ?: ($style['custom_scheme_text'] ?? '');
                $icon_focus = $menu_hover_text ?: $icon_base;
                $icon_current = $menu_current_text ?: $icon_base;
                $data['icons'] = [
                    'base' => $icon_base,
                    'focus' => $icon_focus,
                    'current' => $icon_current
                ];
            } else {
                // Default scheme
                $data['name'] = __('Default', 'capability-manager-enhanced');
                $data['colors'] = ['#1d2327', '#ffffff', '#0073aa', '#d63638', '#f0f0f1'];
            }
        }

        return $data;
    }

    /**
     * Generate unique slug for custom style
     */
    public function generate_unique_slug($name, $existing_styles = [])
    {
        if (function_exists('remove_accents')) {
            $name = remove_accents($name);
        }

        // Convert to lowercase and replace spaces with hyphens
        $slug = strtolower($name);
        $slug = preg_replace('/\s+/', '-', $slug);

        // Keep characters supported by sanitize_key and CSS file names.
        $slug = preg_replace('/[^a-z0-9_-]/', '', $slug);

        // Replace multiple hyphens with single hyphen
        $slug = preg_replace('/-+/', '-', $slug);

        // Remove hyphens from start and end
        $slug = trim($slug, '-');
        $slug = sanitize_key($slug);

        // Remove any existing prefixes
        $slug = preg_replace('/^(ppc-custom-style-|custom-style-)/', '', $slug);

        if (empty($slug)) {
            $slug = 'style';
        }

        // Add our standard prefix
        $slug = 'ppc-custom-style-' . $slug;

        // make sure slug is unique
        $original_slug = $slug;
        $counter = 1;

        while (isset($existing_styles[$slug])) {
            $slug = $original_slug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Register all custom color schemes
     */
    public function register_all_custom_schemes()
    {
        global $_wp_admin_css_colors;

        // First clear any existing custom schemes
        if (!empty($_wp_admin_css_colors)) {
            foreach (array_keys($_wp_admin_css_colors) as $key) {
                if (strpos($key, 'ppc-custom-style-') === 0) {
                    unset($_wp_admin_css_colors[$key]);
                }
            }
        }

        // Register user custom styles first
        $custom_styles = $this->ensure_custom_styles_css_files($this->get_custom_styles());

        foreach ($custom_styles as $slug => $style) {
            if (!empty($style['name'])) {
                $colors = [
                    $style['custom_scheme_base'] ?? '',
                    $style['custom_scheme_text'] ?? '',
                    $style['custom_scheme_highlight'] ?? '',
                    $style['custom_scheme_notification'] ?? '',
                    $style['custom_scheme_background'] ?? ''
                ];
                $menu_icon = $style['element_colors']['admin_menu']['menu_icon'] ?? '';
                $menu_hover_text = $style['element_colors']['admin_menu']['menu_hover_text'] ?? '';
                $menu_current_text = $style['element_colors']['admin_menu']['menu_current_text'] ?? '';
                $icon_base = $menu_icon ?: ($style['custom_scheme_text'] ?? '');
                $icon_focus = $menu_hover_text ?: $icon_base;
                $icon_current = $menu_current_text ?: $icon_base;

                // Generate CSS URL for this custom style
                $css_url = $this->generate_custom_style_url($slug, $style);

                wp_admin_css_color(
                    $slug,
                    $style['name'],
                    $css_url,
                    $colors,
                    [
                        'base' => $icon_base,
                        'focus' => $icon_focus,
                        'current' => $icon_current
                    ]
                );
            }
        }
    }
}
