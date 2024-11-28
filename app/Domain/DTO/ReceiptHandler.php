<?php

namespace App\Domain\DTO;

use App\Enums\ReceiptTypeEnum;
use App\Models\CondicionesVenta;
use App\Repositories\Mssql\CondicionesVentaRepository;
use App\Repositories\Mssql\CurrencyRepository;
use App\Repositories\Mssql\InventariosRepository;
use App\Repositories\Mssql\PersonaRepository;
use App\Repositories\Mssql\ReceiptRepository;
use App\Repositories\Mssql\SaleOrderDetailRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use App\Utilities\DateParser;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ReceiptHandler
{
    private const SPACE_SYMBOL = ' ';
    private const HYPHEN_SYMBOL = '-';

    private ReceiptRepository $receiptRepository;

    private CurrencyRepository $currencyRepository;

    private UsuarioAdicionalRepository $usuarioAdicionalRepository;

    private CondicionesVentaRepository $condicionesVentaRepository;

    private InventariosRepository $inventariosRepository;

    private PersonaRepository $personaRepository;

    private SaleOrderDetailRepository $saleOrderDetailRepository;

    public function __construct(
        private readonly int       $userId,
        private readonly string    $country,
        ReceiptRepository          $receiptRepository = null,
        CurrencyRepository         $currencyRepository = null,
        UsuarioAdicionalRepository $additionalUserRepository = null,
        CondicionesVentaRepository $salesConditionsRepository = null,
        InventariosRepository      $inventoryRepository = null,
        PersonaRepository          $personaRepository = null,
        SaleOrderDetailRepository  $saleOrderDetailRepository = null,
    )
    {
        $this->receiptRepository = $receiptRepository ?? new ReceiptRepository;
        $this->currencyRepository = $currencyRepository ?? new CurrencyRepository;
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

        $associatedReceiptHyphen = explode(self::HYPHEN_SYMBOL, $associatedReceipt);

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
    public function getSalesCondition(int|string $salesCondition = null): ?CondicionesVenta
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
        if ($sellerId === null && $additionalUserId === null) {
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
        if (!Arr::has($payload, ['sales_point_id', 'type',]) || empty($userId)) {
            return '0';
        }

        if (empty($receiptId) && ReceiptTypeEnum::isCotOrNct($payload['type'])) {
            return $this->receiptRepository->getNextReceiptNumber($payload['type'], $userId, $payload['sales_point_id']);
        }

        return $payload['number'] ?? '0';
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
     * Retrieves the updated exchange rate for the user
     *
     * @param int|null $receiptId
     * @param int|null $userId
     * @param float|null $exchangeRate
     * @param int|null $currencyId
     * @return float
     */
    public function getUpdatedExchangeRate(?int $receiptId, ?int $userId, ?float $exchangeRate, ?int $currencyId): float
    {
        $defaultExchangeRate = 1;

        if (empty($currencyId)) {
            return $defaultExchangeRate;
        }

        if (!empty($userId) && ($this->currencyRepository->isActiveCurrency($userId, $currencyId) || !empty($receiptId))) {
            return $exchangeRate;
        }

        if (empty($receiptId) && $exchangeRate > $defaultExchangeRate) {
            return $this->currencyRepository->updateLastExchangeRateIfDifferent($userId, $currencyId, $exchangeRate);
        }

        return $defaultExchangeRate;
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
     * @return Carbon|null The updated process date or null if not applicable
     */
    public function getUpdatedProcessDate(?string $mode, ?string $type, ?string $processDate): ?Carbon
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
        $itemQuantities = $items->pluck('quantity', 'concept_id');
        return $saleOrderQuantities->diffAssoc($itemQuantities)->isEmpty();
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
}