{{-- Bloco de assinaturas, comum a todos os documentos institucionais.

     Recebe:
       $assinantes array<int, array{nome: string|null, cargo: string}>
                   O nome pode vir nulo quando o profissional não está
                   vinculado ao registro; a linha é impressa mesmo assim, para
                   que o documento possa ser assinado à caneta.

     A linha de assinatura é a borda superior da PRÓPRIA CÉLULA, e não de uma
     div dentro dela: verificado no mPDF 8.3.1, borda de bloco dentro de
     célula é desenhada linha a linha do texto — sai um traço curto sobre o
     nome e outro, mais largo, cortando o cargo. Células vazias entre as
     assinaturas separam as linhas, que de outro modo se emendariam.

     As larguras são calculadas aqui e aplicadas em linha: o mPDF não distribui
     tabelas sem largura declarada de forma previsível quando o número de
     células muda entre documentos.
--}}
@php
    $quantidade = max(count($assinantes), 1);
    $espaco = 8;
    $largura = round((100 - $espaco * ($quantidade - 1)) / $quantidade, 2);
@endphp

<table class="assinaturas">
    <tr>
        @foreach ($assinantes as $assinante)
            @unless ($loop->first)
                <td class="espaco-assinatura" style="width: {{ $espaco }}%"></td>
            @endunless
            <td class="linha-assinatura" style="width: {{ $largura }}%">
                {!! \App\Support\FormatoDocumento::texto($assinante['nome'], 'nome não registrado') !!}<br>
                {{ $assinante['cargo'] }}
            </td>
        @endforeach
    </tr>
</table>
