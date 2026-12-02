<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Situação escolar do acolhido.
 *
 * Ainda sem formulário próprio: documentos desse tipo entram no sistema
 * pela digitalização.
 */
class HistoricoEscolar extends Model
{
    protected $table = 'HistoricoEscolar';

    public $timestamps = false;

    protected $fillable = ['anoLetivoAtual', 'escolaAtual', 'desempenhoGeral', 'situacaoMatricula', 'acolhido_id'];

    protected function casts(): array
    {
        return ['anoLetivoAtual' => 'integer'];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }
}
