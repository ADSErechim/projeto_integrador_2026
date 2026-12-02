<?php

namespace Tests\Feature;

use App\Models\Acolhido;
use App\Models\DocumentoGerado;
use App\Models\FichaAcolhimento;
use App\Models\User;
use App\Models\VisitaDomiciliar;
use App\Services\EmissorDocumento;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cobre o acervo de PDFs: autorização do download, reaproveitamento,
 * invalidação por edição e preservação do histórico.
 *
 * As tabelas do domínio usam DDL PostgreSQL; aqui a suíte cria em SQLite
 * apenas as colunas de que estes casos precisam, como já faz o
 * ConsultaDocumentosTest.
 */
class ExportacaoDocumentoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('documentos');

        // A ficha carrega quem registrou o acolhimento para a assinatura do
        // documento; sem a tabela o eager-load quebra a emissão.
        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome')->nullable();
            $table->string('tipo_usuario')->nullable();
            $table->string('status')->nullable();
        });
        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('cpf');
            $table->string('sexo')->nullable();
            $table->string('status')->nullable();
            $table->date('dataEntrada')->nullable();
            $table->string('endereco')->nullable();
        });
        Schema::create('FichaAcolhimento', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataAcolhimento')->nullable();
            $table->date('dataNascimento')->nullable();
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
            $table->string('familiarEntrevistado')->nullable();
            $table->string('endereco')->nullable();
            $table->string('objetivoVisita')->nullable();
            $table->date('dataVisita')->nullable();
            $table->string('profissionais')->nullable();
            $table->dateTime('horario')->nullable();
            $table->text('anotacoes')->nullable();
            $table->unsignedInteger('assistente_social_id')->nullable();
        });
        Schema::create('DocumentoGerado', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('tipo', 30);
            $table->unsignedInteger('registro_id');
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->string('protocolo', 30);
            $table->string('hashConteudo', 64);
            $table->string('caminho');
            $table->integer('bytes');
            $table->boolean('vigente')->default(true);
            $table->dateTime('geradoEm');
            $table->unsignedInteger('gerado_por')->nullable();
        });
    }

    public function test_assistente_social_baixa_o_pdf_de_uma_visita(): void
    {
        $this->actingAs($this->assistenteSocial());
        $visita = $this->visita();

        $resposta = $this->get(route('documentos.pdf', ['tipo' => 'visita', 'registro' => $visita->id]));

        $resposta->assertOk();
        $resposta->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'visita-domiciliar-001-miguel-antunes-da-rosa-VD-0001-2025.pdf',
            $resposta->headers->get('content-disposition'),
        );
    }

    public function test_o_arquivo_fica_em_disco_privado_sem_dado_pessoal_no_caminho(): void
    {
        $this->actingAs($this->assistenteSocial());
        $visita = $this->visita();

        $this->get(route('documentos.pdf', ['tipo' => 'visita', 'registro' => $visita->id]))->assertOk();

        $arquivo = DocumentoGerado::query()->firstOrFail();
        Storage::disk('documentos')->assertExists($arquivo->caminho);
        // Nome de criança acolhida em caminho de arquivo vazaria em backup,
        // listagem de diretório ou log de erro.
        $this->assertStringNotContainsStringIgnoringCase('miguel', $arquivo->caminho);
        $this->assertSame('1/visita/1-' . substr($arquivo->hashConteudo, 0, 12) . '.pdf', $arquivo->caminho);
    }

    public function test_segunda_exportacao_reaproveita_o_arquivo(): void
    {
        $this->actingAs($this->assistenteSocial());
        $visita = $this->visita();
        $emissor = app(EmissorDocumento::class);

        $primeira = $emissor->emitir('visita', $this->recarregar($visita));
        $segunda = $emissor->emitir('visita', $this->recarregar($visita));

        $this->assertFalse($primeira->reaproveitado);
        $this->assertTrue($segunda->reaproveitado);
        $this->assertSame($primeira->arquivo->id, $segunda->arquivo->id);
        $this->assertSame(1, DocumentoGerado::query()->count());
    }

    public function test_editar_o_registro_emite_nova_versao_e_preserva_a_anterior(): void
    {
        $this->actingAs($this->assistenteSocial());
        $visita = $this->visita();
        $emissor = app(EmissorDocumento::class);

        $antiga = $emissor->emitir('visita', $this->recarregar($visita))->arquivo;

        $visita->update(['objetivoVisita' => 'Objetivo revisado']);
        $nova = $emissor->emitir('visita', $this->recarregar($visita))->arquivo;

        $this->assertNotSame($antiga->id, $nova->id);
        $this->assertTrue($nova->vigente);
        // A versão superada permanece: é o que permite demonstrar o que foi
        // entregue à Vara numa data passada.
        $this->assertFalse($antiga->fresh()->vigente);
        $this->assertSame(2, DocumentoGerado::query()->count());
        Storage::disk('documentos')->assertExists($antiga->caminho);
    }

    public function test_mudar_a_versao_de_layout_invalida_o_acervo(): void
    {
        $this->actingAs($this->assistenteSocial());
        $visita = $this->visita();
        $emissor = app(EmissorDocumento::class);

        $emissor->emitir('visita', $this->recarregar($visita));

        config(['documentos.versao_layout' => config('documentos.versao_layout') + 1]);
        $reemitido = $emissor->emitir('visita', $this->recarregar($visita));

        $this->assertFalse($reemitido->reaproveitado);
        $this->assertSame(2, DocumentoGerado::query()->count());
    }

    public function test_medico_nao_baixa_a_ficha_de_acolhimento(): void
    {
        // A exportação usa a ability view do registro; a ficha é lida pela
        // equipe social, pela coordenação e pelo psicólogo, e o médico não
        // a exporta.
        $this->actingAs($this->profissional(User::PAPEL_MEDICO));
        $ficha = $this->ficha();

        $this->get(route('documentos.pdf', ['tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertForbidden();

        $this->assertSame(0, DocumentoGerado::query()->count());
    }

    public function test_psicologo_baixa_a_ficha_de_acolhimento(): void
    {
        // O psicólogo lê a ficha para ter o contexto da chegada.
        $this->actingAs($this->profissional(User::PAPEL_PSICOLOGO));
        $ficha = $this->ficha();

        $this->get(route('documentos.pdf', ['tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertOk();
    }

    public function test_coordenador_baixa_a_ficha_de_acolhimento(): void
    {
        $this->actingAs($this->profissional(User::PAPEL_COORDENADOR));
        $ficha = $this->ficha();

        $this->get(route('documentos.pdf', ['tipo' => 'acolhimento', 'registro' => $ficha->id]))
            ->assertOk();
    }

    public function test_prontuario_deixou_de_ser_exportavel(): void
    {
        // Vias antigas com protocolo "PR-" seguem válidas em papel, mas o tipo
        // saiu do catálogo junto com a tabela.
        $this->actingAs($this->profissional(User::PAPEL_COORDENADOR));

        $this->get(route('documentos.pdf', ['tipo' => 'prontuario', 'registro' => 1]))->assertNotFound();
    }

    public function test_tipo_sem_modelo_pdf_responde_404(): void
    {
        $this->actingAs($this->assistenteSocial());

        $this->get(route('documentos.pdf', ['tipo' => 'anamnese', 'registro' => 1]))->assertNotFound();
    }

    public function test_download_fica_registrado_na_auditoria(): void
    {
        $usuario = $this->assistenteSocial();
        $this->actingAs($usuario);
        $visita = $this->visita();

        $this->get(route('documentos.pdf', ['tipo' => 'visita', 'registro' => $visita->id]))->assertOk();

        // Num PDF carimbado "uso restrito", quem baixou o quê é a informação
        // que precisa sobreviver.
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'documento_exportado',
            'auditable_type' => VisitaDomiciliar::class,
            'auditable_id' => $visita->id,
            'user_id' => $usuario->id,
        ]);
    }

    public function test_dossie_reune_os_documentos_do_acolhido_num_zip(): void
    {
        $this->actingAs($this->assistenteSocial());
        $visita = $this->visita();

        $resposta = $this->post(route('documentos.dossie', ['acolhido' => $visita->idAcolhido]), [
            'documentos' => ['visita:' . $visita->id],
        ]);

        $resposta->assertOk();
        $this->assertStringContainsString('dossie-miguel-antunes-da-rosa', $resposta->headers->get('content-disposition'));
    }

    public function test_dossie_ignora_documento_de_outro_acolhido(): void
    {
        // Identificador trocado na requisição não pode trazer o documento de
        // outra criança para dentro do pacote.
        $this->actingAs($this->assistenteSocial());
        $visita = $this->visita();
        $outro = Acolhido::query()->create(['nome' => 'Sofia Bergamin', 'cpf' => '111.111.111-11']);

        $this->post(route('documentos.dossie', ['acolhido' => $outro->id]), [
            'documentos' => ['visita:' . $visita->id],
        ])->assertSessionHasErrors('documentos');

        $this->assertSame(0, DocumentoGerado::query()->count());
    }

    private function recarregar(VisitaDomiciliar $visita): VisitaDomiciliar
    {
        return VisitaDomiciliar::query()
            ->with(['acolhido.fichaAcolhimento', 'assistenteSocial'])
            ->findOrFail($visita->id);
    }

    private function visita(): VisitaDomiciliar
    {
        $acolhido = Acolhido::query()->create([
            'nome' => 'Miguel Antunes da Rosa',
            'cpf' => '533.937.986-85',
            'sexo' => 'M',
            'status' => 'ATIVO',
        ]);

        return VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => 'Avó materna',
            'endereco' => 'Rua Sete de Setembro, 1240',
            'objetivoVisita' => 'Avaliar condições de moradia',
            'dataVisita' => '2025-03-31',
            'profissionais' => 'Tatiane Follmann Ourique',
            'anotacoes' => 'Residência em boas condições.',
        ]);
    }

    private function ficha(): FichaAcolhimento
    {
        $acolhido = Acolhido::query()->create(['nome' => 'Ana Clara Weber', 'cpf' => '222.222.222-22']);

        return FichaAcolhimento::query()->create([
            'dataAcolhimento' => '2024-09-12',
            'dataNascimento' => '2015-06-01',
            'acolhido_id' => $acolhido->id,
        ]);
    }

    private function assistenteSocial(): User
    {
        return $this->profissional(User::PAPEL_ASSISTENTE_SOCIAL);
    }

    /**
     * Usuário em memória, sem tabela Usuario — as Policies só consultam
     * tipo_usuario e status, e a suíte roda em SQLite sem o esquema completo.
     * Mesmo padrão do ConsultaDocumentosTest.
     */
    private function profissional(string $papel): User
    {
        $usuario = new User([
            'nome' => 'Profissional ' . $papel,
            'cpf' => '11144477735',
            'status' => 'ATIVO',
            'tipo_usuario' => $papel,
        ]);
        $usuario->setAttribute('id', 1);

        return $usuario;
    }
}
