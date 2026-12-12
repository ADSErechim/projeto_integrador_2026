<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use RuntimeException;

/**
 * Tratamento do HTML produzido pelo editor de texto rico (Quill).
 *
 * O HTML vem do navegador e é exibido como HTML nas telas e nos PDFs, então
 * tudo passa por sanitizar() antes de gravar: só sobrevivem as marcações de
 * TAGS_PERMITIDAS, sem atributos (exceto o recuo do Quill), e o conteúdo de
 * TAGS_PERIGOSAS é descartado por inteiro. Tags desconhecidas somem, mas o
 * texto dentro delas fica.
 */
final class TextoRico
{
    private const TAGS_PERMITIDAS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ol', 'ul', 'li',
        'h2', 'h3', 'blockquote',
    ];

    private const TAGS_PERIGOSAS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'template', 'form', 'input', 'button', 'textarea', 'select',
    ];

    /**
     * Prepara o valor gravado para abrir no editor. Texto puro, de registros
     * anteriores ao editor, vira um parágrafo por linha.
     */
    public static function paraEdicao(mixed $valor): string
    {
        if (! filled($valor)) {
            return '';
        }

        $texto = (string) $valor;

        if (self::contemMarcacao($texto)) {
            return self::sanitizar($texto);
        }

        $linhas = preg_split('/\R/u', $texto) ?: [$texto];

        return implode('', array_map(
            static fn (string $linha): string => trim($linha) === ''
                ? '<p><br></p>'
                : '<p>'.self::escapar($linha).'</p>',
            $linhas,
        ));
    }

    /**
     * Reconstrói o HTML só com as marcações permitidas. Use em todo campo de
     * texto rico antes de gravar.
     *
     * @throws RuntimeException quando o conteúdo não pode ser interpretado.
     */
    public static function sanitizar(mixed $valor): string
    {
        if (! is_string($valor) || trim($valor) === '') {
            return '';
        }

        $documento = new DOMDocument('1.0', 'UTF-8');
        $errosInternosAnteriores = libxml_use_internal_errors(true);

        try {
            $carregado = $documento->loadHTML(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="rich-text-root">'.$valor.'</div></body></html>',
                LIBXML_NONET | LIBXML_HTML_NODEFDTD,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($errosInternosAnteriores);
        }

        if (! $carregado) {
            throw new RuntimeException('Não foi possível interpretar o conteúdo formatado.');
        }

        $raiz = $documento->getElementById('rich-text-root');
        if (! $raiz instanceof DOMElement) {
            throw new RuntimeException('Não foi possível localizar o conteúdo formatado.');
        }

        return self::serializarFilhos($raiz);
    }

    /**
     * Texto visível, sem marcação, com uma quebra de linha por parágrafo ou item.
     * É o que conta para os limites de tamanho (TextoRicoTamanho).
     */
    public static function textoPlano(mixed $valor): string
    {
        if (! is_string($valor) || trim($valor) === '') {
            return '';
        }

        if (! self::contemMarcacao($valor)) {
            return $valor;
        }

        $html = self::sanitizar($valor);
        $html = preg_replace('/<\/(?:p|li|h2|h3|blockquote)>/i', "\n", $html) ?? $html;
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim($texto);
    }

    /** Distingue HTML do editor de texto puro gravado antes dele. */
    public static function contemMarcacao(string $valor): bool
    {
        return preg_match('/<\/?(?:p|br|strong|b|em|i|u|ol|ul|li|h[23]|blockquote)\b/i', $valor) === 1;
    }

    private static function serializarFilhos(DOMNode $no): string
    {
        $html = '';

        foreach ($no->childNodes as $filho) {
            $html .= self::serializarNo($filho);
        }

        return $html;
    }

    private static function serializarNo(DOMNode $no): string
    {
        if ($no instanceof DOMText) {
            return self::escapar($no->nodeValue ?? '');
        }

        if (! $no instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($no->tagName);

        if (in_array($tag, self::TAGS_PERIGOSAS, true)) {
            return '';
        }

        if (! in_array($tag, self::TAGS_PERMITIDAS, true)) {
            return self::serializarFilhos($no);
        }

        if ($tag === 'br') {
            return '<br>';
        }

        if ($tag === 'ol' || $tag === 'ul') {
            return self::serializarLista($no);
        }

        $indentacao = self::atributoIndentacao($no);

        return '<'.$tag.$indentacao.'>'.self::serializarFilhos($no).'</'.$tag.'>';
    }

    private static function serializarLista(DOMElement $lista): string
    {
        $html = '';
        $tagAtual = null;
        $itens = '';

        foreach ($lista->childNodes as $item) {
            if (! $item instanceof DOMElement || strtolower($item->tagName) !== 'li') {
                continue;
            }

            $tag = strtolower($lista->tagName) === 'ul' || $item->getAttribute('data-list') === 'bullet'
                ? 'ul'
                : 'ol';
            if ($tagAtual !== null && $tagAtual !== $tag) {
                $html .= '<'.$tagAtual.'>'.$itens.'</'.$tagAtual.'>';
                $itens = '';
            }
            $tagAtual = $tag;
            $itens .= '<li'.self::atributoIndentacao($item).'>'.self::serializarFilhos($item).'</li>';
        }

        if ($tagAtual !== null) {
            return $html.'<'.$tagAtual.'>'.$itens.'</'.$tagAtual.'>';
        }

        return $lista->tagName === 'ul' ? '<ul></ul>' : '<ol></ol>';
    }

    private static function atributoIndentacao(DOMElement $elemento): string
    {
        $classes = preg_split('/\s+/', trim($elemento->getAttribute('class'))) ?: [];

        foreach ($classes as $classe) {
            if (preg_match('/^ql-indent-[1-8]$/', $classe) === 1) {
                return ' class="'.$classe.'"';
            }
        }

        return '';
    }

    private static function escapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
