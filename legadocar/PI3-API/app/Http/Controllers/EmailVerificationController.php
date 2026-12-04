<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\EmailValidateRequest;
use App\Http\Requests\OtpValidateRequest;
use App\Http\Requests\PreRegisterRequest;
use App\Services\VerificationEmailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Random\RandomException;
use Symfony\Component\HttpFoundation\Response;

class EmailVerificationController extends Controller
{
    public function __construct(
        protected VerificationEmailService $verificationEmailService
    ) {}

    /**
     * @param PreRegisterRequest $request
     *
     * @return JsonResponse
     * @throws BusinessException
     * @throws RandomException
     */
    public function preRegister(PreRegisterRequest $request): JsonResponse
    {
        $this->verificationEmailService->sendVerification(
            $request->validated('email'),
            $request->validated('name')
        );

        return $this->success(
            null,
            'Código de verificação enviado para o seu e-mail.',
            Response::HTTP_OK
        );
    }

    /**
     * @param EmailValidateRequest $request
     *
     * @return JsonResponse
     * @throws BusinessException
     */
    public function validateCode(EmailValidateRequest $request): JsonResponse
    {
        $this->verificationEmailService->verifyCode(
            $request->validated('email'),
            $request->validated('code')
        );

        return $this->success(
            null,
            'E-mail verificado com sucesso. Você já pode concluir seu cadastro.',
            Response::HTTP_OK
        );
    }

    /**
     * @param Request $request
     *
     * @return JsonResponse
     * @throws BusinessException
     * @throws RandomException
     */
    public function requestOtp(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->verificationEmailService->sendVerification($user->email, $user->name);

        return $this->success(
            null,
            'Código de verificação enviado para o seu e-mail.',
            Response::HTTP_OK
        );
    }

    /**
     * @param OtpValidateRequest $request
     *
     * @return JsonResponse
     * @throws BusinessException
     */
    public function validateOtp(OtpValidateRequest $request): JsonResponse
    {
        $user = $request->user();

        $this->verificationEmailService->verifyCode(
            $user->email,
            $request->validated('code')
        );

        return $this->success(
            null,
            'E-mail verificado com sucesso.',
            Response::HTTP_OK
        );
    }
}
