{{-- Botão e menu de acessibilidade, presentes em todas as telas.

     Recebe:
       $flutuante bool (opcional) — telas sem cabeçalho (login, troca de
                  senha) usam o botão fixo no canto superior direito.

     As mudanças valem na hora, sem botão de salvar: quem precisa de fonte
     maior não deve ter de ler o menu na fonte pequena para confirmar. O
     comportamento está em resources/js/acessibilidade.js. --}}
@php
    $flutuante = $flutuante ?? false;
    $tamanhos = [
        'padrao' => ['rotulo' => 'Padrão', 'amostra' => '1rem'],
        'grande' => ['rotulo' => 'Grande', 'amostra' => '1.125rem'],
        'maior' => ['rotulo' => 'Maior', 'amostra' => '1.25rem'],
        'maxima' => ['rotulo' => 'Máxima', 'amostra' => '1.5rem'],
    ];
@endphp

<button
    type="button"
    class="btn btn-outline-secondary btn-sm d-print-none {{ $flutuante ? 'acessibilidade-flutuante bg-white' : 'me-1' }}"
    data-bs-toggle="modal"
    data-bs-target="#modalAcessibilidade"
    aria-haspopup="dialog"
>
    <i class="bi bi-universal-access" aria-hidden="true"></i>
    <span class="{{ $flutuante ? '' : 'd-none d-md-inline' }} ms-1">Acessibilidade</span>
</button>

{{-- O modal é renderizado aqui, junto do botão, mas resources/js/acessibilidade.js
     o move para o <body> ao carregar: dentro do cabeçalho sticky ele fica
     abaixo do fundo escurecido e a tela trava. --}}
<div class="modal fade" id="modalAcessibilidade" tabindex="-1" aria-labelledby="modalAcessibilidadeTitulo" aria-hidden="true" data-acessibilidade>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="modalAcessibilidadeTitulo">
                    <i class="bi bi-universal-access me-1" aria-hidden="true"></i>Acessibilidade
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <fieldset class="mb-4">
                    <legend class="form-label fs-6 mb-2">Tamanho do texto</legend>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($tamanhos as $valor => $tamanho)
                            <input type="radio" class="btn-check" name="acessibilidade-fonte" id="acessibilidade-fonte-{{ $valor }}" value="{{ $valor }}" autocomplete="off" @checked($valor === 'padrao')>
                            <label class="btn btn-outline-secondary d-flex flex-column align-items-center px-3" for="acessibilidade-fonte-{{ $valor }}">
                                <span class="fw-bold lh-1" style="font-size: {{ $tamanho['amostra'] }};" aria-hidden="true">A</span>
                                <span class="small mt-1">{{ $tamanho['rotulo'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="acessibilidade-contraste" aria-describedby="acessibilidade-contraste-ajuda">
                    <label class="form-check-label fw-semibold" for="acessibilidade-contraste">Alto contraste</label>
                    <div class="form-text" id="acessibilidade-contraste-ajuda">Fundo preto, texto branco e destaques em amarelo.</div>
                </div>

                <p class="form-text mt-4 mb-0">As preferências ficam salvas neste navegador e valem em todas as telas.</p>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary" data-acessibilidade-restaurar>Restaurar padrão</button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Concluir</button>
            </div>
        </div>
    </div>
</div>
