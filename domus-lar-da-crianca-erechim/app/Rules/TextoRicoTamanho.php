<?php

namespace App\Rules;

use App\Support\TextoRico;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Limite de tamanho de um campo de texto rico, contado sobre o texto
 * visível, e não sobre o HTML gravado: as marcações de formatação não podem
 * consumir o limite nem completar o mínimo.
 *
 * Uso: new TextoRicoTamanho(minimo: 20) ou new TextoRicoTamanho(maximo: 2000).
 * O navegador aplica os mesmos limites por data-min-texto e data-max-texto.
 */
final class TextoRicoTamanho implements ValidationRule
{
    public function __construct(
        private readonly int $minimo = 0,
        private readonly ?int $maximo = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $tamanho = mb_strlen(TextoRico::textoPlano($value));

        if ($tamanho < $this->minimo) {
            $fail("O texto deve conter pelo menos {$this->minimo} caracteres.");
        }

        if ($this->maximo !== null && $tamanho > $this->maximo) {
            $fail("O texto deve conter no máximo {$this->maximo} caracteres.");
        }
    }
}
