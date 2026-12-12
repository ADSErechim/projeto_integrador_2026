<!doctype html>
<html lang="pt-br" data-bs-theme="light">
<head>
    <title>Domus - Lar da Criança</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @include('partials.acessibilidade-inicial')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    @vite(['resources/css/style.css', 'resources/js/script.js'])
</head>

<body>
    <header class="navbar navbar-expand-lg bg-white border-bottom sticky-top d-print-none px-3" style="min-height: 65px;">
        <div class="container-fluid p-0">
            <button class="btn btn-outline-secondary me-3" type="button" data-bs-toggle="collapse" data-bs-target="#menuSidebar" aria-expanded="true" aria-controls="menuSidebar" aria-label="Mostrar ou ocultar o menu">
                <i class="bi bi-list fs-5" aria-hidden="true"></i>
            </button>
            <a href="{{ route('home') }}" class="navbar-brand fw-bold text-dark m-0">
                DOMUS <small class="text-muted fs-6 fw-normal">| Lar da Criança</small>
            </a>
            <div class="ms-auto d-flex align-items-center gap-2">
                @include('partials.acessibilidade')
                @include('partials.user-identity')
            </div>
        </div>
    </header>

    <div class="wrapper-layout">
        @include('partials.navigation')

        <main class="content-layout py-4 flex-grow-1">
            @if ($readOnly ?? false)
                @include('documentos.partials.detalhe-registro')
            @else
            <div class="container-fluid px-4 px-xl-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="fw-bold text-dark mb-0">Nova Ficha de Acolhimento</h3>
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Início</a>
                </div>

                <form action="{{ route('acolhimento.store') }}" method="POST" novalidate>
                    @csrf
                    @if (session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        @include('partials.erros-validacao')
                    @endif
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom pt-3 pb-0">
                            <ul class="nav nav-tabs border-bottom-0" id="acolhimentoTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold text-dark" id="bloco1-tab" data-bs-toggle="tab" data-bs-target="#bloco1" type="button" role="tab">
                                        1. Acolhimento
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold text-secondary" id="bloco2-tab" data-bs-toggle="tab" data-bs-target="#bloco2" type="button" role="tab">
                                        2. Identificação
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold text-secondary" id="bloco3-tab" data-bs-toggle="tab" data-bs-target="#bloco3" type="button" role="tab">
                                        3. Família
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold text-secondary" id="bloco4-tab" data-bs-toggle="tab" data-bs-target="#bloco4" type="button" role="tab">
                                        4. Documentação
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body p-4">
                            <div class="tab-content" id="acolhimentoTabsContent">
                                <div class="tab-pane fade show active" id="bloco1" role="tabpanel" tabindex="0">
                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Detalhes do Encaminhamento</h5>
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="campo-data-acolhimento">Data do Acolhimento</label>
                                            <input id="campo-data-acolhimento" type="date" class="form-control val-data-passada" name="data_acolhimento" value="{{ old('data_acolhimento') }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="campo-horario-acolhimento">Horário</label>
                                            <input id="campo-horario-acolhimento" type="time" class="form-control" name="horario_acolhimento" value="{{ old('horario_acolhimento') }}" required>
                                        </div>
                                        <div class="col-md-6"></div>
                                        <div class="col-md-5">
                                            <label class="form-label fw-medium small" for="campo-encaminhado-nome">Encaminhado por (Nome)</label>
                                            <input id="campo-encaminhado-nome" type="text" class="form-control filtro-nome val-nome" name="encaminhado_nome" value="{{ old('encaminhado_nome') }}" placeholder="Nome completo do profissional" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="encaminhado-cargo">Profissão/Cargo</label>
                                            <input type="text" class="form-control filtro-texto" id="encaminhado-cargo" list="cargos-encaminhamento" name="encaminhado_cargo" value="{{ old('encaminhado_cargo') }}" placeholder="Selecione ou descreva" required>
                                            <datalist id="cargos-encaminhamento">
                                                <option value="Conselheiro(a) Tutelar">
                                                <option value="Juiz(a) da Infância e Juventude">
                                                <option value="Promotor(a) de Justiça">
                                                <option value="Oficial de Justiça">
                                                <option value="Assistente Social">
                                                <option value="Psicólogo(a)">
                                                <option value="Policial">
                                            </datalist>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-medium small" for="campo-encaminhado-orgao">Órgão de Origem</label>
                                            <select id="campo-encaminhado-orgao" class="form-select" name="encaminhado_orgao" required>
                                                <option value="" @selected(old('encaminhado_orgao') === null) disabled>Selecione</option>
                                                {{-- Ver FichaAcolhimento::ORGAOS_ORIGEM, que os relatórios também usam. --}}
                                                @foreach (App\Models\FichaAcolhimento::ORGAOS_ORIGEM as $valor => $rotulo)
                                                    <option value="{{ $valor }}" @selected(old('encaminhado_orgao') === $valor)>{{ $rotulo }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6 mt-4">
                                            <label class="form-label fw-medium small" for="campo-servidor-nome">Servidor Responsável pelo Recebimento (Nome)</label>
                                            {{-- Vem preenchido com quem está logado, que é o caso comum,
                                                 mas fica editável: quem recebeu a criança pode não ser
                                                 quem está digitando a ficha. --}}
                                            <input id="campo-servidor-nome" type="text" class="form-control filtro-nome val-nome" name="servidor_nome" value="{{ old('servidor_nome', auth()->user()?->nome) }}" placeholder="Nome do assistente ou coordenador" required>
                                        </div>
                                        <div class="col-md-6 mt-4">
                                            <label class="form-label fw-medium small" for="servidor-cargo">Cargo do Servidor</label>
                                            <input type="text" class="form-control filtro-texto" id="servidor-cargo" list="cargos-servidor" name="servidor_cargo" value="{{ old('servidor_cargo', auth()->user()?->rotuloTipoUsuario()) }}" placeholder="Selecione ou descreva" required>
                                            <datalist id="cargos-servidor">
                                                <option value="Assistente Social">
                                                <option value="Coordenador">
                                                <option value="Psicólogo">
                                                <option value="Educador(a) Social">
                                                <option value="Cuidador(a)">
                                            </datalist>
                                        </div>
                                        <div class="col-12 mt-4">
                                            <label class="form-label fw-medium small" for="motivo-acolhimento-source">Motivo do Acolhimento</label>
                                            <x-rich-text-editor id="motivo-acolhimento" name="motivo_acolhimento" :value="old('motivo_acolhimento')" rows="3" placeholder="Situação que levou à aplicação da medida de acolhimento" required />
                                        </div>

                                        {{-- Opcional: o processo judicial nem sempre existe no
                                             momento do acolhimento, mas quando existe precisa
                                             constar na ficha. --}}
                                        <div class="col-md-6 mt-4">
                                            <label class="form-label fw-medium small" for="campo-acolhido-processo">Nº do Processo Judicial <span class="text-muted fw-normal">(opcional)</span></label>
                                            <input id="campo-acolhido-processo" type="text" class="form-control mascara-processo val-processo" name="acolhido_processo" value="{{ old('acolhido_processo') }}" maxlength="25" placeholder="0000000-00.0000.0.00.0000">
                                        </div>

                                        <div class="col-md-6 mt-4">
                                            <label class="form-label fw-medium small" for="acolhido-situacao-juridica-source">Situação Jurídica</label>
                                            <x-rich-text-editor id="acolhido-situacao-juridica" name="acolhido_situacao_juridica" :value="old('acolhido_situacao_juridica')" rows="3" placeholder="Descreva a situação jurídica em parágrafos concisos" max-text="2000" required />
                                            <div class="form-text">Ex.: medida protetiva, acolhimento emergencial ou ação judicial em curso.</div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-primary" onclick="avancarAba('bloco2-tab')">Próxima Etapa</button>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="bloco2" role="tabpanel" tabindex="0">
                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Identificação do Acolhido(a)</h5>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-acolhido-nome">Nome do Acolhido(a)</label>
                                            <input id="campo-acolhido-nome" type="text" class="form-control filtro-nome val-nome" name="acolhido_nome" value="{{ old('acolhido_nome') }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="campo-acolhido-cpf">CPF do Acolhido(a)</label>
                                            <input id="campo-acolhido-cpf" type="text" class="form-control mascara-cpf val-cpf" name="acolhido_cpf" value="{{ old('acolhido_cpf') }}" maxlength="14" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="campo-acolhido-nascimento">Data de Nasc.</label>
                                            <input id="campo-acolhido-nascimento" type="date" class="form-control val-nascimento" name="acolhido_nascimento" value="{{ old('acolhido_nascimento') }}" required>
                                        </div>
                                        {{-- Calculado na tela e não enviado: o servidor recalcula a
                                             idade a partir da data de nascimento. É campo de leitura,
                                             e por isso não tem "name". O tipo é texto porque um bebê
                                             de três meses precisa aparecer como "3 meses", e não
                                             como o "0" que um campo numérico mostraria. --}}
                                        <div class="col-md-2">
                                            <label class="form-label fw-medium small" for="acolhido-idade">Idade</label>
                                            <input type="text" class="form-control" id="acolhido-idade" placeholder="—" readonly data-idade-de="acolhido_nascimento">
                                        </div>
                                        {{-- Gravado em Acolhido.sexo. Alimenta a contagem por sexo dos
                                             relatórios da coordenação. Valores: ver Acolhido::SEXOS. --}}
                                        <div class="col-md-2">
                                            <label class="form-label fw-medium small" for="acolhido-sexo">Sexo</label>
                                            <select class="form-select" id="acolhido-sexo" name="acolhido_sexo" required>
                                                <option value="" @selected(old('acolhido_sexo') === null) disabled>Selecione</option>
                                                @foreach (App\Models\Acolhido::SEXOS as $valor => $rotulo)
                                                    <option value="{{ $valor }}" @selected(old('acolhido_sexo') === $valor)>{{ $rotulo }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="campo-acolhido-cor">Cor/Raça</label>
                                            <select id="campo-acolhido-cor" class="form-select" name="acolhido_cor" required>
                                                <option value="" @selected(old('acolhido_cor') === null) disabled>Selecione</option>
                                                <option value="Branca" @selected(old('acolhido_cor') === 'Branca')>Branca</option>
                                                <option value="Preta" @selected(old('acolhido_cor') === 'Preta')>Preta</option>
                                                <option value="Parda" @selected(old('acolhido_cor') === 'Parda')>Parda</option>
                                                <option value="Amarela" @selected(old('acolhido_cor') === 'Amarela')>Amarela</option>
                                                <option value="Indígena" @selected(old('acolhido_cor') === 'Indígena')>Indígena</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="acolhido-religiao">Religião</label>
                                            {{-- Ver FichaAcolhimento::RELIGIOES. --}}
                                            <select class="form-select" id="acolhido-religiao" name="acolhido_religiao" required>
                                                <option value="" @selected(old('acolhido_religiao') === null) disabled>Selecione</option>
                                                @foreach (App\Models\FichaAcolhimento::RELIGIOES as $religiao)
                                                    <option value="{{ $religiao }}" @selected(old('acolhido_religiao') === $religiao)>{{ $religiao }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small" for="campo-acolhido-escola">Escola</label>
                                            <input id="campo-acolhido-escola" type="text" class="form-control filtro-texto" name="acolhido_escola" value="{{ old('acolhido_escola') }}" placeholder="Nome da instituição de ensino" required>
                                        </div>
                                        <div class="col-md-5 mt-4">
                                            <label class="form-label fw-medium small" for="campo-acolhido-responsavel">Responsável pelo Acolhido(a)</label>
                                            <input id="campo-acolhido-responsavel" type="text" class="form-control filtro-nome val-nome" name="acolhido_responsavel" value="{{ old('acolhido_responsavel') }}" placeholder="Nome do responsável no momento da entrada" required>
                                        </div>
                                        <div class="col-md-7 mt-4">
                                            <label for="acolhido-vestimenta-source" class="form-label fw-medium small">Vestimenta e Calçado (Especificar)</label>
                                            <x-rich-text-editor id="acolhido-vestimenta" name="acolhido_vestimenta" :value="old('acolhido_vestimenta')" rows="2" placeholder="Ex.: camiseta azul, calça jeans e tênis preto" max-text="2000" required />
                                        </div>
                                        <div class="col-12 mt-4">
                                            <h6 class="fw-bold text-secondary mb-2" style="font-size: 0.9rem;">Sinais Particulares</h6>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-medium small" for="campo-acolhido-tatuagem">Possui tatuagem?</label>
                                            <select id="campo-acolhido-tatuagem" class="form-select" name="acolhido_tatuagem" required>
                                                <option value="" @selected(old('acolhido_tatuagem') === null) disabled>Selecione</option>
                                                <option value="1" @selected(old('acolhido_tatuagem') === '1')>Sim</option>
                                                <option value="0" @selected(old('acolhido_tatuagem') === '0')>Não</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-medium small" for="campo-acolhido-piercing">Possui piercing?</label>
                                            <select id="campo-acolhido-piercing" class="form-select" name="acolhido_piercing" required>
                                                <option value="" @selected(old('acolhido_piercing') === null) disabled>Selecione</option>
                                                <option value="1" @selected(old('acolhido_piercing') === '1')>Sim</option>
                                                <option value="0" @selected(old('acolhido_piercing') === '0')>Não</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-medium small" for="campo-acolhido-cicatriz">Possui cicatriz?</label>
                                            <select id="campo-acolhido-cicatriz" class="form-select" name="acolhido_cicatriz" required>
                                                <option value="" @selected(old('acolhido_cicatriz') === null) disabled>Selecione</option>
                                                <option value="1" @selected(old('acolhido_cicatriz') === '1')>Sim</option>
                                                <option value="0" @selected(old('acolhido_cicatriz') === '0')>Não</option>
                                            </select>
                                        </div>
                                        <div class="col-12 mt-4">
                                            <label for="acolhido-contatos-externos-source" class="form-label fw-bold small text-danger">Contatos com mundo externo</label>
                                            <x-rich-text-editor id="acolhido-contatos-externos" name="acolhido_contatos_externos" :value="old('acolhido_contatos_externos')" rows="3" wrapper-class="border-danger-subtle" placeholder="Atenção especial para ligação com facções, criminalidade e outros grupos" />
                                            <div class="form-text">Informação sensível. Registre apenas fatos relatados ou observados.</div>
                                        </div>

                                        {{-- Condições físicas na chegada. --}}
                                        <div class="col-12 mt-4">
                                            <h6 class="fw-bold text-secondary mb-2" style="font-size: 0.9rem;">Condições na Chegada</h6>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="acolhido-peso">Peso (kg)</label>
                                            <input type="text" class="form-control mascara-peso val-peso" id="acolhido-peso" name="acolhido_peso" value="{{ old('acolhido_peso') }}" maxlength="5" placeholder="00.0" inputmode="decimal" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-medium small" for="acolhido-altura">Altura (m)</label>
                                            <input type="text" class="form-control mascara-altura val-altura" id="acolhido-altura" name="acolhido_altura" value="{{ old('acolhido_altura') }}" maxlength="4" placeholder="0.00" inputmode="decimal" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-medium small" for="acolhido-condicoes-source">Condições do Acolhimento</label>
                                            <x-rich-text-editor id="acolhido-condicoes" name="acolhido_condicoes" :value="old('acolhido_condicoes')" rows="3" placeholder="Estado físico e emocional na chegada" required />
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary" onclick="avancarAba('bloco1-tab')">Voltar</button>
                                        <button type="button" class="btn btn-primary" onclick="avancarAba('bloco3-tab')">Próxima Etapa</button>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="bloco3" role="tabpanel" tabindex="0">
                                    <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Dados Familiares e Vínculos</h5>
                                    <div class="bg-light p-3 border rounded mb-4">
                                        <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-person-heart me-1"></i> Dados da Mãe</h6>
                                        <div class="row g-3">
                                            <div class="col-md-8">
                                                <label class="form-label fw-medium small" for="campo-mae-nome">Nome Completo</label>
                                                <input id="campo-mae-nome" type="text" class="form-control filtro-nome val-nome" name="mae_nome" value="{{ old('mae_nome') }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-medium small" for="campo-mae-telefone">Telefone / Celular</label>
                                                <input id="campo-mae-telefone" type="text" class="form-control mascara-telefone val-telefone" name="mae_telefone" value="{{ old('mae_telefone') }}" placeholder="(00) 00000-0000" maxlength="15" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-medium small" for="campo-mae-endereco">Endereço Completo</label>
                                                <input id="campo-mae-endereco" type="text" class="form-control filtro-texto" name="mae_endereco" value="{{ old('mae_endereco') }}" placeholder="Rua, Número, Bairro, Cidade" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="bg-light p-3 border rounded mb-4" data-grupo-conjunto="Preencha todos os dados do pai ou deixe o bloco inteiro em branco.">
                                        <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-person-fill me-1"></i> Dados do Pai</h6>
                                        <div class="row g-3">
                                            <div class="col-md-8">
                                                <label class="form-label fw-medium small" for="campo-pai-nome">Nome Completo</label>
                                                <input id="campo-pai-nome" type="text" class="form-control filtro-nome val-nome" name="pai_nome" value="{{ old('pai_nome') }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-medium small" for="campo-pai-telefone">Telefone / Celular</label>
                                                <input id="campo-pai-telefone" type="text" class="form-control mascara-telefone val-telefone" name="pai_telefone" value="{{ old('pai_telefone') }}" placeholder="(00) 00000-0000" maxlength="15">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-medium small" for="campo-pai-endereco">Endereço Completo</label>
                                                <input id="campo-pai-endereco" type="text" class="form-control filtro-texto" name="pai_endereco" value="{{ old('pai_endereco') }}" placeholder="Rua, Número, Bairro, Cidade">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="bg-light p-3 border rounded mb-3" data-grupo-conjunto="Preencha todos os dados deste responsável ou deixe o bloco inteiro em branco.">
                                        <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-people-fill me-1"></i> Outro Familiar / Responsável</h6>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-medium small" for="campo-outro-nome">Nome Completo</label>
                                                <input id="campo-outro-nome" type="text" class="form-control filtro-nome val-nome" name="outro_nome" value="{{ old('outro_nome') }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-medium small" for="outro-vinculo">Vínculo</label>
                                                {{-- Sugestões, não lista fechada: o parentesco varia demais
                                                     (avó materna, padrinho, vizinha que cuidava) para caber
                                                     numa lista sem perder a informação. --}}
                                                <input type="text" class="form-control filtro-texto" id="outro-vinculo" list="vinculos-familiares" name="outro_vinculo" value="{{ old('outro_vinculo') }}" placeholder="Selecione ou descreva">
                                                <datalist id="vinculos-familiares">
                                                    <option value="Avó materna">
                                                    <option value="Avó paterna">
                                                    <option value="Avô materno">
                                                    <option value="Avô paterno">
                                                    <option value="Tia">
                                                    <option value="Tio">
                                                    <option value="Irmã">
                                                    <option value="Irmão">
                                                    <option value="Madrinha">
                                                    <option value="Padrinho">
                                                    <option value="Madrasta">
                                                    <option value="Padrasto">
                                                </datalist>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-medium small" for="campo-outro-telefone">Telefone / Celular</label>
                                                <input id="campo-outro-telefone" type="text" class="form-control mascara-telefone val-telefone" name="outro_telefone" value="{{ old('outro_telefone') }}" placeholder="(00) 00000-0000" maxlength="15">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-medium small" for="campo-outro-endereco">Endereço Completo</label>
                                                <input id="campo-outro-endereco" type="text" class="form-control filtro-texto" name="outro_endereco" value="{{ old('outro_endereco') }}" placeholder="Rua, Número, Bairro, Cidade">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary" onclick="avancarAba('bloco2-tab')">Voltar</button>
                                        <button type="button" class="btn btn-primary" onclick="avancarAba('bloco4-tab')">Próxima Etapa</button>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="bloco4" role="tabpanel" tabindex="0">
                                    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                                        <h5 class="fw-bold text-dark mb-0">Documentação e Contas Entregues</h5>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm align-middle mb-4">
                                            <thead class="table-light">
                                                <tr>
                                                    <th scope="col" style="width: 5%;" class="text-center">Entregue</th>
                                                    <th scope="col" style="width: 35%;">Tipo de Documento</th>
                                                    <th scope="col" style="width: 60%;">Número / Observação</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[certidao_nascimento][entregue]" value="1" @checked(old("documentos.certidao_nascimento.entregue"))></div></td>
                                                    <td class="fw-medium small">Certidão de Nascimento</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-texto" name="documentos[certidao_nascimento][observacao]" value="{{ old('documentos.certidao_nascimento.observacao') }}" placeholder="Livro, Folha, Termo ou Matrícula" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[rg][entregue]" value="1" @checked(old("documentos.rg.entregue"))></div></td>
                                                    <td class="fw-medium small">Carteira de Identidade (RG)</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-texto" name="documentos[rg][observacao]" value="{{ old('documentos.rg.observacao') }}" placeholder="Número e Órgão Emissor" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[cpf][entregue]" value="1" @checked(old("documentos.cpf.entregue"))></div></td>
                                                    <td class="fw-medium small">CPF</td>
                                                    <td><input type="text" class="form-control form-control-sm mascara-cpf val-cpf" name="documentos[cpf][observacao]" value="{{ old('documentos.cpf.observacao') }}" placeholder="000.000.000-00" maxlength="14" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[cartao_sus][entregue]" value="1" @checked(old("documentos.cartao_sus.entregue"))></div></td>
                                                    <td class="fw-medium small">Cartão SUS</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-numero val-sus" name="documentos[cartao_sus][observacao]" value="{{ old('documentos.cartao_sus.observacao') }}" placeholder="Número do Cartão (15 dígitos)" maxlength="15" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[cartao_vacina][entregue]" value="1" @checked(old("documentos.cartao_vacina.entregue"))></div></td>
                                                    <td class="fw-medium small">Cartão de Vacina</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-texto" name="documentos[cartao_vacina][observacao]" value="{{ old('documentos.cartao_vacina.observacao') }}" placeholder="Observações (Ex: Retido pela mãe, Incompleto)" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[bolsa_familia][entregue]" value="1" @checked(old("documentos.bolsa_familia.entregue"))></div></td>
                                                    <td class="fw-medium small">Cartão Bolsa Família</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-numero val-nis" name="documentos[bolsa_familia][observacao]" value="{{ old('documentos.bolsa_familia.observacao') }}" placeholder="NIS" maxlength="11" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[ctps][entregue]" value="1" @checked(old("documentos.ctps.entregue"))></div></td>
                                                    <td class="fw-medium small">CTPS (Carteira de Trabalho)</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-texto" name="documentos[ctps][observacao]" value="{{ old('documentos.ctps.observacao') }}" placeholder="Número e Série" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[titulo_eleitor][entregue]" value="1" @checked(old("documentos.titulo_eleitor.entregue"))></div></td>
                                                    <td class="fw-medium small">Título de Eleitor</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-numero val-titulo" name="documentos[titulo_eleitor][observacao]" value="{{ old('documentos.titulo_eleitor.observacao') }}" placeholder="Número" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[certidao_casamento][entregue]" value="1" @checked(old("documentos.certidao_casamento.entregue"))></div></td>
                                                    <td class="fw-medium small">Certidão de Casamento</td>
                                                    <td><input type="text" class="form-control form-control-sm filtro-texto" name="documentos[certidao_casamento][observacao]" value="{{ old('documentos.certidao_casamento.observacao') }}" data-requer-se-marcado></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-center"><div class="form-check d-flex justify-content-center m-0"><input class="form-check-input" type="checkbox" name="documentos[outros][entregue]" value="1" @checked(old("documentos.outros.entregue"))></div></td>
                                                    <td class="fw-medium small text-primary">Contas, Redes e Outros</td>
                                                    <td><input type="text" class="form-control form-control-sm" name="documentos[outros][observacao]" value="{{ old('documentos.outros.observacao') }}" placeholder="E-mail, Redes Sociais, Cartão Bancário" data-requer-se-marcado></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-outline-secondary" onclick="avancarAba('bloco3-tab')">Voltar</button>
                                        <button type="submit" class="btn btn-success fw-bold shadow-sm">Salvar</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            @endif
        </main>
    </div>

    <footer class="py-1 text-center text-muted border-top bg-white mt-auto small d-print-none">
        <div class="container">
            <span><strong>Domus</strong> — Sistema de Gestão de Acolhimento</span>
            <div class="mt-0 text-secondary" style="font-size: 0.75rem;">
                Desenvolvido por estudantes do <strong>IFRS Campus Erechim</strong>: Anael, Jenyfer e Lucas
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
