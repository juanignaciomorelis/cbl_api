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
        ];

        $originalPayload = [
            'preferenceRounding' => $parent?->rounding->Numero ?? $this?->usuario?->rounding->Numero ?? $this?->rounding->Numero,
            'amountRounding' => $this->config()->where("Nombre", "CantidadDecimalesImporte")->first() ?? 2,
            'stockRounding' => $this->config()->where("Nombre", "CantidadDecimalesStock")->first() ?? 2,
            'useFinalPriceWithIva' => $this->UsaPrecioFinalConIVA,

        ];
    
        return [
            ...$originalPayload, 
            ...$aditionalPayload,
            ...$parentPayload
        ];
    }
}
