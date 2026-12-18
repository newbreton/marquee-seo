( function () {
	'use strict';
	async function refresh() {
		const panel = document.getElementById( 'mrqseo-migration-progress' );
		if ( ! panel || panel.dataset.active !== '1' ) {
			return;
		}
		try {
			if ( ! document.hidden ) {
				const response = await fetch( window.ajaxurl, {
					method: 'POST',
					body: new URLSearchParams( { action: 'mrqseo_migration_progress', _ajax_nonce: panel.dataset.nonce } )
				} );
				if ( response.status >= 500 ) {
					throw new Error();
				}
				if ( ! response.ok ) {
					return;
				}
				const result = await response.json();
				const next = new DOMParser().parseFromString( result.data, 'text/html' ).getElementById( panel.id );
				if ( ! next ) {
					return;
				}
				if ( next.dataset.active !== '1' || !! next.querySelector( '[value=resume]' ) !== !! panel.querySelector( '[value=resume]' ) ) {
					window.location.reload();
					return;
				}
				const status = panel.querySelector( '[role=status]' );
				const updated = next.querySelector( '[role=status]' );
				if ( status && updated ) {
					status.textContent = updated.textContent;
				}
				const bar = panel.querySelector( 'progress' );
				const nextBar = next.querySelector( 'progress' );
				if ( bar && nextBar ) {
					bar.value = nextBar.value;
					bar.max = nextBar.max;
				}
			}
		} catch {
			// Retry transient connection errors on the next poll.
		}
		window.setTimeout( refresh, 3000 );
	}
	if ( document.getElementById( 'mrqseo-migration-progress' ) ) {
		window.setTimeout( refresh, 3000 );
	}
}() );
