( function () {
	'use strict';

	function render( marker ) {
		const root = marker.closest( 'main, article, [role="main"]' ) || document.body;
		const nav = document.createElement( 'nav' );
		const title = document.createElement( 'p' );
		const list = document.createElement( 'ol' );
		const label = marker.dataset.mrqseoToc;
		nav.className = 'mrqseo-toc';
		nav.setAttribute( 'aria-label', label );
		title.className = 'mrqseo-toc-title';
		title.textContent = label;
		list.className = 'mrqseo-toc-list';
		nav.append( title, list );

		let number = 0;
		for ( const heading of root.querySelectorAll( 'h2, h3, h4' ) ) {
			if ( heading.closest( 'nav, [data-nosnippet], [hidden], [aria-hidden="true"]' ) ) {
				continue;
			}
			const visible = heading.cloneNode( true );
			visible.querySelectorAll( '[data-nosnippet], [hidden], [aria-hidden="true"]' ).forEach( node => node.remove() );
			const text = visible.textContent.trim();
			if ( ! text ) {
				continue;
			}
			if ( ! heading.id || document.getElementById( heading.id ) !== heading ) {
				let id;
				do {
					id = 'mrqseo-section-' + ( ++number );
				} while ( document.getElementById( id ) );
				heading.id = id;
			}
			const item = document.createElement( 'li' );
			const link = document.createElement( 'a' );
			link.href = '#' + encodeURIComponent( heading.id );
			link.textContent = text;
			item.className = 'mrqseo-toc-level-' + heading.tagName.slice( 1 );
			item.append( link );
			list.append( item );
		}

		const parent = marker.parentElement;
		if ( ! list.childElementCount ) {
			marker.remove();
		} else if ( parent.tagName === 'P' && parent.childElementCount === 1 && ! parent.textContent.trim() ) {
			parent.replaceWith( nav );
		} else if ( parent.tagName === 'P' ) {
			parent.after( nav );
			marker.remove();
		} else {
			marker.replaceWith( nav );
		}
	}

	document.querySelectorAll( '[data-mrqseo-toc]' ).forEach( render );
}() );
