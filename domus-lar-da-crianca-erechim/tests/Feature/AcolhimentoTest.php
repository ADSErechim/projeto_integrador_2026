<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AcolhimentoTest extends TestCase
{
    /**
     * O coordenador também registra acolhimentos.
     *
     * O fluxo autoriza duas Policies na mesma requisição — Acolhido e
     * FichaAcolhimento —, e liberar só uma delas mantém a tela inacessível.
     */
    public function test_coordenacao_alcanca_o_formulario_de_acolhimento(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('acolhimento'))
            ->assertOk()
            ->assertSee('Ficha de Acolhimento');
    }

    public function test_equipe_social_segue_alcancando(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('acolhimento'))
            ->assertOk();
    }

    public function test_demais_papeis_permanecem_barrados(): void
    {
        foreach ([User::PAPEL_PSICOLOGO, User::PAPEL_MEDICO] as $papel) {
            $this->actingAs($this->usuario($papel))
                ->get(route('acolhimento'))
                ->assertForbidden();
        }
    }

    public function test_o_formulario_oferece_processo_judicial_como_opcional(): void
    {
        // A coluna já existia na tabela; faltava o campo na tela.
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('acolhimento'))
            ->assertOk()
            ->assertSee('name="acolhido_processo"', false)
            ->assertSee('(opcional)');
    }

    public function test_o_campo_de_idade_nao_e_enviado_ao_servidor(): void
    {
        // É campo de leitura, calculado na tela: sem "name" para não trafegar,
        // e do tipo texto porque abaixo de um ano a idade aparece em meses.
        $resposta = $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('acolhimento'));

        $resposta->assertOk()
            ->assertSee('id="acolhido-idade"', false)
            ->assertDontSee('name="acolhido_idade"', false);
    }

    public function test_o_formulario_coleta_os_campos_absorvidos_do_prontuario(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('acolhimento'))
            ->assertOk()
            ->assertSee('name="acolhido_situacao_juridica"', false)
            ->assertSee('rows="3"', false)
            ->assertSee('Descreva a situação jurídica em parágrafos concisos')
            ->assertSee('name="acolhido_peso"', false)
            ->assertSee('name="acolhido_altura"', false)
            ->assertSee('name="acolhido_condicoes"', false);
    }

    public function test_o_cadastro_exige_os_campos_absorvidos_e_valida_as_faixas(): void
    {
        // Mesmas faixas de val-peso e val-altura no navegador: o servidor não
        // pode aceitar o que a tela recusaria.
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('acolhimento.store'), [
                'acolhido_peso' => '400',
                'acolhido_altura' => '0.1',
            ])
            ->assertSessionHasErrors([
                'acolhido_situacao_juridica',
                'acolhido_peso',
                'acolhido_altura',
                'acolhido_condicoes',
            ]);
    }

    public function test_religiao_e_vinculo_sao_oferecidos_em_lista(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('acolhimento'))
            ->assertOk()
            ->assertSee('<select class="form-select" id="acolhido-religiao" name="acolhido_religiao" required>', false)
            ->assertSee('value="Umbanda ou Candomblé"', false)
            // O vínculo é sugestão: aceita o que não está na lista.
            ->assertSee('list="vinculos-familiares"', false);
    }

    public function test_religiao_fora_da_lista_e_recusada(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('acolhimento.store'), ['acolhido_religiao' => 'texto qualquer'])
            ->assertSessionHasErrors('acolhido_religiao');
    }

    public function test_egresso_oferece_o_motivo_de_saida_em_lista_fechada(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('egresso'))
            ->assertOk()
            ->assertSee('<select class="form-select" id="motivo-saida" name="motivo_saida" required>', false)
            ->assertSee('value="Reintegração à família de origem"', false);

        // Fora da lista não passa: é o que mantém o motivo contável.
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('egresso.store'), ['motivo_saida' => 'voltou pra casa'])
            ->assertSessionHasErrors('motivo_saida');
    }

    public function test_objetivo_da_visita_permite_paragrafos_livres(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('visita'))
            ->assertOk()
            ->assertSee('name="objetivo_visita"', false)
            ->assertSee('data-rich-text-rows="3"', false)
            ->assertSee('data-rich-text-editor', false)
            ->assertSee('avaliação familiar, condições habitacionais ou fortalecimento de vínculos');
    }

    private function usuario(string $papel): User
    {
        $usuario = new User(['nome' => 'Usuário ' . $papel, 'status' => 'ATIVO', 'tipo_usuario' => $papel]);
        $usuario->setAttribute('id', 1);

        return $usuario;
    }
}
