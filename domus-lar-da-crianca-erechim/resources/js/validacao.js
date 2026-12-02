/**
 * VALIDAÇÃO DOS FORMULÁRIOS NO NAVEGADOR
 *
 * Avisa o erro ao lado do campo antes do envio, para que a equipe não perca
 * uma viagem ao servidor por um CPF incompleto. NÃO substitui a validação
 * do servidor (controllers e lang/pt_BR/validation.php): as regras daqui
 * espelham as de lá, e qualquer mudança precisa ser feita nos dois lados.
 *
 * Só age em formulários marcados com `novalidate`, que desliga a validação
 * nativa do navegador para que as mensagens sejam as deste arquivo, em
 * português e no mesmo estilo.
 *
 * Contrato com as views — o que cada marcação ativa:
 *
 *   Filtros (limpam a digitação, sem mensagem de erro)
 *     .filtro-nome     só letras, espaço, apóstrofo e hífen
 *     .filtro-texto    letras, números e pontuação comum
 *     .filtro-numero   só dígitos
 *
 *   Regras (mensagem de erro no envio)
 *     required, data-rich-text-required   campo obrigatório
 *     .val-nome          nome com ao menos duas letras
 *     .val-cpf           CPF com dígitos verificadores válidos
 *     .val-telefone      DDD + número (10 ou 11 dígitos)
 *     .val-data-passada  data não futura
 *     .val-nascimento    não futura e até 18 anos (acolhimento de menores)
 *     .val-peso          1 a 150 kg      (mesma faixa do AcolhimentoController)
 *     .val-altura        0,30 a 2,50 m   (mesma faixa do AcolhimentoController)
 *     .val-processo      número de processo CNJ, 20 dígitos
 *     .val-sus           cartão SUS, 15 dígitos
 *     .val-nis           NIS, 11 dígitos
 *     .val-titulo        título de eleitor, 12 dígitos
 *     .val-senha         ao menos 8 caracteres
 *     data-confirma="#id"     igual ao campo indicado (confirmação de senha)
 *     data-min-texto="N"      texto com ao menos N caracteres visíveis
 *     data-max-texto="N"      texto com no máximo N caracteres visíveis
 *     data-requer-se-marcado  obrigatório só quando o checkbox da mesma
 *                             linha (<tr>) está marcado — documentação
 *                             entregue na ficha de acolhimento
 *
 *   Grupos (no elemento que envolve os campos; o valor é a mensagem)
 *     data-grupo-conjunto="..."  tudo preenchido ou tudo em branco
 *                                (dados do pai, de outro responsável)
 *
 *   Idade calculada
 *     data-idade-de="nome"  campo de leitura que mostra a idade a partir do
 *                           campo de data com esse name
 *
 * Campos de texto rico (Quill) são validados pelo texto visível, que o
 * script.js publica em data-rich-text-plain, e não pelo HTML gravado.
 */

// CONJUNTOS DE CARACTERES
const SO_DIGITOS = /\D/g;
const FORA_DE_NOME = /[^A-Za-zÀ-ÖØ-öø-ÿ '\-]/g;
const FORA_DE_TEXTO = /[^A-Za-zÀ-ÖØ-öø-ÿ0-9 '\-.,:;/()º°ª#\r\n]/g;

/** Só os dígitos do valor; vazio para nulo. */
const digitos = (valor) => (valor || '').replace(SO_DIGITOS, '');
/** True se houver ao menos uma letra, acentuada ou não. */
const temLetra = (valor) => /[A-Za-zÀ-ÖØ-öø-ÿ]/.test(valor || '');

/**
 * Remove a pontuação aceita no CPF (ponto, hífen, espaço).
 *
 * Qualquer outro caractere invalida o valor inteiro, em vez de ser
 * descartado: "123a456" não pode virar "123456". Mesma regra de
 * App\Support\Cpf::normalizar().
 *
 * @param {string|null} valor
 * @returns {string} Só dígitos, ou '' se havia caractere não permitido.
 */
export function normalizarCpf(valor) {
    const semPontuacao = (valor || '').replace(/[.\-\s]/g, '');

    return /\D/.test(semPontuacao) ? '' : semPontuacao;
}

/**
 * Confere tamanho e dígitos verificadores do CPF. Sequências repetidas
 * (111.111.111-11) passam no cálculo, mas não são CPF de ninguém.
 * Mesmo algoritmo de App\Support\Cpf::ehValido().
 *
 * @param {string|null} valor Com ou sem pontuação.
 * @returns {boolean}
 */
export function cpfValido(valor) {
    const cpf = normalizarCpf(valor);

    if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) {
        return false;
    }

    for (let tamanho = 9; tamanho <= 10; tamanho++) {
        let soma = 0;
        for (let indice = 0; indice < tamanho; indice++) {
            soma += Number(cpf[indice]) * (tamanho + 1 - indice);
        }
        const resto = soma % 11;
        const digitoEsperado = resto < 2 ? 0 : 11 - resto;

        if (Number(cpf[tamanho]) !== digitoEsperado) {
            return false;
        }
    }

    return true;
}

// DATAS
/** Hoje em Y-m-d, comparável como texto com o valor de um <input type="date">. */
const hojeISO = () => new Date().toISOString().slice(0, 10);

/**
 * Idade em anos completos na data de hoje.
 *
 * @param {string} dataISO Data de nascimento no formato Y-m-d.
 * @returns {number|null} Nulo para data vazia ou inválida.
 */
export function idadeEmAnos(dataISO) {
    if (!dataISO) return null;

    const nascimento = new Date(dataISO + 'T00:00:00');
    if (Number.isNaN(nascimento.getTime())) return null;

    const hoje = new Date();
    let idade = hoje.getFullYear() - nascimento.getFullYear();
    const mes = hoje.getMonth() - nascimento.getMonth();

    if (mes < 0 || (mes === 0 && hoje.getDate() < nascimento.getDate())) {
        idade--;
    }

    return idade;
}

/**
 * Idade por extenso, em anos ou em meses.
 *
 * Bebês são acolhidos com poucas semanas de vida, e exibir "0" para eles
 * parece erro de cálculo. Abaixo de um ano a idade é dada em meses — mesma
 * regra de App\Support\FormatoDocumento::idade() nos PDFs.
 *
 * @param {string} dataISO Data de nascimento no formato Y-m-d.
 * @returns {string} "3 anos", "5 meses", "menos de 1 mês" ou '' se inválida.
 */
export function idadePorExtenso(dataISO) {
    const anos = idadeEmAnos(dataISO);
    if (anos === null || anos < 0) return '';

    if (anos >= 1) {
        return anos === 1 ? '1 ano' : `${anos} anos`;
    }

    const nascimento = new Date(dataISO + 'T00:00:00');
    const hoje = new Date();

    let meses = (hoje.getFullYear() - nascimento.getFullYear()) * 12
        + (hoje.getMonth() - nascimento.getMonth());

    // O mês só se completa no dia correspondente.
    if (hoje.getDate() < nascimento.getDate()) meses--;

    if (meses <= 0) return 'menos de 1 mês';

    return meses === 1 ? '1 mês' : `${meses} meses`;
}

// MENSAGENS NA TELA
/**
 * Elemento depois do qual a mensagem de erro é inserida. Num input-group ou
 * num checkbox, inserir logo após o campo quebraria o layout do Bootstrap;
 * no texto rico, o campo real está escondido e o que se vê é o editor.
 *
 * @param {HTMLElement} campo
 * @returns {HTMLElement}
 */
function ancoraDoCampo(campo) {
    if (campo.hasAttribute('data-rich-text-source')) {
        return campo.closest('.rich-text-field') || campo;
    }

    return campo.closest('.input-group') || campo.closest('.form-check') || campo;
}

/** Remove a marcação de erro e a mensagem criada por marcarErro(). */
function limparErro(campo) {
    campo.classList.remove('is-invalid');

    const ancora = ancoraDoCampo(campo);
    if (campo.hasAttribute('data-rich-text-source')) {
        ancora.classList.remove('is-invalid');
        ancora.querySelector('.ql-container')?.classList.remove('is-invalid');
    }
    const existente = ancora.parentElement?.querySelector(':scope > .feedback-js');
    if (existente) existente.remove();
}

/**
 * Marca o campo como inválido e mostra a mensagem logo abaixo, reusando o
 * aviso se ele já existir. A classe feedback-js identifica os avisos criados
 * por este script, para que limparErro() remova só eles.
 *
 * @param {HTMLElement} campo
 * @param {string} mensagem
 */
function marcarErro(campo, mensagem) {
    campo.classList.add('is-invalid');

    const ancora = ancoraDoCampo(campo);
    if (campo.hasAttribute('data-rich-text-source')) {
        ancora.classList.add('is-invalid');
        ancora.querySelector('.ql-container')?.classList.add('is-invalid');
    }
    let aviso = ancora.parentElement?.querySelector(':scope > .feedback-js');

    if (!aviso) {
        aviso = document.createElement('div');
        aviso.className = 'invalid-feedback d-block feedback-js';
        ancora.insertAdjacentElement('afterend', aviso);
    }

    aviso.textContent = mensagem;
}

// GRUPOS
/**
 * Tudo ou nada: um bloco opcional (dados do pai, outro responsável) pode
 * ficar todo em branco, mas, se começou a ser preenchido, precisa estar
 * completo. Os campos vazios recebem a mensagem de data-grupo-conjunto.
 *
 * @param {HTMLElement} grupo Elemento com data-grupo-conjunto.
 * @returns {boolean} True se o grupo é válido.
 */
function validarGrupoConjunto(grupo) {
    const campos = [...grupo.querySelectorAll('input, select, textarea')];
    const preenchidos = campos.filter((c) => c.value.trim() !== '');

    if (preenchidos.length === 0 || preenchidos.length === campos.length) {
        campos.forEach(limparErro);
        return true;
    }

    const mensagem = grupo.dataset.grupoConjunto;
    campos.forEach((campo) => {
        if (campo.value.trim() === '') marcarErro(campo, mensagem);
        else limparErro(campo);
    });

    return false;
}

// REGRAS POR CAMPO
/**
 * Aplica ao campo as regras declaradas na marcação (ver o cabeçalho) e
 * devolve a primeira mensagem de erro. Campo opcional vazio é sempre válido:
 * as regras de formato só valem para o que foi preenchido.
 *
 * @param {HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement} campo
 * @returns {string} Mensagem de erro, ou '' se o campo é válido.
 */
function erroDoCampo(campo) {
    const textoRico = campo.hasAttribute('data-rich-text-source');
    const valor = textoRico
        ? (campo.dataset.richTextPlain || '').trim()
        : (campo.value || '').trim();
    const classes = campo.classList;

    const exigidoPorCheckbox = campo.hasAttribute('data-requer-se-marcado');
    let exigido = campo.required || campo.hasAttribute('data-rich-text-required');

    if (exigidoPorCheckbox) {
        const caixa = campo.closest('tr')?.querySelector('input[type="checkbox"]');
        exigido = Boolean(caixa && caixa.checked);
    }

    if (valor === '') {
        if (!exigido) return '';
        if (campo.tagName === 'SELECT') return 'Selecione uma opção.';
        if (campo.type === 'date') return 'Informe a data.';
        if (campo.type === 'time') return 'Informe o horário.';
        return exigidoPorCheckbox
            ? 'Documento marcado como entregue: preencha este campo.'
            : 'Este campo é obrigatório.';
    }

    if (classes.contains('val-nome')) {
        if (!temLetra(valor)) return 'Informe um nome válido.';
        if (valor.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ]/g, '').length < 2) return 'Nome muito curto.';
        if (FORA_DE_NOME.test(valor)) {
            // Regex com /g guarda a posição do último teste; sem zerar, a
            // próxima validação começaria do meio do texto.
            FORA_DE_NOME.lastIndex = 0;
            return 'Use apenas letras, espaço, apóstrofo e hífen.';
        }
    }

    if (classes.contains('val-cpf')) {
        const numeros = normalizarCpf(valor);
        if (numeros === '') return 'CPF inválido — use apenas números.';
        if (numeros.length < 11) return 'CPF incompleto — informe os 11 dígitos.';
        if (!cpfValido(numeros)) return 'CPF inválido — confira os dígitos.';
    }

    if (classes.contains('val-telefone')) {
        const numeros = digitos(valor);
        if (numeros.length < 10) return 'Telefone incompleto — informe DDD e número.';
        if (numeros.length > 11) return 'Telefone com dígitos demais.';
    }

    if (classes.contains('val-data-passada') && valor > hojeISO()) {
        return 'A data não pode ser futura.';
    }

    if (classes.contains('val-nascimento')) {
        if (valor > hojeISO()) return 'A data de nascimento não pode ser futura.';
        const idade = idadeEmAnos(valor);
        if (idade === null) return 'Data de nascimento inválida.';
        // A instituição acolhe crianças e adolescentes (ECA, até 18 anos).
        if (idade > 18) return 'Data de nascimento indica mais de 18 anos.';
    }

    if (classes.contains('val-peso')) {
        const peso = Number(valor.replace(',', '.'));
        if (Number.isNaN(peso) || peso < 1 || peso > 150) return 'Peso fora da faixa esperada (1 a 150 kg).';
    }

    if (classes.contains('val-altura')) {
        const altura = Number(valor.replace(',', '.'));
        if (Number.isNaN(altura) || altura < 0.3 || altura > 2.5) return 'Altura fora da faixa esperada (0,30 a 2,50 m).';
    }

    if (classes.contains('val-processo') && digitos(valor).length !== 20) {
        return 'Número do processo incompleto (20 dígitos).';
    }

    if (classes.contains('val-sus') && digitos(valor).length !== 15) {
        return 'O cartão SUS tem 15 dígitos.';
    }

    if (classes.contains('val-nis') && digitos(valor).length !== 11) {
        return 'O NIS tem 11 dígitos.';
    }

    if (classes.contains('val-titulo') && digitos(valor).length !== 12) {
        return 'O título de eleitor tem 12 dígitos.';
    }

    if (classes.contains('val-senha') && valor.length < 8) {
        return 'A senha precisa ter ao menos 8 caracteres.';
    }

    // Confirmação de senha: compara com o campo apontado em data-confirma.
    const alvoConfirmacao = campo.dataset.confirma;
    if (alvoConfirmacao) {
        const original = document.querySelector(alvoConfirmacao);
        if (original && valor !== original.value.trim()) {
            return 'As senhas não coincidem.';
        }
    }

    // Limites contados sobre o texto visível; no servidor, o equivalente é a
    // regra TextoRicoTamanho.
    const minimo = Number(campo.dataset.minTexto || 0);
    if (minimo > 0 && valor.length < minimo) {
        return `Descreva com mais detalhes (mínimo de ${minimo} caracteres).`;
    }

    const maximo = Number(campo.dataset.maxTexto || 0);
    if (maximo > 0 && valor.length > maximo) {
        return `O texto deve conter no máximo ${maximo} caracteres.`;
    }

    return '';
}

/**
 * Valida o campo e atualiza a mensagem na tela.
 *
 * @returns {boolean} True se o campo é válido.
 */
function validarCampo(campo) {
    const erro = erroDoCampo(campo);

    if (erro) marcarErro(campo, erro);
    else limparErro(campo);

    return erro === '';
}

// IDADE CALCULADA
/**
 * Preenche o campo de leitura da idade a partir da data de nascimento do
 * mesmo formulário. A idade não é enviada: o servidor a recalcula.
 *
 * @param {HTMLInputElement} campoIdade Campo com data-idade-de.
 */
function atualizarIdade(campoIdade) {
    const formulario = campoIdade.closest('form');
    const campoNascimento = formulario?.querySelector(`[name="${campoIdade.dataset.idadeDe}"]`);
    if (!campoNascimento) return;

    campoIdade.value = idadePorExtenso(campoNascimento.value);
}

// APLICAÇÃO
document.addEventListener('DOMContentLoaded', function () {
    // Filtros de digitação: valem em qualquer formulário, com ou sem
    // novalidate, e descartam o caractere no momento em que é digitado.
    document.addEventListener('input', function (e) {
        const campo = e.target;

        if (campo.classList?.contains('filtro-nome')) {
            const limpo = campo.value.replace(FORA_DE_NOME, '');
            if (limpo !== campo.value) campo.value = limpo;
        }

        if (campo.classList?.contains('filtro-texto')) {
            const limpo = campo.value.replace(FORA_DE_TEXTO, '');
            if (limpo !== campo.value) campo.value = limpo;
        }

        if (campo.classList?.contains('filtro-numero')) {
            const limpo = campo.value.replace(SO_DIGITOS, '');
            if (limpo !== campo.value) campo.value = limpo;
        }
    });

    // Mantém a idade sincronizada com a data de nascimento.
    document.querySelectorAll('[data-idade-de]').forEach(function (campoIdade) {
        const formulario = campoIdade.closest('form');
        const campoNascimento = formulario?.querySelector(`[name="${campoIdade.dataset.idadeDe}"]`);

        atualizarIdade(campoIdade);
        campoNascimento?.addEventListener('change', () => atualizarIdade(campoIdade));
        campoNascimento?.addEventListener('input', () => atualizarIdade(campoIdade));
    });

    // Validação no envio. Antes da primeira tentativa o formulário não
    // mostra erro nenhum: acusar campo obrigatório vazio enquanto a pessoa
    // ainda está preenchendo só atrapalha.
    document.querySelectorAll('form[novalidate]').forEach(function (formulario) {
        let jaTentouEnviar = false;

        const camposDe = () => [...formulario.querySelectorAll('input, select, textarea')]
            .filter((c) => c.type !== 'hidden' && c.type !== 'submit' && !c.disabled);

        /**
         * Valida campos soltos e grupos. Campos dentro de um grupo são
         * validados pela regra do grupo, e não um a um.
         *
         * @returns {HTMLElement|null} O primeiro campo inválido, para receber o foco.
         */
        function validarFormulario() {
            let primeiroInvalido = null;

            camposDe().forEach(function (campo) {
                if (campo.closest('[data-grupo-conjunto]')) return;

                if (!validarCampo(campo) && !primeiroInvalido) {
                    primeiroInvalido = campo;
                }
            });

            formulario.querySelectorAll('[data-grupo-conjunto]').forEach(function (grupo) {
                if (!validarGrupoConjunto(grupo) && !primeiroInvalido) {
                    primeiroInvalido = grupo.querySelector('.is-invalid');
                }
            });

            return primeiroInvalido;
        }

        formulario.addEventListener('submit', function (evento) {
            jaTentouEnviar = true;
            const primeiroInvalido = validarFormulario();

            if (!primeiroInvalido) return;

            evento.preventDefault();

            // Se o erro está numa aba fechada, abre a aba antes de focar.
            const painel = primeiroInvalido.closest('.tab-pane');
            if (painel) {
                const gatilho = document.querySelector(`[data-bs-target="#${painel.id}"]`);
                if (gatilho) bootstrap.Tab.getOrCreateInstance(gatilho).show();
            }

            // No texto rico, o foco vai para o editor visível, e não para o
            // campo escondido que guarda o HTML.
            const campoFoco = primeiroInvalido.hasAttribute('data-rich-text-source')
                ? primeiroInvalido.closest('.rich-text-field')?.querySelector('.ql-editor') || primeiroInvalido
                : primeiroInvalido;
            campoFoco.focus({ preventScroll: true });
            campoFoco.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        // Depois da primeira tentativa, o erro some assim que o campo é corrigido.
        formulario.addEventListener('input', function (e) {
            if (!jaTentouEnviar) return;
            const campo = e.target;
            if (campo.closest('[data-grupo-conjunto]')) validarFormulario();
            else validarCampo(campo);
        });

        formulario.addEventListener('change', function (e) {
            if (!jaTentouEnviar) return;
            validarFormulario();
        });
    });
});
