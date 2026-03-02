<?php

namespace App\Repositories\Mssql;

use App\Enums\ModeTypeEnum;
use App\Enums\ReceiptTypeEnum;
use App\Models\Receipt;
use App\Providers\Addons\Facades\Transactions;
use App\Traits\DocumentNumberTrait;
use App\Utilities\DateParser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReceiptRepository
{
    use DocumentNumberTrait;

    const INT_MAX = 2147483647;

    public function getReceipts($queryParams, $isAdditional = false, $userAdditional = null)
    {
        $query = Receipt::with([
            'user',
            'currency.currencybase',
            'person',
            'salePoint',
        ]);

        $query->where('FechaComprobante', '>=', DateParser::parse($queryParams['fromDate'] ?? now()->subMonth()->format('d/m/Y')));
        $query->where('FechaComprobante', '<=', DateParser::parse($queryParams['toDate'] ?? now()->format('d/m/Y')));

        if ($queryParams['condition'] ?? null) {
            if (str_contains($queryParams['condition'], "-")) {
                return $this->handleHyphenCondition($query, $queryParams['condition']);
            }

            $this->handleDefaultCondition($query, $queryParams['condition']);
        }

        $this->applyFiltersToQuery($query, $queryParams, $isAdditional, $userAdditional);
        return $query;
    }

    /**
     * Get a receipt by its ID
     *
     * @param int|null $id The ID of the receipt
     * @return Receipt|null The receipt
     */
    public function getReceiptsById(?int $id): ?Receipt
    {
        if (is_null($id)) {
            return null;
        }

        return Receipt::with([
            'user.city',
            'user.province',
            'currency.currencybase',
            'person.country',
            'person.province',
            'person.city',
            'salePoint',
            'receiptDetails',
            'receiptTaxes',
            'seller',
            'saleCondition',
            'saleOrder',
            'additionalUser',
            'inventory',
            'associatedReceipt.salePoint',
        ])->find($id);
    }

    /**
     * Get a receipt by its ID
     *
     * @param int $id The ID of the receipt
     * @return Receipt|null The receipt
     */
    public function getAssociatedReceipt(int $id): ?Receipt
    {
        return Receipt::where("IDComprobanteAsociado", $id)->first();
    }

    /**
     * Get the inventory ID for a receipt without loading all relations.
     * Optimized method to avoid N+1 queries in stock validation.
     *
     * @param int $receiptId The ID of the receipt.
     * @return int|null The inventory ID or null if not found.
     */
    public function getInventoryIdByReceiptId(int $receiptId): ?int
    {
        return Receipt::where('IDComprobante', $receiptId)->value('IDInventario');
    }

    /**
     * Get the next receipt number for a given type, user ID, and sale point ID
     * Uses a transaction with lockForUpdate to prevent race conditions
     *
     * @param string $type The type of the receipt
     * @param int $salePointId The ID of the sale point
     * @return int The next receipt number
     */
    public function getNextReceiptNumber(string $type, int $salePointId): int
    {
        return DB::transaction(function () use ($type, $salePointId) {
            $maxNumero = Receipt::where('Tipo', $type)
                ->where('IDPuntoVenta', $salePointId)
                ->lockForUpdate()
                ->max('Numero');

            return $maxNumero ? ($maxNumero + 1) : 1;
        });
    }

    /**
     * Create or update a receipt
     *
     * @param array $payload
     * @param Receipt|null $receipt
     * @return Receipt|null
     * @throws Throwable
     */
    public function saveOrUpdate(array $payload, ?Receipt $receipt): ?Receipt
    {

        if (is_null($receipt)) {
            return Receipt::create($payload);
        }

        $receipt->update($payload);
        /*$receipt->load([
            'user',
            'currency.currencybase',
            'person.country',
            'person.province',
            'person.city',
            'salePoint',
            'receiptDetails.conceptModel.combo',
            'receiptTaxes',
            'seller',
            'saleCondition',
            'saleOrder',
            'additionalUser',
            'inventory',
            'associatedReceipt.salePoint',
        ]);*/
        return $receipt;
    }

    public function delete(int $id): void
    {
        Receipt::destroy($id);
    }

    public function findReceiptByTypes(int $personId, int $point, int $numeric, array $types): ?Receipt
    {
        return Receipt::where('IDPersona', $personId)
            ->whereHas('salePoint', fn(Builder $query) => $query->where('Punto', $point))
            ->where('Numero', $numeric)
            ->when(!empty($types), fn(Builder $query) => $query->whereIn('Tipo', $types))
            ->first();
    }

    public function calculateOutstandingReceiptBalance(int $receiptId, int $personId): float
    {
        return Receipt::where('IDPersona', $personId)
            ->where('Saldo', '>', 0)
            ->where('IDComprobante', '!=', $receiptId)
            ->sum('Saldo');
    }

    /**
     * @throws Throwable
     */
    public function linkReceiptDetailPurchasesImportDetail(?Receipt $receipt, $receiptDetail, $userConfig, int $inventoryId): array
    {
        $receipt->receiptDetailPurchaseImportDetail()->delete();
        $purchasesImportDetail = resolve(PurchaseImportDetailRepository::class)
            ->getPurchasesImportDetailByInventoryValuation($userConfig, $receiptDetail['conceptId'], $inventoryId);

        return resolve(ReceiptDetailPurchaseImportDetailRepository::class)
            ->calculateDispatchesToUse($receiptDetail, $inventoryId, $purchasesImportDetail);
    }

    public function validatorCorrelative(
        ?int $receiptId,
        int $userId,
        string $mode,
        int $salePointId,
        string $number,
        string $receiptType,
        bool $isFceMiPYME
    ): bool {
        if (ModeTypeEnum::E->equals($mode) && $receiptType !== 'COT') {
            return false;
        }

        return $this->buildCorrelativeQuery(
            $receiptId,
            $userId,
            $salePointId,
            $number,
            $receiptType,
            $isFceMiPYME
        )->exists();

    }


    public function checkReceiptExistence(
        int $personId,
        string $receiptType,
        int $pointOfSaleId,
        int $receiptNumber,
        bool $isFceMiPYME,
        bool $checkMode = false
    ): bool
    {
        return Receipt::where('Tipo', $receiptType)
            ->where('IDPuntoVenta', $pointOfSaleId)
            ->where('Numero', $receiptNumber)
            ->where('IDPersona', $personId)
            ->when($checkMode, fn(Builder $query) => $query->where('Modo', '!=', ModeTypeEnum::E->value))
            ->when($isFceMiPYME, function (Builder $query) {
                return $query->whereNotNull('Atributos')
                    ->where('Atributos', '!=', '');
            }, function (Builder $query) {
                return $query->where(function (Builder $query) {
                    $query->whereNull('Atributos')
                        ->orWhere('Atributos', '');
                });
            })
            ->exists();
    }

    public function hasNonSingleCollection(int $userId, int $invoiceId): bool
    {
        return !empty($this->executeSqlQuery('TieneCobranzasNoUnicas', [$userId, $invoiceId]));
    }

    public function hasUniqueCollectionAssociated(int $userId, int $invoiceId): bool
    {
        return !empty($this->executeSqlQuery('TieneCobranzasUnicas', [$userId, $invoiceId]));
    }

    public function getUniqueCollectionsAssociated(int $userId, int $invoiceId): array
    {
        return $this->executeSqlQuery('ObtenerCobranzasUnicasAsociadas', [$userId, $invoiceId]);
    }

    public function associatedNCReceipts(?int $currentReceiptId, ?int $associatedReceiptId)
    {
        return Receipt::when($currentReceiptId, fn(Builder $q) => $q->where('IDComprobante', '!=', $currentReceiptId))
            ->where('IDComprobanteAsociado', $associatedReceiptId)
            ->where('Tipo', 'like', 'NC%')
            ->get();
    }

    public function getIssuedReceiptById(int $id): ?Receipt
    {
        return Receipt::whereNotNull('CAE')->find($id);
    }

    public function getLastIssuedReceiptByTypeAndSalePoint(string $type, int $salePointId)
    {
        return Receipt::where('Tipo', $type)
            ->where('IDPuntoVenta', $salePointId)
            ->whereNotNull('CAE')
            ->orderBy('FechaProceso', 'DESC')
            ->first();
    }

    public function updateBalancesByReceipts(int $receiptId): void
    {
        Transactions::runProcedure("exec dbo.ActualizarSaldosPorComprobante ?", [$receiptId]);
    }

    private function executeSqlQuery(string $procedure, array $params): array
    {
        $sql = "exec $procedure ?, ?";
        return DB::select($sql, $params);
    }

    private function handleHyphenCondition(Builder $query, string $condition): Builder
    {
        $receiptParts = explode(' ', $condition);

        if (count($receiptParts) === 2) {
            $query->where('Tipo', $receiptParts[0]);
            $receiptNumbers = explode('-', $receiptParts[1]);

            return count($receiptNumbers) === 2
                ? $query->whereHas('salePoint', fn(Builder $q) => $q->where('Punto', (int)$receiptNumbers[0]))
                    ->where('Numero', (int)$receiptNumbers[1])
                : $query->whereHas('salePoint', fn(Builder $q) => $q->where('Punto', (int)$receiptNumbers[0]));
        }

        $receiptNumbers = explode('-', $condition);

        return count($receiptNumbers) === 2
            ? $query->whereHas('salePoint', fn(Builder $q) => $q->where('Punto', (int)$receiptNumbers[0]))
                ->where('Numero', (int)$receiptNumbers[1])
            : $query->whereHas('salePoint', fn(Builder $q) => $q->where('Punto', (int)$receiptNumbers[0]));

    }

    private function handleDefaultCondition(Builder $query, string $condition): void
    {
        match (true) {
            ReceiptTypeEnum::exists($condition) => $query->where('Tipo', $condition),
            is_numeric($condition) && strlen($condition) === 4 => $query->whereHas('salePoint', fn(Builder $q) => $q->where('Punto', (int)$condition)),
            is_numeric($condition) && strlen($condition) === 8 && (int)$condition <= self::INT_MAX => $query->where('Numero', (int)$condition),
            ModeTypeEnum::exists($condition) => $query->where('Modo', $condition),
            default => $query->whereHas('person', function (Builder $q) use ($condition) {
                $q->where('RazonSocial', 'like', "%{$condition}%")
                    ->orWhere('Tipo', $condition)
                    ->orWhere('NroDocumento', $condition);
            }),
        };
    }

    private function applyFiltersToQuery(Builder $query, array $queryParams, $isAdditional = false, $userAdditional = null): void
    {
        $query->when($isAdditional, function (Builder $q) use ($userAdditional) {
            $salesPointIds = $userAdditional->salePointAdditionalUser->pluck('IDPuntoVenta');
            $q->whereIn('IDPuntoVenta', $salesPointIds);
        });

        $query->when($queryParams['clientId'] ?? null, fn($q) => $q->where('IDPersona', $queryParams['clientId']));
        $query->when($queryParams['providerId'] ?? null, fn($q) => $q->where('IDPersona', $queryParams['providerId']));
        $query->when($queryParams['sellerId'] ?? null, fn($q) => $q->where('IDVendedor', $queryParams['sellerId']));
        $query->when($queryParams['salePointId'] ?? null, fn($q) => $q->where('IDPuntoVenta', (int) $queryParams['salePointId']));
        $query->when(ModeTypeEnum::exists($queryParams['mode'] ?? null), fn($q) => $q->where('Modo', $queryParams['mode']));

        $query->when($queryParams['type'] ?? null, function ($q) use ($queryParams) {
            [$type, $extra] = explode(' ', $queryParams['type'] . ' ');
            $q->where('Tipo', $type);

            if (trim($extra) === '(MiPyme)') {
                $q->whereRaw("CHARINDEX('{esMiPyME:true}', Atributos) > 0");
            }
        });

        $query->orderBy('FechaComprobante', 'DESC');
        $query->configQuery($queryParams);
    }

    public function getLastReceiptBySalesPointAndType(string $receiptType): ?Receipt
    {
        $tenDaysAgo = now()->subDays(10);
        return Receipt::where('Tipo', $receiptType)
            ->whereDate('FechaComprobante', '>=', $tenDaysAgo)
            ->whereNotNull('FechaCAE')
            ->orderBy('FechaComprobante', 'DESC')
            ->first();
    }

    public function getLockedReceipt(int $receiptId): ?Receipt
    {
        return DB::transaction(function () use ($receiptId) {
            return Receipt::query()
                ->where('IDComprobante', $receiptId)
                ->lockForUpdate()
                ->first();
        });
    }

    private function buildCorrelativeQuery(
        ?int $receiptId,
        int $userId,
        int $salePointId,
        string $number,
        string $receiptType,
        bool $isFceMiPYME
    ): \Illuminate\Database\Eloquent\Builder {
        $query = Receipt::where('Tipo', $receiptType)
            ->where('Numero', intval($number))
            ->where('IDPuntoVenta', $salePointId)
            ->where('IDUsuario', $userId)
            ->where('Modo', '!=', 'E')
            ->where('IDComprobante', '!=', $receiptId);

        // Agregar condiciones específicas para FCE MiPYME
        if ($isFceMiPYME) {
            $query->whereNotNull('Atributos')
                ->where('Atributos', '!=', '');
        } else {
            $query->where(function($q) {
                $q->whereNull('Atributos')
                    ->orWhere('Atributos', '');
            });
        }

        return $query;
    }
}
