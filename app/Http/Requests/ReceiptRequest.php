<?php

namespace App\Http\Requests;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use App\Exceptions\ValidationErrorProcessingException;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ReceiptRequest extends FormRequest
{

    private ReceiptValidationInterface $validationStrategy;

    private Usuario $user;

    public function __construct(array $query = [], array $request = [], array $attributes = [], array $cookies = [], array $files = [], array $server = [], $content = null)
    {
        parent::__construct($query, $request, $attributes, $cookies, $files, $server, $content);
        $this->user = JWTAuth::user();
        $this->validationStrategy = ReceiptValidationStrategyFactory::create($this->user, JWTAuth::emailJwt(), JWTAuth::country());
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        /*if (app()->environment('testing')) {
            return true;
        }

        if ($this->filled('type')) {
            return $this->validationStrategy->validateUserReceiptType(ReceiptTypeEnum::from($this->input('type')));
        }*/
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $data = $this->only($this->getFields());
        $data['id'] = $this->route('receipt');
        $data['inventoryId'] = $this->input('inventoryId') ?? (new InventariosRepository())
            ->getInventoryByUserAndDefault($this->user->IDUsuario);
        return $this->validationStrategy->getRules($data);
    }

    /**
     * Retrieve the messages from the validation strategy.
     *
     * @return array
     */
    public function messages(): array
    {
        return $this->validationStrategy->getMessages();
    }

    /**
     * Retrieve the attributes from the validation strategy.
     *
     * @return array
     */
    public function attributes(): array
    {
        return $this->validationStrategy->getAttributes();
    }

    /**
     * @throws ValidationErrorProcessingException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new ValidationErrorProcessingException($validator);
    }

    protected function prepareForValidation(): void
    {
        if ($this->isMethod('PUT')) {
            $receipt = resolve(ReceiptRepository::class)->getReceiptsById($this->route('receipt'));

            if ($receipt && !empty($receipt->FechaCAE)) {
                abort(403, 'No se puede modificar el comprobante.');
            }
        }
    }

    /**
     * Obtener los campos requeridos para construir el payload.
     *
     * @return array
     */
    public function getFields(): array
    {
        return [
            'userId',
            'salesPointId',
            'personId',
            'recipientType',
            'mode',
            'channel',
            'type',
            'receiptDate',
            'expirationDate',
            'totalNetAmount',
            'totalGrossAmount',
            'number',
            'typeConcept',
            'sent',
            'balance',
            'amountNotRecorded',
            'ivaPerception',
            'perceptionIIBB',
            'currencyId',
            'exchangeRate',
            'applyPerceptionRG5329',
            'highDate',
            'processDate',
            'salesConditionId',
            'salesCondition',
            'attributes',
            'cae',
            'caeDate',
            'error',
            'sendDate',
            'shippingError',
            'receivedDate',
            'observations',
            'jurisdictionId',
            'userHigh',
            'userModify',
            'saleIntegrationId',
            'integrationId',
            'inventoryId',
            'remittanceNumber',
            'purchaseOrderNumber',
            'additionalUserId',
            'commission',
            'salesOrderId',
            'associatedReceipt',
            'dateServiceSince',
            'dateServiceTo',
            'externalRef',
            'posOriginId',
            'modificationDate',
            'sellerId',
            'ivaPerceptionRG53293',
            'ivaPerceptionRG532915',
            'afipObservations',
            'fceMiPYME',
            'items',
            'taxes',
            'person',
            'isDraft',
        ];
    }
}
