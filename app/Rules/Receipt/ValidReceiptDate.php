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
    public function __construct(private readonly string $dateLimitLoad, private readonly ?string $receiptType)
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
        return !empty($this->receiptType)
            && ReceiptTypeEnum::isCotOrNct($this->receiptType)
            && !empty($this->dateLimitLoad)
            && DateParser::lt(DateParser::parse($value), DateParser::parse($this->dateLimitLoad));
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
