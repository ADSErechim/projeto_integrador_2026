<?php

use App\Http\Controllers\Auth\ControladorLogin;
use App\Http\Controllers\AcolhimentoController;
use App\Http\Controllers\AcompanhamentoPsicologicoController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CadastroColaboradorController;
use App\Http\Controllers\ComentarioDocumentoController;
use App\Http\Controllers\ConsultaAcolhidoController;
use App\Http\Controllers\ConsultaDocumentosController;
use App\Http\Controllers\DigitalizacaoController;
use App\Http\Controllers\DocumentoRegistroController;
use App\Http\Controllers\EgressoController;
use App\Http\Controllers\ExportacaoDocumentoController;
use App\Http\Controllers\NotificacaoController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\SenhaController;
use App\Http\Controllers\VisitaDomiciliarController;
use Illuminate\Support\Facades\Route;

// A entrada é pública apenas para visitantes; autenticação e tentativa de login são auditadas globalmente.
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [ControladorLogin::class, 'create'])->name('login');
    Route::post('/login', [ControladorLogin::class, 'store'])->name('login.store');
});

Route::get('/', fn () => view('index'))->name('home');

// senha.definida: com senha provisória, só a troca de senha e o "Sair" respondem.
Route::middleware(['auth', 'active', 'senha.definida'])->group(function (): void {
    Route::post('/logout', [ControladorLogin::class, 'destroy'])->name('logout');
    Route::get('/buscar-documento', fn () => view('buscar_documento', [
        'resultados' => collect(),
        'tiposDocumento' => \App\Services\ConsultaDocumentos::tiposFiltro(),
        'consultaRealizada' => false,
    ]))->name('buscar-documento');
    Route::get('/buscar-documento/consultar', [ConsultaDocumentosController::class, 'buscar'])->name('buscar-documento.consultar');
    // Mesmo vocabulário da busca: a instituição precisa poder exportar tudo
    // que guarda do acolhido, inclusive os tipos que só existem como
    // documento digitalizado.
    Route::get('/exportar-documento', fn () => view('exportar_documento', [
        'resultados' => collect(),
        'tiposDocumento' => \App\Services\ConsultaDocumentos::tiposFiltro(),
        'consultaRealizada' => false,
    ]))->name('exportar-documento');
    Route::get('/exportar-documento/consultar', [ConsultaDocumentosController::class, 'exportar'])->name('exportar-documento.consultar');
    Route::get('/acolhidos/{acolhido}/documentos/{tipo}/{registro}', [DocumentoRegistroController::class, 'show'])
        ->whereNumber('acolhido')->whereNumber('registro')->name('documentos.show');
    Route::match(['put', 'patch'], '/documentos/{tipo}/{registro}', [DocumentoRegistroController::class, 'update'])
        ->whereNumber('registro')->name('documentos.update');

    // Notificações internas no sininho do usuário logado.
    Route::get('/notificacoes/{notificacao}/abrir', [NotificacaoController::class, 'abrir'])
        ->whereNumber('notificacao')->name('notificacoes.abrir');
    Route::post('/notificacoes/marcar-todas-lidas', [NotificacaoController::class, 'marcarTodasLidas'])
        ->name('notificacoes.marcar-todas');
    // O download aplica a Policy do registro de origem; o arquivo fica em
    // disco privado e nunca é alcançável por URL direta.
    Route::get('/documentos/{tipo}/{registro}/pdf', [ExportacaoDocumentoController::class, 'download'])
        ->whereNumber('registro')->name('documentos.pdf');
    // Dossiê do egresso: vários documentos do mesmo acolhido num ZIP.
    Route::post('/acolhidos/{acolhido}/dossie', [ExportacaoDocumentoController::class, 'dossie'])
        ->whereNumber('acolhido')->name('documentos.dossie');
    // Confirma o nome a partir do CPF, em todos os formulários que agem sobre
    // um acolhido já cadastrado. Sem restrição de papel — cada perfil preenche
    // um formulário diferente e todos precisam confirmar o nome. O throttle
    // existe para que o endpoint não sirva de varredura de CPFs.
    Route::get('/acolhidos/localizar', [ConsultaAcolhidoController::class, 'localizar'])
        ->middleware('throttle:30,1')->name('acolhidos.localizar');

    // Digitalização: envio aberto a qualquer usuário ativo (é trabalho de
    // implantação), leitura restrita pela Policy do documento.
    Route::get('/digitalizacao', [DigitalizacaoController::class, 'create'])->name('digitalizacao');
    Route::post('/digitalizacao', [DigitalizacaoController::class, 'store'])->name('digitalizacao.store');
    Route::get('/digitalizacao/registros', [DigitalizacaoController::class, 'registrosVinculaveis'])->name('digitalizacao.registros');
    Route::get('/digitalizacao/{documento}/arquivo', [DigitalizacaoController::class, 'download'])
        ->whereNumber('documento')->name('digitalizacao.download');

    // Troca da própria senha: obrigatória enquanto a senha for provisória,
    // voluntária (com a senha atual) nos demais casos.
    Route::get('/mudar-senha', [SenhaController::class, 'edit'])->name('mudar-senha');
    Route::put('/mudar-senha', [SenhaController::class, 'update'])->name('mudar-senha.store');

    // Restringe o cadastro de colaboradores à coordenação.
    Route::middleware('role:COORDENADOR')->group(function (): void {
        Route::get('/cadastro-funcao', [CadastroColaboradorController::class, 'create'])->name('cadastro-funcao');
        Route::post('/cadastro-funcao', [CadastroColaboradorController::class, 'store'])->name('cadastro-funcao.store');
        // Ativa ou desativa um colaborador. Não há rota de exclusão: o
        // usuário responde pela autoria dos documentos que produziu.
        Route::patch('/cadastro-funcao/{colaborador}/status', [CadastroColaboradorController::class, 'alternarStatus'])
            ->whereNumber('colaborador')->name('cadastro-funcao.status');
        // Redefine a senha de um colaborador que a esqueceu. O sistema não
        // envia e-mail: a coordenação entrega a senha provisória em mãos, e
        // a troca é exigida no próximo acesso.
        Route::patch('/cadastro-funcao/{colaborador}/senha', [CadastroColaboradorController::class, 'redefinirSenha'])
            ->whereNumber('colaborador')->name('cadastro-funcao.senha');
        // Backup: geração manual, verificação, download para o HD externo
        // e registro da cópia. Ver BackupController e docs/BACKUP.md.
        Route::get('/backup', [BackupController::class, 'index'])->name('backup');
        Route::post('/backup', [BackupController::class, 'gerar'])->name('backup.gerar');
        Route::post('/backup/{backup}/verificar', [BackupController::class, 'verificar'])->whereNumber('backup')->name('backup.verificar');
        Route::get('/backup/{backup}/baixar', [BackupController::class, 'baixar'])->whereNumber('backup')->name('backup.baixar');
        Route::post('/backup/{backup}/copia', [BackupController::class, 'registrarCopia'])->whereNumber('backup')->name('backup.copia');

        // Indicadores da casa em tabela: acolhidos, egressos, faixas etárias,
        // sexo e equipe. Ver RelatorioGerencial para as regras de período.
        Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios');
        Route::get('/relatorios/exportar/{formato}', [RelatorioController::class, 'exportar'])
            ->whereIn('formato', ['pdf', 'csv'])->name('relatorios.exportar');

        // Comentários de revisão por campo (somente coordenação pode comentar ou aprovar).
        Route::post('/documentos/{tipo}/{registro}/comentarios', [ComentarioDocumentoController::class, 'store'])
            ->whereNumber('registro')->name('documentos.comentarios.store');
        Route::patch('/comentarios/{comentario}/aprovar', [ComentarioDocumentoController::class, 'aprovar'])
            ->whereNumber('comentario')->name('documentos.comentarios.aprovar');
    });

    // O acolhimento é registrado tanto pela equipe social quanto pela
    // coordenação, que na prática também faz esse atendimento.
    Route::middleware('role:ASSISTENTE_SOCIAL,COORDENADOR')->group(function (): void {
        Route::get('/acolhimento', [AcolhimentoController::class, 'create'])->name('acolhimento');
        Route::post('/acolhimento', [AcolhimentoController::class, 'store'])->name('acolhimento.store');
    });

    // Visita e egresso seguem sendo rotina da equipe social.
    Route::middleware('role:ASSISTENTE_SOCIAL')->group(function (): void {
        Route::get('/visita', [VisitaDomiciliarController::class, 'create'])->name('visita');
        Route::post('/visita', [VisitaDomiciliarController::class, 'store'])->name('visita.store');
        Route::get('/egresso', [EgressoController::class, 'create'])->name('egresso');
        Route::post('/egresso', [EgressoController::class, 'store'])->name('egresso.store');
    });

    // Acompanhamento semanal das sessões de psicoterapia. Só o psicólogo
    // registra; a leitura (psicólogos e coordenação) passa pela busca de
    // documentos, sob a Policy do registro.
    Route::middleware('role:PSICOLOGO')->group(function (): void {
        Route::get('/acompanhamento-psicologico', [AcompanhamentoPsicologicoController::class, 'create'])->name('acompanhamento-psicologico');
        Route::post('/acompanhamento-psicologico', [AcompanhamentoPsicologicoController::class, 'store'])->name('acompanhamento-psicologico.store');
    });
});
