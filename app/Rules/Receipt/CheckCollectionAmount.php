<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CollectionDetailRepository;
use Illuminate\Contracts\Validation\Rule;

class CheckCollectionAmount implements Rule
{

    private float $totalCharged;

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly float $total)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, mixed $value): bool
    {
        $collectionRepo = resolve(CollectionDetailRepository::class);
        $this->totalCharged = $collectionRepo->getTotalCollected($value);

        return !$this->validateValue($value) || !$this->validateAmountCharged($this->totalCharged);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return 'El comprobante no se puede modificar por tener cobranzas superiores a ' . round($this->totalCharged, 2) . '. Debe modificar el importe cobrado para poder modificar el comprobante.';
    }

    private function validateValue($value): bool
    {
        return $value > 0;
    }

    private function validateAmountCharged($totalCharged): bool
    {
        return round($this->total, 2) < round($totalCharged, 2);
    }
}
