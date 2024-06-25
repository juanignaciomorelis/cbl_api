<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\ShoppingCollection;
use App\Http\Resources\ShoppingResource;
use App\Http\Services\ShoppingService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShoppingController extends Controller
{
    /**
     * Constructor for the class.
     *
     * @param ShoppingService $service The shopping service.
     * @throws ContabiliumException|\Throwable Throws an exception if the user is not authorized.
     */
    public function __construct(private ShoppingService $service){
        throw_unless(Gate::forUser(JWTAuth::user())
            ->allows('check-permissions', [2, [12, 33, 34, 94, 154]]), new ContabiliumException('UNAUTHORIZED'));
    }

    /**
     * Get the index page for shopping.
     *
     * @param Request $request The request object.
     * @return ShoppingCollection The collection of shopping.
     */
    public function index(Request $request)
    {
        return new ShoppingCollection($this->service->getAll($request->query()));
    }

    /**
     * Displays a shopping resource by its ID.
     *
     * @param int $id The ID of the shopping resource.
     * @return ShoppingResource Returns the shopping resource.
     */
    public function show(int $id)
    {
        return new ShoppingResource($this->service->getById($id));
    }
}
