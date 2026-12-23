<?php

use iEducar\Modules\People\Support\Cpf;

class Portabilis_Utils_Validation
{
    /**
     * @see Cpf::isValid()
     */
    public static function validatesCpf($cpf)
    {
        return Cpf::isValid((string) $cpf);
    }
}
