<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptDeleteValidationInterface;
use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Models\CollectionModel;
use App\Models\Receipt;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CollectionPaymentMethodRepository;
use App\Repositories\Mssql\CollectionRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Rules\Receipt\DiscoveredLimitRule;
use App\Rules\Receipt\NoCollectionAssociatedRule;
use App\Rules\Receipt\NoCollectionPaymentMethodWithCreditNoteRule;
use App\Rules\Receipt\NoReceiptWithCAERule;
use App\Rules\Receipt\ValidClosedPeriod;
use App\Rules\Receipt\ValidReceiptDate;
use Illuminate\Foundation\Http\FormRequest;

class ReceiptDeleteValidationStrategy implements ReceiptDeleteValidationInterface
{
    private CollectionRepository $collectionRepository;

    private CollectionPaymentMethodRepository $collectionPaymentMethodRepository;

    private readonly ReceiptRepository $receiptRepository;

    private Usuario $user;

    private ?Receipt $receipt;

    private ?CollectionModel $collection;

    /**
     * @inheritDoc
     */
    public function authorize(FormRequest $request): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function getRules(FormRequest $request): array
    {
        return [
            'id' => [
                'exists:Comprobantes,IDComprobante',
                'bail',
                new NoCollectionAssociatedRule($this->collectionRepository),
                new NoCollectionPaymentMethodWithCreditNoteRule($this->collectionPaymentMethodRepository),
            ],
            'date' => $this->getReceiptDateRule($this->user, $request),
            'cae' => [
                new NoReceiptWithCAERule
            ],
            'collectionDate' => [
                new ValidClosedPeriod($this->user->IDUsuario),
                new ValidReceiptDate($this->user->FechaLimiteCarga, $request->input('type')),
            ],
        ];
    }

    /**
     * @inheritDoc
     */
    public function getMessages(): array
    {
        return [
            'id.exists' => 'The specified receipt does not exist.',
            'date.' . ValidClosedPeriod::class => 'El comprobante no puede eliminarse ya que el año contable ya fue cerrado.',
            'collectionDate.' . DiscoveredLimitRule::class => 'No puede eliminar una cobranza con fecha anterior a la fecha límite de carga. Revisa tu configuración desde Mi cuenta > Datos de mi empresa > Datos impositivos.',
            'collectionDate.' . ValidReceiptDate::class => 'La cobranza no puede eliminarse ya que el año contable ya fue cerrado.',
        ];
    }

    /**
     * @inheritDoc
     */
    public function prepareForValidation(FormRequest $request): void
    {
        $this->user = JWTAuth::user();
        $this->collectionRepository = new CollectionRepository;
        $this->collectionPaymentMethodRepository = new CollectionPaymentMethodRepository;
        $this->receiptRepository = new ReceiptRepository;
        $this->receipt = $this->receiptRepository->getReceiptsById($request->route('id'));
        $associatedCollection = [];
        if (!empty($this->receipt)) {
            $associatedCollection = $this->receiptRepository->getUniqueCollectionsAssociated($this->user->IDUsuario, $this->receipt->IDComprobante);
        }
        throw_if(count($associatedCollection) > 1, ContabiliumException::class, 'CANNOT_DELETE_RECEIPT_WITH_MULTIPLE_COLLECTIONS');
        $this->collection = $this->collectionRepository->getCollectionById($associatedCollection[0]->idcobranza ?? null);

        $request->merge([
            'id' => (int)$request->route('id'),
            'date' => $this->receipt?->FechaComprobante,
            'cae' => $this->receipt?->CAE,
            'type' => $this->receipt?->Tipo,
            'collectionId' => $associatedCollection,
            'collectionDate' => $this->collection?->FechaCobranza ?? null,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function getReceipt(): Receipt
    {
        return $this->receipt;
    }

    /**
     * @inheritDoc
     */
    public function getCollection(): ?CollectionModel
    {
        return $this->collection;
    }

    private function getReceiptDateRule(Usuario $user, FormRequest $request): array
    {
        $rules = [
            new ValidReceiptDate($user->FechaLimiteCarga, $request->input('type')),
        ];

        if (ReceiptTypeEnum::isFiscal($request->input('type'))) {
            $rules[] = new ValidClosedPeriod($user->IDUsuario);
        }

        return $rules;
    }
}
