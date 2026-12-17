<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

return array(
	'cleanup.page'              => array( 'label' => __( 'Page cleanup', 'flagship-seo' ) ),
	'cleanup.switch'            => array(
		'label' => __( 'Page cleanup', 'flagship-seo' ),
		'help'  => __( 'Apply your saved choices for links and extra page code.', 'flagship-seo' ),
	),
	'cleanup.intro'             => array(
		'label' => __( 'Remove extras you do not use or change how links work. All changes start off. Test one change at a time.', 'flagship-seo' ),
	),
	'cleanup.addresses'         => array(
		'label' => __( 'Page addresses and searches', 'flagship-seo' ),
	),
	'cleanup.extras'            => array(
		'label' => __( 'Extra page features', 'flagship-seo' ),
	),
	'cleanup.feeds'             => array(
		'label' => __( 'Updates for subscribers', 'flagship-seo' ),
	),
	'cleanup.links'             => array(
		'label' => __( 'Links to other sites', 'flagship-seo' ),
	),
	'cleanup.replytocom'        => array(
		'label'   => __( 'Shorten comment reply addresses', 'flagship-seo' ),
		'help'    => __( 'Send visitors to the same page without the extra code for replying to a comment.', 'flagship-seo' ),
		'warning' => __( 'Some visitors may no longer be able to reply directly to a comment.', 'flagship-seo' ),
	),
	'cleanup.attachments'       => array(
		'label'   => __( 'Where should links to media pages go?', 'flagship-seo' ),
		'help'    => __( 'Keep the current behavior, show the related post or open the file itself.', 'flagship-seo' ),
		'why'     => __( 'If there is no related post, we use the file.', 'flagship-seo' ),
		'warning' => __( 'Browsers may remember this move.', 'flagship-seo' ),
	),
	'cleanup.keep'              => array(
		'label' => __( 'Let WordPress decide', 'flagship-seo' ),
	),
	'cleanup.parent'            => array(
		'label' => __( 'Show the related post', 'flagship-seo' ),
	),
	'cleanup.file'              => array(
		'label' => __( 'Open the file', 'flagship-seo' ),
	),
	'cleanup.search'            => array(
		'label' => __( 'Block unwanted searches', 'flagship-seo' ),
		'help'  => __( 'Show a page removed message for searches that match the phrases below.', 'flagship-seo' ),
	),
	'cleanup.patterns'          => array(
		'label'   => __( 'Search phrases to block', 'flagship-seo' ),
		'help'    => __( 'Enter up to 200 phrases, one per line, with up to 200 characters each.', 'flagship-seo' ),
		'why'     => __( 'Matching ignores capital letters. Use * for any words between two parts.', 'flagship-seo' ),
		'example' => __( 'cheap*casino', 'flagship-seo' ),
		'warning' => __( 'A short phrase can block useful searches too.', 'flagship-seo' ),
	),
	'cleanup.generator'         => array(
		'label' => __( 'Hide the WordPress version', 'flagship-seo' ),
		'help'  => __( 'Remove the version number WordPress adds to pages and updates for subscribers.', 'flagship-seo' ),
	),
	'cleanup.shortlinks'        => array(
		'label' => __( 'Hide shortcuts to page addresses', 'flagship-seo' ),
		'help'  => __( 'Stop advertising shorter addresses while keeping existing links working.', 'flagship-seo' ),
	),
	'cleanup.rsd'               => array(
		'label'   => __( 'Hide the link for publishing apps', 'flagship-seo' ),
		'help'    => __( 'Remove the link some writing apps use to connect to your site.', 'flagship-seo' ),
		'warning' => __( 'Leave this off if you publish from a separate app.', 'flagship-seo' ),
	),
	'cleanup.wlw'               => array(
		'label' => __( 'Hide the Windows Live Writer link', 'flagship-seo' ),
		'help'  => __( 'Remove the link used by this older writing app.', 'flagship-seo' ),
	),
	'cleanup.emoji'             => array(
		'label' => __( 'Let devices display emoji', 'flagship-seo' ),
		'help'  => __( 'Stop loading extra WordPress code for emoji so their appearance depends on the device.', 'flagship-seo' ),
	),
	'cleanup.comment_feeds'     => array(
		'label' => __( 'Stop comment updates', 'flagship-seo' ),
		'help'  => __( 'Stop sending new comments to feed readers while keeping post updates available.', 'flagship-seo' ),
	),
	'cleanup.rss'               => array(
		'label' => __( 'Credit your site in post updates', 'flagship-seo' ),
		'help'  => __( 'Add a link back to your site when someone reads a post in a feed reader.', 'flagship-seo' ),
	),
	'cleanup.footer'            => array(
		'label' => __( 'Credit line', 'flagship-seo' ),
		'help'  => __( 'Leave blank for our standard credit or write up to 500 characters.', 'flagship-seo' ),
		/* translators: Keep the replacement codes unchanged. */
		'why'   => __( 'Use %post_link% for a link to the post and %site_name% for your site name.', 'flagship-seo' ),
	),
	'cleanup.new_tab'           => array(
		'label' => __( 'Open other sites in a new tab', 'flagship-seo' ),
		'help'  => __( 'Keep your site open when a visitor follows a link to another site.', 'flagship-seo' ),
	),
	'cleanup.nofollow'          => array(
		'label' => __( 'Avoid recommending certain sites', 'flagship-seo' ),
		'help'  => __( 'Tell search engines that a link to a listed site is not an endorsement.', 'flagship-seo' ),
	),
	'cleanup.sponsored'         => array(
		'label' => __( 'Mark paid links', 'flagship-seo' ),
		'help'  => __( 'Tell search engines which links are ads or earn you a commission.', 'flagship-seo' ),
	),
	'cleanup.ugc'               => array(
		'label' => __( 'Mark links added by visitors', 'flagship-seo' ),
		'help'  => __( 'Tell search engines which links come from people who contribute to your site.', 'flagship-seo' ),
	),
	'cleanup.domains'           => array(
		'label' => __( 'Use up to 200 site names per list, one per line, such as example.org. Each name includes its subdomains. Links to your own site stay unchanged.', 'flagship-seo' ),
	),
	'cleanup.nofollow_domains'  => array(
		'label' => __( 'Sites you do not recommend', 'flagship-seo' ),
		'help'  => __( 'List the sites you link to without recommending them.', 'flagship-seo' ),
	),
	'cleanup.sponsored_domains' => array(
		'label' => __( 'Sites that pay you', 'flagship-seo' ),
		'help'  => __( 'List the sites you promote in return for a payment.', 'flagship-seo' ),
	),
	'cleanup.ugc_domains'       => array(
		'label' => __( 'Sites linked by visitors', 'flagship-seo' ),
		'help'  => __( 'List sites linked by your contributors.', 'flagship-seo' ),
	),
	'cleanup.full_page'         => array(
		'label'   => __( 'Include menus and the rest of the page', 'flagship-seo' ),
		'help'    => __( 'Apply your link choices to the whole page if they do not work in your layout.', 'flagship-seo' ),
		'warning' => __( 'This uses more memory. Check the page after saving.', 'flagship-seo' ),
	),
	'cleanup.credit'            => array(
		/* translators: Keep %post_link% and %site_name% unchanged. */
		'label' => __( 'Originally published as %post_link% on %site_name%.', 'flagship-seo' ),
	),
	'cleanup.gone'              => array(
		'label' => __( 'Page removed', 'flagship-seo' ),
	),
	'cleanup.unavailable'       => array(
		'label' => __( 'This page is no longer available.', 'flagship-seo' ),
	),
);
