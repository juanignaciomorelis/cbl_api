<?php

namespace App\Repositories\Mssql;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class PersonaRepository
{
    private $user_id;
    private $country;

    public function __construct($country = null, $user_id = null)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    /**
     * Creates a new persona entry.
     *
     * @param array $persona The persona data to be created.
     * @return Builder|Model The query builder or model instance.
     */
    public function create(array $persona)
    {
        return Persona::on($this->country)->create($persona);
    }

    /**
     * Retrieves a person by their CUIT.
     *
     * @param string $cuit The CUIT of the person to retrieve.
     * @return Builder|Model The retrieved person or null if not found.
     */
    public function getByCuit(string $cuit)
    {
        return Persona::on($this->country)->where('CUIT', $cuit)->first();
    }

    /**
     * Retrieves providers based on given query parameters.
     *
     * @param array $queryParams The query parameters to filter the providers.
     * @return Builder The query builder instance.
     */
    public function getProviders(array $queryParams)
    {
        $query = $this->getAll($queryParams);
        $query->provider();
        return $query;
    }

    /**
     * Get all clients based on the given query parameters.
     *
     * @param array $queryParams The query parameters.
     * @return Builder The query builder instance.
     */
    public function getClients(array $queryParams)
    {
        $query = $this->getAll($queryParams);
        $query->client();
        return $query;
    }

    /**
     * Get all personas based on the given query parameters.
     *
     * @param array $queryParams The query parameters.
     * @return Builder The query builder instance.
     */
    public function getAll(array $queryParams)
    {
        $query = Persona::on($this->country);
        $query->when(!empty($queryParams['id']), fn($query) => $query->where('IDPersona', $queryParams['id']))
            ->when(!empty($queryParams['search']), fn($query) => $query->search($queryParams['search']));

        $query->orderBy(
            $queryParams['order_by'] ?? 'FechaAlta',
            $queryParams['order_dir'] ?? 'DESC'
        );

        $query->configQuery($queryParams);
        return $query;
    }

    /**
     * Get a persona by ID.
     *
     * @param int $id The ID of the persona.
     * @return Model|int|null The persona model instance, or null if not found.
     */
    public function getById($id)
    {
        return Persona::on($this->country)->user()->person($id);
    }

    /**
     * Get a persona by code.
     *
     * @param string $code The code of the persona.
     * @return Model|Collection|null The persona model instance or null if not found.
     */
    public function getByCode(string $code)
    {
        return Persona::on($this->country)->where('Codigo', $code)->first();
    }
}