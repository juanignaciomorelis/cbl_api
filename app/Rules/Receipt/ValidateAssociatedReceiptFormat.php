<?php

namespace App\Rules\Receipt;

class ValidateAssociatedReceiptFormat extends ValidateAssociatedReceipt
{

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if (empty($this->data)) {
            return true;
        }

        $receiptSpaces = $this->getAssociatedReceiptSpace($value);
        $receiptHyphenForValue = $this->getAssociatedReceiptHyphen($value);

        return $this->checkReceiptSpacesAndHyphens($receiptSpaces, $receiptHyphenForValue);
    }

    private function checkReceiptSpacesAndHyphens(array $spaces, array $hyphens): bool
    {
        return $this->isSingleSpaceAndDoubleHyphen($spaces, $hyphens) ||
            $this->isDoubleSpaceAndDoubleHyphen($spaces, $this->getHyphensFromSecondSpace($spaces));
    }

    private function getHyphensFromSecondSpace(array $spaces): array
    {
        return isset($spaces[1]) ? $this->getAssociatedReceiptHyphen($spaces[1]) : [];
    }
}
