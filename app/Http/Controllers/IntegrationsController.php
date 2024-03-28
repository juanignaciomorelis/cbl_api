<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiptParameterRequest;

use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Services\IntegrationService;
use App\Http\Services\ReceiptService;
use App\Exceptions\ContabiliumException;
use Illuminate\Http\Request;

class IntegrationsController extends Controller
{

    public function __construct(public IntegrationService $integrationsService)
    {

    }

    public function index(Request $request)
    {
        $integrations = $this->integrationsService->getIntegrations($request->query());
        return $integrations;
    }

}