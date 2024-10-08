<?php

namespace App\Http\Requests;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use App\Exceptions\ValidationErrorProcessingException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ReceiptRequest extends FormRequest
{

    private ReceiptValidationInterface $validationStrategy;


    public function __construct(array $query = [], array $request = [], array $attributes = [], array $cookies = [], array $files = [], array $server = [], $content = null)
    {
        parent::__construct($query, $request, $attributes, $cookies, $files, $server, $content);
        $this->validationStrategy = ReceiptValidationStrategyFactory::create(JWTAuth::id(), JWTAuth::country());
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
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
        $this->merge(['id' => $this->route('_id', 0)]);
        return $this->validationStrategy->getRules($this->all());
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

}
