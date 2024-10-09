<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Enums\StockMovementTypeEnum;
use App\Models\Compras;
use App\Models\MasterModel;
use App\Models\Receipt;
use App\Models\Usuario;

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
        Usuario $user,
        Receipt|Compras $model,
        string $description,
        bool $conceptChange = true,
        bool $salesOrderChange = false,
        bool $isAddition = true,
        bool $isNew = true
    ): void
    {
        throw_unless($model instanceof MasterModel, new \InvalidArgumentException('Model must be an instance of MasterModel'));

        foreach ($model->receiptDetails()->get() as $receiptDetail) {
            $concept = $receiptDetail->concept()->where('Tipo', '!=', 'S')->first();
            $movementType = StockMovementTypeEnum::Comprobante->name;
            $operator = $this->factory->createStockOperator()->getOperator($model->Tipo, $isAddition);

            if ($concept) {
                $payloadConcept = $this->generatePayloadConcept($model, $receiptDetail, $concept, $operator);
                $payloadCombos = $this->generatePayloadCombos($model, $receiptDetail, $concept, $operator);

                $this->operateStockForPayloads(
                    $user,
                    $model->IDComprobante,
                    $movementType,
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
    private function operateStockForPayloads(
        Usuario $user,
        int $receiptId,
        string $movementType,
        string $description,
        bool $conceptChange,
        bool $salesOrderChange,
        array $payloadConcept,
        array $payloadCombos
    ): void
    {
        $this->operateStock($user->IDUsuario, $movementType, $description, $user->Email, $payloadConcept, $conceptChange, $receiptId, null, $salesOrderChange);

        foreach ($payloadCombos as $combo) {
            $this->operateStock($user->IDUsuario, $movementType, $description, $user->Email, $combo, $conceptChange, $receiptId, null, $salesOrderChange);
        }
    }
}