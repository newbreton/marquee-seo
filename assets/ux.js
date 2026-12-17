( function () {
	'use strict';

	const mounted = new WeakSet();

	let active;
	function close() {
		if ( active ) {
			active.setAttribute( 'aria-expanded', 'false' );
			document.getElementById( active.getAttribute( 'aria-controls' ) ).hidden = true;
			active = null;
		}
	}
	function open( button ) {
		close();
		active = button;
		button.setAttribute( 'aria-expanded', 'true' );
		document.getElementById( button.getAttribute( 'aria-controls' ) ).hidden = false;
	}

	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && active ) {
			event.preventDefault();
			active.focus();
			close();
		}
	} );
	document.addEventListener( 'click', ( event ) => {
		if ( active && ! active.parentElement.contains( event.target ) ) {
			close();
		}
	} );

	function mount( root ) {
		root.querySelectorAll( '.mrqseo-definition' ).forEach( ( wrapper ) => {
			if ( mounted.has( wrapper ) ) {
				return;
			}
			mounted.add( wrapper );
			const button = wrapper.querySelector( 'button' );
			button.addEventListener( 'click', () => {
				if ( active === button ) {
					close();
				} else {
					open( button );
				}
			} );
			button.addEventListener( 'blur', () => {
				if ( active === button ) {
					close();
				}
			} );
		} );
		root.querySelectorAll( '.mrqseo-field' ).forEach( ( field ) => {
			if ( mounted.has( field ) ) {
				return;
			}
			mounted.add( field );
			const input = field.querySelector( 'input:not([type=hidden]), select, textarea, [data-social-image-id]' );
			const reset = field.querySelector( '[data-mrqseo-reset]' );
			if ( ! reset || ! input ) {
				return;
			}
			const badge = field.querySelector( '.mrqseo-badge' );
			const value = field.dataset.recommended;
			const checkbox = input.type === 'checkbox';
			function update() {
				badge.hidden = checkbox ? input.checked !== ( value === '1' ) : input.value !== value;
			}
			reset.addEventListener( 'click', () => {
				if ( checkbox ) {
					input.checked = value === '1';
				} else {
					input.value = value;
					if ( input.type === 'hidden' ) {
						input.dataset.imageUrl = '';
					}
				}
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				if ( input.type === 'hidden' ) {
					( field.querySelector( '[data-social-choose]' ) || reset ).focus();
				} else {
					input.focus();
				}
			} );
			input.addEventListener( 'input', update );
			input.addEventListener( 'change', update );
			update();
		} );
	}
	document.querySelectorAll( '.mrqseo-ux' ).forEach( mount );
	new MutationObserver( ( records ) => {
		records.forEach( ( record ) => record.addedNodes.forEach( ( node ) => {
			if ( node.nodeType === 1 ) {
				if ( node.matches( '.mrqseo-ux' ) ) {
					mount( node );
				}
				node.querySelectorAll( '.mrqseo-ux' ).forEach( mount );
			}
		} ) );
	} ).observe( document.body, { childList: true, subtree: true } );
}() );
