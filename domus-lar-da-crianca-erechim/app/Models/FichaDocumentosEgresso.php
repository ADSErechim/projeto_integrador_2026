<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conferência dos documentos entregues na saída do acolhido, com o prazo de
 * guarda de vinte anos a partir da data do documento.
 */
class FichaDocumentosEgresso extends Model
{
    /**
     * Rótulos dos documentos conferidos na saída do acolhido.
     *
     * As chaves são os names dos checkboxes de resources/views/egresso.blade.php
     * e é assim que o EgressoController as grava em listaDocumentosAnexos.
     * Ao incluir um documento no formulário, acrescentar a chave aqui também —
     * caso contrário o item aparece no PDF com o rótulo derivado da chave.
     */
    public const ROTULOS_DOCUMENTOS = [
        'doc_certidao' => 'Certidão de Nascimento',
        'doc_celular' => 'Celular',
        'doc_rg_cpf' => 'RG / CPF',
        'doc_eleitor' => 'Título de Eleitor',
        'doc_banco' => 'Cartão Banco Jovem Aprendiz',
        'doc_sus' => 'Cartão SUS',
        'doc_vacina' => 'Carteira de Vacinação',
        'doc_laudos' => 'Laudos / Relatórios Médicos',
        'doc_exames' => 'Exames Importantes',
        'outros_certificados' => 'Certificados de Cursos',
        'outros_declaracoes' => 'Declarações de Participação em Projetos',
    ];

    /** Campo de texto livre do formulário, exibido com o conteúdo informado. */
    private const CHAVE_OUTROS = 'outros_texto_livre';

    protected $table = 'FichaDocumentosEgresso';

    public $timestamps = false;

    protected $fillable = ['dataArquivamento', 'dataLimiteDocumentos', 'listaDocumentosAnexos', 'statusDocs', 'egresso_id', 'coordenador_id'];

    protected function casts(): array
    {
        return [
            'dataArquivamento' => 'date',
            'dataLimiteDocumentos' => 'date',
        ];
    }

    public function egresso(): BelongsTo
    {
        return $this->belongsTo(Egresso::class, 'egresso_id');
    }

    public function coordenador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordenador_id');
    }

    /**
     * Checklist dos documentos entregues, pronto para exibição.
     *
     * A coluna listaDocumentosAnexos guarda dois formatos distintos: o
     * EgressoController grava JSON com as chaves dos checkboxes, e registros
     * mais antigos trazem uma lista de nomes separada por ponto e vírgula. Os
     * dois são aceitos aqui para que o documento não quebre nem exiba JSON cru
     * em fichas antigas.
     *
     * @return array<int, array{rotulo: string, entregue: bool}>
     */
    public function documentosEntregues(): array
    {
        $conteudo = $this->conteudoAnexos();

        if ($conteudo === null) {
            return [];
        }

        // Formato antigo: só se sabe o que foi entregue, não o que faltou.
        if (is_string($conteudo)) {
            return collect(explode(';', $conteudo))
                ->map(static fn (string $item): string => trim($item))
                ->filter()
                ->map(static fn (string $item): array => ['rotulo' => $item, 'entregue' => true])
                ->values()
                ->all();
        }

        $marcados = $conteudo['documentos'] ?? [];

        // O checkbox não marcado não é enviado pelo navegador, então a lista
        // completa vem da constante: o PDF precisa mostrar o que faltou tanto
        // quanto o que foi entregue.
        $checklist = collect(self::ROTULOS_DOCUMENTOS)
            ->map(static fn (string $rotulo, string $chave): array => [
                'rotulo' => $rotulo,
                'entregue' => filled($marcados[$chave] ?? null),
            ])
            ->values()
            ->all();

        if (filled($marcados[self::CHAVE_OUTROS] ?? null)) {
            $checklist[] = ['rotulo' => 'Outros: ' . $marcados[self::CHAVE_OUTROS], 'entregue' => true];
        }

        // Chaves enviadas pelo formulário que ainda não têm rótulo aqui.
        foreach ($marcados as $chave => $valor) {
            if (array_key_exists($chave, self::ROTULOS_DOCUMENTOS) || $chave === self::CHAVE_OUTROS || blank($valor)) {
                continue;
            }

            $checklist[] = ['rotulo' => ucfirst(str_replace('_', ' ', (string) $chave)), 'entregue' => true];
        }

        return $checklist;
    }

    /**
     * Responsáveis registrados na entrega dos documentos.
     *
     * Só existem no formato JSON; em fichas do formato antigo as três chaves
     * voltam nulas e o documento imprime a lacuna.
     *
     * @return array{preenchimento: ?string, egresso: ?string, telefone: ?string}
     */
    public function dadosResponsaveis(): array
    {
        $conteudo = $this->conteudoAnexos();
        $conteudo = is_array($conteudo) ? $conteudo : [];

        return [
            'preenchimento' => $conteudo['responsavel_preenchimento'] ?? null,
            'egresso' => $conteudo['responsavel_egresso'] ?? null,
            'telefone' => $conteudo['responsavel_telefone'] ?? null,
        ];
    }

    /**
     * Decodifica a coluna uma única vez por chamada.
     *
     * @return array<string, mixed>|string|null  Array quando é JSON, string
     *                                           quando é a lista antiga, nulo
     *                                           quando a coluna está vazia.
     */
    private function conteudoAnexos(): array|string|null
    {
        $bruto = $this->listaDocumentosAnexos;

        if (blank($bruto)) {
            return null;
        }

        $decodificado = json_decode((string) $bruto, true);

        return is_array($decodificado) ? $decodificado : (string) $bruto;
    }
}
