<?php

declare(strict_types=1);

namespace DjiaIps\Helpers\ValueObjects;

use DjiaIps\Enums\AttemptStatus;
use DjiaIps\Enums\ReturnResult;

final readonly class Attempt {

	public function __construct(
		public int $id,
		public int $orderId,
		public int $attempt,
		public string $ipsOrderId,
		public string $tid,
		public string $returnToken,
		public string $amount,
		public AttemptStatus $status,
		public ?string $qrCodeUrl,
		public ?ReturnResult $returnResult = null
	) {
	}

	/**
	 * @param array<string, mixed> $row
	 */
	public static function fromRow(array $row): self {
		return new self(
			(int)$row['id'],
			(int)$row['order_id'],
			(int)$row['attempt'],
			(string)$row['ips_order_id'],
			(string)$row['tid'],
			(string)$row['return_token'],
			(string)$row['amount'],
			AttemptStatus::from((string)$row['status']),
			isset($row['qr_code_url']) ? (string)$row['qr_code_url'] : null,
			isset($row['return_result']) ? ReturnResult::tryFrom((string)$row['return_result']) : null
		);
	}

}
