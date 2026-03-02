<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ExistsBatch implements Rule
{
    private array $missingIds = [];

    public function __construct(
        private readonly string $table,
        private readonly string $column,
        private readonly array $whereConditions,
        private readonly string $itemKey
    ) {}

    public function passes($attribute, $value): bool
    {
        if (!is_array($value)) {
            return true;
        }

        $ids = collect($value)
            ->pluck($this->itemKey)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (empty($ids)) {
            return true;
        }

        $query = DB::table($this->table)->whereIn($this->column, $ids);

        foreach ($this->whereConditions as $column => $condition) {
            if ($condition === null) {
                $query->whereNotNull($column);
            } else {
                $query->where($column, $condition);
            }
        }

        $existingIds = $query->pluck($this->column)->toArray();
        $this->missingIds = array_diff($ids, $existingIds);

        return empty($this->missingIds);
    }

    public function message(): string
    {
        return "Los siguientes {$this->itemKey} no existen o no están disponibles: " . implode(', ', $this->missingIds);
    }

    public function __toString(): string
    {
        return 'exists_batch';
    }
}
