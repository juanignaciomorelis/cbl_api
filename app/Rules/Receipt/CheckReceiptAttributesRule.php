<?php

namespace App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Arr;

class CheckReceiptAttributesRule implements Rule
{

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly array $payload)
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
        $keys = ['typeReceipt', 'personId', 'salePointId', 'personId'];
        if (!Arr::has($this->payload, $keys) || in_array(null, Arr::only($this->payload, $keys), true)) {
            return true;
        }

        if ((int)$value === 0) {
            return true;
        }

        if (ReceiptTypeEnum::isCotOrNct($this->payload['typeReceipt'])) {
            return true;
        }

        $isMiPyME = $this->payload['fceMiPYME'] ?? false;

        $exists = resolve(ReceiptRepository::class)->checkReceiptExistence(
            $this->payload['personId'],
            $this->payload['typeReceipt'],
            intval($this->payload['salePointId']),
            intval($value),
            $isMiPyME
        );

        return !$exists;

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
