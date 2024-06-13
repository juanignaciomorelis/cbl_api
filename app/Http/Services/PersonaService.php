<?php

namespace App\Http\Services;

use App\Contracts\Person;
use Illuminate\Http\Request;
use App\Repositories\Mssql\PersonaRepository;

class PersonaService implements Person
{
    public function __construct(
        private readonly PersonaRepository $personRepo,
        private                            $userId = null
    )
    {
    }


    public function createBilytTreggo()
    {
        return $this->personRepo->create([
            'RazonSocial' => 'URBAN TECHNOLOGIES S.A',
            'CondicionIva' => 'RI',
            'Personeria' => 'J',
            'TipoDocumento' => 'CUIT',
            'NroDocumento' => '30715304887',
            'Telefono' => '',
            'Email' => '',
            'Observaciones' => '',
            'Tipo' => 'C',
            'Domicilio' => 'CHARLONE 42',
            'PisoDepto' => '',
            'CodigoPostal' => '1427',
            'EmailsEnvioFc' => '',
            'IDUsuario' => (int)$this->userId,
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
    public function get($queryParams)
    {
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
    public function show($id)
    {
        return $this->personRepo->getById($id)->first();
    }
}
