<?php

namespace App\Http\Controllers;

use App\Http\Requests\PriceListParameterRequest;
use App\Http\Resources\Collection\PriceListCollection;
use App\Http\Services\PriceListService;
use App\Exceptions\ContabiliumException;
use Illuminate\Http\Request;

class PriceListController extends Controller
{
    private PriceListService $priceListService;

    public function __construct(PriceListService $priceListService)
    {
        $this->priceListService = $priceListService;
    }

    public function index(PriceListParameterRequest $request)
    {
        $priceList = $this->priceListService->getPriceList($request->query());
        return new PriceListCollection($priceList);
    }

}