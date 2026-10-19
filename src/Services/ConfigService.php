<?php

declare(strict_types=1);

namespace DjiaIps\Services;

final readonly class ConfigService {

	public const string BASE_URL = 'DJIA_IPS_BASE_URL';

	public const string USER_ID = 'DJIA_IPS_USER_ID';

	public const string TID = 'DJIA_IPS_TID';

	public const int DEFAULT_PAYMENT_TIMEOUT = 15;

	public const array CONSTANTS = [self::BASE_URL, self::USER_ID, self::TID];

	public function getBaseUrl(): string {
		return rtrim($this->read(self::BASE_URL), '/');
	}

	public function getUserId(): string {
		return $this->read(self::USER_ID);
	}

	public function getTid(): string {
		return $this->read(self::TID);
	}

	public function getBaseUrlHost(): string {
		$host = wp_parse_url($this->getBaseUrl(), PHP_URL_HOST);

		return is_string($host) ? $host : '';
	}

	public function getPaymentTimeout(): int {
		$settings = get_option('woocommerce_djia_ips_settings', []);
		$minutes = is_array($settings) ? (int)($settings['payment_timeout'] ?? 0) : 0;

		return $minutes > 0 ? $minutes : self::DEFAULT_PAYMENT_TIMEOUT;
	}

	public function isDefined(string $constant): bool {
		return $this->read($constant) !== '';
	}

	/**
	 * @return list<string>
	 */
	public function getMissing(): array {
		return array_values(array_filter(
			self::CONSTANTS,
			fn(string $constant): bool => !$this->isDefined($constant)
		));
	}

	public function isComplete(): bool {
		return $this->getMissing() === [];
	}

	private function read(string $constant): string {
		if (!defined($constant)) {
			return '';
		}

		$value = constant($constant);

		return is_string($value) ? trim($value) : '';
	}

}
