<?php
namespace ConnectPolylangElementor\Widgets;

use Elementor\Plugin;

defined( 'ABSPATH' ) || exit;


class Manager {

	use \ConnectPolylangElementor\Util\Singleton;

	/**
	 * __construct
	 *
	 * @return void
	 */
	private function __construct() {

		$hook = cpel_elementor_min_version( '3.5.0' )
			? 'elementor/widgets/register'
			: 'elementor/widgets/widgets_registered';

		add_action( $hook, array( $this, 'register_widget' ) );
		add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'register_styles' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_scripts' ) );

	}

	/**
	 * Register widget
	 *
	 * @since 2.0.0
	 *
	 * @access private
	 */
	public function register_widget() {

		if ( cpel_elementor_min_version( '3.5.0' ) ) {
			Plugin::instance()->widgets_manager->register( new PolylangLanguageSwitcher() );
		} else {
			Plugin::instance()->widgets_manager->register_widget_type( new PolylangLanguageSwitcher() );
		}

	}

	/**
	 * Register widget styles
	 *
	 * @since  2.0.0
	 *
	 * @return void
	 */
	public function register_styles() {

		$script = '/assets/css/language-switcher.' . ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? 'css' : 'min.css' );

		wp_register_style( 'cpel-language-switcher', plugins_url( $script, CPEL_FILE ), '', CPEL_PLUGIN_VERSION );

	}

	/**
	 * Register the widget dropdown script.
	 *
	 * Loaded in the footer, only on pages that use the widget (see the widget's get_script_depends()).
	 *
	 * @since 2.7.0
	 *
	 * @return void
	 */
	public function register_scripts() {
		$script = '/assets/js/language-switcher.' . ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? 'js' : 'min.js' );

		wp_register_script( 'cpel-language-switcher', plugins_url( $script, CPEL_FILE ), array( 'elementor-frontend' ), CPEL_PLUGIN_VERSION, true );
	}

}
