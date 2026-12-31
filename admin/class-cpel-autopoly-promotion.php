<?php
/**
 * Contextual AutoPoly Pro advertising. Never translates or modifies content.
 *
 * @package ConnectPolylangElementor
 */

namespace ConnectPolylangElementor;

defined( 'ABSPATH' ) || exit;

/**
 * Adds promotional entry points only where translation is available.
 */
class CPEL_AutoPoly_Promotion {

	/**
	 * Register admin-only integrations.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_plugins_scroll' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_editor_box' ), 100, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'render_list_button' ), 100, 2 );
		add_filter( 'post_row_actions', array( $this, 'post_actions' ), 100, 2 );
		add_filter( 'page_row_actions', array( $this, 'post_actions' ), 100, 2 );
		add_action( 'current_screen', array( $this, 'register_term_actions' ) );
	}

	/**
	 * Register the supported taxonomy-specific row hook.
	 *
	 * @param \WP_Screen $screen Current screen.
	 */
	public function register_term_actions( $screen ) {
		if ( 'edit-tags' === $screen->base && $this->can_edit_terms( $screen->taxonomy ) ) {
			add_filter( $screen->taxonomy . '_row_actions', array( $this, 'term_actions' ), 100, 2 );
		}
	}

	/**
	 * Suppress advertising when either AutoPoly edition already supplies it.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! function_exists( 'pll_default_language' ) || ! pll_default_language() || is_network_admin() ) {
			return false;
		}
		if ( defined( 'ATFP_V' ) || defined( 'ATFPP_V' ) ) {
			return false;
		}
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( array( 'automatic-translations-for-polylang/automatic-translation-for-polylang.php', 'autopoly-ai-translation-for-polylang-pro/autopoly-ai-translation-for-polylang-pro.php' ) as $plugin ) {
			// is_plugin_active() also covers network activation.
			if ( is_plugin_active( $plugin ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Check supported post types and the user's object permissions.
	 *
	 * @param \WP_Post $post Post being advertised for.
	 * @return bool
	 */
	private function can_edit_post( $post ) {
		return $post instanceof \WP_Post && 'trash' !== $post->post_status
			&& function_exists( 'pll_is_translated_post_type' ) && pll_is_translated_post_type( $post->post_type )
			&& current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * Check taxonomy translation support and permissions.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return bool
	 */
	private function can_edit_terms( $taxonomy ) {
		$object = get_taxonomy( $taxonomy );
		return $object && function_exists( 'pll_is_translated_taxonomy' ) && pll_is_translated_taxonomy( $taxonomy )
			&& current_user_can( $object->cap->edit_terms );
	}

	/**
	 * Determine whether another linked language version already exists.
	 *
	 * @param int  $id Object ID.
	 * @param bool $term Whether this is a term.
	 * @return bool
	 */
	private function has_translation( $id, $term = false ) {
		$translations = $term ? pll_get_term_translations( $id ) : pll_get_post_translations( $id );
		return count( array_unique( array_filter( array_map( 'absint', $translations ) ) ) ) > 1;
	}

	/**
	 * Avoid a duplicate action supplied by another integration.
	 *
	 * @param array $actions Existing row links.
	 * @return bool
	 */
	private function has_action( $actions ) {
		foreach ( $actions as $key => $action ) {
			if ( preg_match( '/translat/i', $key ) || preg_match( '/\b(?:AI Translate|Re-Translate|Translate Page)\b/i', wp_strip_all_tags( $action ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Build an escaped popup trigger, without a content-changing URL.
	 *
	 * @param bool   $retranslate Whether to advertise re-translation.
	 * @param string $title Object name.
	 * @return string
	 */
	private function action_link( $retranslate, $title ) {
		$label = $retranslate ? __( 'Re-Translate', 'connect-polylang-elementor' ) : __( 'AI Translate', 'connect-polylang-elementor' );
		return sprintf(
			'<a href="#cpel-autopoly-dialog" class="cpel-autopoly-promo-trigger" data-retranslate="%1$s" data-object-title="%2$s" aria-haspopup="dialog" aria-label="%3$s">%4$s</a>',
			$retranslate ? '1' : '0',
			esc_attr( $title ),
			esc_attr( $label . ': ' . $title ),
			esc_html( $label )
		);
	}

	/**
	 * Add a contextual post, page or CPT row action.
	 *
	 * @param array    $actions Existing actions.
	 * @param \WP_Post $post Post object.
	 * @return array
	 */
	public function post_actions( $actions, $post ) {
		if ( $this->is_available() && $this->can_edit_post( $post ) && ! $this->has_action( $actions ) ) {
			$actions['cpel_autopoly_promotion'] = $this->action_link( $this->has_translation( $post->ID ), get_the_title( $post ) );
		}
		return $actions;
	}

	/**
	 * Add a contextual taxonomy term row action.
	 *
	 * @param array    $actions Existing actions.
	 * @param \WP_Term $term Term object.
	 * @return array
	 */
	public function term_actions( $actions, $term ) {
		if ( $this->is_available() && $term instanceof \WP_Term && $this->can_edit_terms( $term->taxonomy )
			&& current_user_can( 'edit_term', $term->term_id ) && ! $this->has_action( $actions ) ) {
			$actions['cpel_autopoly_promotion'] = $this->action_link( $this->has_translation( $term->term_id, true ), $term->name );
		}
		return $actions;
	}

	/**
	 * Show one toolbar trigger above a translated post-type list.
	 *
	 * @param string $post_type Post type.
	 * @param string $which Top or bottom toolbar.
	 */
	public function render_list_button( $post_type, $which ) {
		$object = get_post_type_object( $post_type );
		if ( 'top' !== $which || ! $this->is_available() || ! $object
			|| ! pll_is_translated_post_type( $post_type ) || ! current_user_can( $object->cap->edit_posts ) ) {
			return;
		}
		echo '<button type="button" class="button button-primary cpel-autopoly-promo-trigger cpel-autopoly-list-button" aria-haspopup="dialog"><span class="dashicons dashicons-translation" aria-hidden="true"></span> ' . esc_html__( 'AI Translate', 'connect-polylang-elementor' ) . '</button>';
	}

	/**
	 * Classic editor sidebar. Gutenberg uses its native settings panel instead.
	 *
	 * @param string   $post_type Current post type.
	 * @param \WP_Post $post Current post.
	 */
	public function add_editor_box( $post_type, $post ) {
		if ( ! $this->is_available() || ! $this->can_edit_post( $post ) || use_block_editor_for_post( $post ) ) {
			return;
		}
		global $wp_meta_boxes;
		foreach ( (array) ( isset( $wp_meta_boxes[ $post_type ] ) ? $wp_meta_boxes[ $post_type ] : array() ) as $priorities ) {
			foreach ( (array) $priorities as $boxes ) {
				if ( ! empty( $boxes['atfp-meta-box'] ) ) {
					return;
				}
			}
		}
		add_meta_box( 'cpel-autopoly-promotion', __( 'Automatic Translate', 'connect-polylang-elementor' ), array( $this, 'render_editor_box' ), $post_type, 'side', 'high' );
		add_filter( 'postbox_classes_' . $post_type . '_cpel-autopoly-promotion', array( $this, 'editor_box_classes' ) );
	}

	/**
	 * Hide default-language and language-less editor advertising before JS runs.
	 *
	 * @param array $classes Postbox classes.
	 * @return array
	 */
	public function editor_box_classes( $classes ) {
		$language = pll_get_post_language( get_the_ID() );
		if ( ! $language || pll_default_language() === $language ) {
			$classes[] = 'cpel-autopoly-editor-hidden';
		}
		return $classes;
	}

	/**
	 * Render a promotion-only classic editor button.
	 *
	 * @param \WP_Post $post Current post.
	 */
	public function render_editor_box( $post ) {
		$retranslate = $this->has_translation( $post->ID );
		?>
		<div class="cpel-autopoly-editor-content">
			<button type="button" class="button button-primary cpel-autopoly-promo-trigger" aria-haspopup="dialog" data-retranslate="<?php echo $retranslate ? '1' : '0'; ?>">
				<?php echo esc_html( $retranslate ? __( 'Re-Translate Page', 'connect-polylang-elementor' ) : __( 'Translate Page', 'connect-polylang-elementor' ) ); ?>
			</button>
			<p><?php esc_html_e( 'Discover AI translation for your multilingual content with AutoPoly Pro.', 'connect-polylang-elementor' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Target language of a new translation opened from Polylang's "add translation" link.
	 *
	 * @return string Language slug, or empty string when this is not a valid new translation screen.
	 */
	private function new_translation_language() {
		global $pagenow;
		if ( 'post-new.php' !== $pagenow || ! isset( $_GET['from_post'], $_GET['new_lang'], $_GET['_wpnonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'new-post-translation' ) ) {
			return '';
		}
		$from_post = absint( $_GET['from_post'] );
		$new_lang  = sanitize_key( wp_unslash( $_GET['new_lang'] ) );
		if ( ! $from_post || ! current_user_can( 'edit_post', $from_post ) || ! in_array( $new_lang, pll_languages_list(), true ) ) {
			return '';
		}
		return $new_lang;
	}

	/**
	 * On the Plugins screen, scroll to and briefly highlight the plugin row named in the URL
	 * hash ( its data-slug ). This lets the promotion popup's "Activate AutoPoly Pro" link use a
	 * readable plugins.php#{slug} and land on AutoPoly Pro's row. It reads only the client-side
	 * hash and never activates or changes a plugin.
	 */
	public function enqueue_plugins_scroll() {
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->base ) {
			return;
		}
		wp_enqueue_script(
			'cpel-autopoly-plugins-scroll',
			plugins_url( 'admin/dashboard/assets/js/cpel-autopoly-plugins-scroll.min.js', CPEL_FILE ),
			array(),
			CPEL_PLUGIN_VERSION,
			true
		);
	}

	/**
	 * Load isolated assets on permitted list/editor screens only.
	 */
	public function enqueue_assets() {
		$screen = get_current_screen();
		if ( ! $this->is_available() || ! $screen || ! in_array( $screen->base, array( 'edit', 'post', 'edit-tags' ), true ) ) {
			return;
		}
		$context = array( 'screen' => $screen->base );
		$deps    = array( 'wp-element' );
		if ( 'edit-tags' === $screen->base ) {
			if ( ! $this->can_edit_terms( $screen->taxonomy ) ) {
				return;
			}
		} else {
			$type = get_post_type_object( $screen->post_type );
			if ( ! $type || ! pll_is_translated_post_type( $screen->post_type ) || ! current_user_can( $type->cap->edit_posts ) ) {
				return;
			}
			if ( 'post' === $screen->base ) {
				global $post;
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor context; object permissions checked below.
				$current_post = $post instanceof \WP_Post ? $post : get_post( isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0 );
				if ( ! $this->can_edit_post( $current_post ) ) {
					return;
				}
				$context['postId']      = $current_post->ID;
				$context['language']    = pll_get_post_language( $current_post->ID );
				$context['retranslate'] = $this->has_translation( $current_post->ID );
				$context['defaultLang'] = pll_default_language();
				$new_lang               = $this->new_translation_language();
				if ( $new_lang ) {
					// Same trigger as AutoPoly: the Polylang "add translation" screen opens the popup once.
					$context['language'] = $context['language'] ? $context['language'] : $new_lang;
					$context['autoOpen'] = ! $context['retranslate'];
				}
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Selects editor UI only; no state change.
				$context['elementor'] = ( isset( $_GET['action'] ) && 'elementor' === sanitize_key( wp_unslash( $_GET['action'] ) ) ) || did_action( 'elementor/editor/after_enqueue_scripts' );
				if ( $screen->is_block_editor() && ! $context['elementor'] ) {
					$deps             = array( 'wp-element', 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-data' );
					$context['block'] = true;
				}
				if ( $context['elementor'] && wp_script_is( 'elementor-v2-editor-app-bar', 'registered' ) ) {
					$deps[] = 'elementor-v2-editor-app-bar';
				}
			}
		}
		$base = 'admin/dashboard/assets/';
		// Plugins-screen URL for the "Pro already installed" CTA, with a readable fragment that
		// matches AutoPoly Pro's row data-slug. enqueue_plugins_scroll() scrolls to that row.
		// No plugin is activated.
		$plugins_url = admin_url( 'plugins.php' );
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$installed_plugins = get_plugins();
		if ( isset( $installed_plugins[ CPEL_Helpers::AUTOPOLY_PRO_FILE ] ) ) {
			$pro_data     = $installed_plugins[ CPEL_Helpers::AUTOPOLY_PRO_FILE ];
			// Same value WordPress puts in the row's data-slug attribute.
			$pro_slug     = ! empty( $pro_data['slug'] ) ? $pro_data['slug'] : sanitize_title( $pro_data['Name'] );
			$plugins_url .= '#' . rawurlencode( $pro_slug );
		}
		wp_enqueue_style( 'cpel-autopoly-promotion', plugins_url( $base . 'css/cpel-autopoly-promotion.min.css', CPEL_FILE ), array(), CPEL_PLUGIN_VERSION );
		wp_enqueue_script( 'cpel-autopoly-promotion', plugins_url( $base . 'js/cpel-autopoly-promotion.min.js', CPEL_FILE ), $deps, CPEL_PLUGIN_VERSION, true );
		wp_localize_script(
			'cpel-autopoly-promotion',
			'cpelAutoPolyPromotion',
			array(
				'context'    => $context,
				'productUrl' => 'https://coolplugins.net/product/autopoly-ai-translation-for-polylang/?ref=creame&utm_source=cpel_plugin&utm_medium=inside&utm_campaign=get_pro&utm_content=translation_promotion_popup',
				'docsUrl'    => 'https://docs.coolplugins.net/plugin/ai-translation-for-polylang/?ref=creame&utm_source=cpel_plugin&utm_medium=inside&utm_campaign=docs&utm_content=translation_promotion_popup',
				// When AutoPoly Pro is already installed (popup shows only while it is inactive)
				'proInstalled' => CPEL_Helpers::is_autopoly_pro_installed() && current_user_can( 'activate_plugins' ),
				'pluginsUrl'   => $plugins_url,
				'labels'     => array(
					'title'       => __( 'Translate your WordPress site in minutes', 'connect-polylang-elementor' ),
					'retitle'     => __( 'Re-translate your WordPress site in minutes', 'connect-polylang-elementor' ),
					'benefits'    => array( __( 'Translate custom posts, pages, categories, and more with AI.', 'connect-polylang-elementor' ), __( 'Compatible with Elementor, Gutenberg & third-party Blocks.', 'connect-polylang-elementor' ) ),
					'rebenefits'  => array( __( 'Refresh existing translations with AI in one click when your source content changes.', 'connect-polylang-elementor' ), __( 'Compatible with Elementor, Gutenberg & third-party Blocks.', 'connect-polylang-elementor' ) ),
					'pro'         => __( 'Pro', 'connect-polylang-elementor' ),
					'getPro'      => __( 'Get AutoPoly Pro', 'connect-polylang-elementor' ),
					'activatePro' => __( 'Activate AutoPoly Pro', 'connect-polylang-elementor' ),
					'learnMore'   => __( 'Learn More', 'connect-polylang-elementor' ),
					'close'       => __( 'Close', 'connect-polylang-elementor' ),
					'panel'       => __( 'Automatic Translate', 'connect-polylang-elementor' ),
					'translate'   => __( 'Translate', 'connect-polylang-elementor' ),
					'retranslate' => __( 'Re-Translate', 'connect-polylang-elementor' ),
					'page'        => __( 'Translate Page', 'connect-polylang-elementor' ),
					'repage'      => __( 'Re-Translate Page', 'connect-polylang-elementor' ),
					'ai'          => __( 'AI Translate', 'connect-polylang-elementor' ),
					'editor'      => __( 'Discover AI translation for your multilingual content with AutoPoly Pro.', 'connect-polylang-elementor' ),
				),
			)
		);
	}
}
