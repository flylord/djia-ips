<?php
declare(strict_types=1);

namespace DjiaIps\Admin;

use DjiaIps\Gateways\IpsGateway;
use WC_Order;

final readonly class Admin {
	public function __construct(
		private OrderMetabox $orderMetabox,
		private TransactionsPage $transactionsPage,
		private AjaxHandler $ajaxHandler
	) {
	}

	public function init(): void {
		$this->orderMetabox->init();
		$this->transactionsPage->init();
		$this->ajaxHandler->init();

		add_action('woocommerce_admin_order_data_after_order_details', [$this, 'render_refund_notice']);
	}

	public function render_refund_notice(mixed $order): void {
		if (!$order instanceof WC_Order || $order->get_payment_method() !== IpsGateway::ID) {
			return;
		}

		echo '<div class="notice notice-warning inline"><p>'
			. esc_html__('Povraćaj IPS uplate se radi preko banke. WooCommerce povraćaj samo beleži iznos, novac ne vraća.', 'djia-ips')
			. '</p></div>';
	}
}
