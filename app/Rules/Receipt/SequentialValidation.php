<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;

class SequentialValidation implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(
        private int $userId,
        private string $mode,
        private int $salesPointId,
        private string $type,
        private string $number,
        private bool $fceMiPyme
    )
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
        if ($value === 0 && $this->type !== 'COT' && $this->mode !== 'E') {
            return ReceiptRepository::validateSequential(
                $value,
                $this->userId,
                $this->salesPointId,
                $this->number,
                $this->type,
                $this->fceMiPyme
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
