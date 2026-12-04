<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class VehicleTransferException extends BaseException
{
    public static function unauthorized(): self
    {
        return new self(
            'Acesso não autorizado a esta transferência.',
            Response::HTTP_FORBIDDEN
        );
    }

    public static function notFound(): self
    {
        return new self(
            'Transferência não encontrada ou expirada.',
            Response::HTTP_NOT_FOUND
        );
    }

    public static function notPending(): self
    {
        return new self(
            'Apenas transferências pendentes podem ser canceladas.',
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }
}
