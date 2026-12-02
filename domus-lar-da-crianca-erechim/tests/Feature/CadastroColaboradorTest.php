<?php

namespace Tests\Feature;

use App\Http\Middleware\GarantirPapelUsuario;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CadastroColaboradorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf')->unique();
            $table->string('telefone', 20);
            $table->string('senha');
            $table->boolean('senhaProvisoria')->default(false);
            $table->string('tipo_usuario');
            $table->string('status')->nullable();
            $table->date('dataCadastro')->nullable();
            $table->date('dataAtualizado')->nullable();
        });
    }

    public function test_phone_is_stored_as_digits_without_losing_leading_zeroes(): void
    {
        $coordenador = $this->colaborador('Marlene Vidor', User::PAPEL_COORDENADOR);

        $response = $this->actingAs($coordenador)->withoutMiddleware()->post(route('cadastro-funcao.store'), [
            'nome' => 'Anael',
            'sobrenome' => 'Pazzetti',
            'cpf' => '529.982.247-25',
            'telefone' => '0 (54) 98119-3443',
            'funcao' => 'ASSISTENTE_SOCIAL',
            'senha_provisoria' => 'senha-segura-123',
        ]);

        $response->assertRedirect(route('cadastro-funcao'));
        $this->assertDatabaseHas('Usuario', [
            'cpf' => '52998224725',
            'telefone' => '054981193443',
        ]);
    }

    public function test_a_tela_lista_a_equipe_cadastrada(): void
    {
        $coordenador = $this->colaborador('Marlene Vidor', User::PAPEL_COORDENADOR);
        $this->colaborador('Tatiane Ourique', User::PAPEL_ASSISTENTE_SOCIAL);
        $this->colaborador('Eduardo Lazzarotto', User::PAPEL_PSICOLOGO, 'INATIVO');

        $this->actingAs($coordenador)
            ->get(route('cadastro-funcao'))
            ->assertOk()
            ->assertSee('Equipe Cadastrada')
            ->assertSee('Tatiane Ourique')
            // O inativo continua na lista: é por ela que se reativa a conta.
            ->assertSee('Eduardo Lazzarotto')
            ->assertSee('Reativar')
            ->assertSee('Desativar')
            // A própria conta não oferece botão.
            ->assertSee('você');
    }

    public function test_mudanca_de_acesso_exige_confirmacao(): void
    {
        $coordenador = $this->colaborador('Marlene Vidor', User::PAPEL_COORDENADOR);
        $this->colaborador('Tatiane Ourique', User::PAPEL_ASSISTENTE_SOCIAL);

        $resposta = $this->actingAs($coordenador)->get(route('cadastro-funcao'));

        $resposta->assertOk()
            ->assertSee('modalConfirmarStatus', false)
            ->assertSee('data-confirmar="desativar"', false)
            // O botão segue sendo submit: sem JavaScript o formulário envia
            // direto, e a ação não fica refém da confirmação.
            ->assertSee('type="submit"', false);
    }

    public function test_coordenacao_desativa_e_reativa_colaborador(): void
    {
        $coordenador = $this->colaborador('Marlene Vidor', User::PAPEL_COORDENADOR);
        $colaborador = $this->colaborador('Tatiane Ourique', User::PAPEL_ASSISTENTE_SOCIAL);

        $this->actingAs($coordenador)
            ->patch(route('cadastro-funcao.status', ['colaborador' => $colaborador->id]))
            ->assertRedirect(route('cadastro-funcao'));

        $this->assertFalse($colaborador->fresh()->estaAtivo());

        $this->actingAs($coordenador)
            ->patch(route('cadastro-funcao.status', ['colaborador' => $colaborador->id]))
            ->assertRedirect(route('cadastro-funcao'));

        $this->assertTrue($colaborador->fresh()->estaAtivo());
    }

    public function test_desativacao_corta_o_acesso_do_colaborador(): void
    {
        $coordenador = $this->colaborador('Marlene Vidor', User::PAPEL_COORDENADOR);
        $colaborador = $this->colaborador('Tatiane Ourique', User::PAPEL_ASSISTENTE_SOCIAL);

        // Antes da desativação, o middleware de usuário ativo deixa passar.
        $this->actingAs($colaborador)->get(route('buscar-documento'))->assertOk();

        $this->actingAs($coordenador)
            ->patch(route('cadastro-funcao.status', ['colaborador' => $colaborador->id]));

        // Depois: barrado já na requisição seguinte.
        $this->actingAs($colaborador->fresh())->get(route('buscar-documento'))->assertForbidden();
    }

    public function test_coordenacao_nao_desativa_a_propria_conta(): void
    {
        // Sem esta regra, a coordenação se trancaria para fora do sistema — e
        // como só ela alcança esta tela, ninguém poderia reverter.
        $coordenador = $this->colaborador('Marlene Vidor', User::PAPEL_COORDENADOR);

        $this->actingAs($coordenador)
            ->patch(route('cadastro-funcao.status', ['colaborador' => $coordenador->id]))
            ->assertForbidden();

        $this->assertTrue($coordenador->fresh()->estaAtivo());
    }

    public function test_quem_nao_e_coordenacao_nao_alcanca_a_tela(): void
    {
        $social = $this->colaborador('Tatiane Ourique', User::PAPEL_ASSISTENTE_SOCIAL);
        $outro = $this->colaborador('Douglas Alves', User::PAPEL_ASSISTENTE_SOCIAL);

        $this->actingAs($social)->get(route('cadastro-funcao'))->assertForbidden();

        $this->actingAs($social)
            ->patch(route('cadastro-funcao.status', ['colaborador' => $outro->id]))
            ->assertForbidden();

        $this->assertTrue($outro->fresh()->estaAtivo());
    }

    public function test_cadastro_e_barrado_no_controller_mesmo_sem_a_restricao_da_rota(): void
    {
        // A rota não é a única barreira: sem o middleware de papel, a Policy
        // ainda impede que alguém fora da coordenação cadastre colaboradores.
        $social = $this->colaborador('Tatiane Ourique', User::PAPEL_ASSISTENTE_SOCIAL);

        $this->actingAs($social)
            ->withoutMiddleware(GarantirPapelUsuario::class)
            ->post(route('cadastro-funcao.store'), [
                'nome' => 'Conta',
                'sobrenome' => 'Indevida',
                'cpf' => '529.982.247-25',
                'telefone' => '(54) 98119-3443',
                'funcao' => 'PSICOLOGO',
                'senha_provisoria' => 'senha-segura-123',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('Usuario', ['cpf' => '52998224725']);
    }

    public function test_nao_existe_rota_de_exclusao_de_colaborador(): void
    {
        // Exclusão é deliberadamente ausente: o usuário responde pela autoria
        // de fichas, visitas, egressos e dos acervos de documentos, num
        // sistema com guarda de vinte anos.
        $coordenador = $this->colaborador('Marlene Vidor', User::PAPEL_COORDENADOR);
        $colaborador = $this->colaborador('Tatiane Ourique', User::PAPEL_ASSISTENTE_SOCIAL);

        $this->actingAs($coordenador)
            ->delete("/cadastro-funcao/{$colaborador->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('Usuario', ['id' => $colaborador->id]);
    }

    private function colaborador(string $nome, string $papel, string $status = 'ATIVO'): User
    {
        return User::query()->create([
            'nome' => $nome,
            'cpf' => (string) random_int(10000000000, 99999999999),
            'telefone' => '54999999999',
            'senha' => 'senha-segura-123',
            'tipo_usuario' => $papel,
            'status' => $status,
        ]);
    }
}
