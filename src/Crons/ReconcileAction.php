<?php

declare(strict_types=1);

namespace DjiaIps\Crons;

use DateInterval;
use DateTimeImmutable;
use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Services\ConfigService;
use DjiaIps\Services\PaymentSchedulerService;
use DjiaIps\Services\PaymentStatusService;

final readonly class ReconcileAction {

	public const string HOOK = 'djia_ips_reconcile';

	public const string NAME = 'IPS reconcile';

	private const int BATCH_SIZE = 50;

	public function __construct(
		private ConfigService $config,
		private AttemptRepository $attempts,
		private PaymentStatusService $statusService
	) {
	}

	public function init(): void {
		add_action('init', [$this, 'schedule'], 20);
		add_action(self::HOOK, [$this, 'run']);
	}

	public function schedule(): void {
		if (!function_exists('as_has_scheduled_action') || as_has_scheduled_action(self::HOOK, [], PaymentSchedulerService::GROUP)) {
			return;
		}

		as_schedule_recurring_action(time() + MINUTE_IN_SECONDS, HOUR_IN_SECONDS, self::HOOK, [], PaymentSchedulerService::GROUP);
	}

	public function run(): void {
		$this->reconcile();
	}

	public function reconcile(): int {
		$now = new DateTimeImmutable('now', wp_timezone());
		$open_before = $now->sub(new DateInterval('PT' . $this->config->getPaymentTimeout() . 'M'));
		$final_after = $now->sub(new DateInterval('P1D'));

		$attempts = $this->attempts->findForReconcile(
			$open_before->format('Y-m-d H:i:s'),
			$final_after->format('Y-m-d H:i:s'),
			self::BATCH_SIZE
		);

		foreach ($attempts as $attempt) {
			if ($attempt->status->isOpen()) {
				$this->statusService->expire($attempt);

				continue;
			}

			$this->statusService->refresh($attempt);
		}

		return count($attempts);
	}

}
