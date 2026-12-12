<?php

namespace App\Providers;

use App\Models\AcompanhamentoPsicologico;
use App\Models\Acolhido;
use App\Models\Anamnese;
use App\Models\AssinaturaDigital;
use App\Models\DocumentoDigitalizado;
use App\Models\Egresso;
use App\Models\EvolucaoAcolhido;
use App\Models\FichaAcolhimento;
use App\Models\FichaDocumentosEgresso;
use App\Models\HistoricoEscolar;
use App\Models\HistoricoSaude;
use App\Models\NotificacaoSistema;
use App\Models\PlanoIndividualAtendimento;
use App\Models\Responsavel;
use App\Models\User;
use App\Models\VisitaDomiciliar;
use App\Observers\AuditObserver;
use App\Policies\AcompanhamentoPsicologicoPolicy;
use App\Policies\AcolhidoPolicy;
use App\Policies\AnamnesePolicy;
use App\Policies\DocumentoDigitalizadoPolicy;
use App\Policies\EgressoPolicy;
use App\Policies\EvolucaoAcolhidoPolicy;
use App\Policies\FichaAcolhimentoPolicy;
use App\Policies\FichaDocumentosEgressoPolicy;
use App\Policies\HistoricoEscolarPolicy;
use App\Policies\HistoricoSaudePolicy;
use App\Policies\PlanoIndividualAtendimentoPolicy;
use App\Policies\ResponsavelPolicy;
use App\Policies\UserPolicy;
use App\Policies\VisitaDomiciliarPolicy;
use App\Services\GeradorDocumento;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Registra as Policies, os Gates, os modelos auditados e o gerador de PDF.
 * Ao criar um modelo de domínio, registre aqui a Policy dele e inclua-o na
 * lista do AuditObserver.
 */
class AppServiceProvider extends ServiceProvider
{
    /** Registra serviços compartilhados pela aplicação. */
    public function register(): void
    {
        // O gerador nasce com a configuração institucional já injetada, para que
        // nenhum template ou comando precise conhecer margens, fontes ou caminhos.
        $this->app->singleton(GeradorDocumento::class, static fn (): GeradorDocumento => new GeradorDocumento(config('documentos')));
    }

    /** Configura políticas e observadores usados durante a execução. */
    public function boot(): void
    {
        // O registro explícito evita depender da descoberta automática de Policies.
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Acolhido::class, AcolhidoPolicy::class);
        Gate::policy(FichaAcolhimento::class, FichaAcolhimentoPolicy::class);
        Gate::policy(Anamnese::class, AnamnesePolicy::class);
        Gate::policy(EvolucaoAcolhido::class, EvolucaoAcolhidoPolicy::class);
        Gate::policy(HistoricoSaude::class, HistoricoSaudePolicy::class);
        Gate::policy(HistoricoEscolar::class, HistoricoEscolarPolicy::class);
        Gate::policy(VisitaDomiciliar::class, VisitaDomiciliarPolicy::class);
        Gate::policy(AssinaturaDigital::class, 'App\\Policies\\AssinaturaDigitalPolicy');
        Gate::policy(PlanoIndividualAtendimento::class, PlanoIndividualAtendimentoPolicy::class);
        Gate::policy(Egresso::class, EgressoPolicy::class);
        Gate::policy(FichaDocumentosEgresso::class, FichaDocumentosEgressoPolicy::class);
        Gate::policy(Responsavel::class, ResponsavelPolicy::class);
        Gate::policy(DocumentoDigitalizado::class, DocumentoDigitalizadoPolicy::class);
        Gate::policy(AcompanhamentoPsicologico::class, AcompanhamentoPsicologicoPolicy::class);

        // Relatórios agregam todo o acervo; só a coordenação ativa consulta.
        Gate::define('ver-relatorios', static fn (User $user): bool => $user->estaAtivo() && $user->possuiTipo(User::PAPEL_COORDENADOR));

        // O backup é a base inteira, e o download o leva para fora do
        // servidor: mesma restrição dos relatórios.
        Gate::define('gerenciar-backup', static fn (User $user): bool => $user->estaAtivo() && $user->possuiTipo(User::PAPEL_COORDENADOR));

        // Observa apenas modelos de domínio; AuditLog fica fora da lista para evitar recursão.
        foreach ([
            User::class,
            Acolhido::class,
            FichaAcolhimento::class,
            Anamnese::class,
            EvolucaoAcolhido::class,
            HistoricoSaude::class,
            HistoricoEscolar::class,
            VisitaDomiciliar::class,
            AssinaturaDigital::class,
            PlanoIndividualAtendimento::class,
            Egresso::class,
            FichaDocumentosEgresso::class,
            Responsavel::class,
            DocumentoDigitalizado::class,
            // Auditado sem o texto das sessões: ver AUDITORIA_SIGILOSA.
            AcompanhamentoPsicologico::class,
        ] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Disponibiliza as notificações internas no sininho do cabeçalho para qualquer tela autenticada.
        View::composer('partials.user-identity', static function ($view): void {
            $usuario = Auth::user();
            if ($usuario === null || ! Schema::hasTable('notificacao_sistema')) {
                $view->with('notificacoesSistema', collect())
                    ->with('notificacoesNaoLidas', 0);

                return;
            }

            $notificacoes = NotificacaoSistema::query()
                ->where('usuario_id', $usuario->id)
                ->latest('id')
                ->limit(10)
                ->get();

            $naoLidas = NotificacaoSistema::query()
                ->where('usuario_id', $usuario->id)
                ->whereNull('lida_em')
                ->count();

            $view->with('notificacoesSistema', $notificacoes)
                ->with('notificacoesNaoLidas', $naoLidas);
        });
    }
}
