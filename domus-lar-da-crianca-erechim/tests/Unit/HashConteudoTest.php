<?php

namespace Tests\Unit;

use App\Models\Acolhido;
use App\Models\VisitaDomiciliar;
use App\Support\HashConteudo;
// A aplicação precisa estar de pé: serializar um atributo com cast de data
// passa por getDateFormat(), que consulta a gramática da conexão.
use Tests\TestCase;

/**
 * O hash é o que decide entre reaproveitar o PDF em disco e emitir outro.
 * Um falso positivo serve documento desatualizado; um falso negativo torna o
 * acervo inútil. As duas falhas são testadas aqui.
 */
class HashConteudoTest extends TestCase
{
    public function test_mesmos_dados_produzem_o_mesmo_hash(): void
    {
        $this->assertSame(
            HashConteudo::calcular($this->dados(), 1),
            HashConteudo::calcular($this->dados(), 1),
        );
    }

    public function test_ordem_de_carregamento_nao_altera_o_hash(): void
    {
        // toArray() do Eloquent reflete a ordem em que atributos e relações
        // foram carregados; se ela vazasse para o hash, o cache nunca
        // acertaria e cada consulta regeraria o documento.
        $direta = ['instituicao' => ['nome' => 'Lar'], 'visita' => $this->visita()];
        $invertida = ['visita' => $this->visita(), 'instituicao' => ['nome' => 'Lar']];

        $this->assertSame(
            HashConteudo::calcular($direta, 1),
            HashConteudo::calcular($invertida, 1),
        );
    }

    public function test_editar_o_registro_muda_o_hash(): void
    {
        // É este comportamento que desacopla o acervo do módulo de edição:
        // editar invalida o PDF sem que a edição conheça os arquivos.
        $dados = $this->dados();
        $original = HashConteudo::calcular($dados, 1);

        $dados['visita']->objetivoVisita = 'Outro objetivo';

        $this->assertNotSame($original, HashConteudo::calcular($dados, 1));
    }

    public function test_mudar_a_versao_de_layout_muda_o_hash(): void
    {
        // O hash enxerga os dados, não os templates. Sem este número, alterar
        // um Blade deixaria o acervo inteiro servindo o layout antigo.
        $this->assertNotSame(
            HashConteudo::calcular($this->dados(), 1),
            HashConteudo::calcular($this->dados(), 2),
        );
    }

    public function test_alterar_relacao_carregada_muda_o_hash(): void
    {
        // O documento imprime o nome do acolhido; mudá-lo precisa invalidar.
        $dados = $this->dados();
        $original = HashConteudo::calcular($dados, 1);

        $dados['visita']->acolhido->nome = 'Outro Nome';

        $this->assertNotSame($original, HashConteudo::calcular($dados, 1));
    }

    /** @return array<string, mixed> */
    private function dados(): array
    {
        return ['visita' => $this->visita(), 'instituicao' => ['nome' => 'Lar']];
    }

    private function visita(): VisitaDomiciliar
    {
        $acolhido = new Acolhido(['nome' => 'Miguel Antunes da Rosa', 'cpf' => '533.937.986-85']);
        $acolhido->id = 1;

        $visita = new VisitaDomiciliar([
            'objetivoVisita' => 'Avaliar condições de moradia',
            'dataVisita' => '2025-03-31',
        ]);
        $visita->id = 1;
        $visita->setRelation('acolhido', $acolhido);

        return $visita;
    }
}
