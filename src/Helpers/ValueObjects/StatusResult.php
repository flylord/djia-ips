<?php

declare(strict_types=1);

namespace DjiaIps\Helpers\ValueObjects;

final readonly class StatusResult {

	public const string CODE_PAID = '00';

	public function __construct(
		public string $responseCode,
		public string $paymentReference
	) {
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public static function fromArray(array $data): self {
		return new self(
			(string)($data['responseCode'] ?? ''),
			(string)($data['paymentReference'] ?? '')
		);
	}

	public function isPaid(): bool {
		return $this->responseCode === self::CODE_PAID;
	}

}
