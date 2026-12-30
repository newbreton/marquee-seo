<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'broken-links.switch'              => array(
		'label' => __( 'Broken links', 'flagship-seo' ),
		'help'  => __( 'The plugin checks your pages in the background and shows you any links that lead nowhere, along with simple fixes.', 'flagship-seo' ),
	),
	'broken-links.applied'             => array( 'label' => __( 'Updated the broken links settings.', 'flagship-seo' ) ),
	'broken-links.page'                => array( 'label' => __( 'Links that lead nowhere', 'flagship-seo' ) ),
	'broken-links.intro'               => array( 'label' => __( 'This plugin checks links on your pages automatically. It lists any links that no longer reach a working page.', 'flagship-seo' ) ),
	'broken-links.card'                => array( 'label' => __( 'Links that lead nowhere', 'flagship-seo' ) ),
	'broken-links.card-count'          => array(
		/* translators: %d: number of broken links. */
		'label' => __( '%d broken links', 'flagship-seo' ),
	),
	'broken-links.card-link'           => array( 'label' => __( 'See the report', 'flagship-seo' ) ),
	'broken-links.card-note'           => array( 'label' => __( 'Checks run in the background when you save pages.', 'flagship-seo' ) ),
	'broken-links.empty'               => array( 'label' => __( 'No broken links were found.', 'flagship-seo' ) ),
	'broken-links.pending'             => array( 'label' => __( 'Checking links in the background. Check back in a moment.', 'flagship-seo' ) ),
	'broken-links.never'               => array( 'label' => __( 'No link check has run yet. Open this page again after WordPress runs its scheduled tasks, or choose Check links now.', 'flagship-seo' ) ),
	'broken-links.external'            => array(
		'label'   => __( 'Check links to other websites too', 'flagship-seo' ),
		'help'    => __( 'This checks links that point away from your site. It is off by default.', 'flagship-seo' ),
		'warning' => __( 'Turning this on makes your site contact other websites, which can be slow and tells those sites that someone visited.', 'flagship-seo' ),
		'why'     => __( 'Links to other websites change without notice and are not needed to find broken links on your own site.', 'flagship-seo' ),
	),
	'broken-links.check-now'           => array( 'label' => __( 'Check links now', 'flagship-seo' ) ),
	'broken-links.fix'                 => array( 'label' => __( 'Fix it', 'flagship-seo' ) ),
	'broken-links.fix-all'             => array( 'label' => __( 'Fix it for all pages', 'flagship-seo' ) ),
	'broken-links.fix-title'           => array( 'label' => __( 'Fix this link', 'flagship-seo' ) ),
	'broken-links.fix-intro'           => array( 'label' => __( 'Choose how to fix this link. The list below shows what will change before you save.', 'flagship-seo' ) ),
	'broken-links.preview-title'       => array( 'label' => __( 'What will change', 'flagship-seo' ) ),
	'broken-links.preview-page'        => array( 'label' => __( 'Page', 'flagship-seo' ) ),
	'broken-links.preview-link'        => array( 'label' => __( 'Link in the page', 'flagship-seo' ) ),
	'broken-links.preview-report-only' => array( 'label' => __( 'This page keeps its text somewhere else, so change the link where you built it. It cannot be replaced here.', 'flagship-seo' ) ),
	'broken-links.preview-count'       => array(
		/* translators: %d: number of places on the page. */
		'label' => __( '%d places on this page', 'flagship-seo' ),
	),
	'broken-links.preview-none'        => array( 'label' => __( 'This link is not in the normal page text, so it can only be fixed with a {{redirect}} rule or by editing where it was built.', 'flagship-seo' ) ),
	'broken-links.new-address'         => array( 'label' => __( 'New address', 'flagship-seo' ) ),
	'broken-links.replacement'         => array( 'label' => __( 'Address to use instead', 'flagship-seo' ) ),
	'broken-links.add-redirect'        => array( 'label' => __( 'Send visitors to the new address instead', 'flagship-seo' ) ),
	'broken-links.replace-this'        => array( 'label' => __( 'Replace on this page', 'flagship-seo' ) ),
	'broken-links.replace-all'         => array( 'label' => __( 'Replace on every page I can edit', 'flagship-seo' ) ),
	'broken-links.redirect-help'       => array( 'label' => __( 'Adds a {{redirect}} rule so visitors who follow the old address reach the new one.', 'flagship-seo' ) ),
	'broken-links.replace-help'        => array( 'label' => __( 'Changes the link address in the normal page text. Pages built in another editor are left alone.', 'flagship-seo' ) ),
	'broken-links.redirected'          => array( 'label' => __( 'Added a {{redirect}} rule for a broken link.', 'flagship-seo' ) ),
	'broken-links.replaced'            => array( 'label' => __( 'Updated a broken link.', 'flagship-seo' ) ),
	'broken-links.replaced-many'       => array(
		/* translators: %d: number of pages. */
		'label' => __( 'Updated broken links on %d pages.', 'flagship-seo' ),
	),
	'broken-links.invalid'             => array( 'label' => __( 'That change could not be saved. Check the addresses and try again.', 'flagship-seo' ) ),
	'broken-links.external-entry'      => array( 'label' => __( 'Link to another website', 'flagship-seo' ) ),
	'broken-links.internal-entry'      => array( 'label' => __( 'Link on your site', 'flagship-seo' ) ),
	'broken-links.slug-title'          => array( 'label' => __( 'Links to a page whose address changed', 'flagship-seo' ) ),
	'broken-links.slug-intro'          => array(
		/* translators: %s: page title. */
		'label' => __( 'Some pages still link to the old address of %s.', 'flagship-seo' ),
	),
	'broken-links.slug-update'         => array( 'label' => __( 'Update those links', 'flagship-seo' ) ),
	'broken-links.slug-ignore'         => array( 'label' => __( 'Leave them as they are', 'flagship-seo' ) ),
	'broken-links.slug-updated'        => array( 'label' => __( 'Updated links that pointed to the old address.', 'flagship-seo' ) ),
	'broken-links.slug-sources'        => array(
		/* translators: %d: number of pages. */
		'label' => __( '%d pages use the old address', 'flagship-seo' ),
	),
);
