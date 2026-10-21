<?php

declare(strict_types=1);

namespace DjiaIps\Helpers\ValueObjects;

final readonly class AuthorizationRequest {

	public function __construct(
		public string $tid,
		public string $amount,
		public string $orderId,
		public string $successSiteUrl,
		public string $failSiteUrl,
		public string $cancelSiteUrl,
		public ?string $callbackUrl = null
	) {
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
