<?php

namespace App\Traits;

use App\Enums\ReceiptTypeEnum;

trait AssociatedReceiptTrait
{
    private string $spaceSymbol = ' ';
    private string $hyphenSymbol = '-';

    protected function getAssociatedReceiptSpace(string $value): array
    {
        return explode($this->spaceSymbol, $value);
    }

    protected function getAssociatedReceiptHyphen(string $value): array
    {
        return explode($this->hyphenSymbol, $value);
    }

    protected function getReceiptType(string $type): array
    {
        return ReceiptTypeEnum::getRelatedReceiptTypes($type);
    }

    protected function isSingleSpaceAndDoubleHyphen(array $receiptSpaces, array $receiptHyphens): bool
    {
        return count($receiptSpaces) === 1 && count($receiptHyphens) === 2 && $this->areAllElementsNumeric($receiptHyphens);
    }

    protected function isDoubleSpaceAndDoubleHyphen(array $receiptSpaces, array $receiptHyphens): bool
    {
        return count($receiptSpaces) === 2 && count($receiptHyphens) === 2 && $this->areAllElementsNumeric($receiptHyphens);
    }

    protected function areAllElementsNumeric(array $elements): bool
    {
        foreach ($elements as $element) {
            if (!is_numeric($element)) {
                return false;
            }
        }
        return true;
    }

    protected function extractPointAndNumber(array $spaces, array $hyphens): array
    {

        if ($this->isSingleSpaceAndDoubleHyphen($spaces, $hyphens)) {
            return [$hyphens[0], $hyphens[1]];
        }
        $spacesAux = $this->getAssociatedReceiptHyphen($spaces[1]);
        if ($this->isDoubleSpaceAndDoubleHyphen($spaces, $spacesAux)) {
            return [$spacesAux[0], $spacesAux[1]];
        }

        return [0, 0];
    }

    protected function validateAssociatedReceiptSpace(string $value): bool
    {
        return count($this->getAssociatedReceiptSpace($value)) === 2;
    }

    protected function getHyphensFromSecondSpace(array $spaces): array
    {
        return isset($spaces[1]) ? $this->getAssociatedReceiptHyphen($spaces[1]) : [];
    }

    protected function checkReceiptSpacesAndHyphens(array $spaces, array $hyphens): bool
    {
        return $this->isSingleSpaceAndDoubleHyphen($spaces, $hyphens) ||
            $this->isDoubleSpaceAndDoubleHyphen($spaces, $this->getHyphensFromSecondSpace($spaces));
    }
}