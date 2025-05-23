<?php

namespace App\Http\Requests;

use App\Exceptions\ValidationErrorProcessingException;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CreditNoteRequest extends FormRequest
{
    private ReceiptRepository $receiptRepository;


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
        return [
            'id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    $receipt = $this->receiptRepository->getAssociatedReceipt($value);
                    if ($receipt) {
                        $fail('The credit note already exists.');
                    }
                },
            ]
            ,
            'observations' => 'nullable|string|max:255',
            'issue' => 'boolean',
        ];
    }

    /**
     * @throws \Throwable
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['id' => $this->route('id')]);
        $this->receiptRepository = new ReceiptRepository();
    }

    /**
     * @throws ValidationErrorProcessingException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new ValidationErrorProcessingException($validator);
    }
}
