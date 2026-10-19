<?php

declare(strict_types=1);

namespace DjiaIps\Crons;

use DateInterval;
use DateTimeImmutable;
use DjiaIps\Repositories\ApiRequestRepository;
use DjiaIps\Services\PaymentSchedulerService;

final readonly class ApiLogCleanupAction {

	public const string HOOK = 'djia_ips_api_log_cleanup';

	public const string NAME = 'IPS API log cleanup';

	public const int RETENTION_DAYS = 90;

	public function __construct(private ApiRequestRepository $apiRequests) {
	}

	public function init(): void {
		add_action('init', [$this, 'schedule'], 20);
		add_action(self::HOOK, [$this, 'run']);
	}

	public function schedule(): void {
		if (!function_exists('as_has_scheduled_action') || as_has_scheduled_action(self::HOOK, [], PaymentSchedulerService::GROUP)) {
			return;
		}

		as_schedule_recurring_action(time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, self::HOOK, [], PaymentSchedulerService::GROUP);
	}

	public function run(): int {
		$before = (new DateTimeImmutable('now', wp_timezone()))->sub(new DateInterval('P' . self::RETENTION_DAYS . 'D'));

		return $this->apiRequests->deleteOlderThan($before->format('Y-m-d H:i:s'));
	}

}
