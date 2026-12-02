<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sessão de acompanhamento psicológico de um acolhido.
 *
 * Conteúdo sob sigilo profissional: só psicólogos e a coordenação leem — ver
 * AcompanhamentoPsicologicoPolicy.
 */
class AcompanhamentoPsicologico extends Model
{
    protected $table = 'AcompanhamentoPsicologico';

    public $timestamps = false;

    protected $fillable = ['dataSessao', 'horario', 'modalidade', 'tema', 'relato', 'encaminhamentos', 'acolhido_id', 'psicologo_id'];

    /** Formato do atendimento. Lista fechada: é o que permite contar sessões por tipo. */
    public const MODALIDADES = [
        'Individual',
        'Em grupo',
        'Com a família',
    ];

    /**
     * Campos que a auditoria registra como alterados sem copiar o texto —
     * ver AuditRecorder::semConteudoSigiloso().
     */
    public const AUDITORIA_SIGILOSA = ['tema', 'relato', 'encaminhamentos'];

    protected function casts(): array
    {
        return ['dataSessao' => 'date'];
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
