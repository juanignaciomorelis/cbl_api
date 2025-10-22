<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CollectionPaymentMethodRepository;
use Illuminate\Contracts\Validation\Rule;

class NoCollectionPaymentMethodWithCreditNoteRule implements Rule
{
    public function __construct(private readonly CollectionPaymentMethodRepository $collectionPaymentMethodRepository)
    {

    }

    public function passes($attribute, $value): bool
    {
        $collectionPaymentMethod = $this->collectionPaymentMethodRepository->getPaymentMethodWithCreditNote($value);
        return $collectionPaymentMethod->count() <= 1;
    }

    public function message()
    {
        return 'No se puede eliminar por tener cobranzas asociadas.';
    }
}
