( function () {
	'use strict';

	const preset = document.getElementById( 'mrqseo-access-preset' );
	const roles = document.querySelector( '[data-access-roles]' );
	if ( ! preset || ! roles ) {
		return;
	}
	const sync = () => {
		roles.hidden = 'custom' !== preset.value;
	};
	preset.addEventListener( 'change', sync );
	sync();
}() );
