<?php

declare(strict_types=1);

namespace DjiaIps\Commands;

use DjiaIps\Crons\ReconcileAction;
use DjiaIps\Enums\AttemptStatus;
use DjiaIps\Repositories\ApiRequestRepository;
use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Services\PaymentService;
use DjiaIps\Services\PaymentStatusService;
use WP_CLI;
use WC_Order;

/**
 * wp djia-ips
 */
final readonly class IpsCommand {

	public const string COMMAND_NAME = 'djia-ips';

	public function __construct(
		private AttemptRepository $attempts,
		private PaymentStatusService $statusService,
		private ReconcileAction $reconcileAction,
		private PaymentService $paymentService,
		private ApiRequestRepository $apiRequests
	) {
	}

	/**
	 * Check the IPS attempts of an order against Payten and print them.
	 *
	 * ## OPTIONS
	 *
	 * <order_id>
	 * : WooCommerce order id.
	 *
	 * ## EXAMPLES
	 *
	 *     wp djia-ips status 123
	 *
	 * @param string[]              $args
	 * @param array<string, string> $assoc_args
	 */
	public function status(array $args, array $assoc_args): void {
		$order_id = (int)($args[0] ?? 0);
		$attempts = $order_id > 0 ? $this->attempts->findByOrder($order_id) : [];

		if ($attempts === []) {
			WP_CLI::error(sprintf('Order %d has no IPS attempts.', $order_id));

			return;
		}

		foreach ($attempts as $attempt) {
			$this->statusService->refresh($attempt);
		}

		WP_CLI\Utils\format_items(
			'table',
			$this->attempts->findRowsByOrder($order_id),
			['attempt', 'ips_order_id', 'status', 'response_code', 'payment_reference', 'last_checked_at']
		);
	}

	/**
	 * Start an IPS payment for an order and print the QR link.
	 *
	 * ## OPTIONS
	 *
	 * <order_id>
	 * : WooCommerce order id.
	 *
	 * [--wait]
	 * : Poll Payten until the attempt is paid, failed, cancelled or expired.
	 *
	 * [--interval=<seconds>]
	 * : Seconds between polls with --wait.
	 * ---
	 * default: 5
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp djia-ips test-ips 123 --wait
	 *
	 * @subcommand test-ips
	 *
	 * @param string[]              $args
	 * @param array<string, string> $assoc_args
	 */
	public function test_ips(array $args, array $assoc_args): void {
		$order = wc_get_order((int)($args[0] ?? 0));

		if (!$order instanceof WC_Order) {
			WP_CLI::error(sprintf('Order %s not found.', $args[0] ?? ''));

			return;
		}

		if ($order->is_paid()) {
			WP_CLI::error(sprintf('Order %d is already paid.', $order->get_id()));

			return;
		}

		$last_log_id = $this->apiRequests->lastId();
		$result = $this->paymentService->start($order, $order->get_checkout_order_received_url());
		$attempt = $this->attempts->findLatestByOrder($order->get_id());

		if ($result['result'] !== 'success' || $attempt === null) {
			foreach ($this->apiRequests->findAfter($last_log_id) as $row) {
				WP_CLI::log(sprintf('%s %s (HTTP %s, %s ms)', $row['method'] ?? '-', $row['url'] ?? $row['endpoint'], $row['http_status'] ?? '-', $row['duration_ms'] ?? '-'));
				WP_CLI::log(sprintf("Headers:\n%s", $row['request_headers'] ?? '-'));
				WP_CLI::log(sprintf('Request: %s', $row['request_body'] ?? '-'));
				WP_CLI::log(sprintf('Response: %s', $row['response_body'] ?? '-'));
				WP_CLI::log(sprintf('Error: %s', $row['error'] ?? '-'));
			}

			WP_CLI::error('IPS payment could not be started.');

			return;
		}

		WP_CLI::log(sprintf('Attempt %d, IPS order id %s', $attempt->attempt, $attempt->ipsOrderId));
		WP_CLI::log(sprintf('QR: %s', $result['redirect'] ?? ''));

		if (!isset($assoc_args['wait'])) {
			return;
		}

		$interval = max(1, (int)($assoc_args['interval'] ?? 5));
		$settings = (array)get_option('woocommerce_djia_ips_settings', []);
		$deadline = time() + (int)($settings['payment_timeout'] ?? 15) * MINUTE_IN_SECONDS;

		do {
			sleep($interval);
			$status = $this->statusService->refresh($attempt);
		} while ($status->isOpen() && time() < $deadline);

		if ($status === AttemptStatus::Paid) {
			WP_CLI::success('Paid.');

			return;
		}

		WP_CLI::error(sprintf('Final status: %s', $status->value));
	}

	/**
	 * Run the reconcile pass now: recheck stale open attempts and recent failed ones.
	 *
	 * ## EXAMPLES
	 *
	 *     wp djia-ips reconcile
	 *
	 * @param string[]              $args
	 * @param array<string, string> $assoc_args
	 */
	public function reconcile(array $args, array $assoc_args): void {
		WP_CLI::success(sprintf('Reconciled %d attempt(s).', $this->reconcileAction->reconcile()));
	}

}
