<?php

namespace App\Exceptions;

use Throwable;

class BusinessException extends BaseException
{
    public function __construct($message, $code = 422, ?Throwable $previous = null)
    {
        parent::__construct(message:$message, statusCode: $code, previous: $previous);
    }
}
