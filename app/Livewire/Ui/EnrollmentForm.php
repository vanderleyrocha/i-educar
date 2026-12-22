<?php

declare(strict_types=1);

namespace App\Livewire\Ui;

use App\Rules\Cpf;
use App\View\Ui\Demo\StudentDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Exemplo do catálogo (/ui): formulário com validação no servidor, no lugar
 * do padrão clsCadastro. Não grava nada.
 */
final class EnrollmentForm extends Component
{
    public const array SHIFTS = [
        '1' => 'Matutino',
        '2' => 'Vespertino',
        '3' => 'Noturno',
        '4' => 'Integral',
    ];

    public string $name = '';

    public string $cpf = '';

    public string $birthdate = '';

    public string $shift = '';

    public string $sibling = '';

    public string $notes = '';

    public bool $schoolTransport = false;

    public ?string $saved = null;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'cpf' => ['required', new Cpf],
            'birthdate' => ['required', 'date', 'before:today'],
            'shift' => ['required', Rule::in(array_keys(self::SHIFTS))],
            'sibling' => ['nullable', Rule::in(StudentDirectory::all()->pluck('id')->map(fn (int $id): string => (string) $id)->all())],
            'notes' => ['nullable', 'string', 'max:500'],
            'schoolTransport' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nome',
            'cpf' => 'CPF',
            'birthdate' => 'data de nascimento',
            'shift' => 'turno',
            'sibling' => 'irmão na escola',
            'notes' => 'observações',
        ];
    }

    public function save(): void
    {
        $this->saved = null;
        $this->validate();

        $this->saved = $this->name;
        $this->reset(['name', 'cpf', 'birthdate', 'shift', 'sibling', 'notes', 'schoolTransport']);
    }

    public function cancel(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.ui.enrollment-form', [
            'shifts' => self::SHIFTS,
            'students' => StudentDirectory::all()->pluck('name', 'id')->all(),
        ]);
    }
}
