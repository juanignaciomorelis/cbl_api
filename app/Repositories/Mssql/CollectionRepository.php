<?php

namespace App\Repositories\Mssql;

use App\Domain\DTO\Ar\Collection\CollectionDetailDTO;
use App\Domain\DTO\Ar\Collection\CollectionsPaymentMethodDTO;
use App\Domain\DTO\CollectionDTOInterface;
use App\Models\CollectionModel;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CollectionRepository
{
    /**
     * Retrieves a collection by its ID along with its related data.
     *
     * @param int|null $collectionId The ID of the collection to retrieve. If null, the method returns null.
     * @return CollectionModel|null The retrieved collection model with its associated data, or null if no collection is found.
     */
    public function getCollectionById(?int $collectionId): ?CollectionModel
    {
        if (!$collectionId) {
            return null;
        }
        return CollectionModel::with([
            'collectionDetails',
            'collectionPaymentMethod.receipt',
            'collectionPaymentMethod.check',
            'collectionPaymentMethod.bank.bankAccountPlan',
            'collectionPaymentMethod.box.cajaplandecuenta',
            'collectionWithholdings'])
            ->lockForUpdate()
            ->find($collectionId);
    }

    /**
     * Checks if a collection exists in the database with the specified criteria.
     *
     * @param string $type The type of the collection to check.
     * @param int $pointOfSaleId The ID of the point of sale associated with the collection.
     * @param int $number The number of the collection to check.
     * @return bool Returns true if the collection exists, otherwise false.
     */
    public function checkCollectionExistence(string $type, int $pointOfSaleId, int $number): bool
    {
        return CollectionModel::where('Tipo', $type)
            ->where('IDPuntoVenta', $pointOfSaleId)
            ->where('Numero', $number)
            ->exists();
    }

    /**
     * Checks if a collection is reconciled based on its payment methods.
     *
     * @param CajasRepository $boxRepository The repository used for box-related validation.
     * @param int|null $collectionId The ID of the collection to reconcile, or null if not specified.
     * @return bool True if the collection is reconciled, false otherwise.
     */
    public function reconciledCollection(CajasRepository $boxRepository, ?int $collectionId): bool
    {
        if (!$collectionId) {
            return false;
        }

        $collection = CollectionModel::with('collectionPaymentMethod')
            ->lockForUpdate()
            ->find($collectionId);
        if (!$collection) {
            return false;
        }

        return $this->validatePaymentMethods($boxRepository, $collection);
    }

    /**
     * Generates the next collection number for a specific type and user.
     *
     * @param string $type The collection type for which to generate the next number.
     * @param int $userId The ID of the user for whom the collection number is being generated.
     * @return string The next collection number formatted as an 8-digit string.
     */
    public function getNextCollectionNumber(string $type, int $userId): string
    {
        return DB::transaction(function () use ($type, $userId) {
            $defaultNumber = $this->getDefaultNumberForUser($userId);
            $maxNumber = CollectionModel::where('Tipo', $type)->lockForUpdate()->max('Numero');

            return $maxNumber !== null ? str_pad($maxNumber + 1, 8, '0', STR_PAD_LEFT) : $defaultNumber;
        });
    }

    /**
     * Creates or updates a collection with its associated details and payment method.
     *
     * @param CollectionDTOInterface $collectionDTO The data transfer object containing the collection data.
     * @param CollectionModel|null $existingCollection An optional existing collection to update; if null, a new collection will be created.
     * @return CollectionModel The created or updated collection model.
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

    /**
     * Retrieves a CollectionModel instance associated with the specified receipt ID.
     *
     * @param int $receiptId The ID of the receipt to search for.
     * @return CollectionModel|null The corresponding CollectionModel if found, or null if no match is found.
     */
    public function getCollectionByReceiptId(int $receiptId): ?CollectionModel
    {
        return CollectionModel::query()
            ->whereHas('collectionDetails', function ($query) use ($receiptId) {
                $query->where('IDComprobante', $receiptId);
            })->first();
    }

    /**
     * Retrieves all collections associated with the specified receipt ID.
     *
     * @param int $receiptId The ID of the receipt to search for.
     * @return \Illuminate\Database\Eloquent\Collection Collection of CollectionModel instances if found, or empty collection if no matches.
     */
    public function getCollectionsByReceiptId(int $receiptId): Collection
    {
        return CollectionModel::query()
            ->whereHas('collectionDetails', function ($query) use ($receiptId) {
                $query->where('IDComprobante', $receiptId);
            })
            ->get();
    }


    /**
     * Deletes a record with the specified ID.
     *
     * @param int $id The ID of the record to be deleted.
     * @return void
     */
    public function delete(int $id): void
    {
        CollectionModel::destroy($id);
    }

    /**
     * Determines whether a collection exists in the database with the specified ID.
     *
     * @param int|null $id The ID of the collection to check.
     * @return bool Returns true if the collection exists, otherwise false.
     */
    public function exists(?int $id): bool
    {
        return CollectionModel::where('IDCobranza', $id)->exists();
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
