<?php

declare(strict_types=1);

namespace DjiaIps\Services;

use DjiaIps\Api\IpsApi;
use DjiaIps\Enums\ReturnResult;
use DjiaIps\Exceptions\IpsRequestException;
use DjiaIps\Helpers\Amount;
use DjiaIps\Helpers\ValueObjects\Attempt;
use DjiaIps\Helpers\ValueObjects\AuthorizationRequest;
use DjiaIps\Repositories\AttemptRepository;
use WC_Order;

final readonly class PaymentService {

	public const string ACTION_ATTEMPT_STARTED = 'djia_ips_attempt_started';

	public function __construct(
		private ConfigService $config,
		private AttemptRepository $attempts,
		private IpsApi $api
	) {
	}

	/**
	 * @return array{result: string, redirect?: string}
	 */
	public function start(WC_Order $order, string $success_redirect): array {
		if ($this->refreshOpenAttempts($order)) {
			return ['result' => 'success', 'redirect' => $success_redirect];
		}

		$attempt = $this->createAttempt($order);
		if (!$attempt instanceof Attempt) {
			return $this->failure();
		}

		try {
			$result = $this->api->eCommerce(
				$this->config->getBaseUrl(),
				$this->config->getUserId(),
				new AuthorizationRequest(
					$attempt->tid,
					Amount::format($attempt->amount),
					$attempt->ipsOrderId,
					$this->returnUrl(ReturnResult::Success, $attempt->returnToken),
					$this->returnUrl(ReturnResult::Fail, $attempt->returnToken),
					$this->returnUrl(ReturnResult::Cancel, $attempt->returnToken),
					rest_url('djia-ips/v1/callback')
				)
			);
		} catch (IpsRequestException) {
			$this->attempts->markError($attempt->id);

			return $this->failure();
		}

		$this->attempts->markPending($attempt->id, $result->qrCodeUrl);

		$order->add_order_note(
			sprintf(__('IPS plaćanje pokrenuto, pokušaj %d', 'djia-ips'), $attempt->attempt)
		);
		if ($order->has_status('failed')) {
			$order->update_status('pending');
		}

		do_action(self::ACTION_ATTEMPT_STARTED, $attempt->id);

		return ['result' => 'success', 'redirect' => $result->qrCodeUrl];
	}

	private function refreshOpenAttempts(WC_Order $order): bool {
		// Stub until task 07: PaymentStatusService::refresh() on each open attempt, true when one is paid.
		$this->attempts->findOpenByOrder($order->get_id());

		return false;
	}

	private function createAttempt(WC_Order $order): ?Attempt {
		$order_id = $order->get_id();
		$number = $this->attempts->nextAttemptNumber($order_id);

		return $this->attempts->insert(
			$order_id,
			$number,
			$order_id . 'N' . $number,
			$this->config->getTid(),
			bin2hex(random_bytes(16)),
			wc_format_decimal($order->get_total(), 2)
		);
	}

	private function returnUrl(ReturnResult $result, string $return_token): string {
		return add_query_arg(
			['result' => $result->value, 'ref' => $return_token],
			WC()->api_request_url('djia_ips_return')
		);
	}

	/**
	 * @return array{result: string}
	 */
	private function failure(): array {
		wc_add_notice(
			__('IPS plaćanje trenutno nije dostupno. Pokušajte ponovo ili izaberite drugi način plaćanja.', 'djia-ips'),
			'error'
		);

		return ['result' => 'failure'];
	}

}
