<?php

namespace App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use App\Repositories\Mssql\UserRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidReceiptDate implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly int $userId, private readonly string $country, private readonly ?string $receiptType)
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
        return !is_null($this->receiptType) &&
            (ReceiptTypeEnum::isCotOrNct($this->receiptType) ||
                resolve(UserRepository::class)->validateLoadLimitDate($this->userId, $this->country, $value));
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
