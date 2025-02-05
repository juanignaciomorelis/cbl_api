<?php

namespace App\Rules\Receipt;

use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use Illuminate\Contracts\Validation\Rule;

class ReceiptTypeAndModeValidatorRule implements Rule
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

/*        if (ReceiptTypeEnum::isCotOrNct($this->type) && ModeTypeEnum::O->notEquals($this->mode)) {
            return false;
        }*/

        if (ModeTypeEnum::E->notEquals($this->mode) || !ReceiptTypeEnum::isCotOrNct($this->type)) {
            if (empty($value)) {
                return false;
            }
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
        return '';
    }
}
