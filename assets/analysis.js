( function () {
	'use strict';
	const panel = document.querySelector( '.mrqseo-report' );
	if ( ! panel ) {
		return;
	}
	const output = panel.querySelector( '[data-results]' );
	const status = panel.querySelector( '[role="status"]' );
	let timer;
	let attempts = 0;
	let busy = false;

	function poll() {
		if ( output.querySelector( '[data-pending]' ) && attempts < 10 ) {
			timer = window.setTimeout( () => {
				++attempts;
				request( 'status' );
			}, 5000 );
		}
	}

	async function request( command, check = '' ) {
		if ( busy ) {
			return;
		}
		window.clearTimeout( timer );
		busy = true;
		status.textContent = '';
		panel.setAttribute( 'aria-busy', 'true' );
		const expanded = Array.from( output.querySelectorAll( 'details[open]' ), ( item ) => item.dataset.group );
		try {
			const response = await fetch( window.ajaxurl, {
				method: 'POST',
				body: new URLSearchParams( {
					action: 'mrqseo_analysis',
					_ajax_nonce: panel.dataset.nonce,
					post_id: panel.dataset.post,
					command,
					check
				} )
			} );
			const result = await response.json();
			if ( ! result.success || typeof result.data !== 'string' ) {
				throw new Error();
			}
			// The authenticated endpoint returns the same escaped PHP view as the metabox.
			output.innerHTML = result.data;
			output.querySelectorAll( 'details' ).forEach( ( item ) => {
				item.open = expanded.includes( item.dataset.group );
			} );
			poll();
		} catch {
			status.textContent = panel.dataset.failure;
		} finally {
			panel.removeAttribute( 'aria-busy' );
			busy = false;
		}
	}

	panel.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( 'button[data-command]' );
		if ( button ) {
			attempts = 0;
			request( button.dataset.command, button.dataset.check );
		}
	} );
	// A block-editor save can finish without reloading the PHP metabox.
	if ( window.wp && window.wp.data && window.wp.data.subscribe ) {
		let saving = false;
		window.wp.data.subscribe( () => {
			const editor = window.wp.data.select( 'core/editor' );
			if ( ! editor || ! editor.isSavingPost ) {
				return;
			}
			const active = editor.isSavingPost() && ! editor.isAutosavingPost();
			const finished = saving && ! active;
			saving = active;
			if ( finished && editor.didPostSaveRequestSucceed() ) {
				attempts = 0;
				window.clearTimeout( timer );
				timer = window.setTimeout( () => request( 'status' ), 1000 );
			}
		} );
	}
	poll();
}() );
