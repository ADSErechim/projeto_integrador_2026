<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Uma linha da trilha de auditoria. Gravada só pelo AuditRecorder, que aplica
 * o filtro de privacidade; o sistema não altera linhas já gravadas.
 */
class AuditLog extends Model
{
    // Cada linha representa um evento; o modelo não usa updated_at para o histórico.
    protected $table = 'audit_logs';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
