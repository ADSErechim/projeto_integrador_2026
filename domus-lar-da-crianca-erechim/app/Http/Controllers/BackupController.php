<?php

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Services\AuditRecorder;
use App\Services\Backup\FalhaBackup;
use App\Services\Backup\RotinaBackup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Tela de backup da coordenação: situação da rotina, histórico, geração
 * manual, verificação, download para o HD externo e registro da cópia.
 *
 * O download é o que torna o fluxo físico viável sem acesso ao servidor: a
 * coordenação baixa o arquivo pelo navegador direto para o HD conectado ao
 * próprio computador. O arquivo sai cifrado, e cada download fica na
 * auditoria — é a base inteira de dados das crianças acolhidas.
 */
class BackupController extends Controller
{
    public function __construct(
        private readonly RotinaBackup $rotina,
        private readonly AuditRecorder $auditoria,
    ) {
    }

    /**
     * Situação da rotina, alertas e histórico dos últimos 30 backups.
     *
     * Os alertas cobrem o que a coordenação não veria de outro jeito: senha não
     * configurada, agendador parado, pasta indisponível, espaço acabando e cópia
     * em HD externo atrasada.
     */
    public function index(): View
    {
        Gate::authorize('gerenciar-backup');

        $historico = Backup::query()->with(['usuario', 'copiadoPor'])->orderByDesc('iniciadoEm')->limit(30)->get();
        $ultimoConcluido = $historico->firstWhere('status', Backup::STATUS_CONCLUIDO);
        $ultimoAgendado = Backup::query()
            ->where('origem', Backup::ORIGEM_AGENDADO)
            ->where('status', Backup::STATUS_CONCLUIDO)
            ->max('concluidoEm');
        $ultimaCopia = Backup::query()->whereNotNull('copiadoEm')->with('copiadoPor')->orderByDesc('copiadoEm')->first();

        $alertas = [];
        if (! $this->rotina->senhaConfigurada()) {
            $alertas[] = ['danger', 'A senha de backup não está configurada no servidor (BACKUP_SENHA). Nenhum backup será gerado até que a TI a configure.'];
        }
        // Mais de 26 horas sem backup automático: o agendador do sistema
        // operacional parou ou nunca foi configurado.
        if ($ultimoAgendado === null || now()->diffInHours($ultimoAgendado, true) > 26) {
            $alertas[] = ['warning', $ultimoAgendado === null
                ? 'Nenhum backup automático foi concluído até agora. Peça à TI para conferir o agendamento descrito no manual.'
                : 'O backup automático não roda há mais de um dia. Peça à TI para conferir o agendamento.'];
        }
        $diasAlerta = (int) config('backup.dias_alerta_copia', 7);
        if ($ultimaCopia === null || now()->diffInDays($ultimaCopia->copiadoEm, true) > $diasAlerta) {
            $alertas[] = ['warning', $ultimaCopia === null
                ? 'Ainda não há registro de cópia em HD externo. Siga o passo a passo abaixo para fazer a primeira.'
                : "A última cópia em HD externo tem mais de {$diasAlerta} dias. Faça a cópia semanal."];
        }

        $pasta = (string) config('backup.diretorio');
        $espacoLivre = is_dir($pasta) ? @disk_free_space($pasta) : null;

        // A pasta padrão é criada no primeiro backup; uma pasta configurada
        // em disco que não existe (HD desconectado, unidade de rede fora do
        // ar) faria todo backup falhar.
        if (! is_dir($pasta) && ! is_dir(dirname($pasta))) {
            $alertas[] = ['danger', 'A pasta de backups configurada no servidor não está acessível. Peça à TI para conferir BACKUP_DIRETORIO.'];
        }

        // Cada backup é completo: com o acervo crescendo, o disco do servidor
        // enche antes de a rotina começar a falhar. Avisa com folga de dois
        // backups, que é o mínimo para gerar o próximo sem apagar o anterior.
        if ($espacoLivre !== null && $espacoLivre !== false && $ultimoConcluido?->bytes
            && $espacoLivre < 2 * $ultimoConcluido->bytes) {
            $alertas[] = ['danger', 'O espaço livre no servidor está acabando: cabe menos de dois backups. Peça à TI para liberar espaço ou reduzir a quantidade de backups guardados.'];
        }

        return view('backup', [
            'historico' => $historico,
            'ultimoConcluido' => $ultimoConcluido,
            'ultimaCopia' => $ultimaCopia,
            'alertas' => $alertas,
            'espacoLivre' => $espacoLivre === false ? null : $espacoLivre,
            'fuso' => config('backup.fuso'),
        ]);
    }

    /** Gera um backup completo na hora, pelo botão da tela. */
    public function gerar(Request $request): RedirectResponse
    {
        Gate::authorize('gerenciar-backup');

        // Feito na própria requisição: o servidor da instituição não roda
        // fila de tarefas. Para acervos grandes, a rotina noturna é o
        // caminho principal; o botão serve para antes de uma manutenção.
        set_time_limit(0);

        try {
            $backup = $this->rotina->gerar(Backup::ORIGEM_MANUAL, $request->user());
        } catch (FalhaBackup $erro) {
            return back()->withErrors(['backup' => $erro->getMessage()]);
        }

        return back()->with('status', "Backup gerado: {$backup->arquivo}.");
    }

    /**
     * Confere a integridade de um backup da pasta do servidor. O resultado,
     * aprovado ou não, fica na auditoria.
     */
    public function verificar(Request $request, Backup $backup): RedirectResponse
    {
        Gate::authorize('gerenciar-backup');
        abort_unless($backup->arquivoExiste(), 404);
        set_time_limit(0);

        try {
            $resultado = $this->rotina->verificar($backup->caminho(), $backup, $request->user());
        } catch (FalhaBackup $erro) {
            return back()->withErrors(['backup' => $erro->getMessage()]);
        }

        return $resultado['ok']
            ? back()->with('status', "Backup íntegro: {$resultado['itens']} itens conferidos.")
            : back()->withErrors(['backup' => 'O backup apresenta problemas: '.implode(' ', $resultado['problemas'])]);
    }

    /**
     * Download do ZIP cifrado para o HD externo. Cada download é auditado: o
     * arquivo contém a base inteira de dados das crianças.
     */
    public function baixar(Request $request, Backup $backup): BinaryFileResponse
    {
        Gate::authorize('gerenciar-backup');
        abort_unless($backup->arquivoExiste(), 404);

        $this->auditoria->recordExternalChange(
            subjectType: Backup::class,
            subjectId: $backup->id,
            event: 'backup_baixado',
            newValues: ['nomeBackup' => $backup->arquivo],
            userId: $request->user()->id,
            category: 'backup',
        );

        return response()->download($backup->caminho(), $backup->arquivo, ['Content-Type' => 'application/zip']);
    }

    /**
     * Registra que o arquivo foi copiado para um HD externo, e qual. O nome
     * da mídia é o que permite o revezamento: saber em qual HD está a cópia
     * mais recente e qual deve ser usado da próxima vez.
     */
    public function registrarCopia(Request $request, Backup $backup): RedirectResponse
    {
        Gate::authorize('gerenciar-backup');
        abort_unless($backup->concluido(), 404);

        $dados = $request->validate([
            'midia' => ['required', 'string', 'max:60'],
        ], [], ['midia' => 'Identificação do HD']);

        $anterior = $backup->only(['midiaCopia', 'copiadoEm', 'copiado_por']);

        $backup->update([
            'copiadoEm' => now(),
            'midiaCopia' => $dados['midia'],
            'copiado_por' => $request->user()->id,
        ]);

        // A linha do backup guarda só a cópia mais recente; a auditoria guarda
        // todas, com o valor anterior quando o registro é refeito — por
        // exemplo, quando o mesmo backup foi copiado também para o outro HD.
        $this->auditoria->recordExternalChange(
            subjectType: Backup::class,
            subjectId: $backup->id,
            event: 'backup_copia_registrada',
            oldValues: $anterior['copiadoEm'] === null ? null : [
                'midia' => $anterior['midiaCopia'],
                'copiadoEm' => $anterior['copiadoEm']->toIso8601String(),
                'copiado_por' => $anterior['copiado_por'],
            ],
            newValues: ['nomeBackup' => $backup->arquivo, 'midia' => $dados['midia']],
            userId: $request->user()->id,
            category: 'backup',
        );

        return back()->with('status', "Cópia registrada no {$dados['midia']}.");
    }
}
