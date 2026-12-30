<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'schema.switch'                                       => array(
		'label' => __( 'Site details for search engines', 'flagship-seo' ),
		'help'  => __( 'Give search engines your site name, a short description and the address of your home page.', 'flagship-seo' ),
	),
	'schema.page'                                         => array(
		'label' => __( 'Tell search engines who you are', 'flagship-seo' ),
	),
	'schema.intro'                                        => array(
		'label' => __( 'These details help people recognize your site. They also update the name and short description in WordPress.', 'flagship-seo' ),
	),
	'schema.title'                                        => array(
		'label'   => __( 'What is your site called?', 'flagship-seo' ),
		'help'    => __( 'Enter the name you want readers to see when they find your site.', 'flagship-seo' ),
		'example' => __( 'Garden Notes', 'flagship-seo' ),
	),
	'schema.tagline'                                      => array(
		'label'   => __( 'What is your site about?', 'flagship-seo' ),
		'help'    => __( 'Tell readers what they can find here in one short sentence.', 'flagship-seo' ),
		'example' => __( 'Practical advice for growing food in small spaces.', 'flagship-seo' ),
	),
	'schema.invalid'                                      => array(
		'label' => __( 'Your site needs a name. Enter one and save again.', 'flagship-seo' ),
	),
	'schema.saved'                                        => array(
		'label' => __( 'Updated the site name or short description.', 'flagship-seo' ),
	),
	'schema.profile'                                      => array(
		'label' => __( 'Updated the site details choices.', 'flagship-seo' ),
	),
	'schema.step'                                         => array(
		'label' => __( '1 of 4 - Tell search engines who you are', 'flagship-seo' ),
	),
	'schema.action'                                       => array(
		'label' => __( 'We use your WordPress details and skip pages where another tool already shares this information.', 'flagship-seo' ),
	),
	'schema.proposal'                                     => array(
		'label' => __( 'Fill only the missing WordPress site details with the following text.', 'flagship-seo' ),
	),
	'schema.welcome'                                      => array(
		'label' => __( 'Welcome to {site}.', 'flagship-seo' ),
	),
	'schema.icon'                                         => array(
		'label' => __( 'Your WordPress site icon', 'flagship-seo' ),
	),
	'schema.single'                                       => array(
		'label' => __( 'WordPress found at most one published writer. We use this to choose how to show pages for each writer.', 'flagship-seo' ),
	),
	'schema.many'                                         => array(
		'label' => __( 'More than one writer has published posts. We use this when choosing how to show their pages in search.', 'flagship-seo' ),
	),
	'schema.editor-title'                                 => array( 'label' => __( 'Extra details for this page', 'flagship-seo' ) ),
	'schema.editor-intro'                                 => array( 'label' => __( 'Pick the kind of page from the list and answer a few plain questions. Search engines can then understand the page better.', 'flagship-seo' ) ),
	'schema.template'                                     => array( 'label' => __( 'What kind of page is this?', 'flagship-seo' ) ),
	'schema.tpl-auto'                                     => array( 'label' => __( 'Choose automatically', 'flagship-seo' ) ),
	'schema.tpl-none'                                     => array( 'label' => __( 'No extra details on this page', 'flagship-seo' ) ),
	'schema.required-prompt'                              => array( 'label' => __( 'Add this so search engines understand your page.', 'flagship-seo' ) ),
	'schema.custom'                                       => array( 'label' => __( 'Your own extra data for search engines', 'flagship-seo' ) ),
	'schema.custom-help'                                  => array( 'label' => __( 'Paste your own {{JSON-LD}} data here only if you know the format. It is checked before saving and replaces the questions above.', 'flagship-seo' ) ),
	'schema.custom-invalid'                               => array( 'label' => __( 'That text is not valid {{JSON-LD}}. Your last valid entry is unchanged.', 'flagship-seo' ) ),
	'schema.map'                                          => array( 'label' => __( 'Use a custom field instead', 'flagship-seo' ) ),
	'schema.tpl-unavailable'                              => array( 'label' => __( 'Saved choice unavailable. Your answers are still saved.', 'flagship-seo' ) ),
	'schema.reuse'                                        => array( 'label' => __( 'Choose a saved title from the list. For an older item, type its number like this, entity:123. Changing the title updates every page that uses it.', 'flagship-seo' ) ),
	'schema.map-help'                                     => array( 'label' => __( 'Enter the name of a public custom field or the key from Advanced Custom Fields. Anyone can see the answer, so choose only information you want to share. Leave this blank to use the answer above.', 'flagship-seo' ) ),
	'schema.duplicate'                                    => array(
		/* translators: %s: repeated entry kinds. */
		'label' => __( 'This page has more than one entry of the same kind: %s. Remove the extra ones so search engines do not get confused.', 'flagship-seo' ),
	),
	'schema.templates-page'                               => array( 'label' => __( 'Page details', 'flagship-seo' ) ),
	'schema.templates-intro'                              => array( 'label' => __( 'These templates add plain questions to the editor. You can also store reusable people, places, products, services and topics for your pages.', 'flagship-seo' ) ),
	'schema.entities-title'                               => array( 'label' => __( 'Reusable details', 'flagship-seo' ) ),
	'schema.entities-intro'                               => array( 'label' => __( 'Reusable details are kept in their own private menu so you can write them once and use them on many pages.', 'flagship-seo' ) ),
	'schema.entities'                                     => array(
		'label' => __( 'Store reusable people, places, products, services and topics', 'flagship-seo' ),
		'help'  => __( 'Adds a private menu where you can write details once and reuse them later.', 'flagship-seo' ),
		'why'   => __( 'Only turn this on if you want a place to keep details for people, places, products, services or topics outside your normal pages.', 'flagship-seo' ),
	),
	'schema.entity-add'                                   => array(
		/* translators: %s: singular name of the item type. */
		'label' => __( 'Add %s', 'flagship-seo' ),
	),
	'schema.entity-edit'                                  => array(
		/* translators: %s: singular name of the item type. */
		'label' => __( 'Edit %s', 'flagship-seo' ),
	),
	'schema.entity-search'                                => array(
		/* translators: %s: singular name of the item type. */
		'label' => __( 'Search %s', 'flagship-seo' ),
	),
	'schema.entity-none'                                  => array( 'label' => __( 'Nothing found.', 'flagship-seo' ) ),
	'schema.entity-person-single'                         => array( 'label' => __( 'Person', 'flagship-seo' ) ),
	'schema.entity-person-plural'                         => array( 'label' => __( 'People', 'flagship-seo' ) ),
	'schema.entity-place-single'                          => array( 'label' => __( 'Place', 'flagship-seo' ) ),
	'schema.entity-place-plural'                          => array( 'label' => __( 'Places', 'flagship-seo' ) ),
	'schema.entity-product-single'                        => array( 'label' => __( 'Product', 'flagship-seo' ) ),
	'schema.entity-product-plural'                        => array( 'label' => __( 'Products', 'flagship-seo' ) ),
	'schema.entity-service-single'                        => array( 'label' => __( 'Service', 'flagship-seo' ) ),
	'schema.entity-service-plural'                        => array( 'label' => __( 'Services', 'flagship-seo' ) ),
	'schema.entity-topic-single'                          => array( 'label' => __( 'Topic', 'flagship-seo' ) ),
	'schema.entity-topic-plural'                          => array( 'label' => __( 'Topics', 'flagship-seo' ) ),
	'schema.wizard'                                       => array(
		'label'   => __( 'What do you publish?', 'flagship-seo' ),
		'help'    => __( 'Tick the kinds of content you add to your site. You can change this later.', 'flagship-seo' ),
		'example' => __( 'We will suggest the right extra details in the editor for each kind of page you choose.', 'flagship-seo' ),
		'why'     => __( 'Search engines can show richer results when a page explains what it is. Nothing is shared until you answer the questions for that page.', 'flagship-seo' ),
	),
	'schema.publish-blog'                                 => array(
		'label' => __( 'Blog posts', 'flagship-seo' ),
		'help'  => __( 'Articles and news updates.', 'flagship-seo' ),
	),
	'schema.publish-events'                               => array(
		'label' => __( 'Events', 'flagship-seo' ),
		'help'  => __( 'Things happening on a date at a place.', 'flagship-seo' ),
	),
	'schema.publish-recipes'                              => array(
		'label' => __( 'Recipes', 'flagship-seo' ),
		'help'  => __( 'Food and drink instructions.', 'flagship-seo' ),
	),
	'schema.publish-courses'                              => array(
		'label' => __( 'Courses', 'flagship-seo' ),
		'help'  => __( 'Classes or lessons people can take.', 'flagship-seo' ),
	),
	'schema.publish-jobs'                                 => array(
		'label' => __( 'Jobs', 'flagship-seo' ),
		'help'  => __( 'Open roles at a workplace.', 'flagship-seo' ),
	),
	'schema.publish-videos'                               => array(
		'label' => __( 'Videos', 'flagship-seo' ),
		'help'  => __( 'Pages whose main content is a video.', 'flagship-seo' ),
	),
	'schema.publish-products'                             => array(
		'label' => __( 'Products', 'flagship-seo' ),
		'help'  => __( 'Things people can buy or download.', 'flagship-seo' ),
	),
	'schema.publish-services'                             => array(
		'label' => __( 'Services', 'flagship-seo' ),
		'help'  => __( 'Work you or your business offers.', 'flagship-seo' ),
	),
	'schema.tpl-event.label'                              => array( 'label' => __( 'Event', 'flagship-seo' ) ),
	'schema.tpl-event.desc'                               => array( 'label' => __( 'For an event that happens on a specific date at a place.', 'flagship-seo' ) ),
	'schema.tpl-job-posting.label'                        => array( 'label' => __( 'Job', 'flagship-seo' ) ),
	'schema.tpl-job-posting.desc'                         => array( 'label' => __( 'For a job opening you want to share.', 'flagship-seo' ) ),
	'schema.tpl-how-to.label'                             => array( 'label' => __( 'How-to guide', 'flagship-seo' ) ),
	'schema.tpl-how-to.desc'                              => array( 'label' => __( 'For a page with step-by-step instructions.', 'flagship-seo' ) ),
	'schema.tpl-course.label'                             => array( 'label' => __( 'Course', 'flagship-seo' ) ),
	'schema.tpl-course.desc'                              => array( 'label' => __( 'For a class or course you offer.', 'flagship-seo' ) ),
	'schema.tpl-book.label'                               => array( 'label' => __( 'Book', 'flagship-seo' ) ),
	'schema.tpl-book.desc'                                => array( 'label' => __( 'For a page about a book.', 'flagship-seo' ) ),
	'schema.tpl-podcast.label'                            => array( 'label' => __( 'Podcast', 'flagship-seo' ) ),
	'schema.tpl-podcast.desc'                             => array( 'label' => __( 'For a podcast series.', 'flagship-seo' ) ),
	'schema.tpl-dataset.label'                            => array( 'label' => __( 'Data set', 'flagship-seo' ) ),
	'schema.tpl-dataset.desc'                             => array( 'label' => __( 'For a page that offers a collection of data people can download.', 'flagship-seo' ) ),
	'schema.tpl-recipe.label'                             => array( 'label' => __( 'Recipe', 'flagship-seo' ) ),
	'schema.tpl-recipe.desc'                              => array( 'label' => __( 'For a page with cooking instructions for a dish.', 'flagship-seo' ) ),
	'schema.tpl-video-object.label'                       => array( 'label' => __( 'Video', 'flagship-seo' ) ),
	'schema.tpl-video-object.desc'                        => array( 'label' => __( 'For a page where the main content is a video.', 'flagship-seo' ) ),
	'schema.tpl-service.label'                            => array( 'label' => __( 'Service', 'flagship-seo' ) ),
	'schema.tpl-service.desc'                             => array( 'label' => __( 'For a page that describes work or help a business offers.', 'flagship-seo' ) ),
	'schema.tpl-product.label'                            => array( 'label' => __( 'Product', 'flagship-seo' ) ),
	'schema.tpl-product.desc'                             => array( 'label' => __( 'For a product page on sites that do not use WooCommerce.', 'flagship-seo' ) ),
	'schema.tpl-software-application.label'               => array( 'label' => __( 'App or tool', 'flagship-seo' ) ),
	'schema.tpl-software-application.desc'                => array( 'label' => __( 'For a page about an app or software tool.', 'flagship-seo' ) ),
	'schema.tpl-event.fields.name.label'                  => array(
		'label' => __( 'What is the event called?', 'flagship-seo' ),
		'help'  => __( 'Enter the full name people use for this event.', 'flagship-seo' ),
	),
	'schema.tpl-event.fields.start_date.label'            => array(
		'label' => __( 'When does the event start?', 'flagship-seo' ),
		'help'  => __( 'Enter the start date and time.', 'flagship-seo' ),
	),
	'schema.tpl-event.fields.end_date.label'              => array(
		'label' => __( 'When does it end?', 'flagship-seo' ),
		'help'  => __( 'Enter the end date and time.', 'flagship-seo' ),
	),
	'schema.tpl-event.fields.location_name.label'         => array(
		'label' => __( 'Where is it?', 'flagship-seo' ),
		'help'  => __( 'Enter the name of the venue or place.', 'flagship-seo' ),
	),
	'schema.tpl-event.fields.location_address.label'      => array(
		'label' => __( 'What is the street address?', 'flagship-seo' ),
		'help'  => __( 'Include the city, state, and zip code.', 'flagship-seo' ),
	),
	'schema.tpl-event.fields.description.label'           => array(
		'label' => __( 'What should people know about it?', 'flagship-seo' ),
		'help'  => __( 'Give a short summary of the event.', 'flagship-seo' ),
	),
	'schema.tpl-event.fields.url.label'                   => array(
		'label' => __( 'Where can people find out more?', 'flagship-seo' ),
		'help'  => __( 'Link to a page with event details.', 'flagship-seo' ),
	),
	'schema.tpl-job-posting.fields.title.label'           => array(
		'label' => __( 'What is the job called?', 'flagship-seo' ),
		'help'  => __( 'Enter the official job title.', 'flagship-seo' ),
	),
	'schema.tpl-job-posting.fields.description.label'     => array(
		'label' => __( 'What does the job involve?', 'flagship-seo' ),
		'help'  => __( 'Describe the main duties and requirements.', 'flagship-seo' ),
	),
	'schema.tpl-job-posting.fields.date_posted.label'     => array(
		'label' => __( 'When was the job posted?', 'flagship-seo' ),
		'help'  => __( 'Enter the date this listing went live.', 'flagship-seo' ),
	),
	'schema.tpl-job-posting.fields.organization.label'    => array(
		'label' => __( 'Who is hiring?', 'flagship-seo' ),
		'help'  => __( 'Enter the company or organization name.', 'flagship-seo' ),
	),
	'schema.tpl-job-posting.fields.locality.label'        => array(
		'label' => __( 'Where is the job?', 'flagship-seo' ),
		'help'  => __( 'Enter the city where this position is based.', 'flagship-seo' ),
	),
	'schema.tpl-job-posting.fields.employment_type.label' => array(
		'label' => __( 'Is it full time, part time or something else?', 'flagship-seo' ),
		'help'  => __( 'Pick the type that fits best.', 'flagship-seo' ),
	),
	'schema.tpl-how-to.fields.name.label'                 => array(
		'label' => __( 'What is this guide called?', 'flagship-seo' ),
		'help'  => __( 'Enter the title of your how-to guide.', 'flagship-seo' ),
	),
	'schema.tpl-how-to.fields.description.label'          => array(
		'label' => __( 'What will people learn?', 'flagship-seo' ),
		'help'  => __( 'Give a short summary of the outcome.', 'flagship-seo' ),
	),
	'schema.tpl-how-to.fields.steps.label'                => array(
		'label' => __( 'What are the steps?', 'flagship-seo' ),
		'help'  => __( 'One step per line, in order.', 'flagship-seo' ),
	),
	'schema.tpl-course.fields.name.label'                 => array(
		'label' => __( 'What is the course called?', 'flagship-seo' ),
		'help'  => __( 'Enter the full name of the course.', 'flagship-seo' ),
	),
	'schema.tpl-course.fields.description.label'          => array(
		'label' => __( 'What will people learn?', 'flagship-seo' ),
		'help'  => __( 'Describe what students gain from this course.', 'flagship-seo' ),
	),
	'schema.tpl-course.fields.provider.label'             => array(
		'label' => __( 'Who provides the course?', 'flagship-seo' ),
		'help'  => __( 'Enter the school or organization name.', 'flagship-seo' ),
	),
	'schema.tpl-course.fields.url.label'                  => array(
		'label' => __( 'Where can people find the course?', 'flagship-seo' ),
		'help'  => __( 'Link to the course page on your site or another site.', 'flagship-seo' ),
	),
	'schema.tpl-book.fields.name.label'                   => array(
		'label' => __( 'What is the book called?', 'flagship-seo' ),
		'help'  => __( 'Enter the full title of the book.', 'flagship-seo' ),
	),
	'schema.tpl-book.fields.author.label'                 => array(
		'label' => __( 'Who wrote it?', 'flagship-seo' ),
		'help'  => __( 'Enter the author\'s full name.', 'flagship-seo' ),
	),
	'schema.tpl-book.fields.isbn.label'                   => array(
		'label' => __( 'What is its ISBN?', 'flagship-seo' ),
		'help'  => __( 'The number on the back of the book.', 'flagship-seo' ),
	),
	'schema.tpl-book.fields.url.label'                    => array(
		'label' => __( 'Where can people find it?', 'flagship-seo' ),
		'help'  => __( 'Link to a page where people can buy or learn more.', 'flagship-seo' ),
	),
	'schema.tpl-podcast.fields.name.label'                => array(
		'label' => __( 'What is the podcast called?', 'flagship-seo' ),
		'help'  => __( 'Enter the full name of your show.', 'flagship-seo' ),
	),
	'schema.tpl-podcast.fields.description.label'         => array(
		'label' => __( 'What is it about?', 'flagship-seo' ),
		'help'  => __( 'Give a short summary of the show.', 'flagship-seo' ),
	),
	'schema.tpl-podcast.fields.url.label'                 => array(
		'label' => __( 'Where can people listen?', 'flagship-seo' ),
		'help'  => __( 'Link to your podcast page or episode listing.', 'flagship-seo' ),
	),
	'schema.tpl-dataset.fields.name.label'                => array(
		'label' => __( 'What is the data set called?', 'flagship-seo' ),
		'help'  => __( 'Enter the name people see for this collection.', 'flagship-seo' ),
	),
	'schema.tpl-dataset.fields.description.label'         => array(
		'label' => __( 'What does it contain?', 'flagship-seo' ),
		'help'  => __( 'Describe what data is inside in one or two sentences.', 'flagship-seo' ),
	),
	'schema.tpl-dataset.fields.url.label'                 => array(
		'label' => __( 'Where can people download it?', 'flagship-seo' ),
		'help'  => __( 'Add the full link to the download page or file.', 'flagship-seo' ),
	),
	'schema.tpl-dataset.fields.license.label'             => array(
		'label' => __( 'What licence applies?', 'flagship-seo' ),
		'help'  => __( 'Add a link to the licence page so people can read the terms.', 'flagship-seo' ),
	),
	'schema.tpl-recipe.fields.name.label'                 => array(
		'label' => __( 'What is the dish called?', 'flagship-seo' ),
		'help'  => __( 'Enter the name of the recipe.', 'flagship-seo' ),
	),
	'schema.tpl-recipe.fields.ingredients.label'          => array(
		'label' => __( 'What ingredients do you need?', 'flagship-seo' ),
		'help'  => __( 'List each ingredient on its own line.', 'flagship-seo' ),
	),
	'schema.tpl-recipe.fields.instructions.label'         => array(
		'label' => __( 'What are the cooking steps?', 'flagship-seo' ),
		'help'  => __( 'Write one step per line, in order from first to last.', 'flagship-seo' ),
	),
	'schema.tpl-recipe.fields.prep_time.label'            => array(
		'label' => __( 'How long does preparation take?', 'flagship-seo' ),
		'help'  => __( 'Give an example like 30 minutes or the short form PT30M.', 'flagship-seo' ),
	),
	'schema.tpl-recipe.fields.cook_time.label'            => array(
		'label' => __( 'How long does cooking take?', 'flagship-seo' ),
		'help'  => __( 'Enter the active cooking time only, not prep time.', 'flagship-seo' ),
	),
	'schema.tpl-recipe.fields.description.label'          => array(
		'label' => __( 'What should people know about this dish?', 'flagship-seo' ),
		'help'  => __( 'Add a short summary that makes the dish sound appealing.', 'flagship-seo' ),
	),
	'schema.tpl-video-object.fields.name.label'           => array(
		'label' => __( 'What is the video called?', 'flagship-seo' ),
		'help'  => __( 'Enter the title of the video.', 'flagship-seo' ),
	),
	'schema.tpl-video-object.fields.description.label'    => array(
		'label' => __( 'What is the video about?', 'flagship-seo' ),
		'help'  => __( 'Write a short summary of what the video covers.', 'flagship-seo' ),
	),
	'schema.tpl-video-object.fields.thumbnail_url.label'  => array(
		'label' => __( 'Add a link to a picture for the video', 'flagship-seo' ),
		'help'  => __( 'Paste the full URL of an image that represents the video.', 'flagship-seo' ),
	),
	'schema.tpl-video-object.fields.upload_date.label'    => array(
		'label' => __( 'When was it published?', 'flagship-seo' ),
		'help'  => __( 'Enter the date in YYYY-MM-DD format, like 2024-03-15.', 'flagship-seo' ),
	),
	'schema.tpl-video-object.fields.content_url.label'    => array(
		'label' => __( 'Where can people watch it?', 'flagship-seo' ),
		'help'  => __( 'Add the full link to the page or player where the video lives.', 'flagship-seo' ),
	),
	'schema.tpl-video-object.fields.duration.label'       => array(
		'label' => __( 'How long is the video?', 'flagship-seo' ),
		'help'  => __( 'Use the short form like PT2M30S for two and a half minutes.', 'flagship-seo' ),
	),
	'schema.tpl-service.fields.name.label'                => array(
		'label' => __( 'What is the service called?', 'flagship-seo' ),
		'help'  => __( 'Enter the name you give to this service.', 'flagship-seo' ),
	),
	'schema.tpl-service.fields.description.label'         => array(
		'label' => __( 'What does it include?', 'flagship-seo' ),
		'help'  => __( 'Describe what the service covers in plain words.', 'flagship-seo' ),
	),
	'schema.tpl-service.fields.provider.label'            => array(
		'label' => __( 'Who provides it?', 'flagship-seo' ),
		'help'  => __( 'Enter the name of the business or person offering this service.', 'flagship-seo' ),
	),
	'schema.tpl-service.fields.area.label'                => array(
		'label' => __( 'Where is it available?', 'flagship-seo' ),
		'help'  => __( 'List a city, region, or say worldwide if it applies everywhere.', 'flagship-seo' ),
	),
	'schema.tpl-product.fields.name.label'                => array(
		'label' => __( 'What is the product called?', 'flagship-seo' ),
		'help'  => __( 'Enter the name of the product as it appears on the page.', 'flagship-seo' ),
	),
	'schema.tpl-product.fields.description.label'         => array(
		'label' => __( 'What is it?', 'flagship-seo' ),
		'help'  => __( 'Write a short description of what the product does or is.', 'flagship-seo' ),
	),
	'schema.tpl-product.fields.brand.label'               => array(
		'label' => __( 'What brand is it?', 'flagship-seo' ),
		'help'  => __( 'Enter the brand or manufacturer name.', 'flagship-seo' ),
	),
	'schema.tpl-product.fields.price.label'               => array(
		'label' => __( 'What is the price?', 'flagship-seo' ),
		'help'  => __( 'Leave blank if you do not have a real price to show.', 'flagship-seo' ),
	),
	'schema.tpl-product.fields.currency.label'            => array(
		'label' => __( 'Which currency is the price in?', 'flagship-seo' ),
		'help'  => __( 'Use a three-letter code like USD or EUR.', 'flagship-seo' ),
	),
	'schema.tpl-software-application.fields.name.label'   => array(
		'label' => __( 'What is the app called?', 'flagship-seo' ),
		'help'  => __( 'Enter the name people use for this app or tool.', 'flagship-seo' ),
	),
	'schema.tpl-software-application.fields.description.label' => array(
		'label' => __( 'What does it do?', 'flagship-seo' ),
		'help'  => __( 'Describe what the app helps people do in one or two sentences.', 'flagship-seo' ),
	),
	'schema.tpl-software-application.fields.category.label' => array(
		'label' => __( 'What kind of app is it?', 'flagship-seo' ),
		'help'  => __( 'Give a plain example like a photo editor or a note tool.', 'flagship-seo' ),
	),
	'schema.tpl-software-application.fields.operating_system.label' => array(
		'label' => __( 'Which systems does it run on?', 'flagship-seo' ),
		'help'  => __( 'Give examples like Windows, macOS, Android or iOS.', 'flagship-seo' ),
	),
	'schema.tpl-software-application.fields.url.label'    => array(
		'label' => __( 'Where can people get it?', 'flagship-seo' ),
		'help'  => __( 'Add the full link to the download or info page.', 'flagship-seo' ),
	),
	'schema.applied'                                      => array( 'label' => __( 'Updated the page details settings.', 'flagship-seo' ) ),
	'schema.advanced'                                     => array( 'label' => __( 'Advanced options', 'flagship-seo' ) ),
	'schema.map-using'                                    => array(
		/* translators: %s: custom field name. */
		'label' => __( 'Using custom field: %s', 'flagship-seo' ),
	),
	'schema.tpl-auto-using'                               => array(
		/* translators: %s: template name. */
		'label' => __( 'This page will use the %s details automatically.', 'flagship-seo' ),
	),
	'schema.wizard-extra'                                 => array( 'label' => __( 'When you pick a kind of page, the editor asks a few easy questions only for that kind, such as the date and place for an event or the ingredients for a recipe.', 'flagship-seo' ) ),
);
