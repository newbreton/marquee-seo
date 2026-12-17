<?php
/**
 * Readability heuristics by primary language subtag.
 *
 * @package FlagshipSEO
 */

return array(
	'en' => array(
		'transitions' => array( 'also', 'although', 'as a result', 'because', 'but', 'consequently', 'finally', 'first', 'for example', 'for instance', 'furthermore', 'however', 'in addition', 'in contrast', 'instead', 'meanwhile', 'moreover', 'nevertheless', 'next', 'otherwise', 'similarly', 'so', 'then', 'therefore', 'while', 'yet' ),
		'fillers'     => array( 'actually', 'basically', 'certainly', 'just', 'literally', 'quite', 'really', 'simply', 'somewhat', 'very', 'in order to', 'at this point in time', 'it is important to note that' ),
		'passive'     => '/\b(?:am|is|are|was|were|be|being|been)\s+(?:\w+ly\s+)?(?:[a-z]+ed|built|bought|chosen|done|drawn|found|given|grown|held|kept|known|made|read|seen|sent|shown|sold|taken|told|written)\b/i',
		'syllables'   => '/[aeiouy]+/i',
		'silent_end'  => '/(?:[^aeiouy]es|[^aeiouyl]e|[^td]ed)$/i',
		'sentence'    => '/(?<=[.!?])(?:["”’\x27)]*)\s+/u',
		'flesch'      => array( 206.835, 1.015, 84.6 ),
	),
);
