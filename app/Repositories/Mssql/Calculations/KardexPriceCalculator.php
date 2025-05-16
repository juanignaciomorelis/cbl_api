<?php

namespace App\Repositories\Mssql\Calculations;

use App\Enums\MoveType;
use App\Models\Concept;
use App\Repositories\Mssql\ConceptsRepository;

class KardexPriceCalculator
{
    public function __construct(
        private readonly ConceptsRepository $conceptsRepository
    )
    {
    }

    public function calculateWeightedAveragePrice(
        Concept  $concept,
        MoveType $moveType,
        float    $quantity,
        float    $stockGlobal,
        int      $quantityDecimals
    ): float
    {
        $ppp = $this->getBaseWeightedAveragePrice($concept);

        return match ($moveType) {
            MoveType::Purchase => $this->calculatePurchasePPP($concept, $quantity, $stockGlobal, $ppp, $quantityDecimals),
            MoveType::ACT => $this->calculateActPPP($concept, $stockGlobal, $ppp, $quantityDecimals),
            default => $ppp,
        };
    }

    private function getBaseWeightedAveragePrice(Concept $concept): float
    {
        if (!in_array($concept->Tipo, ['P', 'C'])) {
            return 1;
        }

        $result = $concept->Tipo == 'P'
            ? $this->conceptsRepository->getWeightedAveragePrice($concept->IDConcepto)
            : $this->conceptsRepository->getWeightedAverageComboPrice($concept->IDConcepto);

        return !empty($result) && isset($result[0]->wap) ? $result[0]->wap : 1;
    }

    private function calculatePurchasePPP(
        Concept $concept,
        float   $quantity,
        float   $stockGlobal,
        float   $ppp,
        int     $quantityDecimals
    ): float
    {
        $qOld = $stockGlobal - $quantity;

        if ($qOld > 0) {
            return round(
                ((($qOld * $ppp) + ($quantity * $concept->CostoInterno)) / ($stockGlobal != 0 ? $stockGlobal : 1)),
                $quantityDecimals
            );
        }

        return $concept->CostoInterno;
    }

    private function calculateActPPP(
        Concept $concept,
        float   $stockGlobal,
        float   $ppp,
        int     $quantityDecimals
    ): float
    {
        if ($stockGlobal > 0) {
            return round((($ppp + $concept->CostoInterno) / 2), $quantityDecimals);
        }

        return $concept->CostoInterno;
    }
}
