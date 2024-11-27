<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\PersonaRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidateCode implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(
        private readonly ?int $personId,
        private readonly ?string $type,
    )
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
        if (!empty($this->personId)) {
            return true;
        }

        return $this->type && empty(resolve(PersonaRepository::class)->getByCode($value, $this->type));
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
