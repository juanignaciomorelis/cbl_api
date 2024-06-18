<?php

namespace App\Http\Services;

use App\Contracts\Person;
use Illuminate\Http\Request;
use App\Repositories\Mssql\PersonaRepository;

class PersonaService implements Person
{
    private $user_id;
    private PersonaRepository $persona_repository;

    public function __construct(
        public $country_db = null,
               $user_id = null,
        public PersonaRepository $personRepo

        ){
        $this->country_db = $country_db;
        $this->user_id = $user_id;
        $this->persona_repository = new PersonaRepository($country_db, $user_id);
    }

    public function create(Request $request)
    {
    }


    public function createBilytTreggo()
    {
         return $this->persona_repository->create([
             'RazonSocial' => 'URBAN TECHNOLOGIES S.A',
             'CondicionIva' => 'RI',
             'Personeria' => 'J',
             'TipoDocumento' => 'CUIT',
             'NroDocumento' => '30715304887',
             'Telefono' => '',
             'Email' => '',
             'IDProvincia' => '',
             'Observaciones' => '',
             'Tipo' => 'C',
             'Email' => '',
             'Domicilio' => 'CHARLONE 42',
             'PisoDepto' => '',
             'CodigoPostal' => '1427',
             'EmailsEnvioFc' => '',
             'IDUsuario' => (int) $this->user_id,
             'AlicuotaIvaDefecto' => '',
             'TipoComprobanteDefecto' => '',
             'ExentoRetIIBB' => 0,
             'ExentoPerIIBB' => 0,
             'IDPais' => 10,
             'ExentoRetIIBBArba' => 0,
             'ExentoPerIIBBArba' => 0,
             'IDCiudad' => 5003,
             'IDProvincia' => 2,
             'FechaAlta' => date('Y-m-d H:i:s')
         ]);


    }

    /**
     * Retrieves data from the person repository based on the given query parameters.
     *
     * @param array $queryParams The query parameters.
     * @return \Illuminate\Pagination\LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection The retrieved data.
     */
    public function get($queryParams){
        $query = $this->personRepo->getAll($queryParams);

        if ($queryParams['paginate'] ?? null && filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit'] ?? 15);

            return $query->get();
    }

    /**
     * Retrieves a person by their ID.
     *
     * @param int $id The ID of the person to retrieve.
     * @return \Illuminate\Database\Eloquent\Model|int The retrieved person if found, null otherwise.
     */
    public function show($id){
        return $this->personRepo->getById($id)->first();
    }
}
