<?php

declare(strict_types=1);

namespace DjiaIps\Templates;

use DjiaIps\Enums\AttemptStatus;

final class AttemptsTable {

	/**
	 * @param list<array<string, mixed>> $rows
	 */
	public static function render(array $rows): void {
		?>
		<table class="widefat striped djia-ips-attempts">
			<thead>
				<tr>
					<th><?php esc_html_e('#', 'djia-ips'); ?></th>
					<th><?php esc_html_e('orderId', 'djia-ips'); ?></th>
					<th><?php esc_html_e('Status', 'djia-ips'); ?></th>
					<th><?php esc_html_e('RP referenca', 'djia-ips'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ($rows === []) : ?>
					<tr><td colspan="4"><?php esc_html_e('Nema IPS pokušaja.', 'djia-ips'); ?></td></tr>
				<?php endif; ?>
				<?php foreach ($rows as $row) : ?>
					<?php $status = AttemptStatus::tryFrom((string)$row['status']); ?>
					<tr>
						<td><?php echo esc_html((string)$row['attempt']); ?></td>
						<td><?php echo esc_html((string)$row['ips_order_id']); ?></td>
						<td>
							<span class="djia-ips-status djia-ips-status-<?php echo esc_attr((string)$row['status']); ?>">
								<?php echo esc_html($status?->label() ?? (string)$row['status']); ?>
							</span>
							<?php if (!empty($row['response_code'])) : ?>
								<span class="description">(<?php echo esc_html((string)$row['response_code']); ?>)</span>
							<?php endif; ?>
						</td>
						<td><?php echo !empty($row['payment_reference']) ? esc_html((string)$row['payment_reference']) : '&mdash;'; ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

}
