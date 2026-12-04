<?php

namespace App\Exceptions;

use Exception;

class VehicleConflictException extends BaseException
{
    public function __construct(
        protected string $errorCode,
        string $message,
        protected array $payload = []
    ) {
        parent::__construct(message:$message, statusCode: 422, errors: $payload);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }
}
