<?php

namespace App\Exceptions;

use App\Traits\ApiResponser;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

abstract class BaseException extends Exception
{
    use ApiResponser;

    public function __construct(
        string $message,
        protected int $statusCode = 400,
        protected array $errors = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function render(Request $request): JsonResponse
    {
        return $this->error(
            message: $this->getMessage(),
            code: $this->statusCode,
            errors: !empty($this->errors) ? $this->errors : null
        );
    }
}
