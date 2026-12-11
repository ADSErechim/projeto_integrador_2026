<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            static::recordAuditLog(
                $model,
                'created',
                null,
                static::filterAuditAttributes($model->getAttributes())
            );
        });

        static::updated(function (Model $model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if (empty($changes)) {
                return;
            }

            $old = array_intersect_key($model->getOriginal(), $changes);

            static::recordAuditLog(
                $model,
                'updated',
                static::filterAuditAttributes($old),
                static::filterAuditAttributes($changes)
            );
        });

        static::deleted(function (Model $model) {
            $isSoftDelete = in_array(SoftDeletes::class, class_uses_recursive(static::class))
                && ! $model->isForceDeleting();

            static::recordAuditLog(
                $model,
                $isSoftDelete ? 'soft_deleted' : 'deleted',
                static::filterAuditAttributes($model->getOriginal()),
                null
            );
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class))) {
            static::restored(function (Model $model) {
                static::recordAuditLog(
                    $model,
                    'restored',
                    null,
                    static::filterAuditAttributes($model->getAttributes())
                );
            });
        }
    }

    protected static function recordAuditLog(Model $model, string $event, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'user_id'        => auth()->id(),
            'auditable_type' => $model->getMorphClass(),
            'auditable_id'   => $model->getKey(),
            'event'          => $event,
            'old_values'     => $old,
            'new_values'     => $new,
            'ip_address'     => request()?->ip(),
            'user_agent'     => request()?->userAgent(),
        ]);
    }

    protected static function filterAuditAttributes(array $attributes): array
    {
        $ignored = [
            'password',
            'remember_token',
            'owner_otp_hash',
            'recipient_otp_hash',
            'created_at',
            'updated_at',
            'deleted_at',
        ];

        return array_diff_key($attributes, array_flip($ignored));
    }
}
