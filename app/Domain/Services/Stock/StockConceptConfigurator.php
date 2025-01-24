<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\ConceptConfiguratorInterface;
use App\Enums\AffectedTypeEnum;

class StockConceptConfigurator implements ConceptConfiguratorInterface
{

    /**
     * @inheritDoc
     */
    public function configure(array $concept): array
    {
        if (isset($concept['modification_type']) && $concept['modification_type'] == "M") {
            $concept['origin_operator'] = isset($concept['entered_value']) && $concept['entered_value'] > 0 ? self::OPERATOR_ADD : self::OPERATOR_SUBTRACT;
            $concept['affected_stock_type'] = AffectedTypeEnum::STOCK;
        }

        return $concept;
    }
}