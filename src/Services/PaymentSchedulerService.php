<?php

declare(strict_types=1);

namespace DjiaIps\Services;

use DjiaIps\Helpers\ValueObjects\Attempt;
use DjiaIps\Repositories\AttemptRepository;

final readonly class PaymentSchedulerService {

	public const string GROUP = 'djia-ips';

	public const string HOOK_CHECK = 'djia_ips_check_attempt';

	public const string HOOK_EXPIRE = 'djia_ips_expire_attempt';

	public const array CHECK_DELAYS_MINUTES = [2, 5, 10];

	public function __construct(
		private ConfigService $config,
		private AttemptRepository $attempts,
		private PaymentStatusService $statusService
	) {
	}

	public function init(): void {
		add_action(PaymentService::ACTION_ATTEMPT_STARTED, [$this, 'schedule']);
		add_action(PaymentStatusService::ACTION_ATTEMPT_PAID, [$this, 'unschedule']);
		add_action(self::HOOK_CHECK, [$this, 'check']);
		add_action(self::HOOK_EXPIRE, [$this, 'expire']);
	}

	public function schedule(int $attempt_id): void {
		if (!function_exists('as_schedule_single_action')) {
			return;
		}

		$now = time();

		foreach (self::CHECK_DELAYS_MINUTES as $minutes) {
			as_schedule_single_action($now + $minutes * MINUTE_IN_SECONDS, self::HOOK_CHECK, [$attempt_id], self::GROUP);
		}

		as_schedule_single_action(
			$now + $this->config->getPaymentTimeout() * MINUTE_IN_SECONDS,
			self::HOOK_EXPIRE,
			[$attempt_id],
			self::GROUP
		);
	}

	public function unschedule(int $attempt_id): void {
		if (!function_exists('as_unschedule_all_actions')) {
			return;
		}

		as_unschedule_all_actions(self::HOOK_CHECK, [$attempt_id], self::GROUP);
		as_unschedule_all_actions(self::HOOK_EXPIRE, [$attempt_id], self::GROUP);
	}

	public function unscheduleAll(): void {
		if (!function_exists('as_unschedule_all_actions')) {
			return;
		}

		as_unschedule_all_actions('', [], self::GROUP);
	}

	public function check(int $attempt_id): void {
		$attempt = $this->attempts->find($attempt_id);
		if (!$attempt instanceof Attempt || !$attempt->status->isOpen()) {
			return;
		}

		$this->statusService->refresh($attempt);
	}

	public function expire(int $attempt_id): void {
		$attempt = $this->attempts->find($attempt_id);
		if (!$attempt instanceof Attempt || !$attempt->status->isOpen()) {
			return;
		}

		$this->statusService->expire($attempt);
	}

}
