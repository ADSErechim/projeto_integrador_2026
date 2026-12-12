<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de um PDF já emitido e guardado em disco.
 *
 * O arquivo é gerado sob demanda, na primeira exportação, e reaproveitado
 * enquanto o hashConteudo bater com os dados de origem. Quando o registro é
 * editado o hash diverge, uma nova versão é emitida e a anterior permanece
 * como histórico — a instituição precisa poder demonstrar o que foi entregue
 * à Vara em cada data.
 *
 * Quem decide gerar ou reaproveitar é o App\Services\EmissorDocumento.
 */
class DocumentoGerado extends Model
{
    protected $table = 'DocumentoGerado';

    public $timestamps = false;

    protected $fillable = [
        'tipo', 'registro_id', 'acolhido_id', 'protocolo',
        'hashConteudo', 'caminho', 'bytes', 'vigente', 'geradoEm', 'gerado_por',
    ];

    protected function casts(): array
    {
        return [
            'registro_id' => 'integer',
            'acolhido_id' => 'integer',
            'bytes' => 'integer',
            'vigente' => 'boolean',
            'geradoEm' => 'datetime',
        ];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }

    public function emissor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gerado_por');
    }

    /** Apenas a versão corrente de cada registro. */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('vigente', true);
    }

    public function scopeDoRegistro(Builder $query, string $tipo, int $registro): Builder
    {
        return $query->where('tipo', $tipo)->where('registro_id', $registro);
    }
}
