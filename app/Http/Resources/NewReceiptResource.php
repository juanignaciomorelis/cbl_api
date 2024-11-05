<?php

namespace App\Http\Resources;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Http\Resources\Collection\ReceiptDetailCollection;
use App\Http\Resources\Collection\ReceiptTaxesCollection;
use App\Models\Usuario;
use App\Repositories\Mssql\CollectionDetailRepository;
use App\Repositories\Mssql\CollectionPaymentMethodRepository;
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

        return [
            'receiptId' => $this->IDComprobante,
            'userId' => $this->IDUsuario,
            'type' => $this->Tipo,
            'number' => $this->Numero,
            'recipientType' => $this->TipoDestinatario,
            'receiptDate' => $this->FechaComprobante->format('d/m/Y'),
            'expirationDate' => $this->FechaVencimiento->format('d/m/Y'),
            'mode' => $this->Modo,
            'totalNetAmount' => number_format($this->ImporteTotalNeto, self::ROUND_PRECISION, '.', ''),
            'totalGrossAmount' => number_format($this->ImporteTotalBruto, self::ROUND_PRECISION, '.', ''),
            'person' => [
                'fantasyName' => $this->person->NombreFantasia,
                'socialReason' => $this->person->RazonSocial,
                'documentType' => $this->TipoDocumento,
                'documentNumber' => $this->NroDocumento,
                'phone' => $this->person->Telefono,
                'address' => $this->person->Domicilio,
                'vatCondition' => $this->person->CondicionIva,
            ],
            'salePoint' => [
                'point' => $this->salePoint->Punto,
            ],
            'currency' => [
                'symbol' => $this->currency->currencybase->CodigoMoneda,
                'description' => $this->currency->currencybase->Descripcion,
            ],
            'saleCondition' => [
                'paymentMethod' => $this->saleCondition->FormaDePago,
                'automaticCollection' => $this->saleCondition->CobranzaAutomatica,
                'default' => $this->saleCondition->PorDefecto,
            ],
            'associatedReceiptId' => $this->IDComprobanteAsociado,
            'seller' => $this->whenLoaded('seller', function () {
                return [
                    'id' => $this->IDVendedor,
                    'name' => $this->seller->RazonSocial,
                    'email' => $this->seller->Email,
                ];
            }),
            'saleOrder' => $this->whenLoaded('saleOrder', function () {
                return [
                    'id' => $this->IDOrdenVenta,
                    'number' => $this->saleOrder->Numero,
                ];
            }),
            'additionalUser' => $this->whenLoaded('additionalUser', function () {
                return [
                    'id' => $this->IDUsuarioAdicional,
                    'name' => $this->additionalUser->RazonSocial,
                    'email' => $this->additionalUser->Email,
                ];
            }),
            'inventory' => $this->whenLoaded('inventory', function () {
                return [
                    'id' => $this->inventory->IDInventario,
                    'name' => strtoupper($this->inventory->Nombre),
                ];
            }),
            'caeDate' => $this->FechaCAE?->format('d/m/Y'),
            'subTotal' => number_format($factory->getSubTotal(), self::ROUND_PRECISION, '.', ''),
            'subTotalWithVat' => number_format($factory->getSubTotalWithVAT(), self::ROUND_PRECISION, '.', ''),
            'vat' => number_format($factory->getVat(), self::ROUND_PRECISION, '.', ''),
            'perceptionIIBB' => number_format($factory->getPerceptionIIBB(), self::ROUND_PRECISION, '.', ''),
            'perceptionVAT' => number_format($factory->getVATPerception(), self::ROUND_PRECISION, '.', ''),
            'perceptionIvaRG5329_15' => number_format($factory->getPerceptionIvaRG5329_15(), self::ROUND_PRECISION, '.', ''),
            'perceptionIvaRG5329_3' => number_format($factory->getPerceptionIvaRG5329_3(), self::ROUND_PRECISION, '.', ''),
            'totalTaxes' => number_format($factory->getTotalTaxes(), self::ROUND_PRECISION, '.', ''),
            'total' => number_format($factory->getTotal(), self::ROUND_PRECISION, '.', ''),
            'balance' => number_format($this->Saldo, self::ROUND_PRECISION, '.', ''),
            'items' => new ReceiptDetailCollection($this->receiptDetails),
            'taxes' => new ReceiptTaxesCollection($this->receiptTaxes),
            'appliedIn' => $this->getAppliedIn(),
            'createdBy' => $this->UsuarioAlta,
            'createdAt' => $this->FechaAlta->format('d/m/Y H:i:s'),
            'updatedBy' => $this->UsuarioModifica,
            'updatedAt' => $this->FechaModificacion?->format('d/m/Y H:i:s'),
        ];
    }

    private function getAppliedIn(): string
    {
        if ($this->Saldo == $this->ImporteTotalNeto) {
            return '';
        }

        $appliedIds = $this->collectApplied();

        if ($appliedIds !== '') {
            $appliedIds = ltrim($appliedIds, ', ');
        }

        return $appliedIds;
    }

    private function collectApplied(): string
    {
        $appliedIn = '';
        $repositories = [
            resolve(CollectionDetailRepository::class),
            resolve(CollectionPaymentMethodRepository::class)
        ];

        foreach ($repositories as $repository) {
            $items = $repository->getAll($this->IDComprobante, $this->IDUsuario);

            foreach ($items as $item) {
                $rc = $this->buildRcString($item);
                if (!str_contains($appliedIn, $rc)) {
                    $appliedIn .= ", " . $rc;
                }
            }
        }

        return $appliedIn;
    }

    private function buildRcString($item): string
    {
        $pointOfSale = str_pad($item->collection->PuntosDeVenta->Punto, 4, '0', STR_PAD_LEFT);
        $number = str_pad($item->collection->Numero, 8, '0', STR_PAD_LEFT);
        return "RC " . $pointOfSale . "-" . $number;
    }
}
