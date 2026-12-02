<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Visita da equipe social à família do acolhido. Atenção: nesta tabela a
 * chave do acolhido se chama idAcolhido, e não acolhido_id.
 */
class VisitaDomiciliar extends Model
{
    protected $table = 'VisitaDomiciliar';

    public $timestamps = false;

    protected $fillable = ['idAcolhido', 'familiarEntrevistado', 'endereco', 'objetivoVisita', 'dataVisita', 'profissionais', 'horario', 'anotacoes', 'assistente_social_id'];

    protected function casts(): array
    {
        return [
            'dataVisita' => 'date',
            'horario' => 'datetime',
        ];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'idAcolhido');
    }

    public function assistenteSocial(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistente_social_id');
    }
}
