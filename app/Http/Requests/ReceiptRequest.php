<?php

namespace App\Http\Requests;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Domain\Validation\ReceiptValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReceiptRequest extends FormRequest
{

    private ReceiptValidationInterface $validationStrategy;

    private InvoiceDTOInterface $invoiceDTO;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->validationStrategy->authorize($this);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $data = array_merge($this->all(), $this->route()->parameters());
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
        $user = JWTAuth::user();
        $this->invoiceDTO = ReceiptStrategyFactory::createFromArray(
            $this->only($this->getFields()),
            $user,
            JWTAuth::country(),
            JWTAuth::isMultiCurrency(),
        );
        $this->validationStrategy = ReceiptValidationStrategyFactory::create(
            $user,
            JWTAuth::emailJwt(),
            JWTAuth::country(),
            JWTAuth::isMultiCurrency(),
            $this->invoiceDTO
        );
        $this->validationStrategy->prepareForValidation($this);
        $this->validationStrategy->setDto($this->invoiceDTO);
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
            'mode',
            'channel',
            'typeReceipt',
            'createdAt',
            'expirationDate',
            'number',
            'typeConcept',
            'amountNotRecorded',
            'ivaPerception',
            'perceptionIIBB',
            'currencyId',
            'exchangeRate',
            'applyPerceptionRG5329',
            'saleConditionId',
            'saleCondition',
            'shippingError',
            'receivedDate',
            'observations',
            'jurisdictionId',
            'saleIntegrationId',
            'integrationId',
            'inventoryId',
            'remittanceNumber',
            'purchaseOrderNumber',
            'additionalUserId',
            'saleOrderId',
            'associatedReceipt',
            'associatedReceiptId',
            'dateServiceSince',
            'dateServiceTo',
            'externalRef',
            'posOriginId',
            'sellerId',
            'ivaPerceptionRG53293',
            'ivaPerceptionRG532915',
            'afipObservations',
            'fceMiPYME',
            'items',
            'taxes',
            'person',
            'issue',
            'applyVat',
            'cancelInSameCurrency',
        ];
    }

    /**
     * @throws \Throwable
     */
    protected function passedValidation(): void
    {
        $this->validationStrategy->passedValidation($this);
    }

    /**
     * Obtiene el DTO generado a partir del request
     *
     * @return \App\Domain\DTO\InvoiceDTOInterface
     */
    public function getDTO(): \App\Domain\DTO\InvoiceDTOInterface
    {
        return $this->invoiceDTO;
    }

    public function validateResolved(): void
    {
        DB::enableQueryLog();
        $startTime = microtime(true);

        parent::validateResolved();

        $endTime = microtime(true);
        $queries = DB::getQueryLog();

        Log::info('FormRequest Validation Queries', [
            'request' => static::class,
            'start' => $startTime,
            'end' => $endTime,
            'total_duration_ms' => round(($endTime - $startTime) * 1000, 2),
            'queries_count' => count($queries),
            'queries_time_ms' => collect($queries)->sum('time'),
            'queries' => collect($queries)->map(fn($q) => [
                'sql' => $q['query'],
                'bindings' => $q['bindings'],
                'time_ms' => $q['time']
            ])->toArray()
        ]);

        DB::disableQueryLog();
    }
}
