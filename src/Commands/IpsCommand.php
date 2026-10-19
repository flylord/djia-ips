<?php

declare(strict_types=1);

namespace DjiaIps\Commands;

use DjiaIps\Crons\ReconcileAction;
use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Services\PaymentStatusService;
use WP_CLI;

/**
 * wp djia-ips
 */
final readonly class IpsCommand {

	public const string COMMAND_NAME = 'djia-ips';

	public function __construct(
		private AttemptRepository $attempts,
		private PaymentStatusService $statusService,
		private ReconcileAction $reconcileAction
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
