<?php

namespace App\Rules\Receipt;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Enums\ReceiptTypeEnum;
use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Cache;

abstract class ValidateAssociatedReceipt implements Rule
{
    protected const SPACE_SYMBOL = ' ';
    protected const HYPHEN_SYMBOL = '-';

    /**
     * @var array<string, mixed>
     */
    protected ?array $data;

    protected ?InvoiceDTOInterface $invoiceDTO;

    public function __construct(?InvoiceDTOInterface $invoiceDTO = null, ?array $data = [])
    {
        $this->data = $data;
        $this->invoiceDTO = $invoiceDTO;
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
        $cacheKey = "receipt_{$this->data['personId']}_{$point}_{$number}_{$this->data['type']}";

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($point, $number) {
            return resolve(ReceiptRepository::class)->findReceiptByTypes(
                $this->data['personId'],
                intval($point),
                intval($number),
                $this->getReceiptType($this->data['type'])
            );
        });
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
