<?php

namespace App\Repositories\Mssql;

use App\Enums\ModeTypeEnum;
use App\Models\Receipt;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\DocumentNumberTrait;
use App\Utilities\DateParser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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

        if (($queryParams['condition'] ?? null)) {
            $condition = str_replace('-', '', $queryParams['condition']);
            if ($this->validateDocumentNumber($queryParams['condition'], JWTAuth::country())) {
                $query->where('NroDocumento', 'like', "%{$condition}%");
            } elseif (!preg_match('/[^0-9]/', $queryParams['condition']) && (int)$queryParams['condition'] <= self::INT_MAX) {
                $query->where('Numero', (int)$condition);
            } elseif (str_contains($queryParams['condition'], "-")) {
                list($salePoint, $number) = explode("-", $queryParams['condition']);
                if (!preg_match('/[^0-9]/', $salePoint) || !preg_match('/[^0-9]/', $number)) {
                    if ($salePoint != '' && !preg_match('/[^0-9]/', $salePoint)) {
                        $query->whereHas('salePoint', fn(Builder $q) => $q->where('Punto', (int)$salePoint));
                    }
                    if ($number != '' && !preg_match('/[^0-9]/', $number)) {
                        $query->where('Numero', (int)$number);
                    }
                } else {
                    $query->where(fn($q) => $q->Where('Numero', (int)$condition)
                        ->orWhereHas('person',
                            fn($q) => $q->where('RazonSocial', 'like', "%{$queryParams['condition']}%")
                                ->orWhere('Tipo', $condition)
                                ->orWhere('NroDocumento', 'like', "%{$condition}%")
                                ->orWhere('NombreFantansia', 'like', "%{$queryParams['condition']}%")
                        )
                    );
                }
            } else {
                $query->where(fn($q) => $q->Where('Numero', (int)$condition)
                    ->orWhereHas('person',
                        fn($q) => $q->where('RazonSocial', 'like', "%{$queryParams['condition']}%")
                            ->orWhere('Tipo', $condition)
                            ->orWhere('NroDocumento', 'like', "%{$condition}%")
                            ->orWhere('NombreFantansia', 'like', "%{$queryParams['condition']}%")
                    )
                );
            }
        }

        $query->when($isAdditional, function (Builder $q) use ($userAdditional) {
            $salesPointIds = $userAdditional->salePointAdditionalUser->pluck('IDPuntoVenta');
            $q->whereIn('IDPuntoVenta', $salesPointIds);
        });
        $query->when($queryParams['clientId'] ?? null, fn($q) => $q->where('IDPersona', $queryParams['clientId'] ?? null));
        $query->when($queryParams['providerId'] ?? null, fn($q) => $q->where('IDPersona', $queryParams['providerId'] ?? null));
        $query->when($queryParams['sellerId'] ?? null, fn($q) => $q->where('IDVendedor', $queryParams['sellerId']));
        $query->when($queryParams['salePointId'] ?? null, fn($q) => $q->where('IDPuntoVenta', (int)$queryParams['salePointId']));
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
        return $query;
    }

    /**
     * Get a receipt by its ID
     *
     * @param int|null $id The ID of the receipt
     * @return Receipt|null The receipt
     */
    public function getReceiptsById(?int $id, array $with = []): ?Receipt
    {
        if (is_null($id)) {
            return null;
        }

        if (!empty($with)) {
            return Receipt::with($with)->find($id);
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
     * @param array $with The relationships to load
     * @return Receipt|null The receipt
     */
    public function getAssociatedReceipt($id, $with = []): ?Receipt
    {
        return Receipt::with($with)->where("IDComprobanteAsociado", $id)->first();
    }

    /**
     * Get the next receipt number for a given type, user ID, and sale point ID
     *
     * @param string $type The type of the receipt
     * @param int $userId The ID of the user
     * @param int $salePointId The ID of the sale point
     * @return string The next receipt number
     */
    public function getNextReceiptNumber(string $type, int $userId, int $salePointId): string
    {
        $number = "00000001";

        $max = Receipt::where('IDUsuario', $userId)
            ->where('Tipo', $type)
            ->where('IDPuntoVenta', $salePointId)
            ->max(DB::raw('CAST(Numero AS BIGINT)'));

        if ($max > 0) {
            $number = str_pad($max + 1, 8, '0', STR_PAD_LEFT);
        }

        return $number;
    }

    /**
     * Create or update a receipt
     *
     * @param array $payload
     * @param Receipt|null $receipt
     * @return Receipt|null
     * @throws \Throwable
     */
    public function saveOrUpdate(array $payload, ?Receipt $receipt): ?Receipt
    {
        $receipt = is_a($receipt, Receipt::class) ? $receipt : new Receipt();
        $receipt->fill($payload);
        $receipt->saveOrFail();

        $receipt->load([
            'user',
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
        ]);
        return $receipt;
    }

    public function validateSequential(int $receiptId, int $salePointId, string $number, string $type, bool $fceMiPyme): bool
    {
        $existingInvoice = Receipt::where('Tipo', $type)
            ->where('Numero', intval($number))
            ->where('IDPuntoVenta', $salePointId)
            ->where('Modo', '!=', 'E')
            ->where('IDComprobante', '!=', $receiptId)
            ->when($fceMiPyme, function (Builder $query) {
                return $query->whereNotNull('Atributos')
                    ->where('Atributos', '!=', '');
            }, function ($query) {
                return $query->where(function (Builder $query) {
                    $query->whereNull('Atributos')
                        ->orWhere('Atributos', '');
                });
            });

        return $existingInvoice->exists();
    }

    public function findExistingInvoice(
        string $type,
        int $number,
        int $personId,
        int $salePointId,
    ): ?Receipt
    {
        return Receipt::where('Tipo', $type)
            ->where('Numero', $number)
            ->where('IDPersona', $personId)
            ->where('IDPuntoVenta', $salePointId)
            ->first();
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
     * @throws \Throwable
     */
    public function linkReceiptDetailPurchasesImportDetail(?Receipt $receipt, $receiptDetail, $userConfig, int $inventoryId): array
    {
        $receipt->receiptDetailPurchaseImportDetail()->delete();
        $purchasesImportDetail = resolve(PurchaseImportDetailRepository::class)
            ->getPurchasesImportDetailByInventoryValuation($userConfig, $receiptDetail['concept_id'], $inventoryId);

        return resolve(ReceiptDetailPurchaseImportDetailRepository::class)
            ->calculateDispatchesToUse($receiptDetail, $inventoryId, $purchasesImportDetail);
    }

    public function checkReceiptExistence(
        ?int $id,
        string $receiptType,
        int $pointOfSaleId,
        int $receiptNumber,
        bool $isFceMiPYME
    ): bool
    {
        return Receipt::where('Tipo', $receiptType)
            ->where('IDPuntoVenta', $pointOfSaleId)
            ->where('Numero', $receiptNumber)
            ->where('Modo', '!=', 'E')
            ->when(!is_null($id), fn(Builder $query) => $query->where('IDComprobante', '!=', $id))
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

    private function executeSqlQuery(string $procedure, array $params): array
    {
        $sql = "exec $procedure ?, ?";
        return DB::select($sql, $params);
    }
}
