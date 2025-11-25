<?php

namespace App\Rules\Receipt;

use App\Models\Concept;
use Illuminate\Contracts\Validation\Rule;

class ValidateConceptParentRule implements Rule
{
    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        return !Concept::where('IDConceptoPadre', $value)->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return void
     */
    public function message()
    {
    }
}
