<?php

namespace App\Http\Controllers;

use App\Contracts\Person;
use App\Exceptions\ContabiliumException;
use App\Http\Requests\PersonCreateRequest;
use App\Http\Resources\Collection\PersonCollection;
use App\Http\Resources\PersonResource;
use App\Http\Services\PersonaService;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\PersonaRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PersonController extends Controller
{
    public function __construct(private readonly Person $person)
    {
    }

    /**
     * Retrieve a collection of person records.
     *
     * @param Request $request
     * @return PersonCollection
     */
    public function index(Request $request){
        $response = $this->person->get($request->query->all());
        return new PersonCollection($response);
    }

    /**
     * Show the specified person.
     *
     * @param int $id
     * @return PersonResource
     * @throws ContabiliumException
     */
    public function show(int $id): PersonResource
    {
        try {
            $response = $this->person->show($id);
            return new PersonResource($response);
        } catch (\Throwable $th) {
            throw new ContabiliumException('PARAMETER_VALUE_NOT_ALLOWED');
        }
    }

    /**
     * Store a newly created person.
     *
     * @param PersonCreateRequest $request
     * @return JsonResponse
     */
    public function store(PersonCreateRequest $request): JsonResponse
    {
        $country = JWTAuth::country();
        $userId = JWTAuth::id();
        $email = JWTAuth::emailJwt() ?? $request->input('email');

        $personService = new PersonaService(
            country_db: $country,
            user_id: $userId,
            personRepo: new PersonaRepository($country, $userId)
        );

        $personData = [
            'type' => $request->input('type'),
            'socialReason' => $request->input('socialReason'),
            'fantasyName' => $request->input('fantasyName'),
            'ivaCondition' => $request->input('ivaCondition'),
            'documentType' => $request->input('documentType'),
            'documentNumber' => $request->input('documentNumber'),
            'personality' => $request->input('personality'),
            'phone' => $request->input('phone'),
            'observations' => $request->input('observations'),
            'code' => $request->input('code'),
            'countryId' => $request->input('countryId'),
            'provinceId' => $request->input('provinceId'),
            'cityId' => $request->input('cityId'),
            'address' => $request->input('address'),
            'floor' => $request->input('floor'),
            'postalCode' => $request->input('postalCode'),
            'priceListId' => $request->input('priceListId'),
            'tags' => $request->input('tags'),
        ];

        $person = $personService->updateOrCreate(
            userId: $userId,
            email: $email,
            data: $personData
        );

        $response = [
            'personId' => $person->IDPersona,
            'socialReason' => $person->RazonSocial,
            'fantasyName' => $person->NombreFantansia,
            "identificacionNumber" => $person->NroDocumento,
        ];

        return response()->json($response, 201);
    }
}
