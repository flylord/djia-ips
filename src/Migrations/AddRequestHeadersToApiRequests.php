<?php

declare(strict_types=1);

namespace DjiaIps\Migrations;

use DjiaIps\Repositories\ApiRequestRepository;
use RuntimeException;
use wpdb;

final readonly class AddRequestHeadersToApiRequests {

	public const string ID = 'add_request_headers_to_api_requests';

	public function __construct(private wpdb $wpdb) {
	}

	public function __invoke(): void {
		$tablename = $this->wpdb->prefix . ApiRequestRepository::TABLENAME;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(ApiRequestRepository::schema($tablename, $this->wpdb->get_charset_collate()));

		$columns = $this->wpdb->get_col("SHOW COLUMNS FROM {$tablename}");
		if (!in_array('request_headers', $columns, true)) {
			throw new RuntimeException(
				$this->wpdb->last_error !== ''
					? $this->wpdb->last_error
					: __('Kolona request_headers nije dodata.', 'djia-ips')
			);
		}
	}

}
