<?php

namespace App\Http\Resources;

use App\Domain\DTO\VATCalculator;
use App\Domain\Strategy\ReceiptStrategyFactory;
use App\Enums\ReceiptStatusEnum;
use App\Enums\ReceiptTypeEnum;
use App\Http\Resources\Collection\ReceiptDetailCollection;
use App\Http\Resources\Collection\ReceiptTaxesCollection;
use App\Models\Scopes\UserScope;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\CollectionDetailRepository;
use App\Repositories\Mssql\CollectionPaymentMethodRepository;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ReceiptResource extends JsonResource
{
    public function __construct(
        $resource,
        private readonly Usuario $user,
        private readonly string $email,
        private readonly string $country,
        private readonly bool $isFromCollection = false,
    )
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request): array|\JsonSerializable|\Illuminate\Contracts\Support\Arrayable
    {
        $resource = $this->mapResource(array_merge(
            $this->map(),
            $this->relationsMap(),
        ))->merge([
            "associatedReceiptId" => $this->IDComprobanteAsociado ? (int) $this->IDComprobanteAsociado : null,
            "hasAssociatedCollection" => resolve(CollectionDetailRepository::class)->hasAssociatedCharges($this->IDComprobante),
            ...$this->constructReceiptResource($request),
        ]);
        return $resource->toArray();
    }

    private function mapResource(array $map)
    {
        $resource = collect([]);
        foreach ($map as $key => $value) {

            if (!is_array($value)) {
                $resource->put($value, $this->{$key});
            } elseif (empty($this->getRelation($key))) {
                $resource->put($key, null);
            } else {
                $resource->put($key, $this->mapRelations(collect([]), $value, $key, $this->resource));
            }
        }

        return $resource;
    }

    private function mapRelations(Collection $resource, array $relation, string $key, $entity): Collection
    {
        foreach ($relation as $relationKey => $relationValue) {
            if (!is_array($relationValue)) {
                $resource->put($relationValue, $entity->getRelation($key)->$relationKey);
            } elseif (!array_key_exists($relationKey, $entity->getRelation($key)->getRelations())) {
                $resource->put($relationKey, null);
            } else {
                $resource->put(
                    $relationKey,
                    $this->mapRelations(collect([]), $relationValue, $relationKey, $entity->getRelation($key))
                );
            }
        }
        return $resource;
    }

    private function map()
    {
        $map = require(app_path("Validations/receipt.php"));

        if(JWTAuth::country() == 'cl' || JWTAuth::country() == 'uy'){
            return array_merge(  $map['map'], $map['cl-uy'] ?? []);
        }
        return $map['map'] ?? [];
    }

    private function relationsMap(): array
    {
        $map = require(app_path("Validations/receipt.php"));
        if ($this->isFromCollection) {
            $map['relations'] = Arr::except($map['relations'], [
                'receiptDetails',
                'receiptTaxes',
                'inventory',
                'saleCondition',
                'additionalUser',
                'saleOrder',
                'associatedReceipt',
                'person.country',
                'person.province',
                'person.city',
            ]);
        }
        return $map['relations'] ?? [];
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

            if ($items->isNotEmpty()) {
                foreach ($items as $item) {
                    $rc = $this->buildRcString($item);
                    if (!str_contains($appliedIn, $rc)) {
                        $appliedIn .= ", " . $rc;
                    }
                }
            }
        }

        return $appliedIn;
    }

    private function buildRcString($item): ?string
    {
        $pointOfSale = str_pad($item->collection->salesPoint->Punto, 4, '0', STR_PAD_LEFT);
        $number = str_pad($item->collection->Numero, 8, '0', STR_PAD_LEFT);
        return "RC " . $pointOfSale . "-" . $number;
    }

    private function constructReceiptResource(Request $request): array
    {
        if ($this->isFromCollection) {
            return [
                "currencyCode" => $this->currency->currencybase->CodigoMoneda,
            ];
        }

        $factory = ReceiptStrategyFactory::create(
            $this->user,
            $this->email,
            $this->country,
        );
        $factory->setVatCalculator(new VATCalculator);
        $factory->setItems($request->input('items', $this->receiptDetails->toArray()));
        $factory->setTaxes($request->input('taxes', $this->receiptTaxes->toArray()));

        $seller = $this->seller()->withoutGlobalScope(UserScope::class)->first();

        $attributes = null;
        if ($this->Atributos) {
            $attributes = json_decode($this->fixJsonString($this->Atributos), true);
        }

        return [
            'status' => ReceiptStatusEnum::validateTransition($this->country, $this->resource->toArray()),
            "exchangeRate" => (float)$this->TipoDeCambio,
            "balance" => round((float)$this->Saldo, 2),
            "totalNetAmount" => round($this->ImporteTotalNeto, 2),
            "totalGrossAmount" => round($this->ImporteTotalBruto - $factory->getNonTaxableAmount(), 2),
            "nonTaxableAmount" => round($factory->getNonTaxableAmount(), 2),
            "attributes" => $attributes,
            "canceledReceipt" => $this->getCanceledReceipt(),
            'seller' => [
                'sellerId' => $this->IDVendedor,
                'email' => $seller?->Email,
            ],
            "currency" => [
                "symbol" => $this->currency->currencybase->CodigoMoneda,
                "description" => $this->currency->currencybase->Descripcion,
            ],
            'items' => new ReceiptDetailCollection($this->receiptDetails),
            'taxes' => new ReceiptTaxesCollection($this->receiptTaxes),
            'appliedIn' => $this->getAppliedIn(),
            'subTotal' => round($factory->getSubTotal(), 2),
            'subTotalWithVat' => round($factory->getSubTotalWithVAT(), 2),
            'totalIva' => round($factory->getVat(), 2),
            'perceptionIIBB' => round($factory->getPerceptionIIBB(), 2),
            'perceptionIva' => round($factory->getVATPerception(), 2),
            'perceptionIvaRG5329_15' => round($factory->getPerceptionIvaRG5329_15(), 2),
            'perceptionIvaRG5329_3' => round($factory->getPerceptionIvaRG5329_3(), 2),
            'totalTaxes' => round($factory->getTotalTaxes(), 2),
            'total' => round($factory->getTotal(), 2),
        ];
    }

    private function fixJsonString(string $jsonString): string
    {
        $patterns = [
            '/([\{\s,])(\w+)(:)/' => '$1"$2"$3',
            '/:([^:]+)([\},])/U' => ':$1$2'
        ];
        foreach ($patterns as $pattern => $replacement) {
            $jsonString = preg_replace($pattern, $replacement, $jsonString);
        }
        return $jsonString;
    }

    private function getCanceledReceipt(): ?string
    {
        $with = match ($this->country) {
            'ar' => ['salePoint'],
            'cl', 'uy' => [],
        };
        $receipt = ReceiptTypeEnum::isCreditNote($this->Tipo) || ReceiptTypeEnum::isDebitNote($this->Tipo)
            ? resolve(ReceiptRepository::class)->getReceiptsById($this->IDComprobanteAsociado, $with)
            : resolve(ReceiptRepository::class)->getAssociatedReceipt($this->IDComprobante, $with);

        switch ($this->country) {
            case "ar":
                if ($receipt) {
                    $point = str_pad($receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT);
                    $number = str_pad($receipt->Numero, 8, '0', STR_PAD_LEFT);
                    return "{$receipt->Tipo} {$point}-{$number}";
                }
                break;

            case "cl":
            case "uy":
                if ($receipt) {
                    $number = str_pad($receipt->Numero, 10, '0', STR_PAD_LEFT);
                    return "{$receipt->Tipo} {$number}";
                }
                break;
        }

        return null;
    }
}