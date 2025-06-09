<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class AddinResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'Title' => $this->Titulo,
            'AddinId' => $this->IDAddin,
            'PlanEndDate' => Carbon::parse($this->FechaHasta)->format('d/m/Y'),
            'Count' => $this->Cantidad,
            'Status' => $this->Activo
        ];
    }
}