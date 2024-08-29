<?php

namespace App\Repositories\Mssql;

use App\Models\Receipt;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\DocumentNumberTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReceiptRepository
{
    use DocumentNumberTrait;

    const INT_MAX = 2147483647;

    public function getReceipts($queryParams)
    {
        $query = Receipt::with([
            'user',
            'currency',
            'currency.currencybase',
            'person',
            'salePoint'
        ]);

        if ($queryParams['fromDate'] ?? null) {
            $query->where('FechaComprobante', '>=', $queryParams['fromDate']);
        }
        if ($queryParams['toDate'] ?? null) {
            $query->where('FechaComprobante', '<=', $queryParams['toDate']);
        }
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
                        $query->whereHas('salePoint', fn($q) => $q->where('Punto', (int)$salePoint));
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
        $query->orderBy('FechaComprobante', 'DESC');
        $query->configQuery($queryParams);
        return $query;
    }

    /**
     * Get a receipt by its ID
     *
     * @param int $id The ID of the receipt
     * @return \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null The receipt model or collection, or null if not found
     */
    public function getReceiptsById($id): \Illuminate\Database\Eloquent\Model|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Builder|array|null
    {
        return Receipt::with([
            'user',
            'currency.currencybase',
            'person',
            'salePoint'
        ])->find($id);
    }

    /**
     * Get the next receipt number for a given type, user ID, and sale point ID
     *
     * @param string $type The type of the receipt
     * @param int $userId The ID of the user
     * @param int $salePointId The ID of the sale point
     * @return string The next receipt number
     */
    public static function getNextReceiptNumber(string $type, int $userId, int $salePointId): string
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
     * @param int|null $receiptId
     * @return Receipt
     */
    public function saveOrUpdate(array $payload, ?int $receiptId = null): Receipt
    {
        $receipt = $receiptId
            ? Receipt::findOrFail($receiptId)
            : new Receipt();
        $receipt->fill($payload);
        $receipt->save();

        $receipt->load([
            'user',
            'currency.currencybase',
            'person',
            'salePoint',
        ]);

        return $receipt;
    }

    public static function validateSequential(int $receiptId, int $userId, int $salePointId, string $number, string $type, bool $fceMiPyme): bool
    {
        $existingInvoice = Receipt::where('Tipo', $type)
            ->where('Numero', intval($number))
            ->where('IDPuntoVenta', $salePointId)
            ->where('IDUsuario', $userId)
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

    public static function findExistingInvoice(
        int    $userId,
        int    $salePointId,
        string $number,
        string $type,
        int    $personId,
        ?int   $receiptId = null
    ): bool
    {
        return Receipt::where('Tipo', $type)
            ->where('Numero', intval($number))
            ->where('IDPersona', $personId)
            ->where('IDPuntoVenta', $salePointId)
            ->where('IDUsuario', $userId)
            ->when($receiptId, fn($q) => $q->where('IDComprobante', '!=', $receiptId))
            ->exists();
    }

    public static function findReceiptByTypes(int $userId, int $personId, int $point, int $numeric, array $types): ?Receipt
    {

        return Receipt::where('IDUsuario', $userId)
            ->where('IDPersona', $personId)
            ->whereHas('salePoint', fn(Builder $query) => $query->where('Punto', $point))
            ->where('Numero', $numeric)
            ->when(!empty($types), fn(Builder $query) => $query->whereIn('Tipo', $types))
            ->first();
    }
}
