<?php

namespace App\Rules\Receipt;

use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Arr;

class ValidateCorrelative implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly array $data)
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
        foreach (['mode', 'salePointId', 'fceMiPYME', 'personId', 'typeReceipt'] as $key) {
            if (!isset($this->data[$key])) {
                return true;
            }
        }

        if (!is_numeric($value)) {
            return true;
        }

        if (empty($this->data['id']) && ReceiptTypeEnum::COT->notEquals($this->data['typeReceipt']) && ModeTypeEnum::E->notEquals($this->data['mode'])) {
            return !resolve(ReceiptRepository::class)->checkReceiptExistence(
                $this->data['personId'],
                $this->data['typeReceipt'],
                $this->data['salePointId'],
                intval($value),
                $this->data['fceMiPYME'],
                true
            );
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return void
     */
    public function message(): void
    {
    }
}
