/**
 * Autocomplete do x-ui.autocomplete, no padrão combobox do ARIA 1.2
 * (https://www.w3.org/WAI/ARIA/apg/patterns/combobox/).
 *
 * Teclado: ↓/↑ percorrem as opções, Enter escolhe, Esc fecha (e, com a lista
 * já fechada, limpa o campo), Tab sai sem escolher.
 *
 * As opções vêm de `opcoes` (lista fixa, filtrada aqui) ou de `fonte`, uma URL
 * que recebe ?q=termo e devolve JSON: [{ "value": "1", "label": "Ana" }, ...].
 */

/** Remove acentos e caixa, para "jose" achar "José". */
function normalizar(texto) {
    return String(texto)
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();
}

export function combobox({ id, opcoes = [], fonte = null, valor = '', rotulo = '', minimo = 2, limite = 50 }) {
    return {
        termo: rotulo,
        valor,
        rotuloEscolhido: rotulo,
        resultados: [],
        ativo: -1,
        aberto: false,
        carregando: false,
        anuncio: '',
        requisicao: null,

        /**
         * Com Livewire (x-modelable), o valor pode mudar no servidor, por
         * exemplo ao limpar o formulário. O texto visível acompanha.
         */
        init() {
            this.$watch('valor', (novo) => {
                if (novo === null || novo === '') {
                    this.termo = '';
                    this.rotuloEscolhido = '';

                    return;
                }

                const opcao = opcoes.find((item) => String(item.value) === String(novo));

                if (opcao) {
                    this.termo = opcao.label;
                    this.rotuloEscolhido = opcao.label;
                }
            });
        },

        async buscar() {
            this.ativo = -1;

            if (this.termo === '') {
                this.limpar(false);

                return;
            }

            if (fonte === null) {
                const termo = normalizar(this.termo);
                this.mostrar(opcoes.filter((opcao) => normalizar(opcao.label).includes(termo)).slice(0, limite));

                return;
            }

            if (this.termo.length < minimo) {
                this.fechar();
                this.anuncio = `Digite pelo menos ${minimo} caracteres para buscar.`;

                return;
            }

            this.requisicao?.abort();
            this.requisicao = new AbortController();
            this.carregando = true;

            try {
                const url = new URL(fonte, window.location.href);
                url.searchParams.set('q', this.termo);
                const resposta = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: this.requisicao.signal,
                });

                if (!resposta.ok) {
                    throw new Error(`HTTP ${resposta.status}`);
                }

                this.mostrar((await resposta.json()).slice(0, limite));
            } catch (erro) {
                if (erro.name !== 'AbortError') {
                    this.fechar();
                    this.anuncio = 'Não foi possível buscar agora. Tente de novo.';
                }
            } finally {
                this.carregando = false;
            }
        },

        mostrar(resultados) {
            this.resultados = resultados;
            this.aberto = true;
            this.anuncio = resultados.length === 0
                ? 'Nenhum resultado.'
                : `${resultados.length} ${resultados.length === 1 ? 'resultado' : 'resultados'}. Use as setas para escolher.`;
        },

        mover(passo) {
            if (!this.aberto) {
                this.buscar();

                return;
            }

            const total = this.resultados.length;

            if (total === 0) {
                return;
            }

            this.ativo = (this.ativo + passo + total) % total;
            this.$nextTick(() => {
                document.getElementById(this.idOpcao(this.ativo))?.scrollIntoView({ block: 'nearest' });
            });
        },

        escolherAtivo(evento) {
            if (this.aberto && this.ativo >= 0) {
                evento.preventDefault();
                this.escolher(this.ativo);
            }
        },

        escolher(indice) {
            const opcao = this.resultados[indice];

            if (!opcao) {
                return;
            }

            this.definir(String(opcao.value), opcao.label);
            this.fechar();
            this.anuncio = `${opcao.label} escolhido.`;
        },

        escapar() {
            if (this.aberto) {
                this.fechar();
            } else {
                this.limpar(true);
            }
        },

        /** Ao sair do campo sem escolher, volta ao que estava escolhido. */
        sair() {
            this.fechar();
            this.termo = this.rotuloEscolhido;
        },

        limpar(anunciar) {
            this.termo = '';
            this.definir('', '');
            this.fechar();

            if (anunciar) {
                this.anuncio = 'Campo limpo.';
            }
        },

        fechar() {
            this.aberto = false;
            this.ativo = -1;
        },

        /**
         * Grava o valor (o Livewire recebe pelo x-modelable) e o campo oculto,
         * e avisa outros scripts do formulário com um evento change.
         */
        definir(novoValor, novoRotulo) {
            this.rotuloEscolhido = novoRotulo;
            this.termo = novoRotulo;
            this.valor = novoValor;
            this.$refs.valor.value = novoValor;
            this.$refs.valor.dispatchEvent(new Event('change', { bubbles: true }));
        },

        idOpcao(indice) {
            return `${id}-opcao-${indice}`;
        },
    };
}
