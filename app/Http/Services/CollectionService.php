<?php

namespace App\Http\Services;

use App\Domain\DTO\CollectionDTOInterface;
use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ValidationErrorProcessingException;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Repositories\Mssql\CollectionRepository;
use App\Rules\Collection\ExistsCollectionNumber;
use App\Rules\Receipt\ValidClosedPeriod;
use App\Rules\Receipt\ValidReceiptDate;
use Illuminate\Support\Facades\Validator;

class CollectionService extends Service
{
    public function __construct(
        private readonly CollectionRepository $collectionRepository,
        private readonly SeatService $seatService
    ) {
        parent::__construct();
    }

    /**
     * @throws ValidationErrorProcessingException
     * @throws \Throwable
     *
     */
    public function registerCollection(
        Usuario $user,
        ?Receipt $receipt,
        CollectionDTOInterface $collectionDTO,
        ?int $collectionId = null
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

        /*if (ReceiptTypeEnum::isCreditNote($receipt->Tipo)) {
            $this->seatService->addCollectionEntryByNC(
                $user,
                $collection,
            );
        } else {
            $this->seatService->addCollectionEntry(
                $user,
                $collection,
            );
        }*/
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
}