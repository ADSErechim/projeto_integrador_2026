// MENU DE ACESSIBILIDADE
// Liga os controles do modal (partials/acessibilidade) aos atributos do <html>
// que o CSS lê. A aplicação inicial, antes da pintura, fica em
// partials/acessibilidade-inicial; os dois usam a mesma chave e o mesmo formato.

const CHAVE = 'domus.acessibilidade';
const TAMANHOS = ['padrao', 'grande', 'maior', 'maxima'];

/**
 * Preferências salvas neste navegador. Valor desconhecido ou armazenamento
 * indisponível voltam ao padrão, para nunca deixar a página num estado que o
 * menu não consegue desfazer.
 *
 * @returns {{fonte: string, contraste: 'normal'|'alto'}}
 */
function lerPreferencias() {
    try {
        const salvas = JSON.parse(localStorage.getItem(CHAVE) || '{}');
        return {
            fonte: TAMANHOS.includes(salvas.fonte) ? salvas.fonte : 'padrao',
            contraste: salvas.contraste === 'alto' ? 'alto' : 'normal',
        };
    } catch {
        return { fonte: 'padrao', contraste: 'normal' };
    }
}

/** Grava as preferências no navegador; vale para o dispositivo, não para a conta. */
function salvar(preferencias) {
    try {
        localStorage.setItem(CHAVE, JSON.stringify(preferencias));
    } catch {
        // Armazenamento bloqueado: o ajuste vale só nesta página.
    }
}

/**
 * Aplica as preferências como atributos do <html> (data-fonte,
 * data-contraste), que o style.css usa para redimensionar e trocar as cores.
 * O padrão é a ausência do atributo.
 */
function aplicar({ fonte, contraste }) {
    const raiz = document.documentElement;

    if (fonte === 'padrao') {
        raiz.removeAttribute('data-fonte');
    } else {
        raiz.setAttribute('data-fonte', fonte);
    }

    if (contraste === 'alto') {
        raiz.setAttribute('data-contraste', 'alto');
    } else {
        raiz.removeAttribute('data-contraste');
    }
}

/** Marca no menu as opções que estão em vigor. */
function sincronizarControles(menu, { fonte, contraste }) {
    const radio = menu.querySelector(`input[name="acessibilidade-fonte"][value="${fonte}"]`);
    if (radio) radio.checked = true;

    const chave = menu.querySelector('#acessibilidade-contraste');
    if (chave) chave.checked = contraste === 'alto';
}

document.addEventListener('DOMContentLoaded', () => {
    const menu = document.querySelector('[data-acessibilidade]');
    if (!menu) return;

    // O partial é incluído no cabeçalho, que é sticky-top e por isso cria um
    // contexto de empilhamento próprio (z-index 1020). Lá dentro, o modal
    // fica abaixo do fundo escurecido, que o Bootstrap anexa ao <body>
    // (z-index 1050): a tela escurece e nenhum clique chega ao menu, nem
    // para fechá-lo. Movido para o <body>, o modal fica acima do fundo.
    if (menu.parentElement !== document.body) {
        document.body.appendChild(menu);
    }

    let preferencias = lerPreferencias();
    sincronizarControles(menu, preferencias);

    const atualizar = (mudanca) => {
        preferencias = { ...preferencias, ...mudanca };
        aplicar(preferencias);
        salvar(preferencias);
    };

    menu.querySelectorAll('input[name="acessibilidade-fonte"]').forEach((radio) => {
        radio.addEventListener('change', () => atualizar({ fonte: radio.value }));
    });

    menu.querySelector('#acessibilidade-contraste')?.addEventListener('change', (evento) => {
        atualizar({ contraste: evento.target.checked ? 'alto' : 'normal' });
    });

    menu.querySelector('[data-acessibilidade-restaurar]')?.addEventListener('click', () => {
        atualizar({ fonte: 'padrao', contraste: 'normal' });
        sincronizarControles(menu, preferencias);
    });
});
