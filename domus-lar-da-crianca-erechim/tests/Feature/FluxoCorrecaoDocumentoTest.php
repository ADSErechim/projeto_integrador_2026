<?php

namespace Tests\Feature;

use App\Models\Acolhido;
use App\Models\ComentarioDocumento;
use App\Models\Egresso;
use App\Models\FichaAcolhimento;
use App\Models\FichaDocumentosEgresso;
use App\Models\NotificacaoSistema;
use App\Models\User;
use App\Models\VisitaDomiciliar;
use App\Services\EmissorDocumento;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Testes do fluxo completo de revisão, comentários da coordenação,
 * notificações internas e edição de documentos pelo autor.
 */
class FluxoCorrecaoDocumentoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('documentos');

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->string('email')->nullable();
            $table->string('senha')->nullable();
            $table->string('tipo_usuario')->nullable();
            $table->string('status')->nullable();
            $table->string('cress')->nullable();
            $table->string('crp')->nullable();
        });

        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome');
            $table->string('sexo')->nullable();
            $table->string('cpf');
            $table->date('dataEntrada')->nullable();
            $table->string('status')->nullable();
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

        Schema::create('FichaAcolhimento', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataAcolhimento')->nullable();
            $table->string('horarioAcolhimento')->nullable();
            $table->string('encaminhadoPorNome')->nullable();
            $table->string('encaminhadoPorCargo')->nullable();
            $table->string('servidorResponsavel')->nullable();
            $table->string('servidorCargo')->nullable();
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
            $table->string('orgaoOrigem')->nullable();
            $table->string('situacaoJuridica')->nullable();
            $table->float('peso')->nullable();
            $table->float('altura')->nullable();
            $table->text('condicoesAcolhimento')->nullable();
            $table->string('responsavelEntrada')->nullable();
            $table->text('documentosEntregues')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('assistente_social_id')->nullable();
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

        Schema::create('Egresso', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataEgresso')->nullable();
            $table->string('motivoSaida')->nullable();
            $table->string('numeroOficialJudicial')->nullable();
            $table->integer('tempoPermanenciaDias')->nullable();
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('assistente_social_id')->nullable();
        });

        Schema::create('FichaDocumentosEgresso', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataArquivamento')->nullable();
            $table->date('dataLimiteDocumentos')->nullable();
            $table->text('listaDocumentosAnexos')->nullable();
            $table->string('statusDocs')->nullable();
            $table->unsignedInteger('egresso_id')->nullable();
            $table->unsignedInteger('coordenador_id')->nullable();
        });

        Schema::create('AcompanhamentoPsicologico', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('dataSessao');
            $table->string('horario')->nullable();
            $table->string('modalidade');
            $table->string('tema')->nullable();
            $table->text('relato');
            $table->text('encaminhamentos')->nullable();
            $table->unsignedInteger('acolhido_id');
            $table->unsignedInteger('psicologo_id')->nullable();
        });

        Schema::create('DocumentoGerado', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('tipo', 30);
            $table->unsignedInteger('registro_id');
            $table->unsignedInteger('acolhido_id')->nullable();
            $table->unsignedInteger('gerado_por')->nullable();
            $table->string('protocolo', 32);
            $table->string('caminho');
            $table->string('hashConteudo', 64);
            $table->integer('bytes')->default(0);
            $table->boolean('vigente')->default(true);
            $table->timestamp('geradoEm')->nullable();
        });

        Schema::create('comentario_documento', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('documento_tipo', 60);
            $table->unsignedInteger('documento_id');
            $table->string('campo_chave', 120);
            $table->string('campo_rotulo', 180);
            $table->unsignedInteger('autor_id');
            $table->text('comentario');
            $table->string('status', 20)->default('PENDENTE');
            $table->timestamp('resolvido_em')->nullable();
            $table->unsignedInteger('resolvido_por_id')->nullable();
            $table->timestamps();
            $table->unique(['documento_tipo', 'documento_id', 'campo_chave'], 'comentario_doc_campo_unico');
        });

        Schema::create('notificacao_sistema', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('usuario_id');
            $table->unsignedInteger('remetente_id')->nullable();
            $table->string('tipo', 40);
            $table->string('titulo', 180);
            $table->text('mensagem');
            $table->string('url_destino', 500);
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();
        });
    }

    private function criarUsuario(string $papel, string $cpf): User
    {
        return User::query()->create([
            'nome' => "Usuário {$papel}",
            'cpf' => $cpf,
            'email' => strtolower($papel).rand(1, 9999).'@domus.test',
            'senha' => 'SenhaForte@123',
            'status' => 'ATIVO',
            'tipo_usuario' => $papel,
        ]);
    }

    private function criarAcolhido(string $cpf = '52998224725'): Acolhido
    {
        return Acolhido::query()->create([
            'nome' => 'Lucas Pereira',
            'sexo' => 'M',
            'cpf' => $cpf,
            'dataEntrada' => '2026-01-10',
            'status' => 'ATIVO',
        ]);
    }

    public function test_coordenador_comenta_em_campo_e_dono_recebe_notificacao_direta(): void
    {
        $coordenador = $this->criarUsuario(User::PAPEL_COORDENADOR, '11144477735');
        $assistente = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $acolhido = $this->criarAcolhido();

        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => 'Maria Pereira',
            'endereco' => 'Rua das Flores, 100',
            'objetivoVisita' => 'Acompanhamento familiar',
            'dataVisita' => '2026-05-10',
            'horario' => '2026-05-10 14:30:00',
            'profissionais' => 'Assistente Social',
            'anotacoes' => 'Relato inicial da visita domiciliar realizada com sucesso.',
            'assistente_social_id' => $assistente->id,
        ]);

        // Coordenador deixa comentário no campo 'anotacoes'
        $resposta = $this->actingAs($coordenador)->post(
            route('documentos.comentarios.store', ['tipo' => 'visita', 'registro' => $visita->id]),
            [
                'campo_chave' => 'anotacoes',
                'comentario' => '<p><strong>Detalhar</strong> as condições de moradia conforme exigência judicial.</p><script>alert(1)</script>',
            ]
        );

        $resposta->assertRedirect();

        $this->assertDatabaseHas('comentario_documento', [
            'documento_tipo' => 'visita',
            'documento_id' => $visita->id,
            'campo_chave' => 'anotacoes',
            'autor_id' => $coordenador->id,
            'status' => ComentarioDocumento::STATUS_PENDENTE,
            'comentario' => '<p><strong>Detalhar</strong> as condições de moradia conforme exigência judicial.</p>',
        ]);

        $this->actingAs($coordenador)->get(
            route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'visita', 'registro' => $visita->id])
        )->assertOk()
            ->assertSee('modal-comentario-texto', false)
            ->assertSee('data-rich-text-editor', false);

        // Existe apenas 1 comentário por campo: comentar novamente atualiza o mesmo registro
        $this->actingAs($coordenador)->post(
            route('documentos.comentarios.store', ['tipo' => 'visita', 'registro' => $visita->id]),
            [
                'campo_chave' => 'anotacoes',
                'comentario' => 'Texto atualizado da sugestão jurídica.',
            ]
        )->assertRedirect();

        $this->assertSame(1, ComentarioDocumento::query()->count());

        // Dono do documento recebeu notificação interna apontando direto para o documento
        $notificacao = NotificacaoSistema::query()
            ->where('usuario_id', $assistente->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($notificacao);
        $this->assertSame(NotificacaoSistema::TIPO_SUGESTAO_CORRECAO, $notificacao->tipo);
        $this->assertStringContainsString("/acolhidos/{$acolhido->id}/documentos/visita/{$visita->id}", $notificacao->url_destino);

        // Ao abrir a notificação, marca como lida e redireciona para a edição do documento
        $abrir = $this->actingAs($assistente)->get(route('notificacoes.abrir', $notificacao));
        $abrir->assertRedirect($notificacao->url_destino);
        $this->assertNotNull($notificacao->fresh()->lida_em);
    }

    public function test_comentar_e_aprovar_mantem_os_filtros_da_busca_de_origem(): void
    {
        // O coordenador chega pela busca filtrada; depois de comentar ou
        // aprovar, o "Voltar" ainda precisa levar à mesma lista filtrada.
        $coordenador = $this->criarUsuario(User::PAPEL_COORDENADOR, '11144477735');
        $assistente = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $acolhido = $this->criarAcolhido();
        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => 'Maria Pereira',
            'endereco' => 'Rua das Flores, 100',
            'objetivoVisita' => 'Acompanhamento familiar',
            'dataVisita' => '2026-05-10',
            'horario' => '2026-05-10 14:30:00',
            'profissionais' => 'Assistente Social',
            'anotacoes' => 'Relato inicial da visita domiciliar realizada com sucesso.',
            'assistente_social_id' => $assistente->id,
        ]);
        $busca = ['busca' => ['cpf' => $acolhido->cpf, 'tipo' => 'visita', 'data_inicio' => '2026-05-01']];
        $leitura = route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'visita', 'registro' => $visita->id] + $busca);

        // A tela de leitura repassa os filtros ao formulário de comentário.
        $this->actingAs($coordenador)->get($leitura)
            ->assertOk()
            ->assertSee(e(route('documentos.comentarios.store', ['tipo' => 'visita', 'registro' => $visita->id] + $busca)), false);

        $this->actingAs($coordenador)
            ->post(route('documentos.comentarios.store', ['tipo' => 'visita', 'registro' => $visita->id] + $busca), [
                'campo_chave' => 'anotacoes',
                'comentario' => 'Detalhar as condições de moradia.',
            ])
            ->assertRedirect($leitura.'#campo-anotacoes');

        // A notificação vai para outra pessoa: sem os filtros (e o CPF) da busca do coordenador.
        $notificacao = NotificacaoSistema::query()->where('usuario_id', $assistente->id)->sole();
        $this->assertStringNotContainsString('busca', $notificacao->url_destino);

        $comentario = ComentarioDocumento::query()->sole();
        $comentario->update(['status' => ComentarioDocumento::STATUS_CORRIGIDO]);
        $this->actingAs($coordenador)
            ->patch(route('documentos.comentarios.aprovar', ['comentario' => $comentario] + $busca))
            ->assertRedirect($leitura.'#campo-anotacoes');

        // E o "Voltar" da leitura refaz a busca com todos os filtros.
        $this->actingAs($coordenador)->get($leitura)
            ->assertSee(e(route('buscar-documento.consultar', $busca['busca'])), false);
    }

    public function test_apenas_coordenador_pode_comentar_ou_aprovar(): void
    {
        $assistente = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $psicologo = $this->criarUsuario(User::PAPEL_PSICOLOGO, '33366699900');
        $acolhido = $this->criarAcolhido();

        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => 'Maria Pereira',
            'endereco' => 'Rua A, 10',
            'objetivoVisita' => 'Acompanhamento',
            'dataVisita' => '2026-05-10',
            'horario' => '2026-05-10 14:30:00',
            'profissionais' => 'Assistente',
            'anotacoes' => 'Relato inicial da visita domiciliar realizada.',
            'assistente_social_id' => $assistente->id,
        ]);

        $this->actingAs($assistente)->post(
            route('documentos.comentarios.store', ['tipo' => 'visita', 'registro' => $visita->id]),
            ['campo_chave' => 'anotacoes', 'comentario' => 'Tentativa indevida']
        )->assertForbidden();

        $this->actingAs($psicologo)->post(
            route('documentos.comentarios.store', ['tipo' => 'visita', 'registro' => $visita->id]),
            ['campo_chave' => 'anotacoes', 'comentario' => 'Tentativa indevida']
        )->assertForbidden();
    }

    public function test_apenas_dono_do_documento_pode_editar_outro_usuario_recebe_403(): void
    {
        $dono = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $outroAssistente = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '44477711122');
        $coordenador = $this->criarUsuario(User::PAPEL_COORDENADOR, '11144477735');
        $acolhido = $this->criarAcolhido();

        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => 'Maria Pereira',
            'endereco' => 'Rua A, 10',
            'objetivoVisita' => 'Acompanhamento',
            'dataVisita' => '2026-05-10',
            'horario' => '2026-05-10 14:30:00',
            'profissionais' => 'Assistente',
            'anotacoes' => 'Relato inicial da visita domiciliar realizada.',
            'assistente_social_id' => $dono->id,
        ]);

        $this->actingAs($outroAssistente)->put(
            route('documentos.update', ['tipo' => 'visita', 'registro' => $visita->id]),
            ['anotacoes' => 'Tentativa de edição por outro usuário que não criou.']
        )->assertForbidden();

        $this->actingAs($coordenador)->put(
            route('documentos.update', ['tipo' => 'visita', 'registro' => $visita->id]),
            ['anotacoes' => 'Tentativa de edição pelo coordenador.']
        )->assertForbidden();
    }

    public function test_edicao_wysiwyg_preserva_formatacao_e_remove_html_ativo(): void
    {
        $dono = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $acolhido = $this->criarAcolhido();
        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => 'Maria Pereira',
            'endereco' => 'Rua A, 10',
            'objetivoVisita' => 'Acompanhamento',
            'dataVisita' => '2026-05-10',
            'horario' => '2026-05-10 14:30:00',
            'profissionais' => 'Assistente',
            'anotacoes' => 'Relato inicial da visita domiciliar realizada.',
            'assistente_social_id' => $dono->id,
        ]);

        $this->actingAs($dono)->put(
            route('documentos.update', ['tipo' => 'visita', 'registro' => $visita->id]),
            ['anotacoes' => '<p class="ql-indent-2"><strong>Relato importante</strong> sobre a visita domiciliar.</p><script>alert(1)</script>']
        )->assertRedirect();

        $this->assertSame(
            '<p class="ql-indent-2"><strong>Relato importante</strong> sobre a visita domiciliar.</p>',
            $visita->fresh()->anotacoes
        );
    }

    public function test_fluxo_completo_edicao_notifica_coordenador_aprova_e_invalida_pdf(): void
    {
        $coordenador = $this->criarUsuario(User::PAPEL_COORDENADOR, '11144477735');
        $assistente = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $acolhido = $this->criarAcolhido();

        $visita = VisitaDomiciliar::query()->create([
            'idAcolhido' => $acolhido->id,
            'familiarEntrevistado' => 'Maria Pereira',
            'endereco' => 'Rua A, 10',
            'objetivoVisita' => 'Acompanhamento',
            'dataVisita' => '2026-05-10',
            'horario' => '2026-05-10 14:30:00',
            'profissionais' => 'Assistente',
            'anotacoes' => 'Relato inicial da visita domiciliar realizada.',
            'assistente_social_id' => $assistente->id,
        ]);

        // 1. Emite PDF inicial antes da edição
        $emissor = app(EmissorDocumento::class);
        $pdfInicial = $emissor->emitir('visita', $visita, $assistente);

        // 2. Coordenador comenta no campo 'anotacoes'
        $this->actingAs($coordenador)->post(
            route('documentos.comentarios.store', ['tipo' => 'visita', 'registro' => $visita->id]),
            [
                'campo_chave' => 'anotacoes',
                'comentario' => 'Informar se a criança estava presente na residência.',
            ]
        )->assertRedirect();

        // 3. Dono visualiza tela de edição: campo comentado sem modal, campo não comentado com confirmação
        $tela = $this->actingAs($assistente)->get(
            route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'visita', 'registro' => $visita->id])
        );
        $tela->assertOk();
        $tela->assertSee('Você tem certeza que deseja alterar esse campo?');
        $tela->assertSee('Informar se a criança estava presente na residência.');
        $tela->assertSee('name="objetivoVisita"', false);
        $tela->assertSee('data-rich-text-editor', false);
        $tela->assertSee('class="form-control rich-text-source-fallback campo-editavel"', false);
        $tela->assertSee('A formatação aplicada será mantida no documento impresso.');
        $tela->assertSee('data-notification-dropdown', false);
        $tela->assertSee('id="menuNotificacoes"', false);

        // 4. Dono edita e salva o campo comentado
        $this->actingAs($assistente)->put(
            route('documentos.update', ['tipo' => 'visita', 'registro' => $visita->id]),
            [
                'familiarEntrevistado' => 'Maria Pereira',
                'endereco' => 'Rua A, 10',
                'objetivoVisita' => "Acompanhamento familiar.\nVerificação das condições da residência.",
                'dataVisita' => '2026-05-10',
                'horario' => '14:30',
                'profissionais' => 'Assistente',
                'anotacoes' => 'Relato atualizado: a criança estava presente e bem assistida na residência.',
            ]
        )->assertRedirect();

        $visita->refresh();
        $this->assertSame('Relato atualizado: a criança estava presente e bem assistida na residência.', $visita->anotacoes);
        $this->assertSame("Acompanhamento familiar.\nVerificação das condições da residência.", $visita->objetivoVisita);

        // Comentário passou para CORRIGIDO e coordenador recebeu notificação para aprovar
        $comentario = ComentarioDocumento::query()->firstOrFail();
        $this->assertSame(ComentarioDocumento::STATUS_CORRIGIDO, $comentario->status);

        $this->assertDatabaseHas('notificacao_sistema', [
            'usuario_id' => $coordenador->id,
            'tipo' => NotificacaoSistema::TIPO_CORRECAO_ENVIADA,
        ]);

        // Auditoria registrada
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'documento_editado',
            'auditable_id' => $visita->id,
        ]);

        // 5. PDF é regenerado com novo hash após a edição
        $pdfAtualizado = $emissor->emitir('visita', $visita, $assistente);
        $this->assertFalse($pdfAtualizado->reaproveitado);
        $this->assertNotSame($pdfInicial->arquivo->hashConteudo, $pdfAtualizado->arquivo->hashConteudo);

        // 6. Coordenador aprova a resolução
        $this->actingAs($coordenador)->patch(
            route('documentos.comentarios.aprovar', $comentario)
        )->assertRedirect();

        $comentario->refresh();
        $this->assertSame(ComentarioDocumento::STATUS_APROVADO, $comentario->status);
        $this->assertNotNull($comentario->resolvido_em);
        $this->assertSame($coordenador->id, $comentario->resolvido_por_id);
    }

    public function test_egresso_registra_autor_e_permite_edicao_apenas_ao_criador(): void
    {
        $assistente = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $outro = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '44477711122');
        $acolhido = $this->criarAcolhido();

        $egresso = Egresso::query()->create([
            'dataEgresso' => '2026-06-01',
            'motivoSaida' => 'Reintegração à família de origem',
            'numeroOficialJudicial' => 'OF-123/2026',
            'tempoPermanenciaDias' => 142,
            'acolhido_id' => $acolhido->id,
            'assistente_social_id' => $assistente->id,
        ]);

        FichaDocumentosEgresso::query()->create([
            'dataArquivamento' => '2026-06-01',
            'dataLimiteDocumentos' => '2046-06-01',
            'listaDocumentosAnexos' => json_encode([
                'documentos' => ['doc_rg' => '123456', 'outros_texto_livre' => 'Boletim escolar de conclusão.'],
                'responsavel_preenchimento' => 'Assistente Social',
                'responsavel_egresso' => 'Maria Pereira',
                'responsavel_telefone' => '54999999999',
            ], JSON_UNESCAPED_UNICODE),
            'statusDocs' => 'RECEBIDO',
            'egresso_id' => $egresso->id,
        ]);

        $this->actingAs($outro)->put(
            route('documentos.update', ['tipo' => 'egresso', 'registro' => $egresso->id]),
            ['numeroOficialJudicial' => 'OF-999/2026']
        )->assertForbidden();

        $this->actingAs($assistente)->put(
            route('documentos.update', ['tipo' => 'egresso', 'registro' => $egresso->id]),
            [
                'dataEgresso' => '2026-06-01',
                'numeroOficialJudicial' => 'OF-456/2026',
                'motivoSaida' => 'Reintegração à família de origem',
                'responsavel_preenchimento' => 'Assistente Social',
                'responsavel_egresso' => 'Maria Pereira',
                'responsavel_telefone' => '54999999999',
                'data_documento' => '2026-06-01',
                'egresso_doc_outros_texto_livre' => "Boletim escolar de conclusão.\nDeclaração de transferência.",
            ]
        )->assertRedirect();

        $this->assertSame('OF-456/2026', $egresso->fresh()->numeroOficialJudicial);
        $ficha = FichaDocumentosEgresso::query()->where('egresso_id', $egresso->id)->firstOrFail();
        $dados = json_decode((string) $ficha->listaDocumentosAnexos, true);
        $this->assertSame("Boletim escolar de conclusão.\nDeclaração de transferência.", $dados['documentos']['outros_texto_livre']);
    }

    public function test_exibe_apenas_campos_preenchidos_anteriormente_no_cadastro(): void
    {
        $assistente = $this->criarUsuario(User::PAPEL_ASSISTENTE_SOCIAL, '22255588890');
        $acolhido = $this->criarAcolhido();

        $ficha = FichaAcolhimento::query()->create([
            'dataAcolhimento' => '2026-01-10',
            'servidorResponsavel' => 'Ana Paula',
            'dataNascimento' => '2018-03-15',
            'idade' => 7,
            'tatuagem' => false,
            'cor' => 'Parda',
            'piercing' => false,
            'cicatriz' => false,
            'motivoAcolhimento' => 'Medida protetiva de urgência.',
            'orgaoOrigem' => 'Conselho Tutelar',
            'situacaoJuridica' => 'Acolhimento provisório',
            'peso' => 24.5,
            'altura' => 1.22,
            'condicoesAcolhimento' => 'Criança chegou bem.',
            'escola' => null,
            'religiao' => null,
            'acolhido_id' => $acolhido->id,
            'assistente_social_id' => $assistente->id,
        ]);

        $resposta = $this->actingAs($assistente)->get(
            route('documentos.show', ['acolhido' => $acolhido->id, 'tipo' => 'acolhimento', 'registro' => $ficha->id])
        );

        $resposta->assertOk();
        $resposta->assertSee('Motivo do Acolhimento');
        $resposta->assertDontSee('id="input-escola"', false);
        $resposta->assertDontSee('id="input-religiao"', false);
    }
}
