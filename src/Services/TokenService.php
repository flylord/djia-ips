<?php

declare(strict_types=1);

namespace DjiaIps\Services;

use Closure;
use DjiaIps\Api\IpsRequestClient;
use DjiaIps\Exceptions\IpsRequestException;
use DjiaIps\Helpers\ValueObjects\TokenResult;

final readonly class TokenService {

	public const string TRANSIENT_PREFIX = 'djia_ips_token_';

	private const string PATH_GENERATE_TOKEN = '/res/v1/generateToken';

	private const int MAX_LIFETIME = 3600;

	private const int SAFETY_MARGIN = 60;

	public function __construct(private IpsRequestClient $client) {
	}

	/**
	 * @throws IpsRequestException
	 */
	public function getToken(string $base_url, string $user_id, string $tid): string {
		$cached = get_transient(self::TRANSIENT_PREFIX . $tid);
		if (is_string($cached) && $cached !== '') {
			return $cached;
		}

		return $this->generate($base_url, $user_id, $tid);
	}

	public function forget(string $tid): void {
		delete_transient(self::TRANSIENT_PREFIX . $tid);
	}

	/**
	 * Runs $request with a token and, on HTTP 401, once more with a fresh one.
	 *
	 * @template T
	 *
	 * @param Closure(string): T $request
	 *
	 * @return T
	 *
	 * @throws IpsRequestException
	 */
	public function call(string $base_url, string $user_id, string $tid, Closure $request): mixed {
		$token = $this->getToken($base_url, $user_id, $tid);

		try {
			return $request($token);
		} catch (IpsRequestException $exception) {
			if ($exception->httpStatus !== 401) {
				throw $exception;
			}
		}

		$this->forget($tid);

		return $request($this->generate($base_url, $user_id, $tid));
	}

	/**
	 * @throws IpsRequestException
	 */
	private function generate(string $base_url, string $user_id, string $tid): string {
		$data = $this->client->post(
			$base_url,
			'generateToken',
			self::PATH_GENERATE_TOKEN,
			['userId' => $user_id, 'tid' => $tid],
			null,
			['sessionToken', 'tokenExpiryTime']
		);
		$result = TokenResult::fromArray($data);

		$lifetime = min($result->tokenExpiryTime, self::MAX_LIFETIME) - self::SAFETY_MARGIN;
		if ($lifetime > 0) {
			set_transient(self::TRANSIENT_PREFIX . $tid, $result->sessionToken, $lifetime);
		}

		return $result->sessionToken;
	}

}
