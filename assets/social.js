/* global wp */
(function () {
	'use strict';

	const selector = '[data-mrqseo-social]';
	const initialized = new WeakSet();

	function refresh(panel) {
		const input = panel.querySelector('[data-social-image-id]');
		const image = panel.querySelector('[data-social-preview-image]');
		const url = input.dataset.imageUrl || input.dataset.fallbackUrl;
		const local = url && new URL(url, window.location.href).origin === window.location.origin;
		if (local) {
			if (image.getAttribute('src') !== url) {
				image.setAttribute('src', url);
			}
		} else {
			image.removeAttribute('src');
		}
		image.hidden = !local;
		panel.querySelector('[data-social-clear]').hidden = !Number(input.value);
	}

	function mount(panel) {
		if (initialized.has(panel)) {
			return;
		}
		initialized.add(panel);
		const image = panel.querySelector('[data-social-image-id]');
		const choose = panel.querySelector('[data-social-choose]');
		let frame;
		choose?.addEventListener('click', () => {
			if (!wp.media) {
				return;
			}
			if (!frame) {
				frame = wp.media({
					title: choose.textContent,
					button: { text: choose.dataset.use },
					library: { type: 'image' },
					multiple: false,
				});
				frame.on('select', () => {
					const attachment = frame.state().get('selection').first();
					if (attachment) {
						image.value = attachment.id;
						image.dataset.imageUrl = attachment.get('url') || '';
						image.dispatchEvent(new Event('input', { bubbles: true }));
					}
				});
			}
			frame.open();
		});
		panel.querySelector('[data-social-clear]').addEventListener('click', () => {
			image.value = '0';
			image.dataset.imageUrl = '';
			image.dispatchEvent(new Event('input', { bubbles: true }));
			choose?.focus();
		});
		panel.addEventListener('input', () => refresh(panel));
		refresh(panel);
	}

	function init() {
		document.querySelectorAll(selector).forEach(mount);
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
