{{-- Relatório de Visita Domiciliar — template para geração em PDF (mPDF).

     Espelha o formulário de resources/views/visita.blade.php: o documento
     emitido deve conter exatamente o que a equipe preencheu, sem acrescentar
     campo que o sistema não coleta.

     Esta view é isolada do frontend: não herda layout de tela, não usa
     Bootstrap e não compartilha CSS com as views de navegação. O estilo vem de
     documentos/estilo.blade.php, gravado separadamente pelo GeradorDocumento.

     Recebe:
       $visita      App\Models\VisitaDomiciliar (com acolhido.fichaAcolhimento
                    e assistenteSocial)
       $instituicao array vindo de config('documentos.instituicao')
--}}

@php
    // Formatadores compartilhados pelos quatro documentos. Devolvem HTML já
    // escapado e marcam o campo nulo como lacuna explícita, nunca como espaço
    // em branco — ver App\Support\FormatoDocumento.
    $texto = App\Support\FormatoDocumento::texto(...);
    $data = App\Support\FormatoDocumento::data(...);
    $hora = App\Support\FormatoDocumento::hora(...);
    $paragrafo = App\Support\FormatoDocumento::paragrafo(...);

    $acolhido = $visita->acolhido;
    $ficha = $acolhido?->fichaAcolhimento;
@endphp

<div class="titulo-documento">Relatório de Visita Domiciliar</div>
<div class="subtitulo-documento">
    Acompanhamento familiar e avaliação de vínculos — Lei nº 8.069/1990 (ECA), art. 101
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
            <td class="valor">{!! $data($ficha?->dataNascimento) !!}</td>
        </tr>
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">2. Dados da Visita</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Data da visita</td>
            <td class="valor">{!! $data($visita->dataVisita) !!}</td>
            <td class="rotulo">Horário</td>
            <td class="valor">{!! $hora($visita->horario) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Endereço visitado</td>
            <td class="valor" colspan="3">{!! $texto($visita->endereco) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Objetivo da visita</td>
            <td class="valor texto-longo" colspan="3">{!! $paragrafo($visita->objetivoVisita) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Familiares entrevistados</td>
            <td class="valor" colspan="3">{!! $texto($visita->familiarEntrevistado) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Profissionais participantes</td>
            <td class="valor" colspan="3">{!! $texto($visita->profissionais) !!}</td>
        </tr>
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">3. Relato e Observações da Visita</div>
    {{-- O relato é o conteúdo técnico do documento e tem tamanho livre; fica
         fora da tabela de campos para ocupar a largura útil da folha. --}}
    <div class="relato">{!! $paragrafo($visita->anotacoes, 'relato não registrado') !!}</div>
</div>

@include('documentos.assinaturas', ['assinantes' => [
    [
        'nome' => $visita->assistenteSocial?->nome,
        'cargo' => 'Assistente Social responsável pela visita',
    ],
    [
        'nome' => 'Coordenação',
        'cargo' => $instituicao['razao_social'],
    ],
]])

@include('documentos.aviso-sigilo')
