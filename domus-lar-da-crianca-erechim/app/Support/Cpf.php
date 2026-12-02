<?php

namespace App\Support;

/**
 * Normalização, validação e formatação de CPF. O banco guarda só os dígitos;
 * a pontuação existe apenas na tela e no documento impresso. O validacao.js
 * aplica as mesmas regras no navegador.
 */
final class Cpf
{
    /** Remove a pontuação permitida e rejeita qualquer caractere que não seja dígito. */
    public static function normalizar(string $valor): string
    {
        $cpfNormalizado = preg_replace('/[.\-\s]/', '', $valor);

        if ($cpfNormalizado === null || preg_match('/\D/', $cpfNormalizado)) {
            return '';
        }

        return $cpfNormalizado;
    }

    /**
     * Pontua o CPF para exibição: 00000000000 → 000.000.000-00.
     *
     * O banco guarda só os dígitos, que é o que o cadastro grava e o que o
     * login compara; documento impresso e tela de leitura precisam da forma
     * pontuada. Valor que não tenha onze dígitos volta como veio, para não
     * esconder um dado legado malformado atrás de uma máscara.
     */
    public static function formatar(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $cpf = self::normalizar($valor);

        return strlen($cpf) === 11
            ? substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2)
            : $valor;
    }

    /** Valida o tamanho, rejeita sequências repetidas e confere os dois dígitos verificadores. */
    public static function ehValido(string $valor): bool
    {
        $cpf = self::normalizar($valor);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        // O primeiro cálculo usa nove dígitos-base; o segundo inclui o verificador já validado.
        for ($tamanho = 9; $tamanho <= 10; $tamanho++) {
            $soma = 0;
            for ($indice = 0; $indice < $tamanho; $indice++) {
                $soma += (int) $cpf[$indice] * (($tamanho + 1) - $indice);
            }

            $resto = $soma % 11;
            $digito = $resto < 2 ? 0 : 11 - $resto;

            if ((int) $cpf[$tamanho] !== $digito) {
                return false;
            }
        }

        return true;
    }
}
