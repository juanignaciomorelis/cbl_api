<?php

namespace App\Http\Controllers;

use App\Domain\Services\Stock\Contracts\StockServiceFactoryInterface;
use App\Domain\Services\Stock\SaleStockServiceFactory;
use App\Domain\Services\Stock\StockServiceFactory;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Enums\StockMovementTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Http\Requests\GetNextReceiptNumberRequest;
use App\Http\Requests\ReceiptParameterRequest;
use App\Http\Requests\ReceiptRequest;
use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\ReceiptResource;
use App\Http\Services\PersonaService;
use App\Http\Services\ReceiptService;
use App\Http\Services\SaleOrderService;
use App\Http\Services\SeatService;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\KardexRepository;
use App\Repositories\Mssql\PersonaRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ReceiptController extends Controller
{

    private const PERMISSIONS = [2, [35, 36, 37]];

    /**
     * @throws \Throwable
     */
    public function __construct(
        private readonly ReceiptService   $receiptService,
        private readonly SaleOrderService $saleOrderService,
        private readonly SeatService      $seatService
    )
    {
        if (JWTAuth::check()) {
            $this->authorizeUser(JWTAuth::user());
        }
    }

    /**
     * @throws \Throwable
     */
    public function index(ReceiptParameterRequest $request): ReceiptCollection
    {
        $receipts = $this->receiptService->getReceipts($request->query(), JWTAuth::isAditional(), JWTAuth::aditionalUser());
        return new ReceiptCollection($receipts, ...array_values($this->getUserData()));
    }

    /**
     * Show a receipt by its ID.
     *
     * @param int $id The ID of the receipt.
     * @return ReceiptResource A collection of receipts.
     * @throws \Throwable
     */
    public function show(int $id): ReceiptResource
    {
        $receipt = $this->receiptService->getReceiptsById($id);
        return new ReceiptResource($receipt, ...array_values($this->getUserData()));
    }

    /**
     * Stores a new receipt in the system.
     *
     * @param ReceiptRequest $request The request object containing the receipt data.
     * @throws ContabiliumException if an error occurs while creating the receipt.
     * @throws ValidationErrorProcessingException|\Throwable
     */
    public function store(ReceiptRequest $request)
    {
        $userData = $this->getUserData();
        $factory = $this->createReceiptFactory($request, $userData);

        if (!$request->filled('personId')) {
            $person = $this->updateOrCreatePerson($userData['user'], $request);
            $factory->setPersonId($person->IDPersona);
        }

        $service = StockServiceFactory::handle(SaleStockServiceFactory::class);

        $this->updateSalesOrderReservations($service, $userData['user'], $request->input('saleOrderId'), 'Guardar. EsNuevo:S');

        $receipt = $this->receiptService->createOrUpdateReceipt(
            $factory,
            ...array_values(array_merge($userData, [
                'planEndDate' => JWTAuth::planEndDate(),
                $request->input('budgetId')
            ]))
        );

        $this->createStockModifier($service, $userData['user'], $receipt, 'Venta stock');

        $this->seatService->addOrUpdateSaleEntry($userData['user'], $receipt);

        return response(
        //new ReceiptResource($receipt, ...array_values($userData)),
            $receipt->IDComprobante,
            Response::HTTP_CREATED
        );
    }

    /**
     * Updates an existing receipt in the system.
     *
     * @param int $receiptId The ID of the receipt to update.
     * @param ReceiptRequest $request The request object containing the updated receipt data.
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory|Response The updated receipt wrapped in a resource.
     * @throws ContabiliumException if an error occurs while updating the receipt.
     * @throws ValidationErrorProcessingException|\Throwable
     */
    public function update(int $receiptId, ReceiptRequest $request)
    {
        $userData = $this->getUserData();
        try {
            if ($userData['user']->isCorporatePlan()) {
                resolve(KardexRepository::class)->deleteKardexReg($receiptId);
            }
            $factory = $this->createReceiptFactory($request, $userData, $receiptId);

            if (!$request->filled('personId')) {
                $person = $this->updateOrCreatePerson($userData['user'], $request);
                $factory->setPersonId($person->IDPersona);
            }
            $service = StockServiceFactory::handle(SaleStockServiceFactory::class);
            $this->updateSalesOrderReservations($service, $userData['user'], $request->input('saleOrderId'), 'Guardar. EsNuevo:N');

            $receipt = $this->receiptService->createOrUpdateReceipt(
                $factory,
                ...array_values(array_merge($userData, [
                    'planEndDate' => JWTAuth::planEndDate(),
                    $request->input('budgetId'),
                    $receiptId,
                    false
                ]))
            );

            $conceptChange = $factory->hasReceiptOrItemsChanged($receipt);
            $salesOrderChange = $factory->hasSaleOrderOrItemsChanged($receipt);

            $this->createStockModifier($service, $userData['user'], $receipt, 'Anulación venta stock', $conceptChange, $salesOrderChange, false, false);
            $this->createStockModifier($service, $userData['user'], $receipt, 'Modificacion venta stock', $conceptChange, $salesOrderChange, false);

            Transactions::runProcedure("exec dbo.ActualizarSaldosPorComprobante ?", [$receipt->IDComprobante]);

            $this->seatService->addOrUpdateSaleEntry($userData['user'], $receipt);

            //return new ReceiptResource($receipt, ...array_values($userData));
            return response()->noContent();
        } catch (\Exception $e) {
            throw new ContabiliumException($e->getMessage());
        }
    }

    /**
     * Export receipts based on parameters received from the request.
     *
     * @param ReceiptParameterRequest $request The incoming request containing receipt parameters.
     * @return mixed The result of the receipt export, typically an Excel file.
     */
    public function export(ReceiptParameterRequest $request)
    {
        return $this->receiptService->excelExport($request->all(), ...$this->getUserData());
    }


    /**
     * Export receipts to a PDF.
     *
     * @param ReceiptParameterRequest $request The incoming request containing receipt parameters.
     * @throws \Throwable
     */
    public function exportToPdf(ReceiptParameterRequest $request, int $id)
    {
        try {
            $pdf = $this->receiptService->pdfExport($id, ...$this->getUserData());
            return response($pdf['content'])
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $pdf['filename'] . '"');
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function getNextNumber(GetNextReceiptNumberRequest $request)
    {
        return $this->receiptService->getNextReceiptNumber(
            $request->input('type'),
            JWTAuth::id(),
            $request->input('salePointId')
        );
    }

    /**
     * @throws \Throwable
     */
    private function updateSalesOrderReservations($service, $user, $salesOrderId, $description)
    {
        if (!empty($salesOrderId)) {
            $this->saleOrderService->updateReservations($service, $user, $salesOrderId, $description, false);
        }
    }

    private function updateOrCreatePerson(Usuario $user, Request $request)
    {
        $personService = new PersonaService(
            country_db: JWTAuth::country(),
            user_id: $user->IDUsuario,
            personRepo: resolve(PersonaRepository::class)
        );
        return $personService->updateOrCreate(
            userId: $user->IDUsuario,
            email: JWTAuth::emailJwt(),
            data: $request->input('person')
        );
    }

    private function getUserData()
    {
        return [
            'user' => JWTAuth::user(),
            'email' => JWTAuth::emailJwt(),
            'country' => JWTAuth::country(),
        ];
    }

    private function createReceiptFactory(ReceiptRequest $request, array $userData, ?int $receiptId = null)
    {
        return ReceiptStrategyFactory::create(
            $userData['user'],
            $userData['email'],
            $userData['country'],
            $request->only($request->getFields()),
            $receiptId
        );
    }

    private function createStockModifier(
        StockServiceFactoryInterface $service,
        Usuario                      $user,
                                     $model,
        string                       $description,
        bool                         $conceptChange = true,
        bool                         $salesOrderChange = false,
        bool                         $isAddition = true,
        bool                         $isNew = true
    ): void
    {
        $service->createStockModifier()->modify(
            user: $user,
            model: $model,
            description: $description,
            movementType: StockMovementTypeEnum::Comprobante,
            conceptChange: $conceptChange,
            salesOrderChange: $salesOrderChange,
            isAddition: $isAddition,
            isNew: $isNew
        );
    }

    /**
     * @throws \Throwable
     */
    private function authorizeUser($user): void
    {
        throw_unless(
            Gate::forUser($user)->allows('check-permissions', self::PERMISSIONS),
            new ContabiliumException('UNAUTHORIZED')
        );
    }
}
