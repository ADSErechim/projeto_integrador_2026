<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Plano Individual de Atendimento (PIA). Ainda sem formulário: o modelo do
 * documento será definido com a instituição.
 */
class PlanoIndividualAtendimento extends Model
{
    protected $table = 'PlanoIndividualAtendimento';

    public $timestamps = false;

    protected $fillable = ['dataCriacao', 'metasReintegracao', 'previsaoMeses', 'status', 'acolhido_id'];

    protected function casts(): array
    {
        return [
            'dataCriacao' => 'date',
            'previsaoMeses' => 'integer',
        ];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }
}
