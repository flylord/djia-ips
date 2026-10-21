<?php

declare(strict_types=1);

namespace DjiaIps\Repositories;

use DjiaIps\Enums\AttemptStatus;
use DjiaIps\Enums\ReturnResult;
use DjiaIps\Helpers\ValueObjects\Attempt;
use wpdb;

final readonly class AttemptRepository {

	public const string TABLENAME = 'djia_ips_attempts';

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

	public function nextAttemptNumber(int $order_id): int {
		$max = $this->wpdb->get_var(
			$this->wpdb->prepare("SELECT MAX(attempt) FROM {$this->table()} WHERE order_id = %d", $order_id)
		);

		return (int)$max + 1;
	}

	public function insert(
		int $order_id,
		int $attempt,
		string $ips_order_id,
		string $tid,
		string $return_token,
		string $amount
	): ?Attempt {
		$now = current_time('mysql');

		$inserted = $this->wpdb->insert(
			$this->table(),
			[
				'order_id' => $order_id,
				'attempt' => $attempt,
				'ips_order_id' => $ips_order_id,
				'tid' => $tid,
				'return_token' => $return_token,
				'amount' => $amount,
				'status' => AttemptStatus::Created->value,
				'created_at' => $now,
				'updated_at' => $now,
			],
			['%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s']
		);

		return $inserted === false ? null : $this->find($this->wpdb->insert_id);
	}

	public function find(int $id): ?Attempt {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare("SELECT * FROM {$this->table()} WHERE id = %d", $id),
			ARRAY_A
		);

		return is_array($row) ? Attempt::fromRow($row) : null;
	}

	public function findLatestByOrder(int $order_id): ?Attempt {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare("SELECT * FROM {$this->table()} WHERE order_id = %d ORDER BY attempt DESC LIMIT 1", $order_id),
			ARRAY_A
		);

		return is_array($row) ? Attempt::fromRow($row) : null;
	}

	public function findByReturnToken(string $return_token): ?Attempt {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare("SELECT * FROM {$this->table()} WHERE return_token = %s", $return_token),
			ARRAY_A
		);

		return is_array($row) ? Attempt::fromRow($row) : null;
	}

	public function findByIpsOrderId(string $ips_order_id): ?Attempt {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare("SELECT * FROM {$this->table()} WHERE ips_order_id = %s", $ips_order_id),
			ARRAY_A
		);

		return is_array($row) ? Attempt::fromRow($row) : null;
	}

	/**
	 * @return list<Attempt>
	 */
	public function findOpenByOrder(int $order_id): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE order_id = %d AND status IN (%s, %s) ORDER BY attempt",
				$order_id,
				AttemptStatus::Created->value,
				AttemptStatus::Pending->value
			),
			ARRAY_A
		);

		return array_map(Attempt::fromRow(...), is_array($rows) ? $rows : []);
	}

	/**
	 * @return list<Attempt>
	 */
	public function findForReconcile(string $open_before, string $final_after, int $limit): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE (status IN (%s, %s) AND created_at < %s) OR (status IN (%s, %s, %s) AND created_at > %s) ORDER BY id LIMIT %d",
				AttemptStatus::Created->value,
				AttemptStatus::Pending->value,
				$open_before,
				AttemptStatus::Failed->value,
				AttemptStatus::Cancelled->value,
				AttemptStatus::Expired->value,
				$final_after,
				$limit
			),
			ARRAY_A
		);

		return array_map(Attempt::fromRow(...), is_array($rows) ? $rows : []);
	}

	/**
	 * @return list<Attempt>
	 */
	public function findByOrder(int $order_id): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare("SELECT * FROM {$this->table()} WHERE order_id = %d ORDER BY attempt", $order_id),
			ARRAY_A
		);

		return array_map(Attempt::fromRow(...), is_array($rows) ? $rows : []);
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function findRowsByOrder(int $order_id): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare("SELECT * FROM {$this->table()} WHERE order_id = %d ORDER BY attempt", $order_id),
			ARRAY_A
		);

		return is_array($rows) ? $rows : [];
	}

	/**
	 * @param array{status?: string, order_id?: int, term?: string, date_from?: string, date_to?: string} $filters
	 *
	 * @return list<array<string, mixed>>
	 */
	public function search(array $filters, int $limit, int $offset): array {
		[$where, $values] = $this->buildWhere($filters);

		$values[] = $limit;
		$values[] = $offset;

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT * FROM {$this->table()} {$where} ORDER BY id DESC LIMIT %d OFFSET %d",
				...$values
			),
			ARRAY_A
		);

		return is_array($rows) ? $rows : [];
	}

	/**
	 * @param array{status?: string, order_id?: int, term?: string, date_from?: string, date_to?: string} $filters
	 */
	public function count(array $filters): int {
		[$where, $values] = $this->buildWhere($filters);

		$sql = "SELECT COUNT(*) FROM {$this->table()} {$where}";

		return (int)$this->wpdb->get_var($values === [] ? $sql : $this->wpdb->prepare($sql, ...$values));
	}

	/**
	 * @param array{status?: string, order_id?: int, term?: string, date_from?: string, date_to?: string} $filters
	 *
	 * @return array{0: string, 1: list<int|string>}
	 */
	private function buildWhere(array $filters): array {
		$conditions = [];
		$values = [];

		if (($filters['status'] ?? '') !== '') {
			$conditions[] = 'status = %s';
			$values[] = $filters['status'];
		}

		if (($filters['order_id'] ?? 0) > 0) {
			$conditions[] = 'order_id = %d';
			$values[] = $filters['order_id'];
		}

		if (($filters['term'] ?? '') !== '') {
			$like = '%' . $this->wpdb->esc_like($filters['term']) . '%';
			$conditions[] = '(ips_order_id LIKE %s OR payment_reference LIKE %s)';
			$values[] = $like;
			$values[] = $like;
		}

		if (($filters['date_from'] ?? '') !== '') {
			$conditions[] = 'created_at >= %s';
			$values[] = $filters['date_from'] . ' 00:00:00';
		}

		if (($filters['date_to'] ?? '') !== '') {
			$conditions[] = 'created_at <= %s';
			$values[] = $filters['date_to'] . ' 23:59:59';
		}

		return [$conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions), $values];
	}

	public function markPending(int $id, string $qr_code_url): void {
		$this->wpdb->update(
			$this->table(),
			['status' => AttemptStatus::Pending->value, 'qr_code_url' => $qr_code_url, 'updated_at' => current_time('mysql')],
			['id' => $id],
			['%s', '%s', '%s'],
			['%d']
		);
	}

	public function markError(int $id): void {
		$this->wpdb->update(
			$this->table(),
			['status' => AttemptStatus::Error->value, 'updated_at' => current_time('mysql')],
			['id' => $id],
			['%s', '%s'],
			['%d']
		);
	}

	public function markReturnResult(int $id, ReturnResult $result): void {
		$this->wpdb->update(
			$this->table(),
			['return_result' => $result->value, 'updated_at' => current_time('mysql')],
			['id' => $id],
			['%s', '%s'],
			['%d']
		);
	}

	public function markChecked(int $id, string $response_code): void {
		$now = current_time('mysql');

		$this->wpdb->update(
			$this->table(),
			['response_code' => $response_code, 'last_checked_at' => $now, 'updated_at' => $now],
			['id' => $id],
			['%s', '%s', '%s'],
			['%d']
		);
	}

	public function markPaid(int $id, string $payment_reference, string $paid_at): bool {
		$changed = $this->wpdb->query(
			$this->wpdb->prepare(
				"UPDATE {$this->table()} SET status = %s, payment_reference = %s, paid_at = %s, updated_at = %s WHERE id = %d AND status <> %s",
				AttemptStatus::Paid->value,
				$payment_reference,
				$paid_at,
				current_time('mysql'),
				$id,
				AttemptStatus::Paid->value
			)
		);

		return $changed === 1;
	}

	public function markFinal(int $id, AttemptStatus $status): void {
		$this->wpdb->update(
			$this->table(),
			['status' => $status->value, 'updated_at' => current_time('mysql')],
			['id' => $id],
			['%s', '%s'],
			['%d']
		);
	}

	public function hasOtherPaid(int $order_id, int $except_id): bool {
		return $this->countOther($order_id, $except_id, [AttemptStatus::Paid]) > 0;
	}

	public function hasOtherOpenOrPaid(int $order_id, int $except_id): bool {
		return $this->countOther(
			$order_id,
			$except_id,
			[AttemptStatus::Created, AttemptStatus::Pending, AttemptStatus::Paid]
		) > 0;
	}

	/**
	 * @param list<AttemptStatus> $statuses
	 */
	private function countOther(int $order_id, int $except_id, array $statuses): int {
		$placeholders = implode(', ', array_fill(0, count($statuses), '%s'));

		return (int)$this->wpdb->get_var(
			$this->wpdb->prepare(
				"SELECT COUNT(*) FROM {$this->table()} WHERE order_id = %d AND id <> %d AND status IN ({$placeholders})",
				$order_id,
				$except_id,
				...array_map(static fn(AttemptStatus $status): string => $status->value, $statuses)
			)
		);
	}

	public static function schema(string $table, string $charset_collate): string {
		return "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT(20) UNSIGNED NOT NULL,
			attempt SMALLINT(5) UNSIGNED NOT NULL,
			ips_order_id VARCHAR(20) NOT NULL,
			tid VARCHAR(16) NOT NULL,
			return_token CHAR(32) NOT NULL,
			amount DECIMAL(12,2) NOT NULL,
			status VARCHAR(20) NOT NULL,
			response_code VARCHAR(10) DEFAULT NULL,
			payment_reference VARCHAR(64) DEFAULT NULL,
			qr_code_url VARCHAR(500) DEFAULT NULL,
			return_result VARCHAR(10) DEFAULT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			paid_at DATETIME DEFAULT NULL,
			last_checked_at DATETIME DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY ips_order_id (ips_order_id),
			UNIQUE KEY return_token (return_token),
			KEY order_id (order_id),
			KEY status_created_at (status, created_at)
		) {$charset_collate};";
	}

}
