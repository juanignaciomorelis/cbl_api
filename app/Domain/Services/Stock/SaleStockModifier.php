<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Enums\AffectedTypeEnum;
use App\Enums\MoveType;
use App\Models\Compras;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ConceptsRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;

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
        Usuario         $user,
        Receipt|Compras $model,
        string          $description,
        MoveType        $movementType,
        bool            $conceptChange = true,
        bool            $salesOrderChange = false,
        bool            $isAddition = true,
        bool            $isNew = true
    ): void
    {
        $model->load(['receiptDetails.conceptModel.combo.item']);
        $operator = $this->getOperator($model, $isAddition);
        $email = $this->resolveEmail($user);

        foreach ($model->receiptDetails as $receiptDetail) {
            $concept = $this->getConcept($receiptDetail);

            if (!empty($concept)) {
                $payloadConcept = $this->generatePayloadConcept($model->IDInventario, $receiptDetail, $concept, $operator, AffectedTypeEnum::STOCK);
                $payloadCombos = $this->generatePayloadCombos($model->IDInventario, $receiptDetail, $concept, $operator, AffectedTypeEnum::STOCK);

                $this->operateStockForPayloads(
                    $user,
                    $model,
                    $email,
                    $movementType->value,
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
        $email = $this->resolveEmail($user);
        foreach ($concepts as $concept) {
            $conceptAux = $conceptsAux->where('IDConcepto', $concept['IDConcepto'])->first();

            $operator = null;
            if (!empty($conceptAux)) {
                $operator = $this->getOperator($conceptAux, $isAddition);
            }

            $payloadConcept = $this->generatePayloadConcept($inventoryId, $concept, $conceptAux, $operator, AffectedTypeEnum::RESERVE);
            $payloadCombos = $this->generatePayloadCombos($inventoryId, $concept, $conceptAux, $operator, AffectedTypeEnum::RESERVE);

            $this->operateStockForPayloads(
                $user,
                $conceptAux,
                $email,
                MoveType::Booking->value,
                $description,
                true,
                true,
                $payloadConcept,
                $payloadCombos,
            );
        }
    }

    private function getConcept($receiptDetail)
    {
        $concept = $receiptDetail->conceptModel;
        return (!empty($concept) && $concept->Tipo !== 'S') ? $concept : null;
    }

    private function getOperator($model, bool $isAddition): string
    {
        return $this->factory->createStockOperator()->getOperator($model, $isAddition);
    }

    /**
     * @throws \Throwable
     */
    private function operateStockForPayloads(
        Usuario $user,
                $model,
                $email,
        string  $movementType,
        string  $description,
        bool    $conceptChange,
        bool    $salesOrderChange,
        array   $payloadConcept,
        array   $payloadCombos
    ): void
    {
        if (!empty($payloadConcept)) {
            $this->operateStock($user->IDUsuario, $movementType, $description, $email, $payloadConcept, $conceptChange, $model, $salesOrderChange);
        }

        if (!empty($payloadCombos)) {
            foreach ($payloadCombos as $combo) {
                $this->operateStock($user->IDUsuario, $movementType, $description, $email, $combo, $conceptChange, $model, $salesOrderChange);
            }
        }
    }

    private function resolveEmail(Usuario $user): string
    {
        if (JWTAuth::isAditional()) {
            return (new UsuarioAdicionalRepository)
                ->getAdditionalUser(JWTAuth::aditionalId())->Email;
        }
        return $user->Email;
    }
}
