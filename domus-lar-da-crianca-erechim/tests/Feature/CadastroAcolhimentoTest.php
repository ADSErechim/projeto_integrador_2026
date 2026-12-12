<?php

namespace Tests\Feature;

use App\Models\FichaAcolhimento;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Gravação da ficha de ponta a ponta: do envio do formulário às colunas.
 *
 * Existe porque a tela coletou por muito tempo campos que o controller
 * descartava sem aviso — encaminhamento, horário, responsável na entrada,
 * documentação entregue. Estes testes travam que o que se digita é o que se
 * grava.
 */
class CadastroAcolhimentoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf');
            $table->date('dataEntrada')->nullable();
            $table->string('sexo')->nullable();
            $table->string('status')->nullable();
        });
        Schema::create('FichaAcolhimento', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataAcolhimento')->nullable();
            $table->string('horarioAcolhimento')->nullable();
            $table->string('encaminhadoPorNome')->nullable();
            $table->string('encaminhadoPorCargo')->nullable();
            $table->string('servidorResponsavel')->nullable();
            $table->string('servidorCargo')->nullable();
            $table->string('responsavelEntrada')->nullable();
            $table->text('documentosEntregues')->nullable();
            $table->date('dataNascimento')->nullable();
            $table->string('escola')->nullable();
            $table->integer('idade')->nullable();
            $table->boolean('tatuagem')->nullable();
            $table->string('religiao')->nullable();
            $table->string('cor')->nullable();
            $table->boolean('piercing')->nullable();
            $table->boolean('cicatriz')->nullable();
            $table->string('vestimenta')->nullable();
            $table->text('contatosMundoExterno')->nullable();
            $table->text('motivoAcolhimento')->nullable();
            $table->string('numeroProcessoJudicial')->nullable();
            $table->string('situacaoJuridica')->nullable();
            $table->float('peso')->nullable();
            $table->float('altura')->nullable();
            $table->text('condicoesAcolhimento')->nullable();
            $table->string('orgaoOrigem')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('assistente_social_id')->nullable();
        });
        Schema::create('Responsavel', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nomeCompleto')->nullable();
            $table->string('telefone')->nullable();
            $table->string('endereco')->nullable();
            $table->string('grauParentesco')->nullable();
            $table->string('tipo_responsavel')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
    }

    public function test_grava_os_campos_que_antes_eram_descartados(): void
    {
        $this->actingAs($this->assistenteSocial())
            ->post(route('acolhimento.store'), $this->formulario())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('acolhimento'));

        $ficha = FichaAcolhimento::query()->firstOrFail();

        $this->assertSame('22:40', substr((string) $ficha->horarioAcolhimento, 0, 5));
        $this->assertSame('Rosana Pereira', $ficha->encaminhadoPorNome);
        $this->assertSame('Conselheiro(a) Tutelar', $ficha->encaminhadoPorCargo);
        $this->assertSame('Tatiane Follmann Ourique', $ficha->servidorResponsavel);
        $this->assertSame('Educador(a) Social', $ficha->servidorCargo);
        $this->assertSame('Negligência reiterada', $ficha->motivoAcolhimento);
        $this->assertSame('Avó materna', $ficha->responsavelEntrada);
        // O sexo vai para o acolhido, e não para a ficha: é dele que os
        // relatórios da coordenação contam.
        $this->assertSame('F', $ficha->acolhido->sexo);

        // Os dez itens são gravados, marcados ou não.
        $this->assertCount(count(FichaAcolhimento::DOCUMENTOS_ENTREGUES), $ficha->documentosEntregues);
        $this->assertSame(['entregue' => true, 'observacao' => 'Matrícula 123'], $ficha->documentosEntregues['certidao_nascimento']);
        $this->assertSame(['entregue' => false, 'observacao' => null], $ficha->documentosEntregues['rg']);
    }

    public function test_quem_recebeu_pode_diferir_de_quem_digitou(): void
    {
        // O nome digitado vai para servidorResponsavel; quem estava logado
        // segue identificado por assistente_social_id.
        $this->actingAs($this->assistenteSocial())
            ->post(route('acolhimento.store'), $this->formulario(['servidor_nome' => 'Outra Servidora']));

        $ficha = FichaAcolhimento::query()->firstOrFail();
        $this->assertSame('Outra Servidora', $ficha->servidorResponsavel);
        $this->assertSame(1, (int) $ficha->assistente_social_id);
    }

    public function test_documento_marcado_exige_numero_ou_observacao(): void
    {
        $dados = $this->formulario();
        $dados['documentos']['rg'] = ['entregue' => '1', 'observacao' => ''];

        $this->actingAs($this->assistenteSocial())
            ->post(route('acolhimento.store'), $dados)
            ->assertSessionHasErrors(['documentos.rg.observacao' => 'Informe o número ou a observação do documento marcado como entregue.']);

        $this->assertSame(0, FichaAcolhimento::query()->count());
    }

    public function test_as_mensagens_de_erro_saem_em_portugues_com_o_rotulo_da_tela(): void
    {
        $dados = $this->formulario();
        unset($dados['motivo_acolhimento']);

        $this->actingAs($this->assistenteSocial())
            ->post(route('acolhimento.store'), $dados)
            ->assertSessionHasErrors(['motivo_acolhimento' => 'Preencha o campo Motivo do Acolhimento.']);
    }

    public function test_o_preenchimento_volta_para_a_tela_quando_o_envio_falha(): void
    {
        // Um erro em qualquer campo não pode devolver a ficha com abas em
        // branco: a equipe teria de digitar tudo de novo.
        $dados = $this->formulario();
        unset($dados['motivo_acolhimento']);

        $this->actingAs($this->assistenteSocial())
            ->from(route('acolhimento'))
            ->post(route('acolhimento.store'), $dados)
            ->assertRedirect(route('acolhimento'));

        $this->get(route('acolhimento'))
            ->assertOk()
            ->assertSee('value="Rosana Pereira"', false)
            ->assertSee('value="2013-04-18"', false)
            ->assertSee('value="Maria da Silva"', false)
            ->assertSee('value="(54) 99999-0000"', false)
            ->assertSee('value="Matrícula 123"', false)
            ->assertSee('Mantém contato com a avó</textarea>', false)
            // Selects e checkboxes também voltam marcados.
            ->assertSee('<option value="Conselho Tutelar" selected>', false)
            ->assertSee('<option value="Parda" selected>', false)
            ->assertSee('<option value="F" selected>', false)
            ->assertSee('<option value="Católica" selected>', false)
            ->assertSee('name="documentos[certidao_nascimento][entregue]" value="1" checked', false);
    }

    /**
     * Formulário completo e válido.
     *
     * @param  array<string, mixed>  $sobrescrever
     * @return array<string, mixed>
     */
    private function formulario(array $sobrescrever = []): array
    {
        return $sobrescrever + [
            'data_acolhimento' => '2026-11-20',
            'horario_acolhimento' => '22:40',
            'encaminhado_nome' => 'Rosana Pereira',
            'encaminhado_cargo' => 'Conselheiro(a) Tutelar',
            'encaminhado_orgao' => 'Conselho Tutelar',
            'servidor_nome' => 'Tatiane Follmann Ourique',
            'servidor_cargo' => 'Educador(a) Social',
            'motivo_acolhimento' => 'Negligência reiterada',
            'acolhido_situacao_juridica' => 'Medida protetiva de acolhimento institucional',
            'acolhido_nome' => 'Criança Sintética',
            'acolhido_cpf' => '926.891.351-83',
            'acolhido_nascimento' => '2013-04-18',
            'acolhido_sexo' => 'F',
            'acolhido_cor' => 'Parda',
            'acolhido_religiao' => 'Católica',
            'acolhido_escola' => 'EMEF Exemplo',
            'acolhido_responsavel' => 'Avó materna',
            'acolhido_vestimenta' => 'Camiseta azul',
            'acolhido_tatuagem' => '0',
            'acolhido_piercing' => '0',
            'acolhido_cicatriz' => '1',
            'acolhido_contatos_externos' => 'Mantém contato com a avó',
            'acolhido_peso' => '32.5',
            'acolhido_altura' => '1.38',
            'acolhido_condicoes' => 'Bom estado geral',
            'mae_nome' => 'Maria da Silva',
            'mae_telefone' => '(54) 99999-0000',
            'mae_endereco' => 'Rua Exemplo, 100',
            'documentos' => [
                'certidao_nascimento' => ['entregue' => '1', 'observacao' => 'Matrícula 123'],
            ],
        ];
    }

    private function assistenteSocial(): User
    {
        $usuario = new User(['nome' => 'Assistente Social', 'status' => 'ATIVO', 'tipo_usuario' => User::PAPEL_ASSISTENTE_SOCIAL]);
        $usuario->setAttribute('id', 1);

        return $usuario;
    }

    public function test_sexo_fora_da_lista_e_recusado(): void
    {
        $this->actingAs($this->assistenteSocial())
            ->post(route('acolhimento.store'), $this->formulario(['acolhido_sexo' => 'X']))
            ->assertSessionHasErrors('acolhido_sexo');

        $this->assertSame(0, FichaAcolhimento::query()->count());
    }
}
