<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

return array(
	'analysis.switch'                  => array(
		'label' => __( 'Page checks', 'flagship-seo' ),
		'help'  => __( 'Check saved pages for possible improvements.', 'flagship-seo' ),
	),
	'analysis.scan'                    => array( 'label' => __( 'Checked a saved page and updated its suggestions.', 'flagship-seo' ) ),
	'analysis.heading'                 => array(
		'label' => __( 'Page checks', 'flagship-seo' ),
	),
	'analysis.about'                   => array(
		'label' => __( 'Save your changes before checking. We review the public page when available and use the saved text for drafts. These suggestions are estimates.', 'flagship-seo' ),
	),
	'analysis.run'                     => array(
		'label' => __( 'Analyze now', 'flagship-seo' ),
	),
	'analysis.refresh'                 => array(
		'label' => __( 'Refresh results', 'flagship-seo' ),
	),
	'analysis.error'                   => array(
		'label' => __( 'We could not update the results. Refresh the editor and try again.', 'flagship-seo' ),
	),
	'analysis.pending'                 => array(
		'label' => __( 'Your page is waiting to be checked. Results will appear here when the check finishes.', 'flagship-seo' ),
	),
	'analysis.unavailable'             => array(
		'label' => __( 'Content unavailable', 'flagship-seo' ),
	),
	'analysis.seo'                     => array(
		'label' => __( 'How people find your page', 'flagship-seo' ),
	),
	'analysis.readability'             => array(
		'label' => __( 'How easy it is to read', 'flagship-seo' ),
	),
	'analysis.structure'               => array(
		'label' => __( 'Writing hints, not ranking factors', 'flagship-seo' ),
	),
	'analysis.ignored'                 => array(
		'label' => __( 'Ignored on this post', 'flagship-seo' ),
	),
	'analysis.restore'                 => array(
		'label' => __( 'Check again next time', 'flagship-seo' ),
	),
	'analysis.ignore'                  => array(
		'label' => __( 'Ignore for this page', 'flagship-seo' ),
	),
	'analysis.last'                    => array(
		/* translators: %s: Date and time. */
		'label' => __( 'Last checked %s', 'flagship-seo' ),
	),
	'analysis.total'                   => array(
		/* translators: %d: Number of suggestions. */
		'label' => __( '%d things to improve', 'flagship-seo' ),
	),
	'analysis.one'                     => array(
		'label' => __( '1 thing to improve', 'flagship-seo' ),
	),
	'analysis.zero'                    => array(
		'label' => __( 'No problems found in the checks we could run.', 'flagship-seo' ),
	),
	'analysis.keep'                    => array(
		'label' => __( 'No change needed.', 'flagship-seo' ),
	),
	'analysis.legacy'                  => array(
		'label' => __( 'Run the check again for the latest details.', 'flagship-seo' ),
	),
	'analysis.generic'                 => array(
		'label' => __( 'Review this part of your page.', 'flagship-seo' ),
	),
	'analysis.generic-why'             => array(
		'label' => __( 'A clear page helps readers find the information they need.', 'flagship-seo' ),
	),
	'analysis.generic-fix'             => array(
		'label' => __( 'Open this page and run the checks again.', 'flagship-seo' ),
	),
	'analysis.title-length'            => array(
		'summary'  => __( 'The title is unusually short or long.', 'flagship-seo' ),
		'impact'   => __( 'People may miss important details in search results.', 'flagship-seo' ),
		'label'    => __( 'Check the length of the page title', 'flagship-seo' ),
		'help'     => __( 'Your page title is too long ({n} characters).', 'flagship-seo' ),
		'why'      => __( 'Google may cut it off in search results.', 'flagship-seo' ),
		'fix'      => __( 'Try shortening it to about 60 characters.', 'flagship-seo' ),
		'passed'   => __( 'Your title fits the suggested length ({n} characters).', 'flagship-seo' ),
		'short'    => __( 'Your page title is short ({n} characters).', 'flagship-seo' ),
		'shortwhy' => __( 'A vague title can make it hard to decide which result to open.', 'flagship-seo' ),
		'shortfix' => __( 'Name the topic in about 30 to 60 characters.', 'flagship-seo' ),
	),
	'analysis.description-length'      => array(
		'summary'  => __( 'The search description is unusually short or long.', 'flagship-seo' ),
		'impact'   => __( 'People may miss important details in search results.', 'flagship-seo' ),
		'label'    => __( 'Check the length of the search description', 'flagship-seo' ),
		'help'     => __( 'Your search description is too long ({n} characters).', 'flagship-seo' ),
		'why'      => __( 'Search engines may cut off your main point.', 'flagship-seo' ),
		'fix'      => __( 'Try shortening it to about 155 characters.', 'flagship-seo' ),
		'passed'   => __( 'Your description fits the suggested length ({n} characters).', 'flagship-seo' ),
		'short'    => __( 'Your search description is short ({n} characters).', 'flagship-seo' ),
		'shortwhy' => __( 'People may not know what they will find.', 'flagship-seo' ),
		'shortfix' => __( 'Summarize the main benefit in about 120 to 155 characters.', 'flagship-seo' ),
	),
	'analysis.keyphrase'               => array(
		'label' => __( 'Choose a main phrase', 'flagship-seo' ),
		'help'  => __( 'You have not chosen a main phrase.', 'flagship-seo' ),
		'why'   => __( 'We need one to check how clearly your page covers its topic.', 'flagship-seo' ),
		'fix'   => __( 'Enter the words a reader might search for under Main topic words and save.', 'flagship-seo' ),
	),
	'analysis.keyphrase-title'         => array(
		'summary' => __( 'The search title omits the main phrase.', 'flagship-seo' ),
		'label'   => __( 'Review the main phrase in your search title', 'flagship-seo' ),
		'help'    => __( 'We did not find your main phrase in your search title.', 'flagship-seo' ),
		'why'     => __( 'People look for familiar words when choosing a result.', 'flagship-seo' ),
		'fix'     => __( 'Use the main phrase in the title if it fits naturally.', 'flagship-seo' ),
		'passed'  => __( 'We found your main phrase in your search title.', 'flagship-seo' ),
	),
	'analysis.keyphrase-description'   => array(
		'summary' => __( 'The description omits the main phrase.', 'flagship-seo' ),
		'label'   => __( 'Review the main phrase in your search description', 'flagship-seo' ),
		'help'    => __( 'We did not find your main phrase in your search description.', 'flagship-seo' ),
		'why'     => __( 'Readers use the summary to judge whether a page answers their question.', 'flagship-seo' ),
		'fix'     => __( 'Work the main phrase naturally into the summary.', 'flagship-seo' ),
		'passed'  => __( 'We found your main phrase in your search description.', 'flagship-seo' ),
	),
	'analysis.keyphrase-slug'          => array(
		'summary' => __( 'The address omits the main phrase.', 'flagship-seo' ),
		'label'   => __( 'Review the main phrase in the page address', 'flagship-seo' ),
		'help'    => __( 'We did not find your main phrase in the page address.', 'flagship-seo' ),
		'why'     => __( 'A clear address gives people a clue about the page.', 'flagship-seo' ),
		'fix'     => __( 'Before publishing, choose a short address about your topic. Keep existing links working if you change it later.', 'flagship-seo' ),
		'passed'  => __( 'We found your main phrase in the page address.', 'flagship-seo' ),
	),
	'analysis.keyphrase-intro'         => array(
		'summary' => __( 'The first paragraph omits the main phrase.', 'flagship-seo' ),
		'label'   => __( 'Review the main phrase in the first paragraph', 'flagship-seo' ),
		'help'    => __( 'We did not find your main phrase in the first paragraph.', 'flagship-seo' ),
		'why'     => __( 'Readers decide quickly whether to keep reading.', 'flagship-seo' ),
		'fix'     => __( 'Introduce the topic in your opening lines.', 'flagship-seo' ),
		'passed'  => __( 'We found your main phrase in the first paragraph.', 'flagship-seo' ),
	),
	'analysis.keyphrase-subheading'    => array(
		'summary' => __( 'No section heading mentions the main phrase.', 'flagship-seo' ),
		'label'   => __( 'Review the main phrase in any section heading', 'flagship-seo' ),
		'help'    => __( 'We did not find your main phrase in any section heading.', 'flagship-seo' ),
		'why'     => __( 'Readers scan headings to find what they need.', 'flagship-seo' ),
		'fix'     => __( 'Use the phrase in a heading only if it describes that section.', 'flagship-seo' ),
		'passed'  => __( 'We found your main phrase in any section heading.', 'flagship-seo' ),
	),
	'analysis.keyphrase-alt'           => array(
		'summary' => __( 'No picture description mentions the main phrase.', 'flagship-seo' ),
		'label'   => __( 'Review the main phrase in any picture description', 'flagship-seo' ),
		'help'    => __( 'We did not find your main phrase in any picture description.', 'flagship-seo' ),
		'why'     => __( 'People who cannot see a picture rely on its description.', 'flagship-seo' ),
		'fix'     => __( 'Use the phrase only if it describes the picture accurately. Leave decorative pictures blank.', 'flagship-seo' ),
		'passed'  => __( 'We found your main phrase in any picture description.', 'flagship-seo' ),
	),
	'analysis.keyphrase-density'       => array(
		'summary' => __( 'The main phrase is missing from the page text.', 'flagship-seo' ),
		'label'   => __( 'Review use of the main phrase', 'flagship-seo' ),
		/* translators: Keep the replacement codes unchanged. */
		'help'    => __( 'Your main phrase appears {n} times in {total} words ({rate}%).', 'flagship-seo' ),
		'why'     => __( 'Consistent wording can help readers recognize the topic.', 'flagship-seo' ),
		'fix'     => __( 'Use the phrase naturally. There is no required percentage.', 'flagship-seo' ),
	),
	'analysis.keyphrase-stuffing'      => array(
		'summary' => __( 'The main phrase appears often.', 'flagship-seo' ),
		'label'   => __( 'Check for repeated phrases', 'flagship-seo' ),
		'help'    => __( 'Your main phrase appears often.', 'flagship-seo' ),
		'why'     => __( 'Repeating the same words can sound forced.', 'flagship-seo' ),
		'fix'     => __( 'Read the passage aloud and remove repetitions that add nothing.', 'flagship-seo' ),
		'passed'  => __( 'Your main phrase does not appear too often.', 'flagship-seo' ),
	),
	'analysis.h1'                      => array(
		'summary'  => __( 'Check the main heading. We found none or more than one.', 'flagship-seo' ),
		'label'    => __( 'Check the main heading', 'flagship-seo' ),
		'help'     => __( 'We found {n} main headings.', 'flagship-seo' ),
		'why'      => __( 'One clear heading tells readers what the whole page is about.', 'flagship-seo' ),
		'fix'      => __( 'Keep just one main heading. Check whether the theme adds one too.', 'flagship-seo' ),
		'passed'   => __( 'We found one main heading.', 'flagship-seo' ),
		'short'    => __( 'We could not find a main heading.', 'flagship-seo' ),
		'shortfix' => __( 'Add a main heading with the page title or turn it on in your page layout.', 'flagship-seo' ),
	),
	'analysis.heading-levels'          => array(
		'summary' => __( 'Some headings skip a level.', 'flagship-seo' ),
		'label'   => __( 'Check the order of headings', 'flagship-seo' ),
		'help'    => __( 'Your headings skip levels in {n} places.', 'flagship-seo' ),
		'why'     => __( 'Skipped levels make the page harder to navigate with a screen reader.', 'flagship-seo' ),
		'fix'     => __( 'Move down one level at a time, for example from Heading 2 to Heading 3.', 'flagship-seo' ),
		'passed'  => __( 'Your headings follow a clear order.', 'flagship-seo' ),
	),
	'analysis.image-alt'               => array(
		'summary' => __( 'Some pictures have no description field.', 'flagship-seo' ),
		'label'   => __( 'Review missing picture descriptions', 'flagship-seo' ),
		'help'    => __( 'Pictures without a description field: {n}.', 'flagship-seo' ),
		'why'     => __( 'People using a screen reader may miss what a picture shows.', 'flagship-seo' ),
		'fix'     => __( 'Describe pictures that explain something. Mark purely decorative pictures as decorative.', 'flagship-seo' ),
		'passed'  => __( 'We found no missing picture description fields.', 'flagship-seo' ),
	),
	'analysis.internal-links'          => array(
		'label' => __( 'Links to your own pages', 'flagship-seo' ),
		'help'  => __( 'Links to other pages on this site: {n}.', 'flagship-seo' ),
		'why'   => __( 'Related links help visitors keep exploring.', 'flagship-seo' ),
		'fix'   => __( 'Link to another page if it helps the reader take the next step.', 'flagship-seo' ),
	),
	'analysis.external-links'          => array(
		'label' => __( 'Links to other sites', 'flagship-seo' ),
		'help'  => __( 'Links to other sites: {n}.', 'flagship-seo' ),
		'why'   => __( 'Readers can use these links to check your sources.', 'flagship-seo' ),
		'fix'   => __( 'Link to a reliable source when it supports a claim.', 'flagship-seo' ),
	),
	'analysis.mixed-content'           => array(
		'summary' => __( 'Some files use an insecure connection.', 'flagship-seo' ),
		'label'   => __( 'Check for insecure files', 'flagship-seo' ),
		'help'    => __( 'Files requested over an insecure connection: {n}.', 'flagship-seo' ),
		'why'     => __( 'Browsers may block these files and leave gaps on your page.', 'flagship-seo' ),
		'fix'     => __( 'Update the file addresses to start with https:// where supported.', 'flagship-seo' ),
		'passed'  => __( 'We found no insecure files on a secure page.', 'flagship-seo' ),
	),
	'analysis.thin-content'            => array(
		'summary' => __( 'The page has fewer than 300 words.', 'flagship-seo' ),
		'label'   => __( 'Review short pages', 'flagship-seo' ),
		'help'    => __( 'Your page has only {n} visible words.', 'flagship-seo' ),
		'why'     => __( 'A short page may leave important questions unanswered.', 'flagship-seo' ),
		'fix'     => __( 'Check that visitors get a complete answer. Only add useful details.', 'flagship-seo' ),
		'passed'  => __( 'We counted {n} visible words.', 'flagship-seo' ),
	),
	'analysis.featured-width'          => array(
		'summary' => __( 'The main picture is narrower than 1,200 pixels.', 'flagship-seo' ),
		'label'   => __( 'Review the main picture size', 'flagship-seo' ),
		'help'    => __( 'Your main picture is {n} pixels wide.', 'flagship-seo' ),
		'why'     => __( 'Small pictures can look blurry in large previews.', 'flagship-seo' ),
		'fix'     => __( 'Choose a picture at least 1,200 pixels wide.', 'flagship-seo' ),
		'passed'  => __( 'Your main picture is wide enough for large previews ({n} pixels).', 'flagship-seo' ),
		'unknown' => __( 'We could not measure a main picture.', 'flagship-seo' ),
	),
	'analysis.duplicate-title'         => array(
		'summary' => __( 'Another page uses this search title.', 'flagship-seo' ),
		'label'   => __( 'Check for repeated search titles', 'flagship-seo' ),
		'help'    => __( 'Another published page has the same search title.', 'flagship-seo' ),
		'why'     => __( 'Readers may have trouble telling the two results apart.', 'flagship-seo' ),
		'fix'     => __( 'Write a title that explains what makes this page different.', 'flagship-seo' ),
		'passed'  => __( 'We found no other checked page with this title.', 'flagship-seo' ),
		'unknown' => __( 'There is no title to compare.', 'flagship-seo' ),
	),
	'analysis.duplicate-description'   => array(
		'summary' => __( 'Another page uses this search description.', 'flagship-seo' ),
		'label'   => __( 'Check for repeated search descriptions', 'flagship-seo' ),
		'help'    => __( 'Another published page has the same search description.', 'flagship-seo' ),
		'why'     => __( 'Readers may have trouble telling the two results apart.', 'flagship-seo' ),
		'fix'     => __( 'Write a description that explains what makes this page different.', 'flagship-seo' ),
		'passed'  => __( 'We found no other checked page with this description.', 'flagship-seo' ),
		'unknown' => __( 'There is no description to compare.', 'flagship-seo' ),
	),
	'analysis.readability-language'    => array(
		'label' => __( 'Language check', 'flagship-seo' ),
		'help'  => __( 'We skipped the reading checks because the page language is not English.', 'flagship-seo' ),
		'why'   => __( 'Our reading estimates currently work only for English.', 'flagship-seo' ),
		'fix'   => __( 'Check the page language and read the page aloud to review it yourself.', 'flagship-seo' ),
	),
	'analysis.readability-prose'       => array(
		'label' => __( 'Reading check', 'flagship-seo' ),
		'help'  => __( 'We could not find sentences to check.', 'flagship-seo' ),
		'why'   => __( 'We need written sentences to estimate reading difficulty.', 'flagship-seo' ),
		'fix'   => __( 'Review any pictures or videos and add a written summary if helpful.', 'flagship-seo' ),
	),
	'analysis.flesch'                  => array(
		'summary' => __( 'The text may be difficult to read.', 'flagship-seo' ),
		'label'   => __( 'Check reading difficulty', 'flagship-seo' ),
		'help'    => __( 'Estimated reading ease: {n}.', 'flagship-seo' ),
		'why'     => __( 'A score below 60 can mean readers need more time to understand the text.', 'flagship-seo' ),
		'fix'     => __( 'Try shorter sentences and familiar words.', 'flagship-seo' ),
	),
	'analysis.sentence-length'         => array(
		'summary' => __( 'Sentences average more than 20 words.', 'flagship-seo' ),
		'label'   => __( 'Review sentence length', 'flagship-seo' ),
		'help'    => __( 'Your sentences average {n} words.', 'flagship-seo' ),
		'why'     => __( 'Long sentences can hide the main point.', 'flagship-seo' ),
		'fix'     => __( 'Split longer sentences and aim for an average of about 20 words or fewer.', 'flagship-seo' ),
	),
	'analysis.long-paragraphs'         => array(
		'summary' => __( 'Some paragraphs are over 150 words.', 'flagship-seo' ),
		'label'   => __( 'Review long paragraphs', 'flagship-seo' ),
		'help'    => __( 'Paragraphs longer than 150 words: {n}.', 'flagship-seo' ),
		'why'     => __( 'Large blocks of text can be hard to read on a phone.', 'flagship-seo' ),
		'fix'     => __( 'Start a new paragraph when the idea changes.', 'flagship-seo' ),
	),
	'analysis.passive-voice'           => array(
		'summary' => __( 'Some sentences may hide who is acting.', 'flagship-seo' ),
		'label'   => __( 'Make actions clear', 'flagship-seo' ),
		'help'    => __( 'In {n} of {total} sentences, it may be unclear who did something.', 'flagship-seo' ),
		'why'     => __( 'Readers follow instructions more easily when they know who acts.', 'flagship-seo' ),
		'fix'     => __( 'Try naming the person first, as in "Sam planted the seeds."', 'flagship-seo' ),
	),
	'analysis.transition-words'        => array(
		'summary' => __( 'Few sentences use connecting words.', 'flagship-seo' ),
		'label'   => __( 'Connect ideas', 'flagship-seo' ),
		'help'    => __( 'We found connecting words in {n} of {total} sentences.', 'flagship-seo' ),
		'why'     => __( 'Readers may miss how one idea leads to the next.', 'flagship-seo' ),
		'fix'     => __( 'Try words like "because" or "however" where a connection needs explaining.', 'flagship-seo' ),
	),
	'analysis.sentence-starts'         => array(
		'summary' => __( 'Several sentences start the same way.', 'flagship-seo' ),
		'label'   => __( 'Vary sentence openings', 'flagship-seo' ),
		'help'    => __( 'Groups of three or more sentences starting with the same word: {n}.', 'flagship-seo' ),
		'why'     => __( 'Repetition can distract from the point.', 'flagship-seo' ),
		'fix'     => __( 'Change the opening of a sentence unless the repetition is deliberate.', 'flagship-seo' ),
	),
	'analysis.filler-words'            => array(
		'summary' => __( 'Some words may add little meaning.', 'flagship-seo' ),
		'label'   => __( 'Look for unnecessary words', 'flagship-seo' ),
		'help'    => __( 'Possible extra words or phrases: {n}.', 'flagship-seo' ),
		'why'     => __( 'Extra words can bury the main idea.', 'flagship-seo' ),
		'fix'     => __( 'Remove phrases that do not change the meaning.', 'flagship-seo' ),
	),
	'analysis.subheading-distribution' => array(
		'summary' => __( 'A section runs over 300 words without a heading.', 'flagship-seo' ),
		'label'   => __( 'Review long sections', 'flagship-seo' ),
		'help'    => __( 'The longest stretch without a heading is {n} words.', 'flagship-seo' ),
		'why'     => __( 'Readers can lose their place in long sections.', 'flagship-seo' ),
		'fix'     => __( 'Break sections over 300 words into shorter parts with helpful headings.', 'flagship-seo' ),
	),
	'analysis.structure-answer'        => array(
		'label'  => __( 'Check for a short opening answer', 'flagship-seo' ),
		'help'   => __( 'We did not spot a short opening answer.', 'flagship-seo' ),
		'why'    => __( 'A direct answer helps visitors decide whether to read on.', 'flagship-seo' ),
		'fix'    => __( 'Try answering the main question in the first paragraph.', 'flagship-seo' ),
		'passed' => __( 'We spotted a short opening answer.', 'flagship-seo' ),
	),
	'analysis.structure-questions'     => array(
		'label'  => __( 'Check for a heading phrased as a question', 'flagship-seo' ),
		'help'   => __( 'We did not spot a heading phrased as a question.', 'flagship-seo' ),
		'why'    => __( 'A familiar question can make the answer easier to spot.', 'flagship-seo' ),
		'fix'    => __( 'Use a question as a heading when it suits the topic.', 'flagship-seo' ),
		'passed' => __( 'We spotted a heading phrased as a question.', 'flagship-seo' ),
	),
	'analysis.structure-lists'         => array(
		'label'  => __( 'Check for a list or table', 'flagship-seo' ),
		'help'   => __( 'We did not spot a list or table.', 'flagship-seo' ),
		'why'    => __( 'Lists help readers follow steps or compare options.', 'flagship-seo' ),
		'fix'    => __( 'Use a list for steps or a table for comparisons when helpful.', 'flagship-seo' ),
		'passed' => __( 'We spotted a list or table.', 'flagship-seo' ),
	),
	'analysis.structure-author'        => array(
		'label'  => __( 'Check for a visible writer name', 'flagship-seo' ),
		'help'   => __( 'We did not spot a visible writer name.', 'flagship-seo' ),
		'why'    => __( 'Readers may want to know who wrote the page.', 'flagship-seo' ),
		'fix'    => __( 'Show the writer name if it helps readers judge the advice.', 'flagship-seo' ),
		'passed' => __( 'We spotted a visible writer name.', 'flagship-seo' ),
	),
	'analysis.structure-dates'         => array(
		'label'  => __( 'Check for a visible date', 'flagship-seo' ),
		'help'   => __( 'We did not spot a visible date.', 'flagship-seo' ),
		'why'    => __( 'A date helps readers judge whether information is current.', 'flagship-seo' ),
		'fix'    => __( 'Show when the page was published or updated if timing matters.', 'flagship-seo' ),
		'passed' => __( 'We spotted a visible date.', 'flagship-seo' ),
	),
	'analysis.structure-sources'       => array(
		'label'  => __( 'Check for a reference or link to another site', 'flagship-seo' ),
		'help'   => __( 'We did not spot a reference or link to another site.', 'flagship-seo' ),
		'why'    => __( 'Sources let readers check facts for themselves.', 'flagship-seo' ),
		'fix'    => __( 'Link to the original source where a claim needs support.', 'flagship-seo' ),
		'passed' => __( 'We spotted a reference or link to another site.', 'flagship-seo' ),
	),
);
