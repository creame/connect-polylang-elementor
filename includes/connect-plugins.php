<?php
namespace ConnectPolylangElementor;

use Elementor\Core\Settings\Manager as SettingsManager;


defined( 'ABSPATH' ) || exit;


class ConnectPlugins {

	use \ConnectPolylangElementor\Util\Singleton;

	/**
	 * Kit meta keys of Elementor v4 Global Classes and Variables, shared by all kit translations.
	 *
	 * @since 2.7.0
	 *
	 * @var string[]
	 */
	const SHARED_KIT_META_KEYS = array(
		'_elementor_global_classes_post_ids',
		'_elementor_global_classes_order',
		'_elementor_global_classes_order_preview',
		'_elementor_global_classes_labels',
		'_elementor_global_classes_labels_preview',
		'_elementor_global_classes',
		'_elementor_global_classes_preview',
		'_elementor_global_classes_sync_to_v3',
		'_elementor_global_variables',
	);

	/**
	 * Current template ID.
	 *
	 * @var int|null
	 */
	private $template_id = null;

	/**
	 * Edited document language for Elementor editor REST searches.
	 *
	 * @var string
	 */
	private $rest_editor_lang = '';

	/**
	 * __construct
	 *
	 * @return void
	 */
	private function __construct() {

		// Auto add post types for translation.
		add_filter( 'pll_get_post_types', array( $this, 'add_polylang_post_types' ), 10, 2 );

		// Front template loading.
		add_filter( 'elementor/theme/get_location_templates/template_id', array( $this, 'template_id_translation' ) );
		add_filter( 'elementor/theme/get_location_templates/condition_sub_id', array( $this, 'condition_sub_id_translation' ), 10, 2 );

		// Shortcode [elementor-template] translate 'template_id'.
		add_filter( 'pre_do_shortcode_tag', array( $this, 'shortcode_template_translate' ), 10, 4 );
		// Widget Template translate 'template_id'.
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'widget_template_translate' ) );
		// Loop Grid and Loop Carousel templates and Popup dynamic tags.
		add_action( 'elementor/frontend/before_render', array( $this, 'element_translate_ids' ), 1 );
		add_action( 'elementor/theme/before_do_popup', array( $this, 'popup_location_translate' ) );
		// WordPress Widget "Elementor Library" translate 'template_id'.
		add_filter( 'widget_display_callback', array( $this, 'wp_widget_template_translate' ), 10, 2 );

		// Elementor Kit template loading.
		add_filter( 'option_elementor_active_kit', array( $this, 'elementor_kit_translation' ) );
		// Global Classes and Variables (Elementor v4) are shared by all Kit translations.
		add_filter( 'get_post_metadata', array( $this, 'shared_kit_meta_get' ), 10, 4 );
		add_filter( 'update_post_metadata', array( $this, 'shared_kit_meta_update' ), 10, 5 );
		add_filter( 'add_post_metadata', array( $this, 'shared_kit_meta_add' ), 10, 5 );
		add_filter( 'delete_post_metadata', array( $this, 'shared_kit_meta_delete' ), 10, 5 );

		// Fix home_url() for site-url Dynamic Tag and Search Form widget.
		add_filter( 'pll_home_url_white_list', array( $this, 'elementor_home_url_white_list' ) );
		add_filter( 'home_url', array( $this, 'home_url_language_dir_slash' ), 11, 2 );

		// Translate Elementor order resume page (thankyou page).
		add_filter( 'option_elementor_woocommerce_purchase_summary_page_id', 'pll_get_post' );

		// Fix search url for Search Form widget.
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'add_search_form_home_url_filter' ) );
		add_action( 'elementor/frontend/widget/after_render', array( $this, 'remove_search_form_home_url_filter' ) );

		// Elementor editor V4 REST searches (posts, terms): edited document language.
		add_filter( 'rest_request_before_callbacks', array( $this, 'elementor_rest_search_lang_start' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( $this, 'elementor_rest_search_lang_end' ) );

		if ( is_admin() ) {

			// All langs for template conditions & global widgets.
			add_action( 'parse_query', array( $this, 'query_all_languages' ), 1 );

			// Elementor editor term search (categories, tags, etc.).
			add_filter( 'get_terms_args', array( $this, 'elementor_editor_terms_lang' ), 20, 2 );

			// Empty template conditions on translations.
			add_filter( 'get_post_metadata', array( $this, 'elementor_conditions_empty_on_translations' ), 10, 3 );
			add_filter( 'pre_update_option_elementor_pro_theme_builder_conditions', array( $this, 'theme_builder_conditions_remove_empty' ) );

			// Global widgets hide language column.
			add_action( 'manage_elementor_library_posts_custom_column', array( $this, 'hide_language_column_pre' ), 9, 2 );
			add_action( 'manage_elementor_library_posts_custom_column', array( $this, 'hide_language_column_pos' ), 11, 2 );

			if ( cpel_is_elementor_pro_active() ) {
				// Update template conditions on language terms change.
				add_action( 'set_object_terms', array( $this, 'update_conditions_on_term_change' ), 10, 4 );

				// Translations conditions column.
				add_action( 'manage_elementor_library_posts_custom_column', array( $this, 'instances_column_pre' ), 9, 2 );
				add_action( 'manage_elementor_library_posts_custom_column', array( $this, 'instances_column_pos' ), 11, 2 );
			}

			// Don't add "_elementor_css" meta.
			add_filter( 'update_post_metadata', array( $this, 'prevent_elementor_css_meta' ), 10, 3 );
			add_action( 'pll_post_synchronized', array( $this, 'bulk_delete_elementor_css_meta' ), 10, 3 );

			// Edit links for each language domain.
			if ( cpel_is_polylang_multidomain() ) {

				add_filter( 'post_row_actions', array( $this, 'fix_edit_link' ), 12, 2 );
				add_filter( 'page_row_actions', array( $this, 'fix_edit_link' ), 12, 2 );

				add_filter( 'elementor/document/urls/edit', array( $this, 'fix_elementor_edit_link' ), 10, 2 );
			}
		}

		// Check if Elementor is installed and its version is greater than 3.25.0.
		if ( cpel_elementor_min_version( '3.25.0' ) ) {
			// Elementor 3.25.0 introduced a new way to handle language switcher controls.
			add_action( 'elementor/documents/register_controls', array( $this, 'register_language_switcher_controls' ) );
		} else {
			// Deprecated way to handle language switcher controls.
			// Elementor editor menu links to translations.
			add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'elementor_editor_script' ) );
		}
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'elementor_editor_style' ) );

		// Elementor Site Editor template tweaks.
		add_filter( 'elementor-pro/site-editor/data/template', array( $this, 'elementor_site_editor_template' ) );

	}

	/**
	 * Enable Elementor-specific post types automatically for Polylang translation
	 *
	 * @link   https://polylang.pro/doc/filter-reference/
	 *
	 * @since  2.0.0
	 *
	 * @param array $types The list of post type names for which Polylang manages language and translations.
	 * @param bool  $is_settings  True when displaying the list in Polylang settings.
	 * @return array The list of post type names for which Polylang manages language and translations
	 */
	public function add_polylang_post_types( $types, $is_settings ) {

		$relevant_types = apply_filters(
			'cpel/filter/polylang/post_types',
			array(
				'elementor_library',   // Elementor.
				'e-landing-page',      // Elementor Landing pages.
				'oceanwp_library',     // OceanWP Library.
				'astra-advanced-hook', // Astra Custom Layouts (Astra Pro).
				'gp_elements',         // GeneratePress Elements (GP Premium).
				'jet-theme-core',      // JetThemeCore (Kava Pro/ CrocoBlock).
				'jet-engine',          // JetEngine Listing Item (CrocoBlock).
				'customify_hook',      // Customify (Customify Pro).
				'wpbf_hooks',          // Page Builder Framework Sections (WPBF Premium).
				'ae_global_templates', // AnyWhere Elementor plugin.
			)
		);

		return array_merge( $types, array_combine( $relevant_types, $relevant_types ) );

	}

	/**
	 * Adjust Polylang language filtering for Elementor admin queries.
	 *
	 * - Theme Builder conditions & global widgets: all languages.
	 * - Elementor editor searches (posts, templates, loop items): edited document language.
	 *
	 *   Note: Needs to be priority 1, since Polylang uses the action parse_query
	 *         which is fired before 'pre_get_posts'.
	 *
	 * @link  https://github.com/polylang/polylang/issues/152#issuecomment-320602328
	 * @link  https://github.com/pojome/elementor/issues/4839
	 *
	 * @since 2.0.0
	 *
	 * @param WP_Query $query current query.
	 * @return void
	 */
	public function query_all_languages( $query ) {

		$global_widget_meta_query = array(
			'key'   => '_elementor_template_type',
			'value' => 'widget',
		);

		$is_elementor_conditions = isset( $query->query_vars['meta_key'] )
			&& '_elementor_conditions' === $query->query_vars['meta_key'];

		$is_global_widget = isset( $query->query_vars['post_type'], $query->query_vars['meta_query'] )
			&& 'elementor_library' === $query->query_vars['post_type']
			&& is_array( $query->query_vars['meta_query'] )
			&& in_array( $global_widget_meta_query, $query->query_vars['meta_query'], true );

		if ( $is_elementor_conditions || $is_global_widget ) {
			$query->set( 'lang', '' );
			return;
		}

		$lang = $this->get_elementor_editor_language();

		if ( ! $lang || ! $this->should_filter_elementor_editor_post_query( $query ) ) {
			return;
		}

		$query->set( 'lang', $lang );

	}

	/**
	 * Whether a WP_Query in the Elementor editor should use the edited document's language.
	 *
	 * @since 2.5.6
	 *
	 * @param \WP_Query $query Current query.
	 * @return bool
	 */
	private function should_filter_elementor_editor_post_query( $query ) {

		// Do not restrict when loading already-selected or specific posts.
		foreach ( array( 'post__in', 'p', 'page_id', 'name', 'pagename', 'attachment_id' ) as $var ) {
			if ( ! empty( $query->query_vars[ $var ] ) ) {
				return false;
			}
		}

		$post_type = $query->get( 'post_type' );

		if ( empty( $post_type ) ) {
			return false;
		}

		foreach ( (array) $post_type as $type ) {
			if ( 'any' === $type || pll_is_translated_post_type( $type ) ) {
				return true;
			}
		}

		return false;

	}

	/**
	 * Filter taxonomy term searches in the Elementor editor by the edited document's language.
	 *
	 * @since 2.5.6
	 *
	 * @param array        $args       WP_Term_Query arguments.
	 * @param string|array $taxonomies Queried taxonomies.
	 * @return array
	 */
	public function elementor_editor_terms_lang( $args, $taxonomies ) {

		if ( ! empty( $args['object_ids'] ) ) {
			return $args;
		}

		// Do not restrict when loading already-selected term IDs.
		if ( empty( $args['search'] ) && empty( $args['name__like'] ) ) {
			if ( ! empty( $args['include'] ) || ! empty( $args['exclude'] ) || ! empty( $args['term_taxonomy_id'] ) ) {
				return $args;
			}
		}

		$lang = $this->get_elementor_editor_language();

		if ( ! $lang ) {
			return $args;
		}

		foreach ( (array) $taxonomies as $taxonomy ) {
			if ( pll_is_translated_taxonomy( $taxonomy ) ) {
				$args['lang'] = $lang;
				break;
			}
		}

		return $args;

	}

	/**
	 * Language of the document open in the Elementor editor (page load, AJAX or REST search).
	 *
	 * @since 2.6.0
	 *
	 * @return string Language slug, or empty string if unknown.
	 */
	private function get_elementor_editor_language() {

		return $this->rest_editor_lang ? $this->rest_editor_lang : cpel_get_elementor_editor_language();

	}

	/**
	 * Filter Elementor editor V4 REST searches by the edited document's language.
	 *
	 * Atomic controls search posts and terms with the REST endpoints
	 * 'elementor/v1/post' and 'elementor/v1/term'. These requests don't carry
	 * the editor post ID, so it's taken from the referer (the editor URL).
	 *
	 * @since 2.6.0
	 *
	 * @param  mixed            $response Result to send to the client.
	 * @param  array            $handler  Route handler used for the request.
	 * @param  \WP_REST_Request $request  Request used to generate the response.
	 * @return mixed
	 */
	public function elementor_rest_search_lang_start( $response, $handler, $request ) {

		if ( ! preg_match( '#^/elementor/v1/(post|term)$#', $request->get_route(), $route ) || $request->get_param( 'lang' ) ) {
			return $response;
		}

		$post_id = cpel_get_elementor_editor_referer_post_id();
		$lang    = $post_id ? (string) pll_get_post_language( $post_id ) : '';

		if ( ! $lang ) {
			return $response;
		}

		$this->rest_editor_lang = $lang;

		if ( 'post' === $route[1] ) {
			add_action( 'parse_query', array( $this, 'query_all_languages' ), 1 );
		} else {
			// Terms are searched in all taxonomies at once (Polylang 'lang' arg is ignored), exclude other languages terms.
			add_filter( 'terms_clauses', array( $this, 'rest_search_terms_clauses' ) );
		}

		return $response;

	}

	/**
	 * Remove Elementor editor V4 REST search filters
	 *
	 * @since 2.6.0
	 *
	 * @param  mixed $response Result to send to the client.
	 * @return mixed
	 */
	public function elementor_rest_search_lang_end( $response ) {

		if ( $this->rest_editor_lang ) {
			$this->rest_editor_lang = '';

			remove_action( 'parse_query', array( $this, 'query_all_languages' ), 1 );
			remove_filter( 'terms_clauses', array( $this, 'rest_search_terms_clauses' ) );
		}

		return $response;

	}

	/**
	 * Exclude terms in other languages from Elementor editor V4 REST term search
	 *
	 * Keeps terms in the edited document language and terms of untranslated taxonomies.
	 *
	 * @since 2.6.0
	 *
	 * @param  string[] $clauses Terms query SQL clauses.
	 * @return string[]
	 */
	public function rest_search_terms_clauses( $clauses ) {

		global $wpdb;

		$tt_ids = array();

		foreach ( pll_languages_list( array( 'fields' => '' ) ) as $language ) {
			if ( $language->slug !== $this->rest_editor_lang ) {
				$tt_ids[] = absint( $language->get_tax_prop( 'term_language', 'term_taxonomy_id' ) );
			}
		}

		$tt_ids = array_filter( $tt_ids );

		if ( $tt_ids ) {
			$clauses['where'] .= " AND t.term_id NOT IN ( SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', $tt_ids ) . ') )';
		}

		return $clauses;

	}

	/**
	 * Return empty conditions on secondary translations
	 *
	 * @since  2.0.0
	 *
	 * @param  mixed  $null null for bypass.
	 * @param  int    $post_id current post ID.
	 * @param  string $meta_key name of meta key.
	 * @return mixed null or empty array
	 */
	public function elementor_conditions_empty_on_translations( $null, $post_id, $meta_key ) {

		return '_elementor_conditions' === $meta_key && cpel_is_translation( $post_id ) ? array( array() ) : $null;

	}

	/**
	 * Clear empty conditions before save 'elementor_pro_theme_builder_conditions' option
	 *
	 * @since  2.0.0
	 *
	 * @param mixed $value Theme builder conditions.
	 * @return mixed Filtered conditions or the unchanged non-array value.
	 */
	public function theme_builder_conditions_remove_empty( $value ) {

		if ( ! is_array( $value ) ) {
			return $value;
		}

		foreach ( $value as $location => $items ) {
			$value[ $location ] = is_array( $items ) ? array_filter( $items ) : $items;
		}

		return array_filter( $value );

	}

	/**
	 * Bypass Elementor template shortcode with their translation for the current language (if exists).
	 *
	 * @since  2.2.0
	 *
	 * @uses   pll_get_post()
	 *
	 * @param  mixed  $false false or string with bypass output.
	 * @param  string $tag   shortcode tag.
	 * @param  array  $attr  shortcode attributes.
	 * @param  array  $m     Regular expression match array from do_shortcode_tag().
	 * @return false|string  false or string with bypass output
	 */
	public function shortcode_template_translate( $false, $tag, $attr, $m = array() ) {
		global $shortcode_tags;

		if ( 'elementor-template' !== $tag ) {
			return $false;
		}

		if ( isset( $attr['skip'] ) ) {
			return $false;
		}

		// Translate post_id safely.
		if ( isset( $attr['id'] ) && '' !== $attr['id'] ) {
			$id = absint( $attr['id'] );
			if ( $id ) {
				$attr['id'] = pll_get_post( $id ) ?: $id; //phpcs:ignore WordPress.PHP.DisallowShortTernary
			}
		}
		if ( ! isset( $shortcode_tags[ $tag ] ) || ! is_callable( $shortcode_tags[ $tag ] ) ) {
			return $false;
		}

		// Call the original shortcode callback with the translated id, the same way do_shortcode_tag() does.
		// Rebuilding the shortcode as text and parsing it again could change the attributes.
		$attr    = is_array( $attr ) ? $attr : array();
		$content = isset( $m[5] ) ? $m[5] : null;
		$before  = isset( $m[1] ) ? $m[1] : '';
		$after   = isset( $m[6] ) ? $m[6] : '';
		$output  = $before . call_user_func( $shortcode_tags[ $tag ], $attr, $content, $tag ) . $after;

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Reapply the core filter skipped when pre_do_shortcode_tag returns early.
		return apply_filters( 'do_shortcode_tag', $output, $tag, $attr, $m );

	}

	/**
	 * Widget Template translate template_id
	 *
	 * @since  2.3.5
	 *
	 * @uses   pll_get_post()
	 *
	 * @param  \Elementor\Element_Base $element
	 * @return void
	 */
	public function widget_template_translate( $element ) {

		if ( 'template' !== $element->get_name() ) {
			return;
		}

		$template_id = pll_get_post( $element->get_settings( 'template_id' ) ) ?: $element->get_settings( 'template_id' ); //phpcs:ignore WordPress.PHP.DisallowShortTernary

		$element->set_settings( 'template_id', $template_id );

	}

	/**
	 * Translate template and popup IDs of an element right before it is rendered.
	 *
	 * - Loop Grid and Loop Carousel: loop item template and Alternate Templates.
	 * - Popup dynamic tag (for example a button link): the popup to open.
	 *
	 * Runs at render time, not on the saved data, so Elementor's element cache keeps the
	 * original IDs and every visitor gets the template or popup of their own language.
	 *
	 * @since  2.7.0
	 *
	 * @param  \Elementor\Element_Base $element Element about to be rendered.
	 * @return void
	 */
	public function element_translate_ids( $element ) {

		$settings = $element->get_settings();

		if ( ! is_array( $settings ) || ! $settings ) {
			return;
		}

		$translated = $settings;

		if ( in_array( $element->get_name(), array( 'loop-grid', 'loop-carousel' ), true ) ) {
			$translated = $this->translate_loop_templates( $translated );
		}

		$translated = $this->translate_popup_tags( $translated );

		if ( $translated === $settings ) {
			return;
		}

		foreach ( $translated as $key => $value ) {
			if ( ! array_key_exists( $key, $settings ) || $value !== $settings[ $key ] ) {
				$element->set_settings( $key, $value );
			}
		}

		// Elementor caches the parsed settings before this hook. Drop them so the new IDs are used.
		if ( method_exists( $element, 'reset_render_state' ) ) {
			$element->reset_render_state();
		}

	}

	/**
	 * Swap queued popups of another language for their translation before popups are printed.
	 *
	 * Elementor Pro also adds every popup it finds in the saved page data to the page,
	 * so without this a translated page would print the original popup as well.
	 *
	 * @since  2.7.0
	 *
	 * @param  \ElementorPro\Modules\ThemeBuilder\Classes\Locations_Manager $locations_manager Locations manager.
	 * @return void
	 */
	public function popup_location_translate( $locations_manager ) {

		if ( ! method_exists( $locations_manager, 'get_documents_for_location' ) || ! method_exists( $locations_manager, 'remove_doc_from_location' ) ) {
			return;
		}

		foreach ( array_keys( $locations_manager->get_documents_for_location( 'popup' ) ) as $popup_id ) {
			$translation = $this->translate_post_id( $popup_id );

			if ( (string) $popup_id === (string) $translation ) {
				continue;
			}

			$locations_manager->remove_doc_from_location( 'popup', $popup_id );
			$locations_manager->add_doc_to_location( 'popup', absint( $translation ) );
		}

	}

	/**
	 * Translate the loop item templates of a Loop Grid or Loop Carousel.
	 *
	 * @since  2.7.0
	 *
	 * @param  array $settings Widget settings.
	 * @return array Settings with translated template IDs.
	 */
	private function translate_loop_templates( $settings ) {

		if ( ! empty( $settings['template_id'] ) ) {
			$settings['template_id'] = $this->translate_post_id( $settings['template_id'] );
		}

		// Other loop item templates shown for some posts (Alternate Templates).
		if ( ! empty( $settings['alternate_templates'] ) && is_array( $settings['alternate_templates'] ) ) {
			foreach ( $settings['alternate_templates'] as $key => $alternate ) {
				if ( is_array( $alternate ) && ! empty( $alternate['template_id'] ) ) {
					$settings['alternate_templates'][ $key ]['template_id'] = $this->translate_post_id( $alternate['template_id'] );
				}
			}
		}

		return $settings;

	}

	/**
	 * Get the translation of a template or popup ID in the current language.
	 *
	 * @since  2.7.0
	 *
	 * @param  int|string $post_id Saved post ID.
	 * @return int|string Translated ID as a string, or the saved value unchanged when there is no translation.
	 */
	private function translate_post_id( $post_id ) {

		$id          = absint( $post_id );
		$translation = $id ? pll_get_post( $id ) : 0;

		if ( ! $translation || $translation === $id ) {
			return $post_id;
		}

		return (string) $translation;

	}

	/**
	 * Translate the popup ID of Popup dynamic tags, also inside repeater items.
	 *
	 * @since  2.7.0
	 *
	 * @param  array $settings Element settings, or one repeater item.
	 * @return array Settings with translated popup IDs.
	 */
	private function translate_popup_tags( $settings ) {

		foreach ( $settings as $key => $value ) {
			if ( '__dynamic__' === $key && is_array( $value ) ) {
				foreach ( $value as $control => $tag_text ) {
					// Quick check first: most dynamic tags are not popups.
					if ( is_string( $tag_text ) && false !== strpos( $tag_text, 'name="popup"' ) ) {
						$settings['__dynamic__'][ $control ] = $this->translate_popup_tag_text( $tag_text );
					}
				}
			} elseif ( is_array( $value ) ) {
				$settings[ $key ] = $this->translate_popup_tags( $value );
			}
		}

		return $settings;

	}

	/**
	 * Translate the popup ID in one Popup dynamic tag.
	 *
	 * @since  2.7.0
	 *
	 * @param  string $tag_text Dynamic tag text, like [elementor-tag id="" name="popup" settings=""].
	 * @return string Tag text with the translated popup, or unchanged.
	 */
	private function translate_popup_tag_text( $tag_text ) {

		if ( empty( \Elementor\Plugin::$instance->dynamic_tags ) ) {
			return $tag_text;
		}

		$tag = \Elementor\Plugin::$instance->dynamic_tags->tag_text_to_tag_data( $tag_text );

		if ( ! $tag || 'popup' !== $tag['name'] || ! is_array( $tag['settings'] ) || empty( $tag['settings']['popup'] ) ) {
			return $tag_text;
		}

		$popup_id = $this->translate_post_id( $tag['settings']['popup'] );

		if ( $popup_id === $tag['settings']['popup'] ) {
			return $tag_text;
		}

		$tag['settings']['popup'] = $popup_id;

		return sprintf(
			'[%1$s id="%2$s" name="%3$s" settings="%4$s"]',
			\Elementor\Core\DynamicTags\Manager::TAG_LABEL,
			$tag['id'],
			$tag['name'],
			rawurlencode( wp_json_encode( $tag['settings'], JSON_FORCE_OBJECT ) )
		);

	}

	/**
	 * WordPress Widget "Elementor Library" translate 'template_id'
	 *
	 * @since  2.4.4
	 *
	 * @param array|false $instance Widget settings or false to skip display.
	 * @param WP_Widget   $widget Widget object.
	 * @return array|false Translated settings or the unchanged display veto.
	 */
	public function wp_widget_template_translate( $instance, $widget ) {

		if ( is_array( $instance ) && ! empty( $instance['template_id'] ) && is_a( $widget, 'ElementorPro\Modules\Library\WP_Widgets\Elementor_Library' ) ) {
			$instance['template_id'] = pll_get_post( absint( $instance['template_id'] ) ) ?: $instance['template_id']; //phpcs:ignore WordPress.PHP.DisallowShortTernary
		}

		return $instance;

	}

	/**
	 * Change Elementor Kit template with their translation for the current language (if exists).
	 *
	 * @since  2.3.0
	 *
	 * @uses   pll_get_post()
	 * @uses   pll_get_post_language()
	 *
	 * @param  mixed $value Value of 'elementor_active_kit' option, the ID of current Elementor Kit.
	 * @return int The translation ID, or the original Elementor Kit ID
	 */
	public function elementor_kit_translation( $value ) {

		$translation = null;
		// Is API REST '/wp-json/elementor/v1/globals'.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			// Referrer is Elementor Editor?
			$post_id     = cpel_get_elementor_editor_referer_post_id();
			$translation = $post_id ? pll_get_post( $value, pll_get_post_language( $post_id ) ) : null;

		} elseif ( cpel_is_elementor_editor() ) {
			$post_id     = cpel_get_elementor_editor_post_id();
			$translation = $post_id ? pll_get_post( $value, pll_get_post_language( $post_id ) ) : null;

		} elseif ( ! is_admin() ) {

			$translation = pll_get_post( $value );

		}

		/*
		 * Only trust a translation that is itself a published Elementor kit.
		 * Without this check any user who can link a post as the kit's
		 * translation (e.g. a Contributor's draft) could make that post the
		 * active kit for the site.
		 */
		if ( $translation
			&& 'publish' === get_post_status( $translation )
			&& 'kit' === get_post_meta( $translation, '_elementor_template_type', true )
		) {
			return $translation;
		}

		return $value;

	}

	/**
	 * Get the main Elementor Kit when the post is one of its translations.
	 *
	 * The main Kit is the one saved in the 'elementor_active_kit' option.
	 *
	 * @since  2.7.0
	 *
	 * @param  int    $object_id Post ID.
	 * @param  string $meta_key  Meta key.
	 * @return int Main Kit ID, or 0 when the meta is not shared or the post is not a Kit translation.
	 */
	private function get_shared_kit_id( $object_id, $meta_key ) {

		// Cheap check first: this runs on every post meta read.
		if ( ! is_string( $meta_key ) || ! in_array( $meta_key, self::SHARED_KIT_META_KEYS, true ) ) {
			return 0;
		}

		$object_id = absint( $object_id );

		if ( ! $object_id || 'elementor_library' !== get_post_type( $object_id ) ) {
			return 0;
		}

		// Saved option, without the language switch of elementor_kit_translation().
		remove_filter( 'option_elementor_active_kit', array( $this, 'elementor_kit_translation' ) );
		$main_kit_id = absint( get_option( 'elementor_active_kit' ) );
		add_filter( 'option_elementor_active_kit', array( $this, 'elementor_kit_translation' ) );

		if ( ! $main_kit_id || $main_kit_id === $object_id ) {
			return 0;
		}

		$translations = array_map( 'absint', (array) pll_get_post_translations( $main_kit_id ) );

		return in_array( $object_id, $translations, true ) ? $main_kit_id : 0;

	}

	/**
	 * Read Global Classes and Variables of a Kit translation from the main Kit.
	 *
	 * @since  2.7.0
	 *
	 * @param  mixed  $value     Short-circuit value, null to read the post's own meta.
	 * @param  int    $object_id Post ID.
	 * @param  string $meta_key  Meta key.
	 * @param  bool   $single    Whether a single value is requested.
	 * @return mixed
	 */
	public function shared_kit_meta_get( $value, $object_id, $meta_key, $single ) {

		$main_kit_id = null === $value ? $this->get_shared_kit_id( $object_id, $meta_key ) : 0;

		if ( ! $main_kit_id ) {
			return $value;
		}

		$values = get_post_meta( $main_kit_id, $meta_key, false );

		if ( $single ) {
			// WordPress returns the first item of the array for a single value.
			return array( $values ? $values[0] : '' );
		}

		return $values;

	}

	/**
	 * Save Global Classes and Variables of a Kit translation to the main Kit.
	 *
	 * @since  2.7.0
	 *
	 * @param  null|bool $check      Short-circuit value, null to save to the post itself.
	 * @param  int       $object_id  Post ID.
	 * @param  string    $meta_key   Meta key.
	 * @param  mixed     $meta_value Meta value.
	 * @param  mixed     $prev_value Previous value to replace.
	 * @return null|bool
	 */
	public function shared_kit_meta_update( $check, $object_id, $meta_key, $meta_value, $prev_value ) {

		$main_kit_id = null === $check ? $this->get_shared_kit_id( $object_id, $meta_key ) : 0;

		if ( ! $main_kit_id ) {
			return $check;
		}

		// WordPress unslashed the value before this filter, slash it again for update_metadata().
		return (bool) update_metadata( 'post', $main_kit_id, $meta_key, wp_slash( $meta_value ), wp_slash( $prev_value ) );

	}

	/**
	 * Add Global Classes and Variables meta of a Kit translation to the main Kit.
	 *
	 * @since  2.7.0
	 *
	 * @param  null|bool $check      Short-circuit value, null to add to the post itself.
	 * @param  int       $object_id  Post ID.
	 * @param  string    $meta_key   Meta key.
	 * @param  mixed     $meta_value Meta value.
	 * @param  bool      $unique     Whether the key must be unique.
	 * @return null|bool
	 */
	public function shared_kit_meta_add( $check, $object_id, $meta_key, $meta_value, $unique ) {

		$main_kit_id = null === $check ? $this->get_shared_kit_id( $object_id, $meta_key ) : 0;

		if ( ! $main_kit_id ) {
			return $check;
		}

		// WordPress unslashed the value before this filter, slash it again for add_metadata().
		return (bool) add_metadata( 'post', $main_kit_id, $meta_key, wp_slash( $meta_value ), $unique );

	}

	/**
	 * Delete Global Classes and Variables meta of a Kit translation from the main Kit.
	 *
	 * @since  2.7.0
	 *
	 * @param  null|bool $check      Short-circuit value, null to delete from the post itself.
	 * @param  int       $object_id  Post ID.
	 * @param  string    $meta_key   Meta key.
	 * @param  mixed     $meta_value Meta value to delete.
	 * @param  bool      $delete_all Whether to delete the key from all posts.
	 * @return null|bool
	 */
	public function shared_kit_meta_delete( $check, $object_id, $meta_key, $meta_value, $delete_all ) {

		$main_kit_id = ( null === $check && ! $delete_all ) ? $this->get_shared_kit_id( $object_id, $meta_key ) : 0;

		if ( ! $main_kit_id ) {
			return $check;
		}

		// WordPress unslashed the value before this filter, slash it again for delete_metadata().
		return (bool) delete_metadata( 'post', $main_kit_id, $meta_key, wp_slash( $meta_value ) );

	}

	/**
	 * Change Elementor template with their translation for the current language (if exists).
	 *
	 * @link   https://github.com/pojome/elementor/issues/4839
	 *
	 * @since  2.0.0
	 *
	 * @uses   pll_get_post()
	 *
	 * @param  int $post_id ID of the current post.
	 * @return string Based translation, the translation ID, or the original Post ID
	 */
	public function template_id_translation( $post_id ) {

		$post_id           = pll_get_post( $post_id ) ?: $post_id; //phpcs:ignore WordPress.PHP.DisallowShortTernary
		$this->template_id = $post_id; // Save for check sub_id.

		return $post_id;

	}

	/**
	 * Filter Elementor sub_conditions system
	 *
	 * If is translated template that is based on term or post
	 *   return the translation ID of term or post.
	 *
	 * @since  2.0.0
	 *
	 * @uses   pll_get_post()
	 * @uses   pll_get_term()
	 *
	 * @param  int   $sub_id ID of the object in subcondition.
	 * @param  array $parsed_condition condition parts.
	 * @return int original sub ID or translated ID
	 */
	public function condition_sub_id_translation( $sub_id, $parsed_condition ) {

		if ( ! $sub_id || ! cpel_is_translation( $this->template_id ) || empty( $parsed_condition['sub_name'] ) ) {
			return $sub_id;
		}

		$sub_name = $parsed_condition['sub_name'];

		// Singular post types (post, page, CPT) and child_of/any_child_of conditions use post IDs.
		if ( post_type_exists( $sub_name ) || in_array( $sub_name, array( 'child_of', 'any_child_of' ), true ) ) {
			return pll_get_post( $sub_id ) ?: $sub_id; //phpcs:ignore WordPress.PHP.DisallowShortTernary
		}

		// Taxonomy archives ({tax}) and in_{tax}, in_{tax}_children, child_of_{tax}, any_child_of_{tax} conditions use term IDs.
		$taxonomy = preg_replace( array( '/^(in_|child_of_|any_child_of_)/', '/_children$/' ), '', $sub_name );

		if ( taxonomy_exists( $sub_name ) || taxonomy_exists( $taxonomy ) ) {
			return pll_get_term( $sub_id ) ?: $sub_id; //phpcs:ignore WordPress.PHP.DisallowShortTernary
		}

		// Other conditions (authors, etc.) don't need translation.
		return $sub_id;

	}

	/**
	 * Update Elementor conditions
	 *
	 * On change post_translations terms on Elementor Library trigger conditions regenerate.
	 *
	 * @since  2.0.0
	 *
	 * @param  mixed $post_id
	 * @param  mixed $terms
	 * @param  mixed $tt_ids
	 * @param  mixed $taxonomy
	 * @return void
	 */
	public function update_conditions_on_term_change( $post_id, $terms, $tt_ids, $taxonomy ) {

		if ( 'post_translations' === $taxonomy && 'elementor_library' === get_post_type( $post_id ) ) {

			$theme_builder = \ElementorPro\Plugin::instance()->modules_manager->get_modules( 'theme-builder' );
			$theme_builder->get_conditions_manager()->get_cache()->regenerate();

		}

	}

	/**
	 * Hide language column info pre
	 *
	 * Wrap language info for Global Widgets with a hidden div (open)
	 *
	 * @since  2.0.0
	 *
	 * @param  string $column
	 * @param  int    $post_id
	 * @return void
	 */
	public function hide_language_column_pre( $column, $post_id ) {

		if ( false !== strpos( $column, 'language_' ) && 'widget' === get_post_meta( $post_id, '_elementor_template_type', true ) ) {
			echo '<span aria-hidden="true">—</span><div class="hidden" aria-hidden="true">';
		}

	}

	/**
	 * Hide language column info pos
	 *
	 * Wrap language info for Global Widgets with a hidden div (close)
	 *
	 * @since  2.0.0
	 *
	 * @param  string $column
	 * @param  int    $post_id
	 * @return void
	 */
	public function hide_language_column_pos( $column, $post_id ) {

		if ( false !== strpos( $column, 'language_' ) && 'widget' === get_post_meta( $post_id, '_elementor_template_type', true ) ) {
			echo '</div>';
		}

	}

	/**
	 * Show default language instances in translations
	 *
	 * (Also wrap "None" with a hidden div)
	 *
	 * @since  2.0.4
	 *
	 * @param  string $column
	 * @param  int    $post_id
	 * @return void
	 */
	public function instances_column_pre( $column, $post_id ) {

		if ( 'instances' === $column && 'widget' !== get_post_meta( $post_id, '_elementor_template_type', true ) && cpel_is_translation( $post_id ) ) {

			$default_post  = pll_get_post( $post_id, pll_default_language() );
			$theme_builder = \ElementorPro\Plugin::instance()->modules_manager->get_modules( 'theme-builder' );
			$instances     = $theme_builder->get_conditions_manager()->get_document_instances( $default_post );

			if ( empty( $instances ) ) {
				$instances = array( 'none' => esc_html__( 'None', 'elementor-pro' ) ); // phpcs:ignore WordPress.WP.I18n
			}

			echo '<span style="opacity:.4">' . esc_html( implode( ', ', $instances ) ) . '</span><div class="hidden" aria-hidden="true">';
		}

	}

	/**
	 * Show default language instances in translations (close)
	 *
	 * @since  2.0.4
	 *
	 * @param  string $column
	 * @param  int    $post_id
	 * @return void
	 */
	public function instances_column_pos( $column, $post_id ) {

		if ( 'instances' === $column && 'widget' !== get_post_meta( $post_id, '_elementor_template_type', true ) && cpel_is_translation( $post_id ) ) {
			echo '</div>';
		}

	}

	/**
	 * Don't copy '_elementor_css' meta on Polylang add new translation
	 *
	 * Without this meta Elementor generates the css for the new post.
	 *
	 * @since 2.0.0
	 *
	 * @param  mixed  $null
	 * @param  int    $post_id
	 * @param  string $meta_key
	 * @return mixed null or false
	 */
	public function prevent_elementor_css_meta( $null, $post_id, $meta_key ) {

		global $pagenow;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only check of the new translation screen, nothing is saved.
		return '_elementor_css' === $meta_key && 'post-new.php' === $pagenow
			&& isset( $_GET['from_post'], $_GET['new_lang'] )
			&& ! empty( absint( wp_unslash( $_GET['from_post'] ) ) )
			&& ! empty( sanitize_key( wp_unslash( $_GET['new_lang'] ) ) ) ? false : $null;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

	}

	/**
	 * Delete '_elementor_css' meta on Polylang bulk translation
	 *
	 * Without this meta Elementor generates the css for the new post.
	 *
	 * @since 2.4.3
	 *
	 * @param  int    $post_id
	 * @param  int    $tr_id
	 * @param  string $lang
	 * @return void
	 */
	public function bulk_delete_elementor_css_meta( $post_id, $tr_id, $lang ) {

		delete_post_meta( $tr_id, '_elementor_css' );

	}

	/**
	 * Whitelist Elementor Pro home_url()
	 *
	 * Polylang add home_url() to whitelist for Elementor Pro
	 *   "Search Form" widget and "Site Url" dynamic tag.
	 *
	 * @since  2.0.0
	 *
	 * @param  array $white_list
	 * @return array
	 */
	public function elementor_home_url_white_list( $white_list ) {

		$white_list[] = array( 'file' => 'site-url.php' );

		return $white_list;

	}

	/**
	 * Language subdir add trailing slash
	 *
	 * @since  2.0.0
	 *
	 * @param  string $url
	 * @param  string $path
	 * @return string
	 */
	public function home_url_language_dir_slash( $url, $path ) {

		return empty( $path ) && ! is_admin() && get_option( 'home' ) !== $url
			&& function_exists( 'PLL' ) && 1 === PLL()->options['force_lang'] ? trailingslashit( $url ) : $url;

	}

	/**
	 * Replace home_url with correct language search url
	 *
	 * Only for Elementor Search Form that uses home_url() in form action.
	 *
	 * @since 2.0.6
	 *
	 * @param  string $url
	 * @param  string $path
	 * @return string
	 */
	public function search_form_home_url_filter( $url, $path ) {

		if ( ! function_exists( 'PLL' ) || ! is_a( PLL()->curlang, 'PLL_Language', true ) ) {
			return $url;
		}

		return method_exists( PLL()->curlang, 'get_search_url' ) ?
			PLL()->curlang->get_search_url() :
			PLL()->curlang->search_url;

	}

	/**
	 * Add home_url() filter before render Search Form
	 *
	 * @since 2.0.6
	 *
	 * @param  Element_Base $element
	 * @return void
	 */
	public function add_search_form_home_url_filter( $element ) {

		if ( 'search' === $element->get_name() || 'search-form' === $element->get_name() ) {
			add_filter( 'home_url', array( $this, 'search_form_home_url_filter' ), 10, 2 );
		}

	}

	/**
	 * Remove home_url() filter after render Search Form
	 *
	 * @since 2.0.6
	 *
	 * @param  Element_Base $element
	 * @return void
	 */
	public function remove_search_form_home_url_filter( $element ) {

		if ( 'search' === $element->get_name() || 'search-form' === $element->get_name() ) {
			remove_filter( 'home_url', array( $this, 'search_form_home_url_filter' ) );
		}

	}

	/**
	 * Elementor editor script
	 *
	 * Add script with links to translations on Elementor editor panel.
	 *
	 * @since  2.0.0
	 *
	 * @return void
	 */
	public function elementor_editor_script() {

		global $typenow, $post;

		// If is post type translatable, and the edited post is known.
		if ( $post instanceof \WP_Post && pll_is_translated_post_type( $typenow ) ) {

			$languages    = pll_languages_list( array( 'fields' => '' ) );
			$translations = pll_get_post_translations( $post->ID );
			$current      = pll_get_post_language( $post->ID, 'name' );
			$use_emojis   = apply_filters( 'cpel/filter/use_emojis', true );

			$items = array();
			foreach ( $languages as $language ) {
				if ( $language->name === $current ) {
					$translation_id = $translations[ $language->slug ];

					$items[] = array(
						'name'     => 'cpel-current',
						'icon'     => 'eicon-document-file',
						'title'    => sprintf(
							'%s — %s',
							esc_html( get_the_title( $translation_id ) ),
							$use_emojis ? cpel_flag_emoji( $language->flag_code ) : $language->name
						),
						'callback' => 'function(){}',
					);

				} elseif ( isset( $translations[ $language->slug ] ) && ! current_user_can( 'edit_post', $translations[ $language->slug ] ) ) {

					// The user cannot open this translation: show only that it exists, without its title or a link.
					$items[] = array(
						'name'     => "cpel-{$language->slug}",
						'icon'     => 'eicon-document-file',
						'title'    => $use_emojis ? cpel_flag_emoji( $language->flag_code ) . ' ' . $language->name : $language->name,
						'callback' => 'function(){}',
					);

				} elseif ( isset( $translations[ $language->slug ] ) ) {

					$translation_id = $translations[ $language->slug ];
					$link           = $this->fix_url_domain( get_edit_post_link( $translation_id, 'edit' ), $translation_id );

					if ( get_post_meta( $translation_id, '_elementor_edit_mode', true ) ) {
						$link = add_query_arg( 'action', 'elementor', $link );
					}

					$items[] = array(
						'name'  => "cpel-{$language->slug}",
						'icon'  => 'eicon-document-file',
						'title' => sprintf(
							'%s — %s',
							esc_html( get_the_title( $translation_id ) ),
							$use_emojis ? cpel_flag_emoji( $language->flag_code ) : $language->name
						),
						'type'  => 'link',
						'link'  => $link,
					);
				} else {

					$args = array(
						'post_type' => $typenow,
						'from_post' => $post->ID,
						'new_lang'  => $language->slug,
						'_wpnonce'  => wp_create_nonce( 'new-post-translation' ),
					);

					$link = add_query_arg( $args, admin_url( 'post-new.php' ) );

					$items[] = array(
						'name'  => "cpel-{$language->slug}",
						'icon'  => 'eicon-plus',
						'title' => $use_emojis
							/* translators: %s: Flag emoji of the language. */
							? sprintf( __( 'Add a translation — %s', 'connect-polylang-elementor' ), cpel_flag_emoji( $language->flag_code ) )
							/* translators: %s: Language name. */
							: sprintf( __( 'Add a translation in %s', 'connect-polylang-elementor' ), $language->name ),
						'type'  => 'link',
						'link'  => $link,
					);
				}
			}

			$group = array(
				'name'  => 'cpel',
				'title' => __( 'Languages', 'connect-polylang-elementor' ),
				'items' => $items,
			);

			$script = 'jQuery(window).on("elementor:init", () => {
				window.elementor.on("panel:init", () => {
					setTimeout(() => { window.elementor.modules.layouts.panel.pages.menu.Menu.groups.add(' . wp_json_encode( $group, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '); });
				});
			});';

			// Add after Elementor editor script.
			wp_add_inline_script( 'elementor-editor', $script );

		}

	}

	/**
	 * Elementor editor script
	 *
	 * Add script with links to translations on Elementor editor panel.
	 *
	 * @since  2.3.5
	 *
	 * @return void
	 */
	public function elementor_editor_style() {

		global $typenow;

		// If is post type translatable.
		if ( ! pll_is_translated_post_type( $typenow ) ) {
			return;
		}

		// New language switcher styles for Elementor 3.25.0+.
		if ( cpel_elementor_min_version( '3.25.0' ) ) {

			$style = '
.elementor-control-cpel-languages a {
	display: flex;
	gap: 8px;
	align-items: center;
	padding: 8px 5px;
	border: none;
	color: inherit;
	line-height: 1.25em;
	font-weight: 400;
	text-decoration: none;
	transition: none;
}

.elementor-control-cpel-languages a.current, .elementor-control-cpel-languages a:hover {
	background-color: var(--e-a-bg-hover);
	color: inherit;
}

.elementor-control-cpel-languages i {
	font-size: 16px;
}

.elementor-control-cpel-languages .flag {
	margin-left: auto;
	font-size: 16px;
}';

			wp_add_inline_style( 'elementor-editor', $style );

			return;
		}

		// Old language switcher styles for Elementor < 3.25.0
		$style = '' .
			".elementor-panel .elementor-panel-menu-item.elementor-panel-menu-item-cpel-current {\n" .
			"	background: #eceeef;\n" .
			"	cursor: default;\n" .
			'}';

		wp_add_inline_style( 'elementor-editor', $style );

		$ui_theme = SettingsManager::get_settings_managers( 'editorPreferences' )->get_model()->get_settings( 'ui_theme' );

		if ( 'light' !== $ui_theme ) {
			$ui_theme_media_queries = 'auto' === $ui_theme ? '(prefers-color-scheme: dark)' : 'all';

			$dark = '' .
				"@media $ui_theme_media_queries {\n" .
				"	.elementor-panel .elementor-panel-menu-item.elementor-panel-menu-item-cpel-current {\n" .
				"		background: #7d7e82;\n" .
				"	}\n" .
				'}';

			wp_add_inline_style( 'elementor-editor-dark-mode', $dark );
		}

	}

	/**
	 * Elementor Site Editor template changes
	 *
	 * At 2.0.0 named "elementor_theme_editor_title"
	 *
	 * @since  2.0.4
	 *
	 * @param  array $data
	 * @return array
	 */
	public function elementor_site_editor_template( $data ) {

		$post_id = $data['id'];

		// Add lang info to title.
		if ( apply_filters( 'cpel/filter/use_emojis', true ) ) {
			$data['title'] = sprintf( '%s — %s', $data['title'], cpel_flag_emoji( pll_get_post_language( $post_id, 'flag_code' ) ) );
		} else {
			$data['title'] = sprintf( '%s — %s', $data['title'], pll_get_post_language( $post_id, 'name' ) );
		}

		// Show default language instances in translations (and recalc isActive).
		if ( cpel_is_translation( $post_id ) ) {

			$language = pll_default_language();

			$default_post  = pll_get_post( $post_id, $language );
			$theme_builder = \ElementorPro\Plugin::instance()->modules_manager->get_modules( 'theme-builder' );
			$instances     = $theme_builder->get_conditions_manager()->get_document_instances( $default_post );

			if ( empty( $instances ) ) {
				$instances = array( 'no_instances' => esc_html__( 'No instances', 'elementor-pro' ) ); // phpcs:ignore WordPress.WP.I18n
				$is_active = false;
			} else {
				$is_active = 'publish' === $data['status'];
			}

			/* translators: %s: Language code in capital letters. */
			$data['instances'] = array( 'cpel' => sprintf( esc_html__( '(from %s)', 'connect-polylang-elementor' ), strtoupper( $language ) ) ) + $instances;
			$data['isActive']  = $is_active;
		}

		return $data;

	}

	/**
	 * Fix url domain
	 *
	 * @param  mixed $url current url.
	 * @param  mixed $post_id current post ID.
	 * @return string fixed domain url
	 */
	private function fix_url_domain( $url, $post_id ) {

		$server_host  = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$current_host = wp_parse_url( pll_current_language( 'home_url' ) ?: trailingslashit( '//' . $server_host ), PHP_URL_HOST ); //phpcs:ignore WordPress.PHP.DisallowShortTernary
		$post_host    = wp_parse_url( pll_get_post_language( $post_id, 'home_url' ), PHP_URL_HOST );

		if ( $current_host && $post_host && $current_host !== $post_host ) {
			// Match the whole host: with example.com and es.example.com, a second pass must not give es.es.example.com.
			$url = preg_replace( '~//' . preg_quote( $current_host, '~' ) . '(?![\w.-])~i', '//' . $post_host, $url );
		}

		return $url;

	}

	/**
	 * Fix domain for Elementor edit links in posts table
	 *
	 * @param  array   $actions
	 * @param  WP_Post $post
	 * @return array
	 */
	public function fix_edit_link( $actions, $post ) {

		// The link comes from the document edit URL, already on the main domain.
		if ( cpel_use_main_editor_domain() ) {
			return $actions;
		}

		if ( ! empty( $actions['edit_with_elementor'] ) ) {
			// $actions['edit']                = $this->fix_url_domain( $actions['edit'], $post->ID );
			$actions['edit_with_elementor'] = $this->fix_url_domain( $actions['edit_with_elementor'], $post->ID );
		}

		return $actions;

	}

	/**
	 * Fix domain for Elementor edit links in Theme Builder
	 *
	 * @param  string                        $url
	 * @param  \Elementor\Core\Base\Document $document
	 * @return string
	 */
	public function fix_elementor_edit_link( $url, $document ) {

		if ( cpel_use_main_editor_domain() ) {
			return cpel_url_to_main_admin_domain( $url );
		}

		return $this->fix_url_domain( $url, $document->get_main_id() );

	}

	/**
	 * Register language switcher controls in Elementor's document settings panel.
	 * This function adds a "Languages" section where users can manage translations for the current post.
	 *
	 * @param \Elementor\Core\Base\Document $document The Elementor document object.
	 * @since  2.5.0
	 */
	public function register_language_switcher_controls( $document ) {

		// The Languages panel is only shown in the Elementor editor (admin page or its AJAX), never on the front end.
		if ( ! is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		// The post of this document; the global $post is not set on every screen. Site Settings (kit) has no Languages section.
		$post_id = absint( $document->get_main_id() );
		if ( ! $post_id || 'kit' === $document::get_type() || ! pll_is_translated_post_type( get_post_type( $post_id ) ) ) {
			return;
		}

		// Retrieve available languages from Polylang.
		$languages    = pll_languages_list( array( 'fields' => '' ) );
		$translations = pll_get_post_translations( $post_id );
		$raw_html     = '';

		// Start adding a new section in Elementor settings panel.
		$document->start_controls_section(
			'cpel_language_section',
			array(
				'label' => esc_html__( 'Languages', 'connect-polylang-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_SETTINGS,
			)
		);

		// Loop through each available language.
		foreach ( $languages as $language ) {
			$lang_parts = array(
				'class' => 'cpel-language',
				'href'  => '',
				'icon'  => '',
				'text'  => '',
				'flag'  => str_replace( '<img ', '<img class="flag" ', $language->flag ),
			);

			// Check if a translation exists for the current language.
			if ( isset( $translations[ $language->slug ] ) ) {
				// Get the post ID of the translated post.
				$translation_id = $translations[ $language->slug ];

				$lang_parts['icon'] = '<i class="eicon-document-file"></i>';
				$lang_parts['text'] = '<span class="text">' . esc_html( get_the_title( $translation_id ) ) . '</span>';

				if ( $translation_id !== $post_id && ! current_user_can( 'edit_post', $translation_id ) ) {
					// The user cannot open this translation: show only the language, without its title or a link.
					$lang_parts['text'] = '<span class="text">' . esc_html( $language->name ) . '</span>';
				} elseif ( $translation_id === $post_id ) {
					$lang_parts['class'] .= ' current';
				} else {
					// Get edit link for the translated post.
					$edit_link = get_edit_post_link( $translation_id, 'edit' );

					// Modify edit link if it's built with Elementor.
					if ( get_post_meta( $translation_id, '_elementor_edit_mode', true ) ) {
						$edit_link = add_query_arg( 'action', 'elementor', $edit_link );
					}

					$lang_parts['href'] = $edit_link;
				}
			} else {
				// Generate the create translation link.
				$args        = array(
					'post_type' => get_post_type( $post_id ),
					'from_post' => $post_id,
					'new_lang'  => $language->slug,
					'_wpnonce'  => wp_create_nonce( 'new-post-translation' ),
				);
				$create_link = add_query_arg( $args, admin_url( 'post-new.php' ) );

				$lang_parts['class'] .= ' add-new';
				$lang_parts['icon']   = '<i class="eicon-plus"></i>';
				$lang_parts['href']   = $create_link;
				/* translators: %s: Language name. */
				$lang_parts['text']   = '<span class="text">' . sprintf( esc_html__( 'Add a translation in %s', 'connect-polylang-elementor' ), strtolower( esc_html( $language->name ) ) ) . '</span>';
			}

			$raw_html .= sprintf(
				'<li><a class="%s" %s>%s %s %s</a></li>',
				$lang_parts['class'],
				$lang_parts['href'] ? sprintf( 'href="%s" target="_blank" rel="noopener noreferrer"', esc_url( $lang_parts['href'] ) ) : '',
				$lang_parts['icon'],
				$lang_parts['text'],
				$lang_parts['flag']
			);
		}

		$document->add_control(
			'cpel_languages',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => '<ul>' . $raw_html . '</ul>',
				'content_classes' => 'elementor-control-cpel-languages',
			)
		);

		// End the controls section.
		$document->end_controls_section();
	}
}
