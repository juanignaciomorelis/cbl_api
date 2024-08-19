<?php

namespace App\Rules\Receipt;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Arr;

class ExportInvoiceRule implements Rule
{

    private string $errorMessage = '';

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private array $data)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     * @return bool
     * @throws \Throwable
     */
    public function passes($attribute, $value): bool
    {
        throw_if(! Arr::has($this->data, ['vat_perception', 'perception_iibb', 'items']), new \InvalidArgumentException('The data array must contain the keys: vat_perception, perception_iibb, items'));

        $invalidTypes = ["FCE", "NCE", "NDE"];

        if (in_array($value, $invalidTypes, true)) {
            if (! empty($this->data['items']) && collect($this->data['items'])->contains(fn($i) => $i['vat'] > 0)) {
                $this->errorMessage = 'Los comprobantes de exportación estan exentos de IVA, por favor modifique el IVA de los productos.';
                return false;
            }

            if ($this->data['vat_perception'] > 0 || $this->data['perception_iibb'] > 0) {
                $this->errorMessage = 'Los comprobantes de exportación estan exentos de percepciones.';
                return false;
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
        return $this->errorMessage;
    }
}
