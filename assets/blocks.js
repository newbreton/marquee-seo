( function () {
	'use strict';

	if ( ! window.wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var blockEditor = wp.blockEditor || {};
	var components = wp.components || {};
	var data = window.mrqseoBlocks || { help: {}, text: {} };

	function t( key ) {
		return ( data.text && data.text[ key ] ) || '';
	}

	function helpFor( slug ) {
		return ( data.help && data.help[ slug ] ) || '';
	}

	function Panel( slug ) {
		return el( components.PanelBody, { title: t( 'panel' ) }, el( 'p', null, helpFor( slug ) ) );
	}

	function Sidebar( slug ) {
		if ( ! blockEditor.InspectorControls ) {
			return null;
		}
		return el( blockEditor.InspectorControls, null, Panel( slug ) );
	}

	function useBlockProps( extra ) {
		if ( blockEditor.useBlockProps ) {
			return blockEditor.useBlockProps( extra || {} );
		}
		return ( extra && extra.className ) ? { className: extra.className } : {};
	}

	function replaceItem( list, index, value ) {
		var next = list.slice();
		next[ index ] = value;
		return next;
	}

	function withoutItem( list, index ) {
		return list.filter( function ( item, position ) {
			return position !== index;
		} );
	}

	function removeButton( label, list, index, setter ) {
		return el( components.Button, {
			'aria-label': t( label ).replace( '%d', String( index + 1 ) ),
			isDestructive: true,
			variant: 'link',
			onClick: function () {
				setter( withoutItem( list, index ) );
			}
		}, t( 'remove' ) );
	}

	function listAdd( label, list, item, setter ) {
		return el( components.Button, {
			variant: 'secondary',
			onClick: function () {
				setter( list.concat( [ item ] ) );
			}
		}, label );
	}

	wp.blocks.registerBlockType( 'flagship-seo/quick-answer', {
		edit: function ( props ) {
			return el( Fragment, null,
				Sidebar( 'quick-answer' ),
				el( 'aside', useBlockProps( { className: 'mrqseo-quick-answer' } ),
					blockEditor.RichText ? el( blockEditor.RichText, {
						tagName: 'p',
						value: props.attributes.answer || '',
						onChange: function ( value ) {
							props.setAttributes( { answer: value } );
						},
						placeholder: t( 'answerPlaceholder' ),
						allowedFormats: []
					} ) : null
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/key-facts', {
		edit: function ( props ) {
			var facts = props.attributes.facts || [];
			var rows = facts.map( function ( fact, index ) {
				return el( 'div', { className: 'mrqseo-editor-row', key: index },
					el( components.TextControl, {
						label: t( 'fact' ),
						value: fact,
						onChange: function ( value ) {
							props.setAttributes( { facts: replaceItem( facts, index, value ) } );
						}
					} ),
					removeButton( 'removeFact', facts, index, function ( next ) {
						props.setAttributes( { facts: next } );
					} )
				);
			} );
			return el( Fragment, null,
				Sidebar( 'key-facts' ),
				el( 'div', useBlockProps( { className: 'mrqseo-key-facts' } ), rows,
					listAdd( t( 'addFact' ), facts, '', function ( next ) {
						props.setAttributes( { facts: next } );
					} )
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/questions-answers', {
		edit: function ( props ) {
			var items = props.attributes.items || [];
			var rows = items.map( function ( item, index ) {
				var value = item || {};
				var withKey = function ( key ) {
					return function ( field ) {
						var update = Object.assign( {}, value );
						update[ key ] = field;
						props.setAttributes( { items: replaceItem( items, index, update ) } );
					};
				};
				return el( 'div', { className: 'mrqseo-editor-row', key: index },
					el( components.TextControl, {
						label: t( 'question' ),
						value: value.question || '',
						onChange: withKey( 'question' )
					} ),
					el( components.TextareaControl, {
						label: t( 'answer' ),
						placeholder: t( 'answerPlaceholder' ),
						value: value.answer || '',
						onChange: withKey( 'answer' )
					} ),
					removeButton( 'removeQuestion', items, index, function ( next ) {
						props.setAttributes( { items: next } );
					} )
				);
			} );
			return el( Fragment, null,
				Sidebar( 'questions-answers' ),
				el( 'div', useBlockProps( { className: 'mrqseo-qa' } ), rows,
					listAdd( t( 'addQuestion' ), items, { question: '', answer: '' }, function ( next ) {
						props.setAttributes( { items: next } );
					} )
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/sources', {
		edit: function ( props ) {
			var sources = props.attributes.sources || [];
			var rows = sources.map( function ( source, index ) {
				var value = source || {};
				var withKey = function ( key ) {
					return function ( field ) {
						var update = Object.assign( {}, value );
						update[ key ] = field;
						props.setAttributes( { sources: replaceItem( sources, index, update ) } );
					};
				};
				return el( 'div', { className: 'mrqseo-editor-row', key: index },
					el( components.TextControl, {
						label: t( 'sourceLabel' ),
						value: value.label || '',
						onChange: withKey( 'label' )
					} ),
					el( components.TextControl, {
						label: t( 'sourceUrl' ),
						value: value.url || '',
						onChange: withKey( 'url' )
					} ),
					removeButton( 'removeSource', sources, index, function ( next ) {
						props.setAttributes( { sources: next } );
					} )
				);
			} );
			return el( Fragment, null,
				Sidebar( 'sources' ),
				el( 'div', useBlockProps( { className: 'mrqseo-sources' } ), rows,
					listAdd( t( 'addSource' ), sources, { label: '', url: '' }, function ( next ) {
						props.setAttributes( { sources: next } );
					} )
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/reviewed-date', {
		edit: function ( props ) {
			return el( Fragment, null,
				Sidebar( 'reviewed-date' ),
				el( 'div', useBlockProps( { className: 'mrqseo-reviewed' } ),
					el( components.TextControl, {
						label: t( 'date' ),
						value: props.attributes.date || '',
						placeholder: t( 'datePlaceholder' ),
						help: t( 'dateHelp' ),
						onChange: function ( value ) {
							props.setAttributes( { date: value } );
						}
					} )
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/table-of-contents', {
		edit: function ( props ) {
			var controls = blockEditor.InspectorControls ? el( blockEditor.InspectorControls, null,
				el( components.PanelBody, { title: t( 'panel' ) },
					el( components.TextControl, {
						label: t( 'title' ),
						value: props.attributes.heading || '',
						placeholder: t( 'tocHeadingPlaceholder' ),
						onChange: function ( value ) {
							props.setAttributes( { heading: value } );
						}
					} ),
					el( 'p', null, helpFor( 'table-of-contents' ) )
				)
			) : null;
			return el( Fragment, null,
				controls,
				el( 'div', useBlockProps(),
					el( 'p', { className: 'mrqseo-editor-note' }, t( 'tocPreview' ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/hide-from-previews', {
		edit: function () {
			return el( Fragment, null,
				Sidebar( 'hide-from-previews' ),
				el( 'div', useBlockProps( { className: 'mrqseo-hide-from-previews' } ),
					blockEditor.InnerBlocks ? el( blockEditor.InnerBlocks ) : null
				)
			);
		},
		save: function () {
			return blockEditor.InnerBlocks ? el( blockEditor.InnerBlocks.Content ) : null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/breadcrumbs', {
		edit: function () {
			return el( Fragment, null,
				Sidebar( 'breadcrumbs' ),
				el( 'div', useBlockProps(),
					el( 'p', { className: 'mrqseo-editor-note' }, t( 'breadcrumbsPreview' ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	wp.blocks.registerBlockType( 'flagship-seo/page-list', {
		edit: function () {
			return el( Fragment, null,
				Sidebar( 'page-list' ),
				el( 'div', useBlockProps(),
					el( 'p', { className: 'mrqseo-editor-note' }, t( 'pageListPreview' ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )();
