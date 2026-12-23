<?php

declare(strict_types=1);

namespace iEducar\Modules\EvaluationRules\Enums;

/**
 * Tipo de nota de uma regra de avaliação ou de uma tabela de arredondamento.
 * Os valores são os gravados no banco (RegraAvaliacao_Model_Nota_TipoValor).
 */
enum GradeType: int
{
    case None = 0;
    case Numeric = 1;
    case Conceptual = 2;
    case NumericConceptual = 3;

    public function label(): string
    {
        return match ($this) {
            self::None => 'Não usar nota',
            self::Numeric => 'Nota numérica',
            self::Conceptual => 'Nota conceitual',
            self::NumericConceptual => 'Nota conceitual e numérica',
        };
    }
}
