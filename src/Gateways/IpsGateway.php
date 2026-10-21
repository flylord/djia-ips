<?php

declare(strict_types=1);

namespace DjiaIps\Gateways;

use DjiaIps\Services\ConfigService;
use DjiaIps\Services\PaymentService;
use DjiaIps\System\Container;
use WC_Order;
use WC_Payment_Gateway;

final class IpsGateway extends WC_Payment_Gateway {

	public const string ID = 'djia_ips';

	private const string CURRENCY = 'RSD';

	public static function init(): self {
		/* @var IpsGateway $gateway */
		$gateway = Container::getInstance()->get(self::class);

		$gateway->method_title = __('IPS Skeniraj', 'djia-ips');
		$gateway->method_description = __('Plaćanje skeniranjem IPS QR koda preko Payten IPS PGW.', 'djia-ips');

		$gateway->init_form_fields();
		$gateway->init_settings();

		$gateway->title = (string)$gateway->get_option('title');
		$gateway->description = (string)$gateway->get_option('description');
		$gateway->enabled = (string)$gateway->get_option('enabled');

		add_action('woocommerce_update_options_payment_gateways_' . $gateway->id, [$gateway, 'process_admin_options']);

		return $gateway;
	}

	public function __construct(private readonly ConfigService $config, private readonly string $plugin_url) {
		$this->id = self::ID;
		$this->has_fields = false;
		$this->supports = ['products'];
	}

	public function init_form_fields(): void {
		$this->form_fields = [
			'enabled' => [
				'title' => __('Uključi/Isključi', 'djia-ips'),
				'type' => 'checkbox',
				'label' => __('Uključi IPS Skeniraj', 'djia-ips'),
				'default' => 'no',
			],
			'title' => [
				'title' => __('Naziv', 'djia-ips'),
				'type' => 'text',
				'description' => __('Naziv koji kupac vidi na blagajni.', 'djia-ips'),
				'default' => __('IPS Skeniraj', 'djia-ips'),
				'desc_tip' => true,
			],
			'description' => [
				'title' => __('Opis', 'djia-ips'),
				'type' => 'textarea',
				'description' => __('Opis koji kupac vidi na blagajni.', 'djia-ips'),
				'default' => __('Platite skeniranjem IPS QR koda u aplikaciji vaše banke.', 'djia-ips'),
				'desc_tip' => true,
			],
			'merchant_account' => [
				'title' => __('Račun trgovca', 'djia-ips'),
				'type' => 'text',
				'description' => __('Broj računa kod Raiffeisen banke koji se navodi u potvrdi o plaćanju.', 'djia-ips'),
				'default' => '',
				'desc_tip' => true,
			],
			'merchant_pib' => [
				'title' => __('PIB trgovca', 'djia-ips'),
				'type' => 'text',
				'description' => __('PIB koji se navodi u potvrdi o plaćanju.', 'djia-ips'),
				'default' => '',
				'desc_tip' => true,
			],
			'payment_timeout' => [
				'title' => __('Rok za plaćanje (minuta)', 'djia-ips'),
				'type' => 'number',
				'description' => __('Koliko minuta kupac ima da plati skeniranjem QR koda.', 'djia-ips'),
				'default' => '15',
				'desc_tip' => true,
				'custom_attributes' => ['min' => '1', 'step' => '1'],
			],
		];
	}

	public function admin_options(): void {
		echo '<h2>' . esc_html($this->get_method_title()) . '</h2>';
		echo wp_kses_post(wpautop($this->get_method_description()));
		echo '<h3>' . esc_html__('Podešavanja u wp-config.php', 'djia-ips') . '</h3>';
		echo '<table class="widefat striped" style="max-width:600px"><tbody>';

		foreach (ConfigService::CONSTANTS as $constant) {
			$status = $this->config->isDefined($constant) ? esc_html__('definisano', 'djia-ips') : '<strong style="color:#b32d2e">' . esc_html__('nedostaje', 'djia-ips') . '</strong>';

			printf('<tr><td><code>%s</code></td><td>%s</td></tr>', esc_html($constant), $status);
		}

		if ($this->config->isDefined(ConfigService::TID)) {
			printf(
				'<tr><td>%s</td><td><code>%s</code></td></tr>',
				esc_html__('TID', 'djia-ips'),
				esc_html($this->config->getTid())
			);
		}

		if ($this->config->isDefined(ConfigService::BASE_URL)) {
			printf(
				'<tr><td>%s</td><td><code>%s</code></td></tr>',
				esc_html__('Adresa servera', 'djia-ips'),
				esc_html($this->config->getBaseUrlHost())
			);
		}

		echo '</tbody></table>';
		echo '<table class="form-table">' . $this->generate_settings_html($this->get_form_fields(), false) . '</table>';
	}

	/**
	 * @param int $order_id
	 *
	 * @return array{result: string, redirect?: string}
	 */
	public function process_payment($order_id): array {
		$order = wc_get_order($order_id);
		if (!$order instanceof WC_Order) {
			wc_add_notice(__('Porudžbina nije pronađena.', 'djia-ips'), 'error');

			return ['result' => 'failure'];
		}

		/* @var PaymentService $paymentService */
		$paymentService = Container::getInstance()->get(PaymentService::class);

		return $paymentService->start($order, $this->get_return_url($order));
	}

	public function is_available(): bool {
		if (!parent::is_available()) {
			return false;
		}

		if (!$this->config->isComplete()) {
			return false;
		}

		return $this->getCurrentCurrency() === self::CURRENCY;
	}

	public function get_icon(): string {
		$icon = sprintf(
			'<img src="%s" alt="%s" style="max-height:32px;width:auto" />',
			esc_url($this->plugin_url . 'public/images/ips-skeniraj.png'),
			esc_attr($this->get_title())
		);

		return (string)apply_filters('woocommerce_gateway_icon', $icon, $this->id);
	}

	private function getCurrentCurrency(): string {
		if (is_wc_endpoint_url('order-pay')) {
			$order = wc_get_order(absint(get_query_var('order-pay')));

			if ($order instanceof WC_Order) {
				return $order->get_currency();
			}
		}

		return get_woocommerce_currency();
	}

}
