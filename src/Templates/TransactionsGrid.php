<?php

declare(strict_types=1);

namespace DjiaIps\Templates;

use DjiaIps\Enums\AttemptStatus;

final class TransactionsGrid {

	/**
	 * @param list<array<string, mixed>>                                                           $rows
	 * @param array{status: string, order_id: int, term: string, date_from: string, date_to: string} $filters
	 */
	public static function render(array $rows, array $filters, int $total, int $per_page, int $current_page, string $page_slug): void {
		?>
		<form method="get" class="djia-ips-filters">
			<input type="hidden" name="page" value="<?php echo esc_attr($page_slug); ?>">
			<select name="status">
				<option value=""><?php esc_html_e('Svi statusi', 'djia-ips'); ?></option>
				<?php foreach (AttemptStatus::cases() as $status) : ?>
					<option value="<?php echo esc_attr($status->value); ?>" <?php selected($filters['status'], $status->value); ?>><?php echo esc_html($status->label()); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="number" min="1" name="order_id" placeholder="<?php esc_attr_e('Porudžbina', 'djia-ips'); ?>" value="<?php echo $filters['order_id'] > 0 ? esc_attr((string)$filters['order_id']) : ''; ?>">
			<input type="search" name="term" placeholder="<?php esc_attr_e('orderId ili RP referenca', 'djia-ips'); ?>" value="<?php echo esc_attr($filters['term']); ?>">
			<label><?php esc_html_e('Od', 'djia-ips'); ?> <input type="date" name="date_from" value="<?php echo esc_attr($filters['date_from']); ?>"></label>
			<label><?php esc_html_e('Do', 'djia-ips'); ?> <input type="date" name="date_to" value="<?php echo esc_attr($filters['date_to']); ?>"></label>
			<button type="submit" class="button"><?php esc_html_e('Filtriraj', 'djia-ips'); ?></button>
			<a class="button-link" href="<?php echo esc_url(admin_url('admin.php?page=' . $page_slug)); ?>"><?php esc_html_e('Poništi', 'djia-ips'); ?></a>
		</form>

		<table class="wp-list-table widefat fixed striped djia-ips-transactions">
			<thead>
				<tr>
					<th><?php esc_html_e('ID', 'djia-ips'); ?></th>
					<th><?php esc_html_e('Porudžbina', 'djia-ips'); ?></th>
					<th><?php esc_html_e('orderId', 'djia-ips'); ?></th>
					<th><?php esc_html_e('Iznos', 'djia-ips'); ?></th>
					<th><?php esc_html_e('Status', 'djia-ips'); ?></th>
					<th><?php esc_html_e('RP referenca', 'djia-ips'); ?></th>
					<th><?php esc_html_e('Kreirano', 'djia-ips'); ?></th>
					<th><?php esc_html_e('Plaćeno', 'djia-ips'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ($rows === []) : ?>
					<tr><td colspan="8"><?php esc_html_e('Nema IPS transakcija za izabrane filtere.', 'djia-ips'); ?></td></tr>
				<?php endif; ?>
				<?php foreach ($rows as $row) : ?>
					<?php
					$order = wc_get_order((int)$row['order_id']);
					$status = AttemptStatus::tryFrom((string)$row['status']);
					?>
					<tr>
						<td><?php echo esc_html((string)$row['id']); ?></td>
						<td>
							<?php if ($order) : ?>
								<a href="<?php echo esc_url($order->get_edit_order_url()); ?>">#<?php echo esc_html((string)$row['order_id']); ?></a>
							<?php else : ?>
								#<?php echo esc_html((string)$row['order_id']); ?>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html((string)$row['ips_order_id']); ?></td>
						<td><?php echo esc_html((string)$row['amount']); ?></td>
						<td>
							<?php echo esc_html($status?->label() ?? (string)$row['status']); ?>
							<?php if (!empty($row['response_code'])) : ?>
								<span class="description">(<?php echo esc_html((string)$row['response_code']); ?>)</span>
							<?php endif; ?>
						</td>
						<td><?php echo !empty($row['payment_reference']) ? esc_html((string)$row['payment_reference']) : '&mdash;'; ?></td>
						<td><?php echo esc_html((string)$row['created_at']); ?></td>
						<td><?php echo !empty($row['paid_at']) ? esc_html((string)$row['paid_at']) : '&mdash;'; ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		$total_pages = (int)ceil($total / max(1, $per_page));

		if ($total_pages < 2) {
			return;
		}

		$links = paginate_links([
			'base' => add_query_arg('paged', '%#%'),
			'format' => '',
			'prev_text' => '&laquo;',
			'next_text' => '&raquo;',
			'total' => $total_pages,
			'current' => $current_page,
			'type' => 'plain',
		]);
		?>
		<div class="tablenav">
			<div class="tablenav-pages">
				<span class="displaying-num"><?php echo esc_html(sprintf(__('%s stavki', 'djia-ips'), number_format_i18n($total))); ?></span>
				<span class="pagination-links"><?php echo is_string($links) ? wp_kses_post($links) : ''; ?></span>
			</div>
		</div>
		<?php
	}

}
