import './validacao.js';
import './acessibilidade.js';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';


// BOOTSTRAP
// Usa o Bootstrap global, carregado pela CDN no fim de cada página, e não um
// "import from 'bootstrap'". Com os dois carregados, cada biblioteca registra
// os próprios cliques: o menu lateral abre e fecha no mesmo clique, modais e
// dropdowns disparam duas vezes e as abas ficam com duas instâncias. O módulo
// roda depois dos scripts comuns da página, então o global já existe.
const { Dropdown, Tab } = window.bootstrap ?? {};

// NAVEGAÇÃO ENTRE AS ABAS (Ficha de Acolhimento)
function avancarAba(abaDestinoId) {
    const triggerEl = document.querySelector('#' + abaDestinoId);

    if (triggerEl && Tab) {
        // Usa a API oficial do Bootstrap 5 para trocar a aba de forma limpa
        const tabInstance = Tab.getOrCreateInstance(triggerEl);
        tabInstance.show();

        // Rola a tela suavemente para o topo do formulário
        document.querySelector('.nav-tabs').scrollIntoView({ behavior: 'smooth' });
    } else {
        console.error("Erro: Não encontrei a aba com o ID: " + abaDestinoId);
    }
}
// As views chamam avancarAba() em onclick inline; como este arquivo é um
// módulo ES, a função precisa ser publicada explicitamente no escopo global.
window.avancarAba = avancarAba;

// MÁSCARAS APLICADAS NA DIGITAÇÃO, pela classe mascara-* do campo
document.addEventListener('input', function (e) {
    if (e.target.classList.contains('mascara-altura')) {
        let v = e.target.value.replace(/\D/g, '');

        if (v.length > 3) v = v.substring(0, 3); // Limite de 3 dígitos

        // Coloca o ponto logo após o primeiro dígito
        if (v.length > 1) {
            v = v.replace(/^(\d{1})(\d)/, '$1.$2');
        }
        e.target.value = v;
    }
    if (e.target.classList.contains('mascara-peso')) {
        let v = e.target.value.replace(/\D/g, '');

        if (v.length > 4) v = v.substring(0, 4); // Limite de 4 dígitos

        if (v.length > 1) {
            v = v.replace(/(\d)(\d{1})$/, '$1.$2');
        }
        e.target.value = v;
    }

    // Número de processo no padrão CNJ: NNNNNNN-DD.AAAA.J.TR.OOOO
    if (e.target.classList.contains('mascara-processo')) {
        let v = e.target.value.replace(/\D/g, '');

        if (v.length > 20) v = v.substring(0, 20);

        // Aplica a formatação em cascata, um separador por vez
        v = v.replace(/(\d{7})(\d)/, '$1-$2');
        v = v.replace(/(\d{7}-\d{2})(\d)/, '$1.$2');
        v = v.replace(/(\d{7}-\d{2}\.\d{4})(\d)/, '$1.$2');
        v = v.replace(/(\d{7}-\d{2}\.\d{4}\.\d)(\d)/, '$1.$2');
        v = v.replace(/(\d{7}-\d{2}\.\d{4}\.\d\.\d{2})(\d)/, '$1.$2');

        e.target.value = v;
    }
    if (e.target.classList.contains('mascara-cpf')) {
        let v = e.target.value.replace(/\D/g, '');
        if (v.length > 11) v = v.substring(0, 11);

        v = v.replace(/(\d{3})(\d)/, '$1.$2');
        v = v.replace(/(\d{3})(\d)/, '$1.$2');
        v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        e.target.value = v;
    }
    if (e.target.classList.contains('mascara-telefone')) {
        let v = e.target.value.replace(/\D/g, '');
        if (v.length > 11) v = v.substring(0, 11);

        v = v.replace(/^(\d{2})(\d)/g, '($1) $2');
        v = v.replace(/(\d)(\d{4})$/, '$1-$2');
        e.target.value = v;
    }
});

// Busca o nome após a máscara de CPF ser aplicada e descarta respostas antigas.
document.addEventListener('DOMContentLoaded', function () {
    const cpfInput = document.querySelector('[data-acolhido-lookup]');
    const nomeInput = document.getElementById('acolhido-nome');
    const status = document.getElementById('acolhido-lookup-status');

    if (!cpfInput || !nomeInput || !status) return;

    let timer;
    let controller;

    const localizarAcolhido = async () => {
        const cpf = cpfInput.value.trim();
        const digitos = cpf.replace(/\D/g, '');
        nomeInput.value = '';

        if (digitos.length !== 11) {
            status.textContent = '';
            return;
        }

        controller?.abort();
        controller = new AbortController();
        status.textContent = 'Consultando CPF...';

        const url = new URL(cpfInput.dataset.acolhidoLookup, window.location.origin);
        url.searchParams.set('cpf', cpf);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const resultado = await response.json();

            if (!response.ok) {
                status.textContent = resultado.message || 'Acolhido não encontrado.';
                return;
            }

            nomeInput.value = resultado.nome;
            status.textContent = 'Acolhido localizado.';
        } catch (erro) {
            if (erro.name !== 'AbortError') {
                status.textContent = 'Não foi possível consultar o CPF.';
            }
        }
    };

    cpfInput.addEventListener('input', () => {
        clearTimeout(timer);
        controller?.abort();
        nomeInput.value = '';

        if (cpfInput.value.replace(/\D/g, '').length !== 11) {
            status.textContent = '';
            return;
        }

        timer = setTimeout(localizarAcolhido, 300);
    });

    if (cpfInput.value.trim()) localizarAcolhido();
});

// NOTIFICAÇÕES E EDITOR DE TEXTO RICO (Quill)
// O menu lateral não precisa de script: abre e fecha pelo Collapse do
// Bootstrap (data-bs-toggle no botão do cabeçalho).
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-notification-dropdown]').forEach(function (button) {
        if (!Dropdown) return;
        const dropdown = Dropdown.getOrCreateInstance(button);
        button.addEventListener('click', function (event) {
            event.preventDefault();
            dropdown.toggle();
        });
    });

    document.querySelectorAll('[data-rich-text-editor]').forEach(function (editor) {
        const field = editor.closest('.rich-text-field');
        const source = field?.querySelector('[data-rich-text-source]');
        if (!source) throw new Error('O editor de texto precisa de um campo de envio associado.');

        const toolbar = document.createElement('div');
        toolbar.innerHTML = `
            <span class="ql-formats">
                <select class="ql-header" aria-label="Estilo do parágrafo">
                    <option selected></option>
                    <option value="2">Título</option>
                    <option value="3">Subtítulo</option>
                </select>
            </span>
            <span class="ql-formats">
                <button type="button" class="ql-bold" aria-label="Negrito" title="Negrito"></button>
                <button type="button" class="ql-italic" aria-label="Itálico" title="Itálico"></button>
                <button type="button" class="ql-underline" aria-label="Sublinhado" title="Sublinhado"></button>
            </span>
            <span class="ql-formats">
                <button type="button" class="ql-list" value="bullet" aria-label="Lista com marcadores" title="Lista com marcadores"></button>
                <button type="button" class="ql-list" value="ordered" aria-label="Lista numerada" title="Lista numerada"></button>
                <button type="button" class="ql-indent" value="-1" aria-label="Diminuir recuo" title="Diminuir recuo"></button>
                <button type="button" class="ql-indent" value="+1" aria-label="Aumentar recuo" title="Aumentar recuo"></button>
                <button type="button" class="ql-blockquote" aria-label="Citação" title="Citação"></button>
            </span>
            <span class="ql-formats">
                <button type="button" class="ql-clean" aria-label="Remover formatação" title="Remover formatação"></button>
            </span>
            <span class="ql-formats">
                <button type="button" class="ql-undo" aria-label="Desfazer" title="Desfazer">Desfazer</button>
                <button type="button" class="ql-redo" aria-label="Refazer" title="Refazer">Refazer</button>
            </span>
        `;
        editor.parentNode.insertBefore(toolbar, editor);

        const quill = new Quill(editor, {
            theme: 'snow',
            placeholder: editor.dataset.placeholder || 'Digite o texto...',
            modules: {
                toolbar: {
                    container: toolbar,
                    handlers: {
                        undo() {
                            this.quill.history.undo();
                        },
                        redo() {
                            this.quill.history.redo();
                        },
                    },
                },
                history: {
                    delay: 1000,
                    maxStack: 100,
                    userOnly: true,
                },
                keyboard: {
                    bindings: {
                        richTextIndent: {
                            key: 'Tab',
                            handler() {
                                this.quill.format('indent', '+1', Quill.sources.USER);
                                return false;
                            },
                        },
                        richTextOutdent: {
                            key: 'Tab',
                            shiftKey: true,
                            handler() {
                                this.quill.format('indent', '-1', Quill.sources.USER);
                                return false;
                            },
                        },
                    },
                },
            },
        });

        const htmlInicial = source.dataset.richTextInitial || source.value;
        if (htmlInicial.trim()) {
            quill.clipboard.dangerouslyPasteHTML(htmlInicial, 'silent');
        }

        const atualizarFonte = function () {
            source.value = quill.root.innerHTML;
            source.dataset.richTextPlain = quill.getText().replace(/\n$/, '');
            source.dispatchEvent(new Event('input', { bubbles: true }));
        };

        quill.on('text-change', atualizarFonte);
        source.addEventListener('restore-rich-text', function () {
            quill.clipboard.dangerouslyPasteHTML(source.value || '', 'silent');
            atualizarFonte();
        });
        let valorAoFocar = '';
        quill.root.addEventListener('focus', function () {
            valorAoFocar = source.value;
        });
        quill.root.addEventListener('blur', function () {
            if (source.value !== valorAoFocar) {
                source.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        atualizarFonte();
        field.classList.add('rich-text-enhanced');
        quill.root.setAttribute('aria-multiline', 'true');

        // O rótulo aponta para o campo de envio (id-source), que é o elemento
        // rotulável e o que sobra se o editor não carregar; aceita também o id
        // do próprio editor.
        const label = [...document.querySelectorAll('label[for]')]
            .find((item) => item.htmlFor === source.id || item.htmlFor === editor.id);
        if (label) {
            if (!label.id) label.id = `${editor.id}-label`;
            quill.root.setAttribute('aria-labelledby', label.id);
            label.addEventListener('click', () => quill.focus());
        } else {
            quill.root.setAttribute('aria-label', 'Texto formatado');
        }

        const linhas = Number(editor.dataset.richTextRows || 4);
        quill.root.style.minHeight = `${Math.max(3, linhas) * 1.5}em`;
    });
});