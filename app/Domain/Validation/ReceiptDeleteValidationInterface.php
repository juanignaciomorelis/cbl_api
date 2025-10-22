<?php

namespace App\Domain\Validation;

use App\Exceptions\ContabiliumException;
use App\Models\CollectionModel;
use App\Models\Receipt;
use App\Repositories\Mssql\CollectionPaymentMethodRepository;
use App\Repositories\Mssql\CollectionRepository;
use Illuminate\Foundation\Http\FormRequest;

interface ReceiptDeleteValidationInterface
{
    /**
     * Determine if the user is authorized to delete the receipt.
     *
     * @param FormRequest $request
     * @return bool True if the user is authorized, otherwise false.
     */
    public function authorize(FormRequest $request): bool;

    /**
     * Get the validation rules for receipt deletion.
     *
     * @return array
     */
    public function getRules(FormRequest $request): array;

    /**
     * Get the error messages for deletion validation.
     *
     * @return array
     */
    public function getMessages(): array;

    /**
     * Prepare the data for validation in the Laravel application.
     *
     * @param FormRequest $request
     * @return void
     * @throws ContabiliumException
     * @throws \Throwable
    */
    public function prepareForValidation(FormRequest $request): void;

    /**
     * Retrieve the receipt details.
     *
     * @return Receipt
     */
    public function getReceipt(): Receipt;

    /**
     * Retrieve the collection model instance.
     *
     * @return CollectionModel|null
     */
    public function getCollection(): ?CollectionModel;
}
