<?php

declare(strict_types=1);

namespace DjiaIps\Enums;

enum AttemptStatus: string {

	case Created = 'created';
	case Error = 'error';
	case Pending = 'pending';
	case Paid = 'paid';
	case Failed = 'failed';
	case Cancelled = 'cancelled';
	case Expired = 'expired';

	public function label(): string {
		return match ($this) {
			self::Created => __('Kreirano', 'djia-ips'),
			self::Error => __('Greška', 'djia-ips'),
			self::Pending => __('Na čekanju', 'djia-ips'),
			self::Paid => __('Plaćeno', 'djia-ips'),
			self::Failed => __('Neuspelo', 'djia-ips'),
			self::Cancelled => __('Otkazano', 'djia-ips'),
			self::Expired => __('Isteklo', 'djia-ips'),
		};
	}

	public function isOpen(): bool {
		return $this === self::Created || $this === self::Pending;
	}

}
