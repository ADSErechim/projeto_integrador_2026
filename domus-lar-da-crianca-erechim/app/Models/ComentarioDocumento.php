<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Representa um comentário de revisão feito pelo coordenador em um campo específico de um documento.
 *
 * Regras importantes:
 * - Apenas usuários com papel COORDENADOR podem criar, editar ou aprovar comentários.
 * - Existe no máximo 1 comentário ativo por campo em cada documento.
 * - Os comentários aparecem apenas na interface web e NUNCA são impressos nos PDFs.
 */
class ComentarioDocumento extends Model
{
    // Estados possíveis do fluxo de revisão
    public const STATUS_PENDENTE = 'PENDENTE';
    public const STATUS_CORRIGIDO = 'CORRIGIDO';
    public const STATUS_APROVADO = 'APROVADO';

    protected $table = 'comentario_documento';

    protected $fillable = [
        'documento_tipo',
        'documento_id',
        'campo_chave',
        'campo_rotulo',
        'autor_id',
        'comentario',
        'status',
        'resolvido_em',
        'resolvido_por_id',
    ];

    protected function casts(): array
    {
        return [
            'resolvido_em' => 'datetime',
        ];
    }

    /**
     * Coordenador que escreveu a sugestão de correção.
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    /**
     * Coordenador que aprovou a resolução do comentário.
     */
    public function resolvidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolvido_por_id');
    }

    public function estaPendente(): bool
    {
        return $this->status === self::STATUS_PENDENTE;
    }

    public function foiCorrigido(): bool
    {
        return $this->status === self::STATUS_CORRIGIDO;
    }
}
