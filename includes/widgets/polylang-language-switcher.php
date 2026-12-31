<?php
namespace ConnectPolylangElementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;


/**
 * Polylang Switcher
 *
 * Elementor widget for Polylang Language Switcher.
 *
 * Note: Code based on Widget class of plugin "Language Switcher for Elementor",
 *       licensed under GPLv2 or later.
 *
 * @author Solitweb
 * @link https://solitweb.be/
 *
 * @since 1.0.0
 */
class PolylangLanguageSwitcher extends Widget_Base {

	/**
	 * Responsive devices for the legacy padding migration, each listed after the
	 * device it inherits from. Widescreen inherits from desktop.
	 *
	 * @var string[]
	 */
	const LEGACY_PADDING_DEVICES = array( 'desktop', 'widescreen', 'laptop', 'tablet_extra', 'tablet', 'mobile_extra', 'mobile' );

	/**
	 * Widget constructor.
	 *
	 * Elementor creates the widget for front-end rendering, CSS generation and the
	 * editor (load and save), so legacy settings are migrated here for all of them.
	 *
	 * @since 2.7.0
	 *
	 * @param array      $data Widget data.
	 * @param array|null $args Widget arguments.
	 */
	public function __construct( $data = array(), $args = null ) {

		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$data['settings'] = self::migrate_legacy_padding( $data['settings'] );
		}

		parent::__construct( $data, $args );
	}

	/**
	 * Move the removed "Horizontal Padding" and "Vertical Padding" slider values into the "Padding" control.
	 *
	 * A device without its own slider value keeps inheriting from the larger device,
	 * as before. A side with no value on any larger device becomes 0, because the
	 * Padding control prints no CSS while one of its sides is empty.
	 *
	 * @since 2.7.0
	 *
	 * @param array $settings Widget settings.
	 * @return array Settings with the legacy padding keys moved into 'padding_menu_item'.
	 */
	private static function migrate_legacy_padding( array $settings ) {

		$inherited = array();

		foreach ( self::LEGACY_PADDING_DEVICES as $device ) {

			$suffix         = 'desktop' === $device ? '' : '_' . $device;
			$horizontal_key = 'padding_horizontal_menu_item' . $suffix;
			$vertical_key   = 'padding_vertical_menu_item' . $suffix;
			$padding_key    = 'padding_menu_item' . $suffix;

			$own = array(
				'horizontal' => self::legacy_slider_value( $settings, $horizontal_key ),
				'vertical'   => self::legacy_slider_value( $settings, $vertical_key ),
			);

			unset( $settings[ $horizontal_key ], $settings[ $vertical_key ] );

			// Widescreen inherits from desktop, every other device from the previous one.
			$parent  = 'widescreen' === $device ? ( $inherited['desktop'] ?? array() ) : ( $inherited['previous'] ?? array() );
			$current = array_merge( $parent, array_filter( $own ) );

			if ( 'widescreen' !== $device ) {
				$inherited['previous'] = $current;
			}
			if ( 'desktop' === $device ) {
				$inherited['desktop'] = $current;
			}

			// Nothing of its own on this device, or the new Padding control is already used.
			if ( ! array_filter( $own ) || self::has_padding_value( $settings[ $padding_key ] ?? null ) ) {
				continue;
			}

			$zero       = array(
				'size' => '0',
				'unit' => 'px',
			);
			$horizontal = $current['horizontal'] ?? $zero;
			$vertical   = $current['vertical'] ?? $zero;

			// Both sliders only offer px, so the two units are the same.
			$settings[ $padding_key ] = array(
				'unit'     => $horizontal['unit'],
				'top'      => $vertical['size'],
				'right'    => $horizontal['size'],
				'bottom'   => $vertical['size'],
				'left'     => $horizontal['size'],
				'isLinked' => $horizontal['size'] === $vertical['size'],
			);
		}

		return $settings;
	}

	/**
	 * Read a legacy padding slider value.
	 *
	 * @since 2.7.0
	 *
	 * @param array  $settings Widget settings.
	 * @param string $key      Slider setting key.
	 * @return array|null Size (as string) and unit, or null when the slider is empty.
	 */
	private static function legacy_slider_value( array $settings, $key ) {

		if ( ! isset( $settings[ $key ]['size'] ) || ! is_numeric( $settings[ $key ]['size'] ) ) {
			return null;
		}

		return array(
			'size' => (string) $settings[ $key ]['size'],
			'unit' => ! empty( $settings[ $key ]['unit'] ) ? (string) $settings[ $key ]['unit'] : 'px',
		);
	}

	/**
	 * Whether a Padding (dimensions) setting has any side set.
	 *
	 * @since 2.7.0
	 *
	 * @param mixed $value Dimensions setting.
	 * @return bool
	 */
	private static function has_padding_value( $value ) {

		if ( ! is_array( $value ) ) {
			return false;
		}

		foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
			if ( isset( $value[ $side ] ) && '' !== (string) $value[ $side ] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Retrieve the widget name.
	 *
	 * @since 1.0.0
	 *
	 * @access public
	 *
	 * @return string Widget name.
	 */
	public function get_name() {

		return 'polylang-language-switcher';

	}


	/**
	 * Retrieve the widget title.
	 *
	 * @since 1.0.0
	 *
	 * @access public
	 *
	 * @return string Widget title.
	 */
	public function get_title() {

		return __( 'Language switcher', 'connect-polylang-elementor' );

	}


	/**
	 * Retrieve the widget icon.
	 *
	 * @since 1.0.0
	 *
	 * @access public
	 *
	 * @return string Widget icon.
	 */
	public function get_icon() {

		return 'eicon-global-settings';

	}


	/**
	 * Retrieve the list of categories the widget belongs to.
	 *
	 * Used to determine where to display the widget in the editor.
	 *
	 * Note that currently Elementor supports only one category.
	 * When multiple categories passed, Elementor uses the first one.
	 *
	 * @since 1.0.0
	 *
	 * @access public
	 *
	 * @return array Widget categories.
	 */
	public function get_categories() {

		return array( 'general', 'theme-elements' );

	}


	/**
	 * Set keywords for widgets search.
	 *
	 * @since 1.0.0
	 */
	public function get_keywords() {

		$keywords = _x(
			'languages, switcher, polylang, multilingual, flags, countries, country',
			'Comma separated keywords',
			'connect-polylang-elementor'
		);

		return explode( ', ', $keywords );

	}


	/**
	 * Retrieve the list of styles the widget depended on.
	 *
	 * Used to set styles dependencies required to run the widget.
	 *
	 * @since 1.0.0
	 *
	 * @access public
	 *
	 * @return array Widget styles dependencies.
	 */
	public function get_style_depends() {

		return array( 'cpel-language-switcher' );

	}


	/**
	 * Retrieve the list of scripts the widget depended on.
	 *
	 * Used to set scripts dependencies required to run the widget.
	 *
	 * @since 1.0.0
	 *
	 * @access public
	 *
	 * @return array Widget scripts dependencies.
	 */
	public function get_script_depends() {

		return array( 'cpel-language-switcher' );

	}


	/**
	 * Register the widget controls.
	 *
	 * Adds different input fields to allow the user to change and customize the
	 *   widget settings.
	 *
	 * @since 1.0.0
	 *
	 * @access protected
	 *
	 * @uses pll_the_languages()
	 */
	protected function register_controls() {

		/** Content: Layout etc. */
		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Content', 'elementor' ) ) // phpcs:ignore WordPress.WP.I18n
		);

		$this->add_control(
			'switcher_name',
			array(
				'label' => esc_html__( 'Switcher name', 'connect-polylang-elementor' ),
				'type' => Controls_Manager::TEXT,
				'default' => esc_html__( 'Language switcher', 'connect-polylang-elementor' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'        => __( 'Layout', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'         => Controls_Manager::SELECT,
				'options'      => array(
					'horizontal' => __( 'Horizontal', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
					'vertical'   => __( 'Vertical', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
					'dropdown'   => __( 'Dropdown', 'connect-polylang-elementor' ),
				),
				'default'      => 'horizontal',
				'prefix_class' => 'cpel-switcher--layout-',
				'render_type'  => 'template',
			)
		);

		$this->add_control(
			'align_items',
			array(
				'label'        => __( 'Alignment', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'    => array(
						'title' => __( 'Left', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
						'icon'  => 'eicon-h-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
						'icon'  => 'eicon-h-align-center',
					),
					'right'   => array(
						'title' => __( 'Right', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
						'icon'  => 'eicon-h-align-right',
					),
					'justify' => array(
						'title' => __( 'Stretch', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'prefix_class' => 'cpel-switcher--align-',
			)
		);

		$this->add_control(
			'hide_current',
			array(
				'label'        => __( 'Hides the current language', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'hide_missing',
			array(
				'label'        => __( 'Hides languages with no translation', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_country_flag',
			array(
				'label'        => __( 'Displays flags', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_language_name',
			array(
				'label'        => __( 'Displays language names', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_language_code',
			array(
				'label'        => __( 'Displays language codes', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		/** Style: Main menu */
		$this->start_controls_section(
			'main_section',
			array(
				'label' => __( 'Main Menu', 'connect-polylang-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->start_controls_tabs( 'tabs_menu_item_style' );

		$this->start_controls_tab(
			'tab_menu_item_normal',
			array( 'label' => __( 'Normal', 'elementor' ) ) // phpcs:ignore WordPress.WP.I18n
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography_menu_item',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
				'selector' => '{{WRAPPER}} .cpel-switcher__lang a',
			)
		);

		$this->add_control(
			'color_menu_item',
			array(
				'label'     => __( 'Text Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__lang a' => 'color: {{VALUE}}',
					'{{WRAPPER}} .cpel-switcher__icon'   => 'color: {{VALUE}}',
				),
			)
		);

		$this->add_control(
			'bg_dropdown_item',
			array(
				'label'     => __( 'Background Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'default'   => '#FFFFFF',
				'selectors' => array(
					'{{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__lang a' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'layout' => 'dropdown' ),
			)
		);

		$this->add_control(
			'bg_menu_item',
			array(
				'label'     => __( 'Background Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__lang a' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'layout!' => 'dropdown' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_menu_item_hover',
			array( 'label' => __( 'Hover', 'elementor' ) ) // phpcs:ignore WordPress.WP.I18n
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography_menu_item_hover',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
				'selector' => '{{WRAPPER}} .cpel-switcher__lang a:hover, {{WRAPPER}} .cpel-switcher__lang a:focus',
			)
		);

		$this->add_control(
			'color_menu_item_hover',
			array(
				'label'     => __( 'Text Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__lang a:hover, {{WRAPPER}} .cpel-switcher__lang a:focus' => 'color: {{VALUE}}',
				),
			)
		);

		$this->add_control(
			'bg_dropdown_hover',
			array(
				'label'     => __( 'Background Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'default'   => '#D9D9D9',
				'selectors' => array(
					'{{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__lang a:hover, {{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__lang a:focus' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'layout' => 'dropdown' ),
			)
		);

		$this->add_control(
			'bg_menu_item_hover',
			array(
				'label'     => __( 'Background Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__lang a:hover, {{WRAPPER}} .cpel-switcher__lang a:focus' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'layout!' => 'dropdown' ),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_menu_item_active',
			array(
				'label'     => __( 'Active', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'condition' => array(
					'hide_current!' => 'yes',
					'layout!'       => 'dropdown',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography_menu_item_active',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
				'selector' => '{{WRAPPER}} .cpel-switcher__lang.cpel-switcher__lang--active a',
			)
		);

		$this->add_control(
			'color_menu_item_active',
			array(
				'label'     => __( 'Text Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .cpel-switcher__lang--active a' => 'color: {{VALUE}}' ),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'menu_space_between',
			array(
				'label'     => __( 'Space Between', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'max' => 100 ),
				),
				'default'   => array( 'size' => 15 ),
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__nav' => '--cpel-switcher-space: {{SIZE}}{{UNIT}};',
				),
				'condition' => array( 'layout!' => 'dropdown' ),
			)
		);

		// Replaces the old Horizontal and Vertical Padding sliders; see migrate_legacy_padding().
		$this->add_responsive_control(
			'padding_menu_item',
			array(
				'label'      => __( 'Padding', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .cpel-switcher__lang a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'margin_menu_item',
			array(
				'label'      => __( 'Margin', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'selectors'  => array(
					'{{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__nav, {{WRAPPER}}.cpel-switcher--layout-horizontal .cpel-switcher__lang a, {{WRAPPER}}.cpel-switcher--layout-vertical .cpel-switcher__lang a' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'border_menu_item',
				'selector'  => '{{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__toggle a, {{WRAPPER}}.cpel-switcher--layout-horizontal .cpel-switcher__lang a, {{WRAPPER}}.cpel-switcher--layout-vertical .cpel-switcher__lang a',
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'border_radius_menu_item',
			array(
				'label'      => __( 'Border Radius', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem', '%' ),
				'selectors'  => array(
					'{{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__toggle a, {{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__list, {{WRAPPER}}.cpel-switcher--layout-horizontal .cpel-switcher__lang a, {{WRAPPER}}.cpel-switcher--layout-vertical .cpel-switcher__lang a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'separator_width_menu_item',
			array(
				'label'     => __( 'Separator Width', 'connect-polylang-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'max' => 10 ),
				),
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__nav' => '--cpel-switcher-sep: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}}.cpel-switcher--layout-dropdown .cpel-switcher__list > .cpel-switcher__lang:not(:last-child), {{WRAPPER}}.cpel-switcher--layout-vertical .cpel-switcher__list > .cpel-switcher__lang:not(:last-child)' => 'border-bottom: {{SIZE}}{{UNIT}} solid var(--cpel-switcher-sep-color, currentColor);',
					'{{WRAPPER}}.cpel-switcher--layout-horizontal .cpel-switcher__list > .cpel-switcher__lang:not(:last-child)' => 'border-inline-end: {{SIZE}}{{UNIT}} solid var(--cpel-switcher-sep-color, currentColor);',
				),
			)
		);

		$this->add_control(
			'separator_color_menu_item',
			array(
				'label'     => __( 'Separator Color', 'connect-polylang-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__nav' => '--cpel-switcher-sep-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/**
		 * Style: Dropdown
		 */

		$this->start_controls_section(
			'dropdown_section',
			array(
				'label'     => __( 'Dropdown', 'connect-polylang-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'dropdown' ),
			)
		);

		$this->add_control(
			'dropdown_on',
			array(
				'label'        => __( 'Drop', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'options'      => array(
					'click' => __( 'On Click', 'connect-polylang-elementor' ),
					'hover' => __( 'On Mouse Hover', 'connect-polylang-elementor' ),
				),
				'default'      => 'click',
				'prefix_class' => 'cpel-switcher--drop-on-',
			)
		);

		$this->add_control(
			'dropdown_to',
			array(
				'label'        => __( 'Drop Direction', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'down' => array(
						'title' => __( 'Down', 'connect-polylang-elementor' ),
						'icon'  => 'eicon-arrow-down',
					),
					'up'   => array(
						'title' => __( 'Up', 'connect-polylang-elementor' ),
						'icon'  => 'eicon-arrow-up',
					),
				),
				'default'      => 'down',
				'prefix_class' => 'cpel-switcher--drop-to-',
			)
		);

		$this->add_control(
			'dropdown_equal_width',
			array(
				'label'        => __( 'Equal Width', 'connect-polylang-elementor' ),
				'description'  => __( 'The toggle and the list take the width of the longest language.', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'prefix_class' => 'cpel-switcher--equal-width-',
				'render_type'  => 'template',
			)
		);

		$this->add_control(
			'dropdown_icon',
			array(
				'label'                  => __( 'Icon', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'                   => Controls_Manager::ICONS,
				'fa4compatibility'       => 'icon',
				'recommended'            => array(
					'fa-solid' => array(
						'chevron-down',
						'angle-down',
						'caret-down',
						'plus',
					),
				),
				'label_block'            => false,
				'skin'                   => 'inline',
				'exclude_inline_options' => 'svg',
				'default'                => array(
					'value'   => 'fas fa-caret-down',
					'library' => 'fa-solid',
				),
			)
		);

		$this->add_control(
			'dropdown_icon_indent',
			array(
				'label'     => __( 'Icon Spacing', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'max' => 50 ),
				),
				'default'   => array( 'size' => '10' ),
				'selectors' => array( '{{WRAPPER}} .cpel-switcher__icon' => 'padding-left: {{SIZE}}{{UNIT}};' ),
				'condition' => array(
					'dropdown_icon[value]!' => '',
				),
			)
		);

		$this->add_responsive_control(
			'dropdown_icon_size',
			array(
				'label'     => __( 'Icon Size', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 4,
						'max' => 50,
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__icon' => 'box-sizing: content-box; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
				'condition' => array(
					'dropdown_icon[value]!' => '',
				),
			)
		);

		$this->add_control(
			'dropdown_icon_color',
			array(
				'label'     => __( 'Icon Color', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cpel-switcher__icon' => 'color: {{VALUE}};' ),
				'condition' => array(
					'dropdown_icon[value]!' => '',
				),
			)
		);

		$this->add_responsive_control(
			'dropdown_gap',
			array(
				'label'     => __( 'Dropdown Spacing', 'connect-polylang-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'max' => 50 ),
				),
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .cpel-switcher__nav' => '--cpel-switcher-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'dropdown_list_border_width',
			array(
				'label'     => __( 'List Border Width', 'connect-polylang-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'max' => 10 ),
				),
				'selectors' => array( '{{WRAPPER}} .cpel-switcher__nav' => '--cpel-switcher-list-border: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'dropdown_list_border_color',
			array(
				'label'     => __( 'List Border Color', 'connect-polylang-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cpel-switcher__nav' => '--cpel-switcher-list-border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		/**
		 * Style: Language flag
		 */

		$this->start_controls_section(
			'country_flag_section',
			array(
				'label'     => __( 'Flag', 'connect-polylang-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_country_flag' => 'yes' ),
			)
		);

		$this->add_control(
			'svg_flag',
			array(
				'label'        => __( 'Scalable Image', 'connect-polylang-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'aspect_ratio_flag',
			array(
				'label'        => __( 'Aspect Ratio', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'         => Controls_Manager::SELECT,
				'options'      => array(
					'32' => '3:2',
					'43' => '4:3',
					'11' => '1:1',
				),
				'default'      => '43',
				'prefix_class' => 'cpel-switcher--aspect-ratio-',
				'condition'    => array( 'svg_flag' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'size_flag',
			array(
				'label'     => __( 'Size', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'min' => 16 ),
				),
				'default'   => array( 'size' => 20 ),
				'selectors' => array(
					'{{WRAPPER}}.cpel-switcher--aspect-ratio-11 .cpel-switcher__flag' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}}.cpel-switcher--aspect-ratio-43 .cpel-switcher__flag' => 'width: {{SIZE}}{{UNIT}}; height: calc({{SIZE}}{{UNIT}} * 0.75);',
					'{{WRAPPER}}.cpel-switcher--aspect-ratio-32 .cpel-switcher__flag' => 'width: {{SIZE}}{{UNIT}}; height: calc({{SIZE}}{{UNIT}} / 1.5);',
				),
				'condition' => array( 'svg_flag' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'border_radius_flag',
			array(
				'label'      => __( 'Border Radius', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'%' => array( 'max' => 50 ),
				),
				'default'    => array( 'size' => 0 ),
				'selectors'  => array( '{{WRAPPER}} .cpel-switcher__flag img' => 'border-radius: {{SIZE}}{{UNIT}}' ),
				'condition'  => array( 'svg_flag' => 'yes' ),
			)
		);

		$this->end_controls_section();

		/**
		 * Style: Language name
		 */

		$this->start_controls_section(
			'language_name_section',
			array(
				'label'     => __( 'Language Name', 'connect-polylang-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_language_name' => 'yes' ),
			)
		);

		$this->add_responsive_control(
			'text_indent_language_name',
			array(
				'label'     => __( 'Text Indent', 'connect-polylang-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'max' => 50 ),
				),
				'default'   => array( 'size' => '10' ),
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__name' => is_rtl() ? 'padding-right: {{SIZE}}{{UNIT}};' : 'padding-left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/**
		 * Style: Language code
		 */

		$this->start_controls_section(
			'language_code_section',
			array(
				'label'     => __( 'Language Code', 'connect-polylang-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_language_code' => 'yes' ),
			)
		);

		$this->add_control(
			'uppercase_language_code',
			array(
				'label'        => _x( 'Uppercase', 'Typography Control', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_responsive_control(
			'text_indent_language_code',
			array(
				'label'     => __( 'Text Indent', 'connect-polylang-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array( 'max' => 50 ),
				),
				'default'   => array( 'size' => '10' ),
				'selectors' => array(
					'{{WRAPPER}} .cpel-switcher__code' => is_rtl() ? 'padding-right: {{SIZE}}{{UNIT}};' : 'padding-left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'before_language_code',
			array(
				'label' => __( 'Before', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'  => Controls_Manager::TEXT,
			)
		);

		$this->add_control(
			'after_language_code',
			array(
				'label' => __( 'After', 'elementor' ), // phpcs:ignore WordPress.WP.I18n
				'type'  => Controls_Manager::TEXT,
			)
		);

		$this->end_controls_section();

	}

	/**
 * Get SVG icon based on icon type
 *
 * @param string $icon_name The icon identifier
 * @return string SVG icon HTML
 */
private function get_svg_icon( $icon_name ) {
    
    $svg = '';
    
    switch ( $icon_name ) {
        case 'caret-down':
        case 'fas fa-caret-down':
            $svg = '<svg class="cpel-switcher__icon" width="10" height="6" viewBox="0 0 10 6" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M5 6L0.669873 0.75L9.33013 0.75L5 6Z" fill="currentColor"/></svg>';
            break;
            
        case 'chevron-down':
        case 'fas fa-chevron-down':
            $svg = '<svg class="cpel-switcher__icon" width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M1 1L6 6L11 1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
            break;
            
        case 'angle-down':
        case 'fas fa-angle-down':
            $svg = '<svg class="cpel-switcher__icon" width="10" height="6" viewBox="0 0 10 6" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
            break;
            
        case 'plus':
        case 'fas fa-plus':
            $svg = '<svg class="cpel-switcher__icon" width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M5 1V9M1 5H9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
            break;
            
        default:
            // Default caret down
            $svg = '<svg class="cpel-switcher__icon" width="10" height="6" viewBox="0 0 10 6" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M5 6L0.669873 0.75L9.33013 0.75L5 6Z" fill="currentColor"/></svg>';
            break;
    }
    
    return $svg;
}


	/**
	 * Render the widget output on the frontend.
	 *
	 * Written in PHP and used to generate the final HTML.
	 *
	 * @since 2.0.0
	 *
	 * @access protected
	 *
	 * @uses pll_the_languages() Holds Polylang languages for switcher.
	 * @uses pll_current_language() Get the current language.
	 * @return void
	 */
	protected function render() {

		// Get the widget settings.
		$settings = $this->get_active_settings();

		// Add render attributes for Elementor. get_render_attribute_string() escapes the values.
		$this->add_render_attribute(
			array(
				'nav' => array(
					'class'      => 'cpel-switcher__nav',
					'aria-label' => $settings['switcher_name'] ?? '',
				),
			)
		);

		// Get the available languages for switcher.
		$languages = pll_the_languages( array( 'raw' => 1 ) );

		// Older Polylang versions return an empty string when the links are not ready yet.
		if ( ! is_array( $languages ) || ! $languages ) {
			return;
		}

		$lang_curr = strtolower( pll_current_language() );

		// Max number of items in language dropdown
		if ( 'dropdown' === $settings['layout'] ) {
			$this->add_render_attribute( '_wrapper', 'style', '--langs:' . max( 0, count( $languages ) - 1 ) );
		}

		if ( ! empty( $languages ) ) {

			$lang_links = array();

			foreach ( $languages as $lang_code => $language ) {

				// Hide the current language.
				if ( 'yes' === $settings['hide_current'] && $language['current_lang'] ) {
					continue;
				}

				// Hide language without translation.
				if ( 'yes' === $settings['hide_missing'] && $language['no_translation'] ) {
					continue;
				}

				// Language code.
				$language_code = sprintf(
					'%s%s%s',
					$settings['before_language_code'] ? $settings['before_language_code'] : '',
					'yes' === $settings['uppercase_language_code'] ? strtoupper( $language['slug'] ) : strtolower( $language['slug'] ),
					$settings['after_language_code'] ? $settings['after_language_code'] : ''
				);

				// Language flag.
				$language_flag = '';
				if ( $settings['show_country_flag'] ) {
					$flag_code        = cpel_flag_code( $language['flag'] );
					$flag_information = false;

					if ( $flag_code ) {
						$flag_information = method_exists( '\PLL_Language', 'get_flag_information' ) ? \PLL_Language::get_flag_information( $flag_code ) : \PLL_Language::get_flag_informations( $flag_code );
					}

					// Scalable flags: Polylang 3.9+ SVG flags or CPEL SVG flags as fallback.
					if ( 'yes' === $settings['svg_flag'] && $flag_code && ! ( cpel_polylang_has_svg_flags() && ! empty( $flag_information['url'] ) ) ) {
						$flag_svg         = cpel_flag_svg( $flag_code );
						$flag_information = $flag_svg ? $flag_svg : $flag_information;

						// If data uri encoded flags are preferred.
						if ( $flag_svg && ( ! defined( 'PLL_ENCODED_FLAGS' ) || PLL_ENCODED_FLAGS ) ) {
							$file_contents           = file_get_contents( CPEL_DIR . $flag_svg['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
							$flag_information['src'] = 'data:image/svg+xml;base64,' . base64_encode( $file_contents );
						} elseif ( $flag_svg ) {
							$flag_information['src'] = $flag_svg['url'];
						}
					}

					// Scalable flags are sized by the widget styles.
					if ( 'yes' === $settings['svg_flag'] && is_array( $flag_information ) ) {
						unset( $flag_information['width'], $flag_information['height'] );
					}

					if ( is_array( $flag_information ) && empty( $flag_information['src'] ) && ! empty( $flag_information['url'] ) ) {
						$flag_information['src'] = $flag_information['url'];
					}

					if ( ! empty( $flag_information['src'] ) ) {
						$language_flag = cpel_flag_html( $flag_information, $language['name'] );
					} else {
						$language_flag = '<img src="' . esc_url( $language['flag'] ) . '" alt="' . esc_attr( $language['name'] ) . '" />';
					}

					if ( $flag_code ) {
						$language_flag = '<span class="cpel-switcher__flag cpel-switcher__flag--' . sanitize_html_class( cpel_flag_legacy_code( $flag_code ) ) . '">' . $language_flag . '</span>';
					} else {
						$language_flag = '<span class="cpel-switcher__flag">' . $language_flag . '</span>';
					}
				}

				// Language link.
				$lang_links[ strtolower( $lang_code ) ] = sprintf(
					'<a lang="%1$s" hreflang="%1$s" href="%2$s">%3$s%4$s%5$s</a>',
					esc_attr( $language['locale'] ),
					cpel_esc_language_url( $language['url'] ),
					$language_flag,
					$settings['show_language_name'] ? '<span class="cpel-switcher__name">' . esc_html( $language['name'] ) . '</span>' : '',
					$settings['show_language_code'] ? '<span class="cpel-switcher__code">' . esc_html( $language_code ) . '</span>' : ''
				);
			}

			$output = '<nav ' . $this->get_render_attribute_string( 'nav' ) . '>';

			// Dropdown toggle link.
			if ( count( $lang_links ) && 'dropdown' === $settings['layout'] ) {
				$lang_code = array_key_exists( $lang_curr, $lang_links ) ? $lang_curr : current( array_keys( $lang_links ) );
				$lang_link = $lang_links[ $lang_code ];

				unset( $lang_links[ $lang_code ] );

				if ( ! empty( $settings['dropdown_icon']['value'] ) && count( $lang_links ) ) {
				$icon_svg = $this->get_svg_icon( $settings['dropdown_icon']['value'] );
				$lang_link = str_replace( '</a>', $icon_svg . '</a>', $lang_link );
}

				// Opened and closed by assets/js/language-switcher.js.
				$output .= '<div class="cpel-switcher__toggle cpel-switcher__lang">' . $lang_link . '</div>';
			}

			// Languages list.
			if ( count( $lang_links ) ) {

				// The dropdown toggle points to the list with aria-controls.
				$list_id = 'dropdown' === $settings['layout'] ? ' id="' . esc_attr( wp_unique_id( 'cpel-switcher-list-' ) ) . '"' : '';

				$output .= '<ul class="cpel-switcher__list"' . $list_id . '>';

				foreach ( $lang_links as $lang_code => $lang_link ) {
					$output .= '<li class="cpel-switcher__lang' . ( $lang_code === $lang_curr ? ' cpel-switcher__lang--active' : '' ) . '">' . $lang_link . '</li>';
				}

				$output .= '</ul>';
			}

			$output .= '</nav>';

			// Neutralise shortcode brackets so a later do_shortcode() pass cannot run visitor input.
			$output = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $output );

			echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		}

	}

}
