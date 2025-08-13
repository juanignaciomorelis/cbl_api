<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Exceptions\ValidationErrorProcessingException;
use App\Http\Requests\CreditNoteRequest;
use App\Http\Requests\DeleteReceiptRequest;
use App\Http\Requests\GetNextReceiptNumberRequest;
use App\Http\Requests\ReceiptParameterRequest;
use App\Http\Requests\ReceiptRequest;
use App\Http\Resources\Collection\ReceiptCollection;
use App\Http\Resources\CreateOrUpdateReceiptResource;
use App\Http\Resources\ReceiptResource;
use App\Http\Services\CollectionService;
use App\Http\Services\PersonaService;
use App\Http\Services\ReceiptService;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use App\Repositories\Mssql\KardexRepository;
use App\Repositories\Mssql\PersonaRepository;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Throwable;

class ReceiptController extends Controller
{

    private const PERMISSIONS = [2, [35, 36, 37]];

    /**
     * @throws Throwable
     */
    public function __construct(
        private readonly ReceiptService   $receiptService,
        private readonly KardexRepository $kardexRepository,
        private readonly CollectionService $collectionService,
    )
    {
        if (JWTAuth::check()) {
            $this->authorizeUser(JWTAuth::user());
        }
    }

    /**
     * Retrieve and return a collection of receipts based on the request parameters.
     *
     * @param ReceiptParameterRequest $request The incoming request containing query parameters for receipt retrieval.
     * @return ReceiptCollection A collection of receipts with additional user data.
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
     * @throws Throwable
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
     * @throws ValidationErrorProcessingException|Throwable
     */
    public function store(ReceiptRequest $request)
    {
        $userData = Arr::except($this->getUserData(), 'email');
        $dto = $request->getDTO();
        if (!$request->filled('personId')) {
            $person = $this->updateOrCreatePerson($userData['user'], $request);
            $dto->setPersonId($person->IDPersona);
        }

        $response = $this->receiptService->updateOrCreateReceipt(
            $dto,
            ...array_values(array_merge($userData, [
                'isMultiCurrency' => JWTAuth::isMultiCurrency(),
                'planEndDate' => JWTAuth::planEndDate(),
                $request->input('budgetId')
            ]))
        );

        return response(
            new CreateOrUpdateReceiptResource($response['receipt'], data: Arr::except($response, 'receipt')),
            Response::HTTP_CREATED
        );
    }

    /**
     * Updates an existing receipt in the system.
     *
     * @param int $receiptId The ID of the receipt to update.
     * @param ReceiptRequest $request The request object containing the updated receipt data.
     * @return Response The updated receipt wrapped in a resource.
     * @throws ContabiliumException if an error occurs while updating the receipt.
     * @throws ValidationErrorProcessingException|Throwable
     */
    public function update(int $receiptId, ReceiptRequest $request)
    {
        $userData = Arr::except($this->getUserData(), 'email');
        $dto = $request->getDTO();
        if ($userData['user']->isCorporatePlan()) {
            $this->kardexRepository->delete($receiptId);
        }
        $receipt = $this->receiptService->getReceiptsById($receiptId);

        if (!$request->filled('personId')) {
            $person = $this->updateOrCreatePerson($userData['user'], $request);
            $dto->setPersonId($person->IDPersona);
        }

        if (empty($receipt)) {
            $receipt = $this->receiptService->findExistingOrNullReceipt(
                $request->input('typeReceipt'),
                $request->input('number'),
                $dto->getPersonId(),
                $request->input('salePointId'),
            );
        }
        throw_if(empty($receipt), ContabiliumException::class, 'RECEIPT_NOT_FOUND');
        $dto->setReceipt($receipt);
        $response = $this->receiptService->updateOrCreateReceipt(
            $dto,
            ...array_values(array_merge($userData, [
                'isMultiCurrency' => JWTAuth::isMultiCurrency(),
                'planEndDate' => JWTAuth::planEndDate(),
                $request->input('budgetId'),
                false,
                $receipt
            ]))
        );

        $this->receiptService->updateBalancesByReceipts($response['receipt']->IDComprobante);

        return response()->noContent();
    }

    /**
     * Export receipts based on parameters received from the request.
     *
     * @param ReceiptParameterRequest $request The incoming request containing receipt parameters.
     * @return mixed The result of the receipt export, typically an Excel file.
     * @throws Throwable
     */
    public function export(ReceiptParameterRequest $request)
    {
        return $this->receiptService->excelExport($request->all(), ...$this->getUserData());
    }


    /**
     * Export receipts to a PDF.
     *
     * @param ReceiptParameterRequest $request The incoming request containing receipt parameters.
     * @throws Throwable
     */
    public function exportToPdf(ReceiptParameterRequest $request, int $id)
    {
        try {
            $pdf = $this->receiptService->pdfExport($id, ...$this->getUserData());
            return response($pdf['content'])
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $pdf['filename'] . '"');
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * Retrieve the next receipt number based on the provided request parameters.
     *
     * @param GetNextReceiptNumberRequest $request The incoming request containing receipt type and sale point ID.
     * @return string The next available receipt number.
     */
    public function getNextNumber(GetNextReceiptNumberRequest $request): string
    {
        return $this->receiptService->getNextReceiptNumber(
            $request->input('typeReceipt'),
            JWTAuth::id(),
            $request->input('salePointId')
        );
    }

    /**
     * Create a credit note for the specified associated receipt.
     *
     * Validates the request data before processing. Ensures the associated receipt is properly issued.
     * If the creation of the credit note fails, a response with an appropriate error message is returned.
     *
     * @param int $associatedReceiptId The ID of the associated receipt for which to create the credit note.
     * @param CreditNoteRequest $request The incoming request containing necessary data to create the credit note.
     * @return Application|ResponseFactory|Response
     * @throws Throwable
     */
    public function createCreditNote(int $associatedReceiptId, CreditNoteRequest $request)
    {
        $response = $this->receiptService->createCreditNote(
            $associatedReceiptId,
            $request->input('observations'),
            JWTAuth::user(),
            JWTAuth::country(),
            JWTAuth::isMultiCurrency(),
            JWTAuth::planEndDate(),
            $request->boolean('issue'),
        );

        throw_if(empty($response), ContabiliumException::class, 'ELECTRONIC_RECEIPT_MISSING');

        return response(
            new CreateOrUpdateReceiptResource($response['receipt'], data: Arr::except($response, 'receipt')),
            Response::HTTP_CREATED
        );
    }

    /**
     * Delete a receipt associated with the specified ID.
     *
     * @param int $id The ID of the receipt to be deleted.
     * @return \Illuminate\Http\Response A response with no content indicating successful deletion.
     * @throws Throwable
     */
    public function destroy(DeleteReceiptRequest $request, int $id)
    {
        $this->collectionService->delete($request->getCollection());
        $this->receiptService->delete(JWTAuth::user(), $request->getReceipt());
        return response()->noContent()
            ->header('Connection', 'close')
            ->header('Content-Type', 'application/json');
    }

    /**
     * Updates or creates a person record based on the provided user and request data.
     *
     * @param Usuario $user The user whose associated person record will be updated or created.
     * @param Request $request The request containing the data for creating or updating the person.
     * @return mixed The result of the update or creation operation, typically the updated or created person data.
     */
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

    /**
     * Retrieve user-related data from the JWT token.
     *
     * @return array An array containing the authenticated user's information, including user details, email, and country.
     */
    private function getUserData(): array
    {
        return [
            'user' => JWTAuth::user(),
            'email' => JWTAuth::emailJwt(),
            'country' => JWTAuth::country(),
        ];
    }

    /**
     * Authorizes a user by checking their permissions against predefined access requirements.
     *
     * @param mixed $user The user entity to be authorized.
     * @return void
     * @throws Throwable
     */
    private function authorizeUser($user): void
    {
        throw_unless(
            Gate::forUser($user)->allows('check-permissions', self::PERMISSIONS),
            new ContabiliumException('UNAUTHORIZED')
        );
    }
}
