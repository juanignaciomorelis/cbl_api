<?php

namespace App\Listeners;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\Strategy\CollectionStrategyFactory;
use App\Enums\ChannelEnum;
use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Http\Services\CollectionService;
use App\Models\CollectionModel;
use App\Models\Receipt;
use App\Models\SaleCondition;
use App\Models\Usuario;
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
    public function handle(
        ?Receipt $invoice,
        Usuario $user,
        $email,
        $country,
        $isMultiCurrency,
        InvoiceDTOInterface $invoiceDTO
    ): ?CollectionModel
    {
        if ($this->shouldProcessEvent($invoiceDTO->getSalesCondition(), $invoiceDTO->getChannelEnum())) {
            return null;
        }

        if (empty($invoice)) {
            return null;
        }

        [$collectionId, $isCollectionOK] = $this->checkCollections($user, $invoice);

        if ($this->collectionRepository->reconciledCollection($this->boxRepository, $collectionId) && !$isCollectionOK) {
            return null;
        }

        if (!$this->isValidSalesCondition($invoice, $invoiceDTO->getSalesCondition())) {
            return null;
        }

        $collectionDto = CollectionStrategyFactory::create(
            $user,
            $email,
            $country,
            $isMultiCurrency,
            $collectionId,
            $this->buildPayload($invoice),
        );
        $collectionDto->setDefaultCurrencyId($user->monedas()->where('PorDefecto', true)->value('IDMoneda'));

        return $this->collectionService->registerCollection($user, $invoice, $collectionDto, $collectionId);
    }

    private function isValidSalesCondition(?Receipt $receipt, $salesCondition): bool
    {
        if (empty($salesCondition)) {
            return false;
        }

        if (empty($receipt)) {
            return false;
        }

        return !empty($salesCondition->IDBanco) ||
            (!empty($salesCondition->IDCaja) && !$this->boxRepository->validateArcheoDate($receipt->FechaComprobante, $salesCondition->IDCaja));
    }

    private function shouldProcessEvent(?SaleCondition $saleCondition, ChannelEnum $channel): bool
    {
        return !($saleCondition?->CobranzaAutomatica ?? false) && $channel->equals('posoffline');
    }

    private function checkCollections(Usuario $user, ?Receipt $receipt): array
    {
        $collectionId = null;
        $isCollectionOK = true;

        if (empty($receipt)) {
            return [$collectionId, $isCollectionOK];
        }

        if ($this->hasAssociatedCharges($receipt->IDComprobante)) {
            $isCollectionOK = $this->handleAssociatedCharges($user->IDUsuario, $receipt->IDComprobante);
            $collectionId = $isCollectionOK ? 0 : $this->getUniqueCollectionIdIfExists($user->IDUsuario, $receipt->IDComprobante);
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
