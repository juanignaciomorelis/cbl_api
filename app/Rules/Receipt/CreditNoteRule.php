<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CollectionDetailRepository;
use Illuminate\Contracts\Validation\Rule;

class CreditNoteRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private int $receiptId)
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
        if ($this->receiptId > 0 && str_starts_with($value, 'NC') && CollectionDetailRepository::hasAssociatedCharges($this->receiptId)) {
            return false;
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
        return 'No se puede guardar como nota de crédito porque tiene una cobranza asociada.';
    }
}
