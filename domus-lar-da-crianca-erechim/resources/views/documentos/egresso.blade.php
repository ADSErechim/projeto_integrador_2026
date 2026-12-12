{{-- Documento de Egresso — template para geração em PDF (mPDF).

     Espelha o formulário de resources/views/egresso.blade.php: identificação,
     dados da saída, conferência dos documentos entregues e os
     responsáveis pelo ato. O egresso e sua ficha documental são gravados numa
     única transação pelo EgressoController e por isso saem num documento só.

     Esta view é isolada do frontend: não herda layout de tela, não usa
     Bootstrap e não compartilha CSS com as views de navegação. O estilo vem de
     documentos/estilo.blade.php, gravado separadamente pelo GeradorDocumento.

     Recebe:
       $egresso     App\Models\Egresso (com acolhido.fichaAcolhimento e
                    fichaDocumentos.coordenador)
       $instituicao array vindo de config('documentos.instituicao')
--}}

@php
    // Formatadores compartilhados pelos quatro documentos. Devolvem HTML já
    // escapado e marcam o campo nulo como lacuna explícita, nunca como espaço
    // em branco — ver App\Support\FormatoDocumento.
    $texto = App\Support\FormatoDocumento::texto(...);
    $paragrafo = App\Support\FormatoDocumento::paragrafo(...);
    $data = App\Support\FormatoDocumento::data(...);
    $quantidade = App\Support\FormatoDocumento::quantidade(...);
    $enum = App\Support\FormatoDocumento::enum(...);

    $acolhido = $egresso->acolhido;
    $ficha = $egresso->fichaDocumentos;
    $responsaveis = $ficha?->dadosResponsaveis() ?? ['preenchimento' => null, 'egresso' => null, 'telefone' => null];

    // O checklist é impresso em duas colunas; agrupar de dois em dois mantém a
    // tabela plana, sem aninhamento — o mPDF distribui larguras de tabelas
    // aninhadas de forma imprevisível.
    $documentos = collect($ficha?->documentosEntregues() ?? [])->chunk(2);
@endphp

<div class="titulo-documento">Documento de Egresso</div>
<div class="subtitulo-documento">
    Registro de desligamento do serviço de acolhimento — Lei nº 8.069/1990 (ECA)
</div>

<div class="secao">
    <div class="secao-titulo">1. Identificação do Acolhido</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Nome completo</td>
            <td class="valor" colspan="3">{!! $texto($acolhido?->nome) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">CPF</td>
            <td class="valor">{!! $texto(App\Support\Cpf::formatar($acolhido?->cpf)) !!}</td>
            <td class="rotulo">Data de nascimento</td>
            <td class="valor">{!! $data($acolhido?->fichaAcolhimento?->dataNascimento) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Data de entrada</td>
            <td class="valor">{!! $data($acolhido?->dataEntrada) !!}</td>
            <td class="rotulo">Situação cadastral</td>
            <td class="valor">{!! $enum($acolhido?->status) !!}</td>
        </tr>
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">2. Dados do Desligamento</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Data do egresso</td>
            <td class="valor">{!! $data($egresso->dataEgresso) !!}</td>
            <td class="rotulo">Tempo de permanência</td>
            <td class="valor">{!! $quantidade($egresso->tempoPermanenciaDias, 'dia', 'dias') !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Ofício judicial</td>
            <td class="valor" colspan="3">{!! $texto($egresso->numeroOficialJudicial, 'não informado') !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Motivo da saída</td>
            <td class="valor texto-longo" colspan="3">{!! $texto($egresso->motivoSaida) !!}</td>
        </tr>
    </table>
</div>

{{-- Fluida: a quantidade de documentos conferidos varia e esta é a seção que
     pode legitimamente atravessar a virada de página. --}}
<div class="secao-fluida">
    <div class="secao-titulo">3. Documentos Entregues ao Egresso</div>
    @if ($documentos->isEmpty())
        <table class="campos">
            <tr>
                <td class="valor">{!! App\Support\FormatoDocumento::lacuna('nenhum documento registrado nesta ficha') !!}</td>
            </tr>
        </table>
    @else
        <table class="lista-documentos">
            @foreach ($documentos as $par)
                <tr>
                    @foreach ($par as $documento)
                        <td class="marca @unless ($documento['entregue']) ausente @endunless">{{ $documento['entregue'] ? '✓' : '—' }}</td>
                        <td @class(['nao-entregue' => ! $documento['entregue']])>
                            @if (str_starts_with($documento['rotulo'], 'Outros: '))
                                {!! $paragrafo($documento['rotulo']) !!}
                            @else
                                {{ $documento['rotulo'] }}
                            @endif
                        </td>
                    @endforeach
                    {{-- Número ímpar de itens: completa a linha para que a
                         última célula não se estique pela folha inteira. --}}
                    @if ($par->count() === 1)
                        <td class="marca"></td>
                        <td></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif
</div>

<div class="secao">
    <div class="secao-titulo">4. Responsáveis e Guarda Documental</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Responsável pelo preenchimento</td>
            <td class="valor" colspan="3">{!! $texto($responsaveis['preenchimento']) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Responsável pelo egresso</td>
            <td class="valor">{!! $texto($responsaveis['egresso']) !!}</td>
            <td class="rotulo">Telefone de contato</td>
            <td class="valor">{!! $texto($responsaveis['telefone']) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Situação dos documentos</td>
            <td class="valor">{!! $enum($ficha?->statusDocs) !!}</td>
            <td class="rotulo">Data do arquivamento</td>
            <td class="valor">{!! $data($ficha?->dataArquivamento) !!}</td>
        </tr>
        <tr>
            {{-- O prazo é calculado pelo EgressoController como vinte anos
                 após a data do documento, conforme a política de guarda. --}}
            <td class="rotulo">Guarda do prontuário até</td>
            <td class="valor" colspan="3">{!! $data($ficha?->dataLimiteDocumentos) !!}</td>
        </tr>
    </table>
</div>

@include('documentos.assinaturas', ['assinantes' => [
    [
        'nome' => $responsaveis['preenchimento'],
        'cargo' => 'Responsável pelo preenchimento',
    ],
    [
        'nome' => $responsaveis['egresso'],
        'cargo' => 'Responsável pelo egresso — recebeu os documentos',
    ],
    [
        'nome' => $ficha?->coordenador?->nome ?? 'Coordenação',
        'cargo' => $instituicao['razao_social'],
    ],
]])

@include('documentos.aviso-sigilo')
