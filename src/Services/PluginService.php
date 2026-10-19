<?php
declare(strict_types=1);

namespace DjiaIps\Services;

use DjiaIps\Repositories\ApiRequestRepository;
use DjiaIps\Repositories\AttemptRepository;
use wpdb;

final readonly class PluginService {

	public function __construct(private wpdb $wpdb) {
	}

	public function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $this->wpdb->get_charset_collate();

		dbDelta(AttemptRepository::schema($this->wpdb->prefix . AttemptRepository::TABLENAME, $charset_collate));
		dbDelta(ApiRequestRepository::schema($this->wpdb->prefix . ApiRequestRepository::TABLENAME, $charset_collate));
	}

	public function deactivate(): void {
	}

	public function uninstall(): void {
		$this->drop_table(AttemptRepository::TABLENAME);
		$this->drop_table(ApiRequestRepository::TABLENAME);
		$this->delete_options('djia_ips_%');
	}

	private function drop_table(string $tablename): void {
		$this->wpdb->query('DROP TABLE IF EXISTS ' . $this->wpdb->prefix . $tablename);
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
