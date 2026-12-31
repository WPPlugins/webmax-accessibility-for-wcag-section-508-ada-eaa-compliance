/**
 * Admin JavaScript for WebMax Accessibility Widget for WCAG, ADA, Section 508 & EAA.
 *
 * Handles tabs, color pickers, live preview, and AJAX forms.
 *
 * @package Web_Accessibility_By_WebMax
 */
(function ($) {
	'use strict';

	/**
	 * Show an admin notice in the notices container.
	 *
	 * @param {string} message Notice text.
	 * @param {string} type    success|error|info.
	 */
	function showNotice(message, type) {
		var $notices = $('#webmax-notices');
		var cssClass = 'notice notice-' + (type || 'info') + ' is-dismissible';
		var $notice = $('<div/>', { 'class': cssClass }).append($('<p/>').text(message));
		$notices.empty().append($notice);
	}

	/**
	 * Collect settings from the customization form.
	 * Fields match WebMax Customized installation.
	 *
	 * @return {Object}
	 */
	function collectSettings() {
		var $form = $('#webmax-settings-form');
		return {
			interface_color: $form.find('[name="interface_color"]').val(),
			header_content: $form.find('[name="header_content"]').val(),
			interface_language: $form.find('[name="interface_language"]').val(),
			statement_link: $form.find('[name="statement_link"]').val(),
			interface_position: $form.find('[name="interface_position"]').val(),
			trigger_color: $form.find('[name="trigger_color"]').val(),
			trigger_v_position: $form.find('[name="trigger_v_position"]').val(),
			trigger_h_position: $form.find('[name="trigger_h_position"]').val(),
			trigger_size: $form.find('[name="trigger_size"]').val(),
			trigger_h_offset: $form.find('[name="trigger_h_offset"]').val(),
			trigger_v_offset: $form.find('[name="trigger_v_offset"]').val()
		};
	}

	/**
	 * Update the live preview panel from current form values.
	 */
	function updatePreview() {
		var settings = collectSettings();
		var $trigger = $('#webmax-preview-trigger');
		var $panel = $('#webmax-preview-panel');
		var $frame = $('#webmax-preview-frame');
		var hPos = settings.trigger_h_position;
		var vPos = settings.trigger_v_position;
		var size = settings.trigger_size;
		var hOffset = settings.trigger_h_offset;
		var vOffset = settings.trigger_v_offset;

		$frame.css({
			'--webmax-interface-color': settings.interface_color,
			'--webmax-trigger-color': settings.trigger_color,
			'--webmax-h-offset': parseInt(hOffset, 10) + 'px',
			'--webmax-v-offset': parseInt(vOffset, 10) + 'px'
		});

		$trigger
			.removeClass('h-left h-right v-top v-bottom is-small is-medium is-large is-hidden')
			.addClass('h-' + hPos)
			.addClass('v-' + vPos)
			.addClass('is-' + size)
			.addClass('is-circle');

		$panel
			.removeClass('pos-left pos-right')
			.addClass('pos-' + settings.interface_position);

		$('#webmax-preview-header').text(settings.header_content || 'WebMax');
	}

	/**
	 * Initialize tab switching.
	 */
	function initTabs() {
		$('.webmax-tab').on('click', function (e) {
			e.preventDefault();
			var tab = $(this).data('tab');

			$('.webmax-tab').removeClass('nav-tab-active').attr('aria-selected', 'false');
			$(this).addClass('nav-tab-active').attr('aria-selected', 'true');

			$('.webmax-tab-panel').removeClass('webmax-tab-panel-active').attr('hidden', true);
			$('#webmax-tab-' + tab).addClass('webmax-tab-panel-active').removeAttr('hidden');

			if ('statement' === tab) {
				fetchStatement();
			}
		});
	}

	/**
	 * Initialize color pickers and preview listeners.
	 */
	function initSettingsForm() {
		$('.webmax-color-picker').wpColorPicker({
			change: function () {
				setTimeout(updatePreview, 10);
			},
			clear: function () {
				setTimeout(updatePreview, 10);
			}
		});

		$('#webmax-settings-form').on('change input', 'input, select', updatePreview);

		$('#webmax-settings-form').on('submit', function (e) {
			e.preventDefault();
			saveSettings();
		});

		updatePreview();

		if (webmaxAdmin.isConnected) {
			loadRemoteSettings();
		}
	}

	/**
	 * Pull latest settings from WebMax API into the form.
	 */
	function loadRemoteSettings() {
		showNotice(webmaxAdmin.i18n.loadingSettings, 'info');

		$.post(webmaxAdmin.ajaxUrl, {
			action: 'webmax_load_remote_settings',
			nonce: webmaxAdmin.nonce
		})
			.done(function (response) {
				if (response && response.success && response.data.settings) {
					applySettingsToForm(response.data.settings);
					updatePreview();
					showNotice(response.data.message || webmaxAdmin.i18n.saved, 'success');
				}
			});
	}

	/**
	 * Apply a settings object to form fields.
	 *
	 * @param {Object} settings Settings map.
	 */
	function applySettingsToForm(settings) {
		var $form = $('#webmax-settings-form');
		var keys = [
			'interface_color', 'header_content', 'interface_language', 'statement_link',
			'interface_position', 'trigger_color', 'trigger_h_position', 'trigger_v_position',
			'trigger_size', 'trigger_h_offset', 'trigger_v_offset'
		];

		if (!settings.header_content && settings.footer_content) {
			settings.header_content = settings.footer_content;
		}

		keys.forEach(function (key) {
			if (typeof settings[key] === 'undefined') {
				return;
			}
			var $field = $form.find('[name="' + key + '"]');
			if (!$field.length) {
				return;
			}
			if ($field.hasClass('webmax-color-picker') && typeof $field.wpColorPicker === 'function') {
				$field.wpColorPicker('color', settings[key]);
			} else {
				$field.val(settings[key]);
			}
		});
	}

	/**
	 * Save widget settings via AJAX.
	 */
	function saveSettings() {
		var $btn = $('#webmax-save-settings');
		$btn.prop('disabled', true).text(webmaxAdmin.i18n.saving);

		$.post(webmaxAdmin.ajaxUrl, {
			action: 'webmax_save_settings',
			nonce: webmaxAdmin.nonce,
			settings: collectSettings()
		})
			.done(function (response) {
				if (response && response.success) {
					showNotice(response.data.message || webmaxAdmin.i18n.saved, 'success');
				} else {
					var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.saveError;
					showNotice(msg, 'error');
				}
			})
			.fail(function () {
				showNotice(webmaxAdmin.i18n.saveError, 'error');
			})
			.always(function () {
				$btn.prop('disabled', false).text($btn.data('label') || 'Publish Changes');
			});
	}

	/**
	 * Initialize account connect / disconnect forms.
	 */
	function initAccountForms() {
		var $saveBtn = $('#webmax-save-settings');
		if ($saveBtn.length) {
			$saveBtn.data('label', $saveBtn.text());
		}

		// 1.1.0: one-step setup card. The link under the button switches between Create Free Account and Sign In.
		$('#webmax-mode-toggle').on('click', function () {
			var $toggle = $(this);
			var $form = $('#webmax-connect-form');
			var $submit = $('#webmax-connect-submit');
			var $pass = $form.find('[name="password"]');
			var toLogin = $form.attr('data-mode') !== 'login';
			var mode = toLogin ? 'login' : 'register';

			$form.attr('data-mode', mode);
			$form.find('[name="auth_action"]').val(mode);
			$submit.text($submit.attr('data-label-' + mode));
			$toggle.text($toggle.attr('data-text-' + mode));
			$pass.attr('autocomplete', toLogin ? 'current-password' : 'new-password');
			$('#webmax-notices').empty();
			$form.find('[name="email"]').trigger('focus');
		});

		$('#webmax-connect-form').on('submit', function (e) {
			e.preventDefault();
			var $form = $(this);
			var authAction = $form.find('[name="auth_action"]').val() || $(document.activeElement).val() || 'login';
			var $buttons = $form.find('button[type="submit"]');

			$buttons.prop('disabled', true);
			showNotice(webmaxAdmin.i18n.connecting, 'info');

			$.post(webmaxAdmin.ajaxUrl, {
				action: 'webmax_connect_account',
				nonce: webmaxAdmin.nonce,
				email: $form.find('[name="email"]').val(),
				password: $form.find('[name="password"]').val(),
				auth_action: authAction
			})
				.done(function (response) {
					if (response && response.success) {
						showNotice(response.data.message || webmaxAdmin.i18n.connected, 'success');
						// 1.1.0: reload on the setup tab with ?connected=1 so the "Your toolbar is live" banner shows.
						window.location.href = webmaxAdmin.connectedUrl || window.location.href;
					} else {
						var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.connectError;
						showNotice(msg, 'error');
						$buttons.prop('disabled', false);
					}
				})
				.fail(function () {
					showNotice(webmaxAdmin.i18n.connectError, 'error');
					$buttons.prop('disabled', false);
				});
		});

		$('#webmax-disconnect-account').on('click', function () {
			if (!window.confirm(webmaxAdmin.i18n.confirmDisconnect)) {
				return;
			}

			var $btn = $(this);
			$btn.prop('disabled', true);
			showNotice(webmaxAdmin.i18n.disconnecting, 'info');

			$.post(webmaxAdmin.ajaxUrl, {
				action: 'webmax_disconnect_account',
				nonce: webmaxAdmin.nonce
			})
				.done(function (response) {
					if (response && response.success) {
						showNotice(response.data.message || webmaxAdmin.i18n.disconnected, 'success');
						window.location.reload();
					} else {
						var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.disconnectError;
						showNotice(msg, 'error');
						$btn.prop('disabled', false);
					}
				})
				.fail(function () {
					showNotice(webmaxAdmin.i18n.disconnectError, 'error');
					$btn.prop('disabled', false);
				});
		});
	}

	/**
	 * Stripe-style order payment redirects (WebMax process-payment page).
	 */
	function initBilling() {
		function updatePlanPrices() {
			var period = $('#webmax_billing_period').val() || 'monthly';
			var isYearly = period === 'yearly';
			$('.wm-wp-plans712').attr('data-billing', isYearly ? 'yearly' : 'monthly');
			$('.wm-wp-toggle-btn').each(function () {
				var choice = $(this).attr('data-billing-choice');
				$(this).attr('aria-pressed', choice === period ? 'true' : 'false');
			});
			$('.wm-wp-card').each(function () {
				var $card = $(this);
				$card.find('[data-price-monthly]').each(function () {
					$(this).text(isYearly ? $(this).attr('data-price-yearly') : $(this).attr('data-price-monthly'));
				});
				$card.find('[data-period-monthly]').each(function () {
					$(this).text(isYearly ? $(this).attr('data-period-yearly') : $(this).attr('data-period-monthly'));
				});
				$card.find('[data-sub-monthly]').each(function () {
					$(this).text(isYearly ? $(this).attr('data-sub-yearly') : $(this).attr('data-sub-monthly'));
				});
			});
		}

		$(document).on('click', '.wm-wp-toggle-btn', function () {
			var choice = $(this).attr('data-billing-choice') === 'yearly' ? 'yearly' : 'monthly';
			$('#webmax_billing_period').val(choice).trigger('change');
		});
		$('#webmax_billing_period').on('change', updatePlanPrices);
		updatePlanPrices();

		$(document).on('click', '.webmax-checkout-btn', function () {
			var $btn = $(this);
			var planId = parseInt($btn.attr('data-plan-id'), 10);
			var period = $('#webmax_billing_period').val() || 'monthly';

			if (!planId) {
				showNotice(webmaxAdmin.i18n.planMissing, 'error');
				return;
			}

			$btn.prop('disabled', true);
			showNotice(webmaxAdmin.i18n.redirectingCheckout, 'info');

			$.post(webmaxAdmin.ajaxUrl, {
				action: 'webmax_create_checkout',
				nonce: webmaxAdmin.nonce,
				plan_id: planId,
				billing_period: period
			})
				.done(function (response) {
					var url = response && response.success
						? (response.data.payment_url || response.data.checkout_url)
						: null;
					if (url) {
						window.location.href = url;
						return;
					}
					var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.checkoutError;
					showNotice(msg, 'error');
					$btn.prop('disabled', false);
				})
				.fail(function () {
					showNotice(webmaxAdmin.i18n.checkoutError, 'error');
					$btn.prop('disabled', false);
				});
		});

		$('#webmax-manage-billing').on('click', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			showNotice(webmaxAdmin.i18n.redirectingPortal, 'info');

			$.post(webmaxAdmin.ajaxUrl, {
				action: 'webmax_create_portal',
				nonce: webmaxAdmin.nonce
			})
				.done(function (response) {
					if (response && response.success && response.data.portal_url) {
						window.location.href = response.data.portal_url;
						return;
					}
					var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.portalError;
					showNotice(msg, 'error');
					$btn.prop('disabled', false);
				})
				.fail(function () {
					showNotice(webmaxAdmin.i18n.portalError, 'error');
					$btn.prop('disabled', false);
				});
		});

		$('#webmax-refresh-subscription').on('click', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			showNotice(webmaxAdmin.i18n.refreshingSub, 'info');

			$.post(webmaxAdmin.ajaxUrl, {
				action: 'webmax_refresh_subscription',
				nonce: webmaxAdmin.nonce
			})
				.done(function (response) {
					if (response && response.success) {
						window.location.reload();
						return;
					}
					var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.portalError;
					showNotice(msg, 'error');
					$btn.prop('disabled', false);
				})
				.fail(function () {
					showNotice(webmaxAdmin.i18n.portalError, 'error');
					$btn.prop('disabled', false);
				});
		});
	}

	/**
	 * Update the automated check score after a check completes.
	 * Only the page-only (widget turned off) score is shown; with-widget
	 * scores and "improvement" figures are intentionally not displayed.
	 *
	 * @param {Object} dashboard Dashboard API payload.
	 */
	function renderDashboardAudit(dashboard) {
		var audit = dashboard && dashboard.audit ? dashboard.audit : {};
		var score = audit.without_widget_score;

		$('#webmax-automated-score').text(
			score === null || typeof score === 'undefined' ? '\u2014' : Number(score).toFixed(2)
		);

		if (audit.audited_at) {
			$('#webmax-audit-time').text(webmaxAdmin.i18n.lastChecked.replace('%s', audit.audited_at));
		}
	}

	/**
	 * Run the automated check (page-only score).
	 */
	function initDashboard() {
		$('#webmax-run-dashboard-audit').on('click', function () {
			var $btn = $(this);
			var originalText = $btn.text();

			$btn.prop('disabled', true).text(webmaxAdmin.i18n.runningAudit);
			showNotice(webmaxAdmin.i18n.runningAudit, 'info');

			$.post(webmaxAdmin.ajaxUrl, {
				action: 'webmax_run_dashboard_audit',
				nonce: webmaxAdmin.nonce
			})
				.done(function (response) {
					if (response && response.success && response.data.dashboard) {
						renderDashboardAudit(response.data.dashboard);
						showNotice(response.data.message || webmaxAdmin.i18n.auditComplete, 'success');
						$btn.text(webmaxAdmin.i18n.runCheckAgain).prop('disabled', false);
						return;
					}

					var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.auditError;
					showNotice(msg, 'error');
					$btn.text(originalText).prop('disabled', false);
				})
				.fail(function (xhr) {
					var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
						? xhr.responseJSON.data.message
						: webmaxAdmin.i18n.auditError;
					showNotice(msg, 'error');
					$btn.text(originalText).prop('disabled', false);
				});
		});
	}

	/**
	 * Fetch accessibility statement HTML.
	 */
	function fetchStatement() {
		var $content = $('#webmax-statement-content');
		if (!$content.length || $content.data('loaded')) {
			return;
		}

		$content.html('<p class="description">' + webmaxAdmin.i18n.loadingStatement + '</p>');

		$.post(webmaxAdmin.ajaxUrl, {
			action: 'webmax_fetch_statement',
			nonce: webmaxAdmin.nonce
		})
			.done(function (response) {
				if (response && response.success && response.data.html) {
					$content.html(response.data.html);
					$content.data('loaded', true);
				} else {
					var msg = (response && response.data && response.data.message) ? response.data.message : webmaxAdmin.i18n.statementError;
					$content.html('<p class="description">' + $('<div/>').text(msg).html() + '</p>');
				}
			})
			.fail(function () {
				$content.html('<p class="description">' + $('<div/>').text(webmaxAdmin.i18n.statementError).html() + '</p>');
			});
	}

	/**
	 * Initialize statement print button.
	 */
	function initStatement() {
		$('#webmax-print-statement').on('click', function () {
			window.print();
		});

		if ($('#webmax-tab-statement').hasClass('webmax-tab-panel-active')) {
			fetchStatement();
		}
	}

	$(function () {
		if (typeof webmaxAdmin === 'undefined') {
			return;
		}

		initTabs();
		initSettingsForm();
		initAccountForms();
		initBilling();
		initDashboard();
		initStatement();
	});
}(jQuery));
