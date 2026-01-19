<?php

namespace App\Repositories\Mssql;

use App\Data\TrainingMocks;
use Illuminate\Support\Collection;

class TrainingRepository
{
    protected array $data;

    public function __construct()
    {
        $this->data = TrainingMocks::all();
    }

    public function all(): Collection
    {
        return collect($this->data);
    }

    /**
     * Public getter that returns all trainings or performs a search when a query is provided.
     * This centralizes the access point and simulates how a DB-backed model method would behave.
     *
     * @param string|null $query
     * @return Collection
     */
    public function get(?string $query = null): Collection
    {
        if ($query === null || $query === '') {
            return $this->all();
        }

        return $this->search($query);
    }

    public function findById(int $id): ?array
    {
        foreach ($this->data as $item) {
            if (($item['IDCapacitacion'] ?? null) === $id) {
                return $item;
            }
        }
        return null;
    }

    public function next(): ?array
    {
        return TrainingMocks::next();
    }

    /**
     * Search trainings by title (case-insensitive).
     * Accepts null/empty to return all.
     * Tries several common keys for title to be resilient to incoming data.
     *
     * @param string|null $query
     * @return Collection
     */
    public function search(?string $query): Collection
    {
        if (empty($query)) {
            return $this->all();
        }

        $query = (string) $query;

        return $this->all()
            ->filter(function ($item) use ($query) {
                $titleKeys = ['title', 'Title', 'titulo', 'Titulo', 'Nombre', 'nombre'];

                foreach ($titleKeys as $key) {
                    if (isset($item[$key]) && is_string($item[$key])) {
                        if (mb_stripos($item[$key], $query) !== false) {
                            return true;
                        }
                    }
                }

                return false;
            })
            ->values();
    }
}
