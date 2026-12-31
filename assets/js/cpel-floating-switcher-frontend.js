/**
 * Floating Language Switcher - Frontend JavaScript
 *
 * Handles the interactive behavior of the floating language switcher on the frontend.
 * Provides dropdown functionality, keyboard navigation, hover interactions, and
 * accessibility features for a smooth user experience.
 *
 * @package    Connect_Polylang_Elementor
 * @subpackage Connect_Polylang_Elementor/includes/js
 * @since      2.5.5
 */

(function () {
	'use strict';

	/**
	 * Screen widths below this use the mobile settings (same breakpoint as the stylesheet).
	 *
	 * @since 2.7.0
	 */
	const MOBILE_QUERY = '(max-width: 767px)';

	/**
	 * FloatingSwitcher Class
	 *
	 * Manages the behavior and interactions of a single floating language switcher instance.
	 * Handles dropdown toggle, keyboard navigation, mouse interactions, and dynamic width calculation.
	 *
	 * @class
	 * @since 2.5.6
	 */
	class FloatingSwitcher {
		/**
		 * Constructor
		 *
		 * Initializes the floating switcher with necessary DOM elements and state.
		 * Calculates initial width and sets up event listeners if dropdown exists.
		 *
		 * @since 2.5.6
		 * @param {HTMLElement} element - The root switcher element
		 */
		constructor(element) {
			this.switcher = element;
			this.dropdown = element.querySelector('.cpel-switcher-dropdown-list');
			this.currentItem = element.querySelector('.cpel-language-item__current[role="button"]');
			this.isOpen = false;
			this.closeTimeout = null;
			this.mobileQuery = window.matchMedia(MOBILE_QUERY);

			// Calculate and set fixed width to prevent layout shift
			this.setFixedWidth();

			// Desktop and mobile can have a different width setting and language names
			const onDeviceChange = () => this.setFixedWidth();
			if (this.mobileQuery.addEventListener) {
				this.mobileQuery.addEventListener('change', onDeviceChange);
			} else if (this.mobileQuery.addListener) {
				this.mobileQuery.addListener(onDeviceChange);
			}

			// Keep the open dropdown bounded to the viewport on resize/orientation change.
			window.addEventListener('resize', () => {
				if (this.isOpen) this.setDropdownMaxHeight();
			});

			// Initialize event listeners if required elements exist
			if (this.currentItem && this.dropdown) {
				this.init();
			}
		}

		/**
		 * Set Fixed Width
		 *
		 * Calculates and sets the switcher width based on the currently selected language.
		 * This prevents layout jerking when the dropdown opens/closes.
		 *
		 * @since 2.5.6
		 */
		setFixedWidth() {
			// --cpel-width is the custom width of the current device, or auto
			this.switcher.style.removeProperty('--cpel-fit-width');
			const currentWidth = getComputedStyle(this.switcher)
				.getPropertyValue('--cpel-width')
				.trim();

			if (currentWidth && currentWidth !== 'auto') {
				return;
			}

			const currentLangItem =
				this.switcher.querySelector('.cpel-language-item__current') ||
				this.switcher.querySelector('.cpel-language-item__default');

			if (!currentLangItem) return;

			try {
				const measurer = document.createElement('div');
				measurer.style.cssText = 'position:absolute;visibility:hidden;white-space:nowrap;';
				measurer.className = 'cpel-language-item';
				document.body.appendChild(measurer);

				const styles = window.getComputedStyle(currentLangItem);
				measurer.style.fontSize = styles.fontSize;
				measurer.style.fontFamily = styles.fontFamily;
				measurer.style.fontWeight = styles.fontWeight;
				measurer.style.padding = styles.padding;
				measurer.style.gap = styles.gap;

				// Only the name and flag shown on this device
				const isShown = (element) =>
					element && getComputedStyle(element).display !== 'none';
				const langName = Array.prototype.find.call(
					currentLangItem.querySelectorAll('.cpel-language-item-name'),
					isShown
				);
				const langFlag = isShown(currentLangItem.querySelector('.cpel-flag-image'))
					? currentLangItem.querySelector('.cpel-flag-image')
					: null;

				if (langName) {
					const nameSpan = document.createElement('span');
					nameSpan.className = 'cpel-language-item-name';
					nameSpan.textContent = langName.textContent;
					measurer.appendChild(nameSpan);
				}

				if (langFlag) {
					// Placement does not change the width
					measurer.appendChild(langFlag.cloneNode(true));
				}

				const calculatedWidth = measurer.offsetWidth + 11.5;
				document.body.removeChild(measurer);

				if (calculatedWidth > 0) {
					this.switcher.style.setProperty(
						'--cpel-fit-width',
						Math.ceil(calculatedWidth + 10) + 'px'
					);
				}
			} catch (error) {
				// Silently fail
			}
		}

		/**
		 * Initialize Event Listeners
		 *
		 * Sets up all event listeners for user interactions.
		 *
		 * @since 2.5.6
		 */
		init() {
			// Click handler
			this.currentItem.addEventListener('click', (event) => {
				event.preventDefault();
				this.toggle();
			});

			// Hover handlers: only with a mouse, and only when the current device opens on hover.
			// Touch taps use the click handler, so a tap never opens and closes at once.
			this.switcher.addEventListener('pointerenter', (event) => {
				if (event.pointerType === 'mouse' && this.opensOnHover()) {
					clearTimeout(this.closeTimeout);
					this.open();
				}
			});

			this.switcher.addEventListener('pointerleave', (event) => {
				if (event.pointerType === 'mouse' && this.opensOnHover()) {
					this.closeTimeout = setTimeout(() => this.close(), 200);
				}
			});

			// Keyboard navigation
			this.currentItem.addEventListener('keydown', (event) => {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					this.toggle();
				} else if (event.key === 'Escape') {
					this.close();
				} else if (event.key === 'ArrowDown') {
					event.preventDefault();
					this.open();
					this.focusFirstItem();
				}
			});

			// Keyboard navigation for dropdown items
			const items = this.dropdown.querySelectorAll('.cpel-language-item');
			items.forEach((item, index) => {
				item.addEventListener('keydown', (event) => {
					if (event.key === 'ArrowDown') {
						event.preventDefault();
						const nextItem = items[index + 1];
						if (nextItem) nextItem.focus();
					} else if (event.key === 'ArrowUp') {
						event.preventDefault();
						if (index === 0) {
							this.currentItem.focus();
						} else {
							items[index - 1].focus();
						}
					} else if (event.key === 'Escape') {
						event.preventDefault();
						this.close();
						this.currentItem.focus();
					}
				});
			});

			// Close dropdown when clicking outside
			document.addEventListener('click', (event) => {
				if (!this.switcher.contains(event.target)) {
					this.close();
				}
			});
		}

		/**
		 * Whether the dropdown opens on hover for the current screen width.
		 *
		 * @since 2.7.0
		 * @return {boolean} True for hover, false for click.
		 */
		opensOnHover() {
			const device = this.mobileQuery.matches ? 'mobile' : 'desktop';
			const fallback = device === 'mobile' ? 'click' : 'hover';
			return (
				(this.switcher.getAttribute('data-cpel-' + device + '-open-on') || fallback) ===
				'hover'
			);
		}

		/**
		 * Toggle Dropdown
		 *
		 * @since 2.5.6
		 */
		toggle() {
			if (this.isOpen) {
				this.close();
			} else {
				this.open();
			}
		}

		/**
		 * Open Dropdown
		 *
		 * @since 2.5.6
		 */
		open() {
			if (this.isOpen) return;

			this.isOpen = true;
			this.switcher.classList.add('is-transitioning');
			this.switcher.classList.add('is-open');
			this.currentItem.setAttribute('aria-expanded', 'true');
			this.dropdown.removeAttribute('hidden');
			this.dropdown.removeAttribute('inert');
			this.setDropdownMaxHeight();

			setTimeout(() => {
				this.switcher.classList.remove('is-transitioning');
			}, 200);
		}

		/**
		 * Limit the open dropdown to the space available in the viewport so a
		 * long language list scrolls instead of overflowing off-screen (where
		 * the switcher's overflow:hidden would clip the items).
		 *
		 * @since 2.5.6
		 */
		setDropdownMaxHeight() {
			if (!this.dropdown || !this.currentItem) return;

			const device = this.mobileQuery.matches ? 'mobile' : 'desktop';
			const vertical =
				this.switcher.getAttribute('data-cpel-' + device + '-vertical') || 'bottom';
			const rect = this.currentItem.getBoundingClientRect();
			const margin = 16;

			// Top position opens downward; any other opens upward.
			const available =
				vertical === 'top'
					? window.innerHeight - rect.bottom - margin
					: rect.top - margin;

			this.dropdown.style.maxHeight = Math.max(available, 80) + 'px';
		}

		/**
		 * Close Dropdown
		 *
		 * @since 2.5.6
		 */
		close() {
			if (!this.isOpen) return;

			this.isOpen = false;
			this.switcher.classList.add('is-transitioning');
			this.switcher.classList.remove('is-open');
			this.currentItem.setAttribute('aria-expanded', 'false');

			setTimeout(() => {
				this.dropdown.setAttribute('hidden', '');
				this.dropdown.setAttribute('inert', '');
				this.switcher.classList.remove('is-transitioning');
			}, 200);
		}

		/**
		 * Focus First Item
		 *
		 * @since 2.5.6
		 */
		focusFirstItem() {
			const firstItem = this.dropdown.querySelector('.cpel-language-item');
			if (firstItem) firstItem.focus();
		}
	}

	/**
	 * Initialize Floating Switchers
	 *
	 * @since 2.5.6
	 */
	function initFloatingSwitchers() {
		const switchers = document.querySelectorAll('.cpel-floating-switcher.cpel-ls-dropdown');

		switchers.forEach((switcher) => {
			new FloatingSwitcher(switcher);
		});
	}

	/**
	 * Initialize on DOM Ready
	 *
	 * @since 2.5.6
	 */
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initFloatingSwitchers);
	} else {
		initFloatingSwitchers();
	}
})();
