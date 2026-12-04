<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\EmailQueue;
use App\Models\User;
use App\Models\VerificationEmail;
use Random\RandomException;

class VerificationEmailService
{
    const int MINUTES_RESEND = 2;
    const int MINUTES_EXPIRE = 10;

    /**
     * Fluxo de Pré-Cadastro
     *
     * @throws BusinessException|RandomException
     */
    public function sendVerification(string $email, string $name): bool
    {
        $verification = VerificationEmail::where('email', $email)->first();

        if ($verification && $verification->updated_at->copy()->addMinutes(self::MINUTES_RESEND)->isFuture()) {
            throw new BusinessException('The verification email has already been sent.');
        }

        $this->dispatchEmail($email, $name, 'Verificação de Email', 'verificationMail');

        return true;
    }

    /**
     * Fluxo de Recuperação de Senha
     *
     * @throws BusinessException|RandomException
     */
    public function sendPasswordReset(string $email): bool
    {
        $user = User::where('email', $email)->first();

        if (!$user) {
            throw new BusinessException('Nenhum usuário encontrado com este e-mail.', 404);
        }

        $verification = VerificationEmail::where('email', $email)->first();

        // Bloqueia reenvio dentro do intervalo de resend
        if ($verification && $verification->updated_at->copy()->addMinutes(self::MINUTES_RESEND)->isFuture()) {
            throw new BusinessException('Aguarde alguns minutos antes de solicitar um novo código.');
        }

        $this->dispatchEmail($email, $user->name, 'Recuperação de Senha', 'resetPasswordMail');

        return true;
    }

    /**
     * @throws RandomException
     */
    private function dispatchEmail(string $email, string $name, string $subject, string $template): void
    {
        $code = (string) random_int(100000, 999999);

        VerificationEmail::updateOrCreate(
            ['email' => $email],
            [
                'code'        => $code,
                'expires_at'  => now()->addMinutes(self::MINUTES_EXPIRE),
                'verified_at' => null, // Reseta qualquer verificação anterior
            ]
        );

        EmailQueue::create(
            [
                'recipient' => $email,
                'subject'   => $subject,
                'template'  => $template,
                'payload'   => ['name' => $name, 'code' => $code],
            ]
        );
    }

    /**
     * Valida o código digitado
     *
     * @throws BusinessException
     */
    public function verifyCode(string $email, string $code): bool
    {
        $verification = VerificationEmail::where('email', $email)->where('code', '!=', '000000')->first();

        if (!$verification || $verification->code !== $code) {
            throw new BusinessException('O código de verificação não é válido.');
        }

        if ($verification->expires_at->isPast()) {
            throw new BusinessException('O código de verificação expirou.');
        }

        $verification->update([
            'verified_at' => now(),
            'code'        => '000000',
        ]);

        return true;
    }

    /**
     * Verifica se o e-mail foi validado recentemente
     *
     * @param string $email
     * @return bool
     */
    public function isVerified(string $email): bool
    {
        return VerificationEmail::where('email', $email)
            ->whereNotNull('verified_at')
            ->where('verified_at', '>=', now()->subMinutes(self::MINUTES_EXPIRE))
            ->exists();
    }

    /**
     * Remove ou consome o registro para que o código não possa ser reutilizado
     *
     * @param string $email
     * @return void
     */
    public function consume(string $email): void
    {
        VerificationEmail::where('email', $email)->delete();
    }
}
