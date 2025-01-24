<?php

namespace App\Rules\Receipt;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Arr;

class ExportInvoicePerceptionRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly array $data)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if (! Arr::has($this->data, ['vat_perception', 'perception_iibb',])) {
            return true;
        }

        $invalidTypes = ["FCE", "NCE", "NDE"];

        if (in_array($value, $invalidTypes, true)) {
            if ($this->data['vat_perception'] > 0 || $this->data['perception_iibb'] > 0) {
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
    public function message(): string
    {
        return '';
    }
}
