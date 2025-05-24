<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class StrictNumeric implements Rule
{

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        return is_int($value) || is_float($value);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return 'The field :attribute must be a valid number (not numeric strings)';
    }
}
