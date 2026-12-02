{{-- Rodapé institucional, repetido em todas as páginas.

     {PAGENO} e {nbpg} são substituídos pelo mPDF por página atual e total.
     Esta sintaxe vale para rodapé em HTML; o método simples SetFooter() usa
     outra convenção — não misturar as duas.

     Recebe:
       $instituicao array de config('documentos.instituicao')
       $documento   ['rodape' => ...]
--}}
<table class="rodape">
    <tr>
        <td>
            {{ $documento['rodape'] ?? $documento['titulo'] }}<br>
            Emitido em {{ now()->format('d/m/Y \à\s H:i') }}
        </td>
        <td class="direita">
            Página {PAGENO} de {nbpg}<br>
            Documento de uso restrito
        </td>
    </tr>
</table>
