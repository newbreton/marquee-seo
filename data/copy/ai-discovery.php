<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'ai-discovery.switch'                 => array(
		'label' => __( 'AI tools', 'flagship-seo' ),
		'help'  => __( 'Ask AI tools to respect your choices and count visits from known AI robots. You get simple choices.', 'flagship-seo' ),
	),
	'ai-discovery.applied'                => array( 'label' => __( 'Updated the AI tools settings.', 'flagship-seo' ) ),
	'ai-discovery.page'                   => array( 'label' => __( 'AI tools', 'flagship-seo' ) ),
	'ai-discovery.intro'                  => array( 'label' => __( 'Choose whether AI tools may use your content. This adds simple rules to your {{robots.txt}} file.', 'flagship-seo' ) ),
	'ai-discovery.preset'                 => array(
		'label' => __( 'Do you want AI tools to use your content?', 'flagship-seo' ),
		'help'  => __( 'Pick one answer. The recommended choice lets search tools find your site without training on it.', 'flagship-seo' ),
		'why'   => __( 'These are polite requests that good tools follow. You can change them later.', 'flagship-seo' ),
	),
	'ai-discovery.choice-search'          => array( 'label' => __( 'Let AI search tools find my site, but do not let them train on it', 'flagship-seo' ) ),
	'ai-discovery.choice-allow'           => array( 'label' => __( 'Allow everything', 'flagship-seo' ) ),
	'ai-discovery.choice-block'           => array( 'label' => __( 'Block AI tools', 'flagship-seo' ) ),
	'ai-discovery.bots-title'             => array( 'label' => __( 'Which AI tools may visit', 'flagship-seo' ) ),
	'ai-discovery.bots-intro'             => array( 'label' => __( 'For advanced users: tick the tools allowed to read your pages. Changing the answer above updates these ticks. The preview below updates as you change them.', 'flagship-seo' ) ),
	'ai-discovery.robots-comment'         => array( 'label' => __( '# Flagship SEO rules for AI tools', 'flagship-seo' ) ),
	'ai-discovery.robots-preview'         => array( 'label' => __( 'Preview of the {{robots.txt}} file', 'flagship-seo' ) ),
	'ai-discovery.robots-preview-note'    => array( 'label' => __( 'Allowed tools follow your existing rules. This preview includes WordPress rules and updates as you change choices. A real file or server settings can change what visitors see.', 'flagship-seo' ) ),
	'ai-discovery.physical'               => array( 'label' => __( 'There is a real {{robots.txt}} file in your site folder. WordPress does not use these settings while that file exists. Remove it or edit it by hand.', 'flagship-seo' ) ),
	'ai-discovery.llms'                   => array(
		'label' => __( 'Add a guide file for AI tools ({{llms.txt}})', 'flagship-seo' ),
		'help'  => __( 'Creates a file listing the pages you marked as important, so AI tools that choose to read it can find them. It is off by default because no major search engine requires it.', 'flagship-seo' ),
		'why'   => __( 'Some AI tools look for this file, but none of the large search engines need it to find or list your pages.', 'flagship-seo' ),
	),
	'ai-discovery.card'                   => array( 'label' => __( 'Which robots visited your site', 'flagship-seo' ) ),
	'ai-discovery.card-intro'             => array( 'label' => __( 'Counts of known AI tools that asked for pages on your site in the last seven days. We count names only and never store visitor addresses.', 'flagship-seo' ) ),
	'ai-discovery.card-note'              => array( 'label' => __( 'Cached pages may not be counted, and a tool can pretend to be another name. Treat these counts as a rough guide.', 'flagship-seo' ) ),
	'ai-discovery.card-empty'             => array( 'label' => __( 'No AI tools have been counted yet. Check back after your site has had some visitors.', 'flagship-seo' ) ),
	'ai-discovery.visits'                 => array(
		/* translators: %d: number of visits. */
		'label' => __( '%d visits', 'flagship-seo' ),
	),
	'ai-discovery.wizard'                 => array(
		'label'   => __( 'Do you want AI tools to use your content?', 'flagship-seo' ),
		'help'    => __( 'Choose one answer. You can change it later under Technical > AI tools.', 'flagship-seo' ),
		'example' => __( 'We will add simple rules to your {{robots.txt}} file and turn on the visitor counter.', 'flagship-seo' ),
		'why'     => __( 'These choices only ask AI tools to respect your wishes. Good tools follow the rules; others may not.', 'flagship-seo' ),
	),
	'ai-discovery.bot-oai-searchbot'      => array(
		'label' => __( 'OpenAI search tool (OAI-SearchBot)', 'flagship-seo' ),
		'help'  => __( 'OpenAI tool that looks up pages to answer search questions.', 'flagship-seo' ),
	),
	'ai-discovery.bot-chatgpt-user'       => array(
		'label' => __( 'ChatGPT browsing (ChatGPT-User)', 'flagship-seo' ),
		'help'  => __( 'OpenAI tool that opens a page when someone asks ChatGPT about it.', 'flagship-seo' ),
	),
	'ai-discovery.bot-perplexitybot'      => array(
		'label' => __( 'Perplexity search (PerplexityBot)', 'flagship-seo' ),
		'help'  => __( 'Search tool that finds pages for Perplexity answers.', 'flagship-seo' ),
	),
	'ai-discovery.bot-perplexity-user'    => array(
		'label' => __( 'Perplexity browsing (Perplexity-User)', 'flagship-seo' ),
		'help'  => __( 'Tool that opens a page when someone asks Perplexity about it.', 'flagship-seo' ),
	),
	'ai-discovery.bot-claude-searchbot'   => array(
		'label' => __( 'Claude search tool (Claude-SearchBot)', 'flagship-seo' ),
		'help'  => __( 'Anthropic tool that finds pages for Claude search answers.', 'flagship-seo' ),
	),
	'ai-discovery.bot-claude-user'        => array(
		'label' => __( 'Claude browsing (Claude-User)', 'flagship-seo' ),
		'help'  => __( 'Anthropic tool that opens a page when someone asks Claude about it.', 'flagship-seo' ),
	),
	'ai-discovery.bot-gptbot'             => array(
		'label' => __( 'OpenAI training tool (GPTBot)', 'flagship-seo' ),
		'help'  => __( 'OpenAI tool that may copy pages to train its models.', 'flagship-seo' ),
	),
	'ai-discovery.bot-claudebot'          => array(
		'label' => __( 'Anthropic training tool (ClaudeBot)', 'flagship-seo' ),
		'help'  => __( 'Anthropic tool that may copy pages to train its models.', 'flagship-seo' ),
	),
	'ai-discovery.bot-google-extended'    => array(
		'label' => __( 'Google AI training (Google-Extended)', 'flagship-seo' ),
		'help'  => __( 'Controls whether Google may use your pages for its AI models. Google Search is not affected.', 'flagship-seo' ),
	),
	'ai-discovery.bot-applebot-extended'  => array(
		'label' => __( 'Apple AI training (Applebot-Extended)', 'flagship-seo' ),
		'help'  => __( 'Controls whether Apple may use your pages for its AI models.', 'flagship-seo' ),
	),
	'ai-discovery.bot-ccbot'              => array(
		'label' => __( 'Common {{crawl}} (CCBot)', 'flagship-seo' ),
		'help'  => __( 'Collects pages into a public set that many AI tools use for training.', 'flagship-seo' ),
	),
	'ai-discovery.bot-bytespider'         => array(
		'label' => __( 'ByteDance spider (Bytespider)', 'flagship-seo' ),
		'help'  => __( 'Tool from ByteDance that gathers pages for its services.', 'flagship-seo' ),
	),
	'ai-discovery.bot-meta-externalagent' => array(
		'label' => __( 'Meta AI tool (Meta-ExternalAgent)', 'flagship-seo' ),
		'help'  => __( 'Meta tool that may copy pages for its AI features.', 'flagship-seo' ),
	),
	'ai-discovery.bot-amazonbot'          => array(
		'label' => __( 'Amazon tool (Amazonbot)', 'flagship-seo' ),
		'help'  => __( 'Amazon tool that may gather pages for its services.', 'flagship-seo' ),
	),
);
