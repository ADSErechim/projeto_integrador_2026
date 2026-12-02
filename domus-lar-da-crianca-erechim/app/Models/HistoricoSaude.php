<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Histórico de saúde do acolhido, de responsabilidade da área de saúde.
 *
 * Ainda sem formulário próprio: documentos desse tipo entram no sistema
 * pela digitalização.
 */
class HistoricoSaude extends Model
{
    protected $table = 'HistoricoSaude';

    public $timestamps = false;

    protected $fillable = ['tipoSanguineo', 'alergiasConhecidas', 'condicoesMedicasCronicas', 'registroVacinas', 'acolhido_id', 'pediatra_id'];

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }

    public function pediatra(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pediatra_id');
    }
}
