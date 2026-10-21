<?php
declare(strict_types=1);

namespace DjiaIps\Services;

use DjiaIps\Repositories\ApiRequestRepository;
use DjiaIps\Repositories\AttemptRepository;
use wpdb;

final readonly class PluginService {

	public function __construct(
		private wpdb $wpdb,
		private AttemptRepository $attemptRepository,
		private ApiRequestRepository $apiRequestRepository,
	) {
	}

	public function install(): void {
		$this->attemptRepository->install();
		$this->apiRequestRepository->install();
	}

	public function deactivate(): void {
	}

	public function uninstall(): void {
		$this->attemptRepository->deinstall();
		$this->apiRequestRepository->deinstall();
		$this->delete_options('djia_ips_%');
	}

	private function delete_options(string $pattern): void {
		$this->wpdb->query($this->wpdb->prepare(
			"DELETE FROM {$this->wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$pattern,
			'_transient_' . $pattern,
			'_transient_timeout_' . $pattern
		));
	}
}
