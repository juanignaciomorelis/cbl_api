<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\SalePointsAdditionalUsersRepository;
use Illuminate\Contracts\Validation\Rule;

class HasEnabledSalePoint implements Rule
{
    private int $userId;
    private string $country;

    public function __construct(int $userId, string $country) {
        $this->userId = $userId;
        $this->country = $country;
    }

    /**
     * Validate if the given value corresponds to a sale point associated with the user.
     *
     * @param string $attribute The attribute under validation.
     * @param mixed $value The value of the attribute being validated.
     * @return bool                Returns true if the sale point exists for the user, false otherwise.
     */
    public function passes($attribute, $value): bool
    {
        $repository = new SalePointsAdditionalUsersRepository($this->country);
        $salePoints = $repository->getSalePointsByUser($this->userId, intval($value));

        return $salePoints->count() > 0;
    }

    public function message()
    {
    }
}
