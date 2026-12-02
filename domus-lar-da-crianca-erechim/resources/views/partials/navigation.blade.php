{{-- collapse-horizontal: o Bootstrap anima a largura, e não a altura. Ver
     "MENU LATERAL FIXO" em style.css. --}}
<nav id="menuSidebar" class="collapse collapse-horizontal show bg-white border-end d-print-none" aria-label="Menu principal">
    <div class="list-group list-group-flush domus-menu">
        <a href="{{ route('home') }}" class="list-group-item list-group-item-action{{ request()->routeIs('home') ? ' active' : '' }}">Início</a>
        @auth
            @if (auth()->user()->possuiTipo(App\Models\User::PAPEL_COORDENADOR))
                <div class="menu-divider text-danger">ADMINISTRAÇÃO</div>
                <a href="{{ route('cadastro-funcao') }}" class="list-group-item list-group-item-action{{ request()->routeIs('cadastro-funcao') ? ' active' : '' }}">Cadastrar Colaborador</a>
                <a href="{{ route('relatorios') }}" class="list-group-item list-group-item-action{{ request()->routeIs('relatorios') ? ' active' : '' }}">Relatórios</a>
                <a href="{{ route('backup') }}" class="list-group-item list-group-item-action{{ request()->routeIs('backup') ? ' active' : '' }}">Backup</a>
            @endif
            <div class="menu-divider">MÓDULOS PRINCIPAIS</div>
            @if (auth()->user()->possuiAlgumPapel([App\Models\User::PAPEL_ASSISTENTE_SOCIAL, App\Models\User::PAPEL_COORDENADOR]))
                <a href="{{ route('acolhimento') }}" class="list-group-item list-group-item-action{{ request()->routeIs('acolhimento') ? ' active' : '' }}">Ficha de Acolhimento</a>
            @endif
            @if (auth()->user()->possuiTipo(App\Models\User::PAPEL_ASSISTENTE_SOCIAL))
                <a href="{{ route('visita') }}" class="list-group-item list-group-item-action{{ request()->routeIs('visita') ? ' active' : '' }}">Visita Domiciliar</a>
                <a href="{{ route('egresso') }}" class="list-group-item list-group-item-action{{ request()->routeIs('egresso') ? ' active' : '' }}">Documento de Egresso</a>
            @endif
            @if (auth()->user()->possuiTipo(App\Models\User::PAPEL_PSICOLOGO))
                <a href="{{ route('acompanhamento-psicologico') }}" class="list-group-item list-group-item-action{{ request()->routeIs('acompanhamento-psicologico') ? ' active' : '' }}">Acompanhamento Psicológico</a>
            @endif
            <div class="menu-divider">UTILITÁRIOS</div>
            <a href="{{ route('buscar-documento') }}" class="list-group-item list-group-item-action{{ request()->routeIs('buscar-documento') ? ' active' : '' }}">Buscar Documentos</a>
            <a href="{{ route('digitalizacao') }}" class="list-group-item list-group-item-action{{ request()->routeIs('digitalizacao') ? ' active' : '' }}">Digitalizar Documentos</a>
            <a href="{{ route('exportar-documento') }}" class="list-group-item list-group-item-action{{ request()->routeIs('exportar-documento') ? ' active' : '' }}">Exportar Documentos</a>
            <a href="{{ route('mudar-senha') }}" class="list-group-item list-group-item-action border-top mt-2{{ request()->routeIs('mudar-senha') ? ' active' : '' }}">Alterar Senha</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="list-group-item list-group-item-action text-danger">Sair do Sistema</button>
            </form>
        @endauth
    </div>
</nav>
