<?php

namespace App\Rules\Receipt;

use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;

abstract class ValidateAssociatedReceipt implements Rule
{
    protected const SPACE_SYMBOL = ' ';
    protected const HYPHEN_SYMBOL = '-';

    private ?Receipt $receipt = null;

    public function __construct(protected ?int $userId = null, protected ?array $data = [])
    {
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return '';
    }

    protected function getAssociatedReceiptSpace($value): array
    {
        return explode(self::SPACE_SYMBOL, $value);
    }

    protected function getAssociatedReceiptHyphen($value): array
    {
        return explode(self::HYPHEN_SYMBOL, $value);
    }

    protected function validateAssociatedReceiptSpace($value): bool
    {
        return count($value) !== 2;
    }

    protected function validateAssociatedReceiptHyphen($value): bool
    {
        return count($value) !== 2;
    }

    protected function findReceiptByTypes($value): ?Receipt
    {
        if (is_a($this->receipt, Receipt::class)) {
            return $this->receipt;
        }

        $point = $this->getAssociatedReceiptHyphen($value)[0];

        if (! $this->validateAssociatedReceiptSpace($this->getAssociatedReceiptSpace($value))) {
            $point = $this->getAssociatedReceiptHyphen($this->getAssociatedReceiptSpace($value)[1])[0];
        }

        $this->receipt = ReceiptRepository::findReceiptByTypes(
            $this->userId,
            $this->data['person_id'],
            intval($point),
            intval($this->getAssociatedReceiptHyphen($value)[1]),
            $this->getReceiptType($this->data['type'])
        );

        return $this->receipt;
    }

    protected function getReceiptType(string $type): array
    {
        return match ($type) {
            "NCA" => ["FCA", "NDA"],
            "NCB" => ["FCB", "NDB"],
            "NCC" => ["FCC", "NDC"],
            "NCE" => ["FCE", "NDE"],
            "NCM" => ["FCM", "NDM"],
            "NDA" => ["FCA", "NCA"],
            "NDB" => ["FCB", "NCB"],
            "NDC" => ["FCC", "NCC"],
            "NDE" => ["FCE", "NCE"],
            "NDM" => ["FCM", "NCM"],
            default => ["", ""],
        };
    }
}
