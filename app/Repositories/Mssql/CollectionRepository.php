<?php

namespace App\Repositories\Mssql;

use App\Domain\DTO\Ar\CollectionDetailDTO;
use App\Domain\DTO\Ar\CollectionsPaymentMethodDTO;
use App\Domain\DTO\CollectionDTOInterface;
use App\Models\CollectionModel;
use App\Models\Receipt;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Support\Facades\DB;

class CollectionRepository
{
    public function getCollectionById(?int $collectionId): ?CollectionModel
    {
        if (!$collectionId) {
            return null;
        }
        return CollectionModel::with([
            'collectionDetails',
            'collectionPaymentMethod.receipt',
            'collectionPaymentMethod.bank.bankAccountPlan',
            'collectionPaymentMethod.box.cajaplandecuenta',
            'collectionWithholdings'])
            ->find($collectionId);
    }

    public function checkCollectionExistence(string $type, int $pointOfSaleId, int $number): bool
    {
        return CollectionModel::where('Tipo', $type)
            ->where('IDPuntoVenta', $pointOfSaleId)
            ->where('Numero', $number)
            ->exists();
    }
    public function reconciledCollection(CajasRepository $boxRepository, ?int $collectionId): bool
    {
        if (!$collectionId) {
            return false;
        }

        $collection = CollectionModel::with('collectionPaymentMethod')->find($collectionId);
        if (!$collection) {
            return false;
        }

        return $this->validatePaymentMethods($boxRepository, $collection);
    }

    public function getNextCollectionNumber(string $type, int $userId): string
    {
        $defaultNumber = $this->getDefaultNumberForUser($userId);
        $maxNumber = CollectionModel::where('Tipo', $type)->max('Numero');

        return $maxNumber !== null ? str_pad($maxNumber + 1, 8, '0', STR_PAD_LEFT) : $defaultNumber;
    }

    /**
     * @throws \Throwable
     */
    public function createCollectionWithDetailsAndPaymentMethod(
        CollectionDTOInterface $collectionDTO,
        ?CollectionModel $existingCollection = null
    ): CollectionModel {
        $collection = $this->createOrUpdateCollection($collectionDTO, $existingCollection);

        $this->processCollectionDetails($collection, $collectionDTO->getCollectionDetail());
        $this->processCollectionPaymentMethods($collection, $collectionDTO->getCollectionPaymentMethod());

        return $collection;
    }

    public function getCollectionByReceiptId(int $receiptId): ?CollectionModel
    {
        return CollectionModel::query()
            ->whereHas('collectionDetails', function ($query) use ($receiptId) {
                $query->where('IDComprobante', $receiptId);
            })->first();
    }

    private function createOrUpdateCollection(CollectionDTOInterface $collectionDTO, ?CollectionModel $existingCollection): CollectionModel {
        $relationsToLoad = [
            'collectionDetails',
            'collectionPaymentMethod.receipt',
            'collectionPaymentMethod.bank.bankAccountPlan',
            'collectionPaymentMethod.box.cajaplandecuenta',
            'collectionWithholdings'
        ];

        if (empty($existingCollection)) {
            return CollectionModel::with($relationsToLoad)->create($collectionDTO->toArray());
        }

        $existingCollection->collectionDetails()->delete();
        $existingCollection->collectionPaymentMethod()->delete();

        $existingCollection->update($collectionDTO->toArray());
        return $existingCollection->load($relationsToLoad)->refresh();

    }

    private function processCollectionDetails(CollectionModel $collection, array $details): void {
        foreach ($details as $detail) {
            if ($detail instanceof CollectionDetailDTO) {
                $detail->setCollectionId($collection->IDCobranza);
                dd(Receipt::find($detail->toArray()['IDComprobante']));
                $collection->collectionDetails()->create($detail->toArray());
            }
        }
    }

    private function processCollectionPaymentMethods(CollectionModel $collection, array $paymentMethods): void {
        foreach ($paymentMethods as $paymentMethod) {
            if ($paymentMethod instanceof CollectionsPaymentMethodDTO) {
                $paymentMethod->setCollectionId($collection->IDCobranza);
                $collection->collectionPaymentMethod()->create($paymentMethod->toArray());
            }
        }
    }


    private function getDefaultNumberForUser(int $userId): string
    {
        $defaultNumbers = [
            2157 => "00001000",
        ];

        return $defaultNumbers[$userId] ?? "00000001";
    }

    private function validatePaymentMethods(CajasRepository $boxRepository, $collection): bool
    {
        return collect($collection->collectionPaymentMethod)
            ->filter(fn($paymentMethod) => $this->hasValidCashRegister($boxRepository, DateParser::parse($collection->FechaCobranza), $paymentMethod->IDCaja))
            ->isNotEmpty();
    }

    private function hasValidCashRegister(CajasRepository $boxRepository, DateTime $collectionDate, $boxId): bool
    {
        return $boxId && $this->isValidCashRegister($boxRepository, $collectionDate, $boxId);
    }

    private function isValidCashRegister(CajasRepository $boxRepository, DateTime $date, int $boxId): bool
    {
        return $boxRepository->validateArcheoDate($date, $boxId);
    }
}