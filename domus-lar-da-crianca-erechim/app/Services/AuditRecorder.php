<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Ponto único de gravação da trilha de auditoria (tabela audit_logs).
 *
 * Três tipos de evento: a requisição (RegistrarAuditoriaRequisicao), a
 * alteração de modelo (AuditObserver) e o evento externo — download,
 * exportação, backup —, que não passa por gravação de modelo. Todos passam
 * pelo mesmo filtro de privacidade.
 */
class AuditRecorder
{
    /** Centraliza os registros para aplicar a mesma política de privacidade a todos os eventos. */
    private const EXCLUDED_ATTRIBUTE_PATTERN = '/password|senha|token|secret|credential|authorization|otp|hash|upload|arquivo|binary|blob|session|cookie|csrf|^(created_at|updated_at|deleted_at)$/i';

    // Registra somente metadados da requisição; corpo e parâmetros de consulta não são persistidos.
    public function recordRequest(
        Request $request,
        string $event,
        int $status,
        int $durationMs,
        ?int $userId = null,
        ?Throwable $exception = null,
    ): void {
        $route = $request->route();
        $category = $route?->getName() ?: $route?->uri() ?: 'unmatched';

        AuditLog::query()->create([
            'user_id' => $userId,
            'request_id' => $request->attributes->get('audit_request_id'),
            'event' => $event,
            'category' => $category,
            'http_method' => $request->method(),
            'response_status' => $status,
            'duration_ms' => $durationMs,
            'new_values' => $exception === null ? null : ['exception' => $exception::class],
            'ip_address' => $request->ip(),
            'user_agent' => $this->limit($request->userAgent(), 255),
        ]);
    }

    /**
     * Registra uma alteração de modelo, com os valores antes e depois. Campos em
     * AUDITORIA_SIGILOSA do modelo são mascarados antes do filtro geral.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function recordModelEvent(Model $model, string $event, ?array $oldValues, ?array $newValues): void
    {
        // A gravação ocorre junto ao evento Eloquent e acompanha a transação da conexão padrão.
        $request = request();
        $route = $request->route();

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'request_id' => $request->attributes->get('audit_request_id'),
            'event' => $event,
            'category' => $route?->getName() ?: $route?->uri() ?: 'model',
            'http_method' => $request->method(),
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => is_numeric($model->getKey()) ? $model->getKey() : null,
            'old_values' => $oldValues === null ? null : $this->filterAuditAttributes($this->semConteudoSigiloso($model, $oldValues)),
            'new_values' => $newValues === null ? null : $this->filterAuditAttributes($this->semConteudoSigiloso($model, $newValues)),
            'ip_address' => $request->ip(),
            'user_agent' => $this->limit($request->userAgent(), 255),
        ]);
    }

    /**
     * Troca o conteúdo sob sigilo profissional por um marcador.
     *
     * A trilha de auditoria guarda os valores gravados, e quem a consulta não
     * é necessariamente quem pode ler o documento: copiar ali o relato de uma
     * sessão de terapia furaria a Policy do próprio registro. O modelo declara
     * esses campos em AUDITORIA_SIGILOSA; a auditoria registra que o campo
     * mudou, mas não o que ele diz.
     *
     * @param  array<string, mixed>  $valores
     * @return array<string, mixed>
     */
    private function semConteudoSigiloso(Model $model, array $valores): array
    {
        $sigilosos = defined($model::class.'::AUDITORIA_SIGILOSA') ? $model::AUDITORIA_SIGILOSA : [];

        foreach ($sigilosos as $campo) {
            if (array_key_exists($campo, $valores)) {
                $valores[$campo] = $valores[$campo] === null ? null : '[conteúdo sigiloso omitido]';
            }
        }

        return $valores;
    }

    /**
     * Registra um evento que não é gravação de modelo: download de PDF,
     * exportação de relatório, geração ou cópia de backup.
     *
     * Os valores passam pelo filtro de privacidade, que descarta chaves com
     * "arquivo", "hash", "senha" e semelhantes. Escolha nomes de chave que não
     * colidam com ele quando o valor precisa ficar registrado.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function recordExternalChange(
        string $subjectType,
        int|string|null $subjectId,
        string $event,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?string $requestId = null,
        string $category = 'background',
    ): void {
        // Use este método em jobs ou atualizações em lote que não disparam eventos Eloquent.
        $request = request();
        $route = $request->route();

        AuditLog::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'request_id' => $requestId ?? $request->attributes->get('audit_request_id'),
            'event' => $event,
            'category' => $route?->getName() ?: $category,
            'http_method' => $request->method(),
            'auditable_type' => $subjectType,
            'auditable_id' => is_numeric($subjectId) ? $subjectId : null,
            'old_values' => $oldValues === null ? null : $this->filterAuditAttributes($oldValues),
            'new_values' => $newValues === null ? null : $this->filterAuditAttributes($newValues),
            'ip_address' => $request->ip(),
            'user_agent' => $this->limit($request->userAgent(), 255),
        ]);
    }

    /**
     * Remove, em qualquer nível, as chaves que casam com
     * EXCLUDED_ATTRIBUTE_PATTERN.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function filterAuditAttributes(array $attributes): array
    {
        // A filtragem é recursiva para remover segredos também de atributos JSON aninhados.
        $filtered = [];

        foreach ($attributes as $key => $value) {
            if (preg_match(self::EXCLUDED_ATTRIBUTE_PATTERN, (string) $key) === 1) {
                continue;
            }

            $filtered[$key] = $this->filterValue($value);
        }

        return $filtered;
    }

    private function filterValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->filterAuditAttributes($value);
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (is_object($value) || is_resource($value)) {
            return null;
        }

        return $value;
    }

    private function limit(?string $value, int $length): ?string
    {
        return $value === null ? null : mb_substr($value, 0, $length);
    }
}
