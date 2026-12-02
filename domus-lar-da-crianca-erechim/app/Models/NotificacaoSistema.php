<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notificação interna exibida no sininho do sistema para o usuário.
 *
 * Não envia e-mail nem push externo: funciona exclusivamente dentro da aplicação.
 */
class NotificacaoSistema extends Model
{
    public const TIPO_SUGESTAO_CORRECAO = 'SUGESTAO_CORRECAO';
    public const TIPO_CORRECAO_ENVIADA = 'CORRECAO_ENVIADA';
    public const TIPO_CORRECAO_APROVADA = 'CORRECAO_APROVADA';

    protected $table = 'notificacao_sistema';

    protected $fillable = [
        'usuario_id',
        'remetente_id',
        'tipo',
        'titulo',
        'mensagem',
        'url_destino',
        'lida_em',
    ];

    protected function casts(): array
    {
        return [
            'lida_em' => 'datetime',
        ];
    }

    /**
     * Usuário destinatário da notificação.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Usuário que disparou a ação (coordenador ou autor do documento).
     */
    public function remetente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remetente_id');
    }

    public function estaLida(): bool
    {
        return $this->lida_em !== null;
    }
}
