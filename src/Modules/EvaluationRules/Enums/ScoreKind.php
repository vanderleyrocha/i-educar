<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Enums;

/**
 * Que nota está sendo arredondada. No legado, é o parâmetro $tipoNota de
 * TabelaArredondamento_Model_Tabela::round() (1 = nota de etapa, 2 = média).
 */
enum ScoreKind: int
{
    case Stage = 1;
    case Average = 2;
}
