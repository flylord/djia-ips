<?php

declare(strict_types=1);

namespace DjiaIps\Services;

use Automattic\WooCommerce\Enums\OrderStatus;
use DateTimeImmutable;
use DjiaIps\Api\IpsApi;
use DjiaIps\Enums\AttemptStatus;
use DjiaIps\Enums\ReturnResult;
use DjiaIps\Exceptions\IpsRequestException;
use DjiaIps\Helpers\ValueObjects\Attempt;
use DjiaIps\Repositories\AttemptRepository;
use WC_Order;

final readonly class PaymentStatusService {

	public const string ACTION_ATTEMPT_PAID = 'djia_ips_attempt_paid';

	public const string META_IPS_ORDER_ID = '_djia_ips_ips_order_id';
	public const string META_PAYMENT_REFERENCE = '_djia_ips_payment_reference';
	public const string META_PAID_AT = '_djia_ips_paid_at';

	public function __construct(
		private ConfigService $config,
		private AttemptRepository $attempts,
		private IpsApi $api
	) {
	}

	public function refresh(Attempt $attempt): AttemptStatus {
		if ($attempt->status === AttemptStatus::Paid) {
			return AttemptStatus::Paid;
		}

		try {
			$status = $this->api->checkStatus(
				$this->config->getBaseUrl(),
				$this->config->getUserId(),
				$attempt->tid,
				$attempt->amount,
				$attempt->ipsOrderId
			);
		} catch (IpsRequestException) {
			return $attempt->status;
		}

		$this->attempts->markChecked($attempt->id, $status->responseCode);

		if ($status->isPaid()) {
			return $this->applyPaid($attempt, $status->paymentReference);
		}

		return $this->applyNotPaid($attempt, $status->responseCode);
	}

	private function applyPaid(Attempt $attempt, string $payment_reference): AttemptStatus {
		$paid_at = (new DateTimeImmutable('now', wp_timezone()))->format('Y-m-d H:i:s');

		if (!$this->attempts->markPaid($attempt->id, $payment_reference, $paid_at)) {
			return AttemptStatus::Paid;
		}

		do_action(self::ACTION_ATTEMPT_PAID, $attempt->id);

		$order = wc_get_order($attempt->orderId);
		if (!$order instanceof WC_Order) {
			return AttemptStatus::Paid;
		}

		if ($this->attempts->hasOtherPaid($attempt->orderId, $attempt->id)) {
			$order->add_order_note(__('Dvostruka IPS uplata, potreban povraćaj preko banke', 'djia-ips'));

			return AttemptStatus::Paid;
		}

		$this->completeOrder($order, $attempt, $payment_reference, $paid_at);

		return AttemptStatus::Paid;
	}

	private function completeOrder(WC_Order $order, Attempt $attempt, string $payment_reference, string $paid_at): void {
		$previous_status = $order->get_status();

		$order->update_meta_data(self::META_IPS_ORDER_ID, $attempt->ipsOrderId);
		$order->update_meta_data(self::META_PAYMENT_REFERENCE, $payment_reference);
		$order->update_meta_data(self::META_PAID_AT, $paid_at);
		$order->save();

		$valid_statuses = apply_filters('woocommerce_valid_order_statuses_for_payment_complete', OrderStatus::PAYMENT_COMPLETE_STATUSES, $order);

		if (!$order->has_status($valid_statuses) || !$order->payment_complete($payment_reference)) {
			$order->set_transaction_id($payment_reference);
			$order->save();
			$order->add_order_note(
				sprintf(
					__('IPS uplata primljena za porudžbinu u statusu %s, proveriti.', 'djia-ips'),
					$order->get_status()
				)
			);

			return;
		}

		$order->add_order_note(
			sprintf(__('IPS plaćanje uspešno. RP referenca: %s', 'djia-ips'), $payment_reference)
		);

		if ($previous_status === 'cancelled') {
			$order->add_order_note(__('Kasna IPS uplata za otkazanu porudžbinu, proveriti zalihe.', 'djia-ips'));
		}
	}

	private function applyNotPaid(Attempt $attempt, string $response_code): AttemptStatus {
		$open = in_array($attempt->status, [AttemptStatus::Created, AttemptStatus::Pending], true);
		$final = match ($attempt->returnResult) {
			ReturnResult::Fail => AttemptStatus::Failed,
			ReturnResult::Cancel => AttemptStatus::Cancelled,
			default => null,
		};

		if (!$open || $final === null) {
			return $open ? AttemptStatus::Pending : $attempt->status;
		}

		$this->attempts->markFinal($attempt->id, $final);
		$this->failOrder($attempt, sprintf(__('IPS plaćanje nije uspelo (kod %s)', 'djia-ips'), $response_code));

		return $final;
	}

	public function expire(Attempt $attempt): AttemptStatus {
		$status = $this->refresh($attempt);
		if (!in_array($status, [AttemptStatus::Created, AttemptStatus::Pending], true)) {
			return $status;
		}

		$current = $this->attempts->find($attempt->id);
		if (!$current instanceof Attempt || !in_array($current->status, [AttemptStatus::Created, AttemptStatus::Pending], true)) {
			return $current instanceof Attempt ? $current->status : $status;
		}

		$this->attempts->markFinal($attempt->id, AttemptStatus::Expired);
		$this->failOrder($attempt, __('IPS plaćanje je isteklo', 'djia-ips'));

		return AttemptStatus::Expired;
	}

	private function failOrder(Attempt $attempt, string $note): void {
		$order = wc_get_order($attempt->orderId);
		if ($order instanceof WC_Order
			&& $order->has_status(['pending', 'on-hold'])
			&& !$this->attempts->hasOtherOpenOrPaid($attempt->orderId, $attempt->id)
		) {
			$order->update_status('failed', $note);
		}
	}

}
