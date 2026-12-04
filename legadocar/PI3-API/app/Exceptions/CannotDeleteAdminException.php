<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class CannotDeleteAdminException extends BaseException {

    /**
     * @return self
     */
    public static function isRoot(): self
    {
        return new self('O administrador do sistema não pode ser excluído.', Response::HTTP_FORBIDDEN);
    }

    /**
     * @return self
     */
    public static function isSelf(): self
    {
        return new self('Você não pode excluir a sua conta de administrador.', Response::HTTP_FORBIDDEN);
    }
}
