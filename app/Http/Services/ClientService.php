<?php
namespace App\Http\Services;

use App\Contracts\Person;
use App\Repositories\Mssql\PersonaRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ClientService extends Service implements Person
{

    public function __construct(
        public PersonaRepository $personRepo
    ){}

    /**
     * Retrieves clients based on given query parameters.
     *
     * @param array $queryParams The query parameters
     *
     * @return Collection|LengthAwarePaginator The collection of clients or pagination result
     */
    public function get($queryParams)
    {
        $query = $this->personRepo->getClients($queryParams);

        if (! empty($queryParams['paginate']) &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN)) {
            return $query->paginate($this->limit);
        }

        return $query->limit((int)$this->limit)->get();
    }

    /**
     * Retrieves a person by their ID.
     *
     * @param int $id The ID of the person
     *
     * @return Model|int The person or null if not found
     */
    public function show($id)
    {
        return $this->personRepo->getById($id)->client()->first();
    }
}