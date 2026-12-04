<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class MaintenanceAttachmentException extends BaseException
{
    public static function unauthorizedUpload(): self
    {
        return new self(
            'Apenas o usuário que registrou a manutenção pode adicionar comprovantes.',
            Response::HTTP_FORBIDDEN
        );
    }

    public static function unauthorizedDownload(): self
    {
        return new self(
            'Acesso não autorizado. Apenas quem anexou o documento tem acesso ao arquivo.',
            Response::HTTP_FORBIDDEN
        );
    }

    public static function unauthorizedDelete(): self
    {
        return new self(
            'Apenas o autor pode excluir este comprovante.',
            Response::HTTP_FORBIDDEN
        );
    }

    public static function fileNotFound(): self
    {
        return new self(
            'Arquivo não encontrado no storage.',
            Response::HTTP_NOT_FOUND
        );
    }
}
