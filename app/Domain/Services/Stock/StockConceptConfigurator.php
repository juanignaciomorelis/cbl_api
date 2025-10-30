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
        if (isset($concept['modificationType']) && $concept['modificationType'] == "M") {
            $concept['originOperator'] = isset($concept['enteredValue']) && $concept['enteredValue'] > 0 ? self::OPERATOR_ADD : self::OPERATOR_SUBTRACT;
            $concept['affectedStockType'] = AffectedTypeEnum::STOCK;
        }

        return $concept;
    }
}
