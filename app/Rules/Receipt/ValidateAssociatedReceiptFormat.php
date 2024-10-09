<?php

namespace App\Rules\Receipt;

class ValidateAssociatedReceiptFormat extends ValidateAssociatedReceipt
{
    private const EXPECTED_SYMBOLS_COUNT = 2;

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        $associatedReceiptSpace = $this->getAssociatedReceiptSpace($value);
        $associatedReceiptHyphen = $this->getAssociatedReceiptHyphen($value);

        if (count($associatedReceiptSpace) === self::EXPECTED_SYMBOLS_COUNT) {
            $receiptNumber = $associatedReceiptSpace[1];
            $associatedReceiptHyphen = $this->getAssociatedReceiptHyphen($receiptNumber);
        }

        if (count($associatedReceiptHyphen) === self::EXPECTED_SYMBOLS_COUNT) {
            return $this->checkFormat($associatedReceiptHyphen);
        }

        return false;
    }

    /**
     * Check if the associated receipt has the correct format.
     *
     * @param array<int, mixed> $associatedReceipt
     * @return bool
     */
    private function checkFormat(array $associatedReceipt): bool
    {
        return is_numeric($associatedReceipt[0]) && is_numeric($associatedReceipt[1]);
    }
}
