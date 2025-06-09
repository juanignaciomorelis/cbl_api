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
            'Title' => (string)$this->Titulo ?? '',
            'AddinId' => (int)$this->IDAddin ?? '',
            'PlanEndDate' => (string)Carbon::parse($this->FechaHasta)->format('d/m/Y') ?? '',
            'Count' => (int)$this->Cantidad ?? 0,
            'Status' => (bool)$this->Activo ?? false
        ];
    }
}