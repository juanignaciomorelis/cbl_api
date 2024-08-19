<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\UsuariosRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidReceiptDate implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private int $userId, private string $country, private ?string $receiptType)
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
        if (is_null($this->receiptType)) {
            return false;
        }

        if (in_array($this->receiptType, ['COT', 'NCT'])) {
            return true;
        }

        return UsuariosRepository::validateLoadLimitDate($this->userId, $this->country, $value);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return "No puede agregar ni modificar un comprobante con fecha anterior a la fecha límite de carga. Revisa tu configuración desde Mi cuenta > Datos de mi empresa > Datos impositivos.";
    }
}
