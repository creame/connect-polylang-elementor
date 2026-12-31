<?php

defined( 'ABSPATH' ) || exit;


/**
 * Is Elementor (free) plugin active or not?
 *
 * @since  1.0.0
 *
 * @return bool TRUE if plugin is active, FALSE otherwise.
 */
function cpel_is_elementor_active() {

	return defined( 'ELEMENTOR_VERSION' );

}

/**
 * Check Elementor version
 *
 * @since 2.0.0
 *
 * @param string $ver version to compare.
 * @return bool
 */
function cpel_elementor_min_version( $ver ) {

	return cpel_is_elementor_active() && version_compare( ELEMENTOR_VERSION, $ver, '>=' );

}

/**
 * Is Elementor Pro plugin active or not?
 *
 * @since  1.0.0
 *
 * @return bool TRUE if plugin is active, FALSE otherwise.
 */
function cpel_is_elementor_pro_active() {

	return defined( 'ELEMENTOR_PRO_VERSION' );

}

/**
 * Is Polylang (free) OR Polylang Pro (Premium) plugin active or not?
 *   Note: This is for checking the base Polylang functionality which is
 *         identical in free and Pro version.
 *
 * @since  1.0.0
 *
 * @return bool TRUE if plugin is active, FALSE otherwise.
 */
function cpel_is_polylang_active() {

	return defined( 'POLYLANG_BASENAME' );

}

/**
 * Is Polylang Pro (Premium) plugin active or not?
 *
 * @since  1.0.0
 *
 * @return bool TRUE if plugin is active, FALSE otherwise.
 */
function cpel_is_polylang_pro_active() {

	return defined( 'POLYLANG_PRO' );

}

/**
 * Is Polylang API active
 *
 * @since  2.0.8
 *
 * @return bool TRUE if plugin is active, FALSE otherwise.
 */
function cpel_is_polylang_api_active() {

	return cpel_is_polylang_active() && function_exists( 'pll_get_post' );

}

/**
 * Is Polylang Multidomain
 *
 * @since  2.1.1
 *
 * @return bool TRUE if is polylang multi-domain configuration, FALSE otherwise.
 */
function cpel_is_polylang_multidomain() {

	return cpel_is_polylang_api_active() && 3 === PLL()->options['force_lang'] && ! empty( PLL()->options['domains'] );

}

/**
 * Open the Elementor editor on the main admin domain
 *
 * Optional setting for sites with one domain per language. When it is off, each
 * post is edited on the domain of its own language.
 *
 * @since  2.7.0
 *
 * @return bool TRUE if the editor must stay on the main admin domain, FALSE otherwise.
 */
function cpel_use_main_editor_domain() {

	return cpel_is_polylang_multidomain() && '1' === get_option( 'cpel_editor_main_domain' );

}

/**
 * Host (and port) of the main admin domain, from the WordPress Address setting
 *
 * @since  2.7.0
 *
 * @return string Host, or empty string if unknown.
 */
function cpel_get_main_admin_host() {

	$host = (string) wp_parse_url( get_option( 'siteurl' ), PHP_URL_HOST );
	$port = wp_parse_url( get_option( 'siteurl' ), PHP_URL_PORT );

	return $host && $port ? $host . ':' . $port : $host;

}

/**
 * Move an URL to the main admin domain, keeping its path and query
 *
 * @since  2.7.0
 *
 * @param  string $url Absolute URL.
 * @return string
 */
function cpel_url_to_main_admin_domain( $url ) {

	$host = cpel_get_main_admin_host();

	return $host ? preg_replace( '~^(https?://)[^/?#]+~i', '${1}' . $host, $url ) : $url;

}

/**
 * Is Elementor Editor
 *
 * @since  2.3.0
 *
 * @return bool TRUE if is Elementor Editor, FALSE otherwise.
 */
function cpel_is_elementor_editor() {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only check of the current screen, nothing is saved.
	return is_admin()
		&& isset( $_GET['action'], $_GET['post'] )
		&& 'elementor' === sanitize_key( wp_unslash( $_GET['action'] ) )
		&& absint( $_GET['post'] ) > 0;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

}

/**
 * Post ID of the document open in the Elementor editor (page load or AJAX).
 *
 * @since 2.5.6
 *
 * @return int Post ID, or 0 if not in the Elementor editor context.
 */
function cpel_get_elementor_editor_post_id() {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only reads the post ID to pick a language, nothing is saved. Elementor checks the nonce of its own AJAX request.
	if ( cpel_is_elementor_editor() && isset( $_GET['post'] ) ) {
		return absint( $_GET['post'] );
	}

	if ( wp_doing_ajax() && isset( $_REQUEST['action'], $_REQUEST['editor_post_id'] )
		&& 'elementor_ajax' === sanitize_key( wp_unslash( $_REQUEST['action'] ) ) ) {
		// Any logged-in user can send this request, so trust the ID only for users who can edit that post.
		$post_id = absint( $_REQUEST['editor_post_id'] );
		return $post_id && current_user_can( 'edit_post', $post_id ) ? $post_id : 0;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	return 0;

}

/**
 * Post ID of the Elementor editor that made the current request, from the referer.
 *
 * Used for REST requests made from the editor, which don't carry the post ID.
 *
 * @since 2.6.0
 *
 * @return int Post ID, or 0 if the referer is not the Elementor editor.
 */
function cpel_get_elementor_editor_referer_post_id() {

	if ( empty( $_SERVER['HTTP_REFERER'] ) ) {
		return 0;
	}

	$query = array();
	wp_parse_str( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_QUERY ), $query );

	$post_id = isset( $query['action'], $query['post'] ) && 'elementor' === $query['action'] ? absint( $query['post'] ) : 0;

	// Anyone can send any Referer, so trust it only for users who can edit that post in Elementor.
	return $post_id && current_user_can( 'edit_post', $post_id ) ? $post_id : 0;

}

/**
 * Polylang language slug for the document open in the Elementor editor.
 *
 * @since 2.5.6
 *
 * @return string Language slug, or empty string if unknown.
 */
function cpel_get_elementor_editor_language() {

	$post_id = cpel_get_elementor_editor_post_id();

	return $post_id ? (string) pll_get_post_language( $post_id ) : '';

}

/**
 * Is post a translation in secondary language
 *
 * @since  2.0.0
 *
 * @return bool TRUE if is a translation, FALSE otherwise.
 */
function cpel_is_translation( $post_id = null ) {

	$post_id = $post_id ? $post_id : get_the_ID();
	$default = pll_default_language();

	return pll_get_post_language( $post_id ) !== $default && pll_get_post( $post_id, $default );

}

/**
 * Polylang uses SVG flags (Polylang 3.9+)
 *
 * @since 2.6.0
 *
 * @return bool
 */
function cpel_polylang_has_svg_flags() {

	return defined( 'POLYLANG_VERSION' ) && version_compare( POLYLANG_VERSION, '3.9', '>=' );

}

/**
 * Flag code
 *
 * Polylang builtin flags are in 'polylang/flags/{code}.png' (Polylang < 3.9)
 * or in 'vendor/wpsyntex/flags/{code}.svg' (Polylang 3.9+).
 *
 * @since 2.0.0
 * @since 2.0.5 don't return code for custom flags
 * @since 2.6.0 support Polylang 3.9+ SVG flags
 *
 * @param  string $flag_url full flag url.
 * @return string|bool  flag code or false
 */
function cpel_flag_code( $flag_url ) {

	return preg_match( '/(?:polylang|wpsyntex)\/flags\/([\w.-]+)\.(?:jpg|png|svg)$/i', (string) $flag_url, $matchs ) ? $matchs[1] : false;

}

/**
 * Legacy flag code (Polylang < 3.9)
 *
 * Polylang 3.9 renamed some regional flags, CPEL flags, emojis and styles use the legacy codes.
 *
 * @see PLL_Upgrade::upgrade_3_9()
 *
 * @since 2.6.0
 *
 * @param  string $flag_code flag code.
 * @return string legacy flag code
 */
function cpel_flag_legacy_code( $flag_code ) {

	$legacy = array(
		'ar.lang'  => 'arab',
		'es-pv'    => 'basque',
		'es-ct'    => 'catalonia',
		'gb-eng'   => 'england',
		'eo.lang'  => 'esperanto',
		'es-ga'    => 'galicia',
		'iq-kr'    => 'kurdistan',
		'oci.lang' => 'occitania',
		'ca-qc'    => 'quebec',
		'gb-sct'   => 'scotland',
		'bo.lang'  => 'tibet',
		'it-34'    => 'veneto',
		'gb-wls'   => 'wales',
	);

	return isset( $legacy[ $flag_code ] ) ? $legacy[ $flag_code ] : (string) $flag_code;

}

/**
 * Flag HTML
 *
 * Wrapper of PLL_Language::get_flag_html(), its signature changed in Polylang 3.9.
 *
 * @since 2.6.0
 *
 * @param  array  $flag flag information (src, width, height).
 * @param  string $alt  alt attribute.
 * @return string flag img tag.
 */
function cpel_flag_html( $flag, $alt = '' ) {

	return cpel_polylang_has_svg_flags() ? \PLL_Language::get_flag_html( $flag, $alt ) : \PLL_Language::get_flag_html( $flag, '', $alt );

}

/**
 * Scalable flag URL
 *
 * Polylang 3.9+ builtin flags are SVG, older versions use CPEL SVG flags.
 * Custom flags are always returned untouched.
 *
 * @since 2.6.0
 *
 * @param  string $flag_url Polylang flag url.
 * @return string scalable flag url (or the original url).
 */
function cpel_flag_scalable_url( $flag_url ) {

	$flag_code = cpel_flag_code( $flag_url );

	if ( ! $flag_code ) {
		return (string) $flag_url;
	}

	// Polylang SVG flag (if the flag file exists).
	if ( cpel_polylang_has_svg_flags() && preg_match( '/\.svg$/i', $flag_url ) ) {
		$flag_information = \PLL_Language::get_flag_information( $flag_code );

		if ( ! empty( $flag_information['url'] ) ) {
			return (string) $flag_url;
		}
	}

	$flag_svg = cpel_flag_svg( $flag_code );

	return $flag_svg ? $flag_svg['url'] : (string) $flag_url;

}

/**
 * Percent-encode square brackets in a URL.
 *
 * Language URLs can carry the visitor's own query string. esc_url() keeps
 * "[" and "]" when the query holds a second copy of the site origin, and
 * do_shortcode() (the_content, priority 11) then runs any shortcode found
 * in the printed link. Percent-encoding the brackets stops that match.
 *
 * @since 2.5.6
 *
 * @param  string $url URL.
 * @return string URL without raw square brackets.
 */
function cpel_encode_url_brackets( $url ) {

	return str_replace( array( '[', ']' ), array( '%5B', '%5D' ), (string) $url );

}

/**
 * Escape a language URL for output inside post content.
 *
 * @since 2.5.6
 *
 * @param  string $url Language URL.
 * @return string Escaped URL safe to print in an href attribute.
 */
function cpel_esc_language_url( $url ) {

	return cpel_encode_url_brackets( esc_url( (string) $url ) );

}

/**
 * SVG flag info
 *
 * @since 2.0.0
 *
 * @param  string $flag_code flag two letters code.
 * @return array|bool  SVG flag info or false
 */
function cpel_flag_svg( $flag_code ) {

	$flag_code = cpel_flag_legacy_code( $flag_code );

	if ( ! preg_match( '/^[\w-]+$/', $flag_code ) ) {
		return false;
	}

	$flag_path = "/assets/flags/$flag_code.svg";

	if ( file_exists( CPEL_DIR . $flag_path ) ) {
		return array(
			'path' => $flag_path,
			'url'  => plugins_url( $flag_path, CPEL_FILE ),
		);
	}

	return false;

}

/**
 * Flag emoji
 *
 * @since 2.4.0
 *
 * @param  string $flag_code flag code.
 * @return string|false  flag emoji or false
 */
function cpel_flag_emoji( $flag_code ) {

	$emojis = include __DIR__ . '/util/emojis.php';
	$legacy = cpel_flag_legacy_code( $flag_code );

	return apply_filters( 'cpel/filter/flag_emoji', isset( $emojis[ $legacy ] ) ? $emojis[ $legacy ] : false, $flag_code );

}
