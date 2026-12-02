<?php

namespace App\Services;

use App\Models\Acolhido;
use App\Models\FichaAcolhimento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Números do relatório da coordenação.
 *
 * Período com permanência: um acolhido conta no período se esteve na
 * instituição em algum momento dele — entrou até o fim e não saiu antes do
 * início. Sem datas, o período é o dia de hoje, e o relatório vira o retrato
 * atual. Cada ponta é opcional, como no filtro da busca de documentos:
 *
 *   sem datas  → hoje
 *   só "De"    → de X até hoje
 *   só "Até"   → desde sempre até X
 *
 * Egressos são as saídas dentro do período; sem datas, todas as saídas já
 * registradas — "total de egressos" foi pedido como número histórico.
 *
 * O volume de uma casa de acolhimento é de dezenas de registros, então o
 * cálculo é feito em PHP sobre os acolhidos carregados uma vez, em vez de
 * uma consulta agregada por indicador. Fica mais legível e as regras de
 * período ficam num lugar só.
 */
class RelatorioGerencial
{
    /**
     * Faixas etárias do Censo SUAS, o mesmo recorte que a instituição
     * informa ao governo. Rótulo => [idade mínima, idade máxima].
     */
    public const FAIXAS_ETARIAS = [
        '0 a 2 anos' => [0, 2],
        '3 a 5 anos' => [3, 5],
        '6 a 11 anos' => [6, 11],
        '12 a 14 anos' => [12, 14],
        '15 a 17 anos' => [15, 17],
    ];

    public const NAO_INFORMADO = 'Não informado';

    /**
     * @return array{
     *     periodo: array{inicio: ?CarbonImmutable, fim: CarbonImmutable, retrato: bool},
     *     acolhidos: int,
     *     egressos: int,
     *     semDataEntrada: int,
     *     faixasEtarias: array<string, int>,
     *     sexos: array<string, int>,
     *     orgaosOrigem: array<string, int>,
     *     situacoesJuridicas: array<string, int>,
     *     motivosSaida: array<string, int>,
     *     permanencia: array{egressos: array{media: ?float, quantidade: int}, atuais: array{media: ?float, quantidade: int}},
     *     funcionarios: array{total: int, somenteAtivos: bool, porFuncao: array<string, array{ativos: int, inativos: int}>}
     * }
     */
    public function gerar(?CarbonImmutable $de, ?CarbonImmutable $ate, bool $somenteAtivos, ?CarbonImmutable $hoje = null): array
    {
        $hoje = ($hoje ?? CarbonImmutable::today())->startOfDay();
        $fim = ($ate ?? $hoje)->startOfDay();
        // Só "Até" informado: o período começa no início dos registros.
        $inicio = $de?->startOfDay() ?? ($ate === null ? $hoje : null);

        $todos = Acolhido::query()->with(['fichaAcolhimento', 'egresso'])->get();

        // Sem data de entrada não há como situar o acolhido no tempo; ele fica
        // de fora e a tela avisa quantos são, em vez de sumirem em silêncio.
        [$comEntrada, $semEntrada] = $todos->partition(fn (Acolhido $acolhido): bool => $this->dataEntrada($acolhido) !== null);

        $noPeriodo = $comEntrada->filter(fn (Acolhido $acolhido): bool => $this->esteveNoPeriodo($acolhido, $inicio, $fim));

        $egressos = $todos->filter(function (Acolhido $acolhido) use ($de, $ate): bool {
            $saida = $acolhido->egresso?->dataEgresso;
            if ($saida === null) {
                return false;
            }
            $saida = CarbonImmutable::parse($saida)->startOfDay();

            return ($de === null || $saida->gte($de->startOfDay())) && ($ate === null || $saida->lte($ate->startOfDay()));
        });

        return [
            'periodo' => ['inicio' => $inicio, 'fim' => $fim, 'retrato' => $de === null && $ate === null],
            'acolhidos' => $noPeriodo->count(),
            'egressos' => $egressos->count(),
            'semDataEntrada' => $semEntrada->count(),
            'faixasEtarias' => $this->porFaixaEtaria($noPeriodo, $fim),
            'sexos' => $this->porSexo($noPeriodo),
            'orgaosOrigem' => $this->contar(
                $noPeriodo,
                static fn (Acolhido $acolhido): ?string => self::rotuloOrgao($acolhido->fichaAcolhimento?->orgaoOrigem),
                array_values(FichaAcolhimento::ORGAOS_ORIGEM),
            ),
            'situacoesJuridicas' => $this->contar(
                $noPeriodo,
                static fn (Acolhido $acolhido): ?string => $acolhido->fichaAcolhimento?->situacaoJuridica,
            ),
            'motivosSaida' => $this->contar(
                $egressos,
                static fn (Acolhido $acolhido): ?string => $acolhido->egresso?->motivoSaida,
            ),
            'permanencia' => [
                'egressos' => $this->media($egressos->map(
                    fn (Acolhido $acolhido): ?int => $this->dias($acolhido, CarbonImmutable::parse($acolhido->egresso->dataEgresso))
                )),
                'atuais' => $this->media($noPeriodo
                    ->reject(fn (Acolhido $acolhido): bool => $this->saiuAte($acolhido, $fim))
                    ->map(fn (Acolhido $acolhido): ?int => $this->dias($acolhido, $fim))),
            ],
            'funcionarios' => $this->funcionarios($somenteAtivos),
        ];
    }

    /**
     * Tempo em dias por extenso, arredondado ao mês: "1 ano e 4 meses".
     * Abaixo de um mês, em dias. Usado pela tela e pelas exportações.
     */
    public static function duracao(?float $dias): string
    {
        if ($dias === null) {
            return '—';
        }

        $dias = (int) round($dias);
        if ($dias < 30) {
            return $dias === 1 ? '1 dia' : "{$dias} dias";
        }

        // Mês médio do calendário; a precisão de dias não cabe num indicador.
        $meses = (int) round($dias / 30.44);
        $anos = intdiv($meses, 12);
        $meses %= 12;

        $partes = array_filter([
            $anos > 0 ? ($anos === 1 ? '1 ano' : "{$anos} anos") : null,
            $meses > 0 ? ($meses === 1 ? '1 mês' : "{$meses} meses") : null,
        ]);

        return implode(' e ', $partes);
    }

    /** Rótulo do formulário para o órgão; valor antigo fora da lista sai como foi gravado. */
    private static function rotuloOrgao(?string $valor): ?string
    {
        return $valor === null || $valor === '' ? null : (FichaAcolhimento::ORGAOS_ORIGEM[$valor] ?? $valor);
    }

    /**
     * Contagem por um campo de texto.
     *
     * Os rótulos de $fixos aparecem sempre, na ordem dada, mesmo zerados —
     * é o caso de uma lista fechada, em que o zero informa. Os demais valores
     * entram na ordem da quantidade. Texto livre é agrupado sem diferenciar
     * maiúsculas nem espaços nas pontas, para que "Apto à adoção" digitado de
     * dois jeitos não vire duas linhas. Vazio vai para "Não informado", no fim.
     *
     * @param  Collection<int, Acolhido>  $acolhidos
     * @param  callable(Acolhido): ?string  $valor
     * @param  array<int, string>  $fixos
     * @return array<string, int>
     */
    private function contar(Collection $acolhidos, callable $valor, array $fixos = []): array
    {
        $rotulos = [];
        $contagem = [];

        foreach ($acolhidos as $acolhido) {
            $texto = trim((string) $valor($acolhido));
            $chave = $texto === '' ? '' : mb_strtolower($texto);
            $rotulos[$chave] ??= $texto === '' ? self::NAO_INFORMADO : $texto;
            $contagem[$chave] = ($contagem[$chave] ?? 0) + 1;
        }

        $resultado = [];
        foreach ($fixos as $fixo) {
            $chave = mb_strtolower($fixo);
            $resultado[$fixo] = $contagem[$chave] ?? 0;
            unset($contagem[$chave]);
        }

        $naoInformado = $contagem[''] ?? 0;
        unset($contagem['']);
        arsort($contagem);
        foreach ($contagem as $chave => $quantidade) {
            $resultado[$rotulos[$chave]] = $quantidade;
        }

        if ($naoInformado > 0) {
            $resultado[self::NAO_INFORMADO] = $naoInformado;
        }

        return $resultado;
    }

    private function saiuAte(Acolhido $acolhido, CarbonImmutable $data): bool
    {
        $saida = $acolhido->egresso?->dataEgresso;

        return $saida !== null && CarbonImmutable::parse($saida)->startOfDay()->lte($data);
    }

    /** Dias entre a entrada e $ate; nulo sem data de entrada. */
    private function dias(Acolhido $acolhido, CarbonImmutable $ate): ?int
    {
        $entrada = $this->dataEntrada($acolhido);

        return $entrada === null ? null : (int) $entrada->diffInDays($ate->startOfDay());
    }

    /**
     * @param  Collection<int, ?int>  $dias
     * @return array{media: ?float, quantidade: int}
     */
    private function media(Collection $dias): array
    {
        $validos = $dias->filter(static fn (?int $valor): bool => $valor !== null && $valor >= 0);

        return ['media' => $validos->isEmpty() ? null : (float) $validos->avg(), 'quantidade' => $validos->count()];
    }

    private function esteveNoPeriodo(Acolhido $acolhido, ?CarbonImmutable $inicio, CarbonImmutable $fim): bool
    {
        if ($this->dataEntrada($acolhido)->gt($fim)) {
            return false;
        }

        $saida = $acolhido->egresso?->dataEgresso;

        return $inicio === null || $saida === null || CarbonImmutable::parse($saida)->startOfDay()->gte($inicio);
    }

    /**
     * Entrada pelo cadastro do acolhido; a ficha cobre registros antigos em
     * que só ela foi preenchida.
     */
    private function dataEntrada(Acolhido $acolhido): ?CarbonImmutable
    {
        $data = $acolhido->dataEntrada ?? $acolhido->fichaAcolhimento?->dataAcolhimento;

        return $data === null ? null : CarbonImmutable::parse($data)->startOfDay();
    }

    /**
     * Idade no fim do período — ou na saída, para quem saiu antes dele: um
     * egresso de 17 anos não pode aparecer como adulto só porque o período
     * consultado termina depois do aniversário dele.
     *
     * @param  Collection<int, Acolhido>  $acolhidos
     * @return array<string, int>
     */
    private function porFaixaEtaria(Collection $acolhidos, CarbonImmutable $fim): array
    {
        $contagem = array_fill_keys(array_keys(self::FAIXAS_ETARIAS), 0) + [self::NAO_INFORMADO => 0];

        foreach ($acolhidos as $acolhido) {
            $nascimento = $acolhido->fichaAcolhimento?->dataNascimento;
            if ($nascimento === null) {
                $contagem[self::NAO_INFORMADO]++;

                continue;
            }

            $saida = $acolhido->egresso?->dataEgresso;
            $referencia = $saida !== null && CarbonImmutable::parse($saida)->lt($fim) ? CarbonImmutable::parse($saida) : $fim;
            $idade = (int) CarbonImmutable::parse($nascimento)->diffInYears($referencia);

            foreach (self::FAIXAS_ETARIAS as $rotulo => [$minima, $maxima]) {
                if ($idade >= $minima && $idade <= $maxima) {
                    $contagem[$rotulo]++;

                    break;
                }
            }
        }

        return $contagem;
    }

    /**
     * @param  Collection<int, Acolhido>  $acolhidos
     * @return array<string, int>
     */
    private function porSexo(Collection $acolhidos): array
    {
        $contagem = array_fill_keys(array_values(Acolhido::SEXOS), 0) + [self::NAO_INFORMADO => 0];

        foreach ($acolhidos as $acolhido) {
            $contagem[Acolhido::SEXOS[$acolhido->sexo ?? ''] ?? self::NAO_INFORMADO]++;
        }

        return $contagem;
    }

    /**
     * Funcionários por função. As duas colunas são sempre calculadas; o filtro
     * decide qual entra no total e quais colunas a tela mostra.
     *
     * @return array{total: int, somenteAtivos: bool, porFuncao: array<string, array{ativos: int, inativos: int}>}
     */
    private function funcionarios(bool $somenteAtivos): array
    {
        $funcoes = [User::PAPEL_COORDENADOR, User::PAPEL_ASSISTENTE_SOCIAL, User::PAPEL_PSICOLOGO, User::PAPEL_MEDICO];
        $porFuncao = [];

        foreach ($funcoes as $funcao) {
            $porFuncao[(new User(['tipo_usuario' => $funcao]))->rotuloTipoUsuario()] = ['ativos' => 0, 'inativos' => 0];
        }

        foreach (User::query()->get(['tipo_usuario', 'status']) as $usuario) {
            $rotulo = $usuario->rotuloTipoUsuario();
            $porFuncao[$rotulo] ??= ['ativos' => 0, 'inativos' => 0];
            $porFuncao[$rotulo][$usuario->estaAtivo() ? 'ativos' : 'inativos']++;
        }

        $total = array_sum(array_column($porFuncao, 'ativos'))
            + ($somenteAtivos ? 0 : array_sum(array_column($porFuncao, 'inativos')));

        return ['total' => $total, 'somenteAtivos' => $somenteAtivos, 'porFuncao' => $porFuncao];
    }
}
