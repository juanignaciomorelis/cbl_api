<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Http\Requests\AutomaticInvoiceRequest;
use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\CreateOrUpdateReceiptResource;
use App\Http\Services\UserService;
use App\Http\Services\IntegrationService;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Throwable;

class AutomaticInvoiceConfigController extends Controller
{
    private const PERMISSIONS = [2, [35, 36, 37]];

    /**
     * @throws Throwable
     */
    public function __construct(
        private readonly UserService   $userService
    )
    {
        if (JWTAuth::check()) {
            $this->authorizeUser(JWTAuth::user());
        }
    }

    public function getConfig()
    {
        $integrationService = new IntegrationService(JWTAuth::id(), JWTAuth::country());
        $integrations = $integrationService->getIntegrationsConfig();
        
        $config = null;
        
        if($integrations->isEmpty()) {
            $statusCode = 400;
        } else {
            $integrationBody = [];
            $config = $this->userService->getAutomaticInvoiceConfig(JWTAuth::country(), JWTAuth::id());
            foreach($integrations as $integration) {
                $integrationBody[] = [
                    'IDIntegracion' => $integration->IDIntegracion,
                    'Nombre' => $integration->Nombre,
                    'Tipo' => $integration->Tipo,
                    'FAIntegracionActivo' => $integration->FAActivo ?? 1,
                ];
            }
            $config['FAIntegraciones'] = $integrationBody;

            $statusCode = 200;
        }

        return response()->json($config, $statusCode);
    }

    /**
     * Validates if user is authenticated and has an allowed plan
     *
     * @throws ContabiliumException
     */
    private function authorizeUser(): void
    {
        if (JWTAuth::guest()) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        $allowedPlans = [5, 7, 99, 104, 105];

        if (!in_array(JWTAuth::plan(), $allowedPlans)) {
            throw new ContabiliumException('UNAUTHORIZED');
        }
    }

}
