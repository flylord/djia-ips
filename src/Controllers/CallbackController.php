<?php

declare(strict_types=1);

namespace DjiaIps\Controllers;

use DjiaIps\Helpers\Amount;
use DjiaIps\Helpers\ValueObjects\Attempt;
use DjiaIps\Helpers\ValueObjects\CallbackPayload;
use DjiaIps\Repositories\ApiRequestRepository;
use DjiaIps\Repositories\AttemptRepository;
use DjiaIps\Services\PaymentStatusService;
use Symfony\Component\HttpFoundation\Request;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final readonly class CallbackController {

	public const string NAMESPACE = 'djia-ips/v1';
	public const string ROUTE = '/callback';
	public const string ENDPOINT = 'callback';

	public function __construct(
		private Request $request,
		private AttemptRepository $attempts,
		private ApiRequestRepository $apiRequests,
		private PaymentStatusService $statusService
	) {
	}

	public function init(): void {
		add_action('rest_api_init', [$this, 'register_route']);
		add_filter('rest_pre_dispatch', [$this, 'intercept_invalid_json'], 10, 3);
	}

	public function intercept_invalid_json(mixed $result, WP_REST_Server $server, WP_REST_Request $request): mixed {
		if ($result !== null || $request->get_method() !== 'POST' || $request->get_route() !== '/' . self::NAMESPACE . self::ROUTE) {
			return $result;
		}

		return is_array(json_decode($this->request->getContent(), true)) ? $result : $this->handle();
	}

	public function register_route(): void {
		register_rest_route(self::NAMESPACE, self::ROUTE, [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [$this, 'handle'],
			'permission_callback' => '__return_true',
		]);
	}

	public function handle(): WP_REST_Response {
		$started = hrtime(true);
		$body = $this->request->getContent();
		$data = json_decode($body, true);

		if (!is_array($data)) {
			$this->record($body, null, 400, 'Body is not JSON', $started);

			return new WP_REST_Response(['received' => false], 400);
		}

		$payload = CallbackPayload::fromArray($data);
		$attempt = $payload === null ? null : $this->attempts->findByIpsOrderId($payload->orderId);
		$error = $this->mismatch($payload, $attempt);
		$this->record($body, $payload?->orderId, 200, $error, $started);

		if ($error === null && $attempt instanceof Attempt) {
			$this->statusService->refresh($attempt);
		}

		return new WP_REST_Response(['received' => true], 200);
	}

	private function mismatch(?CallbackPayload $payload, ?Attempt $attempt): ?string {
		return match (true) {
			$payload === null => 'Missing or invalid fields',
			!$attempt instanceof Attempt => 'Unknown orderId',
			$payload->tid !== $attempt->tid => 'tid mismatch',
			Amount::format($payload->amount) !== Amount::format($attempt->amount) => 'amount mismatch',
			default => null,
		};
	}

	private function record(string $body, ?string $ips_order_id, int $http_status, ?string $error, int $started): void {
		$this->apiRequests->log(
			self::ENDPOINT,
			'POST',
			rest_url('djia-ips/v1/callback'),
			$ips_order_id === null ? null : mb_substr($ips_order_id, 0, 20),
			$http_status,
			$body,
			null,
			$error,
			(int)((hrtime(true) - $started) / 1_000_000)
		);
	}

}
