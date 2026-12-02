<?php

namespace App\Observers;

use App\Services\AuditRecorder;
use Illuminate\Database\Eloquent\Model;

/**
 * Grava na auditoria cada criação, alteração, exclusão e restauração dos
 * modelos de domínio. Os modelos observados são listados em
 * AppServiceProvider::boot(); modelo novo de domínio entra naquela lista.
 */
class AuditObserver
{
    public function __construct(private readonly AuditRecorder $auditRecorder) {}

    public function created(Model $model): void
    {
        $this->auditRecorder->recordModelEvent($model, 'created', null, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        // Mantém apenas as colunas alteradas e ignora mudanças exclusivas de updated_at.
        $changes = $model->getChanges();
        unset($changes['updated_at']);

        if ($changes === []) {
            return;
        }

        $oldValues = array_intersect_key($model->getOriginal(), $changes);

        $this->auditRecorder->recordModelEvent($model, 'updated', $oldValues, $changes);
    }

    public function deleted(Model $model): void
    {
        // Diferencia exclusão lógica de remoção definitiva quando o modelo oferece esse estado.
        $event = method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()
            ? 'soft_deleted'
            : 'deleted';

        $this->auditRecorder->recordModelEvent($model, $event, $model->getOriginal(), null);
    }

    public function restored(Model $model): void
    {
        $this->auditRecorder->recordModelEvent($model, 'restored', null, $model->getAttributes());
    }
}
