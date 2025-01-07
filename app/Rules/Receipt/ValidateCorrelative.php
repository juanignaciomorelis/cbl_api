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
    public function passes($attribute, $value)
    {

        foreach (['mode', 'sales_point_id', 'number', 'fceMiPYME'] as $key) {
            if (!isset($this->data[$key])) {
                return true;
            }
        }

        if (empty($this->data['id']) && ReceiptTypeEnum::COT->notEquals($value) && ModeTypeEnum::E->notEquals($this->data['mode'])) {
            return resolve(ReceiptRepository::class)->checkReceiptExistence(
                $this->data['type'],
                $this->data['sales_point_id'],
                intval($value),
                $this->data['fceMiPYME']
            );
        }

        return true;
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
