<?php

namespace App\Http\Middleware;

use App\Services\AuditRecorder;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Registra toda requisição na trilha de auditoria: quem, qual rota, método,
 * status e duração. Corpo e parâmetros não são gravados, porque carregariam
 * dados pessoais e senhas.
 *
 * O identificador gerado aqui também marca as alterações de modelo feitas na
 * mesma requisição (AuditObserver), o que permite reconstruir o que cada
 * acesso alterou.
 */
class RegistrarAuditoriaRequisicao
{
    public function __construct(private readonly AuditRecorder $auditRecorder) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Verificações de saúde e arquivos estáticos não representam acesso a uma funcionalidade do sistema.
        if ($request->is('up') || $request->is('favicon.ico', 'robots.txt', 'build/*')) {
            return $next($request);
        }

        // O mesmo identificador vincula esta requisição às alterações feitas pelos modelos.
        $request->attributes->set('audit_request_id', (string) Str::uuid());
        $startedAt = hrtime(true);
        $actorBeforeRequest = $this->actorId($request);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            // Registra a falha e relança a exceção para preservar o tratamento padrão do Laravel.
            $this->recordSafely(
                $request,
                'request.failed',
                $this->exceptionStatus($exception),
                $startedAt,
                $this->actorId($request) ?? $actorBeforeRequest,
                $exception,
            );

            throw $exception;
        }

        $status = $response->getStatusCode();
        $this->recordSafely(
            $request,
            $status >= 400 ? 'request.failed' : 'request.completed',
            $status,
            $startedAt,
            $this->actorId($request) ?? $actorBeforeRequest,
        );

        return $response;
    }

    private function recordSafely(
        Request $request,
        string $event,
        int $status,
        int $startedAt,
        ?int $userId,
        ?Throwable $exception = null,
    ): void {
        try {
            $this->auditRecorder->recordRequest(
                $request,
                $event,
                $status,
                (int) ((hrtime(true) - $startedAt) / 1_000_000),
                $userId,
                $exception,
            );
        } catch (Throwable $auditException) {
            // Uma falha secundária no log não deve mascarar a resposta nem a exceção original.
            report($auditException);
        }
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (int) $id;
    }

    private function exceptionStatus(Throwable $exception): int
    {
        // Classifica a exceção para auditoria; o manipulador do Laravel decide a resposta final ao cliente.
        return match (true) {
            $exception instanceof ValidationException => 422,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof AuthorizationException => 403,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };
    }
}
