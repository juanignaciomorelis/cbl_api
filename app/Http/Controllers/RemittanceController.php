<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\RemittanceCollection;
use App\Http\Resources\RemittanceResource;
use App\Http\Services\RemittanceService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Gate;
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
     * @throws \Throwable
     */
    public function index(Request $request)
    {
        throw_unless(Gate::forUser(JWTAuth::user())
            ->allows('check-permissions', [2, [35, 36, 37, 122]]), new ContabiliumException('UNAUTHORIZED'));
        return new RemittanceCollection($this->remittanceService->getRemittances($request->query()));
    }

    /**
     * Display the specified resource.
     *
     * @param int $id The ID of the resource
     * @return RemittanceResource The resource representation
     * @throws \Throwable
     */
    public function show($id)
    {
        throw_unless(Gate::forUser(JWTAuth::user())
            ->allows('check-permissions', [2, [35, 36, 37, 122]]), new ContabiliumException('UNAUTHORIZED'));
        return new RemittanceResource($this->remittanceService->getRemittanceById($id));
    }
}
