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
            'sellWithOutStock' => $this->VenderSinStock,
            'costCenter' => $this->UsaDivNegocio,
            'exemptIIBB' => $this->ExentoIIBB,
            'taxCollectionAgentIVA' => $this->EsAgentePercepcionIVA,
            'taxCollectionAgentIIBB' => $this->EsAgentePercepcionIIBB,
            'taxWithholdingAgent' => $this->EsAgenteRetencion,
            'IIBBJurisdictions' => $this->IDJurisdiccion,
            'invoiceCollectionDueDates' => $this->config()->where("Nombre", "VencimientoCobroFactura")->first()?->Valor ?? null,
            'dateOfLoadRestriction' => $this->FechaLimiteCarga,
            'fiscalYearEndDate' => $this->FechaCierreContable,
            'hasEInvoice' => $this->TieneFacturaElectronica ? true : false,
        ];

        $rawWithBudgetIva = $this->config()->where("Nombre", "IVAPresup")->first()?->Valor;
        $withBudgetIva = $rawWithBudgetIva === true
            || $rawWithBudgetIva === 1
            || $rawWithBudgetIva === '1'
            || $rawWithBudgetIva === 'true';

        $originalPayload = [
            'ivaCondition' => $this->CondicionIva,
            'preferenceRounding' => $this?->rounding->Numero,
            'amountRounding' => $this->config()->where("Nombre", "CantidadDecimalesImporte")->first()?->Valor ?? 2,
            'stockRounding' => $this->config()->where("Nombre", "CantidadDecimalesStock")->first()?->Valor ?? 2,
            'useFinalPriceWithIva' => $this->UsaPrecioFinalConIVA,
            'withBudgetIva' => $withBudgetIva,
        ];
    
        return [
            ...$originalPayload, 
            ...$aditionalPayload,
            ...$parentPayload
        ];
    }
}