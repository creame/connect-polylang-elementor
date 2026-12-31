/**
 * Connect Polylang for Elementor - Plugins screen scroll helper.
 *
 * On the Plugins screen, scrolls to and briefly highlights the plugin row named
 * in the URL hash (its data-slug), so the promotion popup's "Activate AutoPoly
 * Pro" link can use a readable plugins.php#{slug} and land on that row. Reads
 * only the client-side hash; it never activates or changes a plugin.
 */
( function () {
	'use strict';

	function run() {
		var slug = decodeURIComponent( ( window.location.hash || '' ).slice( 1 ) );

		if ( ! slug ) {
			return;
		}

		var esc = window.CSS && CSS.escape ? CSS.escape( slug ) : slug.replace( /["\\]/g, '' );
		var row = document.querySelector( 'tr[data-slug="' + esc + '"]' );

		if ( ! row ) {
			return;
		}

		row.scrollIntoView( { behavior: 'smooth', block: 'center' } );

		var cells = row.children;
		var i;

		for ( i = 0; i < cells.length; i++ ) {
			cells[ i ].style.transition = 'background-color .4s';
			cells[ i ].style.backgroundColor = '#fcf3d6';
		}

		setTimeout( function () {
			for ( var j = 0; j < cells.length; j++ ) {
				cells[ j ].style.backgroundColor = '';
			}
		}, 2600 );
	}

	// Wait for a settled layout so the scroll is not cancelled mid-load.
	if ( 'complete' === document.readyState ) {
		run();
	} else {
		window.addEventListener( 'load', run );
	}
}() );
