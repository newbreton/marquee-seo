( function ( wp, labels ) {
	'use strict';

	const el = wp.element.createElement;
	const Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	wp.blocks.registerBlockType( 'flagship-seo/locations', {
		apiVersion: 3,
		title: labels.title,
		category: 'widgets',
		icon: 'location',
		supports: { html: false },
		edit: function () {
			return el( 'div', wp.blockEditor.useBlockProps(),
				el( Preview, {
					block: 'flagship-seo/locations',
					EmptyResponsePlaceholder: () => el( 'p', null, labels.empty ),
				} )
			);
		},
		save: () => null,
	} );
}( window.wp, window.mrqseoLocations ) );
