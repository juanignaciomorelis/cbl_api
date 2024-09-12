<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\PaymentCollection;
use App\Http\Resources\PaymentResource;
use App\Http\Services\PaymentService;
use App\Models\Payment;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{

    /**
     * @throws \Throwable
     */
    public function __construct(private PaymentService $service)
    {
        throw_unless(Gate::forUser(JWTAuth::user())
            ->allows('check-permissions', [2, [33, 34, 50, 51]]), new ContabiliumException('UNAUTHORIZED'));
    }

    /**
     * Display a listing of the resource.
     *
     * @return PaymentCollection
     */
    public function index()
    {
        $payments = $this->service->getAll(request()->all());
        return new PaymentCollection($payments);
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
     * @param int $paymentId
     * @return PaymentResource
     */
    public function show(int $paymentId)
    {
        return new PaymentResource($this->service->getById($paymentId));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Payment  $payment
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Payment $payment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Payment  $payment
     * @return \Illuminate\Http\Response
     */
    public function destroy(Payment $payment)
    {
        //
    }
}
