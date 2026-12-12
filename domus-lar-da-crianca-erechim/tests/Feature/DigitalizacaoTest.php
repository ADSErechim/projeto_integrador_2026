<?php

namespace Tests\Feature;

use App\Models\Acolhido;
use App\Models\DocumentoDigitalizado;
use App\Models\User;
use App\Models\VisitaDomiciliar;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DigitalizacaoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Disco falso: nenhum teste escreve no acervo real.
        Storage::fake('digitalizados');

        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf');
            $table->string('status')->nullable();
        });
        // Tabelas que o CatalogoDocumentos carrega junto ao resolver o
        // vínculo, ainda que estes testes não gravem nada nelas.
        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome')->nullable();
            $table->string('tipo_usuario')->nullable();
            $table->string('status')->nullable();
        });
        Schema::create('FichaAcolhimento', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataNascimento')->nullable();
            $table->date('dataAcolhimento')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('assistente_social_id')->nullable();
        });
        Schema::create('Responsavel', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nomeCompleto')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
        });
        Schema::create('VisitaDomiciliar', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('idAcolhido')->nullable();
            $table->date('dataVisita')->nullable();
            $table->string('objetivoVisita')->nullable();
            $table->unsignedInteger('assistente_social_id')->nullable();
        });
        Schema::create('DocumentoDigitalizado', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('acolhido_id');
            $table->string('tipo');
            $table->unsignedInteger('registro_id')->nullable();
            $table->string('descricao')->nullable();
            $table->date('dataDocumento')->nullable();
            $table->string('nomeOriginal');
            $table->string('caminho');
            $table->string('hashArquivo', 64);
            $table->string('mime');
            $table->unsignedInteger('bytes');
            $table->timestamp('enviadoEm')->nullable();
            $table->unsignedInteger('enviado_por')->nullable();
        });
    }

    public function test_o_formulario_nao_expoe_a_lista_de_acolhidos(): void
    {
        // O motivo da consulta por CPF: uma lista suspensa entregaria o rol de
        // crianças acolhidas a qualquer usuário que abrisse a tela — nomes
        // protegidos pelo art. 143 do ECA. Só age sobre o documento de uma
        // criança quem já tem o CPF dela em mãos.
        $this->acolhido();
        Acolhido::query()->create(['nome' => 'Outra Criança', 'cpf' => '111.444.777-35']);

        $resposta = $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('digitalizacao'));

        $resposta->assertOk()
            ->assertSee('CPF do Acolhido')
            ->assertSee('data-acolhido-lookup', false)
            ->assertDontSee('Miguel Antunes da Rosa')
            ->assertDontSee('Outra Criança')
            ->assertDontSee('529.982.247-25');
    }

    public function test_qualquer_usuario_ativo_pode_enviar(): void
    {
        $acolhido = $this->acolhido();

        $resposta = $this->actingAs($this->usuario(User::PAPEL_MEDICO))
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => 'visita',
                'arquivo' => UploadedFile::fake()->create('visita.pdf', 40, 'application/pdf'),
            ]);

        $resposta->assertRedirect(route('digitalizacao'));
        $this->assertSame(1, DocumentoDigitalizado::query()->count());

        $documento = DocumentoDigitalizado::query()->first();
        Storage::disk('digitalizados')->assertExists($documento->caminho);
    }

    public function test_o_mesmo_arquivo_enviado_duas_vezes_ocupa_espaco_uma_vez(): void
    {
        $acolhido = $this->acolhido();
        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL);

        // Dois uploads com nomes diferentes mas conteúdo idêntico: é o caso
        // real da digitalização em massa, em que o operador reprocessa o lote.
        foreach (['lote-a.pdf', 'lote-b.pdf'] as $nome) {
            $this->actingAs($usuario)->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => 'acolhimento',
                'arquivo' => UploadedFile::fake()->createWithContent($nome, 'conteudo identico'),
            ]);
        }

        $this->assertSame(2, DocumentoDigitalizado::query()->count());
        $this->assertCount(1, Storage::disk('digitalizados')->allFiles());
    }

    public function test_recusa_formato_fora_da_lista(): void
    {
        $acolhido = $this->acolhido();

        $resposta = $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => 'visita',
                'arquivo' => UploadedFile::fake()->create('planilha.xlsx', 10),
            ]);

        $resposta->assertSessionHasErrors('arquivo');
        $this->assertSame(0, DocumentoDigitalizado::query()->count());
    }

    public function test_recusa_vinculo_com_registro_de_outro_acolhido(): void
    {
        $acolhido = $this->acolhido();
        $outro = Acolhido::query()->create(['nome' => 'Outra Criança', 'cpf' => '111.444.777-35']);

        // A visita pertence ao segundo acolhido; anexá-la ao primeiro juntaria
        // o documento de uma criança ao acervo de outra.
        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $outro->id,
            'dataVisita' => '2025-03-31',
            'objetivoVisita' => 'Visita de outro acolhido',
        ]);

        $resposta = $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => 'visita',
                'registro_id' => $visita->id,
                'arquivo' => UploadedFile::fake()->create('visita.pdf', 20, 'application/pdf'),
            ]);

        $resposta->assertSessionHasErrors('registro_id');
        $this->assertSame(0, DocumentoDigitalizado::query()->count());
    }

    public function test_leitura_de_escaneado_sem_vinculo_segue_a_regra_do_tipo(): void
    {
        $documento = $this->documento(['tipo' => 'visita']);

        // Visita é documento da equipe social; médico não enxerga.
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertOk();

        $this->actingAs($this->usuario(User::PAPEL_MEDICO))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertForbidden();
    }

    public function test_leitura_de_escaneado_vinculado_segue_a_policy_do_registro(): void
    {
        $acolhido = $this->acolhido();

        // Via assinada de uma visita: o escaneado tem de ter o mesmo alcance
        // do relatório emitido, e não ficar visível para a equipe médica só
        // por ter passado pelo scanner.
        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'dataVisita' => '2025-03-31',
            'objetivoVisita' => 'Acompanhamento',
        ]);

        $documento = $this->documento([
            'acolhido_id' => $acolhido->id,
            'tipo' => 'visita',
            'registro_id' => $visita->id,
        ]);

        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertOk();

        $this->actingAs($this->usuario(User::PAPEL_MEDICO))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertForbidden();
    }

    public function test_coordenacao_enxerga_qualquer_escaneado(): void
    {
        // Histórico de saúde é da equipe médica, que hoje a instituição não
        // tem: a coordenação precisa continuar alcançando o documento.
        $documento = $this->documento(['tipo' => 'historico_saude']);

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertOk();
    }

    public function test_usuario_inativo_nao_envia_nem_le(): void
    {
        $documento = $this->documento(['tipo' => 'visita']);
        $inativo = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL, 'INATIVO');

        // O middleware 'active' barra com 403 antes mesmo de a Policy rodar.
        $this->actingAs($inativo)
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertForbidden();

        $this->actingAs($inativo)
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => '529.982.247-25',
                'tipo' => 'visita',
                'arquivo' => UploadedFile::fake()->create('visita.pdf', 20, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertSame(1, DocumentoDigitalizado::query()->count());
    }

    public static function tiposSemFormulario(): array
    {
        // Tipos que o esquema modela mas que o sistema não produz: só entram
        // no acervo por digitalização.
        return [
            'anamnese' => ['anamnese', User::PAPEL_PSICOLOGO, User::PAPEL_MEDICO],
            'historico de saude' => ['historico_saude', User::PAPEL_MEDICO, User::PAPEL_PSICOLOGO],
            'historico escolar' => ['historico_escolar', User::PAPEL_ASSISTENTE_SOCIAL, User::PAPEL_MEDICO],
            'evolucao' => ['evolucao', User::PAPEL_ASSISTENTE_SOCIAL, User::PAPEL_PSICOLOGO],
            'plano de atendimento' => ['plano_atendimento', User::PAPEL_ASSISTENTE_SOCIAL, User::PAPEL_MEDICO],
        ];
    }

    public static function tiposPessoais(): array
    {
        // Documentos civis e de saúde do acolhido, produzidos por terceiros.
        return [
            'certidao de nascimento' => ['certidao_nascimento', User::PAPEL_ASSISTENTE_SOCIAL, User::PAPEL_MEDICO],
            'identidade' => ['identidade', User::PAPEL_ASSISTENTE_SOCIAL, User::PAPEL_PSICOLOGO],
            'carteira de vacinacao' => ['carteira_vacinacao', User::PAPEL_MEDICO, User::PAPEL_ASSISTENTE_SOCIAL],
            'receita medica' => ['receita_medica', User::PAPEL_MEDICO, User::PAPEL_PSICOLOGO],
        ];
    }

    #[DataProvider('tiposPessoais')]
    public function test_leitura_dos_documentos_pessoais_segue_a_tag(
        string $tipo,
        string $papelPermitido,
        string $papelNegado,
    ): void {
        $documento = $this->documento(['tipo' => $tipo]);

        $this->actingAs($this->usuario($papelPermitido))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertOk();

        $this->actingAs($this->usuario($papelNegado))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertForbidden();

        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertOk();
    }

    #[DataProvider('tiposPessoais')]
    public function test_aceita_envio_dos_documentos_pessoais(string $tipo): void
    {
        $acolhido = $this->acolhido();

        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => $tipo,
                'arquivo' => UploadedFile::fake()->create('escaneado.pdf', 30, 'application/pdf'),
            ])
            ->assertRedirect(route('digitalizacao'));

        $this->assertSame($tipo, DocumentoDigitalizado::query()->value('tipo'));
    }

    public function test_aceita_arquivo_maior_que_o_limite_antigo(): void
    {
        // A instituição tem documentos de até 25 páginas; o teto de 5 MB
        // original recusava escaneados comuns de multifuncional.
        $acolhido = $this->acolhido();

        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => 'acolhimento',
                'arquivo' => UploadedFile::fake()->create('longo.pdf', 12000, 'application/pdf'),
            ])
            ->assertRedirect(route('digitalizacao'));

        $this->assertSame(1, DocumentoDigitalizado::query()->count());
    }

    #[DataProvider('tiposSemFormulario')]
    public function test_aceita_envio_dos_tipos_sem_formulario(string $tipo): void
    {
        $acolhido = $this->acolhido();

        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => $tipo,
                'arquivo' => UploadedFile::fake()->create('escaneado.pdf', 30, 'application/pdf'),
            ])
            ->assertRedirect(route('digitalizacao'));

        $this->assertSame($tipo, DocumentoDigitalizado::query()->value('tipo'));
    }

    #[DataProvider('tiposSemFormulario')]
    public function test_leitura_dos_tipos_sem_formulario_segue_a_regra_da_tag(
        string $tipo,
        string $papelPermitido,
        string $papelNegado,
    ): void {
        $documento = $this->documento(['tipo' => $tipo]);

        $this->actingAs($this->usuario($papelPermitido))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertOk();

        $this->actingAs($this->usuario($papelNegado))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertForbidden();

        // A coordenação enxerga qualquer tag, independentemente da regra.
        $this->actingAs($this->usuario(User::PAPEL_COORDENADOR))
            ->get(route('digitalizacao.download', ['documento' => $documento->id]))
            ->assertOk();
    }

    public function test_tipo_sem_formulario_nao_oferece_vinculo(): void
    {
        $acolhido = $this->acolhido();

        // A visita é gerada pelo sistema e existe para este acolhido.
        VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'dataVisita' => '2025-03-31',
            'objetivoVisita' => 'Visita registrada',
        ]);

        $usuario = $this->usuario(User::PAPEL_ASSISTENTE_SOCIAL);

        $this->actingAs($usuario)
            ->getJson(route('digitalizacao.registros', ['cpf' => $acolhido->cpf, 'tipo' => 'visita']))
            ->assertOk()
            ->assertJsonCount(1);

        // Já a anamnese não tem formulário, logo não há registro a vincular.
        $this->actingAs($usuario)
            ->getJson(route('digitalizacao.registros', ['cpf' => $acolhido->cpf, 'tipo' => 'anamnese']))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_recusa_vinculo_em_tipo_sem_formulario(): void
    {
        $acolhido = $this->acolhido();

        // Um identificador qualquer: aceitar o vínculo gravaria referência
        // para um registro que a aplicação nunca cria.
        $this->actingAs($this->usuario(User::PAPEL_ASSISTENTE_SOCIAL))
            ->post(route('digitalizacao.store'), [
                'acolhido_cpf' => $acolhido->cpf,
                'tipo' => 'anamnese',
                'registro_id' => 1,
                'arquivo' => UploadedFile::fake()->create('escaneado.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('registro_id');

        $this->assertSame(0, DocumentoDigitalizado::query()->count());
    }

    private function acolhido(): Acolhido
    {
        return Acolhido::query()->create([
            'nome' => 'Miguel Antunes da Rosa',
            'cpf' => '529.982.247-25',
            'status' => 'ATIVO',
        ]);
    }

    /** @param  array<string, mixed>  $atributos */
    private function documento(array $atributos = []): DocumentoDigitalizado
    {
        $acolhidoId = $atributos['acolhido_id'] ?? $this->acolhido()->id;
        $caminho = 'ab/abcdef.pdf';
        Storage::disk('digitalizados')->put($caminho, '%PDF-1.4 teste');

        return DocumentoDigitalizado::query()->create($atributos + [
            'acolhido_id' => $acolhidoId,
            'tipo' => 'visita',
            'nomeOriginal' => 'digitalizar0001.pdf',
            'caminho' => $caminho,
            'hashArquivo' => str_repeat('a', 64),
            'mime' => 'application/pdf',
            'bytes' => 14,
            'enviadoEm' => now(),
        ]);
    }

    /**
     * Usuário em memória, sem persistir.
     *
     * A suíte monta só as tabelas de que precisa e não cria "Usuario"; o
     * actingAs não exige que o modelo exista no banco. Mesmo padrão dos
     * demais testes de feature do projeto.
     */
    private function usuario(string $papel, string $status = 'ATIVO'): User
    {
        $usuario = new User([
            'nome' => 'Usuário ' . $papel,
            'status' => $status,
            'tipo_usuario' => $papel,
        ]);
        $usuario->setAttribute('id', 1);

        return $usuario;
    }
}
