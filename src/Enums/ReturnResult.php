<?php

declare(strict_types=1);

namespace DjiaIps\Enums;

enum ReturnResult: string {

	case Success = 'success';
	case Fail = 'fail';
	case Cancel = 'cancel';

}
