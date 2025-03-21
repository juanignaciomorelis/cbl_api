<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\SaleOrderCollection;
use App\Http\Resources\SaleOrderResource;
use App\Http\Services\SaleOrderService;
use App\Models\SaleOrder;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SaleOrderController extends Controller
{

    public function __construct(private SaleOrderService $service){
        throw_unless(Gate::forUser(JWTAuth::user())
            ->allows('check-permissions', [2, [132, 133]]), new ContabiliumException('UNAUTHORIZED'));
    }

    /**
     * Display a listing of the resource.
     *
     * @return SaleOrderCollection
     */
    public function index(Request $request)
    {
        return new SaleOrderCollection($this->service->getAll($request->query()));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return SaleOrderResource
     */
    public function show(int $id)
    {
        return new SaleOrderResource($this->service->getById($id));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\SaleOrder  $saleOrder
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, SaleOrder $saleOrder)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\SaleOrder  $saleOrder
     * @return \Illuminate\Http\Response
     */
    public function destroy(SaleOrder $saleOrder)
    {
        //
    }

    public function getByCustomerId(int $customerId)
    {
        return response()->json($this->service->getByCustomerId($customerId));
    }
}
