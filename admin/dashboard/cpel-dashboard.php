<?php
namespace ConnectPolylangElementor;

if (!defined('ABSPATH')) {
    exit;
} 

/**
 * This is the main class for creating dashboard addon page and all submenu items
 * 
 * Do not call or initialize this class directly, instead use the function mentioned at the bottom of this file
 */

class CPEL_Polylang_Addons
{

    /**
     * None of these variables should be accessable from the outside of the class
     */
    private static $instance;
    private $addon_dir = __DIR__; 

    /**
     * initialize the class and create dashboard page only one time
     */
    public static function init( )
    {
                    
        if(empty(self::$instance) ) {
            return self::$instance = new self;
        }
                return self::$instance;

    }


    /**
     * Initialize the dashboard with specific plugins as per plugin tag
     */
    public function show_plugins()
    {
        add_action('admin_menu', array($this, 'init_plugins_dashboard_page'), 10);
        add_action('admin_enqueue_scripts', array($this,'enqueue_required_scripts'));
        add_action('admin_head', array($this, 'remove_admin_notices'), 1);
        add_action('admin_post_cpel_set_default_language_elementor_library', array($this, 'handle_set_default_language_elementor_library'));
        add_action('admin_post_cpel_save_editor_domain', array($this, 'handle_save_editor_domain'));
        add_action('wp_ajax_cpel_ajax_set_default_language_elementor_library', array($this, 'ajax_handle_set_default_language_elementor_library'));
    }

    /**
     * Remove admin notices on plugin pages to prevent interference
     */
    public function remove_admin_notices() {
        // Get current screen
        $screen = get_current_screen();
        if (!$screen) {
            return;
        }
        
        // List of your plugin's admin page IDs
        $plugin_pages = [
            'languages_page_cpel-get-started'
        ];
        
        // Check if we're on one of your plugin pages
        if (in_array($screen->id, $plugin_pages, true)) {
            // Remove all admin notices
            remove_all_actions('admin_notices');
            remove_all_actions('all_admin_notices');
        }
    }

    /**
     * Initialize the main dashboard page for all plugins
     */
    public function init_plugins_dashboard_page()
    {
        add_submenu_page(
            'mlang',
            __('Connect Polylang', 'connect-polylang-elementor'),
            __('Connect Polylang', 'connect-polylang-elementor'),
            'manage_options',
            'cpel-get-started',
            array($this, 'displayPluginAdminDashboard')
        );
    }

    /**
     * This function will render and create the HTML display of dashboard page.
     * All the HTML can be located in other template files.
     * Avoid using any HTML here or use nominal HTML tags inside this function.
     */
    public function displayPluginAdminDashboard()
    {
        // Get current tab from URL.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET used only for tab display; value sanitized, no state change.
        $current_tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'getting-started';
                
        echo '<div class="wrap cpel-dashboard-wrap">';
                
               // Header Section
               echo '<div class="cpel-dashboard-header">';
                   echo '<div class="cpel-header-content">';
                   echo '<div class="cpel-header-logo">';
                   echo '<img src="' . esc_url(CPEL_Helpers::get_plugin_url() . 'admin/dashboard/assets/images/connect-polylang-icon.png') . '" alt="' . esc_attr__('Connect Polylang for Elementor', 'connect-polylang-elementor') . '" />';
                   echo '<h1 class="cpel-header-title">' . esc_html__('Connect Polylang for Elementor', 'connect-polylang-elementor') . '</h1>';
               echo '</div>';
               echo '<div class="cpel-header-actions">';
                   $this->render_header_button( 'https://wordpress.org/support/plugin/connect-polylang-elementor/#new-topic-0', __( 'Get Support', 'connect-polylang-elementor' ), 'button-secondary' );
                   $this->render_header_button( 'https://docs.coolplugins.net/doc/connect-polylang-for-elementor/?ref=creame&utm_source=cpel_plugin&utm_medium=inside&utm_campaign=docs&utm_content=dashboard_header', __( 'Documentation', 'connect-polylang-elementor' ), 'button-secondary' );
                   $this->render_header_button( 'https://wordpress.org/support/plugin/connect-polylang-elementor/reviews/#new-post', __( 'Rate Now', 'connect-polylang-elementor' ), 'button-primary' );
               echo '</div>';
           echo '</div>';
        echo '</div>';

        // The "Active" badge follows the saved floater setting; the settings app updates it after a save.
        $floater_config  = get_option( 'cpel_floating_switcher_config', array() );
        $floater_enabled = is_array( $floater_config ) && ! empty( $floater_config['enabled'] );

        // Navigation Tabs - Get Started and Floating Switcher
        echo '<h2 class="nav-tab-wrapper">';
           echo '<a href="?page=cpel-get-started&tab=getting-started" class="nav-tab ' . ($current_tab == 'getting-started' ? 'nav-tab-active' : '') . '">' . esc_html__('Get Started', 'connect-polylang-elementor') . '</a>';
           echo '<a href="?page=cpel-get-started&tab=floating-switcher" class="nav-tab ' . ($current_tab == 'floating-switcher' ? 'nav-tab-active' : '') . '">' . esc_html__('Floating Language Switcher', 'connect-polylang-elementor');
               echo '<span class="cpel-tab-badge" data-cpel-floater-badge' . ( $floater_enabled ? '' : ' hidden' ) . '>' . esc_html__( 'Active', 'connect-polylang-elementor' ) . '</span>';
           echo '</a>';
        echo '</h2>';
                
        // Tab Content
        echo '<div class="cpel-tab-content-wrapper">';
        if ($current_tab === 'floating-switcher' ) {
            $this->floating_switcher_content();
        } else {
            $this->get_started_content();
        }
        echo '</div>';
        echo '</div>'; 
    }
            
    /**
     * Print a header button. The aria-label keeps the stars that CSS adds to the Rate Now button out of its spoken name.
     *
     * @since 2.7.0
     *
     * @param string $url   Link URL.
     * @param string $label Button text.
     * @param string $style Button class: button-primary or button-secondary.
     * @return void
     */
    private function render_header_button( $url, $label, $style )
    {
        printf(
            '<a href="%1$s" class="button %2$s cpel-header-button" target="_blank" rel="noopener noreferrer" aria-label="%3$s">%4$s</a>',
            esc_url( $url ),
            esc_attr( $style ),
            esc_attr( $label ),
            esc_html( $label )
        );
    }

    /**
     * Get started content
     */
    public function get_started_content()
    {
        include $this->addon_dir . '/includes/get-started-content.php';
    }
            
    /**
     * Floating switcher content
     */
    public function floating_switcher_content()
    {
        // Check Polylang
        $cpel_languages = function_exists('pll_languages_list') ? pll_languages_list() : [];
                
        // The switcher needs at least two languages.
        if (count($cpel_languages) < 2 ) :
            $cpel_notice_title = empty($cpel_languages)
                ? __('No languages configured!', 'connect-polylang-elementor')
                : __('Only one language configured!', 'connect-polylang-elementor');
            ?>
                <div class="cpel-language-notice">
                    <span class="cpel-language-notice__icon dashicons dashicons-translation" aria-hidden="true"></span>
                    <div class="cpel-language-notice__content">
                        <p class="cpel-language-notice__title"><?php echo esc_html($cpel_notice_title); ?></p>
                        <p class="cpel-language-notice__text"><?php echo esc_html__('Please configure at least two languages in Polylang settings.', 'connect-polylang-elementor'); ?></p>
                    </div>
                    <?php if (function_exists('pll_languages_list') ) : ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=mlang')); ?>" class="button button-primary cpel-language-notice__button"><?php echo esc_html__('Add Languages', 'connect-polylang-elementor'); ?></a>
                    <?php endif; ?>
                </div>
            <?php 
        endif;
        ?>
            <div id="cpel-floater-app-root"></div>
        <?php
    }

    /**
     * Lets enqueue all the required CSS & JS
     */

    public function enqueue_required_scripts()
    {
        // Get current screen
        $screen = get_current_screen();
        if (!$screen) {
            return;
        }
        
        // Define pages where CSS should load
        $load_css_on_pages = [
            'languages_page_cpel-get-started',  // Getting Started
            'languages_page_cpel-floating-switcher',  // Floating Switcher
        ];
        
        // Pages where AutoPoly helper JS should load (promo box present)
        $load_autopoly_js_on_pages = [
            'languages_page_cpel-get-started',  // Has promo box
        ];
        
        // Check if we should load CSS
        $should_load_css = false;
        
        // 1. Always load CSS on plugin's own pages
        if (in_array($screen->id, $load_css_on_pages, true)) {
            $should_load_css = true;
        }
        
        // 2. Check if the notice will be shown (for both CSS and JS)
        $show_notice = $this->should_show_autopoly_notice();
        if ($show_notice) {
            $should_load_css = true;
        }
        
        // Enqueue CSS if needed
        if ($should_load_css) {
            wp_enqueue_style(
                'cpel-plugins-polylang-addon', 
                CPEL_Helpers::get_plugin_url() . 'admin/dashboard/assets/css/styles.min.css', 
                array(), 
                CPEL_PLUGIN_VERSION, 
                'all'
            );
        }
        
        // Enqueue AutoPoly helper JS where needed
        // Load on: notice pages OR plugin pages with promo box
        if ($show_notice || in_array($screen->id, $load_autopoly_js_on_pages, true)) {
            wp_enqueue_script(
                'cpel-autopoly-helper',
                CPEL_Helpers::get_plugin_url() . 'admin/dashboard/assets/js/autopoly-helper.min.js',
                array('jquery'),
                CPEL_PLUGIN_VERSION,
                true
            );
            wp_localize_script('cpel-autopoly-helper', 'cpelAutoPolyHelper', CPEL_Helpers::get_autopoly_helper_strings());
        }

        // Get Started page: Apply Now button (AJAX + fade out)
        if ( $screen->id === 'languages_page_cpel-get-started' ) {
            wp_localize_script(
                'cpel-autopoly-helper',
                'cpelGetStartedApply',
                array(
                    'ajax_url' => admin_url( 'admin-ajax.php' ),
                    'action'   => 'cpel_ajax_set_default_language_elementor_library',
                    'applying' => __( 'Applying...', 'connect-polylang-elementor' ),
                    'applied' => __( 'Applied', 'connect-polylang-elementor' ),
                    'success'  => __( 'Language assigned successfully.', 'connect-polylang-elementor' ),
                )
            );
        }
    }

    /**
     * Assign default Polylang language to all Elementor templates (`elementor_library`)
     * that do not yet have a language.
     *
     * Triggered from the Get Started page button via admin-post.php.
     *
     * @return void
     */
    public function handle_set_default_language_elementor_library() {
        check_admin_referer( 'cpel_set_default_language_elementor_library', '_wpnonce_cpel_set_default_language_elementor_library' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to perform this action.', 'connect-polylang-elementor' ) );
        }

        $status = $this->process_set_default_language_elementor_library();
        wp_safe_redirect( admin_url( 'admin.php?page=cpel-get-started&cpel_lang_set=' . $status ) );
        exit;
    }

    /**
     * AJAX handler for assigning default language to Elementor templates.
     * Returns JSON for use by the Get Started "Apply Now" button.
     *
     * @return void
     */
    public function ajax_handle_set_default_language_elementor_library() {
        check_ajax_referer( 'cpel_set_default_language_elementor_library', '_wpnonce_cpel_set_default_language_elementor_library' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to perform this action.', 'connect-polylang-elementor' ) ) );
        }

        $status = $this->process_set_default_language_elementor_library();
        wp_send_json_success( array( 'status' => $status ) );
    }

    /**
     * Save the "main admin domain" setting of the Elementor editor.
     *
     * @since 2.7.0
     *
     * @return void
     */
    public function handle_save_editor_domain() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to perform this action.', 'connect-polylang-elementor' ), '', array( 'response' => 403 ) );
        }

        check_admin_referer( 'cpel_save_editor_domain' );

        update_option( 'cpel_editor_main_domain', isset( $_POST['cpel_editor_main_domain'] ) ? '1' : '0' );

        wp_safe_redirect( admin_url( 'admin.php?page=cpel-get-started&cpel_editor_domain=saved#cpel-editor-domain' ) );
        exit;
    }

    /**
     * Process assigning default Polylang language to Elementor templates.
     *
     * At most 10 batches of 200 per request, so large sites stay within time and memory limits.
     *
     * @return int 0 on failure, 1 on success (all done), 2 when nothing to update,
     *             3 when this request assigned some and more are left (call again).
     */
    private function process_set_default_language_elementor_library() {
        if ( ! function_exists( 'PLL' ) || ! function_exists( 'pll_get_post_language' ) ) {
            return 0;
        }

        $model = PLL()->model;
        $lang  = $model->get_default_language();

        if ( ! $lang ) {
            return 0;
        }

        // Batches of 200: assigned templates drop out of the next query.
        $updated  = false;
        $stuck    = false;
        $previous = array();
        for ( $batch = 0; $batch < 10; $batch++ ) {
            $ids = CPEL_Helpers::get_templates_without_language( 200 );
            if ( empty( $ids ) ) {
                break;
            }
            // The same batch came back: the language could not be set.
            if ( $ids === $previous ) {
                $stuck = true;
                break;
            }
            $model->post->set_language_in_mass( $ids, $lang );
            $updated  = true;
            $previous = $ids;
        }

        if ( ! CPEL_Helpers::get_templates_without_language( 1 ) ) {
            return $updated ? 1 : 2; // 2: nothing to update.
        }

        // Some are left: 3 asks the caller to run again; 0 when nothing could be assigned.
        return ( $updated && ! $stuck ) ? 3 : 0;
    }
    /**
     * Check if AutoPoly notice should be shown, so its CSS and JS load only then.
     * Uses the notice class itself, so the rules (capability, dismissed, screens) stay in one place.
     *
     * @return bool
     */
    private function should_show_autopoly_notice()
    {
        if (! class_exists(__NAMESPACE__ . '\\CPEL_AutoPoly_Notice') ) {
            return false;
        }

        return CPEL_AutoPoly_Notice::get_instance()->should_display_notice();
    }

}

/**
 * Initialize the main dashboard class with all required parameters
 */
function cpel_polylang_addon_settings_page()
{
    $polylang_page = CPEL_Polylang_Addons::init();
    $polylang_page->show_plugins();
}
