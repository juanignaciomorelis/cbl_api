<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\RemittanceCollection;
use App\Http\Resources\RemittanceResource;
use App\Http\Services\RemittanceService;
use Illuminate\Http\Request;

class RemittanceController extends Controller
{
    public function __construct(private readonly RemittanceService $remittanceService)
    {
    }

    /**
     * Retrieves the remittances based on the requested query parameters.
     *
     * @param Request $request The HTTP request containing the query parameters.
     *
     * @return RemittanceCollection The collection of remittances.
     */
    public function index(Request $request)
    {
        return new RemittanceCollection($this->remittanceService->getRemittances($request->query()));
    }

    /**
     * Display the specified resource.
     *
     * @param int $id The ID of the resource
     * @return RemittanceResource The resource representation
     */
    public function show($id)
    {
        return new RemittanceResource($this->remittanceService->getRemittanceById($id));
    }
}
