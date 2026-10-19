<?php

declare(strict_types=1);

namespace DjiaIps\Admin;

use DjiaIps\Enums\AttemptStatus;
use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Templates\TransactionsGrid;
use Symfony\Component\HttpFoundation\Request;

final readonly class TransactionsPage {

	public const string MENU_SLUG = 'djia-ips-transactions';

	private const int PER_PAGE = 50;

	public function __construct(
		private AttemptRepository $attempts,
		private Request $request
	) {
	}

	public function init(): void {
		add_action('admin_menu', [$this, 'admin_menu'], 60);
	}

	public function admin_menu(): void {
		add_submenu_page(
			'woocommerce',
			esc_html__('IPS transakcije', 'djia-ips'),
			esc_html__('IPS transakcije', 'djia-ips'),
			'manage_woocommerce',
			self::MENU_SLUG,
			[$this, 'render']
		);
	}

	public function render(): void {
		if (!current_user_can('manage_woocommerce')) {
			wp_die(esc_html__('Nemate dovoljna ovlašćenja za pristup ovoj stranici.', 'djia-ips'));
		}

		$filters = $this->filters();
		$current_page = max(1, (int)$this->request->query->get('paged', 1));
		?>
		<div class="wrap djia-ips-wrap">
			<h1><?php esc_html_e('IPS transakcije', 'djia-ips'); ?></h1>
			<?php
			TransactionsGrid::render(
				$this->attempts->search($filters, self::PER_PAGE, ($current_page - 1) * self::PER_PAGE),
				$filters,
				$this->attempts->count($filters),
				self::PER_PAGE,
				$current_page,
				self::MENU_SLUG
			);
			?>
		</div>
		<?php
	}

	/**
	 * @return array{status: string, order_id: int, term: string, date_from: string, date_to: string}
	 */
	private function filters(): array {
		$status = AttemptStatus::tryFrom($this->text('status'));

		return [
			'status' => $status === null ? '' : $status->value,
			'order_id' => max(0, (int)$this->text('order_id')),
			'term' => $this->text('term'),
			'date_from' => $this->date('date_from'),
			'date_to' => $this->date('date_to'),
		];
	}

	private function text(string $key): string {
		$value = $this->request->query->get($key, '');

		return is_string($value) ? sanitize_text_field(wp_unslash($value)) : '';
	}

	private function date(string $key): string {
		$value = $this->text($key);

		return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
	}

}
