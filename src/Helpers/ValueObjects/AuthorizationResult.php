<?php

declare(strict_types=1);

namespace DjiaIps\Helpers\ValueObjects;

final readonly class AuthorizationResult {

	public function __construct(public string $qrCodeUrl) {
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public static function fromArray(array $data): self {
		return new self((string)($data['qrCodeURL'] ?? ''));
	}

}
