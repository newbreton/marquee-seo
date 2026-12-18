( function () {
	'use strict';

	const table = document.getElementById( 'mrqseo-workspace' );
	if ( table ) {
		table.addEventListener( 'click', async ( event ) => {
			const button = event.target.closest( '[data-mrqseo-save]' );
			if ( ! button ) {
				return;
			}
			const row = button.closest( 'tr' );
			const id = row ? row.dataset.id : '';
			const title = document.getElementById( 'mrqseo-workspace-title-' + id );
			const description = document.getElementById( 'mrqseo-workspace-description-' + id );
			const hidden = document.getElementById( 'mrqseo-workspace-hidden-' + id );
			const priority = document.getElementById( 'mrqseo-workspace-priority-' + id );
			const message = row ? row.querySelector( '.mrqseo-bulk-message' ) : null;
			const status = row ? row.querySelector( '.mrqseo-seo-status' ) : null;
			const controls = row ? row.querySelectorAll( 'input, textarea, button' ) : [];
			if ( ! id || ! title || ! description ) {
				return;
			}
			controls.forEach( ( control ) => {
				control.disabled = true;
			} );
			if ( message ) {
				message.textContent = '';
			}
			try {
				const response = await fetch( window.ajaxurl, {
					method: 'POST',
					credentials: 'same-origin',
					body: new URLSearchParams( {
						action: 'mrqseo_workspace_save',
						_ajax_nonce: table.dataset.nonce,
						id,
						title: title.value,
						description: description.value,
						noindex: hidden && hidden.checked ? '1' : '0',
						priority: priority && priority.checked ? '1' : '0'
					} )
				} );
				const result = await response.json();
				if ( response.ok === false || ! result.success ) {
					throw new Error();
				}
				title.value = result.data.title;
				description.value = result.data.description;
				if ( status ) {
					status.dataset.level = result.data.level;
					status.title = result.data.tooltip;
					const icon = status.querySelector( '.dashicons' );
					if ( icon ) {
						icon.className = 'dashicons dashicons-' + result.data.icon;
					}
					const label = status.querySelector( '.mrqseo-seo-label' );
					if ( label ) {
						label.textContent = result.data.label;
					}
					const tip = status.querySelector( '.mrqseo-seo-tip' );
					if ( tip ) {
						tip.textContent = ': ' + result.data.tooltip;
					}
				}
				if ( message ) {
					message.textContent = table.dataset.saved + ' ' + result.data.label;
				}
			} catch ( error ) {
				if ( message ) {
					message.textContent = table.dataset.error;
				}
			} finally {
				controls.forEach( ( control ) => {
					control.disabled = false;
				} );
			}
		} );
	}

	function bindQuickEdit() {
		if ( ! window.inlineEditPost || window.inlineEditPost.__mrqseoQuick ) {
			return;
		}
		const original = window.inlineEditPost.edit;
		window.inlineEditPost.edit = function ( id ) {
			const result = original.apply( this, arguments );
			const postId = typeof id === 'object' ? this.getId( id ) : id;
			const row = document.getElementById( 'post-' + postId );
			const editRow = document.getElementById( 'edit-' + postId );
			if ( row && editRow ) {
				const data = row.querySelector( '.mrqseo-quick-data' );
				const values = data ? data.dataset : {};
				const fields = {
					mrqseo_title: values.title || '',
					mrqseo_description: values.description || ''
				};
				Object.keys( fields ).forEach( ( name ) => {
					editRow.querySelectorAll( '[name="' + name + '"]' ).forEach( ( input ) => {
						if ( input.id && ! input.id.endsWith( '-' + postId ) ) {
							const oldId = input.id;
							const newId = oldId + '-' + postId;
							input.id = newId;
							editRow.querySelectorAll( 'label[for="' + oldId + '"]' ).forEach( ( label ) => {
								label.setAttribute( 'for', newId );
							} );
							const help = editRow.querySelector( '#' + oldId + '-help' );
							if ( help ) {
								help.id = newId + '-help';
								input.setAttribute( 'aria-describedby', newId + '-help' );
							}
						}
						input.value = fields[ name ];
					} );
				} );
			}
			return result;
		};
		window.inlineEditPost.__mrqseoQuick = true;
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', bindQuickEdit, { once: true } );
	} else {
		bindQuickEdit();
	}
}() );
