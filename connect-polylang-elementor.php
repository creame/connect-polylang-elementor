<?php
/**
 * Connect Polylang for Elementor
 *
 * @package           ConnectPolylangElementor
 * @license           GPL-2.0-or-later
 * @link              https://wordpress.org/plugins/connect-polylang-elementor/
 *
 * @wordpress-plugin
 * Plugin Name:       Connect Polylang for Elementor
 * Plugin URI:        https://github.com/creame/connect-polylang-elementor
 * Description:       Connect Polylang with Elementor. Display templates in the correct language, language switcher widget, language visibility conditions and dynamic tags.
 * Version:           2.7.0
 * Author:            Creame
 * Author URI:        https://crea.me/
 * License:           GPL-2.0-or-later
 * License URI:       https://opensource.org/licenses/GPL-2.0
 * Text Domain:       connect-polylang-elementor
 * Domain Path:       /languages/
 * Requires at least:       5.4
 * Requires PHP:      7.0
 * Requires Plugins:  polylang, elementor
 * Elementor tested up to: 4.4.4
 * Elementor Pro tested up to: 4.4.4
 *
 * Copyright (c) 2021 Paco Toledo - CREAME
 * Copyright (c) 2018-2021 David Decker - DECKERWEB
 */

namespace ConnectPolylangElementor;

defined( 'ABSPATH' ) || exit;


/**
 * Setting constants.
 *
 * @since 2.0.0
 */
define( 'CPEL_PLUGIN_VERSION', '2.7.0' );
define( 'CPEL_FILE', __FILE__ );
define( 'CPEL_DIR', plugin_dir_path( CPEL_FILE ) );
define( 'CPEL_BASENAME', plugin_basename( CPEL_FILE ) );


/**
 * Dynamically loads the class attempting to be instantiated elsewhere in the plugin.
 *
 * @since 2.0.0
 */
spl_autoload_register(
	function ( $class ) {
		$prefix   = __NAMESPACE__; // project-specific namespace prefix.
		$base_dir = __DIR__ . '/includes'; // base directory for the namespace prefix.

		// Does the class use the namespace prefix? No, move to the next registered autoloader.
		$len = strlen( $prefix );
		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		$relative_class_name = substr( $class, $len );

		// Replace the namespace prefix with the base directory, replace namespace
		// separators with directory separators in the relative class name,
		// append with .php and transform CamelCase to lower-dashed.
		$file = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class_name );
		$file = strtolower( preg_replace( '/([a-zA-Z])(?=[A-Z])/', '$1-', $file ) );
		$path = $base_dir . $file . '.php';

		if ( file_exists( $path ) ) {
			require $path;
		}
	}
);


// Initialize plugin.
add_action( 'plugins_loaded', 'ConnectPolylangElementor\\setup', 20 );
// After Elementor builds its files manager on init priority 0.
add_action( 'init', 'ConnectPolylangElementor\\maybe_upgrade', 20 );
/**
 * Remember to show the Get Started page after this plugin is activated.
 *
 * No redirect here: an exit during activation would stop bulk, WP-CLI and AJAX activations.
 *
 * @since 2.7.0
 * @param bool $network_wide Whether the plugin is network activated.
 */
function set_activation_redirect( $network_wide = false ) {
	// phpcs:ignore WordPress.Security.NonceVerification -- Read-only check; core verified the bulk activation request.
	$bulk = isset( $_REQUEST['action'] ) && 'activate-selected' === sanitize_key( wp_unslash( $_REQUEST['action'] ) );
	if ( $network_wide || $bulk || wp_doing_ajax() || defined( 'WP_CLI' ) ) {
		return;
	}
	set_transient( 'cpel_activation_redirect', 1, 30 );
}
register_activation_hook( __FILE__, 'ConnectPolylangElementor\\set_activation_redirect' );

/**
 * Open the Get Started page once, on the next normal admin page load after activation.
 *
 * @since 2.5.6
 */
function redirect_on_activation() {
	if ( ! get_transient( 'cpel_activation_redirect' ) ) {
		return;
	}
	delete_transient( 'cpel_activation_redirect' );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the bulk activation screen.
	if ( wp_doing_ajax() || defined( 'WP_CLI' ) || is_network_admin() || isset( $_GET['activate-multi'] )
		|| ! current_user_can( 'manage_options' ) || ! cpel_is_polylang_active() ) {
		return;
	}

	wp_safe_redirect( admin_url( 'admin.php?page=cpel-get-started' ) );
	exit;
}
add_action( 'admin_init', 'ConnectPolylangElementor\\redirect_on_activation' );
// Fixes CROSS Domain issues (add before Elementor & Polylang start).
add_filter( 'plugins_url', 'ConnectPolylangElementor\\fix_cross_domain_assets' );
add_filter( 'pll_context', 'ConnectPolylangElementor\\fix_elementor_editor_context' );
// Polylang picks the language on plugins_loaded, before setup().
add_filter( 'pll_get_current_language', 'ConnectPolylangElementor\\fix_elementor_preview_language' );


/**
 * Plugin setup.
 *
 * @since 2.0.0
 *
 * @return void
 */
function setup() {

	require CPEL_DIR . 'includes/functions.php';
    require CPEL_DIR . 'helpers/cpel-helpers.php';
	if ( cpel_is_polylang_api_active() && cpel_is_elementor_active() ) {

		ElementorAssets::instance();
		ConnectPlugins::instance();
		LanguageVisibility::instance();
		DynamicTags\Manager::instance();
		Finder\Manager::instance();
		Widgets\Manager::instance();

	}

	if ( is_admin() || is_network_admin() ) {
        // Initialize dashboard
		require_once CPEL_DIR . 'admin/dashboard/cpel-dashboard.php';
		cpel_polylang_addon_settings_page();
		 // Initialize Floating Switcher Settings
		 require_once CPEL_DIR . 'admin/class-cpel-floating-switcher-settings.php';
		 \ConnectPolylangElementor\CPEL_Floating_Lang_Switcher_Settings::get_instance();
		 require_once CPEL_DIR . 'admin/class-cpel-autopoly-notice.php';
		AdminExtras::instance();
		require_once CPEL_DIR . 'admin/class-cpel-autopoly-promotion.php';
		new CPEL_AutoPoly_Promotion();

	}
	if (!is_admin()) {
		require_once CPEL_DIR . 'includes/class-cpel-floating-switcher-frontend.php';
	}
}

/**
 * Run one-time tasks after the plugin is installed or updated.
 *
 * Compares the stored version with CPEL_PLUGIN_VERSION, so the tasks run
 * once per version and not on every request.
 *
 * @since 2.7.0
 *
 * @return void
 */
function maybe_upgrade() {

	if ( get_option( 'cpel_plugin_version' ) === CPEL_PLUGIN_VERSION ) {
		return;
	}

	// Custom CSS saved before 2.7.0 went through wp_kses(), which stored > and & as entities.
	$config = get_option( 'cpel_floating_switcher_config' );
	if ( is_array( $config ) && ! empty( $config['customCss'] ) && is_string( $config['customCss'] ) ) {
		$css = strtr(
			$config['customCss'],
			array(
				'&gt;'  => '>',
				'&amp;' => '&',
			)
		);
		if ( $css !== $config['customCss'] ) {
			$config['customCss'] = wp_strip_all_tags( $css );
			update_option( 'cpel_floating_switcher_config', $config );
		}
	}

	// The Language Switcher widget controls and styles change between versions:
	// rebuild Elementor's CSS files, as Elementor does after its own updates.
	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}

	update_option( 'cpel_plugin_version', CPEL_PLUGIN_VERSION );
}

/**
 * Load the Elementor preview in the language of the edited post
 *
 * When the editor stays on the main admin domain, the domain no longer tells
 * Polylang the language of the preview.
 *
 * @since 2.7.0
 *
 * @param \PLL_Language|false $curlang Language found by Polylang.
 * @return \PLL_Language|false
 */
function fix_elementor_preview_language( $curlang ) {

	$post_id = isset( $_GET['elementor-preview'] ) ? absint( $_GET['elementor-preview'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the preview screen, nothing is saved.

	if ( ! $post_id || '1' !== get_option( 'cpel_editor_main_domain' ) || ! function_exists( 'PLL' ) ) {
		return $curlang;
	}

	$pll = PLL();

	// Only when each language has its own domain.
	if ( ! $pll || 3 !== $pll->options['force_lang'] ) {
		return $curlang;
	}

	// Only for logged-in users. The current user is not set up yet, so check the login cookie directly.
	if ( ! wp_validate_auth_cookie( '', 'logged_in' ) ) {
		return $curlang;
	}

	$language = $pll->model->post->get_language( $post_id );

	return $language ? $language : $curlang;

}

/**
 * Fixes cross origin domain issues with Elementor and Polylang
 *
 * Must be run before loading Elementor.
 *
 * View https://github.com/polylang/polylang/issues/590
 * View https://gist.github.com/JoryHogeveen/1a9f41406f2e1f1b542d725a1954f774
 *
 * @since 2.1.0
 * @param  string $url
 * @return string
 */
function fix_cross_domain_assets( $url ) {

	if ( false === strpos( $url, 'elementor' ) ) {
		return $url;
	}

	if ( defined( 'WP_CLI' ) ) {
		return $url;
	}

	$pll_options = get_option( 'polylang' );

	// Is a multidomain configuration.
	if ( isset( $pll_options['force_lang'], $_SERVER['HTTP_HOST'] ) && 3 === $pll_options['force_lang'] && ! empty( $pll_options['domains'] ) ) {

		$srv_host = wp_parse_url( '//' . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ), PHP_URL_HOST );
		$url_host = wp_parse_url( $url, PHP_URL_HOST );

		if ( $url_host ) {
			foreach ( $pll_options['domains'] as $domain ) {
				$domain_host = wp_parse_url( $domain, PHP_URL_HOST );
				if ( $domain_host === $srv_host ) {
					$url = str_replace( $url_host, $srv_host, $url );
					break;
				}
			}
		}
	}

	return $url;

}

/**
 * Fix Elementor editor context
 *
 * Load PLL_Admin class for Elementor editor.
 *
 * @since 2.1.0
 * @param  string $class
 * @return string
 */
function fix_elementor_editor_context( $class ) {

	return 'PLL_Frontend' === $class && is_admin() && isset( $_GET['action'] ) && 'elementor' === sanitize_key( wp_unslash( $_GET['action'] ) ) ? 'PLL_Admin' : $class; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the current screen, nothing is saved.

}

