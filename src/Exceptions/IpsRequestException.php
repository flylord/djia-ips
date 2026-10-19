<?php

declare(strict_types=1);

namespace DjiaIps\Exceptions;

use Exception;

final class IpsRequestException extends Exception {

	public function __construct(string $message, public readonly ?int $httpStatus = null) {
		parent::__construct($message);
	}

}
