<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrevista inicial feita pelo psicólogo na chegada do acolhido.
 *
 * Ainda sem formulário próprio: documentos desse tipo entram no sistema
 * pela digitalização.
 */
class Anamnese extends Model
{
    protected $table = 'Anamnese';

    public $timestamps = false;

    protected $fillable = ['dataEntrevista', 'historicoFamiliar', 'desenvolvimentoInfantil', 'acolhido_id', 'psicologo_id'];

    protected function casts(): array
    {
        return ['dataEntrevista' => 'date'];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }

    public function psicologo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'psicologo_id');
    }
}
