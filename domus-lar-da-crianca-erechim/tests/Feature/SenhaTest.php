<?php

namespace Tests\Feature;

use App\Http\Middleware\GarantirPapelUsuario;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Senha provisória, troca obrigatória e voluntária, e redefinição pela
 * coordenação (o sistema não envia e-mail).
 */
class SenhaTest extends TestCase
{
    private const PROVISORIA = 'provisoria-123';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf')->unique();
            $table->string('telefone', 20)->nullable();
            $table->string('senha');
            $table->boolean('senhaProvisoria')->default(false);
            $table->string('tipo_usuario');
            $table->string('status')->nullable();
            $table->date('dataCadastro')->nullable();
            $table->date('dataAtualizado')->nullable();
        });
        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf')->nullable();
        });
    }

    public function test_colaborador_cadastrado_pela_coordenacao_nasce_com_senha_provisoria(): void
    {
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR, '17478442412'))
            ->post(route('cadastro-funcao.store'), [
                'nome' => 'Camila',
                'sobrenome' => 'Bordignon',
                'cpf' => '110.405.012-90',
                'telefone' => '(54) 99999-0000',
                'funcao' => 'PSICOLOGO',
                'senha_provisoria' => self::PROVISORIA,
            ])
            ->assertRedirect(route('cadastro-funcao'));

        $this->assertTrue(User::query()->where('cpf', '11040501290')->sole()->precisaTrocarSenha());
    }

    public function test_login_com_senha_provisoria_vai_direto_para_a_troca(): void
    {
        $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769', provisoria: true);

        $this->post(route('login.store'), ['cpf' => '652.175.617-69', 'password' => self::PROVISORIA])
            ->assertRedirect(route('mudar-senha'));
    }

    public function test_senha_provisoria_prende_o_usuario_na_troca(): void
    {
        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769', provisoria: true);

        $this->actingAs($usuario)->get(route('buscar-documento'))->assertRedirect(route('mudar-senha'));
        $this->actingAs($usuario)->get(route('acolhimento'))->assertRedirect(route('mudar-senha'));
        $this->actingAs($usuario)->get(route('mudar-senha'))
            ->assertOk()
            ->assertSee('Crie sua senha')
            ->assertDontSee('Senha Atual');
        // Consulta feita por script recebe erro, e não uma página HTML.
        $this->actingAs($usuario)->getJson(route('acolhidos.localizar', ['cpf' => '529.982.247-25']))->assertForbidden();
        // Sair continua possível.
        $this->actingAs($usuario)->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_troca_obrigatoria_grava_a_nova_senha_e_libera_o_sistema(): void
    {
        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769', provisoria: true);

        $this->actingAs($usuario)
            ->put(route('mudar-senha.store'), ['nova_senha' => 'minha-senha-nova', 'nova_senha_confirmation' => 'minha-senha-nova'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Senha alterada com sucesso.');

        $usuario->refresh();
        $this->assertFalse($usuario->precisaTrocarSenha());
        $this->assertTrue(Hash::check('minha-senha-nova', $usuario->senha));
        $this->actingAs($usuario)->get(route('buscar-documento'))->assertOk();
    }

    public function test_nova_senha_nao_pode_repetir_a_provisoria(): void
    {
        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769', provisoria: true);

        $this->actingAs($usuario)
            ->put(route('mudar-senha.store'), ['nova_senha' => self::PROVISORIA, 'nova_senha_confirmation' => self::PROVISORIA])
            ->assertSessionHasErrors(['nova_senha' => 'A nova senha precisa ser diferente da atual.']);

        $this->assertTrue($usuario->refresh()->precisaTrocarSenha());
    }

    public function test_nova_senha_exige_confirmacao_e_tamanho_minimo(): void
    {
        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769', provisoria: true);

        $this->actingAs($usuario)
            ->put(route('mudar-senha.store'), ['nova_senha' => 'minha-senha-nova', 'nova_senha_confirmation' => 'outra-coisa'])
            ->assertSessionHasErrors('nova_senha');
        $this->actingAs($usuario)
            ->put(route('mudar-senha.store'), ['nova_senha' => 'curta', 'nova_senha_confirmation' => 'curta'])
            ->assertSessionHasErrors('nova_senha');

        $this->assertTrue($usuario->refresh()->precisaTrocarSenha());
    }

    public function test_troca_voluntaria_exige_a_senha_atual(): void
    {
        $usuario = $this->usuario(User::PAPEL_PSICOLOGO, '34810826813');

        $this->actingAs($usuario)->get(route('mudar-senha'))->assertOk()->assertSee('Senha Atual');

        $this->actingAs($usuario)
            ->put(route('mudar-senha.store'), ['senha_atual' => 'errada-123', 'nova_senha' => 'minha-senha-nova', 'nova_senha_confirmation' => 'minha-senha-nova'])
            ->assertSessionHasErrors(['senha_atual' => 'A senha atual não confere.']);
        $this->assertTrue(Hash::check(self::PROVISORIA, $usuario->refresh()->senha));

        $this->actingAs($usuario)
            ->put(route('mudar-senha.store'), ['senha_atual' => self::PROVISORIA, 'nova_senha' => 'minha-senha-nova', 'nova_senha_confirmation' => 'minha-senha-nova'])
            ->assertRedirect(route('home'));
        $this->assertTrue(Hash::check('minha-senha-nova', $usuario->refresh()->senha));
    }

    public function test_contas_sem_senha_provisoria_usam_o_sistema_normalmente(): void
    {
        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769');

        $this->actingAs($usuario)->get(route('buscar-documento'))->assertOk();
        $this->post(route('logout'));
        $this->post(route('login.store'), ['cpf' => '65217561769', 'password' => self::PROVISORIA])
            ->assertRedirect(route('home'));
    }

    public function test_coordenacao_redefine_a_senha_de_um_colaborador(): void
    {
        $coordenador = $this->usuario(User::PAPEL_COORDENADOR, '17478442412');
        $colaborador = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769');

        $this->actingAs($coordenador)
            ->patch(route('cadastro-funcao.senha', ['colaborador' => $colaborador->id]), ['senha_provisoria' => 'entregue-em-maos'])
            ->assertRedirect(route('cadastro-funcao'))
            ->assertSessionHas('status');

        $colaborador->refresh();
        $this->assertTrue($colaborador->precisaTrocarSenha());
        $this->assertTrue(Hash::check('entregue-em-maos', $colaborador->senha));
    }

    public function test_coordenacao_nao_redefine_a_propria_senha(): void
    {
        $coordenador = $this->usuario(User::PAPEL_COORDENADOR, '17478442412');

        $this->actingAs($coordenador)
            ->patch(route('cadastro-funcao.senha', ['colaborador' => $coordenador->id]), ['senha_provisoria' => 'entregue-em-maos'])
            ->assertForbidden();

        $this->assertFalse($coordenador->refresh()->precisaTrocarSenha());
    }

    public function test_so_a_coordenacao_redefine_senhas(): void
    {
        $social = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769');
        $outro = $this->usuario(User::PAPEL_PSICOLOGO, '34810826813');
        $rota = route('cadastro-funcao.senha', ['colaborador' => $outro->id]);

        $this->actingAs($social)->patch($rota, ['senha_provisoria' => 'entregue-em-maos'])->assertForbidden();
        // Também no controller, sem a restrição da rota.
        $this->actingAs($social)->withoutMiddleware(GarantirPapelUsuario::class)
            ->patch($rota, ['senha_provisoria' => 'entregue-em-maos'])->assertForbidden();

        $this->assertTrue(Hash::check(self::PROVISORIA, $outro->refresh()->senha));
    }

    public function test_redefinicao_invalida_volta_sem_guardar_a_senha_na_sessao(): void
    {
        $coordenador = $this->usuario(User::PAPEL_COORDENADOR, '17478442412');
        $colaborador = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769');

        $this->actingAs($coordenador)
            ->from(route('cadastro-funcao'))
            ->patch(route('cadastro-funcao.senha', ['colaborador' => $colaborador->id]), [
                'colaborador' => $colaborador->id,
                'senha_provisoria' => 'curta',
            ])
            ->assertRedirect(route('cadastro-funcao'))
            ->assertSessionHasErrorsIn('redefinicao', 'senha_provisoria');

        $this->assertSame((string) $colaborador->id, (string) session()->getOldInput('colaborador'));
        $this->assertNull(session()->getOldInput('senha_provisoria'));

        // O modal reabre apontando para o mesmo colaborador, com o erro.
        $this->actingAs($coordenador)->get(route('cadastro-funcao'))
            ->assertOk()
            ->assertSee('data-reabrir', false)
            ->assertSee(route('cadastro-funcao.senha', ['colaborador' => $colaborador->id]), false);
    }

    public function test_troca_e_redefinicao_ficam_na_auditoria_sem_o_valor_da_senha(): void
    {
        $coordenador = $this->usuario(User::PAPEL_COORDENADOR, '17478442412');
        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, '65217561769');

        $this->actingAs($coordenador)
            ->patch(route('cadastro-funcao.senha', ['colaborador' => $usuario->id]), ['senha_provisoria' => 'entregue-em-maos']);
        $this->actingAs($usuario->refresh())
            ->put(route('mudar-senha.store'), ['nova_senha' => 'minha-senha-nova', 'nova_senha_confirmation' => 'minha-senha-nova']);

        $redefinida = DB::table('audit_logs')->where('event', 'senha_redefinida')->sole();
        $this->assertSame($coordenador->id, (int) $redefinida->user_id);
        $this->assertSame($usuario->id, (int) $redefinida->auditable_id);

        $alterada = DB::table('audit_logs')->where('event', 'senha_alterada')->sole();
        $this->assertSame($usuario->id, (int) $alterada->user_id);
        $this->assertSame(['troca' => 'obrigatoria'], json_decode($alterada->new_values, true));

        $trilha = DB::table('audit_logs')->get()->map(fn ($linha) => $linha->old_values.$linha->new_values)->implode(' ');
        $this->assertStringNotContainsString('entregue-em-maos', $trilha);
        $this->assertStringNotContainsString('minha-senha-nova', $trilha);
    }

    private function usuario(string $papel, string $cpf, bool $provisoria = false): User
    {
        return User::query()->create([
            'nome' => 'Usuário '.$cpf,
            'cpf' => $cpf,
            'senha' => self::PROVISORIA,
            'senhaProvisoria' => $provisoria,
            'tipo_usuario' => $papel,
            'status' => 'ATIVO',
        ]);
    }
}
