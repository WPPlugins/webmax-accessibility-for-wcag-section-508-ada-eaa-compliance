/**
 * WebMax 1.2.0: review notice + Getting Started box (WebMax settings page only).
 * Plain JS, no dependencies. Links keep working without JS (nonce-protected admin-post fallbacks).
 */
(function () {
	'use strict';

	function post(action, nonce, choice) {
		if (!window.fetch || !window.ajaxurl) {
			return null;
		}
		var data = new FormData();
		data.append('action', action);
		data.append('nonce', nonce);
		data.append('choice', choice);
		return fetch(window.ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' });
	}

	document.addEventListener('click', function (e) {
		var target = e.target && e.target.closest ? e.target : null;
		if (!target) {
			return;
		}

		// Review notice.
		var notice = target.closest('.webmax-review-notice');
		if (notice) {
			var nonce = notice.getAttribute('data-nonce');
			var action = notice.getAttribute('data-action');
			if (target.closest('.notice-dismiss')) {
				post(action, nonce, 'dismiss');
				return;
			}
			var link = target.closest('[data-webmax-review-choice]');
			if (link) {
				var choice = link.getAttribute('data-webmax-review-choice');
				// "Leave a review" still opens WordPress.org in a new tab; the others stay on this page.
				if ('reviewed' !== choice) {
					e.preventDefault();
				}
				post(action, nonce, choice);
				notice.parentNode && notice.parentNode.removeChild(notice);
				var heading = document.querySelector('.webmax-admin-wrap h1');
				if (heading) {
					heading.setAttribute('tabindex', '-1');
					heading.focus();
				}
			}
			return;
		}

		// Getting Started box (and the "View your site" button on the setup screen).
		var box = document.getElementById('webmax-getting-started');
		var viewLink = target.closest('[data-webmax-gs="viewed"], #webmax-view-site');
		if (viewLink && box) {
			post(box.getAttribute('data-action'), box.getAttribute('data-nonce'), 'viewed');
			return;
		}
		var hide = target.closest('[data-webmax-gs="hide"]');
		if (hide && box) {
			e.preventDefault();
			var req = post(box.getAttribute('data-action'), box.getAttribute('data-nonce'), 'hide');
			if (req) {
				box.parentNode && box.parentNode.removeChild(box);
			} else {
				window.location.href = hide.getAttribute('href');
			}
		}
	});
})();
