<?php

namespace App\Rules\Receipt;

use App\Enums\ReceiptTypeEnum;
use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;

abstract class ValidateAssociatedReceipt implements Rule
{
    protected const SPACE_SYMBOL = ' ';
    protected const HYPHEN_SYMBOL = '-';

    private ?Receipt $receipt = null;

    /**
     * @var array<string, mixed>
     */
    protected array $data;

    public function __construct(?array $data = [])
    {
        $this->data = $data;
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

    /**
     * @param string $value
     * @return array<int, string>
     */
    protected function getAssociatedReceiptSpace(string $value): array
    {
        return explode(self::SPACE_SYMBOL, $value);
    }

    /**
     * @param string $value
     * @return array<int, string>
     */
    protected function getAssociatedReceiptHyphen(string $value): array
    {
        return explode(self::HYPHEN_SYMBOL, $value);
    }

    /**
     * @param string $value
     * @return bool
     */
    protected function validateAssociatedReceiptSpace(string $value): bool
    {
        return count($this->getAssociatedReceiptSpace($value)) === 2;
    }

    /**
     * @param string $point
     * @param string $number
     * @return ?Receipt
     */
    protected function findReceiptByTypes(string $point, string $number): ?Receipt
    {
        if (is_a($this->receipt, Receipt::class)) {
            return $this->receipt;
        }

        $this->receipt = resolve(ReceiptRepository::class)->findReceiptByTypes(
            $this->data['person_id'],
            intval($point),
            intval($number),
            $this->getReceiptType($this->data['type'])
        );

        return $this->receipt;
    }

    /**
     * @param string $type
     * @return array<int, string>
     */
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
}
