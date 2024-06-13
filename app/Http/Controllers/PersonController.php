<?php

namespace App\Http\Controllers;

use App\Contracts\Person;
use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\PersonCollection;
use App\Http\Resources\PersonResource;
use App\Providers\Addons\Facades\JWTAuth;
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
    public function index(Request $request): PersonCollection
    {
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
}
