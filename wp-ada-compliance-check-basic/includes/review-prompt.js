(function () {
	'use strict';

	function announceStatus(message) {
		var statusEl = document.getElementById('wp-ada-review-prompt-status');
		if (!statusEl) {
			return;
		}
		statusEl.textContent = '';
		window.setTimeout(function () {
			statusEl.textContent = message;
		}, 50);
	}

	function hideNotice(container) {
		if (!container) {
			return;
		}
		container.classList.add('is-hiding');
		window.setTimeout(function () {
			if (container.parentNode) {
				container.parentNode.removeChild(container);
			}
		}, 240);
	}

	function sendAction(promptAction, container, config, isLink) {
		var body = new URLSearchParams();
		body.append('action', config.action);
		body.append('nonce', config.nonce);
		body.append('prompt_action', promptAction);

		fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: body.toString(),
			keepalive: Boolean(isLink)
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (data) {
				if (data && data.success) {
					announceStatus(promptAction === 'snooze' ? config.snoozedMessage : config.dismissMessage);
					hideNotice(container);
				} else {
					announceStatus(config.errorMessage);
				}
			})
			.catch(function () {
				announceStatus(config.errorMessage);
			});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var container = document.getElementById('wp-ada-review-prompt');
		if (!container || typeof window.wpAdaReviewPrompt === 'undefined') {
			return;
		}

		var config = window.wpAdaReviewPrompt;
		var controls = container.querySelectorAll('[data-wp-ada-review-action]');

		Array.prototype.forEach.call(controls, function (control) {
			control.addEventListener('click', function () {
				var promptAction = control.getAttribute('data-wp-ada-review-action');
				var isLink = control.tagName.toLowerCase() === 'a';

				if (!promptAction) {
					return;
				}

				if (!isLink) {
					control.disabled = true;
				}

				sendAction(promptAction, container, config, isLink);
			});
		});
	});
}());
