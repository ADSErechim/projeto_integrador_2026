<?php

namespace Tests\Unit;

use App\Support\FormatoDocumento;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class FormatoDocumentoTest extends TestCase
{
    public function test_escapa_o_valor_vindo_do_banco(): void
    {
        // Os templates interpolam o retorno com {!! !!}; se o escape falhar
        // aqui, qualquer campo de texto vira injeção de HTML no documento.
        $this->assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            FormatoDocumento::texto('<script>alert(1)</script>')
        );
    }

    public function test_marca_ausencia_como_lacuna_explicita(): void
    {
        $this->assertSame('<span class="vazio">não informado</span>', FormatoDocumento::texto(null));
        $this->assertSame('<span class="vazio">não informado</span>', FormatoDocumento::texto('   '));
        $this->assertSame('<span class="vazio">não informada</span>', FormatoDocumento::data(null));
    }

    public function test_preserva_o_zero_como_valor_informado(): void
    {
        // blank(0) é falso: um campo numérico zerado é dado, não ausência.
        $this->assertSame('0', FormatoDocumento::texto(0));
    }

    public function test_distingue_nao_de_nao_respondido(): void
    {
        $this->assertSame('Sim', FormatoDocumento::simNao(true));
        $this->assertSame('Não', FormatoDocumento::simNao(false));
        $this->assertSame('<span class="vazio">não informado</span>', FormatoDocumento::simNao(null));
    }

    public function test_formata_datas_e_horas_no_padrao_brasileiro(): void
    {
        $momento = Carbon::create(2026, 2, 20, 14, 30);

        $this->assertSame('20/02/2026', FormatoDocumento::data($momento));
        $this->assertSame('14:30', FormatoDocumento::hora($momento));
    }

    public function test_formata_medidas_com_virgula_decimal(): void
    {
        $this->assertSame('41,2 kg', FormatoDocumento::medida(41.2, 'kg', 1));
        $this->assertSame('1,52 m', FormatoDocumento::medida(1.52, 'm'));
        $this->assertSame('<span class="vazio">não informada</span>', FormatoDocumento::medida(null, 'kg'));
    }

    public function test_flexiona_a_quantidade(): void
    {
        $this->assertSame('1 ano', FormatoDocumento::quantidade(1, 'ano', 'anos'));
        $this->assertSame('469 dias', FormatoDocumento::quantidade(469, 'dia', 'dias'));
        $this->assertSame('0 dias', FormatoDocumento::quantidade(0, 'dia', 'dias'));
    }

    public function test_torna_legivel_o_enum_gravado_em_caixa_alta(): void
    {
        $this->assertSame('Servico Social', FormatoDocumento::enum('SERVICO_SOCIAL'));
        $this->assertSame('Em Execucao', FormatoDocumento::enum('EM_EXECUCAO'));
        $this->assertSame('<span class="vazio">não informado</span>', FormatoDocumento::enum(null));
    }

    public function test_calcula_a_idade_em_meses_abaixo_de_um_ano(): void
    {
        // A coluna "idade" guarda anos inteiros, o que faria um bebê constar
        // como "0 anos" num documento que vai à Vara.
        $referencia = Carbon::create(2026, 11, 27);

        $this->assertSame('13 anos', FormatoDocumento::idade(Carbon::create(2013, 4, 18), $referencia));
        $this->assertSame('1 ano', FormatoDocumento::idade(Carbon::create(2025, 6, 1), $referencia));
        $this->assertSame('2 meses', FormatoDocumento::idade(Carbon::create(2026, 9, 10), $referencia));
        $this->assertSame('1 mês', FormatoDocumento::idade(Carbon::create(2026, 10, 20), $referencia));
        $this->assertSame('menos de 1 mês', FormatoDocumento::idade(Carbon::create(2026, 11, 20), $referencia));
        $this->assertSame('<span class="vazio">não informada</span>', FormatoDocumento::idade(null));
    }

    public function test_a_idade_conta_ate_a_data_de_referencia_e_nao_ate_hoje(): void
    {
        // Na ficha a idade é a da entrada, não a de agora: reimprimir o
        // documento anos depois não pode envelhecer a criança.
        $nascimento = Carbon::create(2024, 1, 10);

        $this->assertSame('1 ano', FormatoDocumento::idade($nascimento, Carbon::create(2025, 3, 1)));
        $this->assertSame('5 anos', FormatoDocumento::idade($nascimento, Carbon::create(2029, 3, 1)));
    }

    public function test_expande_a_inicial_do_sexo(): void
    {
        $this->assertSame('Masculino', FormatoDocumento::sexo('M'));
        $this->assertSame('Feminino', FormatoDocumento::sexo('F'));
        // Valor fora da convenção é impresso como está, não descartado.
        $this->assertSame('Outro', FormatoDocumento::sexo('Outro'));
        $this->assertSame('<span class="vazio">não informado</span>', FormatoDocumento::sexo(null));
    }

    public function test_preserva_quebras_de_linha_no_paragrafo(): void
    {
        $this->assertSame("Primeira linha.<br />\nSegunda linha.", FormatoDocumento::paragrafo("Primeira linha.\nSegunda linha."));
    }

    public function test_imprime_a_formatacao_rica_sem_permitir_html_ativo(): void
    {
        $html = FormatoDocumento::paragrafo(
            '<p>Orientação <strong>importante</strong></p><ol><li data-list="bullet">Primeiro ponto</li></ol><script>alert(1)</script>'
        );

        $this->assertSame(
            '<div class="texto-rico"><p>Orientação <strong>importante</strong></p><ul><li>Primeiro ponto</li></ul></div>',
            $html
        );
    }

    public function test_imprime_o_recuo_de_paragrafo_salvo(): void
    {
        $this->assertSame(
            '<div class="texto-rico"><p class="ql-indent-2">Texto recuado</p></div>',
            FormatoDocumento::paragrafo('<p class="ql-indent-2">Texto recuado</p>')
        );
    }
}
