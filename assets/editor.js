/* global wp */
(function () {
	'use strict';

	const selector = '[data-mrqseo-editor]';
	const panels = new WeakMap();
	const titleToken = 'MRQSEO_EDITOR_SOURCE_TITLE';

	function sourceTitle(panel) {
		if (panel.dataset.objectType === 'term') {
			return document.getElementById('name')?.value ?? panel.dataset.sourceTitle;
		}
		const editor = wp.data.select('core/editor');
		const blockTitle = editor?.getEditedPostAttribute?.('title');
		if (typeof blockTitle === 'string') {
			return blockTitle;
		}
		return document.getElementById('title')?.value ?? panel.dataset.sourceTitle;
	}

	function mount(panel) {
		if (panels.has(panel)) {
			return;
		}

		const title = panel.querySelector('#mrqseo-editor-title');
		const description = panel.querySelector('#mrqseo-editor-description');
		const canonical = panel.querySelector('#mrqseo-editor-canonical');
		const keyphrases = panel.querySelector('#mrqseo-editor-keyphrases');
		const primary = panel.querySelector('#mrqseo-editor-primary');
		const options = panel.querySelector('#mrqseo-editor-phrase-options');
		const status = panel.querySelector('#mrqseo-primary-status');
		const outputs = Array.from(panel.querySelectorAll('[data-mrqseo-preview]'));
		let previewSource;
		let previousPhrase;
		let lookupTimer;
		let controller;

		function meter(field, text) {
			const name = field.id;
			const counter = panel.querySelector('#' + name + '-count');
			const length = Array.from(text).length;
			const limit = Number(counter.dataset.limit);
			const level = length > Math.ceil(limit * 1.15) ? 'over' : length > limit ? 'long' : 'good';
			counter.dataset.over = String(length > limit);
			const label = length ? panel.dataset[level] : '';
			if (counter.textContent !== label) {
				counter.textContent = label;
			}
		}

		function updatePreview() {
			previewSource = sourceTitle(panel);
			const generated = panel.dataset.titlePattern.split(titleToken).join(previewSource.trim());
			title.placeholder = generated;
			const values = {
				title: title.value.trim() || title.placeholder,
				description: description.value.trim() || description.placeholder,
				canonical: canonical ? canonical.value.trim() || canonical.placeholder : panel.dataset.address,
			};
			outputs.forEach((output) => {
				const value = values[output.dataset.mrqseoPreview];
				if (output.textContent !== value) {
					output.textContent = value;
				}
			});
			meter(title, values.title);
			meter(description, values.description);
			const social = panel.querySelector('[data-mrqseo-social]');
			if (social) {
				for (const key of ['title', 'description']) {
					const field = social.querySelector('#mrqseo-social-' + key);
					const preview = social.querySelector('[data-social-preview-' + key + ']');
					const placeholder = key === 'title' && social.dataset.corePattern
						? social.dataset.corePattern.split(titleToken).join(previewSource.trim())
						: values[key] || (key === 'description' ? social.dataset.tagline : '');
					if (field) {
						field.placeholder = placeholder;
					}
					const saved = key === 'title' ? social.dataset.savedTitle : social.dataset.savedDescription;
					preview.textContent = (field ? field.value.trim() : saved) || placeholder;
				}
			}
		}

		function checkSource() {
			if (sourceTitle(panel) !== previewSource) {
				updatePreview();
			}
		}

		function focusPhrases() {
			return keyphrases.value.split(/\r?\n/).map((phrase) => phrase.trim()).filter(Boolean);
		}

		function updateOptions() {
			const entries = Array.from(new Set(focusPhrases())).slice(0, 10).map((phrase) => {
				const option = document.createElement('option');
				option.value = phrase;
				return option;
			});
			options.replaceChildren(...entries);
		}

		async function lookup(phrase) {
			controller = new AbortController();
			const { signal } = controller;
			try {
				const response = await fetch(panel.dataset.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: new URLSearchParams({
						action: 'mrqseo_editor_lookup',
						nonce: panel.dataset.lookupNonce,
						type: panel.dataset.objectType,
						id: panel.dataset.objectId,
						phrase,
					}),
					signal,
				});
				const result = await response.json();
				if (signal.aborted) {
					return;
				}
				if (!response.ok || !result.success) {
					throw new Error();
				}
				status.textContent = result.data.duplicate
					? panel.dataset.duplicate : '';
			} catch (error) {
				if (!signal.aborted) {
					status.textContent = panel.dataset.failed;
					previousPhrase = undefined;
				}
			}
		}

		function scheduleLookup() {
			const phrase = primary.value.trim() || focusPhrases()[0] || '';
			if (phrase === previousPhrase) {
				return;
			}
			previousPhrase = phrase;
			clearTimeout(lookupTimer);
			controller?.abort();
			status.textContent = '';
			if (phrase) {
				lookupTimer = setTimeout(() => lookup(phrase), 350);
			}
		}

		panel.addEventListener('input', (event) => {
			if (event.target === title || event.target === description || event.target === canonical || event.target.id?.startsWith('mrqseo-social-')) {
				updatePreview();
			} else if (event.target === keyphrases || event.target === primary) {
				if (event.target === keyphrases) {
					updateOptions();
				}
				scheduleLookup();
			}
		});
		panels.set(panel, checkSource);
		updatePreview();
		scheduleLookup();
	}

	function refreshSources() {
		document.querySelectorAll(selector).forEach((panel) => panels.get(panel)?.());
	}

	function init() {
		document.querySelectorAll(selector).forEach(mount);
		document.addEventListener('input', (event) => {
			if (event.target.id === 'title' || event.target.id === 'name') {
				refreshSources();
			}
		});
		wp.data.subscribe(refreshSources);
		new MutationObserver((records) => {
			records.forEach((record) => record.addedNodes.forEach((node) => {
				if (node.nodeType === Node.ELEMENT_NODE) {
					if (node.matches(selector)) {
						mount(node);
					}
					node.querySelectorAll(selector).forEach(mount);
				}
			}));
		}).observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init, { once: true });
	} else {
		init();
	}
}());
