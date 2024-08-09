<?php

namespace App\Rules\Receipt;

use Illuminate\Contracts\Validation\Rule;

class ExportInvoiceRule implements Rule
{

    private string $errorMessage = '';

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private float $VATPerception, private float $perceptionIIBB, private array $items)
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
        $invalidTypes = ["FCE", "NCE", "NDE"];

        if (in_array($value, $invalidTypes, true)) {
            if (! empty($this->items) && collect($this->items)->contains(fn($i) => $i['vat'] > 0)) {
                $this->errorMessage = 'Los comprobantes de exportación estan exentos de IVA, por favor modifique el IVA de los productos.';
                return false;
            }
        }

        if ($this->VATPerception > 0 || $this->perceptionIIBB > 0) {
            $this->errorMessage = 'Los comprobantes de exportación estan exentos de percepciones.';
            return false;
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
        return $this->errorMessage;
    }
}
