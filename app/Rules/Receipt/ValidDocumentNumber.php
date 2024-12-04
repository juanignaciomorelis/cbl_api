<?php

namespace App\Rules\Receipt;

use App\Enums\DocumentTypeEnum;
use App\Traits\DocumentNumberTrait;
use Illuminate\Contracts\Validation\Rule;

class ValidDocumentNumber implements Rule
{
    use DocumentNumberTrait;

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly string $country, private readonly ?string $type)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if (DocumentTypeEnum::DNI->equals($this->type)) {
            return $this->validDni($value);
        }

        return $this->validateDocumentNumber($value, $this->country);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return '';
    }

    private function validDni($value): bool
    {
        $dni = str_replace("-", "", $value);
        return strlen($dni) >= 7 && strlen($dni) <= 9 && is_numeric($dni);
    }
}
