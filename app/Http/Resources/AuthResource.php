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
        $plan = $this?->plan ?? $this->principal()->with(['plan', 'plan.plan'])->first()->plan; 
        $multiCurrency = $this->currencies()->get()->count() > 1 ? true : false;
        $phone = $this->Telefono != null ? $this->Telefono : ($this?->usuario?->Telefono ? $this->usuario->Telefono : $this->principal()->first()->Telefono);
        
        $parentPayload = [
            'parentId' => $this->IDUsuarioPadre
        ];
        
        $aditionalPayload = [
            'additionalId' => JWTAuth::decode()->additional_id,
            'isAdditional' => JWTAuth::decode()->is_additional,
            'signUpDate' => JWTAuth::decode()->sign_up_date,
        ];

        $originalPayload = [
            'userId' => $this->IDUsuario,
            'businessName' => $this->RazonSocial,
            'cuit' => $this?->CUIT,
            'logo' => $this?->Logo,
            'planId' => $plan->plan->IDPlan,
            'planName' => $plan->plan->Nombre,
            'accountPlan' => $plan->plan->Nombre === "Full" && $this->UsaPlanCorporativo ? true : false,
            'planDaysExpired' => Carbon::create($plan->FechaFinPlan)->diffInDays($now),
            'annualPlan' => (bool) $plan->PagoAnual,
            'email' => JWTAuth::emailJwt() === $this->Email ? $this->Email : JWTAuth::emailJwt(),
            'phone' => PhoneHelper::phoneParsed($phone) ? PhoneHelper::phoneParsed($phone) : null,
            'promotionCode' => $this->CodigoPromo,
            'parentId' => null,
            'userType' => $this?->Tipo ?? "A",
            'planExpireAt' => $plan->FechaFinPlan,
            'automaticDebit' => (bool) $this->TieneDebitoAutomatico,
            'country' => config("countries.name_reverse.{$this->Pais}"),
            'multiCurrency' => $multiCurrency,
            'ivaCondition' => $this->CondicionIva,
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
