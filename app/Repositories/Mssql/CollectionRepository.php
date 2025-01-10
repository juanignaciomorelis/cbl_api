<?php

namespace App\Repositories\Mssql;

use App\Domain\DTO\CollectionDTOInterface;
use App\Models\CollectionModel;
use Carbon\Carbon;

class CollectionRepository
{
    public function reconciledCollection(CajasRepository $boxRepository, int $collectionId): bool
    {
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

    public function createCollectionWithDetailsAndPaymentMethod(CollectionDTOInterface $collectionDTO): void
    {
        $collection = CollectionModel::create($collectionDTO->toArray());
        $collection->collectionDetails->create($collectionDTO->getCollectionDetail()->toArray());
        $collection->collectionPaymentMethod->create($collectionDTO->getCollectionPaymentMethod()->toArray());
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
            ->filter(fn($paymentMethod) => $this->hasValidCashRegister($boxRepository, $collection->FechaCobranza, $paymentMethod))
            ->isNotEmpty();
    }

    private function hasValidCashRegister(CajasRepository $boxRepository, $collectionDate, $idCaja): bool
    {
        return $idCaja && $this->isValidCashRegister($boxRepository, $collectionDate, $idCaja);
    }

    private function isValidCashRegister(CajasRepository $boxRepository, Carbon $date, int $cashRegisterId): bool
    {
        return $boxRepository->validateArcheoDate($date, $cashRegisterId);
    }
}