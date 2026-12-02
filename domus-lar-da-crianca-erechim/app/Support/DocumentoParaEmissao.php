<?php

namespace App\Support;

/**
 * Descreve um documento pronto para ser renderizado pelo GeradorDocumento.
 *
 * Existe para que o mapeamento "registro do banco -> template + título +
 * referência" seja decidido num lugar só (App\Services\CatalogoDocumentos) e
 * consumido igual pela emissão (EmissorDocumento) e pelo comando de teste.
 * Sem isso, cada chamador montaria o próprio array de opções e os
 * documentos acabariam com cabeçalhos divergentes.
 */
final readonly class DocumentoParaEmissao
{
    /**
     * @param  string  $view  View Blade dentro de resources/views/documentos.
     * @param  array<string, mixed>  $dados  Variáveis passadas à view.
     * @param  array<string, mixed>  $opcoes  titulo, titulo_cabecalho, referencia, rodape.
     * @param  string  $nomeArquivo  Sem extensão; quem grava decide .pdf ou .html.
     */
    public function __construct(
        public string $view,
        public array $dados,
        public array $opcoes,
        public string $nomeArquivo,
    ) {
    }
}
