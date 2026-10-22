<?php

declare(strict_types=1);

namespace DjiaIps\Repositories;

use wpdb;

final readonly class ApiRequestRepository {

	public const string TABLENAME = 'djia_ips_api_requests';

	public function __construct(private wpdb $wpdb) {
	}

	public function table(): string {
		return $this->wpdb->prefix . self::TABLENAME;
	}

	public function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(self::schema($this->table(), $this->wpdb->get_charset_collate()));
	}

	public function deinstall(): void {
		$this->wpdb->query('DROP TABLE IF EXISTS ' . $this->table());
	}

	public function log(
		string $endpoint,
		string $method,
		string $url,
		?string $ips_order_id,
		?int $http_status,
		?string $request_body,
		?string $response_body,
		?string $error,
		int $duration_ms,
		?string $request_headers = null
	): void {
		$this->wpdb->insert(
			$this->table(),
			[
				'endpoint' => $endpoint,
				'method' => $method,
				'url' => mb_substr($url, 0, 500),
				'ips_order_id' => $ips_order_id,
				'http_status' => $http_status,
				'request_headers' => $request_headers,
				'request_body' => $this->mask_token($request_body),
				'response_body' => $this->mask_token($response_body),
				'error' => $error === null ? null : mb_substr($error, 0, 500),
				'duration_ms' => $duration_ms,
				'created_at' => current_time('mysql'),
			],
			['%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s']
		);
	}

	public function lastId(): int {
		return (int)$this->wpdb->get_var("SELECT COALESCE(MAX(id), 0) FROM {$this->table()}");
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function findAfter(int $id): array {
		return (array)$this->wpdb->get_results(
			$this->wpdb->prepare("SELECT * FROM {$this->table()} WHERE id > %d ORDER BY id", $id),
			ARRAY_A
		);
	}

	public function deleteOlderThan(string $before): int {
		$deleted = $this->wpdb->query(
			$this->wpdb->prepare("DELETE FROM {$this->table()} WHERE created_at < %s", $before)
		);

		return is_int($deleted) ? $deleted : 0;
	}

	private function mask_token(?string $body): ?string {
		if ($body === null) {
			return null;
		}

		return preg_replace('/("sessionToken"\s*:\s*")[^"]*(")/', '$1***$2', $body) ?? $body;
	}

	public static function schema(string $table, string $charset_collate): string {
		return "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			endpoint VARCHAR(50) NOT NULL,
			method VARCHAR(10) DEFAULT NULL,
			url VARCHAR(500) DEFAULT NULL,
			ips_order_id VARCHAR(20) DEFAULT NULL,
			http_status SMALLINT(6) DEFAULT NULL,
			request_headers TEXT DEFAULT NULL,
			request_body TEXT DEFAULT NULL,
			response_body TEXT DEFAULT NULL,
			error VARCHAR(500) DEFAULT NULL,
			duration_ms INT(10) UNSIGNED DEFAULT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id)
		) {$charset_collate};";
	}

}
