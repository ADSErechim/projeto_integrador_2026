{{-- Folha de estilo institucional dos documentos em PDF.

     Escrita para o subconjunto de CSS que o mPDF entende: layout por tabelas,
     medidas em milímetros, sem flexbox, grid ou Bootstrap. É gravada no mPDF em
     modo HEADER_CSS, separada do corpo, e vale para todos os documentos — não
     duplicar estas regras nos templates. --}}
<style>
    /* Cabeçalho e rodapé NÃO são ligados aqui por uma regra @page.
       Verificado no mPDF 8.3.1: quando o CSS é gravado em chamada separada
       (HEADER_CSS), o @page { header: html_x } não encontra os blocos
       <htmlpageheader>, que só são registrados na gravação do corpo — o
       documento sai sem cabeçalho, sem rodapé e sem numeração, em silêncio.
       Por isso o GeradorDocumento usa SetHTMLHeader()/SetHTMLFooter(), que
       funcionam com o CSS separado e mantêm cabeçalho e rodapé como views
       reaproveitáveis pelos demais documentos. */

    body {
        font-family: dejavusans;
        font-size: 9pt;
        color: #1a1a1a;
        line-height: 1.35;
    }

    /* CABEÇALHO ------------------------------------------------------------ */
    .cabecalho {
        width: 100%;
        border-bottom: 0.4mm solid #7a1f16;
        padding-bottom: 1.5mm;
    }

    .cabecalho td {
        vertical-align: middle;
    }

    .cabecalho .logo {
        width: 18mm;
    }

    .cabecalho .instituicao {
        padding-left: 4mm;
    }

    /* Seletores de classe única, e não ".cabecalho .x": verificado no mPDF
       8.3.1, o cabeçalho gravado por SetHTMLHeader() não aplica seletor
       descendente a elemento dentro de célula: nome, linhas secundárias e o
       título do documento sairiam todos no corpo padrão, e o endereço
       quebraria linha. */
    .nome-instituicao {
        font-size: 12pt;
        font-weight: bold;
        color: #7a1f16;
    }

    .linha-secundaria {
        font-size: 7.5pt;
        color: #555555;
    }

    /* Largura fixa: sem ela um título longo ("ACOMPANHAMENTO PSICOLÓGICO")
       toma espaço da coluna da instituição e quebra o endereço. Com ela, é
       o título que quebra em duas linhas. */
    .cabecalho .tipo-documento {
        width: 42mm;
        text-align: right;
        font-size: 8pt;
        color: #333333;
    }

    .titulo-cabecalho {
        font-size: 9.5pt;
        font-weight: bold;
        color: #7a1f16;
    }

    /* RODAPÉ --------------------------------------------------------------- */
    .rodape {
        width: 100%;
        border-top: 0.2mm solid #bbbbbb;
        padding-top: 1.2mm;
        font-size: 7pt;
        color: #666666;
    }

    .rodape .direita {
        text-align: right;
    }

    /* SEÇÕES --------------------------------------------------------------- */
    /* Um bloco de informação não deve ser partido na virada de página: numa
       ficha com muitos campos curtos isso separaria o rótulo do valor. */
    .secao {
        page-break-inside: avoid;
        margin-bottom: 4mm;
    }

    /* Seção que PODE ser quebrada entre páginas. Para blocos de tamanho
       imprevisível — a lista de documentos do egresso, por exemplo — manter o
       page-break-inside: avoid empurraria o bloco inteiro para a folha
       seguinte e deixaria metade da anterior em branco. */
    .secao-fluida {
        margin-bottom: 4mm;
    }

    .secao-titulo {
        background-color: #f0ece9;
        border-left: 1.2mm solid #7a1f16;
        padding: 1.4mm 2mm;
        font-size: 9pt;
        font-weight: bold;
        color: #7a1f16;
        margin-bottom: 1.5mm;
    }

    /* CAMPOS --------------------------------------------------------------- */
    .campos {
        width: 100%;
        border-collapse: collapse;
    }

    .campos td {
        border: 0.15mm solid #d5d5d5;
        padding: 1.3mm 2mm;
        vertical-align: top;
    }

    .campos td.rotulo {
        width: 32mm;
        background-color: #fafafa;
        font-size: 7.5pt;
        color: #555555;
    }

    .campos td.valor {
        font-size: 9pt;
    }

    /* Valor ausente no banco: marcado explicitamente, para que a lacuna seja
       uma informação e não pareça um erro de geração. */
    .vazio {
        color: #999999;
        font-style: italic;
    }

    .texto-longo {
        text-align: justify;
    }

    .texto-rico p {
        margin: 0 0 2mm;
    }

    .texto-rico h2 {
        font-size: 11pt;
        margin: 2mm 0 1mm;
    }

    .texto-rico h3 {
        font-size: 10pt;
        margin: 1.5mm 0 1mm;
    }

    .texto-rico ul,
    .texto-rico ol {
        margin: 1mm 0 2mm;
        padding-left: 6mm;
    }

    .texto-rico blockquote {
        border-left: 1mm solid #bbbbbb;
        margin: 2mm 0;
        padding-left: 3mm;
        color: #444444;
    }

    .texto-rico .ql-indent-1 { margin-left: 6mm; }
    .texto-rico .ql-indent-2 { margin-left: 12mm; }
    .texto-rico .ql-indent-3 { margin-left: 18mm; }
    .texto-rico .ql-indent-4 { margin-left: 24mm; }
    .texto-rico .ql-indent-5 { margin-left: 30mm; }
    .texto-rico .ql-indent-6 { margin-left: 36mm; }
    .texto-rico .ql-indent-7 { margin-left: 42mm; }
    .texto-rico .ql-indent-8 { margin-left: 48mm; }

    /* Relato extenso (visita domiciliar, motivo do acolhimento) que ocupa a
       largura da folha em vez de uma célula de tabela. */
    .relato {
        border: 0.15mm solid #d5d5d5;
        padding: 2mm 2.5mm;
        text-align: justify;
        min-height: 20mm;
    }

    /* LISTA DE DOCUMENTOS -------------------------------------------------- */
    /* Checklist do egresso. A marca é um caractere comum (✓) dentro de uma
       célula estreita, e não um símbolo de caixa de seleção: ☑/☐ dependem de
       glifos que nem toda fonte embarcada no mPDF resolve, e a falha aparece
       como retângulo vazio no documento impresso. */
    .lista-documentos {
        width: 100%;
        border-collapse: collapse;
    }

    .lista-documentos td {
        border: 0.15mm solid #d5d5d5;
        padding: 1.3mm 2mm;
        font-size: 8.5pt;
    }

    .lista-documentos td.marca {
        width: 7mm;
        text-align: center;
        font-weight: bold;
        color: #7a1f16;
    }

    .lista-documentos td.marca.ausente {
        color: #bbbbbb;
    }

    .lista-documentos tr.nao-entregue td {
        color: #888888;
    }

    /* TÍTULO DO DOCUMENTO -------------------------------------------------- */
    .titulo-documento {
        text-align: center;
        font-size: 13pt;
        font-weight: bold;
        color: #7a1f16;
        margin-bottom: 1mm;
    }

    .subtitulo-documento {
        text-align: center;
        font-size: 8pt;
        color: #666666;
        margin-bottom: 5mm;
    }

    /* ASSINATURAS ---------------------------------------------------------- */
    .assinaturas {
        width: 100%;
        margin-top: 10mm;
        page-break-inside: avoid;
    }

    /* A largura de cada coluna é definida em linha pelo partial de
       assinaturas, que a divide pela quantidade de assinantes do documento. */
    .assinaturas td {
        text-align: center;
        vertical-align: top;
        font-size: 7.5pt;
        color: #444444;
    }

    /* Ver o comentário em documentos/assinaturas.blade.php sobre por que a
       borda fica na célula. */
    .linha-assinatura {
        border-top: 0.2mm solid #333333;
        padding-top: 1mm;
    }

    .aviso-sigilo {
        margin-top: 8mm;
        border: 0.2mm solid #d0b3ae;
        background-color: #fdf6f5;
        padding: 2mm 2.5mm;
        font-size: 7pt;
        color: #7a1f16;
        text-align: justify;
        page-break-inside: avoid;
    }
</style>
