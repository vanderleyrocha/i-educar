<?php

declare(strict_types=1);

namespace App\View\Ui\Demo;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Alunos fictícios usados pelos exemplos do catálogo do design system (/ui).
 * Não vêm do banco: o catálogo abre sem banco e sem login.
 */
final class StudentDirectory
{
    private const array FIRST_NAMES = ['Ana', 'Bruno', 'Carla', 'Davi', 'Elisa', 'Felipe', 'Gabriela', 'Heitor', 'Isabela', 'João', 'Kauã', 'Larissa', 'Miguel', 'Natália'];

    private const array LAST_NAMES = ['Souza', 'Lima', 'Araújo', 'Cavalcante', 'Ferreira', 'Nascimento'];

    private const array CLASSES = ['5º ano A', '5º ano B', '6º ano A', '7º ano A'];

    private const array STATUSES = ['Cursando', 'Cursando', 'Cursando', 'Aprovado', 'Transferido', 'Abandono'];

    /**
     * @return Collection<int, array{id: int, name: string, class: string, age: int, status: string}>
     */
    public static function all(): Collection
    {
        $students = [];

        for ($id = 1; $id <= 42; $id++) {
            $students[] = [
                'id' => $id,
                'name' => self::FIRST_NAMES[$id % count(self::FIRST_NAMES)] . ' ' . self::LAST_NAMES[($id * 5) % count(self::LAST_NAMES)] . ' ' . self::LAST_NAMES[($id * 7 + 1) % count(self::LAST_NAMES)],
                'class' => self::CLASSES[$id % count(self::CLASSES)],
                'age' => 10 + ($id % 4),
                'status' => self::STATUSES[($id * 3) % count(self::STATUSES)],
            ];
        }

        return collect($students);
    }

    /**
     * Busca sem diferenciar acentos nem caixa.
     *
     * @return Collection<int, array{id: int, name: string, class: string, age: int, status: string}>
     */
    public static function search(string $term): Collection
    {
        $term = Str::lower(Str::ascii(trim($term)));

        if ($term === '') {
            return self::all();
        }

        return self::all()
            ->filter(fn (array $student): bool => str_contains(Str::lower(Str::ascii($student['name'])), $term))
            ->values();
    }
}
