<?php

declare(strict_types=1);

namespace App\View\Ui;

use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;

/**
 * O que os campos do design system (resources/views/components/ui) têm em
 * comum: id, chave de validação, mensagem de erro, descrição para leitores de
 * tela e as classes CSS.
 *
 * As classes ficam aqui, por extenso, porque o Tailwind só gera as classes que
 * encontra escritas nos arquivos (veja @source em resources/css/app.css).
 */
final readonly class Field
{
    /** Caixa de texto, select, data, CPF, autocomplete e textarea. */
    public const string CONTROL = 'tw:box-border tw:block tw:w-full tw:min-h-11 tw:m-0 tw:rounded tw:border tw:border-solid tw:border-contorno tw:bg-branco tw:px-3 tw:py-2 tw:font-sans tw:text-base tw:leading-6 tw:text-tinta-forte tw:shadow-none tw:foco tw:placeholder:text-tinta tw:disabled:cursor-not-allowed tw:disabled:bg-gelo tw:[&[readonly]]:bg-gelo tw:aria-invalid:border-erro tw:aria-invalid:border-2';

    /** Largura do campo na grade de 12 colunas do x-ui.fieldset, a partir de 640 px. */
    public const array COLUMNS = [
        12 => 'tw:sm:col-span-12',
        9 => 'tw:sm:col-span-9',
        8 => 'tw:sm:col-span-8',
        6 => 'tw:sm:col-span-6',
        4 => 'tw:sm:col-span-4',
        3 => 'tw:sm:col-span-3',
    ];

    public string $id;

    /** Chave do campo nas mensagens de validação, em notação de ponto. */
    public string $key;

    public ?string $error;

    /** O campo está ligado a um componente Livewire (wire:model). */
    public bool $livewire;

    public function __construct(
        ComponentAttributeBag $attributes,
        ?string $name,
        ViewErrorBag|MessageBag|null $errors,
        public ?string $hint = null,
    ) {
        $model = self::model($attributes);
        $this->livewire = $model !== null;
        $this->key = self::key($model ?? (string) $name);
        $this->id = (string) ($attributes->get('id') ?? 'campo-' . Str::slug($this->key !== '' ? $this->key : Str::random(8)));
        $error = $this->key !== '' ? $errors?->first($this->key) : null;
        $this->error = $error === '' ? null : $error;
    }

    /** Propriedade do wire:model (com ou sem modificadores, como .live), se houver. */
    public static function model(ComponentAttributeBag $attributes): ?string
    {
        foreach ($attributes->getAttributes() as $attribute => $value) {
            if (str_starts_with((string) $attribute, 'wire:model') && is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /** a[b][] e a.b viram a.b, como a validação do Laravel espera. */
    public static function key(string $name): string
    {
        return trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    }

    public function hintId(): string
    {
        return $this->id . '-ajuda';
    }

    public function errorId(): string
    {
        return $this->id . '-erro';
    }

    /** Valor de aria-describedby: ajuda e erro, se houver. */
    public function describedBy(): ?string
    {
        $ids = array_filter([
            $this->hint !== null ? $this->hintId() : null,
            $this->error !== null ? $this->errorId() : null,
        ]);

        return $ids === [] ? null : implode(' ', $ids);
    }

    public static function columns(int $columns): string
    {
        return self::COLUMNS[$columns] ?? self::COLUMNS[12];
    }
}
