<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\EntryRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidClosedPeriod implements Rule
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
        return resolve(EntryRepository::class)->validateAccountingClosure($value);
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
