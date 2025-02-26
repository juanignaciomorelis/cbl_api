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
    public function __construct(private array $items = [])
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
        $invalidTypes = ["FCE", "NCE", "NDE"];

        if (in_array($value, $invalidTypes, true)) {
            if (! empty($this->items) && collect($this->items)->contains(fn($i) => $i['vat'] > 0)) {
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
