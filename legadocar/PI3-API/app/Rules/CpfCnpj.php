<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class CpfCnpj implements ValidationRule
{
    /**
     * Recebe o tipo de documento ('cpf' ou 'cnpj')
     */
    public function __construct(protected string $type) {}

    /**
     * Executa a validação.
     *
     * @param Closure(string): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Garante que o valor está em maiúsculo (caso o form request não tenha tratado)
        $value = strtoupper((string) $value);

        if ($this->type === 'CPF') {
            if (!preg_match('/^\d{11}$/', $value) || !$this->isValidCpf($value)) {
                $fail('O CPF informado é inválido.');
            }
        } elseif ($this->type === 'CNPJ') {
            if (!preg_match('/^[A-Z0-9]{12}\d{2}$/', $value) || !$this->isValidCnpj($value)) {
                $fail('O CNPJ (Alfanumérico) informado é inválido.');
            }
        } else {
            $fail('O tipo de documento esperado para validação é inválido.');
        }
    }

    private function isValidCpf(string $cpf): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $d = 0;
            for ($c = 0; $c < $t; $c++) {
                $d += (int) $cpf[$c] * (($t + 1) - $c);
            }
            $d = ((10 * $d) % 11) % 10;
            if ((int) $cpf[$c] !== $d) {
                return false;
            }
        }

        return true;
    }

    private function isValidCnpj(string $cnpj): bool
    {
        if (preg_match('/^(.)\1{13}$/', $cnpj)) {
            return false;
        }

        $calc = function ($length) use ($cnpj) {
            $weights = $length === 12
                ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
                : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

            $sum = 0;
            for ($i = 0; $i < $length; $i++) {
                // Nova regra Alfanumérica RFB: Código ASCII do caractere - 48
                $charValue = ord($cnpj[$i]) - 48;
                $sum += $charValue * $weights[$i];
            }

            $rest = $sum % 11;
            return $rest < 2 ? 0 : 11 - $rest;
        };

        return (int) $cnpj[12] === $calc(12) && (int) $cnpj[13] === $calc(13);
    }
}
