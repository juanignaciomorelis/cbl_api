<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Arr;

class SequentialValidation implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(
        private int $userId,
        private array $data
    )
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     * @return bool
     * @throws \Throwable
     */
    public function passes($attribute, $value): bool
    {
        throw_if(! Arr::has($this->data, ['mode', 'sales_point_id', 'type', 'number', 'fceMiPYME']),
            new \InvalidArgumentException('The data array must contain the keys: mode, sales_point_id, type, number, fceMiPYME'));

        if ($value === 0 && $this->data['type'] !== 'COT' && $this->data['mode'] !== 'E') {
            return ReceiptRepository::validateSequential(
                $value,
                $this->userId,
                $this->data['sales_point_id'],
                $this->data['number'],
                $this->data['type'],
                $this->data['fceMiPYME'],
            );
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
        return 'Ya existe un comprobante con el mismo numero cargado.';
    }
}
