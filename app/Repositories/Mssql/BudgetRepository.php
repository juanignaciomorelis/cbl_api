<?php

namespace App\Repositories\Mssql;

use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\Concept;
use App\Models\Currency;
use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BudgetRepository
{
    public function getBudgets($queryParams)
    {
        $query = Budget::with([
            'user',
            'seller',
            'currency',
            'currency.currencybase',
            'saleCondition',
            'person'
        ]);

        if (isset($queryParams['type']) && $queryParams['type'] == 'detailed') {
            $query->with([
                'budgetDetails.concept',
                'budgetDetails.currency.currencybase'
            ]);
        }

        $query->where('Presupuestos.IDUsuario', JWTAuth::id());

        if ($queryParams['status'] ?? null) $query->where('Presupuestos.Estado', $queryParams['status']);

        if ($queryParams['userRegister'] ?? null) $query->where('Presupuestos.UsuarioAlta', $queryParams['userRegister']);

        if ($queryParams['sellerId'] ?? null) $query->where('Presupuestos.IdVendedor', $queryParams['sellerId']);

        if(!($queryParams['toDate'] ?? null)) $queryParams['toDate'] = Carbon::now()->format('Y-m-d H:i:s');

        if (($queryParams['fromDate'] ?? null) && ($queryParams['toDate'] ?? null))
            $query->whereBetween('Presupuestos.FechaAlta', [$queryParams['fromDate'], $queryParams['toDate']]);

        if ($queryParams['dateValidity'] ?? null) $query->whereDate('Presupuestos.FechaValidez', '<=', $queryParams['dateValidity']);

        if (($queryParams['condition'] ?? null)) {
            $condition = str_replace('-', '', $queryParams['condition']);
            $query->where(fn($q) => $q->Where('Presupuestos.Numero', (integer)$condition)
                ->orWhereHas('person', fn($q) => $q->where('RazonSocial', 'like', "%{$queryParams['condition']}%")
                    ->orWhere('NroDocumento', $condition)
                    ->orWhere('NombreFantansia', 'like', "%{$queryParams['condition']}%")));
        }

        $query->orderBy('Presupuestos.Numero', 'DESC');
        $query->configQuery($queryParams);

        return $query;
    }

    public function getBudget($id)
    {
        return Budget::with([
            'user',
            'seller',
            'currency',
            'currency.currencybase',
            'saleCondition',
            'person',
            'person.city',
            'person.province',
            'person.country',
            'budgetDetails.concept.combo',
            'budgetDetails.concept.stock',
            'budgetDetails.currency',
            'budgetDetails.currency.currencybase'
        ])->find($id);
    }

    public function delete($id)
    {
        $budget = Budget::find($id);
        $budget->delete();
    }

    /**
     * @param $q
     * @return array|false
     */
    public function store($params)
    {
        try {
            DB::beginTransaction();
            $budget = Budget::create([
                "IDPersona" => $params["IDPersona"],
                "Numero" => $params["Numero"],
                "Nombre" => is_null($params["Nombre"]) ? '' : $params["Nombre"],
                "Descripcion" => $params["Descripcion"],
                "FechaAlta" => Carbon::createFromFormat('d/m/Y', $params["FechaAlta"]),
                "FechaValidez" => Carbon::createFromFormat('d/m/Y', $params["FechaValidez"]),
                "FormaDePago" => "",
                "Estado" => $params["Estado"],
                "Observaciones" => is_null($params["Observaciones"]) ? '' : $params["Observaciones"],
                "ImporteTotalNeto" => 0,
                "ImporteTotalBruto" => 0,
                "UsuarioAlta" => JWTAuth::emailJwt(),
                "UsuarioModifica" => null,
                "Tipo" => $params["Tipo"],
                "IDCondicionVenta" => $params["IDCondicionVenta"],
                "IDMoneda" => $params["IDMoneda"],
                "TipoDeCambio" => $params["TipoDeCambio"],
                "IdVendedor" => $params["IdVendedor"],
                "IDUsuario" => JWTAuth::id(),
            ]);
            $this->saveItems($params['items'], $budget);
            DB::commit();
            return ["id" => $budget->IDPresupuesto];
        } catch (\Exception $ex) {
            DB::rollBack();
            Log::info('storeBudget_code_error', [$ex->getMessage()]);
            return false;
        }
    }

    public function update($params, $id)
    {
        try {
            DB::beginTransaction();
            $budget = Budget::find($id);
            $budget->update([
                "IDPersona" => $params["IDPersona"],
                "Nombre" => is_null($params["Nombre"]) ? '' : $params["Nombre"],
                "Descripcion" => $params["Descripcion"],
                "FechaAlta" => Carbon::createFromFormat('d/m/Y', $params["FechaAlta"]),
                "FechaValidez" => Carbon::createFromFormat('d/m/Y', $params["FechaValidez"]),
                "Estado" => $params["Estado"],
                "Observaciones" => is_null($params["Observaciones"]) ? '' : $params["Observaciones"],
                "ImporteTotalNeto" => 0,
                "ImporteTotalBruto" => 0,
                "UsuarioModifica" => JWTAuth::emailJwt(),
                "Tipo" => $params["Tipo"],
                "IDCondicionVenta" => $params["IDCondicionVenta"],
                "IDMoneda" => $params["IDMoneda"],
                "TipoDeCambio" => $params["TipoDeCambio"],
                "IdVendedor" => $params["IdVendedor"],
                "IDUsuario" => JWTAuth::id(),
            ]);
            $this->saveItems($params['items'], $budget);
            DB::commit();
            return ["id" => $budget->IDPresupuesto];
        } catch (\Exception $ex) {
            DB::rollBack();
            Log::info('updateBudget_code_error', [$ex->getMessage()]);
            return false;
        }
    }

    private function saveItems($items, $budget)
    {
        $totalNetAmount = 0;
        $grossTotalAmount = 0;
        $useFinalPriceWithIva = (int) (JWTAuth::user()?->UsaPrecioFinalConIVA ?? 0);
        BudgetDetail::where('IDPresupuesto', $budget->IDPresupuesto)->delete();
        foreach ($items as $item) {
            $concept = Concept::find($item['IDConcepto']);
            $currencyConcept = null;
            $precioUnitarioOriginal = (float) $item['PrecioUnitario'];

            //Cambio de divisas si no hay cambios en el precio
            if (!is_null($item['IDConcepto'])) {
                //Moneda dif entre presupuesto e item se realiza la modif
                if ($budget->IDMoneda != $concept->IDMoneda) {
                    $currencyConcept = Currency::with('currencybase')->find($concept->IDMoneda);

                    //Conversion a tipo de cambio
                    if ($currencyConcept->currencybase->CodigoMoneda == 'U$S') { //De Dolar a Peso
                        $item['PrecioUnitario'] = $item['PrecioUnitario'] * $budget->TipoDeCambio;
                    } else { //De Peso a Dolar
                        $item['PrecioUnitario'] = $item['PrecioUnitario'] / $budget->TipoDeCambio;
                    }
                }
            }

            $cantidad = (float) $item['Cantidad'];
            $precioUnitario = (float) $item['PrecioUnitario'];
            $bonificacion = (float) $item['Bonificacion'];
            $iva = (float) $item['Iva'];
            $itemUseFinalPriceWithIva = (int) ($item['UseFinalPriceWithIva'] ?? $item['useFinalPriceWithIva'] ?? $useFinalPriceWithIva);
            $precioUnitarioPersist = $precioUnitario;

            if ($itemUseFinalPriceWithIva === 1) {
                // Flujo B: trabaja con precio final, pero persiste precio unitario neto (sin IVA).
                // El front no envía PrecioFinal.
                // Si el precio del item coincide con el del concepto (con tolerancia), usamos PrecioFinal del concepto
                // para evitar diferencias por redondeo. Si no coincide, respetamos edición manual del front.
                $precioFinal = $iva > 0 ? $precioUnitario * (1 + ($iva / 100)) : $precioUnitario;
                if ($concept) {
                    $conceptPrecioUnitarioOriginal = (float) $concept->PrecioUnitario;
                    $conceptPrecioFinal = (float) $concept->PrecioFinal;
                    $matchesConceptNetPrice = abs($precioUnitarioOriginal - $conceptPrecioUnitarioOriginal) <= 0.01;

                    if ($matchesConceptNetPrice) {
                        if ($budget->IDMoneda != $concept->IDMoneda) {
                            $currencyConcept = $currencyConcept ?: Currency::with('currencybase')->find($concept->IDMoneda);
                            $isUsdConcept = $currencyConcept->currencybase->CodigoMoneda == 'U$S';
                            $factor = (float) $budget->TipoDeCambio;
                            $conceptPrecioFinal = $isUsdConcept ? ($conceptPrecioFinal * $factor) : ($conceptPrecioFinal / $factor);
                        }
                        $precioFinal = $conceptPrecioFinal;
                    }
                }

                $precioBaseSinIva = $iva > 0 ? $precioFinal / (1 + ($iva / 100)) : $precioFinal;
                $precioBaseConBonif = $precioBaseSinIva - ($precioBaseSinIva * $bonificacion / 100);
                $netoItem = $cantidad * $precioBaseConBonif;
                $ivaItem = $netoItem * $iva / 100;
                $subtotalItem = $netoItem + $ivaItem;
                $precioUnitarioPersist = $precioBaseSinIva;
            } else {
                // Flujo A: el precio unitario viene sin IVA.
                $precioNetoConBonif = $precioUnitario - ($precioUnitario * $bonificacion / 100);
                $precioUnitarioConIva = $precioNetoConBonif + ($precioNetoConBonif * $iva / 100);
                $subtotalItem = $cantidad * $precioUnitarioConIva;
                $netoItem = $cantidad * $precioNetoConBonif;
                $ivaItem = $netoItem * $iva / 100;
            }

            $totalNetAmount += $subtotalItem;
            $grossTotalAmount += $netoItem;

            BudgetDetail::create([
                "IDPresupuesto" => $budget->IDPresupuesto,
                "Cantidad" => $item['Cantidad'],
                "Concepto" => $item['Concepto'],
                "PrecioUnitario" => $precioUnitarioPersist,
                "Iva" => $item['Iva'],
                "Bonificacion" => $item['Bonificacion'],
                "IDConcepto" => $item['IDConcepto'],
                "IDMoneda" => $concept ? $concept->IDMoneda : null,
                "IDTasaIva" => $item['IDTasaIva']
            ]);
        }
        $budget->update([
            "ImporteTotalNeto" => round($totalNetAmount, 2),
            "ImporteTotalBruto" => round($grossTotalAmount, 2)
        ]);
    }

    public function updateStatus(int $userId, int $budgetId, string $status): void
    {
        $budget = Budget::where('IDUsuario', $userId)->findOrFail($budgetId);
        $budget->update(['Estado' => $status]);
    }
}
