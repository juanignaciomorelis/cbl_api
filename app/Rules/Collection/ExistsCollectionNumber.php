<?php

namespace App\Rules\Collection;

use App\Repositories\Mssql\CollectionRepository;
use Illuminate\Contracts\Validation\Rule;

class ExistsCollectionNumber implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly ?string $type, private readonly ?int $salePointId)
    {

    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (empty($this->type) || empty($this->salePointId)) {
            return true;
        }

        return !resolve(CollectionRepository::class)->checkCollectionExistence(
            $this->type,
            $this->salePointId,
            intval($value),
        );
    }

    /**
     * Get the validation error message.
     *
     * @return void
     */
    public function message()
    {
    }
}
