<?php

namespace App\Http\Resources\ClickHouse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PendingPaymentsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        // Convertir resource a array si es necesario
        $resourceData = $this->resource;
        if (is_object($resourceData)) {
            $resourceData = json_decode(json_encode($resourceData), true);
        }

        // Mapear campos de SQL Server a la estructura esperada
        return [
            'id' => (int) ($resourceData['ID'] ?? $resourceData['id'] ?? 0),
            'date' => $resourceData['Fecha'] ?? $resourceData['date'] ?? null,
            'expirationDate' => $resourceData['FechaPrimerVencimiento'] ?? $resourceData['expirationDate'] ?? null,
            'socialReason' => (string) ($resourceData['RazonSocial'] ?? $resourceData['socialReason'] ?? ''),
            'number' => (string) ($resourceData['Numero'] ?? $resourceData['number'] ?? ''),
            'currencySymbol' => (string) ($resourceData['Currency'] ?? $resourceData['currencySymbol'] ?? $resourceData['curencySymbol'] ?? ''),
            'totalAmount' => (float) ($resourceData['ImporteTotalNeto'] ?? $resourceData['totalAmount'] ?? 0),
        ];
    }
}


