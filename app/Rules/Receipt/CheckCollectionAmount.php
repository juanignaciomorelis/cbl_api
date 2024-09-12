<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CollectionDetailRepository;
use Illuminate\Contracts\Validation\Rule;

class CheckCollectionAmount implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private float $total)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if ($value > 0) {
            $totalCharged = CollectionDetailRepository::getTotalCollected($value);
            if ($totalCharged > 0) {
                if (round($this->total, 2) < round($totalCharged, 2)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return "El comprobante no se puede modificar por tener cobranzas superiores a " . number_format($this->total, 2) . ". Debe modificar el importe cobrado para poder modificar el comprobante.";
    }
}
