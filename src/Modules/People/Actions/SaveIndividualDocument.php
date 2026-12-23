<?php

declare(strict_types=1);

namespace iEducar\Modules\People\Actions;

use App\Models\LegacyDocument;
use iEducar\Modules\People\Support\DocumentForm;

/**
 * Grava os documentos informados no cadastro de pessoa física.
 */
final readonly class SaveIndividualDocument
{
    /**
     * @param  array<array-key, mixed>  $form  campos da tela (ver DocumentForm)
     */
    public function __invoke(int|string $personId, array $form): LegacyDocument
    {
        return LegacyDocument::query()->updateOrCreate(['idpes' => $personId], DocumentForm::toAttributes($form));
    }
}
