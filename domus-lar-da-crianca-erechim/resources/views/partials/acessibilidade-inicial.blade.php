{{-- Aplica as preferências de acessibilidade salvas antes da primeira pintura.

     Fica em linha no <head>, e não no script.js: o módulo do Vite carrega
     depois do CSS, e a página apareceria por um instante no tamanho e nas
     cores padrão antes de mudar — exatamente o que incomoda quem precisa do
     ajuste. Ver resources/js/acessibilidade.js, que mantém o mesmo formato.

     As preferências ficam no navegador (localStorage): valem para o
     dispositivo, inclusive na tela de login, antes de saber quem é o usuário. --}}
<script>
    (function () {
        try {
            var preferencias = JSON.parse(localStorage.getItem('domus.acessibilidade') || '{}');
            var raiz = document.documentElement;
            if (['grande', 'maior', 'maxima'].indexOf(preferencias.fonte) !== -1) {
                raiz.setAttribute('data-fonte', preferencias.fonte);
            }
            if (preferencias.contraste === 'alto') {
                raiz.setAttribute('data-contraste', 'alto');
            }
        } catch (erro) {
            // Navegação privada ou armazenamento bloqueado: segue no padrão.
        }
    })();
</script>
