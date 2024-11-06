<?php

namespace App\Http\Resources;

use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Http\Resources\Collection\ReceiptDetailCollection;
use App\Http\Resources\Collection\ReceiptTaxesCollection;
use App\Models\Usuario;
use App\Repositories\Mssql\CollectionDetailRepository;
use App\Repositories\Mssql\CollectionPaymentMethodRepository;
use App\Repositories\Mssql\UserConfigRepository;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class NewReceiptResource extends JsonResource
{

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

        $userConfig = resolve(UserConfigRepository::class);
        $roundPrecision = $userConfig->getQuantityDecimals();

        $factory->setItems($request->input('items', []));
        $factory->setTaxes($request->input('taxes', []));

        return [
            'receiptId' => $this->IDComprobante,
            'userId' => $this->IDUsuario,
            'type' => $this->Tipo,
            'number' => $this->Numero,
            'recipientType' => $this->TipoDestinatario,
            'receiptDate' => $this->FechaComprobante,
            'expirationDate' => $this->FechaVencimiento,
            'mode' => $this->Modo,
            'totalNetAmount' => number_format($this->ImporteTotalNeto, $roundPrecision, '.', ''),
            'totalGrossAmount' => number_format($this->ImporteTotalBruto, $roundPrecision, '.', ''),
            'person' => [
                'fantasyName' => $this->person->NombreFantasia ?? '',
                'socialReason' => $this->person->RazonSocial,
                'documentType' => $this->TipoDocumento,
                'documentNumber' => $this->NroDocumento,
                'phone' => $this->person->Telefono,
                'address' => $this->person->Domicilio,
                'vatCondition' => $this->person->CondicionIva,
                'email' => $this->person->Email,
                'emailsEnvioFc' => $this->person->EmailsEnvioFc,
                'country' => [
                    'name' => $this->person->country->Nombre,
                    'countryId' => (int)$this->person->IDPais,
                ],
                'state' => [
                    'name' => $this->person->province->Nombre,
                    'stateId' => (int)$this->person->IDProvincia,
                ],
                'city' => [
                    'name' => $this->person->city->Nombre,
                    'cityId' => (int)$this->person->IDCiudad,
                ],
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
                'name' => $this->saleCondition->Nombre,
                'status' => $this->saleCondition->Activa,
                'createdAt' => $this->saleCondition->FechaAlta,
                'type' => $this->saleCondition->Tipo,
            ],
            'associatedReceiptId' => $this->IDComprobanteAsociado,
            'seller' => [
                'sellerId' => $this->IDVendedor,
                'name' => $this->seller?->RazonSocial,
                'email' => $this->seller?->Email,
            ],
            'salesOrder' => [
                'id' => $this->IDOrdenVenta,
                'number' => $this->saleOrder?->NroOrden,
            ],
            'additionalUser' => [
                'additionalUserId' => $this->IDUsuarioAdicional,
                'name' => $this->additionalUser?->RazonSocial,
                'email' => $this->additionalUser?->Email,
            ],
            'inventory' => [
                'inventoryId' => $this->inventory?->IDInventario,
                'name' => $this->inventory ? strtoupper($this->inventory->Nombre) : null,
            ],
            'exchangeRate' => $this->TipoDeCambio,
            'caeDate' => $this->FechaCAE,
            'subTotal' => number_format($factory->getSubTotal(), $roundPrecision, '.', ''),
            'subTotalWithVat' => number_format($factory->getSubTotalWithVAT(), $roundPrecision, '.', ''),
            'vat' => number_format($factory->getVat(), $roundPrecision, '.', ''),
            'perceptionIIBB' => number_format($factory->getPerceptionIIBB(), $roundPrecision, '.', ''),
            'perceptionVAT' => number_format($factory->getVATPerception(), $roundPrecision, '.', ''),
            'perceptionIvaRG5329_15' => number_format($factory->getPerceptionIvaRG5329_15(), $roundPrecision, '.', ''),
            'perceptionIvaRG5329_3' => number_format($factory->getPerceptionIvaRG5329_3(), $roundPrecision, '.', ''),
            'totalTaxes' => number_format($factory->getTotalTaxes(), $roundPrecision, '.', ''),
            'total' => number_format($factory->getTotal(), $roundPrecision, '.', ''),
            'items' => new ReceiptDetailCollection($this->receiptDetails),
            'taxes' => new ReceiptTaxesCollection($this->receiptTaxes),
            'appliedIn' => $this->getAppliedIn(),
            'createdBy' => $this->UsuarioAlta,
            'createdAt' => $this->FechaAlta,
            'updatedBy' => $this->UsuarioModifica,
            'updatedAt' => $this->FechaModificacion,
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
