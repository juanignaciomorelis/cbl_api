<?php

namespace App\Rules\Receipt;

use Illuminate\Contracts\Validation\Rule;

class NoReceiptWithCAERule implements Rule
{

    /**
     * Validates whether the given value is not empty.
     *
     * @param string $attribute The name of the attribute being validated.
     * @param mixed $value The value of the attribute being validated.
     * @return bool Returns true if the value is not empty; otherwise, false.
     */
    public function passes($attribute, $value): bool
    {
        return empty($value);
    }

    /**
     * Retrieves a message indicating that deletion is not possible due to electronic issuance.
     *
     * @return string The message stating the deletion restriction.
     */
    public function message(): string
    {
        return 'No se puede eliminar por estar emitido electrónicamente.';
    }
}
