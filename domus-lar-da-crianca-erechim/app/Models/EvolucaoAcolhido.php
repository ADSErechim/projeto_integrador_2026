<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parecer periódico sobre a evolução do acolhido.
 *
 * Ainda sem formulário próprio: documentos desse tipo entram no sistema
 * pela digitalização.
 */
class EvolucaoAcolhido extends Model
{
    protected $table = 'EvolucaoAcolhido';

    public $timestamps = false;

    protected $fillable = ['dataRegistro', 'parecerProfissional', 'areaResponsavel', 'acolhido_id', 'profissional_id'];

    protected function casts(): array
    {
        return ['dataRegistro' => 'date'];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profissional_id');
    }
}
