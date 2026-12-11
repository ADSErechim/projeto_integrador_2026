<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\ValidateResetCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\VerificationEmailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Random\RandomException;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * @param RegisterRequest $request
     * @param VerificationEmailService $verificationService
     *
     * @return JsonResponse
     * @throws BusinessException
     */
    public function register(RegisterRequest $request, VerificationEmailService $verificationService): JsonResponse
    {
        if (!$verificationService->isVerified($request->email)) {
            throw new BusinessException('Esse e-mail não foi verificado.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = User::create(
            [
                'name'              => $request->name,
                'email'             => $request->email,
                'document'          => $request->document,
                'document_type'     => $request->document_type,
                'password'          => $request->password,
                'terms_accepted_at' => now(),
            ]
        );

        $user->assignRole('client');

        $token = JWTAuth::fromUser($user);

        $verificationService->consume($request->email);

        return $this->success(
            [
                'user'         => new UserResource($user),
                'access_token' => $token,
            ],
            'Usuário Criado com Sucesso.',
            Response::HTTP_CREATED
        );
    }

    /**
     * @param LoginRequest $request
     *
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (!$token = auth('api')->attempt($credentials)) {
            return $this->error('Invalid Credentials', 401);
        }

        return $this->respondWithToken($token);
    }

    /**
     * @return JsonResponse
     */
    public function me(): JsonResponse
    {
        return $this->success(new UserResource(auth('api')->user()), 'Usuário encontrado.');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     * @throws BusinessException
     */
    public function updateEmail(Request $request): JsonResponse
    {
        $user = auth('api')->user();

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validated['email'] === $user->email) {
            throw new BusinessException('O novo e-mail não pode ser idêntico ao e-mail atual.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->email = $validated['email'];
        $user->save();

        return $this->success(
            new UserResource($user->fresh()),
            'E-mail atualizado com sucesso.'
        );
    }

    /**
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return $this->success(null, 'Logout realizado com sucesso.');
    }

    /**
     * @return JsonResponse
     */
    public function refresh(): JsonResponse
    {
        return $this->respondWithToken(auth('api')->refresh());
    }

    /**
     * @return JsonResponse
     */
    public function destroy(): JsonResponse
    {
        $user = auth('api')->user();
        $user->delete();

        auth('api')->logout();

        return $this->success(null, 'Usuário removido com sucesso.');
    }

    /**
     * @param ForgotPasswordRequest $request
     * @param VerificationEmailService $verificationService
     * @return JsonResponse
     * @throws BusinessException
     * @throws RandomException
     */
    public function forgotPassword(ForgotPasswordRequest $request, VerificationEmailService $verificationService): JsonResponse
    {
        $verificationService->sendPasswordReset($request->email);

        return $this->success(
            null,
            'Código de recuperação enviado para o seu e-mail.'
        );
    }

    /**
     * @param ValidateResetCodeRequest $request
     * @param VerificationEmailService $verificationService
     * @return JsonResponse
     * @throws BusinessException
     */
    public function validateResetCode(ValidateResetCodeRequest $request, VerificationEmailService $verificationService): JsonResponse
    {
        $verificationService->verifyCode($request->email, $request->code);

        return $this->success(
            null,
            'Código validado com sucesso.'
        );
    }

    /**
     * @param ResetPasswordRequest $request
     * @param VerificationEmailService $verificationService
     * @return JsonResponse
     * @throws BusinessException
     */
    public function resetPassword(ResetPasswordRequest $request, VerificationEmailService $verificationService): JsonResponse
    {
        if (!$verificationService->isVerified($request->email)) {
            throw new BusinessException('Este e-mail não foi verificado para redefinição de senha.', Response::HTTP_FORBIDDEN);
        }

        $user = User::where('email', $request->email)->firstOrFail();

        $user->password = $request->password;

        $user->save();

        $verificationService->consume($request->email);

        return $this->success(
            null,
            'Senha redefinida com sucesso.',
            Response::HTTP_OK
        );
    }

    /**
     * @param string $token
     *
     * @return JsonResponse
     */
    protected function respondWithToken(string $token): JsonResponse
    {
        return $this->success(
            [
                'access_token' => $token,
                'token_type'   => 'bearer',
                'expires_in'   => auth('api')->factory()->getTTL() * 60,
                'user'         => new UserResource(auth('api')->user()->load('roles')),
            ],
            'Login realizado com sucesso.'
        );
    }
}
