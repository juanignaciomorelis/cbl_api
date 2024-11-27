<?php

namespace App\Http\Resources;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Http\Resources\Collection\ReceiptDetailCollection;
use App\Http\Resources\Collection\ReceiptTaxesCollection;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class NewReceiptResource extends JsonResource
{

    private const ROUND_PRECISION = 2;

    public function __construct(
        $resource,
        private readonly Usuario $user,
        private readonly string $email,
        private readonly string $country,
        private readonly Carbon $planEndDate,
    )
    {
        parent::__construct($resource);
    }

    public function toArray($request): array|\JsonSerializable|\Illuminate\Contracts\Support\Arrayable
    {
        $factory = ReceiptStrategyFactory::create(
            $this->user,
            $this->email,
            $this->country,
            $this->planEndDate,
        );

        $factory->setItems($request->input('items', []));
        $factory->setTaxes($request->input('taxes', []));

        $response =  [
            'id' => $this->IDComprobante,
            'user_id' => $this->IDUsuario,
            'type' => $this->Tipo,
            'number' => $this->Numero,
            'recipient_type' => $this->TipoDestinatario,
            'receipt_date' => $this->FechaComprobante->format('d/m/Y'),
            'expiration_date' => $this->FechaVencimiento->format('d/m/Y'),
            'mode' => $this->Modo,
            'total_net_amount' => number_format($this->ImporteTotalNeto, self::ROUND_PRECISION, '.', ''),
            'total_gross_amount' => number_format($this->ImporteTotalBruto, self::ROUND_PRECISION, '.', ''),
            'person' => [
                'fantasy_name' => $this->person->NombreFantasia,
                'social_reason' => $this->person->RazonSocial,
                'document_type' => $this->TipoDocumento,
                'document_number' => $this->NroDocumento,
                'phone' => $this->person->Telefono,
            ],
            'sale_point' => [
                'point' => $this->salePoint->Punto,
            ],
            'currency' => [
                'symbol' => $this->currency->currencybase->CodigoMoneda,
                'description' => $this->currency->currencybase->Descripcion,
            ],
            'sale_condition' => [
                'automatic_collection' => $this->saleCondition->CobranzaAutomatica,
                'default' => $this->saleCondition->PorDefecto,
            ],
            'associated_receipt_id' => $this->IDComprobanteAsociado,
            'seller' => $this->whenLoaded('seller', function () {
                return [
                    'id' => $this->IDVendedor,
                    'name' => $this->seller->RazonSocial,
                    'email' => $this->seller->Email,
                ];
            }),
            'sale_order' => $this->whenLoaded('saleOrder', function () {
                return [
                    'id' => $this->IDOrdenVenta,
                    'number' => $this->saleOrder->Numero,
                ];
            }),
            'additional_user' => $this->whenLoaded('additionalUser', function () {
                return [
                    'id' => $this->IDUsuarioAdicional,
                    'name' => $this->additionalUser->RazonSocial,
                    'email' => $this->additionalUser->Email,
                ];
            }),
            'sub_total' => number_format($factory->getSubTotal(), self::ROUND_PRECISION, '.', ''),
            'sub_total_with_vat' => number_format($factory->getSubTotalWithVAT(), self::ROUND_PRECISION, '.', ''),
            'vat' => number_format($factory->getVat(), self::ROUND_PRECISION, '.', ''),
            'perceptionIIBB' => number_format($factory->getPerceptionIIBB(), self::ROUND_PRECISION, '.', ''),
            'perceptionVAT' => number_format($factory->getVATPerception(), self::ROUND_PRECISION, '.', ''),
            'perception_iva_RG5329_15' => number_format($factory->getPerceptionIvaRG5329_15(), self::ROUND_PRECISION, '.', ''),
            'perception_iva_RG5329_3' => number_format($factory->getPerceptionIvaRG5329_3(), self::ROUND_PRECISION, '.', ''),
            'total_taxes' => number_format($factory->getTotalTaxes(), self::ROUND_PRECISION, '.', ''),
            'total' => number_format($factory->getTotal(), self::ROUND_PRECISION, '.', ''),
            'items' => new ReceiptDetailCollection($this->receiptDetails),
            'taxes' => new ReceiptTaxesCollection($this->receiptTaxes),
            'created_by' => $this->UsuarioAlta,
            'created_at' => $this->FechaAlta->format('d/m/Y H:i:s'),
            'updated_at' => $this->transformUpdatedAt(),
            'updated_by' => $this->transformUpdatedBy(),
        ];

        return array_filter($response, function ($value) {
            return !is_null($value);
        });
    }

    private function transformUpdatedAt()
    {
        return $this->whenNotNull($this->UsuarioModifica, fn() => $this->FechaModificacion);
    }

    private function transformUpdatedBy()
    {
        return $this->whenNotNull($this->UsuarioModifica, fn() => $this->UsuarioModifica);
    }
}
