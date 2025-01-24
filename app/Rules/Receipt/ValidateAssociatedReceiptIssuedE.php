<?php

namespace App\Rules\Receipt;

class ValidateAssociatedReceiptIssuedE extends ValidateAssociatedReceipt
{

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(array $data)
    {
        parent::__construct($data);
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
        if (empty($this->data)) {
            return true;
        }

        $spaces = $this->getAssociatedReceiptSpace($value);
        $hyphens = $this->getAssociatedReceiptHyphen($value);

        list($point, $number) = $this->extractPointAndNumber($spaces, $hyphens);

        $invoice = $this->findReceiptByTypes($point, $number);

        if (empty($invoice)) {
            return true;
        }

        if ($invoice->Modo === 'E' && empty($invoice->FechaCAE)) {
            return false;
        }

        return true;
    }
}
