@php
    $notificacoes = $notificacoesSistema ?? collect();
    $naoLidas = $notificacoesNaoLidas ?? 0;
@endphp

<div class="dropdown d-print-none me-1">
    <button
        class="btn btn-outline-secondary btn-sm position-relative"
        type="button"
        id="dropdownNotificacoes"
        data-notification-dropdown
        aria-expanded="false"
        aria-controls="menuNotificacoes"
        title="Notificações"
    >
        <i class="bi bi-bell"></i>
        @if ($naoLidas > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                {{ $naoLidas > 9 ? '9+' : $naoLidas }}
                <span class="visually-hidden">notificações não lidas</span>
            </span>
        @endif
    </button>

    <div id="menuNotificacoes" class="dropdown-menu dropdown-menu-end shadow border-0 p-0" aria-labelledby="dropdownNotificacoes" style="width: 340px; max-height: 420px; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
            <span class="fw-bold small text-dark">Notificações</span>
            @if ($naoLidas > 0)
                <form method="POST" action="{{ route('notificacoes.marcar-todas') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.75rem;">
                        Marcar todas como lidas
                    </button>
                </form>
            @endif
        </div>

        @forelse ($notificacoes as $notificacao)
            <a
                href="{{ route('notificacoes.abrir', $notificacao) }}"
                class="dropdown-item px-3 py-2 border-bottom text-wrap {{ $notificacao->estaLida() ? 'text-muted' : 'bg-warning-subtle fw-medium text-dark' }}"
            >
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <span class="small fw-semibold">{{ $notificacao->titulo }}</span>
                    @if (! $notificacao->estaLida())
                        <span class="badge bg-danger rounded-pill" style="font-size: 0.6rem;">Nova</span>
                    @endif
                </div>
                <div class="small text-secondary mt-1" style="font-size: 0.78rem; line-height: 1.3;">
                    {{ $notificacao->mensagem }}
                </div>
                <div class="text-muted mt-1" style="font-size: 0.7rem;">
                    {{ $notificacao->created_at?->format('d/m/Y H:i') }}
                </div>
            </a>
        @empty
            <div class="px-3 py-4 text-center text-muted small">
                Nenhuma notificação no momento.
            </div>
        @endforelse
    </div>
</div>

<div class="text-end d-none d-sm-block">
    <div class="fw-semibold text-dark lh-1 small">{{ auth()->user()->nome }}</div>
    <small class="text-muted" style="font-size: 0.75rem;">{{ auth()->user()->rotuloTipoUsuario() }}</small>
</div>
<div class="user-avatar">{{ strtoupper(substr(auth()->user()->nome, 0, 2)) }}</div>
