<?php

namespace App\Rules\Receipt;

use App\Enums\ModeTypeEnum;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Arr;

class CheckReceiptAttributesRule implements Rule
{

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly array $payload)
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
        $keys = ['type', 'personId', 'salesPointId'];
        if (!Arr::has($this->payload, $keys) || in_array(null, Arr::only($this->payload, $keys), true)) {
            return true;
        }

        if ((int)$value === 0) {
            return true;
        }

        $isMiPyME = $this->payload['fceMiPYME'] ?? false;

        $receipt = resolve(ReceiptRepository::class)->findExistingInvoice(
            $this->payload['type'],
            intval($value),
            $this->payload['personId'],
            $this->payload['salesPointId'],
        );

        if (!empty($receipt) && ModeTypeEnum::E->equals($receipt->Modo)) {
            return true;
        }

        return !($isMiPyME && !empty($receipt) && !empty($receipt->Atributos));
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
