/**
 * Connect Polylang for Elementor - Language Switcher widget dropdown.
 *
 * - Opens and closes the dropdown on click or tap (class cpel-switcher__toggle--on).
 * - Closes it on an outside click, on Escape and when focus leaves the switcher.
 * - Keyboard and ARIA: role="button", aria-expanded and aria-controls on the toggle link.
 * - "Equal Width" option: toggle and list take the width of the longest language.
 *
 * Events are delegated from the document, so widgets re-rendered by the Elementor
 * editor keep working. Width and ARIA are set again on Elementor's element_ready.
 */
( function () {
	'use strict';

	var WIDGET = '.elementor-widget-polylang-language-switcher.cpel-switcher--layout-dropdown';
	var TOGGLE = '.cpel-switcher__toggle';
	var LIST = '.cpel-switcher__list';
	var OPEN = 'cpel-switcher__toggle--on';
	var DROP_UP = 'cpel-switcher--drop-to-up';

	/**
	 * The node if it is an element, else null.
	 *
	 * Not "instanceof Element": the Elementor editor builds widgets in the parent
	 * window, so their nodes in the preview frame fail that check.
	 *
	 * @param {*} node Event target or related target.
	 * @return {Element|null} The element or null.
	 */
	function asElement( node ) {
		return node && 1 === node.nodeType ? node : null;
	}

	/**
	 * Parts of one dropdown, from any element inside it.
	 *
	 * @param {Element} element Element inside the switcher.
	 * @return {Object|null} nav, toggle, link and list, or null without a list to open.
	 */
	function getParts( element ) {
		var nav = element.closest( WIDGET + ' .cpel-switcher__nav' );

		if ( ! nav ) {
			return null;
		}

		var toggle = nav.querySelector( TOGGLE );
		var link = toggle ? toggle.querySelector( 'a' ) : null;
		var list = nav.querySelector( LIST );

		if ( ! toggle || ! link || ! list ) {
			return null;
		}

		return { nav: nav, toggle: toggle, link: link, list: list };
	}

	function isOpen( parts ) {
		return parts.toggle.classList.contains( OPEN );
	}

	function setOpen( parts, open ) {
		parts.toggle.classList.toggle( OPEN, open );
		parts.link.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}

	/**
	 * The drop direction the author chose, remembered once so auto-flip can
	 * return to it when there is room.
	 *
	 * @param {Element} widget Widget wrapper element.
	 * @return {string} "up" or "down".
	 */
	function dropPref( widget ) {
		if ( ! widget.dataset.cpelDropPref ) {
			widget.dataset.cpelDropPref = widget.classList.contains( DROP_UP ) ? 'up' : 'down';
		}

		return widget.dataset.cpelDropPref;
	}

	/**
	 * Pick up or down for this open so the list stays on screen. The author's
	 * direction is kept when it fits; otherwise the dropdown flips to the side
	 * with room, leaving space for a fixed admin bar. Measured before opening,
	 * so there is no flip after the list is already showing.
	 *
	 * @param {Object} parts Dropdown parts from getParts().
	 */
	function placeDropdown( parts ) {
		var widget = parts.nav.closest( WIDGET );

		if ( ! widget ) {
			return;
		}

		var pref = dropPref( widget );
		var toggleRect = parts.toggle.getBoundingClientRect();
		// scrollHeight is the full list height even while it is collapsed.
		var needed = parts.list.scrollHeight;

		var bar = document.getElementById( 'wpadminbar' );
		var safeTop = bar ? bar.getBoundingClientRect().height : 0;

		var spaceAbove = toggleRect.top - safeTop;
		var spaceBelow = window.innerHeight - toggleRect.bottom;

		var upFits = spaceAbove >= needed;
		var downFits = spaceBelow >= needed;
		var useUp;

		if ( upFits && downFits ) {
			useUp = 'up' === pref;
		} else if ( upFits ) {
			useUp = true;
		} else if ( downFits ) {
			useUp = false;
		} else {
			useUp = spaceAbove >= spaceBelow;
		}

		widget.classList.toggle( DROP_UP, useUp );
	}

	/**
	 * Close every open dropdown except the one given.
	 *
	 * @param {Element|null} keepNav Nav element to leave open.
	 */
	function closeOthers( keepNav ) {
		document.querySelectorAll( WIDGET + ' ' + TOGGLE + '.' + OPEN ).forEach( function ( toggle ) {
			var parts = getParts( toggle );

			if ( parts && parts.nav !== keepNav ) {
				setOpen( parts, false );
			}
		} );
	}

	/**
	 * Equal Width: set --cpel-switcher-width on the nav to the widest language.
	 *
	 * @param {Element} widget Widget wrapper element.
	 */
	function setWidth( widget ) {
		var nav = widget.querySelector( '.cpel-switcher__nav' );
		var list = nav ? nav.querySelector( LIST ) : null;

		if ( ! nav ) {
			return;
		}

		nav.style.removeProperty( '--cpel-switcher-width' );

		// Justify already stretches the switcher to the full width.
		if ( ! list || ! widget.classList.contains( 'cpel-switcher--equal-width-yes' ) || widget.classList.contains( 'cpel-switcher--align-justify' ) ) {
			return;
		}

		var navStyle = window.getComputedStyle( nav );
		var listStyle = window.getComputedStyle( list );
		var listBorder = parseFloat( navStyle.getPropertyValue( '--cpel-switcher-list-border' ) ) || 0;
		var prevMinWidth = list.style.minWidth;

		// Measure the languages at their own width, not stretched to the toggle.
		list.style.minWidth = '0';

		var itemsWidth = list.getBoundingClientRect().width -
			( parseFloat( listStyle.borderLeftWidth ) || 0 ) -
			( parseFloat( listStyle.borderRightWidth ) || 0 );

		list.style.minWidth = prevMinWidth;

		var width = Math.max( nav.getBoundingClientRect().width, itemsWidth + 2 * listBorder );

		if ( width > 0 ) {
			nav.style.setProperty( '--cpel-switcher-width', Math.ceil( width ) + 'px' );
		}
	}

	/**
	 * Set ARIA attributes and width of one widget. Safe to run more than once.
	 *
	 * @param {Element} widget Widget wrapper element.
	 */
	function initWidget( widget ) {
		var toggle = widget.querySelector( TOGGLE );
		var parts = toggle ? getParts( toggle ) : null;

		if ( parts ) {
			parts.link.setAttribute( 'role', 'button' );
			parts.link.setAttribute( 'aria-controls', parts.list.id );
			parts.link.setAttribute( 'aria-expanded', isOpen( parts ) ? 'true' : 'false' );
		}

		setWidth( widget );
	}

	function initAll() {
		document.querySelectorAll( WIDGET ).forEach( initWidget );
	}

	function setAllWidths() {
		document.querySelectorAll( WIDGET ).forEach( setWidth );
	}

	// Click or tap: toggle the dropdown, close the others.
	document.addEventListener( 'click', function ( event ) {
		var target = asElement( event.target );
		var toggle = target ? target.closest( WIDGET + ' ' + TOGGLE ) : null;
		var parts = toggle ? getParts( toggle ) : null;

		if ( parts ) {
			// The toggle link is the current language: open or close instead of reloading the page.
			event.preventDefault();
			var willOpen = ! isOpen( parts );

			if ( willOpen ) {
				placeDropdown( parts );
			}

			setOpen( parts, willOpen );
			closeOthers( parts.nav );
			return;
		}

		closeOthers( target ? target.closest( WIDGET + ' .cpel-switcher__nav' ) : null );
	} );

	// Keyboard: Space opens like Enter (role="button"), Escape closes and focuses the toggle.
	document.addEventListener( 'keydown', function ( event ) {
		var target = asElement( event.target );
		var parts = target ? getParts( target ) : null;

		if ( ! parts ) {
			return;
		}

		if ( ( ' ' === event.key || 'Spacebar' === event.key ) && target === parts.link ) {
			event.preventDefault();
			var willOpen = ! isOpen( parts );

			if ( willOpen ) {
				placeDropdown( parts );
			}

			setOpen( parts, willOpen );
			closeOthers( parts.nav );
		} else if ( ( 'Escape' === event.key || 'Esc' === event.key ) && isOpen( parts ) ) {
			setOpen( parts, false );
			parts.link.focus();
		}
	} );

	// Focus moved to an element outside the switcher: close it.
	document.addEventListener( 'focusout', function ( event ) {
		var target = asElement( event.target );
		var parts = target ? getParts( target ) : null;
		var next = event.relatedTarget;

		if ( parts && isOpen( parts ) && asElement( next ) && ! parts.nav.contains( next ) ) {
			setOpen( parts, false );
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}

	// Widths change when fonts load and on resize (responsive styles).
	window.addEventListener( 'load', setAllWidths );

	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( setAllWidths );
	}

	// Re-check the drop direction of any open dropdown (available space changed).
	function placeOpen() {
		document.querySelectorAll( WIDGET + ' ' + TOGGLE + '.' + OPEN ).forEach( function ( toggle ) {
			var parts = getParts( toggle );

			if ( parts ) {
				placeDropdown( parts );
			}
		} );
	}

	var resizeTimer;
	window.addEventListener( 'resize', function () {
		window.clearTimeout( resizeTimer );
		resizeTimer = window.setTimeout( function () {
			setAllWidths();
			placeOpen();
		}, 150 );
	} );

	// Elementor front end and editor preview: run again when a widget is (re)rendered.
	function addElementorHook() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/polylang-language-switcher.default', function ( $scope ) {
			if ( $scope && $scope[ 0 ] && $scope[ 0 ].matches( WIDGET ) ) {
				initWidget( $scope[ 0 ] );
			}
		} );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		addElementorHook();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', addElementorHook );
	}
}() );
