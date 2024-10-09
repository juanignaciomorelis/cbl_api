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

    public function __construct(protected ?int $userId = null, ?array $data = [])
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
     * @param array<int, string> $value
     * @return bool
     */
    protected function validateAssociatedReceiptSpace(array $value): bool
    {
        return count($value) !== 2;
    }

    /**
     * @param array<int, string> $value
     * @return bool
     */
    protected function validateAssociatedReceiptHyphen(array $value): bool
    {
        return count($value) !== 2;
    }

    /**
     * @param string $value
     * @return ?Receipt
     */
    protected function findReceiptByTypes(string $value): ?Receipt
    {
        if (is_a($this->receipt, Receipt::class)) {
            return $this->receipt;
        }

        $point = $this->getAssociatedReceiptHyphen($value)[0];

        if (! $this->validateAssociatedReceiptSpace($this->getAssociatedReceiptSpace($value))) {
            $point = $this->getAssociatedReceiptHyphen($this->getAssociatedReceiptSpace($value)[1])[0];
        }

        $this->receipt = resolve(ReceiptRepository::class)->findReceiptByTypes(
            $this->userId,
            $this->data['person_id'],
            intval($point),
            intval($this->getAssociatedReceiptHyphen($value)[1]),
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
}
