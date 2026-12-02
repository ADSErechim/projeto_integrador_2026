<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Um backup gerado pelo sistema. Ver App\Services\Backup\RotinaBackup.
 */
class Backup extends Model
{
    protected $table = 'Backup';

    public $timestamps = false;

    public const ORIGEM_AGENDADO = 'AGENDADO';
    public const ORIGEM_MANUAL = 'MANUAL';

    public const STATUS_EM_ANDAMENTO = 'EM_ANDAMENTO';
    public const STATUS_CONCLUIDO = 'CONCLUIDO';
    public const STATUS_FALHOU = 'FALHOU';

    protected $fillable = [
        'arquivo', 'origem', 'status', 'erro', 'bytes', 'hashArquivo', 'resumo',
        'iniciadoEm', 'concluidoEm', 'verificadoEm', 'copiadoEm', 'midiaCopia',
        'usuario_id', 'copiado_por',
    ];

    protected function casts(): array
    {
        return [
            'resumo' => 'array',
            'bytes' => 'integer',
            'iniciadoEm' => 'datetime',
            'concluidoEm' => 'datetime',
            'verificadoEm' => 'datetime',
            'copiadoEm' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function copiadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'copiado_por');
    }

    public function concluido(): bool
    {
        return $this->status === self::STATUS_CONCLUIDO;
    }

    /** Caminho absoluto do arquivo na pasta de backups do servidor. */
    public function caminho(): string
    {
        return rtrim((string) config('backup.diretorio'), '/\\').DIRECTORY_SEPARATOR.$this->arquivo;
    }

    /** O arquivo ainda está no servidor (a retenção apaga os antigos). */
    public function arquivoExiste(): bool
    {
        return $this->concluido() && is_file($this->caminho());
    }
}
