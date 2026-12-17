( function () {
	'use strict';
	const root = document.querySelector( '.mrqseo-health' );
	if ( ! root ) {
		return;
	}
	const wizard = root.querySelector( '[data-health-wizard]' );
	if ( wizard ) {
		const steps = Array.from( wizard.querySelectorAll( 'fieldset' ) );
		const previous = wizard.querySelector( '[data-previous]' );
		const next = wizard.querySelector( '[data-next]' );
		const finish = wizard.querySelector( '[data-finish]' );
		let step = 0;
		function show( index ) {
			step = index;
			steps.forEach( ( field, position ) => { field.hidden = position !== index; } );
			previous.hidden = index === 0;
			next.hidden = index === steps.length - 1;
			finish.hidden = ! next.hidden;
			if ( index > 0 ) {
				const legend = steps[ index ].querySelector( 'legend' );
				legend.tabIndex = -1;
				legend.focus();
			}
		}
		previous.addEventListener( 'click', () => show( step - 1 ) );
		next.addEventListener( 'click', () => {
			if ( finish.form.reportValidity() ) {
				show( step + 1 );
			}
		} );
		finish.form.addEventListener( 'submit', ( event ) => {
			if ( ! next.hidden ) {
				event.preventDefault();
				next.click();
			}
		} );
		show( 0 );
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
			if ( wizard ) {
				wizard.querySelector( '[data-health-sitemap]' ).textContent = result.data.sitemap;
			}
			if ( ! result.data.pending ) {
				pending.hidden = true;
				if ( ! wizard && ! dirty ) {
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
