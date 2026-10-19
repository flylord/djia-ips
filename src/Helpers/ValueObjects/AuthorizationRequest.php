<?php

declare(strict_types=1);

namespace DjiaIps\Helpers\ValueObjects;

use DjiaIps\Helpers\Amount;

final readonly class AuthorizationRequest {

	public string $amount;

	public function __construct(
		public string $tid,
		float|int|string $amount,
		public string $orderId,
		public string $successSiteUrl,
		public string $failSiteUrl,
		public string $cancelSiteUrl,
		public ?string $callbackUrl = null
	) {
		$this->amount = Amount::format($amount);
	}

	/**
	 * @return array<string, string>
	 */
	public function toArray(): array {
		$body = [
			'tid' => $this->tid,
			'amount' => $this->amount,
			'orderId' => $this->orderId,
			'successSiteURL' => $this->successSiteUrl,
			'failSiteURL' => $this->failSiteUrl,
			'cancelSiteURL' => $this->cancelSiteUrl,
		];

		if ($this->callbackUrl !== null && $this->callbackUrl !== '') {
			$body['callbackURL'] = $this->callbackUrl;
		}

		return $body;
	}

}
