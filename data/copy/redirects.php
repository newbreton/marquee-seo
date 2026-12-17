<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

return array(
	'redirects.page'          => array( 'label' => __( 'Page moves', 'flagship-seo' ) ),
	'redirects.switch'        => array(
		'label'   => __( 'Page moves', 'flagship-seo' ),
		'help'    => __( 'Send visitors from an old address to its new page.', 'flagship-seo' ),
		'why'     => __( 'Existing rules stop working when you turn this off.', 'flagship-seo' ),
		'warning' => __( 'Review your saved rules before turning this off.', 'flagship-seo' ),
	),
	'redirects.intro'         => array(
		'label' => __( 'When you move a page, old links may stop working. Send visitors to the new address so they can still find what they need.', 'flagship-seo' ),
	),
	'redirects.missing'       => array(
		'label' => __( 'Missing pages', 'flagship-seo' ),
	),
	'redirects.missing-intro' => array(
		'label' => __( 'When someone visits a page that no longer exists, they see an error. Here you can send them to a working page instead.', 'flagship-seo' ),
	),
	'redirects.missing-help'  => array(
		'label' => __( 'Enter a broken address you know about. We do not track visitors or keep a history of missing pages. You can edit saved moves under Page moves.', 'flagship-seo' ),
	),
	'redirects.add'           => array(
		'label' => __( 'Connect two addresses', 'flagship-seo' ),
	),
	'redirects.site'          => array(
		'label' => __( 'Use addresses on this site.', 'flagship-seo' ),
	),
	'redirects.saved'         => array(
		'label' => __( 'Saved moves', 'flagship-seo' ),
	),
	'redirects.empty'         => array(
		'label' => __( 'You have not added any moves yet.', 'flagship-seo' ),
	),
	'redirects.edit'          => array(
		'label' => __( 'Open a move to edit, pause or remove it. We leave active old addresses out of the list for search engines.', 'flagship-seo' ),
	),
	'redirects.active'        => array(
		'label' => __( 'Active', 'flagship-seo' ),
	),
	'redirects.paused'        => array(
		'label' => __( 'Paused', 'flagship-seo' ),
	),
	'redirects.delete'        => array(
		'label' => __( 'Remove this move', 'flagship-seo' ),
	),
	'redirects.confirm'       => array(
		'label' => __( 'Confirm removal', 'flagship-seo' ),
	),
	'redirects.save'          => array(
		'label' => __( 'Save move', 'flagship-seo' ),
	),
	'redirects.create'        => array(
		'label' => __( 'Add move', 'flagship-seo' ),
	),
	'redirects.search'        => array(
		'label' => __( 'Find moves', 'flagship-seo' ),
	),
	'redirects.all'           => array(
		'label' => __( 'All types', 'flagship-seo' ),
	),
	'redirects.none'          => array(
		'label' => __( 'No moves match your search.', 'flagship-seo' ),
	),
	'redirects.pages'         => array(
		/* translators: 1: Current page, 2: Total pages. */
		'label' => __( 'Page %1$d of %2$d', 'flagship-seo' ),
	),
	'redirects.source'        => array(
		'label'   => __( 'Old address', 'flagship-seo' ),
		'help'    => __( 'Enter the address people still try to visit.', 'flagship-seo' ),
		'why'     => __( 'Use the same capital letters. We ignore a final slash. Extra details after a question mark only match when you enter them exactly.', 'flagship-seo' ),
		'example' => __( '/old-page/', 'flagship-seo' ),
	),
	'redirects.target'        => array(
		'label'   => __( 'New address', 'flagship-seo' ),
		'help'    => __( 'Enter the working address or leave it blank if you choose to remove the page.', 'flagship-seo' ),
		'why'     => __( 'We do not pass extra details from the old address to the new one.', 'flagship-seo' ),
		'example' => __( '/new-page/', 'flagship-seo' ),
	),
	'redirects.enabled'       => array(
		'label' => __( 'Use this move now', 'flagship-seo' ),
		'help'  => __( 'Turn this off to keep the rule without sending visitors anywhere.', 'flagship-seo' ),
	),
	'redirects.code'          => array(
		'label'   => __( 'What should happen?', 'flagship-seo' ),
		'help'    => __( 'Test with a temporary move before making it permanent.', 'flagship-seo' ),
		'why'     => __( 'A temporary move is easier to change. Choose a permanent move when the old page will never return.', 'flagship-seo' ),
		'warning' => __( 'Browsers can remember a permanent move even after you change it.', 'flagship-seo' ),
	),
	'redirects.301'           => array(
		'label' => __( 'Move permanently', 'flagship-seo' ),
	),
	'redirects.302'           => array(
		'label' => __( 'Move temporarily', 'flagship-seo' ),
	),
	'redirects.307'           => array(
		'label' => __( 'Temporary move that keeps the way the page was requested', 'flagship-seo' ),
	),
	'redirects.308'           => array(
		'label' => __( 'Permanent move that keeps the way the page was requested', 'flagship-seo' ),
	),
	'redirects.410'           => array(
		'label' => __( 'Show a page removed message', 'flagship-seo' ),
	),
	'redirects.filter'        => array(
		'label' => __( 'Find an address', 'flagship-seo' ),
		'help'  => __( 'Enter part of the old or new address.', 'flagship-seo' ),
	),
	'redirects.response'      => array(
		'label' => __( 'Type of move', 'flagship-seo' ),
		'help'  => __( 'Show only moves that use this choice.', 'flagship-seo' ),
	),
	'redirects.removed'       => array(
		'label' => __( 'This page has been permanently removed.', 'flagship-seo' ),
	),
	'redirects.gone'          => array(
		'label' => __( 'Page removed', 'flagship-seo' ),
	),
	'redirects.invalid'       => array(
		'label' => __( 'We could not save this change. Refresh the page and try again.', 'flagship-seo' ),
	),
	'redirects.stale'         => array(
		'label' => __( 'Someone changed this move. Refresh the page before editing it.', 'flagship-seo' ),
	),
	'redirects.unsafe'        => array(
		'label' => __( 'Choose addresses on this site. The home page and WordPress tools cannot be old addresses.', 'flagship-seo' ),
	),
	'redirects.exists'        => array(
		'label' => __( 'This address already has a move. Edit the saved move instead.', 'flagship-seo' ),
	),
	'redirects.back'          => array(
		'label' => __( 'WordPress sends visitors back to the old address. Enter the final page address instead.', 'flagship-seo' ),
	),
	'redirects.loop'          => array(
		'label' => __( 'This move would send visitors back or through another move. Link directly to the final page.', 'flagship-seo' ),
	),
);
