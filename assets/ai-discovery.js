( function () {
	'use strict';

	var data = window.mrqseoAi;

	if ( ! data || ! data.bots ) {
		return;
	}

	var preview = document.querySelector( '[data-mrqseo-robots-preview]' );

	if ( ! preview ) {
		return;
	}

	function preset() {
		var list = document.querySelectorAll( 'input[type="radio"][name="mrqseo_settings[ai-discovery][preset]"]' );

		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].checked ) {
				return list[ i ].value;
			}
		}

		return 'search';
	}

	function sync( value ) {
		data.bots.forEach( function ( bot ) {
			var input = document.getElementById( 'mrqseo-ai-bot-' + bot.id );

			if ( input && input.type === 'checkbox' ) {
				input.checked = !! ( data.presets[ value ] && data.presets[ value ][ bot.id ] );
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
		} );
	}

	function render() {
		var current = preset();
		var blocks = [];

		data.bots.forEach( function ( bot ) {
			var input = document.getElementById( 'mrqseo-ai-bot-' + bot.id );
			var allowed = input && input.type === 'checkbox' ? input.checked : !! ( data.presets[ current ] && data.presets[ current ][ bot.id ] );

			if ( ! allowed ) {
				blocks.push( 'User-agent: ' + bot.agent + '\nDisallow: /' );
			}
		} );

		var base = preview.dataset.base;
		preview.textContent = blocks.length && preview.dataset.enabled === '1'
			? base.trimEnd() + '\n\n' + data.comment + '\n' + blocks.join( '\n\n' ) + '\n'
			: base;
	}

	document.addEventListener( 'change', function ( event ) {
		var target = event.target;

		if ( ! target ) {
			return;
		}

		if ( target.type === 'radio' && target.name === 'mrqseo_settings[ai-discovery][preset]' ) {
			sync( target.value );
			render();
		} else if ( target.type === 'checkbox' && target.id.indexOf( 'mrqseo-ai-bot-' ) === 0 ) {
			render();
		}
	} );
}() );
