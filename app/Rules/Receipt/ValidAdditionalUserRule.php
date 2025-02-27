<?php

namespace App\Rules\Receipt;

use App\Models\UsuariosAdicionales;
use App\Repositories\Mssql\UserRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidAdditionalUserRule implements Rule
{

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

        $user = resolve(UserRepository::class)->getById($value);
        if (empty($user)) {
            return true;
        }

        return UsuariosAdicionales::where('Email', $user->Email)->exists();

    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'El vendedor no es válido.';
    }
}
