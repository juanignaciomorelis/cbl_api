<?php

namespace App\Listeners;

use App\Domain\Strategy\CollectionStrategyFactory;
use App\Enums\ReceiptTypeEnum;
use App\Events\InvoiceCreatedEvent;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Http\Services\CollectionService;
use App\Models\Receipt;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\CollectionDetailRepository;
use App\Repositories\Mssql\CollectionRepository;
use App\Repositories\Mssql\ReceiptRepository;
use Mockery\Exception;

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
        private readonly CajasRepository $boxRepository,
        private readonly CollectionService $collectionService
    )
    {
    }

    /**
     * @throws ValidationErrorProcessingException
     * @throws \Throwable
     * @throws ContabiliumException
     */
    public function handle(InvoiceCreatedEvent $event): void
    {
        if ($this->shouldProcessEvent($event)) {
            return;
        }

        [$collectionId, $isCollectionOK] = $this->checkCollections($event);

        if ($this->collectionRepository->reconciledCollection($this->boxRepository, $collectionId) && !$isCollectionOK) {
            return;
        }

        if ($this->isValidSalesCondition($event, $event->saleCondition)) {

            throw new Exception("Falla la creacion de cobranza automatica");
            $collectionDto = CollectionStrategyFactory::create(
                $event->user,
                $event->email,
                $event->country,
                $event->isMultiCurrency,
                $collectionId,
                $this->buildPayload($event->receipt),
            );
            $collectionDto->setDefaultCurrencyId($event->user->monedas()->where('PorDefecto', true)->value('IDMoneda'));

            $this->collectionService->registerCollection($event->user, $event->receipt, $collectionDto, $collectionId);
        }
    }

    private function isValidSalesCondition(InvoiceCreatedEvent $event, $salesCondition): bool
    {
        if (empty($salesCondition)) {
            return false;
        }

        if (empty($event->receipt)) {
            return false;
        }

        return !empty($salesCondition->IDBanco) ||
            (!empty($salesCondition->IDCaja) && !$this->boxRepository->validateArcheoDate($event->receipt->FechaComprobante, $salesCondition->IDCaja));
    }

    private function shouldProcessEvent(InvoiceCreatedEvent $event): bool
    {
        return !($event->saleCondition?->CobranzaAutomatica ?? false) && $event->channel->equals('posoffline');
    }

    private function checkCollections(InvoiceCreatedEvent $event): array
    {
        $collectionId = null;
        $isCollectionOK = true;

        if ($this->hasAssociatedCharges($event->receipt->IDComprobante)) {
            $isCollectionOK = $this->handleAssociatedCharges($event->user->IDUsuario, $event->receipt->IDComprobante);
            $collectionId = $isCollectionOK ? 0 : $this->getUniqueCollectionIdIfExists($event->user->IDUsuario, $event->receipt->IDComprobante);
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

        if (count($uniqueCollections) === 1) {
            $collection = array_change_key_case((array) $uniqueCollections[0]);

            return isset($collection['idcobranza']) ? (int) $collection['idcobranza'] : 0;
        }

        return 0;
    }


    private function buildPayload(Receipt $receipt): array
    {
        return [
            "personId" => $receipt->IDPersona,
            "receiptId" => $receipt->IDComprobante,
            "receiptType" => $receipt->Tipo,
            "date" => $receipt->FechaComprobante,
            "salePointId" => $receipt->IDPuntoVenta,
            "saleConditionName" => $receipt->saleCondition->Nombre,
            "currencyId" => $receipt->IDMoneda,
            "exchangeRate" => $receipt->TipoDeCambio,
            "documentType" => $receipt->person->TipoDocumento,
            "documentNumber" => $receipt->person->NroDocumento,
            "destinationType" => $receipt->person->Tipo,
            "collectionDetails" => [
                [
                    "amount" => ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? $receipt->ImporteTotalNeto * -1 : $receipt->ImporteTotalNeto,
                    "receiptId" => $receipt->IDComprobante,
                    "exchangeRate" => $receipt->TipoDeCambio,
                ]
            ],
            "collectionPaymentMethods" => [
                [
                    "amount" => ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? $receipt->ImporteTotalNeto * -1 : $receipt->ImporteTotalNeto,
                    "paymentMethod" => $receipt->saleCondition?->FormaDePago ?? null,
                    "bankId" => $receipt->saleCondition?->IDBanco ?? null,
                    "cashRegisterId" => $receipt->saleCondition?->IDCaja ?? null,
                    "referenceNumber" => $this->getReference($receipt),
                ]
            ],
        ];
    }

    private function getReference(Receipt $receipt): string
    {
        $referenceNumber = '';
        $associatedReceipt = $receipt->associatedReceipt ?? null;
        if ($associatedReceipt && ReceiptTypeEnum::isCreditNote($receipt->Tipo)) {
            $type = $associatedReceipt->Tipo;
            $point = str_pad($associatedReceipt->salePoint->Punto, 4, '0', STR_PAD_LEFT);
            $number = $associatedReceipt->Numero;
            $referenceNumber = 'Asociada a ' . $type . ' ' . $point . '-' . $number;
        }

        return $referenceNumber;
    }
}
