<?php

namespace App\Models;

use App\Models\Acolhido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Familiar ou responsável legal do acolhido, cadastrado junto com a ficha
 * de acolhimento (mãe obrigatória; pai e outro responsável opcionais).
 */
class Responsavel extends Model
{
    protected $table = 'Responsavel';

    public $timestamps = false;

    protected $fillable = ['nomeCompleto', 'endereco', 'telefone', 'acolhido_id', 'tipo_responsavel', 'grauParentesco', 'numeroProcessoAdocao', 'statusProcesso'];

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }
}
