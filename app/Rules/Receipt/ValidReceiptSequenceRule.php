<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\ReceiptRepository;
use App\Utilities\DateParser;
use Illuminate\Contracts\Validation\Rule;

class ValidReceiptSequenceRule implements Rule
{
    private bool $emitted = false;

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private ?string $type, private ?int $salePointId, private bool $issue)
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
        if (empty($this->type) && empty($this->salePointId)) {
            return true;
        }

        if (!$this->issue) {
            return true;
        }
        $dateValue = DateParser::parse($value);
        $repository = (new ReceiptRepository())->getLastIssuedReceiptByTypeAndSalePoint($this->type, $this->salePointId);
        $lastEmittedDate = DateParser::parse($repository->FechaProceso);
        return request()->isMethod('PUT') && DateParser::gte($dateValue, $lastEmittedDate);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'No se puede emitir un comprobante con fecha anterior al último comprobante emitido.';
    }
}
