<?php

namespace App\Rules\Receipt;

use App\Models\UsuariosAdicionales;
use Illuminate\Contracts\Validation\Rule;

class ValidAdditionalUserRule implements Rule
{

    public function __construct(private readonly int $userId)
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
        if (empty($value)) {
            return true;
        }

        return UsuariosAdicionales::where('IDUsuario', $this->userId)
            ->where('IDUsuarioAdicional', $value)
            ->where('Activo', 1)
            ->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return void
     */
    public function message(): void
    {
    }
}
