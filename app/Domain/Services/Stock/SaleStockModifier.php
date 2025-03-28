<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Enums\StockMovementTypeEnum;
use App\Models\Compras;
use App\Models\MasterModel;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Repositories\Mssql\ConceptsRepository;

class SaleStockModifier extends StockModifier
{

    public function __construct(StockServiceFactoryInterface $factory)
    {
        parent::__construct($factory);
    }

    /**
     * @throws \Throwable
     */
    public function modify(
        Usuario               $user,
        Receipt|Compras       $model,
        string                $description,
        StockMovementTypeEnum $movementType,
        bool                  $conceptChange = true,
        bool                  $salesOrderChange = false,
        bool                  $isAddition = true,
        bool                  $isNew = true
    ): void
    {
        foreach ($model->receiptDetails as $receiptDetail) {
            $concept = $this->getConcept($receiptDetail);
            $operator = $this->getOperator($model, $isAddition);

            if (!empty($concept)) {
                $payloadConcept = $this->generatePayloadConcept($model->IDInventario, $receiptDetail, $concept, $operator);
                $payloadCombos = $this->generatePayloadCombos($model->IDInventario, $receiptDetail, $concept, $operator);

                $this->operateStockForPayloads(
                    $user,
                    $model,
                    $movementType->name,
                    $description,
                    $conceptChange,
                    $salesOrderChange,
                    $payloadConcept,
                    $payloadCombos,
                );
            }
        }
    }

    /**
     * @throws \Throwable
     */
    public function modifyReservation(
        Usuario $user,
        array   $concepts,
        string  $description,
        ?int    $inventoryId,
        bool    $isAddition = true,
        ?int    $integrationId = null,
        bool    $isfullFilment = true,
        bool    $notifyIntegration = true,
        bool    $isNew = true,
    ): void
    {
        if ($integrationId) {
            $inventoryId = $this->factory->createInventoryService()->getReserveInventoryId($user->IDUsuario, $integrationId);
        }
        $conceptIds = array_column($concepts, 'IDConcepto');
        $conceptsAux = resolve(ConceptsRepository::class)->getNonSTypeConcepts($conceptIds);
        foreach ($concepts as $concept) {
            $conceptAux = $conceptsAux->where('IDConcepto', $concept['IDConcepto'])->first();
            $operator = $this->getOperator($conceptAux, $isAddition);

            $payloadConcept = $this->generatePayloadConcept($inventoryId, $concept, $conceptAux, $operator);
            $payloadCombos = $this->generatePayloadCombos($inventoryId, $concept, $conceptAux, $operator);

            $this->operateStockForPayloads(
                $user,
                $conceptAux,
                StockMovementTypeEnum::Reserva->name,
                $description,
                true,
                false,
                $payloadConcept,
                $payloadCombos,
            );
        }
    }

    private function getConcept($receiptDetail)
    {
        return $receiptDetail->conceptModel()->where('Tipo', '!=', 'S')->first();
    }

    private function getOperator($model, bool $isAddition): string
    {
        return $this->factory->createStockOperator()->getOperator($model->Tipo, $isAddition);
    }

    /**
     * @throws \Throwable
     */
    private function operateStockForPayloads(
        Usuario $user,
                $model,
        string  $movementType,
        string  $description,
        bool    $conceptChange,
        bool    $salesOrderChange,
        array   $payloadConcept,
        array   $payloadCombos
    ): void
    {
        if (!empty($payloadConcept)) {
            $this->operateStock($user->IDUsuario, $movementType, $description, $user->Email, $payloadConcept, $conceptChange, $model, $salesOrderChange);
        }

        if (!empty($payloadCombos)) {
            foreach ($payloadCombos as $combo) {
                $this->operateStock($user->IDUsuario, $movementType, $description, $user->Email, $combo, $conceptChange, $model, $salesOrderChange);
            }
        }
    }
}