<?php

namespace App\Rules\Receipt;

use App\Enums\DocumentTypeEnum;
use App\Repositories\Mssql\PersonaRepository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ValidCUITRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly ?int $personId, private readonly ?string $documentType)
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
        if (!empty($this->personId) || $this->documentType && DocumentTypeEnum::CUIT->notEquals($this->documentType)) {
            return true;
        }

        $personExists = resolve(PersonaRepository::class)->findPersonaByDocument($value);

        $cuitBaseExists = $this->getCuitBaseExists($value);

        if (!empty($personExists) && !$cuitBaseExists) {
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
        return '';
    }

    /**
     * @param mixed $value
     * @return bool
     */
    public function getCuitBaseExists(mixed $value): bool
    {
        return DB::table('PaisesCuitBase')
            ->where('Cuit', $this->cleanString($value))
            ->exists();
    }

    private function cleanString($value): string
    {
        return str_replace(["\r\n", "\n", "\r"], '', $value);
    }
}
