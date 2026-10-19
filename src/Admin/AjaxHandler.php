<?php

declare(strict_types=1);

namespace DjiaIps\Admin;

use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Services\PaymentStatusService;
use DjiaIps\Templates\AttemptsTable;
use Symfony\Component\HttpFoundation\Request;

final readonly class AjaxHandler {

	public const string ACTION = 'djia_ips_check_status';

	public function __construct(
		private AttemptRepository $attempts,
		private PaymentStatusService $statusService,
		private Request $request
	) {
	}

	public function init(): void {
		add_action('wp_ajax_' . self::ACTION, [$this, 'check_status']);
	}

	public function check_status(): void {
		if (check_ajax_referer(self::ACTION, 'security', false) === false) {
			wp_send_json_error(['message' => __('Nevažeći bezbednosni token.', 'djia-ips')], 403);
		}

		if (!current_user_can('manage_woocommerce')) {
			wp_send_json_error(['message' => __('Nemate dovoljna ovlašćenja.', 'djia-ips')], 403);
		}

		$order_id = (int)$this->request->request->get('order_id', 0);
		$attempts = $order_id > 0 ? $this->attempts->findByOrder($order_id) : [];

		if ($attempts === []) {
			wp_send_json_error(['message' => __('Porudžbina nema IPS pokušaja.', 'djia-ips')], 404);
		}

		foreach ($attempts as $attempt) {
			$this->statusService->refresh($attempt);
		}

		ob_start();
		AttemptsTable::render($this->attempts->findRowsByOrder($order_id));

		wp_send_json_success(['html' => (string)ob_get_clean()]);
	}

}
