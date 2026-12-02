<?php

namespace App\Services;

use App\Models\AcompanhamentoPsicologico;
use App\Models\Egresso;
use App\Models\FichaAcolhimento;
use App\Models\VisitaDomiciliar;
use App\Support\DocumentoParaEmissao;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Catálogo dos documentos institucionais que o sistema sabe emitir em PDF.
 *
 * Para cada tipo o catálogo sabe três coisas: como carregar os registros (com
 * os relacionamentos que o template usa), qual view renderiza o documento e
 * que título, referência e nome de arquivo ele recebe.
 *
 * É o ponto único desse mapeamento. A emissão (EmissorDocumento), o dossiê e
 * o comando documento:teste consomem o catálogo, em vez de remontar as opções
 * do mPDF: é isso que mantém os quatro documentos com o mesmo cabeçalho e a
 * mesma convenção de nomes.
 *
 * Os rótulos vêm de ConsultaDocumentos::TIPOS para não divergirem da busca.
 */
class CatalogoDocumentos
{
    /**
     * Tipos com template PDF implementado.
     *
     * É um subconjunto de ConsultaDocumentos::TIPOS: a busca localiza também
     * anamnese, PIA e históricos, que ainda não têm documento próprio.
     */
    public const TIPOS = ['acolhimento', 'visita', 'egresso', 'acompanhamento_psicologico'];

    /**
     * Prefixos do código de protocolo impresso no cabeçalho.
     *
     * Não alterar depois que documentos forem emitidos: o código vai em via
     * impressa arquivada por vinte anos e precisa continuar resolvendo para o
     * mesmo registro.
     *
     * "PR" foi do prontuário, hoje parte da ficha de acolhimento (migration
     * 2026_11_27_000000). Não reutilizar o prefixo para outro
     * tipo: vias impressas antigas com "PR-" precisam continuar apontando,
     * sem ambiguidade, para o que de fato eram.
     */
    private const PREFIXOS = [
        'acolhimento' => 'FA',
        'visita' => 'VD',
        'egresso' => 'EG',
        'acompanhamento_psicologico' => 'AP',
    ];

    /** @return array<int, string> */
    public function tipos(): array
    {
        return self::TIPOS;
    }

    /** Rótulo do tipo, o mesmo da busca. Tipo desconhecido lança exceção. */
    public function rotulo(string $tipo): string
    {
        $this->garantirTipoConhecido($tipo);

        return ConsultaDocumentos::TIPOS[$tipo];
    }

    /**
     * Mapa slug => rótulo dos tipos emitíveis, para alimentar os seletores da
     * tela de exportação sem oferecer tipo que não gera PDF.
     *
     * @return array<string, string>
     */
    public function rotulos(): array
    {
        return array_intersect_key(ConsultaDocumentos::TIPOS, array_flip(self::TIPOS));
    }

    /**
     * Carrega os registros de um tipo, já com os relacionamentos que o
     * template consulta — sem eles cada documento dispararia uma consulta por
     * campo ao renderizar.
     *
     * @param  int|null  $registro  Chave primária do próprio registro; nulo traz todos.
     * @return Collection<int, Model>
     */
    public function registros(string $tipo, ?int $registro = null): Collection
    {
        $consulta = match ($this->garantirTipoConhecido($tipo)) {
            'acolhimento' => FichaAcolhimento::query()
                ->with(['acolhido.responsaveis', 'assistenteSocial'])
                ->orderBy('acolhido_id'),
            'visita' => VisitaDomiciliar::query()
                ->with(['acolhido.fichaAcolhimento', 'assistenteSocial'])
                ->orderBy('dataVisita'),
            'egresso' => Egresso::query()
                ->with(['acolhido.fichaAcolhimento', 'fichaDocumentos.coordenador'])
                ->orderBy('dataEgresso'),
            'acompanhamento_psicologico' => AcompanhamentoPsicologico::query()
                ->with(['acolhido.fichaAcolhimento', 'psicologo'])
                ->orderBy('dataSessao'),
        };

        if ($registro !== null) {
            $consulta->whereKey($registro);
        }

        return $consulta->get();
    }

    /**
     * Monta a descrição de emissão de um registro já carregado.
     */
    public function montar(string $tipo, Model $registro): DocumentoParaEmissao
    {
        $this->garantirTipoConhecido($tipo);

        $nome = $this->nomeAcolhido($registro);
        $rotulo = $this->rotulo($tipo);
        $titulo = "{$rotulo} — {$nome}";

        return new DocumentoParaEmissao(
            view: 'documentos.' . $this->view($tipo),
            dados: $this->dados($tipo, $registro),
            opcoes: [
                'titulo' => $titulo,
                'titulo_cabecalho' => mb_strtoupper($rotulo),
                'referencia' => $this->protocolo($tipo, $registro),
                'rodape' => $titulo,
            ],
            // Nome previsível e sem acento, para facilitar a inspeção manual
            // do diretório de saída.
            nomeArquivo: sprintf('%s-%03d-%s', $this->view($tipo), $registro->getKey(), Str::slug($nome)),
        );
    }

    /**
     * Código de protocolo impresso no canto superior direito do cabeçalho —
     * "VD-0007/2025".
     *
     * A chave primária sozinha não identifica nada: o id 7 existe nas quatro
     * tabelas. O prefixo resolve a ambiguidade e o ano situa o registro, de
     * modo que o código possa ser citado isolado num ofício ou na etiqueta da
     * pasta física.
     *
     * O ano vem da data do próprio documento, nunca da emissão: reimprimir em
     * 2026 uma visita de 2025 tem de devolver o mesmo código.
     */
    private function protocolo(string $tipo, Model $registro): string
    {
        $codigo = sprintf('%s-%04d', self::PREFIXOS[$tipo], $registro->getKey());
        $ano = $this->dataReferencia($tipo, $registro)?->format('Y');

        // Registro sem data: o código sai sem o ano, em vez de inventar um.
        return $ano === null ? $codigo : "{$codigo}/{$ano}";
    }

    /**
     * Data que define o documento — a do fato registrado, não a da emissão.
     *
     * ConsultaDocumentos faz o mesmo mapeamento para ordenar a busca, mas
     * cobre também os tipos sem template PDF e devolve string; os dois são
     * mantidos separados de propósito. Ao mudar um, conferir o outro.
     */
    private function dataReferencia(string $tipo, Model $registro): ?DateTimeInterface
    {
        return match ($tipo) {
            'acolhimento' => $registro->dataAcolhimento,
            'visita' => $registro->dataVisita,
            'egresso' => $registro->dataEgresso,
            'acompanhamento_psicologico' => $registro->dataSessao,
        };
    }

    /**
     * Acolhido a que o registro pertence.
     *
     * Cada tabela nomeia a coluna à sua maneira — VisitaDomiciliar usa
     * idAcolhido, as demais acolhido_id —, por isso a tradução fica aqui e não
     * espalhada por quem precisa agrupar documentos por pessoa.
     */
    public function acolhidoId(Model $registro): ?int
    {
        $id = match (true) {
            $registro instanceof VisitaDomiciliar => $registro->idAcolhido,
            default => $registro->acolhido_id,
        };

        return $id === null ? null : (int) $id;
    }

    private function view(string $tipo): string
    {
        return match ($tipo) {
            'acolhimento' => 'ficha-acolhimento',
            'visita' => 'visita-domiciliar',
            'egresso' => 'egresso',
            'acompanhamento_psicologico' => 'acompanhamento-psicologico',
        };
    }

    /**
     * Variáveis esperadas por cada template.
     *
     * Todos recebem $instituicao: o corpo do documento cita o nome da casa no
     * bloco de assinaturas, e o cabeçalho é montado pelo GeradorDocumento num
     * contexto separado deste.
     *
     * @return array<string, mixed>
     */
    private function dados(string $tipo, Model $registro): array
    {
        $comum = ['instituicao' => config('documentos.instituicao')];

        return match ($tipo) {
            'acolhimento' => $comum + [
                'ficha' => $registro,
                'responsaveis' => $registro->acolhido?->responsaveis ?? collect(),
            ],
            'visita' => $comum + ['visita' => $registro],
            'egresso' => $comum + ['egresso' => $registro],
            'acompanhamento_psicologico' => $comum + ['acompanhamento' => $registro],
        };
    }

    /**
     * Nome do acolhido a que o registro se refere, usado no título e no nome
     * do arquivo. Todos os tipos emitíveis se ligam ao acolhido pela relação
     * "acolhido".
     */
    private function nomeAcolhido(Model $registro): string
    {
        $nome = $registro->acolhido?->nome;

        return filled($nome) ? (string) $nome : 'acolhido não identificado';
    }

    private function garantirTipoConhecido(string $tipo): string
    {
        if (! in_array($tipo, self::TIPOS, true)) {
            throw new InvalidArgumentException(
                "Tipo de documento sem template PDF: {$tipo}. Conhecidos: " . implode(', ', self::TIPOS) . '.'
            );
        }

        return $tipo;
    }
}
