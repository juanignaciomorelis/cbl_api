<?php

namespace App\Rules\Receipt;

use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Arr;

class ValidateCorrelative implements Rule
{
    private ?ReceiptRepository $repository = null;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly int $userId, private readonly array $data)
    {
        $this->repository = new ReceiptRepository;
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
        foreach (['mode', 'salePointId', 'fceMiPYME', 'typeReceipt'] as $key) {
            if (!isset($this->data[$key])) {
                return true;
            }
        }

        if (!is_numeric($value)) {
            return true;
        }

        if (empty($this->data['id']) && ReceiptTypeEnum::COT->notEquals($this->data['typeReceipt'])) {
            return !$this->repository->validatorCorrelative(
                $this->data['id'] ?? null,
                $this->userId,
                $this->data['mode'],
                $this->data['salePointId'],
                intval($value),
                $this->data['typeReceipt'],
                $this->data['fceMiPYME'],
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
