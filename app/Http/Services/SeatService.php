<?php

namespace App\Http\Services;

use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Models\AdditionalAccountPlanConfiguration;
use App\Models\Receipt;
use App\Models\Seat;
use App\Models\Usuario;
use App\Repositories\Mssql\SeatRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SeatService extends Service
{
    public function __construct(private readonly SeatRepository $repository)
    {
        parent::__construct();
    }
    /**
     * @throws \Throwable
     */
    public function addOrUpdateSaleEntry(Usuario $user, Receipt $receipt)
    {
        DB::beginTransaction();
        try {
            if ($user->isCorporatePlan()) {

                $receiptDetail = $receipt->receiptDetails()->with('conceptModel')->get();
                $receiptTaxes = $receipt->receiptTaxes;

                throw_if(empty($user->configuracionplandecuentas), new ContabiliumException('CONFIG_ACCOUNT_PLAN_NOT_FOUND'));

                if (empty($receipt) && empty($receiptDetail) && empty($receiptTaxes)) {
                    return;
                }

                $seat = $this->repository->getByReceiptId($receipt->IDComprobante, $user->IDUsuario);

                if (!empty($seat) && !empty($seat->detail)) {
                    $seat->detail()->delete();
                }

                $currencyId = $user->monedas()->where('PorDefecto', true)->value('IDMoneda');
                $seat = Seat::create($this->buildPayloadSeat($user, $receipt));
                $hasTo = !ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? 'D' : 'H';
                $haveTo = !ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? 'H' : 'D';
                $totalPerceptionIIBB = 0;
                $payloadSeatDetail = [];

                $totalPerceptionIva = $receipt->PercepcionIVA > 0 ? ($receipt->PercepcionIVA * $receipt->ImporteTotalBruto) / 100 : 0;

                $totalIva = round($receipt->ImporteTotalNeto - $receipt->ImporteTotalBruto - $totalPerceptionIva, 2);
                $totalTax = $receiptTaxes->filter(function ($tax) {
                    return !str_contains($tax->Descripcion, 'RG 5329/2023');
                })->sum('Importe');

                if (!empty($receipt->PercepcionIIBB)) {
                    $totalPerceptionIIBB = ($receipt->PercepcionIIBB * $receipt->ImporteTotalBruto) / 100;

                    if (!empty($receipt->IDJurisdiccion)) {
                        $configAdditionalAccountPlan = $this->getAdditionalAccountPlanConfiguration($receipt->IDJurisdiccion);

                        if (!empty($configAdditionalAccountPlan)) {
                            $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                                $totalPerceptionIIBB,
                                $configAdditionalAccountPlan->IDPlanDeCuenta,

                                $haveTo,
                                $receipt->IDMoneda,
                                $currencyId,
                                $receipt->TipoDeCambio
                            );
                        } else {
                            $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                                $totalPerceptionIIBB,
                                $user->configuracionplandecuentas->IDCtaIIBB,
                                $haveTo,
                                $receipt->IDMoneda,
                                $currencyId,
                                $receipt->TipoDeCambio
                            );
                        }
                    } else {
                        $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                            $totalPerceptionIIBB,
                            $user->configuracionplandecuentas->IDCtaIIBB,
                            $haveTo,
                            $receipt->IDMoneda,
                            $currencyId,
                            $receipt->TipoDeCambio
                        );
                    }

                    $totalIva -= $totalPerceptionIIBB;
                }

                if ($totalTax > 0) {
                    $totalPerceptionRG5329 = $this->calculatePerceptionIvaRG5329($receiptDetail);
                }
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::info('storeSeat_code_error', [$e->getMessage()]);
            throw $e;
        }
    }

    private function buildPayloadSeat(Usuario $user, Receipt $receipt): array
    {
        $payload = [];
        $point = str_pad($receipt->salePoint->Punto, 4, '0', STR_PAD_LEFT);
        if (empty($seat) && empty($seat->detail)) {
            $payload = [
                'IDUsuario' => $user->IDUsuario,
                'IDComprobante' => $receipt->IDComprobante,
                'EsAsientoCierre' => false,
                'EsAsientoInicio' => false,
                'EsManual' => false,
                'FechaAlta' => now(),
            ];
        }

        $payload['Fecha'] = $receipt->FechaComprobante;
        $payload['Leyenda'] = 'Venta - Factura ' . $receipt->Tipo . ' ' . $point . '-' . $receipt->Numero;
        $payload['TipoDeCambio'] = $receipt->TipoDeCambio > 1 ? $receipt->TipoDeCambio : 1;

        return $payload;
    }

    private function buildPayloadSeatDetail(
        float $amount,
        int $accountId,
        string $seatType,
        int $currencyId,
        int $defaultCurrencyId,
        float $exchangeRate,
        ?int $categoryId = null
    ): array
    {
        return [
            "TipoDeAsiento" => $seatType,
            "IDPlanDeCuenta" => $accountId,
            "IDCategoria" => $categoryId,
            "importe" => $this->calculateAmount($amount, $currencyId, $defaultCurrencyId, $exchangeRate),
        ];
    }

    private function calculateAmount(float $amount, int $currencyId, int $defaultCurrencyId, float $exchangeRate): float
    {
        if ($exchangeRate > 0) {
            if ($defaultCurrencyId !== $currencyId) {
                return round($amount * $exchangeRate, 2);
            }
            return round($amount, 2) / $exchangeRate;
        }

        return $amount;
    }

    private function getAdditionalAccountPlanConfiguration(int $jurisdictionId, string $key = 'Percepciones_IIBB_Efectuadas')
    {
        return AdditionalAccountPlanConfiguration::query()
            ->where('IDEntidad', $jurisdictionId)
            ->where('Clave', $key)
            ->whereNotNull('IDPlanDeCuenta')
            ->first();
    }

    private function calculatePerceptionIvaRG5329($receiptDetails): float
    {
        $total15 = 0;
        $total3 = 0;
        $perceptionRG5329Min = config('general.perception_iva_rg5329_min');

        foreach ($receiptDetails as $detail) {
            if (!empty($detail->conceptModel)) {
                if ($detail->conceptModel->AplicaRG5329 && $detail->Iva == 10.5) {
                    $total15 += ($detail->Bonificacion > 0) ? ($detail->PrecioUnitario * $detail->Cantidad) - ($detail->PrecioUnitario * $detail->Cantidad * $detail->Bonificacion / 100)
                        : $detail->PrecioUnitario * $detail->Cantidad;
                } else if ($detail->conceptModel->AplicaRG5329 && $detail->Iva == 21) {
                    $total3 += ($detail->Bonificacion > 0) ? ($detail->PrecioUnitario * $detail->Cantidad) - ($detail->PrecioUnitario * $detail->Cantidad * $detail->Bonificacion / 100)
                        : $detail->PrecioUnitario * $detail->Cantidad;
                }
            }
        }

        $total15 = $total15 * 1.5 / 100;
        $total3 = $total3 * 3 / 100;

        $totalPerceptions = $total15 + $total3;
        if ($totalPerceptions > $perceptionRG5329Min) {
            return $totalPerceptions;
        }

        return 0;
    }
}