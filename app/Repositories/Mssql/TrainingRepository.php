<?php

namespace App\Repositories\Mssql;

use App\Data\TrainingMocks;
use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TrainingRepository
{
    protected array $data;

    private static array $countryTimezones = [
        'CL' => 'America/Santiago',
        'AR' => 'America/Argentina/Buenos_Aires',
        'UY' => 'America/Montevideo',
        'PY' => 'America/Asuncion',
    ];

    public function __construct()
    {
        $this->data = TrainingMocks::all();
    }

    public function all(): Collection
    {
        $data = $this->convertDatesToTimezone($this->data, JWTAuth::country());
        return collect($data);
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

    /**
     * Convierte fechas de capacitaciones a la zona horaria del país
     *
     * @param array $trainings
     * @param string $country
     * @return array
     */
    private function convertDatesToTimezone(array $trainings, string $country): array
    {
        $timezone = self::$countryTimezones[$country] ?? 'UTC';

        return array_map(function ($training) use ($timezone) {
            $training['FechaInicio'] = Carbon::parse($training['FechaInicio'])->setTimezone($timezone)->format('Y-m-d H:i:s');
            $training['FechaFin'] = Carbon::parse($training['FechaFin'])->setTimezone($timezone)->format('Y-m-d H:i:s');
            return $training;
        }, $trainings);
    }
}
