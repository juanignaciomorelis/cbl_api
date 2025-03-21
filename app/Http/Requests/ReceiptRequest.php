<?php

namespace App\Http\Requests;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Domain\Validation\ReceiptValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptStatusEnum;
use App\Exceptions\ContabiliumException;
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

    private InvoiceDTOInterface $invoiceDTO;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $data = $this->only([
            'id',
            ...$this->getFields(),
        ]);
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

    /**
     * @throws \Throwable
     */
    protected function prepareForValidation(): void
    {
        throw_if(empty($this->all()), new ContabiliumException('REQUEST_EMPTY'));
        if ($this->isMethod('PUT')) {
            $this->merge([
                'id' => $this->route('receipt'),
            ]);
        }
        $this->merge([
            'inventoryId' => $this->input('inventoryId') ?? resolve(InventariosRepository::class)->getInventoryByUserAndDefault($this->user->IDUsuario),
            'status' => $this->resolveStatus(),
            'saleOrderId' => $this->input('saleOrderId') === 0 ? null : $this->input('saleOrderId'),
            'sellerId' => $this->input('sellerId') === 0 ? null : $this->input('sellerId'),
            'typeReceipt' => strtoupper($this->input('typeReceipt')),
            'mode' => strtoupper($this->input('mode')),
            'items' => array_map(function ($item) {
                if (isset($item['conceptId']) && $item['conceptId'] === 0) {
                    $item['conceptId'] = null;
                }

                if (isset($item['subscriptionId']) && $item['subscriptionId'] === 0) {
                    $item['subscriptionId'] = null;
                }

                if (isset($item['accountPlanId']) && $item['accountPlanId'] === 0) {
                    $item['accountPlanId'] = null;
                }

                if (isset($item['categoryId']) && $item['categoryId'] === 0) {
                    $item['categoryId'] = null;
                }

                if (isset($item['currencyId']) && $item['currencyId'] === 0) {
                    $item['currencyId'] = null;
                }

                if (isset($item['inventoryId']) && $item['inventoryId'] === 0) {
                    $item['inventoryId'] = null;
                }

                return $item;
            }, $this->input('items', [])),
        ]);

        if ($this->has('person')) {
            $this->merge([
                'person.documentType' => strtoupper($this->input('person.documentType')),
            ]);
        }

        if ($this->isMethod('PUT')) {
            $receipt = resolve(ReceiptRepository::class)->getReceiptsById((int)$this->route('receipt'));
            throw_if($receipt && !empty($receipt->FechaCAE), new ContabiliumException("RECEIPT_MODIFICATION_NOT_ALLOWED"));
        }

        $this->user = JWTAuth::user();
        $this->invoiceDTO = ReceiptStrategyFactory::create($this->user, JWTAuth::emailJwt(), JWTAuth::country());
        $this->validationStrategy = ReceiptValidationStrategyFactory::create($this->user, JWTAuth::emailJwt(), JWTAuth::country(), $this->invoiceDTO);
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
            'salePointId',
            'personId',
            'recipientType',
            'mode',
            'channel',
            'typeReceipt',
            'createdAt',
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
            'saleConditionId',
            'saleCondition',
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
            'saleOrderId',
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
            'status',
        ];
    }

    /**
     * @throws \Throwable
     */
    protected function passedValidation(): void
    {
        throw_if($this->invoiceDTO->getTotal() <= 0, new ContabiliumException('INVOICE_TOTAL_ZERO_NOT_ALLOWED'));
    }

    private function resolveStatus(): ?string
    {
        if ($this->isCounterfoilMode()) {
            return null;
        }

        $statusInputValue = strtoupper($this->input('status', ReceiptStatusEnum::Draft->value));
        return $statusInputValue;
    }

    private function isCounterfoilMode(): bool
    {
        $mode = strtoupper($this->input('mode'));
        return ModeTypeEnum::T->equals($mode);
    }

}
