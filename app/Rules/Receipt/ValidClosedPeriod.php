<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\EntryRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidClosedPeriod implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly int $userId)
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
        return resolve(EntryRepository::class)->validateAccountingClosure($this->userId, $value);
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
