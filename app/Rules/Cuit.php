<?php

namespace App\Rules;

use App\Traits\CuitTrait;
use Illuminate\Contracts\Validation\InvokableRule;

class Cuit implements InvokableRule
{
    use CuitTrait;
    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     * @return void
     */
    public function __invoke($attribute, $value, $fail)
    {
        if (!$this->validateCuit($value)) {
            $fail('The :attribute is invalid');
        }

    }

}
