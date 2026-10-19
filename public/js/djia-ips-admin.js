(function ($) {
	'use strict';

	if (typeof window.djiaIpsAdmin === 'undefined') {
		return;
	}

	var config = window.djiaIpsAdmin;

	$(document).on('click', '.djia-ips-check-status', function () {
		var $button = $(this);
		var $box = $button.closest('.djia-ips-metabox');
		var $message = $box.find('.djia-ips-check-message');

		$button.prop('disabled', true);
		$message.text(config.strings.checking);

		$.post(config.ajaxUrl, {
			action: config.action,
			security: config.nonce,
			order_id: $box.data('order-id')
		}).done(function (response) {
			if (response && response.success) {
				$box.find('.djia-ips-metabox-table').html(response.data.html);
				$message.text(config.strings.done);
				return;
			}

			$message.text(response && response.data && response.data.message ? response.data.message : config.strings.error);
		}).fail(function () {
			$message.text(config.strings.error);
		}).always(function () {
			$button.prop('disabled', false);
		});
	});
})(jQuery);
