<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class DecimalValidation implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly int $decimalPlaces)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if ($this->decimalPlaces === 0) {
            return floor($value) == $value;
        }
        $pattern = '/^\d+(\.\d{1,' . $this->decimalPlaces . '})?$/';
        return preg_match($pattern, (string)$value);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        if ($this->decimalPlaces === 0) {
            return __('validation.no_decimals', [
                'attribute' => ':attribute',
            ]);
        }

        return __('validation.decimal', [
            'attribute' => ':attribute',
            'decimal' => "0,{$this->decimalPlaces}",
        ]);
    }
}
