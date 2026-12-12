{{-- Registro de Acompanhamento Psicológico — template para geração em PDF (mPDF).

     Espelha o formulário de resources/views/acompanhamento_psicologico.blade.php:
     o documento emitido contém o que o psicólogo registrou, sem acrescentar
     campo que o sistema não coleta.

     Isolado do frontend, como os demais documentos: o estilo vem de
     documentos/estilo.blade.php.

     Recebe:
       $acompanhamento App\Models\AcompanhamentoPsicologico (com
                       acolhido.fichaAcolhimento e psicologo)
       $instituicao    array vindo de config('documentos.instituicao')
--}}

@php
    $texto = App\Support\FormatoDocumento::texto(...);
    $data = App\Support\FormatoDocumento::data(...);
    $paragrafo = App\Support\FormatoDocumento::paragrafo(...);

    $acolhido = $acompanhamento->acolhido;
    $ficha = $acolhido?->fichaAcolhimento;
    $psicologo = $acompanhamento->psicologo;
@endphp

<div class="titulo-documento">Registro de Acompanhamento Psicológico</div>
<div class="subtitulo-documento">
    Documento sob sigilo profissional — Código de Ética Profissional do Psicólogo, art. 9º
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
    <div class="secao-titulo">2. Dados da Sessão</div>
    <table class="campos">
        <tr>
            <td class="rotulo">Data da sessão</td>
            <td class="valor">{!! $data($acompanhamento->dataSessao) !!}</td>
            <td class="rotulo">Horário</td>
            {{-- Coluna time: chega como texto "HH:MM:SS". --}}
            <td class="valor">{!! $texto($acompanhamento->horario ? substr((string) $acompanhamento->horario, 0, 5) : null) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Modalidade</td>
            <td class="valor" colspan="3">{!! $texto($acompanhamento->modalidade) !!}</td>
        </tr>
        <tr>
            <td class="rotulo">Tema / objetivo</td>
            <td class="valor texto-longo" colspan="3">{!! $paragrafo($acompanhamento->tema) !!}</td>
        </tr>
    </table>
</div>

<div class="secao">
    <div class="secao-titulo">3. Relato da Sessão</div>
    <div class="relato">{!! $paragrafo($acompanhamento->relato, 'não registrado') !!}</div>
</div>

<div class="secao">
    <div class="secao-titulo">4. Encaminhamentos e Próximos Passos</div>
    <div class="relato">{!! $paragrafo($acompanhamento->encaminhamentos, 'nenhum encaminhamento registrado') !!}</div>
</div>

@include('documentos.assinaturas', ['assinantes' => [
    [
        'nome' => $psicologo?->nome,
        // O CRP identifica o profissional que responde pelo registro.
        'cargo' => collect(['Psicólogo(a) responsável', $psicologo?->crp])->filter()->implode(' — '),
    ],
    [
        'nome' => 'Coordenação',
        'cargo' => $instituicao['razao_social'],
    ],
]])

@include('documentos.aviso-sigilo')
