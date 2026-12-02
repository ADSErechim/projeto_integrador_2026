<?php

namespace App\Services;

use App\Models\Acolhido;
use App\Models\AcompanhamentoPsicologico;
use App\Models\Anamnese;
use App\Models\Egresso;
use App\Models\EvolucaoAcolhido;
use App\Models\FichaAcolhimento;
use App\Models\FichaDocumentosEgresso;
use App\Models\PlanoIndividualAtendimento;
use App\Models\VisitaDomiciliar;
use App\Support\Cpf;
use App\Support\TextoRico;
use Illuminate\Support\Collection;

/**
 * Reúne os documentos de um acolhido a partir do CPF: registros do sistema e
 * escaneados, numa lista só, com filtro de tipo e de período.
 *
 * Não autoriza nada: devolve candidatos, e quem chama filtra cada um pela
 * Policy do registro.
 */
class ConsultaDocumentos
{
    /**
     * Tipos oferecidos no filtro da tela de busca.
     *
     * Inclui os que o sistema emite e os que só existem por digitalização —
     * para quem atende, "os documentos do acolhido" são um conjunto só, e
     * poder restringir a lista por tipo é o que torna a busca útil quando a
     * criança acumula muitos documentos.
     */
    public const BUSCAR_TIPOS = [
        'acolhimento' => 'Ficha de Acolhimento',
        'visita' => 'Visita Domiciliar',
        'acompanhamento_psicologico' => 'Acompanhamento Psicológico',
        'egresso' => 'Documento de Egresso',
        'anamnese' => 'Anamnese',
        'historico_saude' => 'Histórico de Saúde',
        'evolucao' => 'Evolução do Acolhido',
        'plano_atendimento' => 'Plano Individual de Atendimento',
        'historico_escolar' => 'Histórico Escolar',
    ];

    /**
     * Tipos que possuem tela de leitura em DocumentoRegistroController.
     *
     * A busca alcança mais tipos do que há telas implementadas; sem esta
     * lista, o botão "Visualizar" apareceria em resultados cuja rota responde
     * 404. Ao implementar a leitura de um tipo novo, acrescentá-lo aqui.
     */
    public const TIPOS_COM_LEITURA = ['acolhimento', 'visita', 'egresso', 'acompanhamento_psicologico'];

    public const TIPOS = [
        'acolhimento' => 'Ficha de Acolhimento',
        'visita' => 'Visita Domiciliar',
        'acompanhamento_psicologico' => 'Acompanhamento Psicológico',
        'egresso' => 'Documento de Egresso',
        'historico_escolar' => 'Histórico Escolar',
        'historico_saude' => 'Histórico de Saúde',
        'anamnese' => 'Anamnese',
        'evolucao' => 'Evolução do Acolhido',
        'plano_atendimento' => 'Plano Individual de Atendimento',
        'documentos_egresso' => 'Ficha de Documentos do Egresso',
    ];

    /**
     * Opções do filtro de tipo nas telas de busca e exportação.
     *
     * Os tipos do sistema, mais as tags que só existem por digitalização —
     * certidão, identidade, vacinação, receita. Sem elas o documento pessoal
     * aparece em "Todos os tipos" mas não pode ser isolado no filtro.
     *
     * @return array<string, string>
     */
    public static function tiposFiltro(): array
    {
        return self::BUSCAR_TIPOS + (array) config('documentos.digitalizacao.tipos', []);
    }

    /**
     * Reúne os documentos do acolhido, opcionalmente restritos a um tipo e a
     * um período.
     *
     * O período é fechado nas duas pontas e cada ponta é opcional: só $de
     * equivale a "depois de", só $ate a "antes de", e as duas juntas a
     * "entre". Datas no formato Y-m-d.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function buscar(string $cpf, ?string $tipo = null, ?string $de = null, ?string $ate = null, ?array $tiposPadrao = null): Collection
    {
        // O serviço reúne candidatos; o controlador deve aplicar a Policy antes de exibir cada registro.
        $acolhido = Acolhido::query()->with([
            'fichaAcolhimento',
            'historicoSaude',
            'evolucoes',
            'visitasDomiciliares',
            'egresso.fichaDocumentos',
            'historicoEscolar',
            'anamneses',
            'acompanhamentosPsicologicos',
            'planosAtendimento',
            'documentosDigitalizados',
        ])->get()->first(
            static fn (Acolhido $item): bool => Cpf::normalizar((string) $item->cpf) === Cpf::normalizar($cpf)
        );

        if ($acolhido === null) {
            return collect();
        }

        $tipos = $tipo === null ? array_keys($tiposPadrao ?? self::TIPOS) : [$tipo];

        // Tag só de digitalização (certidão, receita...) não tem registro no
        // sistema: a busca por ela olha apenas o acervo escaneado.
        $tipos = array_filter($tipos, static fn (string $tipoAtual): bool => array_key_exists($tipoAtual, self::TIPOS));

        return collect($tipos)
            ->flatMap(fn (string $tipoAtual): Collection => $this->resultadosDoTipo($acolhido, $tipoAtual, $de, $ate))
            // Os escaneados entram na mesma listagem dos registros do sistema:
            // para quem atende, "os documentos do acolhido" são um conjunto só,
            // independentemente de terem nascido no sistema ou no papel.
            ->concat($this->resultadosDigitalizados($acolhido, $tipo, $de, $ate))
            ->values();
    }

    /**
     * Registro sem data continua visível sob qualquer filtro de período: não
     * há como saber se ele cai dentro, e escondê-lo faria o documento sumir
     * da busca sem aviso.
     */
    private function dentroDoPeriodo(?string $data, ?string $de, ?string $ate): bool
    {
        if ($data === null) {
            return true;
        }

        // Y-m-d compara corretamente como texto.
        return ($de === null || $data >= $de) && ($ate === null || $data <= $ate);
    }

    /**
     * Documentos digitalizados do acolhido, no mesmo formato de resultado dos
     * registros do sistema.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function resultadosDigitalizados(Acolhido $acolhido, ?string $tipo, ?string $de, ?string $ate): Collection
    {
        return $acolhido->documentosDigitalizados
            ->when($tipo !== null, static fn (Collection $itens): Collection => $itens->where('tipo', $tipo))
            ->filter(fn ($documento): bool => $this->dentroDoPeriodo($documento->dataDocumento?->format('Y-m-d'), $de, $ate))
            ->map(fn ($documento): array => [
                'tipo' => $documento->rotuloTipo(),
                'tipo_slug' => $documento->tipo,
                'origem' => 'digitalizado',
                // Sempre exportável: o arquivo já existe, não há o que gerar.
                'exportavel' => true,
                // O próprio arquivo é o conteúdo; não há tela de leitura.
                'visualizavel' => false,
                'acolhido_id' => $acolhido->id,
                'registro_id' => $documento->getKey(),
                'identificacao' => $acolhido->nome,
                'detalhes' => $documento->descricao ?: 'Documento digitalizado',
                'data' => $this->dataFormatada($documento->dataDocumento?->format('Y-m-d')),
                'registro' => $documento,
            ])
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function resultadosDoTipo(Acolhido $acolhido, string $tipo, ?string $de, ?string $ate): Collection
    {
        $registros = match ($tipo) {
            'acolhimento' => collect([$acolhido->fichaAcolhimento])->filter(),
            'visita' => $acolhido->visitasDomiciliares,
            'egresso' => collect([$acolhido->egresso])->filter(),
            'historico_escolar' => collect([$acolhido->historicoEscolar])->filter(),
            'historico_saude' => collect([$acolhido->historicoSaude])->filter(),
            'anamnese' => $acolhido->anamneses,
            'acompanhamento_psicologico' => $acolhido->acompanhamentosPsicologicos,
            'evolucao' => $acolhido->evolucoes,
            'plano_atendimento' => $acolhido->planosAtendimento,
            'documentos_egresso' => collect([$acolhido->egresso?->fichaDocumentos])->filter(),
        };

        return $registros
            ->filter(fn ($registro): bool => $this->dentroDoPeriodo($this->dataDoRegistro($registro, $tipo), $de, $ate))
            ->map(fn ($registro): array => [
                'tipo' => self::TIPOS[$tipo],
                'tipo_slug' => $tipo,
                // Distingue o registro nascido no sistema do papel escaneado:
                // a tela usa isto para escolher a rota de download e a de
                // visualização, que são diferentes para cada origem.
                'origem' => 'sistema',
                // A busca cobre mais tipos do que o catálogo sabe emitir em
                // PDF; a tela usa isto para só oferecer download do que existe.
                'exportavel' => in_array($tipo, CatalogoDocumentos::TIPOS, true),
                // E mais tipos do que há telas de leitura implementadas.
                'visualizavel' => in_array($tipo, self::TIPOS_COM_LEITURA, true),
                'acolhido_id' => $acolhido->id,
                'registro_id' => $registro->getKey(),
                'identificacao' => $acolhido->nome,
                'detalhes' => $this->detalhesDoRegistro($registro, $tipo),
                'data' => $this->dataFormatada($this->dataDoRegistro($registro, $tipo)),
                'registro' => $registro,
            ])
            ->values();
    }

    private function dataDoRegistro(object $registro, string $tipo): ?string
    {
        $valor = match ($tipo) {
            'acolhimento' => $registro instanceof FichaAcolhimento ? $registro->dataAcolhimento : null,
            'visita' => $registro instanceof VisitaDomiciliar ? $registro->dataVisita : null,
            'egresso' => $registro instanceof Egresso ? $registro->dataEgresso : null,
            'historico_escolar' => null,
            'historico_saude' => null,
            'anamnese' => $registro instanceof Anamnese ? $registro->dataEntrevista : null,
            'acompanhamento_psicologico' => $registro instanceof AcompanhamentoPsicologico ? $registro->dataSessao : null,
            'evolucao' => $registro instanceof EvolucaoAcolhido ? $registro->dataRegistro : null,
            'plano_atendimento' => $registro instanceof PlanoIndividualAtendimento ? $registro->dataCriacao : null,
            'documentos_egresso' => $registro instanceof FichaDocumentosEgresso ? $registro->dataArquivamento : null,
        };

        return $valor?->format('Y-m-d');
    }

    private function dataFormatada(?string $data): string
    {
        return $data === null ? 'Não informada' : date('d/m/Y', strtotime($data));
    }

    private function detalhesDoRegistro(object $registro, string $tipo): string
    {
        return match ($tipo) {
            'acolhimento' => (FichaAcolhimento::ORGAOS_ORIGEM[$registro->orgaoOrigem ?? ''] ?? $registro->orgaoOrigem) ?: 'Ficha registrada',
            'visita' => $this->resumoTextoRico($registro->objetivoVisita) ?: 'Visita registrada',
            'egresso' => $registro->motivoSaida ?: 'Egresso registrado',
            'historico_escolar' => $registro->escolaAtual ?: 'Histórico escolar registrado',
            'historico_saude' => $registro->tipoSanguineo ?: 'Histórico de saúde registrado',
            'anamnese' => $registro->dataEntrevista?->format('d/m/Y') ?: 'Anamnese registrada',
            // Só a modalidade e o tema, nunca o relato: a linha de resultado é
            // um resumo, e o conteúdo da sessão fica atrás de "Visualizar".
            'acompanhamento_psicologico' => collect([
                $registro->modalidade,
                $this->resumoTextoRico($registro->tema),
            ])->filter()->implode(' — ') ?: 'Sessão registrada',
            'evolucao' => $registro->areaResponsavel ?: 'Evolução registrada',
            'plano_atendimento' => $registro->status ?: 'Plano registrado',
            'documentos_egresso' => $registro->statusDocs ?: 'Documentos de egresso registrados',
        };
    }

    private function resumoTextoRico(?string $valor): string
    {
        $texto = TextoRico::textoPlano($valor);

        return trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);
    }
}
