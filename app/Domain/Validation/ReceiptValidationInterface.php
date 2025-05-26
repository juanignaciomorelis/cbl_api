<?php

namespace App\Domain\Validation;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Enums\ReceiptTypeEnum;
use Illuminate\Foundation\Http\FormRequest;

interface ReceiptValidationInterface
{
    /**
     * Get the validation rules for this application.
     *
     * @param array $data
     * @return array
     */
    public function getRules(array $data = []): array;

    /**
     * Get the error messages for this application.
     *
     * @return array
     */
    public function getMessages(): array;

    /**
     * Retrieve the attributes for the Laravel application.
     *
     * @return array The attributes for the Laravel application.
     */
    public function getAttributes(): array;

    /**
     * Validate the user receipt type.
     *
     * @param ReceiptTypeEnum $type
     * @return bool
     */
    public function validateUserReceiptType(ReceiptTypeEnum $type): bool;

    /**
     * Prepare the data for validation in the Laravel application.
     *
     * @param FormRequest $request
     * @return void
     */
    public function prepareForValidation(FormRequest $request): void;

    /**
     * Determine if the user is authorized to perform the requested action.
     *
     * @return bool True if the user is authorized, otherwise false.
     */
    public function authorize(FormRequest $request): bool;

    /**
     * Handle operations after validation has successfully passed.
     *
     * @return void Does not return any value.
     * @throws \Throwable
     */
    public function passedValidation(FormRequest $request): void;

    /**
     * Sets the Invoice Data Transfer Object (DTO).
     *
     * @param InvoiceDTOInterface $dto The DTO implementation to be set.
     * @return void
     */
    public function setDto(InvoiceDTOInterface $dto): void;
}
