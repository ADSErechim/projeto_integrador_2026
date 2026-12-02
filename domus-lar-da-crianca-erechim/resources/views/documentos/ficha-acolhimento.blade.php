{{-- Ficha de Acolhimento — template para geração em PDF (mPDF).

     Esta view é isolada do frontend: não herda layout de tela, não usa
     Bootstrap e não compartilha CSS com as views de navegação. O estilo vem de
     documentos/estilo.blade.php, gravado separadamente pelo GeradorDocumento.

     Recebe:
       $ficha       App\Models\FichaAcolhimento (com acolhido e assistenteSocial)
       $instituicao array vindo de config('documentos.instituicao')
--}}

@php
    // Formatadores compartilhados pelos quatro documentos. Devolvem HTML já
    // escapado e marcam o campo nulo como lacuna explícita, nunca como espaço
    // em branco — ver App\Support\FormatoDocumento.
    $texto = App\Support\FormatoDocumento::texto(...);
    $paragrafo = App\Support\FormatoDocumento::paragrafo(...);
    $data = App\Support\FormatoDocumento::data(...);
    $simNao = App\Support\FormatoDocumento::simNao(...);
    $idade = App\Support\FormatoDocumento::idade(...);
    $enum = App\Support\FormatoDocumento::enum(...);
    $sexo = App\Support\FormatoDocumento::sexo(...);
    $medida = App\Support\FormatoDocumento::medida(...);

    $acolhido = $ficha->acolhido;
@endphp

<div class="titulo-documento">Ficha de Acolhimento Institucional</div>
<div class="subtitulo-documento">
    Registro de entrada no serviço de acolhimento — Lei nº 8.069/1990 (ECA)
</div>

<div class="secao">
    <div class="secao-titulo">1. Identificação do Acolhido</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Nome completo</td>
            <td class="valor" colspan="3">{!! $texto($acolhido->nome) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Data de nascimento</td>
            <td class="valor">{!! $data($ficha->dataNascimento) !!}</td>
            {{-- Calculada da data de nascimento até o acolhimento, e não lida
                 da coluna "idade": ela guarda anos inteiros, o que faria um
                 bebê constar como "0 anos" num documento que vai à Vara. --}}
            <td class="rotulo">Idade na entrada</td>
            <td class="valor">{!! $idade($ficha->dataNascimento, $ficha->dataAcolhimento) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">CPF</td>
            <td class="valor">{!! $texto(App\Support\Cpf::formatar($acolhido->cpf)) !!}</td>
            <td class="rotulo">Sexo</td>
            <td class="valor">{!! $sexo($acolhido->sexo) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Cor / raça</td>
            <td class="valor">{!! $texto($ficha->cor) !!}</td>
            <td class="rotulo">Religião</td>
            <td class="valor">{!! $texto($ficha->religiao) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Escola</td>
            <td class="valor" colspan="3">{!! $texto($ficha->escola) !!}</td>
        </tr>
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">2. Dados do Acolhimento</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Data do acolhimento</td>
            <td class="valor">{!! $data($ficha->dataAcolhimento) !!}</td>
            <td class="rotulo">Horário</td>
            {{-- Coluna time: chega como texto "HH:MM:SS". --}}
            <td class="valor">{!! $texto($ficha->horarioAcolhimento ? substr((string) $ficha->horarioAcolhimento, 0, 5) : null) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Órgão de origem</td>
            {{-- Rótulo do formulário; valor fora da lista (registro antigo) sai como foi gravado. --}}
            <td class="valor">{!! $texto(App\Models\FichaAcolhimento::ORGAOS_ORIGEM[$ficha->orgaoOrigem ?? ''] ?? $ficha->orgaoOrigem) !!}</td>
            <td class="rotulo">Encaminhado por</td>
            <td class="valor">{!! $texto(collect([$ficha->encaminhadoPorNome, $ficha->encaminhadoPorCargo])->filter()->implode(' — ') ?: null) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Processo judicial</td>
            <td class="valor" colspan="3">{!! $texto($ficha->numeroProcessoJudicial) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Situação jurídica</td>
            <td class="valor texto-longo" colspan="3">{!! $paragrafo($ficha->situacaoJuridica) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Servidor responsável</td>
            <td class="valor">{!! $texto($ficha->servidorResponsavel) !!}</td>
            <td class="rotulo">Cargo</td>
            <td class="valor">{!! $texto($ficha->servidorCargo) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Responsável na entrada</td>
            <td class="valor" colspan="3">{!! $texto($ficha->responsavelEntrada) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Motivo do acolhimento</td>
            <td class="valor texto-longo" colspan="3">{!! $paragrafo($ficha->motivoAcolhimento) !!}</td>
        </tr>
    </table>
</div>

{{-- Situação jurídica e condições físicas na chegada. --}}
<div class="secao">
    <div class="secao-titulo">3. Condições na Chegada</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Peso</td>
            <td class="valor">{!! $medida($ficha->peso, 'kg', 1) !!}</td>
            <td class="rotulo">Altura</td>
            <td class="valor">{!! $medida($ficha->altura, 'm', 2) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Condições do acolhimento</td>
            <td class="valor texto-longo" colspan="3">{!! $paragrafo($ficha->condicoesAcolhimento, 'não registradas') !!}</td>
        </tr>
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">4. Sinais Particulares e Pertences</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Tatuagem</td>
            <td class="valor">{!! $simNao($ficha->tatuagem) !!}</td>
            <td class="rotulo">Piercing</td>
            <td class="valor">{!! $simNao($ficha->piercing) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Cicatriz</td>
            <td class="valor" colspan="3">{!! $simNao($ficha->cicatriz) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Vestimenta e pertences</td>
            <td class="valor texto-longo" colspan="3">{!! $paragrafo($ficha->vestimenta) !!}</td>
        </tr>
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">5. Vínculos e Contatos Externos</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Contatos com o mundo externo</td>
            <td class="valor texto-longo" colspan="3">{!! $paragrafo($ficha->contatosMundoExterno) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Endereço de referência</td>
            <td class="valor" colspan="3">{!! $texto($acolhido->endereco) !!}</td>
        </tr>
    </table>
</div>

{{-- Os dez itens saem sempre, marcados ou não: a conferência precisa mostrar
     o que faltou tanto quanto o que foi entregue. Ficha anterior à gravação
     desses dados (documentosEntregues nulo) imprime a lacuna em vez de uma
     lista de "Não" que afirmaria algo que ninguém registrou. --}}
<div class="secao">
    <div class="secao-titulo">6. Documentação e Contas Entregues</div>
    @if (empty($ficha->documentosEntregues))
        <div class="relato">{!! App\Support\FormatoDocumento::lacuna('não registrada') !!}</div>
    @else
        <table class="campos">
            <tr>
                <td class="rotulo">Documento</td>
                <td class="rotulo">Entregue</td>
                <td class="rotulo" colspan="2">Número / observação</td>
            </tr>
            @foreach (App\Models\FichaAcolhimento::DOCUMENTOS_ENTREGUES as $chave => $rotulo)
                @php $item = $ficha->documentosEntregues[$chave] ?? null; @endphp
                <tr>
                    <td class="valor">{{ $rotulo }}</td>
                    <td class="valor">{!! $simNao($item['entregue'] ?? null) !!}</td>
                    <td class="valor" colspan="2">{!! $texto($item['observacao'] ?? null, '—') !!}</td>
                </tr>
            @endforeach
        </table>
    @endif
</div>

@if ($responsaveis->isNotEmpty())
    <div class="secao">
        <div class="secao-titulo">7. Responsáveis e Familiares</div>
        <table class="campos">
            <tr>
                <td class="rotulo">Nome</td>
                <td class="rotulo">Parentesco</td>
                <td class="rotulo">Vínculo</td>
                <td class="rotulo">Telefone</td>
            </tr>
            @foreach ($responsaveis as $responsavel)
                <tr>
                    <td class="valor">{!! $texto($responsavel->nomeCompleto) !!}</td>
                    <td class="valor">{!! $texto($responsavel->grauParentesco) !!}</td>
                    <td class="valor">{!! $enum($responsavel->tipo_responsavel) !!}</td>
                    <td class="valor">{!! $texto($responsavel->telefone) !!}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif

@include('documentos.assinaturas', ['assinantes' => [
    [
        'nome' => $ficha->assistenteSocial->nome ?? $ficha->servidorResponsavel,
        // A coordenação também registra fichas, então o cargo segue quem
        // de fato fez o registro.
        'cargo' => ($ficha->assistenteSocial?->rotuloTipoUsuario() ?? 'Servidor') . ' responsável pelo acolhimento',
    ],
    [
        'nome' => 'Coordenação',
        'cargo' => $instituicao['razao_social'],
    ],
]])

@include('documentos.aviso-sigilo')
