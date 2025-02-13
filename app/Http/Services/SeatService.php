<?php

namespace App\Http\Services;

use App\Enums\ReceiptTypeEnum;
use App\Exceptions\ContabiliumException;
use App\Models\AdditionalAccountPlanConfiguration;
use App\Models\Receipt;
use App\Models\Seat;
use App\Models\Usuario;
use App\Repositories\Mssql\SeatRepository;
use DateTime;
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
    public function addOrUpdateSaleEntry(Usuario $user, Receipt $receipt): void
    {
        DB::beginTransaction();
        try {
            if ($user->isCorporatePlan()) {

                $receiptDetail = $receipt->receiptDetails()->with('conceptModel')->get();
                $receiptTaxes = $receipt->receiptTaxes()->get();
                $config = $user->configuracionplandecuentas;
                $payloadSeatDetail = [];

                throw_if(empty($config), new ContabiliumException('CONFIG_ACCOUNT_PLAN_NOT_FOUND'));

                if (empty($receipt) && empty($receiptDetail)) {
                    return;
                }

                $detailsWithoutAccountPlan = $receiptDetail->filter(function($detail) {
                    return empty($detail->IDPlanDeCuenta);
                });

                if ($detailsWithoutAccountPlan->isNotEmpty()) {

                    if ($config) {
                        $detailsWithoutAccountPlan->each(function ($detail) use ($config) {
                            $detail->IDPlanDeCuenta = $config->IDPlanDeCuenta;
                            $detail->save();
                        });
                    }
                }

                $seat = $this->repository->getByReceiptId($receipt->IDComprobante, $user->IDUsuario);

                if (!empty($seat) && !empty($seat->detail)) {
                    $seat->details()->delete();
                }

                $currencyId = $user->monedas()->where('PorDefecto', true)->value('IDMoneda');

                $payloadSeat = $this->buildPayloadSeat($user, $receipt);
                $hasTo = !ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? 'D' : 'H';
                $haveTo = !ReceiptTypeEnum::isCreditNote($receipt->Tipo) ? 'H' : 'D';

                $totalPerceptionIva = $receipt->PercepcionIVA > 0 ? ($receipt->PercepcionIVA * $receipt->ImporteTotalBruto) / 100 : 0;
                $totalIva = round($receipt->ImporteTotalNeto - $receipt->ImporteTotalBruto - $totalPerceptionIva, 2);

                $totalTax = $receiptTaxes->filter(function ($tax) {
                    return !str_contains($tax->Descripcion, 'RG 5329/2023');
                })->sum('Importe');

                if ($totalTax > 0) {
                    $totalIva -= $totalTax;
                }

                $totalPerceptionIIBB = 0;

                if (!empty($receipt->PercepcionIIBB) && $receipt->PercepcionIIBB > 0) {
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
                                $config->IDCtaIIBB,
                                $haveTo,
                                $receipt->IDMoneda,
                                $currencyId,
                                $receipt->TipoDeCambio
                            );
                        }
                    } else {
                        $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                            $totalPerceptionIIBB,
                            $config->IDCtaIIBB,
                            $haveTo,
                            $receipt->IDMoneda,
                            $currencyId,
                            $receipt->TipoDeCambio
                        );
                    }

                    $totalIva -= $totalPerceptionIIBB;
                }

                if ($totalIva > 0) {
                    $totalPerceptionRG5329 = $this->calculatePerceptionIvaRG5329($receiptDetail);

                    $taxRG5329 = $receiptTaxes->filter(function ($tax) {
                        return str_contains($tax->Descripcion, 'RG 5329/2023') && in_array($tax->Iva, [3.0, 1.5]);
                    })->sum('Importe');

                    if ($taxRG5329 > 0) {
                        $totalPerceptionRG5329 += $taxRG5329;
                    }

                    if (($receipt->AplicaPercepcionRG5329 || $taxRG5329 > 0) && $totalPerceptionRG5329 > 0) {
                        $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                            $totalPerceptionRG5329,
                            $config->IDCtaPercepcionIVA,
                            $haveTo,
                            $receipt->IDMoneda,
                            $currencyId,
                            $receipt->TipoDeCambio
                        );

                        $totalIvaDebitTax = $totalIva - $totalPerceptionRG5329;

                        $payloadSeatDetail[] =$this->buildPayloadSeatDetail(
                            $totalIvaDebitTax,
                            $config->IDCtaIVADebitoFiscal,
                            $haveTo,
                            $receipt->IDMoneda,
                            $currencyId,
                            $receipt->TipoDeCambio
                        );
                    } else {
                        $payloadSeatDetail[] =$this->buildPayloadSeatDetail(
                            $totalIva,
                            $config->IDCtaIVADebitoFiscal,
                            $haveTo,
                            $receipt->IDMoneda,
                            $currencyId,
                            $receipt->TipoDeCambio
                        );
                    }
                }

                if ($totalTax > 0) {
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                        $totalTax,
                        $config->IDCtaImpInternos,
                        $haveTo,
                        $receipt->IDMoneda,
                        $currencyId,
                        $receipt->TipoDeCambio
                    );
                }

                $totalNotTaxes = 0;

                if ($totalPerceptionIva > 0) {
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                        $totalPerceptionIva,
                        $config->IDCtaPercepcionIVA,
                        $haveTo,
                        $receipt->IDMoneda,
                        $currencyId,
                        $receipt->TipoDeCambio
                    );
                }

                if ($receipt->ImporteNoGrabado > 0) {
                    $totalNotTaxes = $receipt->ImporteNoGrabado;
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                        $totalNotTaxes,
                        $config->IDCtaConceptosNoGravadosxVentas,
                        $haveTo,
                        $receipt->IDMoneda,
                        $currencyId,
                        $receipt->TipoDeCambio
                    );
                }

                $totalAmounts = 0;
                //$totalAmountsWithoutDec = 0;
                $cmv = 0;
                $listCMV = [];
                $userConfig = $user->config()->where('Nombre', 'ValuacionInventario')->first();

                $groupedDetails = $receiptDetail->filter(function ($detail) {
                    return !is_null($detail->IDPlanDeCuenta);
                })->groupBy('IDPlanDeCuenta');

                foreach ($groupedDetails as $item) {
                    $itemCMV = 0;
                    $accountPlanId = $item->first()->IDPlanDeCuenta;
                    $amount = 0;

                    $details = $receiptDetail->filter(function ($detail) use ($accountPlanId) {
                        return $detail->IDPlanDeCuenta === $accountPlanId;
                    });

                    foreach ($details as $detail) {
                        $amountItem = $detail->PrecioUnitario;

                        if ($detail->Bonificacion > 0) {
                            $amountItem = $amountItem - (($amountItem * $detail->Bonificacion) / 100);
                        }

                        $amountItem *= $detail->Cantidad;
                        $amount += $amountItem;

                        if (!empty($detail->conceptModel) && $detail->conceptModel->Tipo != "S") {
                            $merchandiseId = $detail->conceptModel->IDPlanDeCuentaMercaderia ?? $config->IDCtaMercaderia;

                            if ($detail->conceptModel->Tipo == "P") {
                                if (empty($userConfig) || $userConfig->Valor == 1) {
                                    $priceMediumWeighted = $this->getWeightedAveragePrice($detail->IDConcepto, $receipt->FechaComprobante);
                                    $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceMediumWeighted * $detail->Cantidad, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                                    $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceMediumWeighted * $detail->Cantidad;
                                } else {
                                    $priceFIFOLIFO = $this->getFIFOLIFOPrice($detail, $receipt->FechaComprobante, $user->IDUsuario, $this->getValuationInventory($userConfig));
                                    $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceFIFOLIFO, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                                    $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceFIFOLIFO;
                                }
                            } else if ($detail->conceptModel->Tipo == "C") {
                                if (empty($userConfig) || $userConfig->Valor == 1) {
                                    $priceMediumWeighted = $this->getWeightedAveragePriceCombo($detail->IDConcepto, $receipt->FechaComprobante);
                                    $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceMediumWeighted * $detail->Cantidad, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                                    $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceMediumWeighted * $detail->Cantidad;
                                } else {
                                    $priceFIFOLIFO = $this->getFIFOLIFOPriceCombo($detail, $receipt->FechaComprobante, $user->IDUsuario, $this->getValuationInventory($userConfig));
                                    $valueAccordingCurrencyProductORpt = $this->getValueAccordingCurrencyProductORpt($priceFIFOLIFO, $receipt->TipoDeCambio, $receipt->IDMoneda, $detail->conceptModel->IDMoneda, $currencyId);
                                    $itemCMV = !empty($detail->IDMoneda) ? $valueAccordingCurrencyProductORpt : $priceFIFOLIFO;
                                }
                            }

                            $cmv += $itemCMV;
                            if (!empty($listCMV[$merchandiseId])) {
                                $listCMV[$merchandiseId] += $itemCMV;
                            } else {
                                $listCMV[$merchandiseId] = $itemCMV;
                            }
                        }
                    }

                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                        $amount,
                        $accountPlanId,
                        $haveTo,
                        $receipt->IDMoneda,
                        $currencyId,
                        $receipt->TipoDeCambio
                    );

                    $totalAmounts += $amount;
                    //$totalAmountsWithoutDec += $amount;
                }

                if ($cmv > 0 && !empty($listCMV)) {
                    $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                        $cmv,
                        $config->IDCtaCMV,
                        $hasTo,
                        $receipt->IDMoneda,
                        $currencyId,
                        $receipt->TipoDeCambio
                    );
                    foreach ($listCMV as $key => $value) {
                        $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                            $value,
                            $key,
                            $haveTo,
                            $receipt->IDMoneda,
                            $currencyId,
                            $receipt->TipoDeCambio
                        );
                    }
                }

                $totalDebit = $totalAmounts + $totalIva + $totalTax + $totalPerceptionIva + $totalPerceptionIIBB + $totalNotTaxes;
                $payloadSeatDetail[] = $this->buildPayloadSeatDetail(
                    $totalDebit,
                    $config->IDCtaDeudoresPorVentas,
                    $hasTo,
                    $receipt->IDMoneda,
                    $currencyId,
                    $receipt->TipoDeCambio
                );

                if (!$this->validateDoubleEntry($payloadSeatDetail)) {
                    throw new ContabiliumException('DOUBLE_ENTRY_ERROR');
                }

                if (empty($seat)) {
                    $seat = Seat::query()->create($payloadSeat);
                }

                $seat->details()->createMany($payloadSeatDetail);
                DB::commit();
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
            "Importe" => $this->calculateAmount($amount, $currencyId, $defaultCurrencyId, $exchangeRate),
        ];
    }

    private function calculateAmount(float $amount, int $currencyId, int $defaultCurrencyId, float $exchangeRate): float
    {
        /*if ($exchangeRate > 0) {
            if ($defaultCurrencyId !== $currencyId) {
                return round($amount * $exchangeRate, 2);
            }
            return round($amount, 2) / $exchangeRate;
        }

        return $amount;*/

        if ($defaultCurrencyId != $currencyId && $exchangeRate > 0) {

            if ($defaultCurrencyId < $currencyId) {
                return round($amount * $exchangeRate, 2);
            } else {
                return round($amount, 2) / $exchangeRate;
            }
        }

        return round($amount, 2);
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
        $totalRate1_5 = 0;
        $totalRate3 = 0;
        $minimumPerception = config('general.perception_iva_rg5329_min');

        foreach ($receiptDetails as $detail) {
            if (!empty($detail->conceptModel) && $detail->conceptModel->AplicaRG5329) {
                $subtotal = $this->calculateSubTotal($detail);
                if ($detail->Iva == 10.5) {
                    $totalRate1_5 += $subtotal;
                } elseif ($detail->Iva == 21) {
                    $totalRate3 += $subtotal;
                }
            }
        }

        $totalRate1_5 = $totalRate1_5 * 1.5 / 100;
        $totalRate3 = $totalRate3 * 3 / 100;

        $totalPerceptions = $totalRate1_5 + $totalRate3;

        return $totalPerceptions > $minimumPerception ? $totalPerceptions : 0;
    }

    private function calculateSubTotal($detail): float
    {
        $baseAmount = $detail->PrecioUnitario * $detail->Cantidad;
        return $detail->Bonificacion > 0
            ? $baseAmount - ($baseAmount * $detail->Bonificacion / 100)
            : $baseAmount;
    }

    private function getValueAccordingCurrencyProductORpt(float $amount, float $exchangeRate, int $currencyIdRequired, int $currencyIdAx, int $defaultCurrencyId): float
    {
        if ($currencyIdRequired === $currencyIdAx) {
            return $amount;
        } else {
            if ($currencyIdAx == $defaultCurrencyId) {
                return $amount / $exchangeRate;
            } else {
                return $amount * $exchangeRate;
            }
        }
    }

    private function getFIFOLIFOPrice($item, string $dateCreated, int $userId, string $inventoryValuationMethod): float
    {
        DB::statement("
            CREATE TABLE ##TempResult (
                Precio DECIMAL(18, 2)
            );
        ");

        $sql = "INSERT INTO ##TempResult
                EXEC ObtenerPrecioFIFOLIFO 
                    @IDConcepto = :conceptId,
                    @fechaHasta = :dateCreated,
                    @cantAVender = :quantity,
                    @metodoOrdenamiento = :inventoryValuationMethod,
                    @IDUsuario = :userId
            ";

        DB::statement($sql, [
            'conceptId' => $item->IDConcepto,
            'dateCreated' => $dateCreated,
            'quantity' => (int) $item->Cantidad,
            'inventoryValuationMethod' => $inventoryValuationMethod,
            'userId' => $userId,
        ]);


        $result = DB::select("SELECT Precio FROM ##TempResult");
        DB::statement("DROP TABLE ##TempResult");
        return $result[0]->Precio ?? 0.0;
    }

    public function getWeightedAveragePrice(int $idConcept, DateTime $date): float
    {
        $sql = "SELECT dbo.ObtenerPrecioMedioPonderado(:conceptId, :createdAt)";

        $result = DB::select($sql, [
            'conceptId' => $idConcept,
            'createdAt' => $date->format('Y-m-d H:i:s'),
        ]);


        return !empty($result[0]) && property_exists($result[0], '')
            ? (float) $result[0]->{''}
            : 0.0;


    }

    public function getWeightedAveragePriceCombo(int $idConcept, DateTime $date): float
    {
        $sql = "SELECT dbo.ObtenerPrecioMedioPonderadoCombo(:conceptId, :createdAt)";

        $result = DB::select($sql, [
            'conceptId' => $idConcept,
            'createdAt' => $date->format('Y-m-d H:i:s'),
        ]);

        return !empty($result[0]) && property_exists($result[0], '')
            ? (float) $result[0]->{''}
            : 0.0;
    }

    private function getFIFOLIFOPriceCombo($item, string $dateCreated, int $userId, string $inventoryValuationMethod): float
    {
        DB::statement("
        CREATE TABLE ##TempResult (
            Precio DECIMAL(18, 2)
        );
    ");

        $sql = "
        INSERT INTO ##TempResult
        EXEC ObtenerPrecioFIFOLIFOCombo 
            @IDConcepto = :conceptId,
            @fechaHasta = :dateCreated,
            @cantAVender = :quantity,
            @metodoOrdenamiento = :inventoryValuationMethod,
            @IDUsuario = :userId
    ";

        DB::statement($sql, [
            'conceptId' => $item->IDConcepto,
            'dateCreated' => $dateCreated,
            'quantity' => (int) $item->Cantidad,
            'inventoryValuationMethod' => $inventoryValuationMethod,
            'userId' => $userId,
        ]);

        $result = DB::select("SELECT Precio FROM ##TempResult");

        DB::statement("DROP TABLE ##TempResult");

        return $result[0]->Precio ?? 0.0;
    }


    private function getValuationInventory($userConfig): string
    {
        return match ((int)$userConfig->Valor) {
            2 => 'FIFO',
            3 => 'LIFO',
            default => 'PPP',
        };
    }

    private function validateDoubleEntry(array $payloadSeatDetail): bool
    {
        $totalDebit = collect($payloadSeatDetail)
            ->where('TipoDeAsiento', 'D')
            ->sum('Importe');

        $totalCredit = collect($payloadSeatDetail)
            ->where('TipoDeAsiento', 'H')
            ->sum('Importe');

        if ($totalDebit === $totalCredit) {
            return true;
        }

        $differenceAbs = abs($totalDebit - $totalCredit);

        if ((int)$differenceAbs < 4) {
            $difference = $totalCredit - $totalDebit;

            if ($difference > 0) {
                foreach ($payloadSeatDetail as &$detail) {
                    if ($detail['TipoDeAsiento'] === 'D') {
                        $detail['Importe'] += abs($difference);
                        break;
                    }
                }
            } else {
                foreach ($payloadSeatDetail as &$detail) {
                    if ($detail['TipoDeAsiento'] === 'H') {
                        $detail['Importe'] += abs($difference);
                        break;
                    }
                }
            }

            $totalDebit = collect($payloadSeatDetail)
                ->where('TipoDeAsiento', 'D')
                ->sum('Importe');

            $totalCredit = collect($payloadSeatDetail)
                ->where('TipoDeAsiento', 'H')
                ->sum('Importe');

            return $totalDebit === $totalCredit;
        } else {
            return false;
        }
    }

}