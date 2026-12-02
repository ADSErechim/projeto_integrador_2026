<?php

namespace Tests\Unit;

use App\Rules\TextoRicoTamanho;
use App\Support\TextoRico;
use PHPUnit\Framework\TestCase;

class TextoRicoTest extends TestCase
{
    public function test_permite_formatacao_de_texto_e_remove_html_perigoso(): void
    {
        $sanitizado = TextoRico::sanitizar(
            '<p>Relato <strong>importante</strong><script>alert(1)</script><img src=x onerror=alert(2)></p>'
        );

        $this->assertSame('<p>Relato <strong>importante</strong></p>', $sanitizado);
    }

    public function test_preserva_recuo_formatado_e_remove_classes_nao_permitidas(): void
    {
        $sanitizado = TextoRico::sanitizar(
            '<p class="ql-indent-2 texto-injetado">Parágrafo recuado</p>'
        );

        $this->assertSame('<p class="ql-indent-2">Parágrafo recuado</p>', $sanitizado);
    }

    public function test_preserva_lista_com_marcadores_do_formato_quill(): void
    {
        $sanitizado = TextoRico::sanitizar(
            '<ol><li data-list="bullet"><span class="ql-ui"></span>Primeiro</li><li data-list="bullet">Segundo</li></ol>'
        );

        $this->assertSame('<ul><li>Primeiro</li><li>Segundo</li></ul>', $sanitizado);
    }

    public function test_converte_texto_legado_em_paragrafos_para_edicao(): void
    {
        $this->assertSame(
            '<p>Primeira linha.</p><p>Segunda linha.</p>',
            TextoRico::paraEdicao("Primeira linha.\nSegunda linha.")
        );
    }

    public function test_tamanho_considera_texto_visivel_e_nao_tags_html(): void
    {
        $regra = new TextoRicoTamanho(maximo: 8);
        $mensagens = [];

        $regra->validate('relato', '<p><strong>Texto</strong> OK</p>', function (string $mensagem) use (&$mensagens): void {
            $mensagens[] = $mensagem;
        });

        $this->assertSame([], $mensagens);
    }

    public function test_texto_plano_nao_interpreta_menor_que_como_tag_em_dados_legados(): void
    {
        $this->assertSame('A idade é < 18 anos.', TextoRico::textoPlano('A idade é < 18 anos.'));
    }
}
