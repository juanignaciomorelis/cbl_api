<?php

namespace App\Domain\Validation\Ar;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Enums\ReceiptTypeEnum;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Rules\DecimalValidation;
use App\Rules\Receipt\ValidateConceptParentRule;
use App\Rules\Receipt\ValidateStockRule;
use App\Rules\StrictNumeric;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceiptDetailValidationStrategy implements ReceiptValidationInterface
{

    public function __construct(
        private readonly Usuario $user,
        private readonly int $unitPriceDecimalPlaces,
        private readonly int $stockDecimalPlaces
    )
    {
    }

    public function getRules(array $data = []): array
    {
        $minValue = $this->stockDecimalPlaces == 0 ? 1 : 1 / (10 ** $this->stockDecimalPlaces);
        return [
            "items" => [
                "required",
                "array",
            ],
            "items.*.id" => [
                "nullable",
                'min:1',
                'bail',
                "integer",
                Rule::exists('ComprobantesDetalle', 'IDDetalle')->where('IDUsuario', $this->user->IDUsuario),
            ],
            "items.*.receiptId" => [
                "nullable",
                'min:1',
                'bail',
                "integer",
                Rule::exists('Comprobantes', 'IDComprobante')->where('IDUsuario', $this->user->IDUsuario),
            ],
            "items.*.total" => [
                "required",
                "numeric",
                "min:{$minValue}",
                new DecimalValidation($this->stockDecimalPlaces),
                new StrictNumeric,
            ],
            "items.*.concept" => [
                "required",
                "string",
            ],
            "items.*.unitPrice" => [
                "required",
                "numeric",
                "decimal:0,{$this->unitPriceDecimalPlaces}",
                new StrictNumeric
            ],
            "items.*.iva" => [
                "required",
                "numeric",
                new StrictNumeric,
                'decimal:0,2',
                Rule::in(config('iva.ar')),
            ],
            "items.*.bonus" => [
                "nullable",
                "numeric",
                new StrictNumeric,
                'decimal:0,2',
            ],
            "items.*.conceptId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Conceptos', 'IDConcepto')
                    ->where('Estado', 'A')
                    ->where('IDUsuario', $this->user->IDUsuario),
                new ValidateConceptParentRule,
                new ValidateStockRule($data),
            ],
            "items.*.subscriptionId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Abonos', 'IDAbono')->where('IDUsuario', $this->user->IDUsuario),
            ],
            "items.*.accountPlanId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::requiredIf(JWTAuth::accountPlan()),
                Rule::exists('PlanDeCuentas', 'IDPlanDeCuenta')->where('IDUsuario', $this->user->IDUsuario),
            ],
            "items.*.currencyId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Monedas', 'IDMoneda')
                    ->where('IDUsuario', $this->user->IDUsuario)
                    ->where('Activa', 1),
            ],
            "items.*.categoryId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Categorias', 'IDCategoria')
                    ->whereNotNull('IDPadre')
                    ->where('IDUsuario', $this->user->IDUsuario),
            ],
            "items.*.inventoryId" => [
                "nullable",
                "integer",
                'min:1',
                'bail',
                Rule::exists('Inventarios', 'IDInventario')->where('Activo', 1),
            ],
        ];
    }

    public function getMessages(): array
    {
        return [
            'items.required' => 'Tenés que ingresar al menos un detalle.',
            'items.array' => 'El campo :attribute tiene que ser un arreglo.',
            'items.*.id.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.id.exists' => 'El campo :attribute no existe.',
            'items.*.receiptId.required' => 'Tenés que ingresar el :attribute.',
            'items.*.receiptId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.receiptId.exists' => 'El campo :attribute no existe.',
            'items.*.total.required' => 'Tenés que ingresar el :attribute.',
            'items.*.total.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.concept.string' => 'El campo :attribute tiene que ser una cadena de texto.',
            'items.*.unitPrice.required' => 'Tenés que ingresar el :attribute.',
            'items.*.unitPrice.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.iva.required' => 'Tenés que ingresar el :attribute.',
            'items.*.iva.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.bonus.numeric' => 'El campo :attribute tiene que ser un número.',
            'items.*.conceptId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.conceptId.exists' => 'El campo :attribute no existe.',
            'items.*.conceptId.App\\Rules\\Receipt\\ValidateConceptParentRule' => 'El :attribute no puede ser un concepto padre.',
            'items.*.subscriptionId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.subscriptionId.exists' => 'El campo :attribute no existe.',
            'items.*.accountPlanId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.accountPlanId.exists' => 'El campo :attribute no existe.',
            'items.*.currencyId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.currencyId.exists' => 'El campo :attribute no existe.',
            'items.*.categoryId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.categoryId.exists' => 'El campo :attribute no existe.',
            'items.*.inventoryId.integer' => 'El campo :attribute tiene que ser un número entero.',
            'items.*.inventoryId.exists' => 'El campo :attribute no existe.',
        ];
    }

    public function getAttributes(): array
    {
        return [
            'items.*.id' => 'ID del detalle',
            'items.*.receiptId' => 'ID del comprobante',
            'items.*.total' => 'cantidad',
            'items.*.concept' => 'concepto',
            'items.*.unitPrice' => 'precio unitario',
            'items.*.iva' => 'IVA',
            'items.*.bonus' => 'bonificación',
            'items.*.conceptId' => 'ID del concepto',
            'items.*.subscriptionId' => 'ID del abono',
            'items.*.accountPlanId' => 'ID del plan de cuenta',
            'items.*.currencyId' => 'ID de la moneda',
            'items.*.categoryId' => 'ID de la categoría',
            'items.*.inventoryId' => 'ID del inventario',
        ];
    }

    public function validateUserReceiptType(ReceiptTypeEnum $type): bool
    {
        return true;
    }

    public function prepareForValidation(FormRequest $request): void
    {
        $request->merge([
            'items' => array_map(function ($item) {

                if (is_string($item['iva'] ?? null)) {
                    $item['iva'] = (float) str_replace(',', '.', $item['iva']);
                }

                if (is_string($item['bonus'] ?? null)) {
                    $item['bonus'] = (float) str_replace(',', '.', $item['bonus']);
                }

                if (is_string($item['total'] ?? null)) {
                    $item['total'] = (float) $item['total'];
                }

                if (is_string($item['unitPrice'] ?? null)) {
                    $item['unitPrice'] = (float) str_replace(',', '.', $item['unitPrice']);
                }

                if (isset($item['unitPrice'])) {
                    $parts = explode('.', (string) $item['unitPrice']);
                    $decimalPart = $parts[1] ?? '';
                    $decimalCount = strlen($decimalPart);

                    if ($decimalCount > $this->unitPriceDecimalPlaces) {
                        $item['unitPrice'] = round($item['unitPrice'], $this->unitPriceDecimalPlaces);
                    }
                }

                if (isset($item['conceptId']) && $item['conceptId'] === 0) {
                    $item['conceptId'] = null;
                }

                if (isset($item['subscriptionId']) && $item['subscriptionId'] === 0) {
                    $item['subscriptionId'] = null;
                }

                if (isset($item['accountPlanId']) && $item['accountPlanId'] === 0) {
                    $item['accountPlanId'] = null;
                }

                if (isset($item['categoryId']) && $item['categoryId'] === 0) {
                    $item['categoryId'] = null;
                }

                if (isset($item['currencyId']) && $item['currencyId'] === 0) {
                    $item['currencyId'] = null;
                }

                if (isset($item['inventoryId']) && $item['inventoryId'] === 0) {
                    $item['inventoryId'] = null;
                }

                return $item;
            }, $request->input('items', [])),
        ]);
    }

    public function authorize(FormRequest $request): bool
    {
        return true;
    }

    public function passedValidation(FormRequest $request): void
    {
        // TODO: Implement passedValidation() method.
    }
}
