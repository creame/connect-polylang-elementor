<?php
/**
 * Floating Switcher Frontend Renderer
 *
 * Handles the complete rendering and display of the floating language switcher
 * on the frontend. Manages asset loading, HTML generation, styling, and
 * integration with Polylang for language data.
 *
 * @package    Connect_Polylang_Elementor
 * @subpackage Connect_Polylang_Elementor/includes
 * @since      2.5.5
 */
namespace ConnectPolylangElementor;
if (! defined('ABSPATH') ) {
    exit; // Exit if accessed directly
}

/**
 * CPEL Floating Switcher Frontend Class
 *
 * Renders the floating language switcher on the frontend with full
 * support for responsive design, accessibility, and custom styling.
 *
 * @since 2.5.6
 */
class CPEL_Floating_Lang_Switcher_Frontend
{
    
    /**
     * Switcher configuration array
     *
     * @since 2.5.6
     * @var   array|null
     */
    private $config;
    
    /**
     * Whether the switcher was already printed in this request.
     *
     * @since 2.7.0
     * @var   bool
     */
    private static $rendered = false;

    /**
     * Constructor
     *
     * Registers WordPress hooks for asset enqueuing and switcher rendering.
     * Desktop and mobile layouts are both printed and chosen with CSS, so
     * the output is the same for every device and safe for page caching.
     *
     * @since 2.5.6
     */
    public function __construct()
    {
        // Enqueue frontend CSS and JavaScript
        add_action('wp_enqueue_scripts', [ $this, 'enqueue_assets' ]);
        
        // Render switcher in footer (priority 99 for late rendering)
        add_action('wp_footer', [ $this, 'render_floater' ], 99);
    }
    
    /**
     * Get Switcher Configuration
     *
     * Retrieves the switcher configuration from database with lazy loading.
     * Caches the result in the instance property to avoid multiple database queries.
     *
     * @since  2.5.5
     * @return array Switcher configuration array
     */
    private function get_config()
    {
        if ($this->config === null ) {
            // Older or partial saved settings get the missing keys from the defaults.
            // Layouts are left as saved: get_layout() fills them and lets mobile fall back to desktop.
            $defaults = CPEL_Helpers::get_floater_defaults();
            unset($defaults['layoutCustomizer']);
            $this->config = CPEL_Helpers::merge_floater_defaults(get_option('cpel_floating_switcher_config', []), $defaults);
        }
        return $this->config;
    }
    
    /**
     * Check if Floater is Enabled
     *
     * Determines whether the floating switcher should be displayed
     * based on the configuration settings.
     *
     * @since  2.5.5
     * @return bool True if enabled, false otherwise
     */
    private function is_enabled()
    {
        $config = $this->get_config();
        return ! empty($config['enabled']);
    }

    /**
     * Whether the switcher should show on this request.
     *
     * Not inside the Elementor editor or its preview, where it would cover the page being edited.
     *
     * @since  2.7.0
     * @return bool True to show the switcher.
     */
    private function should_display()
    {
        return $this->is_enabled() && ! CPEL_Helpers::is_elementor_preview();
    }

    /**
     * Enqueue Frontend Assets
     *
     * Loads CSS and JavaScript files for the floating switcher.
     * Also adds custom CSS inline if enabled in settings.
     *
     * @since 2.5.6
     */
    public function enqueue_assets()
    {
        // Only enqueue if the switcher shows on this request
        if (! $this->should_display() ) {
            return;
        }
    
        $plugin_url = CPEL_Helpers::get_plugin_url();
        $version    = defined('CPEL_PLUGIN_VERSION') ? CPEL_PLUGIN_VERSION : '2.5.5';
    
        // Enqueue frontend CSS
        wp_enqueue_style(
            'cpel-floating-switcher-frontend',
            $plugin_url . 'assets/css/cpel-floating-switcher-frontend.min.css',
            [],
            $version
        );
    
        // Add custom CSS inline if enabled in settings (the only place it is printed)
        $config = $this->get_config();
        if (! empty($config['enableCustomCss']) && ! empty($config['customCss']) ) {
            // Same rules as on save, run again before printing.
            $custom_css = CPEL_Helpers::sanitize_custom_css($config['customCss']);
            if ('' !== $custom_css ) {
                wp_add_inline_style('cpel-floating-switcher-frontend', $custom_css);
            }
        }
    
        // Enqueue frontend JavaScript for interactions
        wp_enqueue_script(
            'cpel-floating-switcher-js',
            $plugin_url . 'assets/js/cpel-floating-switcher-frontend.min.js',
            [],
            $version,
            true // Load in footer
        );
    }
    
    /**
     * Render Floating Switcher
     *
     * Main rendering method that outputs the floating language switcher HTML
     * in the footer. Checks for Polylang availability and configuration,
     * then generates the complete switcher markup with styles.
     *
     * @since 2.5.6
     */
    public function render_floater()
    {
        // Only render once, and only where the switcher should show
        if (self::$rendered || ! $this->should_display() ) {
            return;
        }
        
        // Check if Polylang functions are available
        if (! function_exists('pll_the_languages') || ! function_exists('pll_current_language') ) {
            return;
        }
        
        $config = $this->get_config();
        // Desktop and mobile layouts; CSS picks the one for the screen width
        $desktop = $this->get_layout($config, 'desktop');
        $mobile  = $this->get_layout($config, 'mobile');
        
        // Get available languages from Polylang
        $languages = $this->get_polylang_languages($desktop, $mobile);
        
        // Don't render if no languages available
        if (empty($languages) ) {
            return;
        }
        
        // Side by Side only fits a few languages; with more show the dropdown
        $is_dropdown = $config['type'] === 'dropdown' || ! CPEL_Helpers::is_floater_side_by_side_allowed();
        
        // Build inline CSS styles for the switcher
        $styles = $this->build_switcher_styles($config, $desktop, $mobile);
        
        self::$rendered = true;
        
        // Render the complete switcher HTML
        $this->render_switcher_html($languages, $desktop, $mobile, $styles, $is_dropdown, $config);
    }

    /**
     * Get Layout
     *
     * Layout settings of one device, with defaults for missing values.
     *
     * @since  2.7.0
     * @param  array  $config Switcher configuration
     * @param  string $device desktop or mobile
     * @return array Layout configuration
     */
    private function get_layout( $config, $device )
    {
        $layouts = isset($config['layoutCustomizer']) && is_array($config['layoutCustomizer']) ? $config['layoutCustomizer'] : [];
        $layout  = $layouts[ $device ] ?? ( $layouts['desktop'] ?? [] );

        return wp_parse_args(
            is_array($layout) ? $layout : [],
            [
                'position'         => 'bottom-right',
                'width'            => 'default',
                'customWidth'      => 216,
                'padding'          => 'default',
                'customPadding'    => 0,
                'flagIconPosition' => 'before',
                'languageNames'    => 'full',
                // Settings saved before 2.7.0 have no openOn: keep hover on desktop, click on mobile
                'openOn'           => 'mobile' === $device ? 'click' : 'hover',
            ]
        );
    }
    
    /**
     * Get Polylang Languages
     *
     * Retrieves and processes language data from Polylang.
     * Formats each language with code, names, URL, flag, and current status.
     * Places the current language first in the array.
     *
     * @since  2.5.5
     * @param  array $desktop Desktop layout configuration
     * @param  array $mobile  Mobile layout configuration
     * @return array Array of formatted language objects
     */
    private function get_polylang_languages( $desktop, $mobile )
    {
        $current_lang = pll_current_language();
        $languages    = [];
        
        // Get raw language data from Polylang
        $raw_languages = pll_the_languages(
            [
            'raw'           => 1, // Return raw data
            'hide_if_empty' => 0, // Show all languages
            ]
        );
        
        if (empty($raw_languages) ) {
            return [];
        }
        
        // Process and format each language
        foreach ( $raw_languages as $lang ) {
            $lang_data = [
                'code'         => $lang['slug'],
                'full_name'    => $lang['name'],
                'desktop_name' => $this->get_language_name($lang, $desktop['languageNames']),
                'mobile_name'  => $this->get_language_name($lang, $mobile['languageNames']),
                'url'          => $lang['url'],
                'flag'         => $this->get_plugin_flag_url($lang['flag'] ?? ''),
                'is_current'   => $lang['slug'] === $current_lang,
            ];
            
            // Put current language first in the array for proper display order
            if ($lang_data['is_current'] ) {
                array_unshift($languages, $lang_data);
            } else {
                $languages[] = $lang_data;
            }
        }
        
        return $languages;
    }
    
    /**
     * Get Language Name
     *
     * Returns the language name formatted according to the display mode setting.
     *
     * @since  2.5.5
     * @param  array  $lang Language data from Polylang
     * @param  string $mode Display mode ('full', 'short', or 'none')
     * @return string Formatted language name
     */
    private function get_language_name( $lang, $mode )
    {
        switch ( $mode ) {
        case 'full':
            return $lang['name'];
        case 'short':
            return strtoupper($lang['slug']);
        case 'none':
        default:
            return '';
        }
    }

    /**
     * Get Plugin Flag URL
     *
     * Extracts country code from Polylang flag URL and returns plugin's SVG flag URL.
     * Falls back to original Polylang flag if conversion fails.
     *
     * @since  2.5.5
     * @param  string $polylang_flag_url URL to Polylang's flag image
     * @return string URL to flag image
     */
    private function get_plugin_flag_url( $polylang_flag_url )
    {
        return CPEL_Helpers::get_plugin_flag_url($polylang_flag_url);
    }
    
    /**
     * Build Switcher Styles
     *
     * Generates inline CSS custom properties for the switcher. Layout values are
     * printed for desktop and mobile; the stylesheet uses the mobile ones below 768px.
     *
     * @since  2.5.5
     * @param  array $config  Switcher configuration
     * @param  array $desktop Desktop layout configuration
     * @param  array $mobile  Mobile layout configuration
     * @return string CSS custom properties as inline style string
     */
    private function build_switcher_styles( $config, $desktop, $mobile )
    {
        $is_large = $config['size'] === 'large';
        
        // Merge all CSS custom properties
        $vars = array_merge(
            [
            '--bg'                  => $config['bgColor'],
            '--bg-hover'            => $config['bgHoverColor'],
            '--text'                => $config['textColor'],
            '--text-hover'          => $config['textHoverColor'],
            '--border-color'        => $config['borderColor'],
            '--border-width'        => absint($config['borderWidth']) . 'px',
            '--border-radius'       => $this->build_radius($config['borderRadius']),
            '--flag-radius'         => absint($config['flagRadius']) . 'px',
            '--flag-size'           => $is_large ? '20px' : '18px',
            '--aspect-ratio'        => $config['flagShape'] === 'rect' ? '4/3' : '1',
            '--font-size'           => $is_large ? '16px' : '14px',
            '--transition-duration' => $config['enableTransitions'] ? '0.2s' : '0s',
            ],
            // Distance from the left or right edge: 10% on desktop, 5vw on mobile
            $this->build_layout_vars('desktop', $desktop, '10%'),
            $this->build_layout_vars('mobile', $mobile, '5vw')
        );

        // Build inline style string from CSS variables
        $style_pairs = [];
        foreach ( $vars as $key => $value ) {
            if (preg_match('/^--[a-z0-9-]+$/i', $key) ) {
                $style_pairs[] = $key . ':' . esc_attr($value);
            }
        }
        
        return implode(';', $style_pairs);
    }

    /**
     * Build Layout Variables
     *
     * CSS custom properties for the position, width and padding of one device.
     *
     * @since  2.7.0
     * @param  string $device desktop or mobile
     * @param  array  $layout Layout configuration
     * @param  string $edge   Distance from the left or right edge
     * @return array CSS custom properties
     */
    private function build_layout_vars( $device, $layout, $edge )
    {
        list( $vertical, $horizontal ) = $this->get_position_parts($layout);
        $prefix = '--cpel-' . $device . '-';

        return [
            $prefix . 'top'     => $vertical === 'top' ? '0px' : 'auto',
            $prefix . 'bottom'  => $vertical === 'bottom' ? '0px' : 'auto',
            $prefix . 'right'   => $horizontal === 'right' ? $edge : 'auto',
            $prefix . 'left'    => $horizontal === 'left' ? $edge : 'auto',
            $prefix . 'width'   => $layout['width'] === 'custom' ? absint($layout['customWidth']) . 'px' : 'auto',
            $prefix . 'padding' => $layout['padding'] === 'custom' ? absint($layout['customPadding']) . 'px' : '0',
        ];
    }

    /**
     * Get Position Parts
     *
     * Splits a position such as bottom-right into its vertical and horizontal part.
     *
     * @since  2.7.0
     * @param  array $layout Layout configuration
     * @return array Vertical (top or bottom) and horizontal (left or right) part
     */
    private function get_position_parts( $layout )
    {
        $parts = explode('-', (string) $layout['position']);

        return [
            in_array($parts[0], [ 'top', 'bottom' ], true) ? $parts[0] : 'bottom',
            in_array($parts[1] ?? '', [ 'left', 'right' ], true) ? $parts[1] : 'right',
        ];
    }
    
    /**
     * Build Border Radius String
     *
     * Converts border radius array (4 corners) into CSS border-radius value.
     *
     * @since  2.5.5
     * @param  array $radius_array Array of 4 radius values [TL, TR, BR, BL]
     * @return string CSS border-radius value
     */
    private function build_radius( $radius_array )
    {
        if (! is_array($radius_array) ) {
            return '8px 8px 0 0';
        }
        return implode(
            ' ', array_map(
                function ( $r ) {
                    return intval($r) . 'px';
                }, $radius_array 
            ) 
        );
    }
    
    /**
     * Render Switcher HTML
     *
     * Outputs the complete HTML markup for the language switcher. Desktop and
     * mobile settings are data attributes, so CSS and JS pick them by screen width.
     *
     * @since 2.5.6
     */
    private function render_switcher_html( $languages, $desktop, $mobile, $styles, $is_dropdown, $config )
    {
        $current = $languages[0] ?? null;
        $others  = array_slice($languages, 1);
        
        if (! $current ) {
            return;
        }
        
        $desktop_vertical = $this->get_position_parts($desktop)[0];
        $mobile_vertical  = $this->get_position_parts($mobile)[0];
        $flag_positions   = [ 'before', 'after', 'hide' ];
        $open_on          = [ 'hover', 'click' ];
        $data             = [
            'data-cpel-desktop-vertical' => $desktop_vertical,
            'data-cpel-mobile-vertical'  => $mobile_vertical,
            'data-cpel-desktop-flag'     => in_array($desktop['flagIconPosition'], $flag_positions, true) ? $desktop['flagIconPosition'] : 'before',
            'data-cpel-mobile-flag'      => in_array($mobile['flagIconPosition'], $flag_positions, true) ? $mobile['flagIconPosition'] : 'before',
            'data-cpel-desktop-open-on'  => in_array($desktop['openOn'], $open_on, true) ? $desktop['openOn'] : 'hover',
            'data-cpel-mobile-open-on'   => in_array($mobile['openOn'], $open_on, true) ? $mobile['openOn'] : 'click',
        ];
        // Kept for custom CSS written for older versions; follows the desktop layout
        $position_class = 'top' === $desktop_vertical ? 'cpel-switcher-position-top' : 'cpel-switcher-position-bottom';
        ?>
       <nav class="cpel-language-switcher cpel-floating-switcher <?php echo $is_dropdown ? 'cpel-ls-dropdown ' : 'cpel-ls-inline '; echo esc_attr($position_class); ?>"
     style="<?php echo esc_attr($styles); ?>"
     role="navigation"
     aria-label="<?php esc_attr_e('Website language selector', 'connect-polylang-elementor'); ?>"
            <?php
            foreach ( $data as $attr => $value ) {
                echo ' ' . esc_attr($attr) . '="' . esc_attr($value) . '"';
            }
            ?>
     data-no-translation>
            
            <?php if ($is_dropdown ) : ?>
                <div class="cpel-language-switcher-inner">
                    <?php 
                    $this->render_language_item($current, true, $config); 
                    ?>
                    
                    <?php if (! empty($others) ) : ?>
                        <div class="cpel-switcher-dropdown-list"
                             role="group"
                             aria-label="<?php esc_attr_e('Available languages', 'connect-polylang-elementor'); ?>"
                             hidden
                             inert>
                            <?php foreach ( $others as $lang ) : ?>
                                <?php $this->render_language_item($lang, false, $config); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <div class="cpel-language-switcher-inner">
                    <?php 
                    foreach ( $languages as $lang ) :
                        $this->render_language_item($lang, false, $config, $lang['is_current']);
                    endforeach;
                    ?>
                </div>
            <?php endif; ?>
        </nav>
        <?php
    }
    
    /**
     * Render Language Item
     *
     * Outputs HTML for a single language link or button. The flag is printed
     * once and placed before or after the name with CSS, per device.
     *
     * @since 2.5.6
     */
    private function render_language_item( $lang, $as_control, $config, $is_current = false )
    {
        $classes = [ 'cpel-language-item' ];
        
        if ($as_control ) {
            $classes[] = 'cpel-language-item__current';
        }
        
        if ($is_current ) {
            $classes[] = 'cpel-language-item__default';
        }
        
        $tag       = $as_control ? 'div' : 'a';
        $flag_html = $this->get_flag_html($lang, $config);

        // One name when desktop and mobile show the same, else one per device
        if ($lang['desktop_name'] === $lang['mobile_name'] ) {
            $names = [ '' => $lang['desktop_name'] ];
        } else {
            $names = [
                'cpel-only-desktop' => $lang['desktop_name'],
                'cpel-only-mobile'  => $lang['mobile_name'],
            ];
        }
        
        ?>
        <<?php echo esc_attr($tag); ?> 
            class="<?php echo esc_attr(implode(' ', $classes)); ?>"
            <?php if ($tag === 'a' ) : ?>
                href="<?php echo esc_url($lang['url']); ?>"
                title="<?php echo esc_attr($lang['full_name']); ?>"
            <?php else : ?>
                role="button"
                tabindex="0"
                aria-expanded="false"
                aria-label="<?php esc_attr_e('Change language', 'connect-polylang-elementor'); ?>"
            <?php endif; ?>
            data-no-translation>
            
            <?php echo $flag_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_flag_html(). ?>
            
            <?php foreach ( $names as $device_class => $name ) : ?>
                <?php if ('' !== $name ) : ?>
                <span class="<?php echo esc_attr(trim('cpel-language-item-name ' . $device_class)); ?>"><?php echo esc_html($name); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <?php if ($as_control ) : ?>
            <svg class="cpel-dropdown-arrow" width="12" height="8" viewBox="0 0 12 8" fill="none" aria-hidden="true">
                <path d="M1 6.5L6 1.5L11 6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <?php endif; ?>
        </<?php echo esc_attr($tag); ?>>
        <?php
    }
    
    /**
     * Get Flag HTML
     *
     * Generates HTML markup for a language flag image.
     *
     * @since 2.5.6
     */
    private function get_flag_html( $lang, $config )
    {
        if (empty($lang['flag']) ) {
            return '';
        }
        
        $shape_class = '';
        if ($config['flagShape'] === 'square' ) {
            $shape_class = 'cpel-flag-square';
        } elseif ($config['flagShape'] === 'rounded' ) {
            $shape_class = 'cpel-flag-rounded';
        }
        
        return sprintf(
            '<img src="%s" class="cpel-flag-image %s" alt="%s" loading="lazy" decoding="async" />',
            esc_url($lang['flag']),
            esc_attr($shape_class),
            esc_attr($lang['full_name'])
        );
    }
}

/**
 * Initialize Floating Switcher Frontend
 *
 * @since 2.5.6
 */
new CPEL_Floating_Lang_Switcher_Frontend();