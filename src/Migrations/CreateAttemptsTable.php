<?php

declare(strict_types=1);

namespace DjiaIps\Migrations;

use DjiaIps\Repositories\AttemptRepository;
use RuntimeException;
use wpdb;

final readonly class CreateAttemptsTable {

	public const string ID = 'create_attempts_table';

	public function __construct(private wpdb $wpdb) {
	}

	public function __invoke(): void {
		$tablename = $this->wpdb->prefix . AttemptRepository::TABLENAME;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(AttemptRepository::schema($tablename, $this->wpdb->get_charset_collate()));

		if (!$this->table_exists($tablename)) {
			throw new RuntimeException(
				$this->wpdb->last_error !== ''
					? $this->wpdb->last_error
					: __('Tabela pokušaja nije kreirana.', 'djia-ips')
			);
		}
	}

	private function table_exists(string $tablename): bool {
		$found = $this->wpdb->get_var(
			$this->wpdb->prepare('SHOW TABLES LIKE %s', $this->wpdb->esc_like($tablename))
		);

		return $found !== null;
	}

}
