<?php
declare(strict_types=1);

namespace DjiaIps;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use DjiaIps\Admin\Admin;
use DjiaIps\Commands\IpsCommand;
use DjiaIps\Crons\ApiLogCleanupAction;
use DjiaIps\Crons\ReconcileAction;
use DjiaIps\Gateways\IpsGateway;
use DjiaIps\Controllers\CallbackController;
use DjiaIps\Controllers\ReturnController;
use DjiaIps\Migrations\AddMethodUrlToApiRequests;
use DjiaIps\Migrations\AddRequestHeadersToApiRequests;
use DjiaIps\Migrations\CreateApiRequestsTable;
use DjiaIps\Migrations\CreateAttemptsTable;
use DjiaIps\Services\DatabaseMigrationService;
use DjiaIps\Services\OrderHooksService;
use DjiaIps\Services\PaymentConfirmationService;
use DjiaIps\Services\PaymentSchedulerService;
use DjiaIps\Services\PluginService;
use DjiaIps\System\Container;
use WP_CLI;

final class MainDjiaIps {

	public function __construct(
		private readonly string $plugin_file,
		private readonly PluginService $pluginService,
		private readonly PaymentSchedulerService $schedulerService
	) {
	}

	public function init(): void {
		register_activation_hook($this->plugin_file, [$this, 'activate']);
		register_deactivation_hook($this->plugin_file, [$this, 'deactivate']);

		$this->run_migrations();
		$this->actions();
	}

	public function actions(): void {
		add_action('plugins_loaded', [$this, 'wp_init']);
		add_action('before_woocommerce_init', [$this, 'declare_woocommerce_compatibility']);
		add_filter('woocommerce_payment_gateways', [$this, 'register_gateway']);

		if (is_admin()) {
			/* @var Admin $admin */
			$admin = Container::getInstance()->get(Admin::class);
			$admin->init();
		}

		/* @var ReturnController $returnController */
		$returnController = Container::getInstance()->get(ReturnController::class);
		$returnController->init();

		/* @var CallbackController $callbackController */
		$callbackController = Container::getInstance()->get(CallbackController::class);
		$callbackController->init();

		$this->crons();
		$this->commands();
	}

	public function wp_init(): void {
		load_plugin_textdomain('djia-ips', false, dirname(plugin_basename($this->plugin_file)) . '/languages');
	}

	/**
	 * @param array<int, string|object> $gateways
	 *
	 * @return array<int, string|object>
	 */
	public function register_gateway(array $gateways): array {
		$gateways[] = IpsGateway::init();

		return $gateways;
	}

	public function declare_woocommerce_compatibility(): void {
		if (!class_exists(FeaturesUtil::class)) {
			return;
		}

		FeaturesUtil::declare_compatibility('custom_order_tables', $this->plugin_file, true);
		FeaturesUtil::declare_compatibility('cart_checkout_blocks', $this->plugin_file, false);
	}

	private function run_migrations(): void {
		/* @var DatabaseMigrationService $migration_service */
		$migration_service = Container::getInstance()->get(DatabaseMigrationService::class);

		/* @var CreateAttemptsTable $attempts_table */
		$attempts_table = Container::getInstance()->get(CreateAttemptsTable::class);

		/* @var CreateApiRequestsTable $api_requests_table */
		$api_requests_table = Container::getInstance()->get(CreateApiRequestsTable::class);

		/* @var AddMethodUrlToApiRequests $method_url */
		$method_url = Container::getInstance()->get(AddMethodUrlToApiRequests::class);

		/* @var AddRequestHeadersToApiRequests $request_headers */
		$request_headers = Container::getInstance()->get(AddRequestHeadersToApiRequests::class);

		$migration_service->register_migration(CreateAttemptsTable::ID, $attempts_table);
		$migration_service->register_migration(CreateApiRequestsTable::ID, $api_requests_table);
		$migration_service->register_migration(AddMethodUrlToApiRequests::ID, $method_url);
		$migration_service->register_migration(AddRequestHeadersToApiRequests::ID, $request_headers);

		$migration_service->check_and_execute();
	}

	private function crons(): void {
		$this->schedulerService->init();

		/* @var ReconcileAction $reconcileAction */
		$reconcileAction = Container::getInstance()->get(ReconcileAction::class);
		$reconcileAction->init();

		/* @var ApiLogCleanupAction $apiLogCleanupAction */
		$apiLogCleanupAction = Container::getInstance()->get(ApiLogCleanupAction::class);
		$apiLogCleanupAction->init();

		/* @var OrderHooksService $orderHooksService */
		$orderHooksService = Container::getInstance()->get(OrderHooksService::class);
		$orderHooksService->init();

		/* @var PaymentConfirmationService $confirmationService */
		$confirmationService = Container::getInstance()->get(PaymentConfirmationService::class);
		$confirmationService->init();
	}

	private function commands(): void {
		if (!defined('WP_CLI') || !WP_CLI) {
			return;
		}

		/* @var IpsCommand $ipsCommand */
		$ipsCommand = Container::getInstance()->get(IpsCommand::class);
		WP_CLI::add_command(IpsCommand::COMMAND_NAME, $ipsCommand);
	}

	public function activate(): void {
		$this->pluginService->install();
	}

	public function deactivate(): void {
		$this->schedulerService->unscheduleAll();

		$this->pluginService->deactivate();
	}
}
