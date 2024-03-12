<?php

namespace App\Repositories\Mssql;

use App\Models\Receipt;
use App\Providers\Addons\Facades\JWTAuth;
use App\Traits\DocumentNumberTrait;

class ReceiptRepository
{
    use DocumentNumberTrait;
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
                $query->where('NroDocumento', $condition);
            } elseif (!preg_match('/[^0-9]/', $condition)) {
                $query->where('Numero', $condition);
            } elseif (str_contains($queryParams['condition'], "-")) {
                list($salePoint, $number) = explode("-", $queryParams['condition']);
                if (!preg_match('/[^0-9]/', $salePoint) || !preg_match('/[^0-9]/', $number)) {
                    if ($salePoint != '' && !preg_match('/[^0-9]/', $salePoint)) {
                        $query->whereHas('salePoint', fn($q) => $q->where('Punto', (int)$salePoint));
                    }
                    if ($number != '' && !preg_match('/[^0-9]/', $number)) {
                        $query->where('NroDocumento', (int)$number);
                    }
                } else {
                    $query->where(fn($q) => $q->Where('Numero', (int)$condition)
                        ->orWhereHas('person',
                            fn($q) => $q->where('RazonSocial', 'like', "%{$queryParams['condition']}%")
                                ->orWhere('Tipo', $condition)
                                ->orWhere('NroDocumento', $condition)
                                ->orWhere('NombreFantansia', 'like', "%{$queryParams['condition']}%")
                        )
                    );
                }
            } else {
                $query->where(fn($q) => $q->Where('Numero', (int)$condition)
                    ->orWhereHas('person',
                        fn($q) => $q->where('RazonSocial', 'like', "%{$queryParams['condition']}%")
                            ->orWhere('Tipo', $condition)
                            ->orWhere('NroDocumento', $condition)
                            ->orWhere('NombreFantansia', 'like', "%{$queryParams['condition']}%")
                    )
                );
            }
        }
        $query->orderBy('FechaComprobante', 'DESC');
        $query->configQuery($queryParams);
        return $query;
    }

}