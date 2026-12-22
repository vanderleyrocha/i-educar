<div class="tw:flex tw:flex-col tw:gap-6">
    @if ($saved !== null)
        <x-ui.alert variant="sucesso" title="Matrícula salva">
            A matrícula de {{ $saved }} foi salva. Este exemplo não grava nada.
        </x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert variant="erro" title="A matrícula não foi salva">
            Corrija {{ $errors->count() === 1 ? 'o campo marcado' : 'os ' . $errors->count() . ' campos marcados' }} abaixo.
        </x-ui.alert>
    @endif

    <x-ui.form wire:submit="save">
        <x-ui.fieldset legend="Dados do aluno" description="Como aparecem na certidão de nascimento.">
            <x-ui.input wire:model="name" label="Nome completo" autocomplete="name" required columns="8" />
            <x-ui.date wire:model="birthdate" label="Data de nascimento" :max="now()->toDateString()" required columns="4" />
            <x-ui.cpf wire:model="cpf" label="CPF" required columns="4" hint="Só números; a pontuação entra sozinha." />
        </x-ui.fieldset>

        <x-ui.fieldset legend="Matrícula">
            <x-ui.select wire:model="shift" label="Turno" :options="$shifts" required columns="4" />
            <x-ui.autocomplete
                wire:model="sibling"
                label="Irmão na mesma escola"
                :options="$students"
                hint="Digite parte do nome. Deixe em branco se não houver."
                columns="8"
            />
            <x-ui.checkbox wire:model="schoolTransport" label="Usa transporte escolar" hint="A rota é definida depois, no módulo de transporte." />
            <x-ui.textarea wire:model="notes" label="Observações" rows="3" />
        </x-ui.fieldset>

        <x-slot:actions>
            <x-ui.button variant="salvar" type="submit">Salvar matrícula</x-ui.button>
            <x-ui.button variant="secundario" wire:click="cancel">Limpar formulário</x-ui.button>
        </x-slot:actions>
    </x-ui.form>
</div>
