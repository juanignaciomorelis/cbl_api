<?php

namespace App\Http\Services;

use App\Domain\DTO\CollectionDTOInterface;
use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Models\CollectionModel;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\CajasRepository;
use App\Repositories\Mssql\CollectionDetailRepository;
use App\Repositories\Mssql\CollectionPaymentMethodRepository;
use App\Repositories\Mssql\CollectionRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\SeatRepository;
use App\Rules\Collection\ExistsCollectionNumber;
use App\Rules\Receipt\ValidClosedPeriod;
use App\Rules\Receipt\ValidReceiptDate;
use Illuminate\Support\Facades\Validator;

class CollectionService extends Service
{
    public function __construct(
        private readonly CollectionRepository              $collectionRepository,
        private readonly CollectionPaymentMethodRepository $collectionPaymentMethodRepository,
        private readonly CollectionDetailRepository        $collectionDetailRepository,
        private readonly SeatRepository                    $seatRepository,
        private readonly ReceiptRepository                 $receiptRepository,
        private readonly SeatService $seatService,
    )
    {
        parent::__construct();
    }

    /**
     * Registers a collection and its associated details and payment method.
     *
     * @param Usuario $user The user performing the operation.
     * @param Receipt|null $receipt The receipt associated with the collection, or null if there is no receipt.
     * @param CollectionDTOInterface $collectionDTO Data transfer object containing the collection details.
     * @param int|null $collectionId An optional ID of the existing collection to be updated.
     *
     * @return void The result returned by seat creation (or null).
     *
     * @throws ContabiliumException
     * @throws ValidationErrorProcessingException If validation of the collection data fails.
     * @throws \Throwable If validation of the collection data fails.
     */
    public function registerCollection(
        Usuario                $user,
        ?Receipt               $receipt,
        CollectionDTOInterface $collectionDTO,
        ?int                   $collectionId = null
    ): void
    {
        $payload = $collectionDTO->toArray();
        $this->validateCollectionDate($user, $receipt, $payload);
        $collection = null;

        if (!empty($collectionId)) {
            $collection = $this->collectionRepository->getCollectionById($collectionId);
        }

        if (!empty($collection) && !empty($collection->collectionDetails)) {
            $collection->collectionDetails()->delete();
        }

        $collection = $this->collectionRepository->createCollectionWithDetailsAndPaymentMethod(
            $collectionDTO,
            $collection
        );

        $this->seatService->addCollectionEntryUnified($user, $collection, ReceiptTypeEnum::isCreditNote($receipt->Tipo));
    }

    /**
     * Deletes a collection by its ID and performs the necessary updates on related data.
     *
     * @param CollectionModel|null $collection
     * @return void
     */
    public function delete(?CollectionModel $collection): void
    {
        if (empty($collection)) {
            return;
        }

        $receiptIds = $this->processCollectionDetails($collection);
        $balanceInFavorIds = $this->processPaymentMethods($collection);

        $this->seatRepository->deleteSubscriptionsByKeyAndValue('IDCobranza', $collection->IDCobranza);
        $this->collectionDetailRepository->deleteByCollectionId($collection->IDCobranza);
        $collection->delete();

        $this->updateReceipts($receiptIds);
        $this->updateBalancesInFavor($balanceInFavorIds);
    }

    /**
     * Updates the balances in favor associated with a specific receipt detail.
     *
     * @param int $detailId The ID of the receipt detail for which the balances in favor need to be updated.
     * @return void
     */
    public function updateBalancesInFavorByReceipt(int $detailId): void
    {
        Transactions::runProcedure("exec dbo.ActualizarSaldosAFavorPorComprobante ?", [$detailId]);
    }

    public function exists(int $id): bool
    {
        return $this->collectionRepository->exists($id);
    }

    /**
     * @throws ValidationErrorProcessingException
     */
    private function validateCollectionDate(Usuario $user, ?Receipt $receipt, array $collection): void
    {
        $rules = [
            'personId' => [
                'required',
                'exists:Personas,IDPersona',
            ],
            'number' => [
                'required',
                new ExistsCollectionNumber($collection['Tipo'], $collection['IDPuntoVenta']),
            ],
            'collectionDate' => array_filter([
                $user->isCorporatePlan() ? new ValidClosedPeriod($user->IDUsuario) : null,
                new ValidReceiptDate($user->FechaLimiteCarga, $receipt->Tipo),
            ]),
        ];

        $rules['collectionDate'] = array_filter($rules['collectionDate']);

        $validator = Validator::make(
            [
                'personId' => $collection['IDPersona'],
                'number' => $collection['Numero'],
                'collectionDate' => $collection['FechaCobranza'],
            ],
            $rules,
            [
                'personId.required' => 'El ID de la persona es requerido.',
                'personId.exists' => 'El cliente/proveedor es inexistente.',
                'number.required' => 'El número de cobranza es requerido.',
                'number.' . ExistsCollectionNumber::class => 'El Numero ingresado ya se encuentra registrado.',
                'collectionDate.' . ValidClosedPeriod::class => 'No puede agregar ni modificar una cobranza que se encuentre en un periodo cerrado.',
                'collectionDate.' . ValidReceiptDate::class => 'No puede agregar ni modificar una cobranza con fecha anterior a la fecha límite de carga. Revisa tu configuración desde Mi cuenta > Datos de mi empresa > Datos impositivos.',
            ]
        );

        if ($validator->fails()) {
            throw new ValidationErrorProcessingException($validator);
        }
    }

    private function processCollectionDetails(CollectionModel $collection): \Illuminate\Support\Collection
    {
        $receiptIds = collect();

        foreach ($collection->collectionDetails as $detail) {
            throw_if(
                !empty($detail->IDComprobante) && $this->collectionPaymentMethodRepository->existsPaymentMethodForDetail($detail->IDDetalle),
                new ContabiliumException('CANNOT_DELETE_COLLECTION_WITH_PAYMENT_METHOD')
            );

            if (!empty($detail->IDComprobante) && !$receiptIds->contains($detail->IDComprobante)) {
                $receiptIds->push($detail->IDComprobante);
            }
        }

        return $receiptIds;
    }

    private function processPaymentMethods(CollectionModel $collection): \Illuminate\Support\Collection
    {
        $receiptIds = collect();
        $balanceInFavorIds = collect();

        foreach ($collection->collectionPaymentMethod as $paymentMethod) {
            if (!empty($paymentMethod->IDCheque)) {
                $paymentMethod->check->update(['Estado' => 'Libre']);
            } elseif (!empty($paymentMethod->IDNotaCredito)) {
                $receiptIds->push($paymentMethod->IDNotaCredito);
            } elseif (!empty($paymentMethod->IDCaja)) {
                throw_if(
                    CajasRepository::validateArcheoDate($collection->FechaCobranza, $paymentMethod->IDCaja),
                    new ContabiliumException('CANNOT_DELETE_COLLECTION_WITH_ARCHAEO_DATE')
                );
            } elseif (!empty($paymentMethod->IDPagoACuenta) && !$balanceInFavorIds->contains($paymentMethod->IDPagoACuenta)) {
                $balanceInFavorIds->push($paymentMethod->IDPagoACuenta);
            }
        }

        // Fusionar con los IDs de comprobantes existentes
        $this->updateReceipts($receiptIds);

        return $balanceInFavorIds;
    }

    private function updateReceipts(\Illuminate\Support\Collection $receiptIds): void
    {
        foreach ($receiptIds as $receiptId) {
            if (!empty($receiptId)) {
                $this->receiptRepository->updateBalancesByReceipts($receiptId);
            }
        }
    }

    private function updateBalancesInFavor(\Illuminate\Support\Collection $balanceInFavorIds): void
    {
        foreach ($balanceInFavorIds as $balanceInFavorId) {
            if (!empty($balanceInFavorId)) {
                $this->updateBalancesInFavorByReceipt($balanceInFavorId);
            }
        }
    }

}
