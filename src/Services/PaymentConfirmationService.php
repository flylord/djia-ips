<?php

declare(strict_types=1);

namespace DjiaIps\Services;

use Automattic\WooCommerce\Enums\OrderStatus;
use DjiaIps\Enums\AttemptStatus;
use DjiaIps\Gateways\IpsGateway;
use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Templates\PaymentConfirmation;
use WC_Email;
use WC_Order;

final readonly class PaymentConfirmationService {

	public const array EMAIL_IDS = [
		'customer_processing_order',
		'customer_completed_order',
		'customer_on_hold_order',
		'customer_failed_order',
		'new_order',
	];

	public const string GATEWAY_SETTINGS_OPTION = 'woocommerce_djia_ips_settings';

	public function __construct(private AttemptRepository $attempts) {
	}

	public function init(): void {
		add_action('woocommerce_thankyou_djia_ips', [$this, 'render_thankyou']);
		add_action('woocommerce_email_after_order_table', [$this, 'render_email'], 10, 4);
	}

	public function render_thankyou(mixed $order_id): void {
		$order = wc_get_order((int)$order_id);
		if (!$order instanceof WC_Order || $order->get_payment_method() !== IpsGateway::ID) {
			return;
		}

		echo wp_kses_post(PaymentConfirmation::render($this->build($order)));
	}

	public function render_email(mixed $order, mixed $sent_to_admin, mixed $plain_text, mixed $email): void {
		if (!$order instanceof WC_Order || !$email instanceof WC_Email || !in_array($email->id, self::EMAIL_IDS, true)) {
			return;
		}

		if ($order->get_payment_method() !== IpsGateway::ID) {
			return;
		}

		$plain = (bool)$plain_text;
		$output = PaymentConfirmation::render($this->build($order), $plain);

		echo $plain ? $output : wp_kses_post($output);
	}

	/**
	 * @return array{outcome: string, success: bool, merchant: array<string, string>, transaction: array<string, string>}
	 */
	public function build(WC_Order $order): array {
		$reference = (string)$order->get_meta(PaymentStatusService::META_PAYMENT_REFERENCE);
		$paid_at = (string)$order->get_meta(PaymentStatusService::META_PAID_AT);
		$paid = $reference !== '';

		$attempt = $this->attempts->findLatestByOrder($order->get_id());
		$failed = !$paid && (
			$order->get_status() === OrderStatus::FAILED
			|| ($attempt !== null && in_array($attempt->status, [AttemptStatus::Failed, AttemptStatus::Cancelled, AttemptStatus::Expired], true))
		);

		$outcome = match (true) {
			$paid => __('Plaćanje je izvršeno', 'djia-ips'),
			$failed => __('IPS Plaćanje nije uspešno, vaš račun nije zadužen. Možete pokušati ponovo generisanjem novog IPS QR koda', 'djia-ips'),
			default => __('Plaćanje se proverava', 'djia-ips'),
		};

		$transaction = [
			__('Broj porudžbine', 'djia-ips') => (string)$order->get_order_number(),
			__('Iznos', 'djia-ips') => html_entity_decode(wp_strip_all_tags(wc_price($order->get_total(), ['currency' => $order->get_currency()])), ENT_QUOTES, 'UTF-8'),
			__('Status', 'djia-ips') => wc_get_order_status_name($order->get_status()),
		];

		if ($paid) {
			$transaction[__('RP referenca', 'djia-ips')] = $reference;
			$transaction[__('Datum plaćanja', 'djia-ips')] = $paid_at;
		}

		$settings = get_option(self::GATEWAY_SETTINGS_OPTION, []);
		$settings = is_array($settings) ? $settings : [];
		$transaction[__('Broj računa trgovca', 'djia-ips')] = (string)($settings['merchant_account'] ?? '');

		return [
			'outcome' => $outcome,
			'success' => $paid,
			'merchant' => $this->merchant($settings),
			'transaction' => array_filter($transaction, static fn(string $value): bool => $value !== ''),
		];
	}

	/**
	 * @param array<mixed> $settings
	 *
	 * @return array<string, string>
	 */
	private function merchant(array $settings): array {
		$address = array_filter([
			(string)get_option('woocommerce_store_address', ''),
			(string)get_option('woocommerce_store_address_2', ''),
			trim(get_option('woocommerce_store_postcode', '') . ' ' . get_option('woocommerce_store_city', '')),
		], static fn(string $part): bool => $part !== '');

		$merchant = [
			__('Naziv trgovca', 'djia-ips') => (string)get_bloginfo('name'),
			__('PIB', 'djia-ips') => (string)($settings['merchant_pib'] ?? ''),
			__('Adresa', 'djia-ips') => implode(', ', $address),
			__('E-mail', 'djia-ips') => (string)get_option('woocommerce_email_from_address', get_option('admin_email', '')),
		];

		return array_filter($merchant, static fn(string $value): bool => $value !== '');
	}

}
