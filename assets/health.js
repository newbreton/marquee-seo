( function () {
	'use strict';
	const root = document.querySelector( '.mrqseo-health' );
	if ( ! root ) {
		return;
	}
	const wizard = root.querySelector( '[data-health-wizard]' );
	const format = wizard?.querySelector( 'select[name="answers[format]"]' );
	const preview = wizard?.querySelector( '[data-example]' );
	if ( format && preview ) {
		const titles = JSON.parse( preview.dataset.example );
		format.addEventListener( 'change', () => {
			preview.textContent = titles[ format.value ] || '';
		} );
	}
	if ( wizard && ! wizard.querySelector( '[data-walk-results]' ) ) {
		return;
	}

	// Keep unsaved wizard and checklist edits intact while polling saved status.
	const pending = root.querySelector( '[data-health-pending]' );
	if ( ! pending ) {
		return;
	}
	let dirty = false;
	root.addEventListener( 'change', () => { dirty = true; } );
	let attempts = 0;
	async function poll() {
		try {
			const response = await fetch( window.ajaxurl, {
				method: 'POST',
				body: new URLSearchParams( {
					action: 'mrqseo_health_status',
					_ajax_nonce: root.dataset.healthNonce
				} )
			} );
			const result = await response.json();
			if ( ! result.success ) {
				return;
			}
			if ( ! result.data.pending ) {
				pending.hidden = true;
				if ( ! dirty ) {
					window.location.reload();
				}
			} else if ( ++attempts < 12 ) {
				window.setTimeout( poll, 5000 );
			}
		} catch {
			// Manual refresh remains available when AJAX cannot reach the dashboard.
		}
	}
	window.setTimeout( poll, 4000 );
}() );
