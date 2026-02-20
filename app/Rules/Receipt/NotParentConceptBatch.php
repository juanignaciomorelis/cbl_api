<?php

namespace App\Rules\Receipt;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\DB;

class NotParentConceptBatch implements Rule
{
    private array $invalidIds = [];

    public function __construct(
        private readonly string $itemKey = 'conceptId'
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

        // Buscar conceptos que son padres (tienen hijos)
        $parentIds = DB::table('Conceptos')
            ->whereIn('IDConceptoPadre', $ids)
            ->pluck('IDConceptoPadre')
            ->unique()
            ->toArray();

        $this->invalidIds = array_intersect($ids, $parentIds);

        return empty($this->invalidIds);
    }

    public function message(): string
    {
        return "Los siguientes conceptos son categorías padre y no pueden ser seleccionados: " . implode(', ', $this->invalidIds);
    }

    public function __toString(): string
    {
        return 'not_parent_concept_batch';
    }
}
