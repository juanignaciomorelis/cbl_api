<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\IntegrationCollection;
use App\Http\Services\IntegrationService;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;

class IntegrationsController extends Controller
{

    public function __construct()
    {

    }

    public function integrationAccounts(Request $request)
    {
        $integrationsService = new IntegrationService(JWTAuth::id(), JWTAuth::country());
        $integrations = $integrationsService->getIntegrations($request->query());
        return new IntegrationCollection($integrations);
    }

}