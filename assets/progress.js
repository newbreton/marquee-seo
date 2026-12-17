( function () {
	'use strict';
	async function refresh() {
		const panel = document.getElementById( 'mrqseo-progress' );
		if ( ! panel || panel.dataset.active !== '1' ) {
			return;
		}
		try {
			if ( ! document.hidden ) {
				const response = await fetch( window.ajaxurl, {
					method: 'POST',
					body: new URLSearchParams( { action: 'mrqseo_progress', _ajax_nonce: panel.dataset.nonce } )
				} );
				if ( ! response.ok ) {
					return;
				}
				const result = await response.json();
				const next = new DOMParser().parseFromString( result.data, 'text/html' ).getElementById( panel.id );
				if ( ! next ) {
					return;
				}
				const status = panel.querySelector( '[role=status]' );
				const updated = next.querySelector( '[role=status]' );
				if ( status && updated && status.textContent !== updated.textContent ) {
					status.textContent = updated.textContent;
				}
				if ( ! panel.contains( document.activeElement ) && ( next.dataset.active !== '1' || panel.querySelectorAll( 'button' ).length !== next.querySelectorAll( 'button' ).length ) ) {
					panel.replaceWith( next );
				}
			}
		} catch {
			// Retry transient connection errors on the next poll.
		}
		window.setTimeout( refresh, 10000 );
	}
	window.setTimeout( refresh, 10000 );
}() );
