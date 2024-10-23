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
    public function __construct(private readonly array $payload)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (!Arr::has($this->payload, ['id', 'mode', 'sales_point_id',  'type', 'fceMiPYME'])) {
            return true;
        }

        if (!empty($this->payload['id']) && ModeTypeEnum::E->equals($this->payload['mode']) && ReceiptTypeEnum::COT->equals($this->payload['type'])) {
            return true;
        }

        return !resolve(ReceiptRepository::class)->checkReceiptExistence(
            $this->payload['id'],
            $this->payload['type'],
            $this->payload['sales_point_id'],
            intval($value),
            $this->payload['fceMiPYME']
        );
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return '';
    }
}
