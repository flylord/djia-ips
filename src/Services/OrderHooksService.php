<?php

declare(strict_types=1);

namespace DjiaIps\Services;

use DjiaIps\Gateways\IpsGateway;
use DjiaIps\Repositories\AttemptRepository;
use WC_Order;

final readonly class OrderHooksService {

	public function __construct(private AttemptRepository $attempts) {
	}

	public function init(): void {
		add_filter('woocommerce_cancel_unpaid_order', [$this, 'keep_order_with_open_attempt'], 10, 2);
	}

	public function keep_order_with_open_attempt(mixed $cancel, mixed $order): mixed {
		if (!$order instanceof WC_Order || $order->get_payment_method() !== IpsGateway::ID) {
			return $cancel;
		}

		return $this->attempts->findOpenByOrder($order->get_id()) === [] ? $cancel : false;
	}

}
