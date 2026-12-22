@php
    $statusVariant = [
        'Cursando' => 'info',
        'Aprovado' => 'sucesso',
        'Transferido' => 'neutro',
        'Abandono' => 'erro',
    ];
@endphp

<div class="tw:flex tw:flex-col tw:gap-4">
    <div class="tw:grid tw:grid-cols-1 tw:sm:grid-cols-12">
        <x-ui.input
            wire:model.live.debounce.300ms="search"
            type="search"
            label="Buscar aluno"
            hint="Pelo nome, com ou sem acento."
            columns="6"
        />
    </div>

    <x-ui.table caption="Alunos matriculados em 2026">
        <x-slot:head>
            <x-ui.th sortable :direction="$sort === 'name' ? $direction : null" wire:click="sortBy('name')">Nome</x-ui.th>
            <x-ui.th sortable :direction="$sort === 'class' ? $direction : null" wire:click="sortBy('class')">Turma</x-ui.th>
            <x-ui.th sortable align="right" :direction="$sort === 'age' ? $direction : null" wire:click="sortBy('age')">Idade</x-ui.th>
            <x-ui.th>Situação</x-ui.th>
        </x-slot:head>

        @forelse ($students as $student)
            <tr wire:key="aluno-{{ $student['id'] }}">
                <x-ui.td>{{ $student['name'] }}</x-ui.td>
                <x-ui.td>{{ $student['class'] }}</x-ui.td>
                <x-ui.td align="right">{{ $student['age'] }}</x-ui.td>
                <x-ui.td><x-ui.badge :variant="$statusVariant[$student['status']]">{{ $student['status'] }}</x-ui.badge></x-ui.td>
            </tr>
        @empty
            <x-ui.empty-row colspan="4">Nenhum aluno com “{{ $search }}” no nome. Confira a grafia ou busque só pelo primeiro nome.</x-ui.empty-row>
        @endforelse
    </x-ui.table>

    {{ $students->links('ui.pagination') }}
</div>
