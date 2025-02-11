<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\EntryRepository;
use App\Repositories\Mssql\SeatRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidClosedPeriod implements Rule
{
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
        return resolve(SeatRepository::class)->validateAccountingClosure($this->userId, $value);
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
