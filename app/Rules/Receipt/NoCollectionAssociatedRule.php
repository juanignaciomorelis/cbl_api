<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CollectionRepository;
use Illuminate\Contracts\Validation\Rule;

class NoCollectionAssociatedRule implements Rule
{
    public function __construct(private readonly CollectionRepository $collectionRepository)
    {

    }

    /**
     * Determines if the given attribute and value passes the validation rule.
     * The rule checks whether there is no collection associated with the given receipt ID.
     *
     * @param string $attribute The name of the attribute being validated.
     * @param mixed $value The value of the attribute being validated.
     * @return bool True if the validation passes, false otherwise.
     */
    public function passes($attribute, $value): bool
    {
        $collections = $this->collectionRepository->getCollectionsByReceiptId($value);
        return $collections->count() <= 1;
    }

    /**
     * Retrieves a message indicating that deletion is not possible due to
     * an associated collection linked to more than one receipt.
     *
     * @return string The error message.
     */
    public function message(): string
    {
        return 'No se puede eliminar por tener una cobranza asociada con mas de un comprobante.';
    }
}
