( function () {
	'use strict';
	const table = document.getElementById( 'mrqseo-images' );
	if ( ! table ) {
		return;
	}
	table.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest( 'button' );
		if ( ! button ) {
			return;
		}
		const row = button.closest( 'tr' );
		const input = row.querySelector( 'input' );
		if ( button.hasAttribute( 'data-suggestion' ) ) {
			input.value = button.dataset.suggestion;
			input.focus();
			return;
		}
		const status = row.querySelector( '[role="status"]' );
		const controls = row.querySelectorAll( 'input,button:not(:disabled)' );
		controls.forEach( ( control ) => { control.disabled = true; } );
		try {
			const response = await fetch( window.ajaxurl, {
				method: 'POST',
				body: new URLSearchParams( {
					action: 'mrqseo_image_alt',
					_ajax_nonce: table.dataset.nonce,
					id: row.dataset.id,
					version: row.dataset.version,
					alt: input.value
				} )
			} );
			const result = await response.json();
			if ( ! result.success ) {
				throw new Error();
			}
			input.value = result.data.alt;
			row.dataset.version = result.data.version;
			status.textContent = table.dataset.saved + ' - ' + result.data.status;
		} catch {
			status.textContent = table.dataset.error;
		} finally {
			controls.forEach( ( control ) => { control.disabled = false; } );
		}
	} );
}() );
