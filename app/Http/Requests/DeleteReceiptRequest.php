<?php

namespace App\Http\Requests;

use App\Domain\Validation\ReceiptDeleteValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use App\Exceptions\ValidationErrorProcessingException;
use App\Models\Receipt;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class DeleteReceiptRequest extends FormRequest
{
    private ReceiptDeleteValidationInterface $validationStrategy;

    private Receipt $receipt;

    public function authorize(): bool
    {
        return $this->validationStrategy->authorize($this);
    }

    public function rules(): array
    {
        return $this->validationStrategy->getRules($this);
    }

    public function messages(): array
    {
        return $this->validationStrategy->getMessages();
    }

    public function getReceipt(): Receipt
    {
        return $this->validationStrategy->getReceipt();
    }

    public function getCollection(): ?\App\Models\CollectionModel
    {
        return $this->validationStrategy->getCollection();
    }

    /**
     * @throws \Throwable
     */
    protected function prepareForValidation(): void
    {
        $this->validationStrategy = ReceiptValidationStrategyFactory::createForDelete(
            JWTAuth::user(),
            JWTAuth::country(),
            $this->route('id')
        );
        $this->validationStrategy->prepareForValidation($this);
    }

    /**
     * @throws ValidationErrorProcessingException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new ValidationErrorProcessingException($validator);
    }
}
