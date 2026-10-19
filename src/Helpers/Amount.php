<?php

declare(strict_types=1);

namespace DjiaIps\Helpers;

final class Amount {

	public static function format(float|int|string $amount): string {
		return number_format((float)$amount, 2, '.', '');
	}

}
