( function () {
	'use strict';

	function done( button ) {
		var label = button.getAttribute( 'data-label' ) || button.textContent;
		button.textContent = button.getAttribute( 'data-copied' ) || label;

		window.setTimeout( function () {
			button.textContent = label;
		}, 2000 );
	}

	function fallback( button, url ) {
		try {
			var area = document.createElement( 'textarea' );
			area.value = url;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			var ok = document.execCommand && document.execCommand( 'copy' );

			if ( ok ) {
				done( button );
			}
		} catch ( error ) {
			return;
		} finally {
			if ( area && area.parentNode ) {
				area.parentNode.removeChild( area );
			}
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		var button = target && target.closest ? target.closest( '[data-mrqseo-copy]' ) : null;

		if ( ! button ) {
			return;
		}

		event.preventDefault();

		var url = button.getAttribute( 'data-url' ) || '';

		if ( ! url ) {
			return;
		}

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( url ).then( function () {
				done( button );
			}, function () {
				fallback( button, url );
			} );
		} else {
			fallback( button, url );
		}
	} );
}() );
