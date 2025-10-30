<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\InventoriesAdditionalUsersRepository;
use Illuminate\Contracts\Validation\Rule;

class HasEnabledInventory implements Rule
{

    private int $userId;
    private string $country;

    public function __construct(int $userId, string $country) {
        $this->userId = $userId;
        $this->country = $country;
    }

    public function passes($attribute, $value): bool
    {
        $repository = new InventoriesAdditionalUsersRepository($this->country);
        $inventories = $repository->getInventoriesByUser($this->userId, intval($value));

        return $inventories->count() > 0;

    }

    public function message()
    {
    }
}
