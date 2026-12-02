{{-- Cabeçalho institucional, repetido em todas as páginas de qualquer documento. --}}
<table class="cabecalho">
    <tr>
        <td class="logo">
            {{-- Caminho absoluto do sistema de arquivos. Nunca URL HTTP: o mPDF
                 tem problemas conhecidos com recursos externos e, num servidor
                 de rede fechada, a aplicação requisitando a si mesma trava. --}}
            <img src="{{ $instituicao['logo'] }}" width="52">
        </td>
        <td class="instituicao">
            <div class="nome-instituicao">{{ $instituicao['nome'] }}</div>
            <div class="linha-secundaria">{{ $instituicao['razao_social'] }}</div>
            <div class="linha-secundaria">{{ $instituicao['descricao'] }}</div>
            <div class="linha-secundaria">{{ $instituicao['endereco'] }}</div>
        </td>
        <td class="tipo-documento">
            <span class="titulo-cabecalho">{{ $documento['titulo'] }}</span>
            @if (! empty($documento['referencia']))
                <br>{{ $documento['referencia'] }}
            @endif
        </td>
    </tr>
</table>
