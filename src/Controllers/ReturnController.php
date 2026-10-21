<?php

declare(strict_types=1);

namespace DjiaIps\Controllers;

use DjiaIps\Enums\AttemptStatus;
use DjiaIps\Enums\ReturnResult;
use DjiaIps\Gateways\IpsGateway;
use DjiaIps\Helpers\ValueObjects\Attempt;
use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Services\PaymentStatusService;
use Symfony\Component\HttpFoundation\Request;
use WC_Order;
use WC_Payment_Gateway;

final readonly class ReturnController {

	public const string ENDPOINT = 'djia_ips_return';

	public function __construct(
		private Request $request,
		private AttemptRepository $attempts,
		private PaymentStatusService $statusService
	) {
	}

	public function init(): void {
		add_action('woocommerce_api_' . self::ENDPOINT, [$this, 'handle']);
	}

	public function handle(): void {
		$query = $this->request->query->all();
		$token = is_string($query['ref'] ?? null) ? sanitize_text_field($query['ref']) : '';
		$result = is_string($query['result'] ?? null) ? ReturnResult::tryFrom($query['result']) : null;

		$attempt = $token === '' ? null : $this->attempts->findByReturnToken($token);
		$order = $attempt instanceof Attempt ? wc_get_order($attempt->orderId) : null;
		if (!$attempt instanceof Attempt || !$order instanceof WC_Order) {
			$this->redirect(wc_get_cart_url(), __('Povratak sa plaćanja nije prepoznat. Pokušajte ponovo.', 'djia-ips'));
		}

		if ($result instanceof ReturnResult) {
			$this->attempts->markReturnResult($attempt->id, $result);
		}

		$attempt = $this->attempts->find($attempt->id) ?? $attempt;

		match ($this->statusService->refresh($attempt)) {
			AttemptStatus::Paid => $this->redirect($this->paidUrl($order)),
			AttemptStatus::Failed, AttemptStatus::Cancelled => $this->redirect(
				$order->get_checkout_payment_url(),
				__('IPS Plaćanje nije uspešno, vaš račun nije zadužen. Možete pokušati ponovo generisanjem novog IPS QR koda', 'djia-ips')
			),
			default => $this->redirect(
				$order->get_checkout_order_received_url(),
				__('Plaćanje se proverava. Potvrdu ćete dobiti e-mailom.', 'djia-ips'),
				'notice'
			),
		};
	}

	private function paidUrl(WC_Order $order): string {
		$gateway = WC()->payment_gateways()->payment_gateways()[IpsGateway::ID] ?? null;

		return $gateway instanceof WC_Payment_Gateway ? $gateway->get_return_url($order) : $order->get_checkout_order_received_url();
	}

	private function redirect(string $url, string $message = '', string $type = 'error'): never {
		if ($message !== '') {
			$session = WC()->session;
			if ($session !== null && !$session->has_session()) {
				$session->set_customer_session_cookie(true);
			}
			wc_add_notice($message, $type);
		}

		wp_safe_redirect($url);
		exit;
	}

}
