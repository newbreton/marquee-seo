( function () {
	'use strict';
	const button = document.getElementById( 'mrqseo-sitemap-check' );
	if ( ! button ) {
		return;
	}
	const report = document.getElementById( 'mrqseo-sitemap-report' );
	button.addEventListener( 'click', async function () {
		button.disabled = true;
		report.textContent = button.dataset.busy;
		let token = '';
		try {
			do {
				const response = await fetch( window.ajaxurl, {
					method: 'POST',
					body: new URLSearchParams( {
						action: 'mrqseo_sitemap_health',
						_ajax_nonce: button.dataset.nonce,
						token
					} )
				} );
				const result = await response.json();
				if ( ! result.success ) {
					report.textContent = typeof result.data === 'string' ? result.data : button.dataset.error;
					return;
				}
				report.textContent = result.data.message;
				token = result.data.token;
			} while ( token );
		} catch {
			report.textContent = button.dataset.error;
		} finally {
			button.disabled = false;
		}
	} );
}() );
