<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use Illuminate\Http\Request;
use App\Repositories\Mssql\PersonaRepository;

class PersonaService
{

    private $country_db;
    private $user_id;
    private PersonaRepository $persona_repository;

    public function __construct($country_db, $user_id)
    {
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



}
