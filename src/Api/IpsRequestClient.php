<?php

declare(strict_types=1);

namespace DjiaIps\Api;

use DjiaIps\Exceptions\IpsRequestException;
use DjiaIps\Repositories\ApiRequestRepository;

final readonly class IpsRequestClient {

	private const int TIMEOUT = 30;

	public function __construct(private ApiRequestRepository $apiRequestRepository) {
	}

	/**
	 * @param array<string, mixed> $body
	 * @param string[] $required_fields Keys the decoded response must contain.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws IpsRequestException
	 */
	public function post(string $base_url, string $endpoint, string $path, array $body, ?string $token = null, array $required_fields = [], ?string $ips_order_id = null): array {
		$headers = [
			'Content-Type' => 'application/json',
			'Accept' => 'application/json',
		];
		if ($token !== null && $token !== '') {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$request_body = (string)wp_json_encode($body);

		$started = hrtime(true);
		$url = rtrim($base_url, '/') . $path;
		$response = wp_remote_post($url, [
			'timeout' => self::TIMEOUT,
			'headers' => $headers,
			'body' => $request_body,
		]);
		$duration_ms = (int)((hrtime(true) - $started) / 1_000_000);

		if (is_wp_error($response)) {
			$message = $response->get_error_message();
			$this->log($endpoint, $url, $ips_order_id, null, $request_body, null, $message, $duration_ms);
			throw new IpsRequestException($message);
		}

		$status_code = (int)wp_remote_retrieve_response_code($response);
		$response_body = (string)wp_remote_retrieve_body($response);

		if ($status_code < 200 || $status_code >= 300) {
			$message = sprintf(
				/* translators: %d: HTTP status code. */
				__('Payten zahtev nije uspeo, HTTP status %d.', 'djia-ips'),
				$status_code
			);
			$this->log($endpoint, $url, $ips_order_id, $status_code, $request_body, $response_body, $message, $duration_ms);
			throw new IpsRequestException($message, $status_code);
		}

		$decoded = json_decode($response_body, true);
		if (!is_array($decoded)) {
			$message = __('Payten je vratio odgovor koji nije važeći JSON.', 'djia-ips');
			$this->log($endpoint, $url, $ips_order_id, $status_code, $request_body, $response_body, $message, $duration_ms);
			throw new IpsRequestException($message);
		}

		foreach ($required_fields as $field) {
			if (!isset($decoded[$field]) || !is_scalar($decoded[$field]) || (string)$decoded[$field] === '') {
				$message = sprintf(
					/* translators: %s: response field name. */
					__('Odgovor Payten-a ne sadrži polje %s.', 'djia-ips'),
					$field
				);
				$this->log($endpoint, $url, $ips_order_id, $status_code, $request_body, $response_body, $message, $duration_ms);
				throw new IpsRequestException($message);
			}
		}

		$this->log($endpoint, $url, $ips_order_id, $status_code, $request_body, $response_body, null, $duration_ms);

		return $decoded;
	}

	private function log(
		string $endpoint,
		string $url,
		?string $ips_order_id,
		?int $http_status,
		string $request_body,
		?string $response_body,
		?string $error,
		int $duration_ms
	): void {
		$this->apiRequestRepository->log($endpoint, 'POST', $url, $ips_order_id, $http_status, $request_body, $response_body, $error, $duration_ms);
	}

}
