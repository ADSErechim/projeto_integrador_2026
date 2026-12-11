<?php

use App\Exceptions\BaseException;
use App\Http\Middleware\EnsureOtpVerified;
use App\Http\Middleware\SetLogContextMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web:      __DIR__ . '/../routes/web.php',
        api:      __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health:   '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->append(SetLogContextMiddleware::class);

        $middleware->redirectGuestsTo(fn (Request $request) =>
        $request->is('api/*') ? null : route('login')
        );

        $middleware->alias(
            [
                'role'               => RoleMiddleware::class,
                'permission'         => PermissionMiddleware::class,
                'role_or_permission' => RoleOrPermissionMiddleware::class,
                'ensure.otp'         => EnsureOtpVerified::class,
            ]
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (BaseException $e, Request $request) {
            return $e->render($request);
        });

        $exceptions->render(function (ValidationException $e) {
            return response()->json(
                [
                    'status'  => 'error',
                    'message' => $e->getMessage() ?? 'Os dados fornecidos são inválidos.',
                    'errors'  => $e->errors(),
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        });

        $exceptions->render(function (AuthenticationException $e) {
            return response()->json(
                [
                    'status'  => 'error',
                    'message' => 'Não autenticado.',
                    'errors'  => [],
                ],
                Response::HTTP_UNAUTHORIZED
            );
        });

        $exceptions->render(function (UnauthorizedException $e) {
            return response()->json(
                [
                    'status'  => 'error',
                    'message' => 'Você não tem permissão para acessar este recurso.',
                    'errors'  => [],
                ],
                Response::HTTP_FORBIDDEN
            );
        });

        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e) {
            return response()->json(
                [
                    'status'  => 'error',
                    'message' => 'Registro não encontrado.',
                    'errors'  => [],
                ],
                Response::HTTP_NOT_FOUND
            );
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (!$request->is('api/*') && !$request->expectsJson()) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface
                ? $e->getStatusCode()
                : Response::HTTP_INTERNAL_SERVER_ERROR;

            $message = ($status === Response::HTTP_INTERNAL_SERVER_ERROR && !config('app.debug'))
                ? 'Erro interno do servidor.'
                : ($e->getMessage() ?: 'Ocorreu um erro inesperado.');

            return response()->json(
                [
                    'status'  => 'error',
                    'message' => $message,
                    'errors'  => [],
                ],
                $status
            );
        });
    })->create();
