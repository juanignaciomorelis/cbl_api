<?php

namespace App\Repositories\Mssql;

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

    public function createCollectionWithDetailsAndPaymentMethod(array $data): void
    {
        $collection = CollectionModel::create($data['collection']);
        $collection->collectionDetails->create($data['collectionDetail']);
        $collection->collectionPaymentMethod->create($data['collectionPaymentMethod']);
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
        foreach ($collection->collectionPaymentMethod as $paymentMethod) {
            if ($paymentMethod->IDCaja && $this->isValidCashRegister($boxRepository, $collection->FechaCobranza, $paymentMethod->IDCaja)) {
                return true;
            }
        }

        return false;
    }

    private function isValidCashRegister(CajasRepository $boxRepository, Carbon $date, int $cashRegisterId): bool
    {
        return $boxRepository->validateArcheoDate($date, $cashRegisterId);
    }
}