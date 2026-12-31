<?php
/**
 * Dashboard quick start guide.
 *
 * @package ConnectPolylangElementor
 */

namespace ConnectPolylangElementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="cpel-get-started-content">
	<?php
	$cpel_show_assign_language = false;
	$cpel_show_add_language    = false;

	/**
	 * Check if Polylang is active and the function to get the post language exists.
	 */
	if ( function_exists( 'PLL' ) && function_exists( 'pll_get_post_language' ) ) {
		if ( function_exists( 'pll_default_language' ) && ! pll_default_language() ) {
			// No default language yet: templates cannot get a language, so ask to add one first.
			$cpel_show_add_language = true;
		} else {
			// One template without a language is enough to show the notice.
			$cpel_show_assign_language = (bool) CPEL_Helpers::get_templates_without_language( 1 );
		}
	}

	// Result of Apply Now when the form was sent without JavaScript (admin-post.php redirect).
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which message to show, nothing is saved.
	$cpel_lang_set = isset( $_GET['cpel_lang_set'] ) ? absint( $_GET['cpel_lang_set'] ) : -1;
	?>

			<header class="cpel-gs-header">
				<h2 class="cpel-gs-title">
					<?php esc_html_e( 'Quick Start Guide', 'connect-polylang-elementor' ); ?>
				</h2>
				<p class="cpel-gs-subtitle">
					<?php esc_html_e( 'Connect your Elementor templates with Polylang and add a language switcher to your site in two steps.', 'connect-polylang-elementor' ); ?>
				</p>
			</header>
	<div class="cpel-content-wrapper">
		<div class="cpel-content-left">

			<section class="cpel-gs-card cpel-gs-card--step">
				<div class="cpel-gs-card-header">
					<div class="cpel-step-heading-badge">1</div>
					<div class="cpel-gs-card-header-content">
						<h3 class="cpel-gs-card-title">
							<?php esc_html_e( 'Translate Elementor Templates', 'connect-polylang-elementor' ); ?>
						</h3>
						<p class="cpel-gs-card-description"><?php esc_html_e( 'Link translated headers, footers, and popups so each language displays the right layout.', 'connect-polylang-elementor' ); ?></p>
					</div>
				</div>

				<?php if ( ! $cpel_show_assign_language && in_array( $cpel_lang_set, array( 1, 2 ), true ) ) : ?>
					<div class="cpel-gs-notice cpel-gs-notice--success" role="status">
						<div class="cpel-gs-notice-main">
							<span class="cpel-gs-notice-icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
							<p class="cpel-gs-notice-text">
								<?php esc_html_e( 'Language assigned successfully.', 'connect-polylang-elementor' ); ?>
							</p>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $cpel_show_add_language ) : ?>
					<div class="cpel-gs-notice">
						<div class="cpel-gs-notice-main">
							<span class="cpel-gs-notice-icon dashicons dashicons-info-outline" aria-hidden="true"></span>
							<p class="cpel-gs-notice-text">
								<?php esc_html_e( 'Notice: No default language is set. Add a language in Polylang to assign it to your Elementor Templates.', 'connect-polylang-elementor' ); ?>
							</p>
						</div>
						<div class="cpel-gs-notice-actions">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=mlang' ) ); ?>" class="button button-primary">
								<?php esc_html_e( 'Add Languages', 'connect-polylang-elementor' ); ?>
							</a>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $cpel_show_assign_language ) : ?>
					<div class="cpel-gs-notice"<?php echo in_array( $cpel_lang_set, array( 0, 3 ), true ) ? ' role="alert"' : ''; ?>>
						<div class="cpel-gs-notice-main">
							<span class="cpel-gs-notice-icon dashicons dashicons-info-outline" aria-hidden="true"></span>
							<p class="cpel-gs-notice-text">
								<?php
								if ( 3 === $cpel_lang_set ) {
									esc_html_e( 'Some templates got a language. More are left, click Apply Now again to finish.', 'connect-polylang-elementor' );
								} elseif ( 0 === $cpel_lang_set ) {
									esc_html_e( 'The language could not be assigned to some templates. Please try again.', 'connect-polylang-elementor' );
								} else {
									esc_html_e( 'Notice: Assign default language to pre-published Elementor Templates.', 'connect-polylang-elementor' );
								}
								?>
							</p>
						</div>
						<div class="cpel-gs-notice-actions">
							<form class="cpel-gs-notice-apply-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="cpel_set_default_language_elementor_library" />
								<?php wp_nonce_field( 'cpel_set_default_language_elementor_library', '_wpnonce_cpel_set_default_language_elementor_library' ); ?>
								<button type="submit" class="button button-primary cpel-gs-notice-apply">
									<?php esc_html_e( 'Apply Now', 'connect-polylang-elementor' ); ?>
								</button>
							</form>
						</div>
					</div>
				<?php endif; ?>

				<ol class="cpel-gs-list">
					<li>
						<?php
						printf(
							/* translators: %s: admin menu path, Templates > Saved Templates. */
							esc_html__( 'Navigate to %s in your WordPress dashboard.', 'connect-polylang-elementor' ),
							'<strong>' . esc_html__( 'Templates > Saved Templates', 'connect-polylang-elementor' ) . '</strong>'
						);
						?>
					</li>
					<li><?php esc_html_e( 'Assign a Polylang language to an existing template or create a new translated copy.', 'connect-polylang-elementor' ); ?></li>
					<li><?php esc_html_e( 'Save your changes — translated templates link automatically on the frontend.', 'connect-polylang-elementor' ); ?></li>
				</ol>

				<div class="cpel-gs-actions">
					<a
						href="<?php echo esc_url( admin_url( 'edit.php?post_type=elementor_library' ) ); ?>"
						class="button button-primary"
					>
						<?php esc_html_e( 'Open Template Settings', 'connect-polylang-elementor' ); ?>
					</a>
					<a
						href="https://docs.coolplugins.net/doc/translate-elementor-templates/?ref=creame&utm_source=cpel_plugin&utm_medium=inside&utm_campaign=docs&utm_content=get_started"
						class="button button-secondary"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php esc_html_e( 'View Docs', 'connect-polylang-elementor' ); ?>
					</a>
				</div>
			</section>

			<section class="cpel-gs-card cpel-gs-card--step cpel-gs-card--muted">
				<div class="cpel-gs-card-header">
					<div class="cpel-step-heading-badge">2</div>
					<div class="cpel-gs-card-header-content">
						<h3 class="cpel-gs-card-title">
							<?php esc_html_e( 'Add Language Switcher', 'connect-polylang-elementor' ); ?>
						</h3>
						<p class="cpel-gs-card-description"><?php esc_html_e( 'Place a switcher inside your Elementor header or enable the site-wide floating switcher.', 'connect-polylang-elementor' ); ?></p>
					</div>
				</div>
				<ol class="cpel-gs-list">
					<li>
						<?php
						printf(
							/* translators: %s: "Elementor Editor". */
							esc_html__( 'Edit your header template with the %s.', 'connect-polylang-elementor' ),
							'<strong>' . esc_html__( 'Elementor Editor', 'connect-polylang-elementor' ) . '</strong>'
						);
						?>
					</li>
					<li>
						<?php
						printf(
							/* translators: %s: widget name, "Language Switcher". */
							esc_html__( 'Search for %s in the widgets panel and drag it into place.', 'connect-polylang-elementor' ),
							'<strong>' . esc_html__( 'Language Switcher', 'connect-polylang-elementor' ) . '</strong>'
						);
						?>
					</li>
					<li><?php esc_html_e( 'Customize dropdown layout, flag icons, and colors in the widget settings.', 'connect-polylang-elementor' ); ?></li>
				</ol>
				<div class="cpel-gs-actions">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cpel-get-started&tab=floating-switcher' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Configure Floating Switcher', 'connect-polylang-elementor' ); ?></a>
					<a
						href="https://docs.coolplugins.net/doc/add-language-switcher-elementor/?ref=creame&utm_source=cpel_plugin&utm_medium=inside&utm_campaign=docs&utm_content=get_started"
						class="button button-secondary"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php esc_html_e( 'Open Widget Docs', 'connect-polylang-elementor' ); ?>
					</a>
				</div>
			</section>

			<?php if ( cpel_is_polylang_multidomain() ) : ?>
				<section class="cpel-gs-card" id="cpel-editor-domain">
					<div class="cpel-gs-card-header">
						<div class="cpel-gs-card-header-content">
							<h3 class="cpel-gs-card-title">
								<?php esc_html_e( 'Elementor Editor Domain', 'connect-polylang-elementor' ); ?>
							</h3>
							<p class="cpel-gs-card-description"><?php esc_html_e( 'By default, each page opens in Elementor on the domain of its language, where you may need to log in again.', 'connect-polylang-elementor' ); ?></p>
						</div>
					</div>

					<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message, nothing is saved. ?>
					<?php if ( isset( $_GET['cpel_editor_domain'] ) ) : ?>
						<div class="cpel-gs-notice cpel-gs-notice--success" role="status">
							<div class="cpel-gs-notice-main">
								<span class="cpel-gs-notice-icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
								<p class="cpel-gs-notice-text"><?php esc_html_e( 'Setting saved.', 'connect-polylang-elementor' ); ?></p>
							</div>
						</div>
					<?php endif; ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cpel_save_editor_domain" />
						<?php wp_nonce_field( 'cpel_save_editor_domain' ); ?>
						<p>
							<label>
								<input type="checkbox" name="cpel_editor_main_domain" value="1" <?php checked( cpel_use_main_editor_domain() ); ?> />
								<?php
								printf(
									/* translators: %s: main admin domain, e.g. example.com. */
									esc_html__( 'Always open the Elementor editor on %s', 'connect-polylang-elementor' ),
									'<strong>' . esc_html( cpel_get_main_admin_host() ) . '</strong>'
								);
								?>
							</label>
						</p>
						<p><?php esc_html_e( 'Public page addresses do not change.', 'connect-polylang-elementor' ); ?></p>
						<div class="cpel-gs-actions">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'connect-polylang-elementor' ); ?></button>
						</div>
					</form>
				</section>
			<?php endif; ?>
		</div>

		<div class="cpel-content-right">
			<section class="cpel-gs-card cpel-gs-card--video">
				<header class="cpel-gs-video-header">
					<h3 class="cpel-gs-video-title">
						<?php esc_html_e( 'Video Walkthrough', 'connect-polylang-elementor' ); ?>
					</h3>
					<div class="cpel-gs-video-links">
						<a
							href="https://docs.coolplugins.net/doc/connect-polylang-for-elementor/?ref=creame&utm_source=cpel_plugin&utm_medium=inside&utm_campaign=docs&utm_content=get_started_video"
							class="cpel-gs-icon-link cpel-gs-icon-link--docs"
							target="_blank"
							rel="noopener noreferrer"
							aria-label="<?php esc_attr_e( 'Open documentation in new tab', 'connect-polylang-elementor' ); ?>"
							title="<?php esc_attr_e( 'View Documentation', 'connect-polylang-elementor' ); ?>"
						>
							<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
						</a>
						<a
							href="https://www.youtube.com/watch?v=7DUh-bggJBs"
							class="cpel-gs-icon-link cpel-gs-icon-link--youtube"
							target="_blank"
							rel="noopener noreferrer"
							aria-label="<?php esc_attr_e( 'Open video tutorial in new tab', 'connect-polylang-elementor' ); ?>"
							title="<?php esc_attr_e( 'Watch on YouTube', 'connect-polylang-elementor' ); ?>"
						>
							<span class="dashicons dashicons-youtube" aria-hidden="true"></span>
						</a>
					</div>
				</header>

				<div class="cpel-gs-video-body">
					<div class="cpel-video-container">
						<iframe
							width="100%"
							height="260"
							src="https://www.youtube.com/embed/7DUh-bggJBs"
							title="<?php echo esc_attr__( 'Connect Polylang for Elementor Tutorial', 'connect-polylang-elementor' ); ?>"
							frameborder="0"
							allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
							allowfullscreen>
						</iframe>
					</div>
					<p class="cpel-gs-video-caption">
						<?php esc_html_e( 'Watch a quick step-by-step setup of Elementor header templates and Polylang language linking.', 'connect-polylang-elementor' ); ?>
					</p>
				</div>
			</section>

			<?php
			// AutoPoly promotional box stays in the sidebar to match the new layout.
			if ( class_exists( 'ConnectPolylangElementor\CPEL_Helpers' ) ) {
				\ConnectPolylangElementor\CPEL_Helpers::render_autopoly_promo_box( 'get_started' );
			}
			?>
		</div>
	</div>
</div>
