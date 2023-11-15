<?php

namespace App\Http\Controllers;

use App\Contracts\Person;
use App\Http\Requests\PersonParameterRequest;
use App\Http\Resources\Collection\PersonCollection;

class PersonController extends Controller
{
    public function __construct(protected Person $person){}
    
    public function index(PersonParameterRequest $request){
        $response = $this->person->get($request->query->all());
        return new PersonCollection($response);
    }

    public function show(PersonParameterRequest $request, $id){
        $response = $this->person->show($id);
        return new PersonCollection($response);
    }
}
