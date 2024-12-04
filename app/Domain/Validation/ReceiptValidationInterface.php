<?php

namespace App\Domain\Validation;

use App\Enums\ReceiptTypeEnum;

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
}