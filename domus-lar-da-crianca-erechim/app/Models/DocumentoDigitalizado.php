<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Documento em papel escaneado e anexado ao acervo do acolhido.
 *
 * Complementa o DocumentoGerado: aquele guarda o PDF que o sistema produziu a
 * partir dos próprios dados, este guarda o que chegou de fora — tipicamente o
 * acervo anterior à implantação, que só existe em papel.
 *
 * O arquivo é endereçado pelo hash do conteúdo, então duas linhas podem
 * apontar para o mesmo blob; isso é deliberado e economiza espaço na
 * digitalização em massa, em que o reenvio do mesmo documento é comum.
 */
class DocumentoDigitalizado extends Model
{
    protected $table = 'DocumentoDigitalizado';

    public $timestamps = false;

    protected $fillable = [
        'acolhido_id', 'tipo', 'registro_id', 'descricao', 'dataDocumento',
        'nomeOriginal', 'caminho', 'hashArquivo', 'mime', 'bytes',
        'enviadoEm', 'enviado_por',
    ];

    protected function casts(): array
    {
        return [
            'acolhido_id' => 'integer',
            'registro_id' => 'integer',
            'bytes' => 'integer',
            'dataDocumento' => 'date',
            'enviadoEm' => 'datetime',
        ];
    }

    public function acolhido(): BelongsTo
    {
        return $this->belongsTo(Acolhido::class, 'acolhido_id');
    }

    public function remetente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enviado_por');
    }

    /** Rótulo da tag, conforme o vocabulário configurado. */
    public function rotuloTipo(): string
    {
        return config("documentos.digitalizacao.tipos.{$this->tipo}", $this->tipo);
    }

    /** True quando o escaneado corresponde a um registro existente no sistema. */
    public function vinculado(): bool
    {
        return $this->registro_id !== null;
    }

    /**
     * Nome oferecido no download.
     *
     * Reconstruído a partir do tipo e da data em vez de reusar nomeOriginal:
     * arquivos de scanner chegam como "digitalizar0001.pdf" e, baixados em
     * lote, viram um monte de nomes indistinguíveis.
     */
    public function nomeDownload(): string
    {
        $partes = array_filter([
            Str::slug($this->rotuloTipo()),
            'digitalizado',
            $this->dataDocumento?->format('Y-m-d'),
            str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
        ]);

        return implode('-', $partes) . '.' . $this->extensao();
    }

    /** Extensão pelo tipo MIME gravado, e não pelo nome com que o arquivo chegou. */
    public function extensao(): string
    {
        return match ($this->mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            // Só os três mimes acima passam pela validação de upload; o
            // fallback existe para linhas gravadas fora do fluxo normal.
            default => pathinfo((string) $this->nomeOriginal, PATHINFO_EXTENSION) ?: 'bin',
        };
    }
}
