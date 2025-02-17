<?php

namespace App\Http\Services;

use App\Models\SaleCondition;
use App\Exceptions\ContabiliumException;

class SaleConditionService extends Service
{
    public function __construct()
    {
    }

    public function getSaleCondition(int $idUsuario, bool $active)
    {
        try {
            $salesCondition = SaleCondition::where('IDUsuario', $idUsuario);

            if ($active) $salesCondition = $salesCondition->where('Activa', $active);

            return $salesCondition->get();

        } catch (Exception $ex) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }
}