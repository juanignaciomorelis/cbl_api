<?php

namespace App\Rules\Receipt;

use App\Enums\DocumentTypeEnum;
use App\Repositories\Mssql\PersonaRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidateDocument implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(
        private readonly ?int $personId,
        private readonly ?string $documentType,
        private readonly ?string $vatCondition,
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
        if (!empty($this->personId) ||
            ($this->documentType && DocumentTypeEnum::DNI->notEquals($this->documentType) && $this->vatCondition && $this->vatCondition !== 'CF')) {
            return true;
        }

        return empty(resolve(PersonaRepository::class)->findPersonaByDocument($value, true));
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
