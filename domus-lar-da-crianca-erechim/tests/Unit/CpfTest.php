<?php

namespace Tests\Unit;

use App\Support\Cpf;
use PHPUnit\Framework\TestCase;

class CpfTest extends TestCase
{
    public function test_valid_cpf_is_accepted_with_formatting(): void
    {
        self::assertTrue(Cpf::ehValido('529.982.247-25'));
    }

    public function test_invalid_check_digit_is_rejected(): void
    {
        self::assertFalse(Cpf::ehValido('529.982.247-26'));
    }

    public function test_repeated_digits_are_rejected(): void
    {
        self::assertFalse(Cpf::ehValido('111.111.111-11'));
    }

    public function test_non_formatting_characters_are_rejected(): void
    {
        self::assertFalse(Cpf::ehValido('abc529.982.247-25'));
    }

    public function test_cpf_e_normalizado_para_digitos(): void
    {
        self::assertSame('52998224725', Cpf::normalizar('529.982.247-25'));
    }

    public function test_formata_para_exibicao(): void
    {
        // O banco guarda só dígitos; documento e tela mostram pontuado.
        self::assertSame('529.982.247-25', Cpf::formatar('52998224725'));
        // Dado legado já pontuado não ganha pontuação dobrada.
        self::assertSame('529.982.247-25', Cpf::formatar('529.982.247-25'));
    }

    public function test_formatar_preserva_valor_que_nao_e_cpf(): void
    {
        // Mascarar um valor malformado esconderia o problema no documento.
        self::assertSame('1234', Cpf::formatar('1234'));
        self::assertNull(Cpf::formatar(null));
    }
}