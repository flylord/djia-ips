<?php

declare(strict_types=1);

namespace DjiaIps\Admin;

use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Templates\AttemptsTable;
use WC_Order;

final readonly class OrderMetabox {

	public const string ID = 'djia_ips_attempts';

	public function __construct(
		private AttemptRepository $attempts,
		private string $plugin_path,
		private string $plugin_url
	) {
	}

	public function init(): void {
		add_action('add_meta_boxes', [$this, 'register']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue']);
	}

	public function register(): void {
		add_meta_box(
			self::ID,
			__('IPS Skeniraj', 'djia-ips'),
			[$this, 'render'],
			wc_get_page_screen_id('shop-order'),
			'side',
			'high'
		);
	}

	public function render(mixed $post_or_order): void {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order($post_or_order->ID ?? 0);

		if (!$order instanceof WC_Order) {
			return;
		}

		$rows = $this->attempts->findRowsByOrder($order->get_id());
		?>
		<div class="djia-ips-metabox" data-order-id="<?php echo esc_attr((string)$order->get_id()); ?>">
			<div class="djia-ips-metabox-table">
				<?php AttemptsTable::render($rows); ?>
			</div>
			<?php if ($rows !== []) : ?>
				<p>
					<button type="button" class="button djia-ips-check-status"><?php esc_html_e('Proveri status', 'djia-ips'); ?></button>
					<span class="djia-ips-check-message" aria-live="polite"></span>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	public function enqueue(): void {
		$screen = get_current_screen();

		if ($screen === null || $screen->id !== wc_get_page_screen_id('shop-order')) {
			return;
		}

		$css = 'public/css/djia-ips-admin.css';
		$js = 'public/js/djia-ips-admin.js';

		wp_enqueue_style('djia-ips-admin', $this->plugin_url . $css, [], $this->version($css));
		wp_enqueue_script('djia-ips-admin', $this->plugin_url . $js, ['jquery'], $this->version($js), true);

		wp_localize_script('djia-ips-admin', 'djiaIpsAdmin', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'action' => AjaxHandler::ACTION,
			'nonce' => wp_create_nonce(AjaxHandler::ACTION),
			'strings' => [
				'checking' => __('Provera...', 'djia-ips'),
				'error' => __('Provera statusa nije uspela.', 'djia-ips'),
				'done' => __('Status je proveren.', 'djia-ips'),
			],
		]);
	}

	private function version(string $relative_path): string {
		$path = $this->plugin_path . $relative_path;

		return file_exists($path) ? (string)filemtime($path) : DJIA_IPS_VERSION;
	}

}
