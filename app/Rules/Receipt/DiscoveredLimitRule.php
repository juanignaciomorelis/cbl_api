<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;

class DiscoveredLimitRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(
        private readonly int     $userId,
        private readonly string  $country,
        private readonly ?int     $receiptId,
        private readonly ?float  $total,
        private readonly ?string $type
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
        if (!$this->total > 0) {
            return true;
        }

        if (empty($this->receiptId)) {
            return true;
        }

        $salesCondition = resolve(CondicionesVentaRepository::class, ['user_id' => $this->userId, 'country' => $this->country])
            ->getCondition($value);

        if (is_null($salesCondition) || $salesCondition->CobranzaAutomatica && !empty($this->type) && str_starts_with($this->type, 'NC')) {
            return true;
        }

        $person = resolve(PersonaRepository::class)->getById($value);
        $balance = resolve(ReceiptRepository::class)
            ->calculateOutstandingReceiptBalance($this->receiptId, $this->userId, $value);

        return $balance + $this->total <= $person->LimiteDescubierto;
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
}
