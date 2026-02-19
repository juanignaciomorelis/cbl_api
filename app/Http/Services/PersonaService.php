<?php

namespace App\Http\Services;

use App\Contracts\Person;
use App\Enums\DocumentTypeEnum;
use App\Models\City;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\TagPersonRepository;
use App\Repositories\Mssql\UserRepository;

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

    public function updateOrCreate(int $userId, string $email, array $data, ?int $personId = null)
    {
        $cityId = $data['cityId'] ?? null;
        if (empty($cityId)) {
            $cityId = City::where('IDProvincia', $data['provinceId'])
                ->where("Nombre", "sin identificar")
                ->value('IDCiudad');
        }
        $isRetentionAgent = resolve(UserRepository::class)->isRetentionAgent($userId);
        $personData = [
            "FechaAlta" => now(),
            "IDUsuario" => $userId,
            "IDUsuarioAdicional" => $data['additionalUserId'] ?? null,
            "Tipo" => strtoupper($data['type']),
            "RazonSocial" => !empty($data['socialReason']) ? strtoupper($data['socialReason']) : "",
            "NombreFantansia" => !empty($data['fantasyName']) ? strtoupper($data['fantasyName']) : "",
            "CondicionIva" => $data['ivaCondition'],
            "TipoDocumento" => $this->getDocumentType($data['ivaCondition'], $data['documentType']),
            "NroDocumento" => $this->country_db === 'cl'
                ? strtoupper(preg_replace('/[^0-9k]/i', '', $data['documentNumber']))
                : preg_replace('/[^0-9]/', '', $data['documentNumber']),
            "Personeria" => $data['personality'] ?? '',
            "Email" => strtolower($email),
            "Telefono" => $this->trimPhone($data['phone']),
            "Observaciones" => $data['observations'] ?? null,
            "EmailsEnvioFc" => strtolower($email),
            "TipoComprobanteDefecto" => "",
            "AlicuotaIvaDefecto" => "",
            "Codigo" => $data['code'] ?? null,
            "IDPais" => $data['countryId'] ?? 10,
            "IDProvincia" => $data['provinceId'] ?? 2,
            "IDCiudad" => $cityId,
            "Domicilio" => $this->trimAndUppercaseAddress($data['address'] ?? null),
            "PisoDepto" => $this->trimFloor($data['floor'] ?? null),
            "CodigoPostal" => $this->trimPostalCode($data['postalCode'] ?? null),
            "IDListaPrecio" => $data['priceListId'] ?? null && $data['type'] === "C" ? $data['priceListId'] : null,
            "ExentoRetIIBB" => $data['exemptRetIIBB'] ?? null,
            "ExentoPerIIBB" => $data['exemptPerIIBB'] ?? null,
            "ExentoRetIIBBArba" => $data['exemptRetIIBBArba'] ?? null,
            "ExentoPerIIBBArba" => $data['exemptPerIIBBArba'] ?? null,
            "LimiteDescubierto" => $this->setOverdraftLimit($data['discoveredLimit'] ?? null),
        ];

        if ($isRetentionAgent) {
            $personData['SituacionGanancias'] = $data['earningsSituation'] ?? null;
            $personData['RegimenGananciasDef'] = $data['defEarningsRegime'] ?? null;
        }

        $person = !empty($personId)
            ? $this->persona_repository->update($personId, $personData)
            : $this->persona_repository->create($personData);
        resolve(TagPersonRepository::class)->updatePersonTags($person?->IDPersona, $data['tags'] ?? null);

        return $person;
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

        if($queryParams['paginate'] ?? null &&  filter_var($queryParams['paginate'], FILTER_VALIDATE_BOOLEAN))
            return $query->paginate($queryParams['limit']??15);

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

    private function getVatCondition(?string $vatCondition, ?string $documentType): string
    {
        if (empty($documentType)) {
            return 'CF';
        }

        return $vatCondition ?? DocumentTypeEnum::CUIT->equals($documentType) ? 'RI' : 'CF';
    }

    private function getDocumentType(string $vatCondition, string $documentType): string
    {
        return in_array(strtoupper($vatCondition), ["RI", "EX", "MO", "NA"]) ? 'CUIT' : $documentType;
    }

    private function trimData(?string $value, int $maxLength): string
    {
        if ($value) {
            return strlen($value) > $maxLength ? substr($value, 0, $maxLength) : $value;
        }
        return '';
    }

    private function trimAndUppercaseAddress(?string $address): string
    {
        if ($address) {
            $data = $this->trimData($address, 100);
            return strtoupper($data);
        }
        return '';
    }

    private function trimFloor(?string $floor): string
    {
        return $this->trimData($floor, 10);
    }

    private function trimPostalCode(?string $postalCode): string
    {
        return $this->trimData($postalCode, 10);
    }

    private function trimPhone(?string $phone): string
    {
        return $this->trimData($phone, 50);
    }

    private function setOverdraftLimit(?string $discoveredLimit): ?float
    {
        return $discoveredLimit ? (float) str_replace(".", ",", $discoveredLimit) : null;
    }
}
