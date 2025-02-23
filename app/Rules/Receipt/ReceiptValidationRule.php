<?php

namespace App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use App\Enums\VatConditionEnum;
use Illuminate\Contracts\Validation\Rule;

class ReceiptValidationRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly string $vatConditionEmitter, private readonly ?string $vatConditionReceiver)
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
        if (ReceiptTypeEnum::isCotOrNct($value)) {
            return true;
        }

        if ($this->vatConditionReceiver === null) {
            return false;
        }

        $position = strpos($value, ' ');
        $type = $position !== false ? substr($value, $position + 1) : substr($value, -1);

        $validReceipts = VatConditionEnum::getValidReceipts(
            VatConditionEnum::get($this->vatConditionEmitter),
            VatConditionEnum::get($this->vatConditionReceiver)
        );

        return in_array($type, $validReceipts);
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
