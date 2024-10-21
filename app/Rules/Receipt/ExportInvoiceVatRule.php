<?php

namespace App\Rules\Receipt;

use Arr;
use Illuminate\Contracts\Validation\Rule;

class ExportInvoiceVatRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private array $data)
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
        if (! Arr::has($this->data, ['items'])) {
            return true;
        }

        $invalidTypes = ["FCE", "NCE", "NDE"];

        if (in_array($value, $invalidTypes, true)) {
            if (! empty($this->data['items']) && collect($this->data['items'])->contains(fn($i) => $i['vat'] > 0)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return '';
    }
}
