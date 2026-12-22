/**
 * Formata dígitos como CPF: 000.000.000-00. Ignora o que não for dígito e
 * corta no 11º.
 *
 * @param {string} valor
 * @returns {string}
 */
export function formatarCpf(valor) {
    const digitos = String(valor ?? '').replace(/\D/g, '').slice(0, 11);

    return digitos
        .replace(/^(\d{3})(\d)/, '$1.$2')
        .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
        .replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
}

/**
 * Máscara de CPF para o x-ui.cpf. Mantém o cursor depois do mesmo dígito em
 * que ele estava, para que editar no meio do número não o jogue para o fim.
 */
export function mascaraCpf() {
    return {
        init() {
            this.$el.value = formatarCpf(this.$el.value);
        },

        formatar(evento) {
            const campo = evento.target;
            const cursor = campo.selectionStart ?? campo.value.length;
            const digitosAntes = campo.value.slice(0, cursor).replace(/\D/g, '').length;
            const formatado = formatarCpf(campo.value);

            if (formatado === campo.value) {
                return;
            }

            campo.value = formatado;

            let posicao = 0;
            let digitos = 0;

            while (posicao < formatado.length && digitos < digitosAntes) {
                if (/\d/.test(formatado[posicao])) {
                    digitos++;
                }
                posicao++;
            }

            campo.setSelectionRange(posicao, posicao);
        },
    };
}
