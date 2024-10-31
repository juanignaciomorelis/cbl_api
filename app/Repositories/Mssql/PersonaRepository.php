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
     * @return Persona The query builder or model instance.
     */
    public function create(array $persona): Persona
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
    public function getProviders(array $queryParams){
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
    public function getClients(array $queryParams){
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
    public function getAll(array $queryParams){
        $query = Persona::user();
        $query->configQuery($queryParams);
        if($queryParams['id'] ?? null) $query->where('IDPersona', $queryParams['id']);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);
        return $query;
    }

    /**
     * Get a persona by ID.
     *
     * @param int $id The ID of the persona.
     * @return Model|int|null The persona model instance, or null if not found.
     */
    public function getById($id){
        return Persona::user()->person($id);
    }

    /**
     * Get a persona by code.
     *
     * @param string $code The code of the persona.
     * @return Model|Collection|null The persona model instance or null if not found.
     */
    public function getByCode(string $code, ?string $type = null): Model|Collection|null
    {
        return Persona::where('Codigo', $code)
            ->when($type, function ($query, $type) {
                return $query->where('Tipo', $type);
            })
            ->first();
    }

    /**
     * Retrieves the ID of the additional user based on the given person ID.
     *
     * @param int $personId The ID of the person.
     * @return int|null The ID of the additional user, or null if not found.
     */
    public function getAdditionalUserId(int $personId): ?int
    {
        return Persona::user()->where('IDPersona', $personId)->value('IDUsuarioAdicional');
    }

    /**
     * Updates a person by their ID.
     *
     * @param int $id The ID of the person to update.
     * @param array $data The data to update.
     * @return Model|int|null The updated person if found, null otherwise.
     */
    public function update(int $id, array $data): Model|int|null
    {
        $person = $this->getById($id);
        if (!$person) {
            return null;
        }
        $person->update($data);

        return $person;
    }

    /**
     * Finds a Persona by their document number, with an optional VAT condition check.
     *
     * @param string $documentNumber The document number of the person.
     * @param bool $checkVatCondition Whether to check the VAT condition.
     * @return Persona|null The Persona object if found, or null if not.
     */
    public function findPersonaByDocument(string $documentNumber, bool $checkVatCondition = false): ?Persona
    {
        $query = Persona::where('NroDocumento', $documentNumber)
            ->where('NroDocumento', '!=', '');

        if ($checkVatCondition) {
            $query->where('CondicionIva', 'CF');
        }

        return $query->first();
    }
}