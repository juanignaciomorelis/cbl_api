<?php

namespace App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use Illuminate\Contracts\Validation\Rule;

class ValidReceiptNumberRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly ?string $mode, private readonly ?string $type)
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
        if (empty($this->mode) && empty($this->type)) {
            return true;
        }

        return $this->mode === 'E' || !ReceiptTypeEnum::isCotOrNct($this->type);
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
