<?php

declare(strict_types=1);

namespace DjiaIps\Helpers\ValueObjects;

final readonly class CallbackPayload {

	public function __construct(
		public string $tid,
		public string $amount,
		public string $orderId,
		public string $responseCode,
		public string $paymentReference
	) {
	}

	/**
	 * Returns null when a required field is missing or not a scalar.
	 *
	 * @param array<string, mixed> $data
	 */
	public static function fromArray(array $data): ?self {
		$values = [];
		foreach (['tid', 'amount', 'orderId', 'responseCode', 'paymentReference'] as $field) {
			if (!isset($data[$field]) || !is_scalar($data[$field]) || (string)$data[$field] === '') {
				return null;
			}

			$values[] = (string)$data[$field];
		}

		return new self(...$values);
	}

}
