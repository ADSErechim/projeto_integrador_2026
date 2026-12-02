{{-- Confirmação em modal do resultado de uma operação.

     Existe porque o alerta em linha passa despercebido: quem acabou de
     desativar um colaborador precisa de certeza do que aconteceu, e um aviso
     discreto no topo da página não dá essa certeza. O modal exige um clique
     para sair, o que transforma a leitura num ato deliberado.

     O alerta em linha é mantido junto, de propósito: ele permanece na tela
     depois que o modal é fechado, servindo de registro do que ocorreu, e é o
     que aparece caso o JavaScript falhe.

     Uso: @include('partials.modal-status') logo após a abertura do conteúdo.
     Opcionalmente, @include('partials.modal-status', ['titulo' => '...']).
--}}
@if (session('status'))
    <div class="modal fade" id="modalStatus" tabindex="-1" aria-labelledby="modalStatusTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 2.5rem;" aria-hidden="true"></i>
                    <h5 class="fw-bold text-dark mt-3 mb-2" id="modalStatusTitulo">
                        {{ $titulo ?? 'Operação concluída' }}
                    </h5>
                    <p class="text-secondary mb-0">{{ session('status') }}</p>
                </div>
                <div class="modal-footer border-top-0 justify-content-center pb-4 pt-0">
                    <button type="button" class="btn btn-primary px-4" data-bs-dismiss="modal" autofocus>Entendi</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // O bundle do Bootstrap é carregado por <script> comum no fim do body,
        // logo já executou quando este evento dispara.
        document.addEventListener('DOMContentLoaded', function () {
            const elemento = document.getElementById('modalStatus');

            if (elemento && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(elemento).show();
            }
        });
    </script>
@endif
