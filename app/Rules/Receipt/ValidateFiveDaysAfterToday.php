<?php

namespace App\Rules\Receipt;

use Carbon\Carbon;
use Illuminate\Contracts\Validation\Rule;

class ValidateFiveDaysAfterToday implements Rule
{

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $inputDate = Carbon::createFromFormat('d/m/Y', $value);
        $minDate = Carbon::now()->addDays(5)->startOfDay();
        return $minDate->greaterThanOrEqualTo($inputDate);
    }

    /**
     * Get the validation error message.
     *
     */
    public function message()
    {

    }
}
