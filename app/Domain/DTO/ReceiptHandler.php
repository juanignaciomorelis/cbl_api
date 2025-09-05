<?php

namespace App\Domain\DTO;

use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Models\CondicionesVenta;
use App\Models\SaleCondition;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\SaleOrderDetailRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ReceiptHandler
{
    private const INVALID_RECEIPT_NUMBER = '0';
    private const SPACE_SYMBOL = ' ';
    private const HYPHEN_SYMBOL = '-';

    private ?int $userId;

    private ?string $country;

    private ReceiptRepository $receiptRepository;

    private UsuarioAdicionalRepository $usuarioAdicionalRepository;

    private CondicionesVentaRepository $condicionesVentaRepository;

    private InventariosRepository $inventariosRepository;

    private PersonaRepository $personaRepository;

    private SaleOrderDetailRepository $saleOrderDetailRepository;

    public function __construct(
        ReceiptRepository          $receiptRepository = null,
        UsuarioAdicionalRepository $additionalUserRepository = null,
        CondicionesVentaRepository $salesConditionsRepository = null,
        InventariosRepository      $inventoryRepository = null,
        PersonaRepository          $personaRepository = null,
        SaleOrderDetailRepository  $saleOrderDetailRepository = null,
    )
    {
        $this->userId = JWTAuth::id();
        $this->country = JWTAuth::country();
        $this->receiptRepository = $receiptRepository ?? new ReceiptRepository;
        $this->usuarioAdicionalRepository = $additionalUserRepository ?? new UsuarioAdicionalRepository($this->userId, $this->country);
        $this->condicionesVentaRepository = $salesConditionsRepository ?? new CondicionesVentaRepository($this->userId, $this->country);
        $this->inventariosRepository = $inventoryRepository ?? new InventariosRepository(user_id: $this->userId, country: $this->country);
        $this->personaRepository = $personaRepository ?? new PersonaRepository($this->userId, $this->country);
        $this->saleOrderDetailRepository = $saleOrderDetailRepository ?? new SaleOrderDetailRepository;
    }

    /**
     * Retrieves the associated receipt ID
     *
     * @param int|null $personId
     * @param string|null $type
     * @param string|null $associatedReceipt
     * @return int|null
     */
    public function getAssociatedReceiptId(?int $personId, ?string $type, ?string $associatedReceipt): ?int
    {
        if (empty($associatedReceipt) || empty($personId) || empty($type)) {
            return null;
        }

        if (!(ReceiptTypeEnum::isCreditNote($type) || ReceiptTypeEnum::isDebitNote($type))) {
            return null;
        }

        $associatedReceiptHyphen = explode(self::HYPHEN_SYMBOL, $associatedReceipt);

        if (count($associatedReceiptHyphen) === 1) {
            return null;
        }

        $receipt = $this->receiptRepository->findReceiptByTypes(
            $personId,
            $this->getPoint($associatedReceipt),
            intval($associatedReceiptHyphen[1]),
            ReceiptTypeEnum::getRelatedReceiptTypes($type)
        );

        return $receipt?->IDComprobante;
    }

    /**
     * Retrieves the sales condition for the user
     *
     * @param int|string|null $salesCondition
     * @return CondicionesVenta|null
     * @throws \Throwable
     */
    public function getSalesCondition(int|string $salesCondition = null): ?SaleCondition
    {
        if ($salesCondition === null) {
            return null;
        }

        return $this->condicionesVentaRepository->getCondition($salesCondition);
    }

    /**
     * Retrieves the updated commission for the user
     *
     * @param int|null $sellerId
     * @param int|null $additionalUserId
     * @return float|null
     */
    public function getCommission(?int $sellerId, ?int $additionalUserId): ?float
    {
        if (empty($sellerId) && empty($additionalUserId)) {
            return null;
        }

        $userId = $additionalUserId ?? $sellerId;
        return $this->usuarioAdicionalRepository->getCommission($userId);
    }

    /**
     * Retrieves the updated receipt number for the user
     *
     * @param int|null $userId
     * @param int|null $receiptId
     * @param array $payload
     * @return string
     * @throws \Throwable
     */
    public function getUpdatedReceiptNumber(?int $userId, ?int $receiptId, array $payload): string
    {
        // Verificar si tenemos los datos necesarios
        if ($this->hasMissingRequiredData($payload, $userId)) {
            return self::INVALID_RECEIPT_NUMBER;
        }

        // Si no es modo electrónico, usar número proporcionado o generar uno nuevo
        if (ModeTypeEnum::E->notEquals($payload['mode'])) {
            return $this->getReceiptNumberForNonElectronicMode($payload, $userId);
        }

        // En modo electrónico, verificamos si es para emisión
        if (!$this->isValidElectronicIssue($payload)) {
            return self::INVALID_RECEIPT_NUMBER;
        }

        // Para recibos nuevos de tipo COT o NCT, generar número automáticamente
        if ($this->isNewCotOrNctReceipt($receiptId, $payload)) {
            return $this->receiptRepository->getNextReceiptNumber(
                $payload['typeReceipt'],
                $userId,
                $payload['salePointId']
            );
        }

        // Usar número proporcionado o devolver inválido
        return $payload['number'] ?? self::INVALID_RECEIPT_NUMBER;
    }

    /**
     * Retrieves the updated commission for the user
     *
     * @param string|null $type
     * @param string|null $mode
     * @return string|null
     */
    public function getUpdatedMode(?string $type, ?string $mode): ?string
    {
        return ReceiptTypeEnum::isCotOrNct($type) ? 'O' : ($mode ?? null);
    }

    /**
     * Retrieves the updated inventory ID for the user
     *
     * @return int The ID of the updated inventory
     * @throws \Throwable
     */
    public function getUpdatedInventory($userId): int
    {
        return $this->inventariosRepository->getInventoryByUserAndDefault($userId);
    }

    /**
     * Retrieves the updated process date based on the mode and type
     *
     * @param string|null $mode
     * @param string|null $type
     * @param string|null $processDate
     * @return DateTime|null The updated process date or null if not applicable
     */
    public function getUpdatedProcessDate(?string $mode, ?string $type, ?string $processDate): ?DateTime
    {
        if ($mode !== 'E' && ReceiptTypeEnum::isCotOrNct($type)) {
            return now();
        }

        return $processDate ? DateParser::parse($processDate) : null;
    }

    /**
     * Retrieves the additional user ID based on country, user ID, and person ID
     *
     * @param int|null $personId The ID of the person or null if not applicable
     * @return int|null The additional user ID or null if not applicable
     */
    public function getAdditionalUserId(?int $personId): ?int
    {
        if (empty($personId)) {
            return $this->usuarioAdicionalRepository->getAdditionalUser()?->IDUsuarioAdicional ?? null;
        }

        $additionalUserIdByPerson = $this->personaRepository->getAdditionalUserId($personId);

        return $additionalUserIdByPerson ?: $this->usuarioAdicionalRepository->getAdditionalUser()?->IDUsuarioAdicional;
    }

    public function hasSaleOrderChanged(int $saleOrderId, Collection $items): bool
    {
        $saleOrderQuantities = $this->saleOrderDetailRepository->getBySaleOrderId($saleOrderId);
        $itemQuantities = $items->pluck('total', 'conceptId');
        return $saleOrderQuantities->diffAssoc($itemQuantities)->isEmpty();
    }

    public function getLoggedAdditionalUser(int $userId = null): ?\App\Models\UsuariosAdicionales
    {
        if (!JWTAuth::isAditional()) {
            return null;
        }
        return $this->usuarioAdicionalRepository->getAdditionalUser($userId);
    }

    private function getPoint(string $associatedReceipt): int
    {
        $associatedReceiptSpace = explode(self::SPACE_SYMBOL, $associatedReceipt);
        $associatedReceiptHyphen = explode(self::HYPHEN_SYMBOL, $associatedReceipt);

        $point = $associatedReceiptHyphen[0];

        if (count($associatedReceiptSpace) === 2) {
            $point = explode(self::HYPHEN_SYMBOL, $associatedReceiptSpace[1])[0];
        }

        return intval($point);
    }

    /**
     * Verifica si faltan datos requeridos para generar el número de recibo
     */
    private function hasMissingRequiredData(array $payload, ?int $userId): bool
    {
        $requiredFields = ['salePointId', 'typeReceipt', 'issue', 'mode'];
        return !Arr::has($payload, $requiredFields) || empty($userId);
    }

    /**
     * Obtiene el número de recibo para modos no electrónicos
     */
    private function getReceiptNumberForNonElectronicMode(array $payload, int $userId): string
    {
        return $payload['number'] ?? $this->receiptRepository->getNextReceiptNumber(
            $payload['typeReceipt'],
            $userId,
            $payload['salePointId']
        );
    }

    /**
     * Verifica si es una emisión electrónica válida
     */
    private function isValidElectronicIssue(array $payload): bool
    {
        return data_get($payload, 'issue') && ModeTypeEnum::E->equals($payload['mode']);
    }

    /**
     * Verifica si es un recibo nuevo de tipo COT o NCT
     */
    private function isNewCotOrNctReceipt(?int $receiptId, array $payload): bool
    {
        return empty($receiptId) && ReceiptTypeEnum::isCotOrNct($payload['typeReceipt']);
    }
}
