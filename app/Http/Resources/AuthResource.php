<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Facades\App\Http\Helper\PhoneHelper;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {   
        $now = Carbon::createMidnightDate();
        
        $parent = $this->principal()->with(['plan', 'plan.plan', 'rounding'])->first();
    
        $parentPayload = [
        ];
        
        $aditionalPayload = [
            'VenderSinStock' => $this->VenderSinStock,
            'ExentoIIBB' => $this->ExentoIIBB,
            'EsAgentePercepcionIVA' => $this->EsAgentePercepcionIVA,
            'EsAgentePercepcionIIBB' => $this->EsAgentePercepcionIIBB,
            'EsAgenteRetencion' => $this->EsAgenteRetencion,
            'IDJurisdiccion' => $this->IDJurisdiccion,
            'VencimientoCobroFactura' => $this->config()->where("Nombre", "VencimientoCobroFactura")->first()?->Valor ?? null,
            'FechaLimiteCarga' => $this->FechaLimiteCarga,
            'FechaCierreContable' => $this->FechaCierreContable,
        ];

        $originalPayload = [
            'ivaCondition' => $this->CondicionIva,
            'preferenceRounding' => $this?->rounding->Numero,
            'amountRounding' => $this->config()->where("Nombre", "CantidadDecimalesImporte")->first()?->Valor ?? 2,
            'stockRounding' => $this->config()->where("Nombre", "CantidadDecimalesStock")->first()?->Valor ?? 2,
            'useFinalPriceWithIva' => $this->UsaPrecioFinalConIVA,
            'withBudgetIva' => $this->config()->where("Nombre", "IVAPresup")->first() ?->Valor ?? false
        ];
    
        return [
            ...$originalPayload, 
            ...$aditionalPayload,
            ...$parentPayload
        ];
    }
}
