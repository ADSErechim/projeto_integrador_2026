<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Calcula a identidade do conteúdo de um documento antes de ele ser renderizado.
 *
 * O hash incide sobre os DADOS DE ENTRADA do template, nunca sobre os bytes do
 * PDF: para decidir se o arquivo em disco ainda serve é preciso responder sem
 * gerar nada. Hashear a saída exigiria justamente a geração que se quer evitar.
 *
 * É isso que mantém o cache correto sem acoplar módulos: quando um registro é
 * alterado, o hash diverge e a próxima exportação emite uma versão nova.
 *
 * O número de layout entra no cálculo para que uma mudança nos templates
 * invalide o acervo inteiro de uma vez; ver config('documentos.versao_layout').
 */
final class HashConteudo
{
    /**
     * Devolve o SHA-256 em hexadecimal dos dados que alimentam o documento.
     *
     * @param  array<string, mixed>  $dados  O bloco dados de um DocumentoParaEmissao.
     */
    public static function calcular(array $dados, int $versaoLayout): string
    {
        $normalizado = self::normalizar($dados);

        return hash('sha256', $versaoLayout . '|' . json_encode(
            $normalizado,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR,
        ));
    }

    /**
     * Reduz modelos e coleções a arrays com ordem de chaves estável.
     *
     * A ordenação é o ponto crítico: toArray() do Eloquent reflete a ordem em
     * que atributos e relações foram carregados, que varia conforme a consulta.
     * Sem ordenar, o mesmo registro produziria hashes diferentes e o cache
     * nunca acertaria.
     */
    private static function normalizar(mixed $valor): mixed
    {
        if ($valor instanceof Model || $valor instanceof SupportCollection) {
            return self::normalizar($valor->toArray());
        }

        if (! is_array($valor)) {
            return $valor;
        }

        $normalizado = array_map(static fn (mixed $item): mixed => self::normalizar($item), $valor);

        // Listas mantêm a ordem (ela é significativa); mapas são ordenados.
        if (! array_is_list($normalizado)) {
            ksort($normalizado);
        }

        return $normalizado;
    }
}
