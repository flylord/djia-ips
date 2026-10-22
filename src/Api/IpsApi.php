<?php

declare(strict_types=1);

namespace DjiaIps\Api;

use DjiaIps\Exceptions\IpsRequestException;
use DjiaIps\Helpers\Amount;
use DjiaIps\Helpers\ValueObjects\AuthorizationRequest;
use DjiaIps\Helpers\ValueObjects\AuthorizationResult;
use DjiaIps\Helpers\ValueObjects\StatusResult;
use DjiaIps\Services\TokenService;

final readonly class IpsApi {

	private const string PATH_ECOMMERCE = '/ips/v2/eCommerce';

	private const string PATH_CHECK_STATUS = '/ips/v2/checkStatus';

	public function __construct(private IpsRequestClient $client, private TokenService $tokenService) {
	}

	/**
	 * @throws IpsRequestException
	 */
	public function eCommerce(string $base_url, string $user_id, AuthorizationRequest $request): AuthorizationResult {
		$data = $this->tokenService->call(
			$base_url,
			$user_id,
			$request->tid,
			fn(string $token): array => $this->client->post(
				$base_url,
				'eCommerce',
				self::PATH_ECOMMERCE,
				$request->toArray(),
				$token,
				['qrCodeURL'],
				$request->orderId,
				$request->tid,
				'qrCodeURL'
			)
		);

		return AuthorizationResult::fromArray($data);
	}

	/**
	 * @throws IpsRequestException
	 */
	public function checkStatus(string $base_url, string $user_id, string $tid, float|int|string $amount, string $ips_order_id): StatusResult {
		$data = $this->tokenService->call(
			$base_url,
			$user_id,
			$tid,
			fn(string $token): array => $this->client->post(
				$base_url,
				'checkStatus',
				self::PATH_CHECK_STATUS,
				['tid' => $tid, 'amount' => Amount::format($amount), 'orderId' => $ips_order_id],
				$token,
				['responseCode', 'paymentReference'],
				$ips_order_id,
				$tid
			)
		);

		return StatusResult::fromArray($data);
	}

}
