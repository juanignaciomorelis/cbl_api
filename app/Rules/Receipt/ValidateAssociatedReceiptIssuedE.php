<?php

namespace App\Rules\Receipt;

use Illuminate\Support\Arr;

class ValidateAssociatedReceiptIssuedE extends ValidateAssociatedReceipt
{

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(int $userId, array $data)
    {
        parent::__construct($userId, $data);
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
        if (!Arr::has($this->data, 'person_id') &&
            $this->validateAssociatedReceiptSpace($value) &&
            $this->validateAssociatedReceiptHyphen($value)) {
            return true;
        }

        $invoice = $this->findReceiptByTypes($value);

        if (empty($invoice)) {
            return true;
        }

        if ($invoice->Modo === 'E' && empty($invoice->FechaCAE)) {
            return false;
        }

        return true;
    }
}
