<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class UserNotFoundException extends BaseException
{
    public function __construct(
        string            $message = 'Usuário não encontrado.',
        protected ?string $recipientEmail = null,
        protected ?string $inviteCode = null,
        int               $code = Response::HTTP_UNPROCESSABLE_ENTITY,
        ?Throwable        $previous = null
    ) {
        parent::__construct(
            message: $message,
            statusCode: $code,
            previous: $previous
        );
    }

    /**
     * @param string $recipientEmail
     * @param string $inviteCode
     *
     * @return self
     */
    public static function forTransferInvite(string $recipientEmail, string $inviteCode): self
    {
        return new self(
            message:        'O destinatário informado não possui cadastro.',
            recipientEmail: $recipientEmail,
            inviteCode:     $inviteCode,
            code:           Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    /**
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function render(Request $request): JsonResponse
    {
        $data = [];

        if ($this->recipientEmail) {
            $data = [
                'recipient_email' => $this->recipientEmail,
                'alternative'     => 'send_invite',
                'invite_code'     => $this->inviteCode,
            ];
        }

        return response()->json(
            [
                'status'  => 'error',
                'message' => $this->getMessage(),
                'data'    => $data,
            ],
            $this->getStatusCode()
        );
    }
}
