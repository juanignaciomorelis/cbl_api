<?php

namespace App\Listeners;

use App\Enums\ReceiptTypeEnum;
use App\Events\InvoiceCreatedEvent;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\CollectionDetailRepository;
use App\Repositories\Mssql\CollectionRepository;
use App\Repositories\Mssql\ReceiptRepository;

class CreateAutomaticCollection
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct(
        private readonly CollectionRepository $collectionRepository,
        private readonly CollectionDetailRepository $collectionDetailRepository,
        private readonly ReceiptRepository $receiptRepository,
        private readonly CajasRepository $boxRepository
    )
    {
    }

    public function handle(InvoiceCreatedEvent $event): void
    {
        if (!$this->shouldProcessEvent($event)) {
            return;
        }

        [$collectionId, $isCollectionOK] = $this->checkCollections($event);

        if ($this->collectionRepository->reconciledCollection($this->boxRepository, $collectionId) || !$isCollectionOK) {
            return;
        }

        $salesCondition = $event->saleCondition;
        $salesPoint = $event->receipt->salePoint;

        if ($this->isValidSalesCondition($event, $salesCondition, $salesPoint)) {
            $this->collectionRepository->createCollectionWithDetailsAndPaymentMethod([
                'collection' => $this->buildCollectionData($event, $collectionId),
                'collectionDetail' => $this->buildCollectionDetailData($event, $salesPoint),
                'collectionPaymentMethod' => $this->buildCollectionPaymentMethodData($event, $salesCondition),
            ]);
        }
    }

    private function buildCollectionData(InvoiceCreatedEvent $event, int $collectionId): array
    {
        return [
            "IDCobranza" => $collectionId,
            "IDPersona" => $event->receipt->IDPersona,
            "Tipo" => "RC",
            "Fecha" => $event->receipt->FechaComprobante,
            "IDPuntoVenta" => $event->receipt->IDPuntoVenta,
            "NumeroCobranza" => $this->collectionRepository->getNextCollectionNumber("RC", $event->userId),
            "Observaciones" => "Cobranza generada automáticamente por " . $event->saleCondition->Nombre,
            "IDMoneda" => $event->receipt->IDMoneda,
            "TipoDeCambio" => $event->receipt->TipoDeCambio,
        ];
    }

    private function buildCollectionDetailData(InvoiceCreatedEvent $event, $salesPoint): array
    {
        return [
            "Comprobante" => $event->receipt->Tipo . " " . str_pad($salesPoint->Punto, 4, '0', STR_PAD_LEFT) . "-" . str_pad($event->receipt->Numero, 8, '0', STR_PAD_LEFT),
            "Importe" => $event->receipt->ImporteTotalNeto,
            "IDComprobante" => $event->receipt->IDComprobante,
        ];
    }

    private function buildCollectionPaymentMethodData(InvoiceCreatedEvent $event, $salesCondition): array
    {
        return [
            "IDCaja" => $salesCondition->IDCaja,
            "Importe" => $event->receipt->ImporteTotalNeto,
            "FormaDePago" => $salesCondition->FormaDePago ?? null,
            "IDBanco" => $salesCondition->IDBanco,
            "NroReferencia" => "",
        ];
    }

    private function isValidSalesCondition(InvoiceCreatedEvent $event, $salesCondition, $salesPoint): bool
    {
        return !empty($salesCondition) &&
            !empty($event->receipt) &&
            !empty($salesPoint) &&
            !empty($salesCondition->IDBanco) &&
            !empty($salesPoint->IDCaja) &&
            !$this->boxRepository->validateArcheoDate($event->receipt->FechaComprobante, $salesCondition->IDCaja);
    }

    private function shouldProcessEvent(InvoiceCreatedEvent $event): bool
    {
        return $event->channel->notEquals('posoffline') && !ReceiptTypeEnum::isCreditNote($event->receipt->Tipo);
    }

    private function checkCollections(InvoiceCreatedEvent $event): array
    {
        $collectionId = 0;
        $isCollectionOK = true;

        if ($this->hasAssociatedCharges($event->receipt->IDComprobante)) {
            $isCollectionOK = $this->handleAssociatedCharges($event->userId, $event->receipt->IDComprobante);
            $collectionId = $isCollectionOK ? 0 : $this->getUniqueCollectionIdIfExists($event->userId, $event->receipt->IDComprobante);
        }

        return [$collectionId, $isCollectionOK];
    }

    private function hasAssociatedCharges(int $receiptId): bool
    {
        return $this->collectionDetailRepository->hasAssociatedCharges($receiptId);
    }

    private function handleAssociatedCharges(int $userId, int $receiptId): bool
    {
        if ($this->receiptRepository->hasNonSingleCollection($userId, $receiptId)) {
            return false;
        }
        return !$this->receiptRepository->hasUniqueCollectionAssociated($userId, $receiptId);
    }

    private function getUniqueCollectionIdIfExists(int $userId, int $receiptId): int
    {
        $collectionId = $this->getUniqueCollectionId($userId, $receiptId);
        return $collectionId !== 0 ? $collectionId : 0;
    }

    private function getUniqueCollectionId(int $userId, int $receiptId): int
    {
        $uniqueCollections = $this->receiptRepository->getUniqueCollectionsAssociated($userId, $receiptId);
        return count($uniqueCollections) === 1 ? $uniqueCollections[0]['IDCobranza'] : 0;
    }
}
