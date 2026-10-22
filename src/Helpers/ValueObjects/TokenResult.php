<?php

declare(strict_types=1);

namespace DjiaIps\Helpers\ValueObjects;

final readonly class TokenResult {

	public function __construct(
		public string $sessionToken,
		public int $tokenExpiryTime
	) {
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public static function fromArray(array $data): self {
		return new self(
			(string)($data['sessionToken'] ?? ''),
			(int)($data['tokenExpiryTime'] ?? $data['tokenExpiriyTime'] ?? 0)
		);
	}

}
