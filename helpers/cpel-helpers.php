<?php
/**
 * Connect Polylang Elementor Helpers Class
 *
 * @package Connect_Polylang_Elementor
 * @since 2.5.6
 */

namespace ConnectPolylangElementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class CPEL_Helpers
 *
 * Helper functions for Connect Polylang Elementor plugin.
 *
 * @since 2.5.6
 */
class CPEL_Helpers {

	/**
	 * Most languages the floating switcher can show side by side.
	 * With more languages it is shown as a dropdown.
	 *
	 * @since 2.7.0
	 */
	const FLOATER_SIDE_BY_SIDE_MAX_LANGUAGES = 3;

	/**
	 * Whether the floating switcher may use the Side by Side type.
	 *
	 * @since 2.7.0
	 *
	 * @return bool True when the site has few enough languages.
	 */
	public static function is_floater_side_by_side_allowed() {
		if ( ! function_exists( 'pll_languages_list' ) ) {
			return true;
		}

		return count( pll_languages_list() ) <= self::FLOATER_SIDE_BY_SIDE_MAX_LANGUAGES;
	}

	/**
	 * Whether the request is the Elementor editor or its preview frame.
	 *
	 * @since 2.7.0
	 *
	 * @return bool True inside the Elementor editor or preview.
	 */
	public static function is_elementor_preview() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}

		$elementor = \Elementor\Plugin::$instance;

		return ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() )
			|| ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() );
	}

	/**
	 * Extract flag code from flag URL.
	 *
	 * @since 2.5.6
	 *
	 * @param string $flag_url The URL of the flag image.
	 * @return string|false The flag code if found, false otherwise.
	 */
	public static function get_flag_code( $flag_url ) {
		return cpel_flag_code( $flag_url );
	}

	/**
	 * Get country flag HTML for a specific language.
	 *
	 * @since 2.5.6
	 *
	 * @param string $flag_url The URL of the flag image.
	 * @param string $lang     The language code.
	 * @return string The HTML markup for the flag.
	 */
	public static function get_country_flag( $flag_url, $lang ) {
		$flag = array( 'src' => cpel_flag_scalable_url( $flag_url ) );

		return cpel_flag_html( $flag, $lang );
	}

	/**
	 * Scalable flag URL: Polylang 3.9+ SVG flag, or plugin's SVG flag for older Polylang.
	 * Consolidated method to avoid duplication across frontend and admin.
	 *
	 * @since 2.5.6
	 *
	 * @param string $polylang_flag_url Polylang flag URL.
	 * @return string Plugin's SVG flag URL or original if not found.
	 */
	public static function get_plugin_flag_url( $polylang_flag_url ) {
		return cpel_flag_scalable_url( $polylang_flag_url );
	}

	/**
	 * Check if required plugin dependencies are active.
	 * Consolidated check to avoid repetition.
	 *
	 * @since 2.5.6
	 *
	 * @return bool True if Polylang and Elementor are active.
	 */
	public static function is_dependencies_active() {
		global $polylang;
		
		// Check if Polylang is loaded
		if ( ! isset( $polylang ) ) {
			return false;
		}
		
		// Check if Elementor is active
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		
		if ( ! is_plugin_active( 'elementor/elementor.php' ) ) {
			return false;
		}
		
		return true;
	}

	/**
	 * Get language name based on display mode.
	 * Consolidated method to format language names consistently.
	 *
	 * @since 2.5.6
	 *
	 * @param array  $lang Language data from Polylang.
	 * @param string $mode Display mode: 'full', 'short', or 'none'.
	 * @return string Formatted language name.
	 */
	public static function get_language_name( $lang, $mode ) {
		switch ( $mode ) {
			case 'full':
				return $lang['name'];
			case 'short':
				return strtoupper( $lang['slug'] );
			case 'none':
			default:
				return '';
		}
	}

	/**
	 * Main file of the free AutoPoly plugin (WordPress.org).
	 *
	 * @since 2.7.0
	 */
	const AUTOPOLY_FREE_FILE = 'automatic-translations-for-polylang/automatic-translation-for-polylang.php';

	/**
	 * Main file of AutoPoly Pro (uploaded by the user, never downloaded by this plugin).
	 *
	 * @since 2.7.0
	 */
	const AUTOPOLY_PRO_FILE = 'autopoly-ai-translation-for-polylang-pro/autopoly-ai-translation-for-polylang-pro.php';

	/**
	 * Get the main file of AutoPoly Pro.
	 *
	 * Pro is uploaded by the user, so an active copy can be in a renamed folder.
	 *
	 * @since  2.7.0
	 * @return string Plugin file path, or an empty string when Pro is not installed.
	 */
	public static function get_autopoly_pro_file() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();

		foreach ( array_keys( $plugins ) as $file ) {
			if ( basename( $file ) === basename( self::AUTOPOLY_PRO_FILE ) && is_plugin_active( $file ) ) {
				return $file;
			}
		}

		return isset( $plugins[ self::AUTOPOLY_PRO_FILE ] ) ? self::AUTOPOLY_PRO_FILE : '';
	}

	/**
	 * Whether AutoPoly Pro is installed (active or not).
	 *
	 * @since  2.7.0
	 * @return bool
	 */
	public static function is_autopoly_pro_installed() {
		return '' !== self::get_autopoly_pro_file();
	}

	/**
	 * Get AutoPoly plugin file path: Pro when it is installed, otherwise the free plugin.
	 *
	 * @since 2.5.6
	 * @return string Plugin file path.
	 */
	public static function get_autopoly_plugin_file() {
		$pro_file = self::get_autopoly_pro_file();

		return $pro_file ? $pro_file : self::AUTOPOLY_FREE_FILE;
	}

    /**
     * Get plugin URL (cached)
     *
     * @since 2.5.6
     * @return string Plugin URL
     */
     public static function get_plugin_url() {
    static $url = null;
    if ( $url === null ) {
        $url = plugins_url( '/', CPEL_FILE );
    }
    return $url;
     }

	/**
	 * Check AutoPoly plugin status.
	 *
	 * 'installed' and 'active' describe Pro when it is installed, otherwise the free plugin.
	 * 'any_active' is true when either of them is active, 'is_pro' when Pro is installed.
	 *
	 * @since 2.5.6
	 * @return array Status with 'installed', 'active', 'any_active' and 'is_pro' booleans and the 'settings_url'.
	 */
	public static function get_autopoly_status() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		
		$plugin_file = self::get_autopoly_plugin_file();
		$all_plugins = get_plugins();
		
		return array(
			'installed'    => isset( $all_plugins[ $plugin_file ] ),
			'active'       => is_plugin_active( $plugin_file ),
			'any_active'   => is_plugin_active( $plugin_file ) || is_plugin_active( self::AUTOPOLY_FREE_FILE ),
			'is_pro'       => self::AUTOPOLY_FREE_FILE !== $plugin_file,
			'settings_url' => self::get_autopoly_action_url( true ),
		);
	}

	/**
	 * Get button text based on AutoPoly status.
	 *
	 * @since 2.5.6
	 * @param array $status Status array from get_autopoly_status().
	 * @return string Button text.
	 */
	public static function get_autopoly_button_text( $status ) {
		if ( $status['active'] ) {
			return __( 'Go to Settings', 'connect-polylang-elementor' );
		}
		if ( $status['installed'] ) {
			return __( 'Activate', 'connect-polylang-elementor' );
		}
		return __( 'Install AutoPoly', 'connect-polylang-elementor' );
	}

	/**
	 * Translated texts for autopoly-helper.js (passed with wp_localize_script()).
	 *
	 * @since  2.7.0
	 * @return array Texts and whether AutoPoly is already installed.
	 */
	public static function get_autopoly_helper_strings() {
		$status = self::get_autopoly_status();

		return array(
			'installing' => __( 'Installing...', 'connect-polylang-elementor' ),
			'activating' => __( 'Activating...', 'connect-polylang-elementor' ),
			'activated'  => __( 'Activated', 'connect-polylang-elementor' ),
			'settings'   => __( 'Go to Settings', 'connect-polylang-elementor' ),
			'failed'     => __( 'Installation failed. Please try again.', 'connect-polylang-elementor' ),
			'network'    => __( 'Network error. Please check your connection.', 'connect-polylang-elementor' ),
			'installed'  => (bool) $status['installed'],
		);
	}

	/**
	 * Get AutoPoly action URL (dashboard or install).
	 *
	 * @since 2.5.6
	 * @param bool $is_active Whether plugin is active.
	 * @return string URL.
	 */
	public static function get_autopoly_action_url( $is_active ) {
		if ( ! $is_active ) {
			return 'plugin-install.php?s=autopoly&tab=search&type=term';
		}

		// Free and Pro have their own settings pages.
		return admin_url( 'admin.php?page=' . ( self::is_autopoly_pro_installed() ? 'polylang-atfpp-dashboard' : 'polylang-atfp-dashboard' ) );
	}

	/**
	 * Product page of AutoPoly Pro for the Get Pro button.
	 *
	 * @since  2.7.0
	 * @param  string $context Where the button is shown, for UTM tracking.
	 * @return string URL, or an empty string when Pro is already installed.
	 */
	public static function get_autopoly_pro_url( $context ) {
		if ( self::is_autopoly_pro_installed() ) {
			return '';
		}

		return 'https://coolplugins.net/product/autopoly-ai-translation-for-polylang/?ref=creame&utm_source=cpel_plugin&utm_medium=inside&utm_campaign=get_pro&utm_content=' . rawurlencode( $context );
	}

	/**
	 * Render AutoPoly promotional box.
	 * Complete HTML rendering - no duplication needed.
	 *
	 * @since 2.5.6
	 * @param string $context Context identifier for UTM tracking.
	 */
	public static function render_autopoly_promo_box( $context = 'default' ) {
		$status = self::get_autopoly_status();
		$is_active = $status['active'];
		$button_text = self::get_autopoly_button_text( $status );
		$action_url = self::get_autopoly_action_url( $is_active );
		$pro_url    = self::get_autopoly_pro_url( $context );
		$plugin_url = CPEL_Helpers::get_plugin_url();
		?>
		<div class="cpel-promo-box">
			<div class="cpel-promo-main">
				<div class="cpel-promo-image-section">
					<img
						class="cpel-promo-image"
						src="<?php echo esc_url( $plugin_url . 'admin/dashboard/assets/images/autopoly-ai-translation-for-polylang-pro.png' ); ?>"
						alt="<?php echo esc_attr__( 'AutoPoly logo', 'connect-polylang-elementor' ); ?>"
					>
				</div>

				<div class="cpel-promo-text-section">
					<div class="cpel-promo-header-row">
						<strong class="cpel-promo-title">
							<?php
							echo $status['is_pro']
								? esc_html__( 'AutoPoly - AI Translation For Polylang (Pro)', 'connect-polylang-elementor' )
								: esc_html__( 'AutoPoly - AI Translation For Polylang', 'connect-polylang-elementor' );
							?>
						</strong>
					</div>

					<p class="cpel-promo-subtitle">
						<?php echo esc_html__( 'Translate your Polylang website with AI, along with bulk translation, glossary, re-translation, and more.', 'connect-polylang-elementor' ); ?>
					</p>
				</div>
			</div>

			<div class="cpel-promo-actions">
				<?php if ( ! $is_active ) : ?>
					<button
						class="button button-primary cpel-promo-button cpel-autopoly-action-btn"
						type="button"
						data-context="<?php echo esc_attr( $context ); ?>"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'cpel_install_autopoly' ) ); ?>"
					>
						<?php echo esc_html( $button_text ); ?>
					</button>
				<?php else : ?>
					<a
						href="<?php echo esc_url( $action_url ); ?>"
						class="button button-primary cpel-promo-button"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php echo esc_html( $button_text ); ?>
					</a>
				<?php endif; ?>

				<?php if ( $pro_url ) : ?>
					<a
						href="<?php echo esc_url( $pro_url ); ?>"
						class="button cpel-promo-button cpel-promo-button-pro"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php esc_html_e( 'Get Pro', 'connect-polylang-elementor' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * IDs of Elementor templates that have no Polylang language yet.
	 *
	 * The database finds them (language taxonomy NOT EXISTS), so the cost
	 * does not grow with the number of templates.
	 *
	 * @since  2.7.0
	 * @param  int $limit Most IDs to return.
	 * @return int[] Template IDs.
	 */
	public static function get_templates_without_language( $limit = 1 ) {
		$query = new \WP_Query(
			array(
				'post_type'              => 'elementor_library',
				'post_status'            => 'any',
				'posts_per_page'         => max( 1, absint( $limit ) ),
				'fields'                 => 'ids',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'lang'                   => '', // Stop Polylang from limiting the query to the admin language filter.
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- NOT EXISTS replaces loading every template ID.
					array(
						'taxonomy' => 'language',
						'operator' => 'NOT EXISTS',
					),
				),
			)
		);

		return array_map( 'absint', $query->posts );
	}

	/**
	 * Default floating switcher settings, shared by the settings screen and the front end.
	 *
	 * @since  2.7.0
	 * @return array Default configuration.
	 */
	public static function get_floater_defaults() {
		$layout = array(
			'position'         => 'bottom-right',
			'width'            => 'default',
			'customWidth'      => 216,
			'padding'          => 'default',
			'customPadding'    => 0,
			'flagIconPosition' => 'before',
			'languageNames'    => 'full',
			'openOn'           => 'hover',
		);

		return array(
			'enabled'           => false,
			'type'              => 'dropdown',
			'bgColor'           => '#ffffff',
			'bgHoverColor'      => '#0000000d',
			'textColor'         => '#143852',
			'textHoverColor'    => '#1d2327',
			'borderColor'       => '#1438521a',
			'borderWidth'       => 1,
			'borderRadius'      => array( 8, 8, 0, 0 ),
			'size'              => 'normal',
			'flagShape'         => 'rect',
			'flagRadius'        => 2,
			'enableCustomCss'   => true,
			'customCss'         => '',
			'layoutCustomizer'  => array(
				'desktop' => $layout,
				'mobile'  => array_merge( $layout, array( 'openOn' => 'click' ) ),
			),
			'enableTransitions' => true,
		);
	}

	/**
	 * Fill missing keys of saved settings from the defaults, including nested arrays.
	 *
	 * @since  2.7.0
	 * @param  mixed $saved    Saved settings; anything other than an array counts as empty.
	 * @param  array $defaults Defaults to fill in.
	 * @return array Settings with every default key present.
	 */
	public static function merge_floater_defaults( $saved, $defaults ) {
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		foreach ( $defaults as $key => $default_value ) {
			if ( ! array_key_exists( $key, $saved ) ) {
				$saved[ $key ] = $default_value;
			} elseif ( is_array( $default_value ) && is_array( $saved[ $key ] ) ) {
				$saved[ $key ] = self::merge_floater_defaults( $saved[ $key ], $default_value );
			}
		}
		return $saved;
	}

	/**
	 * Sanitize the floating switcher custom CSS.
	 *
	 * Used on save and again before printing, so both run the same rules.
	 * Removes script and style tags (with the content of script blocks), so the
	 * CSS cannot close the inline style tag, plus @import of other stylesheets and
	 * the old expression() and javascript: tricks. Valid CSS characters such as
	 * <, >, & and quotes are kept, so "@media (width<600px)" is not cut off.
	 *
	 * @since  2.7.0
	 * @param  mixed $css Custom CSS from the settings.
	 * @return string Safe CSS.
	 */
	public static function sanitize_custom_css( $css ) {
		if ( ! is_string( $css ) || '' === $css ) {
			return '';
		}

		$css = wp_check_invalid_utf8( $css );
		$css = str_replace( "\0", '', $css );

		// Repeat until nothing changes, so split tags such as "</sty</style>le>" are removed too.
		do {
			$before = $css;
			$css    = preg_replace( '#<script\b[^>]*>.*?</script\s*>#is', '', $css );
			$css    = preg_replace( '#</?\s*(?:style|script)\b[^>]*>?#i', '', $css );
			$css    = preg_replace( '#@import\b[^;]*;?#i', '', $css );
			$css    = preg_replace( '#expression\s*\(|javascript\s*:#i', '', $css );
		} while ( null !== $css && $css !== $before );

		if ( null === $css ) {
			return '';
		}

		return trim( $css );
	}
}