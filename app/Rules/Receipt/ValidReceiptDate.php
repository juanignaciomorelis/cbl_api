<?php

namespace App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use App\Repositories\Mssql\UserRepository;
use App\Utilities\DateParser;
use Illuminate\Contracts\Validation\Rule;

class ValidReceiptDate implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly ?string $dateLimitLoad, private readonly ?string $receiptType)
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
        if (!empty($this->receiptType) && !ReceiptTypeEnum::isCotOrNct($this->receiptType)) {

            if (!empty($this->dateLimitLoad)) {
                $dateValue = DateParser::parse($value);
                $dateLimit = DateParser::parse($this->dateLimitLoad);

                if (DateParser::lt($dateValue, $dateLimit)) {
                    return false;
                }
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
