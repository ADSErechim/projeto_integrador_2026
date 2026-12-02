{{-- Relatório Gerencial — template para geração em PDF (mPDF).

     Mesmos números da tela de relatórios: ambos recebem o array de
     App\Services\RelatorioGerencial::gerar(). Estilo de documentos/estilo.

     Recebe:
       $relatorio        array de RelatorioGerencial::gerar()
       $descricaoPeriodo "Situação em ...", "De ... a ..." ou "Até ..."
       $instituicao      array vindo de config('documentos.instituicao')
--}}

@php
    $duracao = App\Services\RelatorioGerencial::duracao(...);
    $percentual = App\Services\ExportacaoRelatorio::percentual(...);
    $naoInformado = App\Services\RelatorioGerencial::NAO_INFORMADO;
    $periodo = $relatorio['periodo'];
    $permanencia = $relatorio['permanencia'];
    $funcionarios = $relatorio['funcionarios'];
    $numero = 'text-align: right; width: 22mm;';
@endphp

<div class="titulo-documento">Relatório Gerencial</div>
<div class="subtitulo-documento">{{ $descricaoPeriodo }} — emitido por {{ auth()->user()?->nome ?? 'sistema' }}</div>

<div class="secao">
    <div class="secao-titulo">1. Indicadores</div>
    <table class="campos">
        <tr>
            <td class="rotulo">{{ $periodo['retrato'] ? 'Acolhidos hoje' : 'Acolhidos no período' }}</td>
            <td class="valor">{{ $relatorio['acolhidos'] }}</td>
            <td class="rotulo">{{ $periodo['retrato'] ? 'Egressos (todos os registrados)' : 'Egressos no período' }}</td>
            <td class="valor">{{ $relatorio['egressos'] }}</td>
        </tr>
        <tr>
            <td class="rotulo">Permanência média dos egressos</td>
            <td class="valor">{{ $duracao($permanencia['egressos']['media']) }}</td>
            <td class="rotulo">Tempo médio de quem segue acolhido</td>
            <td class="valor">{{ $duracao($permanencia['atuais']['media']) }}</td>
        </tr>
        <tr>
            <td class="rotulo">{{ $funcionarios['somenteAtivos'] ? 'Funcionários ativos' : 'Funcionários (ativos e inativos)' }}</td>
            <td class="valor" colspan="3">{{ $funcionarios['total'] }}</td>
        </tr>
    </table>
    @if ($relatorio['semDataEntrada'] > 0)
        <div class="relato">{{ $relatorio['semDataEntrada'] }} acolhido(s) sem data de entrada registrada ficaram fora das contagens.</div>
    @endif
</div>

@foreach (app(App\Services\ExportacaoRelatorio::class)->distribuicoes($relatorio) as $indice => [$titulo, $coluna, $linhas, $total])
    @php $linhas = array_filter($linhas, static fn (int $quantidade, string $rotulo): bool => ! ($rotulo === $naoInformado && $quantidade === 0), ARRAY_FILTER_USE_BOTH); @endphp
    <div class="secao">
        <div class="secao-titulo">{{ $indice + 2 }}. {{ $titulo }}</div>
        @if ($linhas === [])
            <div class="relato">{!! App\Support\FormatoDocumento::lacuna('nenhum registro no período') !!}</div>
        @else
            <table class="campos">
                <tr>
                    <td class="rotulo">{{ $coluna }}</td>
                    <td class="rotulo" style="{{ $numero }}">Quantidade</td>
                    <td class="rotulo" style="{{ $numero }}">%</td>
                </tr>
                @foreach ($linhas as $rotulo => $quantidade)
                    <tr>
                        <td class="valor">{{ $rotulo }}</td>
                        <td class="valor" style="{{ $numero }}">{{ $quantidade }}</td>
                        <td class="valor" style="{{ $numero }}">{{ $percentual($quantidade, $total) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="valor"><strong>Total</strong></td>
                    <td class="valor" style="{{ $numero }}"><strong>{{ $total }}</strong></td>
                    <td class="valor" style="{{ $numero }}"><strong>{{ $total > 0 ? '100%' : '—' }}</strong></td>
                </tr>
            </table>
        @endif
    </div>
@endforeach

<div class="secao">
    <div class="secao-titulo">7. Funcionários por Função</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Função</td>
            <td class="rotulo" style="{{ $numero }}">Ativos</td>
            <td class="rotulo" style="{{ $numero }}">Inativos</td>
        </tr>
        @foreach ($funcionarios['porFuncao'] as $funcao => $contagem)
            <tr>
                <td class="valor">{{ $funcao }}</td>
                <td class="valor" style="{{ $numero }}">{{ $contagem['ativos'] }}</td>
                <td class="valor" style="{{ $numero }}">{{ $contagem['inativos'] }}</td>
            </tr>
        @endforeach
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">Como os números são calculados</div>
    <div class="relato">
        Sem período informado, os números retratam a situação do dia da emissão. Com período, contam-se os acolhidos
        que estiveram na instituição em algum momento dele, e os egressos cuja saída ocorreu dentro dele. A idade é
        a do fim do período, ou a da data de saída para quem saiu antes. A permanência média dos egressos vai da
        entrada à saída; o tempo de quem segue acolhido vai da entrada ao fim do período.
    </div>
</div>

@include('documentos.aviso-sigilo')
