/**
 * Promotion-only Translate and Re-Translate entry points.
 * No translation, installation or content-changing requests are made here.
 */
( function () {
	'use strict';

	const data = window.cpelAutoPolyPromotion;
	if ( ! data || window.cpelAutoPolyPromotionStarted ) {
		return;
	}
	window.cpelAutoPolyPromotionStarted = true;
	const context = data.context;
	const labels = data.labels;
	const triggerClass = 'cpel-autopoly-promo-trigger';
	const nativeSelector = [
		'#atfp-meta-box',
		'#atfp-translate-button',
		'#atfp-classic-editor-translate-button',
		'#atfp-elementor-translate-button',
		'.atfp-bulk-translate-btn',
		'.atfpp-bulk-translate-btn',
		'.atfp-bulk-translate-row-btn',
		'.atfpp-bulk-translate-row-btn',
	].join( ', ' );
	let dialog;
	let previousFocus;
	let scheduled = false;
	let lastState = '';
	let elementorRegistered = false;
	let autoOpened = false;

	/** Create DOM using text nodes, including untrusted object names. */
	function createNode( tag, className, text ) {
		const node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	/** Only detect other translation controls within the relevant surface. */
	function hasExistingControl( root ) {
		if ( ! root ) {
			return false;
		}
		if ( root.querySelector( nativeSelector ) ) {
			return true;
		}
		return Array.from( root.querySelectorAll( 'button, a, input[type="button"]' ) ).some( ( node ) => {
			if ( node.closest( '.cpel-autopoly-dialog, .cpel-autopoly-editor-content, #cpel-autopoly-promotion' ) || node.classList.contains( triggerClass ) ) {
				return false;
			}
			return /^(?:AI |Bulk |Re-)?Translate(?: Page)?$/i.test( ( node.value || node.textContent ).trim() );
		} );
	}

	/** Static decorative SVG icons (stroke style), built without innerHTML. */
	const icons = {
		logo: [ 'm5 8 6 6', 'm4 14 6-6 2-3', 'M2 5h12', 'M7 2h1', 'm22 22-5-10-5 10', 'M14 18h6' ],
		sparkles: [ 'M9.94 15.5a2 2 0 0 0-1.44-1.44l-6.13-1.58a.5.5 0 0 1 0-.96L8.5 9.94A2 2 0 0 0 9.94 8.5l1.58-6.13a.5.5 0 0 1 .96 0l1.58 6.13a2 2 0 0 0 1.44 1.44l6.13 1.58a.5.5 0 0 1 0 .96l-6.13 1.58a2 2 0 0 0-1.44 1.44l-1.58 6.13a.5.5 0 0 1-.96 0z', 'M20 3v4', 'M22 5h-4' ],
		blocks: [ 'M3 3h7v7H3z', 'M14 3h7v7h-7z', 'M3 14h7v7H3z', 'M14 17.5h7', 'M17.5 14v7' ],
		arrow: [ 'M5 12h14', 'm12 5 7 7-7 7' ],
	};

	/** Create one of the icons above as an SVG element. */
	function createIcon( name, className ) {
		const svgNamespace = 'http://www.w3.org/2000/svg';
		const svg = document.createElementNS( svgNamespace, 'svg' );
		svg.setAttribute( 'class', className );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		icons[ name ].forEach( ( pathData ) => {
			const path = document.createElementNS( svgNamespace, 'path' );
			path.setAttribute( 'd', pathData );
			svg.append( path );
		} );
		return svg;
	}

	/** Build the shared modal once: header, benefits list and action links. */
	function createDialog() {
		dialog = createNode( 'dialog', 'cpel-autopoly-dialog' );
		dialog.id = 'cpel-autopoly-dialog';
		dialog.setAttribute( 'aria-labelledby', 'cpel-autopoly-dialog-title' );
		dialog.setAttribute( 'aria-describedby', 'cpel-autopoly-dialog-benefits' );
		const header = createNode( 'div', 'cpel-autopoly-dialog-header' );
		const brand = createNode( 'div', 'cpel-autopoly-brand' );
		const logo = createNode( 'span', 'cpel-autopoly-logo' );
		logo.append( createIcon( 'logo', 'cpel-autopoly-svg' ) );
		brand.append( logo, createNode( 'strong', 'cpel-autopoly-brand-name', 'AutoPoly' ), createNode( 'span', 'cpel-autopoly-badge', labels.pro ) );
		const close = createNode( 'button', 'cpel-autopoly-close', '\u00d7' );
		close.type = 'button';
		close.setAttribute( 'aria-label', labels.close );
		close.addEventListener( 'click', () => dialog.close() );
		header.append( brand, close );
		const body = createNode( 'div', 'cpel-autopoly-dialog-body' );
		const heading = createNode( 'h2' );
		heading.id = 'cpel-autopoly-dialog-title';
		const name = createNode( 'p', 'cpel-autopoly-object' );
		const list = createNode( 'ul', 'cpel-autopoly-benefits' );
		list.id = 'cpel-autopoly-dialog-benefits';
		body.append( heading, name, list );
		const actions = createNode( 'div', 'cpel-autopoly-dialog-actions' );
		// When AutoPoly Pro is already installed, the primary CTA opens the WordPress Plugins
		// screen (scrolled to its row) instead of the external product page. It never activates
		// a plugin itself. Otherwise it keeps the external "Get AutoPoly Pro" link.
		const primaryText = data.proInstalled ? labels.activatePro : labels.getPro;
		const primaryUrl = data.proInstalled ? data.pluginsUrl : data.productUrl;
		[ [ primaryText, primaryUrl, 'cpel-autopoly-primary' ], [ labels.learnMore, data.docsUrl, 'cpel-autopoly-secondary' ] ].forEach( ( [ text, url, className ] ) => {
			const link = createNode( 'a', className, text );
			link.href = url;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			if ( 'cpel-autopoly-primary' === className ) {
				link.append( createIcon( 'arrow', 'cpel-autopoly-svg' ) );
			}
			actions.append( link );
		} );
		dialog.append( header, body, actions );
		dialog.addEventListener( 'close', () => {
			if ( previousFocus && previousFocus.isConnected ) {
				previousFocus.focus();
			}
		} );
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' ) {
				event.stopPropagation();
			}
		} );
		dialog.addEventListener( 'click', ( event ) => {
			if ( event.target === dialog ) {
				const bounds = dialog.getBoundingClientRect();
				if ( event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom ) {
					dialog.close();
				}
			}
		} );
		document.body.append( dialog );
	}

	/** One shared native modal provides focus containment and Escape support. */
	function openDialog( retranslate, objectTitle, trigger ) {
		if ( ! dialog ) {
			createDialog();
		}
		previousFocus = trigger || document.activeElement;
		dialog.querySelector( 'h2' ).textContent = retranslate ? labels.retitle : labels.title;
		dialog.querySelector( '.cpel-autopoly-object' ).textContent = objectTitle || '';
		const list = dialog.querySelector( 'ul' );
		list.replaceChildren();
		( retranslate ? labels.rebenefits : labels.benefits ).forEach( ( text, index ) => {
			const item = createNode( 'li' );
			const badge = createNode( 'span', 'cpel-autopoly-benefit-icon' );
			badge.append( createIcon( index % 2 ? 'blocks' : 'sparkles', 'cpel-autopoly-svg' ) );
			item.append( badge, createNode( 'span', '', text ) );
			list.append( item );
		} );
		if ( ! dialog.open ) {
			dialog.showModal();
		}
		dialog.querySelector( '.cpel-autopoly-close' ).focus();
	}

	/** Read live Polylang language selection without changing it. */
	function getEditorState() {
		const languageControl = document.querySelector( '[name="post_lang_choice"], select.post_lang_choice' );
		const currentId = context.elementor && window.elementor && window.elementor.config && window.elementor.config.document
			? Number( window.elementor.config.document.id ) : context.postId;
		const language = languageControl ? languageControl.value : context.language;
		return {
			visible: !! language && language !== context.defaultLang && ( ! currentId || currentId === context.postId ) && ! hasExistingControl( document.body ),
			retranslate: !! context.retranslate,
		};
	}

	/** A shared React subscription keeps editor controls in sync. */
	function useEditorState() {
		const [ state, setState ] = wp.element.useState( getEditorState );
		wp.element.useEffect( () => {
			const update = ( event ) => setState( event.detail );
			window.addEventListener( 'cpel-autopoly-editor-state', update );
			return () => window.removeEventListener( 'cpel-autopoly-editor-state', update );
		}, [] );
		return state;
	}

	/** Native Gutenberg document settings panel. */
	function BlockEditorPanel() {
		const state = useEditorState();
		const createElement = wp.element.createElement;
		const Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || wp.editPost.PluginDocumentSettingPanel;
		return state.visible ? createElement( Panel, { name: 'cpel-autopoly-promotion', title: labels.panel, className: 'cpel-autopoly-editor-content' },
			createElement( 'button', { type: 'button', className: 'button button-primary ' + triggerClass, 'aria-haspopup': 'dialog', 'data-retranslate': state.retranslate ? '1' : '0' }, state.retranslate ? labels.repage : labels.page ),
			createElement( 'p', null, labels.editor )
		) : null;
	}

	/** Supported Elementor app-bar injection, with the classic toolbar fallback. */
	function ElementorButton() {
		const state = useEditorState();
		return state.visible ? wp.element.createElement( 'button', {
			type: 'button', className: triggerClass + ' cpel-autopoly-elementor-button', 'aria-haspopup': 'dialog',
			'data-retranslate': state.retranslate ? '1' : '0',
		}, state.retranslate ? labels.retranslate : labels.translate ) : null;
	}

	/** Add the button to the Elementor top bar once its API is ready. */
	function registerElementorButton() {
		if ( ! context.elementor || elementorRegistered ) {
			return;
		}
		const appBar = window.elementorV2 && window.elementorV2.editorAppBar;
		// Right-side area (before the utilities icons) with the device switcher as fallback.
		const inject = appBar && ( appBar.injectIntoPrimaryAction || appBar.injectIntoResponsive );
		if ( inject ) {
			inject( { id: 'cpel-autopoly-promotion', component: ElementorButton, options: { priority: 5 } } );
			elementorRegistered = true;
			const fallback = document.querySelector( '.cpel-autopoly-legacy-button' );
			if ( fallback ) {
				fallback.remove();
			}
		}
	}

	/** Post editors: button visibility, one-time auto open and the classic Elementor button. */
	function syncEditorControls() {
		registerElementorButton();
		const state = getEditorState();
		const signature = JSON.stringify( state );
		if ( signature !== lastState ) {
			lastState = signature;
			window.dispatchEvent( new CustomEvent( 'cpel-autopoly-editor-state', { detail: state } ) );
		}
		// New translation screen only (set server-side, like AutoPoly): open once after the editor has loaded.
		if ( context.autoOpen && ! autoOpened && state.visible && ! state.retranslate && 'complete' === document.readyState ) {
			autoOpened = true;
			openDialog( false, '', null );
		}
		const box = document.getElementById( 'cpel-autopoly-promotion' );
		if ( box ) {
			box.classList.toggle( 'cpel-autopoly-editor-hidden', ! state.visible );
		}
		if ( context.elementor && ! elementorRegistered ) {
			const header = document.querySelector( '#elementor-panel-header' );
			let button = document.querySelector( '.cpel-autopoly-legacy-button' );
			if ( header && ! button ) {
				button = createNode( 'button', triggerClass + ' cpel-autopoly-elementor-button cpel-autopoly-legacy-button', context.retranslate ? labels.retranslate : labels.translate );
				button.type = 'button';
				button.dataset.retranslate = context.retranslate ? '1' : '0';
				button.setAttribute( 'aria-haspopup', 'dialog' );
				header.append( button );
			}
			if ( button ) {
				button.hidden = ! state.visible;
			}
		}
	}

	/** Post and term lists: the button in the top toolbar. */
	function syncListToolbar() {
		const toolbar = document.querySelector( '.tablenav.top' );
		if ( toolbar ) {
			const existing = hasExistingControl( toolbar );
			let button = toolbar.querySelector( '.cpel-autopoly-list-button' );
			if ( context.screen === 'edit-tags' && ! button && ! existing ) {
				button = createNode( 'button', 'button button-primary ' + triggerClass + ' cpel-autopoly-list-button', labels.ai );
				button.type = 'button';
				button.setAttribute( 'aria-haspopup', 'dialog' );
				toolbar.append( button );
			}
			if ( button ) {
				let buttonIcon = button.querySelector( '.dashicons' );
				if ( ! buttonIcon ) {
					buttonIcon = createNode( 'span', 'dashicons dashicons-translation' );
					buttonIcon.setAttribute( 'aria-hidden', 'true' );
					button.prepend( buttonIcon );
				}
				let labelNode = button.querySelector( '.cpel-autopoly-button-label' );
				if ( ! labelNode ) {
					Array.from( button.childNodes ).filter( ( node ) => node.nodeType === Node.TEXT_NODE ).forEach( ( node ) => node.remove() );
					labelNode = createNode( 'span', 'cpel-autopoly-button-label', labels.ai );
					button.append( labelNode );
				}
				// Sit right after the filters (or bulk actions), before the pagination and the
				// clearing <br>, so it stays on the toolbar row and outside filters hidden on mobile.
				const anchor = toolbar.querySelector( ':scope > .actions:not(.bulkactions)' ) || toolbar.querySelector( ':scope > .bulkactions' );
				if ( anchor && button.previousElementSibling !== anchor ) {
					anchor.after( button );
				} else if ( ! anchor && button.parentElement !== toolbar ) {
					toolbar.prepend( button );
				}
				button.hidden = existing;
				const selected = Array.from( document.querySelectorAll( '#the-list input[name="post[]"]:checked, #the-list input[name="delete_tags[]"]:checked' ) );
				const retranslate = selected.length > 0 && selected.every( ( checkbox ) => {
					const action = checkbox.closest( 'tr' ).querySelector( '.cpel-autopoly-promo-trigger' );
					return action && action.dataset.retranslate === '1';
				} );
				button.dataset.retranslate = retranslate ? '1' : '0';
				const label = retranslate ? labels.retranslate : labels.ai;
				if ( labelNode.textContent !== label ) {
					labelNode.textContent = label;
				}
			}
		}
	}

	/** Post and term lists: hide our row link when another translate link exists. */
	function syncRowActions() {
		document.querySelectorAll( '.row-actions' ).forEach( ( row ) => {
			const own = row.querySelector( '.cpel_autopoly_promotion' );
			if ( own ) {
				own.hidden = hasExistingControl( row );
			}
		} );
	}

	/** Keep only our controls in sync; never remove another plugin's UI. */
	function syncControls() {
		scheduled = false;
		if ( context.screen === 'post' ) {
			syncEditorControls();
			return;
		}
		syncListToolbar();
		syncRowActions();
	}

	/** Run syncControls() once per frame, however many changes happen. */
	function scheduleControlsSync() {
		if ( ! scheduled ) {
			scheduled = true;
			window.requestAnimationFrame( syncControls );
		}
	}

	/** Attach the listeners and register the block editor panel. */
	function initPromotion() {
		document.addEventListener( 'click', ( event ) => {
			const trigger = event.target.closest( '.' + triggerClass );
			if ( trigger ) {
				event.preventDefault();
				openDialog( trigger.dataset.retranslate === '1', trigger.dataset.objectTitle, trigger );
			}
		} );
		document.addEventListener( 'change', scheduleControlsSync );
		if ( context.block && window.wp && wp.plugins && ( ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel ) ) ) {
			wp.plugins.registerPlugin( 'cpel-autopoly-promotion', { render: BlockEditorPanel, icon: 'translation' } );
			if ( wp.data ) {
				wp.data.subscribe( scheduleControlsSync );
			}
		}
		new MutationObserver( scheduleControlsSync ).observe( document.body, { childList: true, subtree: true } );
		if ( window.jQuery ) {
			jQuery( window ).on( 'elementor:init', scheduleControlsSync );
		}
		window.addEventListener( 'load', scheduleControlsSync, { once: true } );
		syncControls();
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initPromotion, { once: true } );
	} else {
		initPromotion();
	}
}() );
