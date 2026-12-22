/**
 * Modal do x-ui.modal, sobre o <dialog> nativo: o navegador prende o foco
 * dentro dele, fecha com Esc e devolve o foco a quem o abriu.
 *
 * Abre e fecha por evento, a partir de qualquer lugar da página:
 *   Alpine:   $dispatch('ui-modal-abrir', { id: 'excluir-aluno' })
 *   Livewire: $this->dispatch('ui-modal-abrir', id: 'excluir-aluno')
 * e 'ui-modal-fechar' do mesmo jeito.
 */
export function modal(id) {
    return {
        abrir(detalhe) {
            if (detalhe?.id === id && !this.$el.open) {
                this.$el.showModal();
            }
        },

        fecharSe(detalhe) {
            if (detalhe?.id === id) {
                this.$el.close();
            }
        },

        /** Clique no fundo escurecido (fora do conteúdo) fecha o modal. */
        clicarFora(evento) {
            if (evento.target === this.$el) {
                this.$el.close();
            }
        },
    };
}
