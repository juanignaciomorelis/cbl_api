<?php

namespace App\Repositories\ClickHouse;

use Exception;
use Illuminate\Support\Facades\Log;
use App\Exceptions\ContabiliumException;

class DashboardRepository extends ClickHouseRepository
{
    public function __construct($database = null)
    {
        parent::__construct($database);
    }


    /**
     * Contar total de facturas pendientes de pago
     *
     * @param int $userId
     * @return int
     */
    public function countPendingBills(int $userId): int
    {
        $query = "
            SELECT COUNT(*) as total
            FROM Compras 
            WHERE IDUsuario = :user_id 
            AND Saldo > 0
            AND Tipo NOT IN ('NCA', 'NCB', 'NCC', 'NCM', 'NCE', 'NCT')
        ";

        $result = $this->select($query, [
            'user_id' => $userId
        ]);

        return $result[0]['total'] ?? 0;
    }

    /**
     * Obtener comparación de ventas vs compras
     *
     * @param int $userId
     * @param string $startDate (no se usa, se calculan automáticamente los últimos 6 meses)
     * @param string $endDate (no se usa, se calculan automáticamente los últimos 6 meses)
     * @return array
     */
    public function getSalesVsBuys(int $userId, string $reportCurrency = 'ARS'): array
    {
        try {

            // Obtener información de moneda del usuario
            $currency = $this->getUserAndCurrency($userId);
            
            \Log::info('DashboardRepository - getUserAndCurrency result:', [
                'user_id' => $userId,
                'currency' => $currency,
                'currency_type' => gettype($currency),
                'currency_symbol' => $currency ? $currency->curencySymbol : 'null'
            ]);
            
            if (!$currency) {
                throw new \Exception('No se pudo obtener la información de moneda del usuario');
            }

            // Obtener ventas de los últimos 6 meses

            $salesData = $this->getSalesDataForSixMonths($userId, $reportCurrency);
          
            // Obtener compras de los últimos 6 meses
            $buysData = $this->getBuysDataForSixMonths($userId, $reportCurrency);
            
            // Formatear datos para los últimos 6 meses
            $formattedSales = $this->formatSixMonthsData($salesData);

            $formattedBuys = $this->formatSixMonthsData($buysData);
            
            return [
                [
                    "name" => "Ventas",
                    "data" => $formattedSales
                ],
                [
                    "name" => "Compras", 
                    "data" => $formattedBuys
                ],
                [
                    "lastUpdate" => null,
                    "Currency" => $currency->curencySymbol
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Error obteniendo comparación ventas vs compras: ' . $e->getMessage(), [
                'user_id' => $userId,
                'report_currency' => $reportCurrency
            ]);
            throw new ContabiliumException('SALES_VS_BUYS_ERROR');
        }
    }

    /**
     * Obtener datos de ventas para los últimos 6 meses
     *
     * @param int $userId
     * @param int $currencyId
     * @return array
     */
    private function getSalesDataForSixMonths(int $userId, string $reportCurrency = 'ARS'): array
    {
        $salesQuery = "
            WITH 
                ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                {report_currency:String} AS MonedaReporte,
                {user_id:UInt32} AS V_IDUsuario
            SELECT 
                formatDateTime(c.FechaComprobante, '%Y-%m') as x,
                sum(
                    toDecimal128(c.ImporteTotalBruto, 10)
                        * if(has(NC, c.Tipo), -1, 1)
                        * case
                            when MonedaReporte = 'ARS' and c.IDMoneda IS NOT NULL and coalesce(mb.CodigoISO, 'ARS') != 'ARS'
                                then c.TipoDeCambio
                            when MonedaReporte != 'ARS' and (c.IDMoneda IS NULL or coalesce(mb.CodigoISO, 'ARS') = 'ARS')
                                then toDecimal128(1, 10) / toDecimal128(c.TipoDeCambio, 10)
                            else 1
                        end
                ) as y
            FROM Comprobantes AS c
            INNER JOIN Monedas AS m ON c.IDMoneda = m.IDMoneda AND m.IDUsuario = V_IDUsuario
            INNER JOIN MonedasBase AS mb ON m.IDMonedaBase = mb.IDMonedaBase
            WHERE c.IDUsuario = V_IDUsuario
            AND c.FechaComprobante >= addMonths(toStartOfMonth(today()), -5)
            AND c.FechaComprobante <= today()
            GROUP BY formatDateTime(c.FechaComprobante, '%Y-%m')
            ORDER BY x
        ";

        return $this->select($salesQuery, [
            'user_id' => $userId,
            'report_currency' => $reportCurrency
        ]);
    }

    /**
     * Obtener datos de compras para los últimos 6 meses
     *
     * @param int $userId
     * @param int $currencyId
     * @return array
     */
    private function getBuysDataForSixMonths(int $userId, string $reportCurrency = 'ARS'): array
    {
        $buysQuery = "
            WITH 
                ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                {report_currency:String} AS MonedaReporte,
                {user_id:UInt32} AS V_IDUsuario
            SELECT 
                formatDateTime(FechaEmision, '%Y-%m') as x,
                sum(  
                    toDecimal128(c.Total, 10)
                    * if(has(NC, c.Tipo), -1, 1)
                    * case
                        when MonedaReporte = 'ARS' and c.IDMoneda IS NOT NULL and coalesce(mb.CodigoISO, 'ARS') != 'ARS'
                            then c.TipoDeCambio
                        when MonedaReporte != 'ARS' and c.IDMoneda IS NOT NULL and coalesce(mb.CodigoISO, 'ARS') = 'ARS'
                            then toDecimal128(1, 10) / toDecimal128(c.TipoDeCambio, 10)
                    else 1
                    end
                ) as y
            FROM Compras AS c
            INNER JOIN Monedas AS m ON c.IDMoneda = m.IDMoneda AND m.IDUsuario = V_IDUsuario
            INNER JOIN MonedasBase AS mb ON m.IDMonedaBase = mb.IDMonedaBase
            WHERE c.IDUsuario = V_IDUsuario
            AND FechaEmision >= addMonths(toStartOfMonth(today()), -5)
            AND FechaEmision <= today()
            GROUP BY formatDateTime(FechaEmision, '%Y-%m')
            ORDER BY x
        ";

        $result = $this->select($buysQuery, [
            'user_id' => $userId,
            'report_currency' => $reportCurrency
        ]);

     
        return $result;
    }

    /**
     * Formatear datos para mostrar los últimos 6 meses
     *
     * @param array $data
     * @return array
     */
    private function formatSixMonthsData(array $data): array
    {
        $startDate = (new \DateTime('first day of this month'))->modify("-5 months");
        $endDate = new \DateTime('last day of this month');
        $interval = new \DateInterval('P1M');

        $periods = new \DatePeriod($startDate, $interval, $endDate);

        $strMonths = [
            '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR',
            '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO',
            '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'
        ];

        $periods_string = [];
        foreach($periods as $period) {
            $periods_string[] = date_format($period, "Y-m");
        }
        
        $rows_periods = [];
        foreach($data as $row) {
            $rows_periods[$row['x']] = $row['y'];
        }

        $response = [];
        foreach($periods_string as $period_string) {
            $date = new \DateTime($period_string);
            
            $y = (key_exists($period_string, $rows_periods)) ? (float) round($rows_periods[$period_string], 2) : 0;
           
            $response[] = [
                'x' => $strMonths[date_format($date, "m")] . " " . date_format($date, "Y"),
                'y' => $y
            ];
        }

        return $response;
    }

    /**
     * Obtener ranking de clientes
     *
     * @param int $userId
     * @param string $startDate
     * @param string $endDate
     * @param int $limit
     * @param string $reportCurrency
     * @return array
     */
    public function getCustomersRanking(int $userId, string $startDate = '', string $endDate = '', int $limit = 5, string $reportCurrency = 'ARS'): array
    {
        try {
            // Validar límite máximo para evitar sobrecarga de la base de datos
            $limit = min($limit, 100);
            $limit = max($limit, 1);

            // Usar fechas proporcionadas o usar un período más amplio por defecto
            if (!empty($startDate) && !empty($endDate)) {
                $periodStart = $startDate;
                $periodEnd = $endDate;
            } else {
                // Usar los últimos 30 días por defecto en lugar de solo la semana anterior
                $periodStart = (new \DateTime('-30 days'))->format('Y-m-d');
                $periodEnd = (new \DateTime())->format('Y-m-d');
            }
            
            $rankingQuery = "
                WITH
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32}  AS V_IDUsuario, 
                    toDate('$periodStart') AS period_start,
                    toDate('$periodEnd') AS period_end,
                    {report_currency:String} AS MonedaReporte 
                SELECT
                    c.IDPersona,
                    p.RazonSocial,
                    sum(
                        toDecimal128(c.ImporteTotalBruto, 10)
                        * multiIf(
                            has(NC, c.Tipo), -1,
                            1
                        )
                        * case
                            when MonedaReporte = 'ARS' and coalesce(mb.CodigoISO, 'ARS') != 'ARS'
                                then c.TipoDeCambio
                            when MonedaReporte != 'ARS' and coalesce(mb.CodigoISO, 'ARS') = 'ARS'
                                then toDecimal128(1, 10) / toDecimal128(c.TipoDeCambio, 10)
                            else 1
                        end
                    ) AS ImporteTotal,
                    sum(cd.Cantidad) AS Cantidad
                FROM ComprobantesDetalle AS cd
                JOIN Comprobantes AS c 
                    ON cd.IDComprobante = c.IDComprobante 
                    AND c.IDUsuario = V_IDUsuario
                ANY LEFT JOIN (
                    SELECT IDPersona, RazonSocial
                    FROM Personas
                    WHERE IDUsuario = V_IDUsuario
                ) AS p ON c.IDPersona = p.IDPersona
                INNER JOIN Monedas m ON c.IDMoneda = m.IDMoneda AND m.IDUsuario = V_IDUsuario
                INNER JOIN MonedasBase mb ON m.IDMonedaBase = mb.IDMonedaBase
                WHERE
                    cd.IDUsuario = V_IDUsuario
                    AND cd.FechaComprobante >= period_start
                    AND cd.FechaComprobante <= period_end
                    AND c.FechaComprobante >= period_start
                    AND c.FechaComprobante <= period_end
                GROUP BY c.IDPersona, p.RazonSocial
                HAVING ImporteTotal != 0
                ORDER BY ImporteTotal DESC, Cantidad DESC
                LIMIT {limit:UInt32};
            ";

            \Log::info('DashboardRepository - customersRanking query parameters:', [
                'user_id' => $userId,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'limit' => $limit,
                'report_currency' => $reportCurrency
            ]);

            $result = $this->select($rankingQuery, [
                'user_id' => $userId,
                'limit' => $limit,
                'report_currency' => $reportCurrency
            ]);

            \Log::info('DashboardRepository - customersRanking query result:', [
                'user_id' => $userId,
                'result_count' => count($result),
                'result' => $result
            ]);

            $formattedResult = [];
            foreach ($result as $row) {
                $formattedResult[] = [
                    'customer' => (string) $row['RazonSocial'],
                    'total' => (float) round($row['ImporteTotal'], 6),
                    'totalProduct' => (int) $row['Cantidad']
                ];
            }

            \Log::info('DashboardRepository - customersRanking formatted result:', [
                'user_id' => $userId,
                'formatted_count' => count($formattedResult),
                'formatted_result' => $formattedResult
            ]);

            return $formattedResult;

        } catch (\Exception $e) {
            Log::error('Error obteniendo ranking de clientes: ' . $e->getMessage(), [
                'user_id' => $userId,
                'limit' => $limit,
                'report_currency' => $reportCurrency
            ]);
            throw new ContabiliumException('CUSTOMERS_RANKING_ERROR');
        }
    }

    /**
     * Obtener el inicio de la semana anterior (lunes)
     *
     * @return string
     */
    private function getLastWeekStart(): string
    {
        $lastWeek = new \DateTime('last week monday');
        return $lastWeek->format('Y-m-d');
    }

    /**
     * Obtener el final de la semana anterior (domingo)
     *
     * @return string
     */
    private function getLastWeekEnd(): string
    {
        $lastWeek = new \DateTime('last week sunday');
        return $lastWeek->format('Y-m-d');
    }

    /**
     * Obtener información de moneda del usuario desde ClickHouse
     *
     * @param int $userId
     * @return object|null
     */
    public function getUserAndCurrency(int $userId): ?object
    {
        try {

            $currencyQuery = "
                SELECT 
                    m.IDMoneda as idCurrency,
                    m.IDMonedaBase as idCurrencyBase,
                    mb.CodigoMoneda as curencySymbol
                FROM Monedas m
                LEFT JOIN MonedasBase mb ON m.IDMonedaBase = mb.IDMonedaBase
                WHERE m.IDUsuario = {user_id:UInt32} 
                AND m.PorDefecto = 1
                LIMIT 1
            ";


            $currencyResult = $this->select($currencyQuery, [
                'user_id' => $userId
            ]);

            \Log::info('DashboardRepository - Currency query result:', [
                'user_id' => $userId,
                'query_result' => $currencyResult,
                'result_count' => count($currencyResult)
            ]);
       
            if (empty($currencyResult)) {
                \Log::warning('DashboardRepository - No currency found for user', [
                    'user_id' => $userId
                ]);
                return null;
            }

            $currency = $currencyResult[0];
            
        
            $moneda = new \stdClass();
            $moneda->idCurrency = $currency['idCurrency'];
            $moneda->idCurrencyBase = $currency['idCurrencyBase'];
            $moneda->curencySymbol = $currency['curencySymbol'];

            return $moneda;

        } catch (Exception $e) {
            Log::error('Error obteniendo información de moneda del usuario: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            throw new ContabiliumException('USER_CURRENCY_ERROR');
        }
    }

    /**
     * Obtener ventas del mes, mes anterior y año actual
     *
     * @param int $userId
     * @return array
     */
    public function getSales(int $userId, string $reportCurrency = 'ARS'): array
    {
        try {

            $query = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,         
                    {report_currency:String} AS MonedaReporte          
                SELECT
                    COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(now())
                                                AND c.FechaComprobante < toStartOfMonth(addMonths(now(), 1))), 0) AS total_mes_actual,

                    COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(addMonths(now(), -1))
                                                AND c.FechaComprobante < toStartOfMonth(now())), 0) AS total_mes_anterior,

                    COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfYear(now())
                                                AND c.FechaComprobante < toStartOfYear(addYears(now(), 1))), 0) AS total_anio_actual
                FROM (
                    SELECT 
                        c.FechaComprobante,
                        (
                            toDecimal128(c.ImporteTotalBruto, 10)
                            * if(has(NC, c.Tipo), -1, 1)
                            * case
                                when MonedaReporte = 'ARS' and mb.CodigoISO != 'ARS'
                                    then c.TipoDeCambio
                                when MonedaReporte != 'ARS' and mb.CodigoISO = 'ARS'
                                    then toDecimal128(1, 10) / toDecimal128(c.TipoDeCambio, 10)
                                else 1
                            end
                        ) AS monto
                    FROM Comprobantes c
                        LEFT JOIN Monedas m ON c.IDMoneda = m.IDMoneda AND m.IDUsuario = V_IDUsuario
                        LEFT JOIN MonedasBase mb ON m.IDMonedaBase = mb.IDMonedaBase
                    WHERE c.IDUsuario = V_IDUsuario
                ) c;
            ";

            $result = $this->select($query, [
                'user_id' => $userId,
                'report_currency' => $reportCurrency
            ]);

            $currentMonthTotal = $result[0]['total_mes_actual'];
            $lastMonthTotal = $result[0]['total_mes_anterior'];
            $currentYearTotal = $result[0]['total_anio_actual'];

            $variation = 0;
            if ($lastMonthTotal > 0) {
                $variation = (($currentMonthTotal - $lastMonthTotal) / $lastMonthTotal) * 100;
            } elseif ($currentMonthTotal > 0) {
                $variation = 100; // Si no había ventas el mes anterior pero sí este mes
            }

            return [
                "total" => $currentMonthTotal,
                "lastMonth" => $lastMonthTotal,
                "actualYear" => $currentYearTotal,
                "variation" => round($variation, 2)
            ];

        } catch (Exception $e) {
            Log::error('Error obteniendo datos de ventas: ' . $e->getMessage(), [
                'user_id' => $userId,
                'report_currency' => $reportCurrency
            ]);
            throw new ContabiliumException('SALES_DATA_ERROR');
        }
    }


    /**
     * Obtener cuentas a pagar
     *
     * @param int $userId
     * @return array
     */
    public function getPendingPayments(int $userId, int $limit = 5): array
    {

        try {

            $query = "
                WITH 
                    ['NCA','NCB','NCC','NCM','NCE','NCT'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario
                SELECT  
                    c.IDCompra,
                    c.Fecha,
                    c.Tipo,
                    c.NroFactura,
                    c.Saldo,
                    p.RazonSocial,
                    c.FechaPrimerVencimiento,
                    mb.CodigoMoneda AS CodigoMoneda 
                FROM Compras AS c
                INNER JOIN Personas AS p
                    ON c.IDPersona = p.IDPersona AND p.IDUsuario = V_IDUsuario
                INNER JOIN Monedas AS m
                    ON c.IDMoneda = m.IDMoneda AND m.IDUsuario = V_IDUsuario
                INNER JOIN MonedasBase AS mb
                    ON m.IDMonedaBase = mb.IDMonedaBase
                WHERE c.IDUsuario = V_IDUsuario 
                AND c.Saldo > 0
                AND NOT has(NC, c.Tipo)
                ORDER BY c.FechaPrimerVencimiento DESC
                LIMIT {limit:UInt32};
            ";

            $items = $this->select($query, [
                'user_id' => $userId,
                'limit' => $limit
            ]);
            
            $formattedResult = [];
            foreach ($items as $row) {
                $formattedResult[] = [
                    'id' => $row['IDCompra'],
                    'date' => date("Y-m-d", strtotime($row['Fecha'])),
                    'expirationDate' => date("Y-m-d", strtotime($row['FechaPrimerVencimiento'])),
                    'socialReason' => $row['RazonSocial'],
                    'number' => "{$row['Tipo']} {$row['NroFactura']}",
                    'currencySymbol' => $row['CodigoMoneda'],
                    'totalAmount' => (float) $row['Saldo']
                ];
            }


            return [
                "Items" => $formattedResult,
                "TotalItems" => $this->countPendingBills($userId)
            ];
        } catch (Exception $e) {
            Log::error('Error obteniendo pagos pendientes: ' . $e->getMessage(), [
                'user_id' => $userId,
                'limit' => $limit
            ]);
            throw new ContabiliumException('PENDING_PAYMENTS_ERROR');
        }

       
    }

    /**
     * Obtener posición de IVA
     *
     * @param int $userId
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getVatPosition(int $userId, bool $currentMonth): array
    {
        try {
            // Calcular fechas según el parámetro currentMonth
            if ($currentMonth) {
                // Mes actual - desde el primer día a las 00:00:00 hasta el último día a las 23:59:59
                $fechaDesde = "toStartOfMonth(now())";
                $fechaHasta = "toDateTime(formatDateTime(toStartOfMonth(addMonths(now(), 1)) - INTERVAL 1 SECOND, '%Y-%m-%d 23:59:59'))";
            } else {
                // Mes anterior - desde el primer día a las 00:00:00 hasta el último día a las 23:59:59
                $fechaDesde = "toStartOfMonth(addMonths(now(), -1))";
                $fechaHasta = "toDateTime(formatDateTime(toStartOfMonth(now()) - INTERVAL 1 SECOND, '%Y-%m-%d 23:59:59'))";
            }

            $query = "
                WITH
                    {user_id:UInt32} AS V_IDUsuario,
                    $fechaDesde AS FechaDesde,
                    $fechaHasta AS FechaHasta,
                    (
                        SELECT IDMoneda 
                        FROM Monedas 
                        WHERE IDUsuario = V_IDUsuario AND PorDefecto = 1 
                        LIMIT 1
                    ) AS IDMonedaDefecto

                -- DebitoFiscal
                , DebitoFiscal AS (
                    SELECT round(SUM(
                        multiIf(
                            c.Tipo IN ('NCA','NCB','NCC','NCE','NCM'),
                            t.TotalIVA * -1 * if(c.IDMoneda = IDMonedaDefecto, 1, c.TipoDeCambio),
                            t.TotalIVA * if(c.IDMoneda = IDMonedaDefecto, 1, c.TipoDeCambio)
                        )
                    ), 2) AS Valor
                    FROM Comprobantes_old AS c
                    INNER JOIN (
                        SELECT 
                            cd.IDComprobante, 
                            SUM(
                                toDecimal128(
                                    cd.Cantidad * cd.Iva * 
                                    (cd.PrecioUnitario - multiIf(cd.Bonificacion = 0, 0, (cd.PrecioUnitario * cd.Bonificacion) / 100)) / 100,
                                    12
                                )
                            ) AS TotalIVA
                        FROM ComprobantesDetalle_old AS cd
                        WHERE cd.IDUsuario = V_IDUsuario
                          AND cd.FechaComprobante BETWEEN FechaDesde AND FechaHasta
                        GROUP BY cd.IDComprobante
                    ) AS t ON t.IDComprobante = c.IDComprobante
                    WHERE c.IDUsuario = V_IDUsuario
                      AND ((upper(c.Modo) = 'E' AND c.FechaCAE IS NOT NULL) OR upper(c.Modo) = 'T')
                      AND c.FechaComprobante BETWEEN FechaDesde AND FechaHasta
                      AND c.Tipo NOT IN ('COT','NCT')
                )

                -- CreditoFiscal
                , CreditoFiscal AS (
                    SELECT round(SUM(
                        multiIf(
                            Tipo IN ('NCA','NCB','NCC','NCE','NCM'),
                            IVA * -1 * if(IDMoneda = IDMonedaDefecto, 1, TipoDeCambio),
                            IVA * if(IDMoneda = IDMonedaDefecto, 1, TipoDeCambio)
                        )
                    ) * -1, 2) AS Valor
                    FROM Compras
                    WHERE IDUsuario = V_IDUsuario
                      AND IVA > 0
                      AND Fecha BETWEEN FechaDesde AND FechaHasta
                      AND Tipo NOT IN ('COT','NCT')
                )

                -- PercepcionesIVA
                , PercepcionesIVA AS (
                    SELECT round(SUM(
                        multiIf(
                            Tipo IN ('NCA','NCB','NCC','NCE','NCM'),
                            (PercepcionIVA+PercepcionRG5329) * -1 * if(IDMoneda = IDMonedaDefecto, 1, TipoDeCambio),
                            (PercepcionIVA+PercepcionRG5329) * if(IDMoneda = IDMonedaDefecto, 1, TipoDeCambio)
                        )
                    ) * -1, 2) AS Valor
                    FROM Compras
                    WHERE IDUsuario = V_IDUsuario
                      AND (PercepcionIVA>0 OR PercepcionRG5329>0)
                      AND Fecha BETWEEN FechaDesde AND FechaHasta
                      AND Tipo NOT IN ('COT','NCT')
                )

                -- RetencionesIVA
                , RetencionesIVA AS (
                    SELECT round(SUM(
                        multiIf(c.Tipo IN ('NCA','NCB','NCC','NCE','NCM'), cr.Importe * -1, cr.Importe)
                    ) * -1, 2) AS Valor
                    FROM Cobranzas AS c
                    INNER JOIN CobranzasRetenciones AS cr ON cr.IDCobranza = c.IDCobranza
                    WHERE c.IDUsuario = V_IDUsuario
                      AND cr.Tipo='IVA'
                      AND c.FechaCobranza BETWEEN FechaDesde AND FechaHasta
                      AND ((upper(c.Modo)='E' AND c.FechaAlta IS NOT NULL) OR upper(c.Modo)='T')
                      AND c.Tipo NOT IN ('COT','NCT')
                )

                SELECT
                    (SELECT Valor FROM DebitoFiscal) AS DebitoFiscal,
                    (SELECT Valor FROM CreditoFiscal) AS CreditoFiscal,
                    (SELECT Valor FROM PercepcionesIVA) AS PercepcionesIVA,
                    (SELECT Valor FROM RetencionesIVA) AS RetencionesIVA,
                    (SELECT Valor FROM DebitoFiscal) +
                    (SELECT Valor FROM CreditoFiscal) +
                    (SELECT Valor FROM PercepcionesIVA) +
                    (SELECT Valor FROM RetencionesIVA) AS PosicionIVA;
            ";

            $result = $this->select($query, [
                'user_id' => $userId
            ]);

            if (empty($result)) {
                return [
                    "salesVat" => 0,
                    "buysVat" => 0,
                    "totalVat" => 0
                ];
            }

            $row = $result[0];
            
            // Mapear los resultados a la estructura esperada
            $debitoFiscal = (float) ($row['DebitoFiscal'] ?? 0);
            $creditoFiscal = (float) ($row['CreditoFiscal'] ?? 0);
            $percepcionesIVA = (float) ($row['PercepcionesIVA'] ?? 0);
            $retencionesIVA = (float) ($row['RetencionesIVA'] ?? 0);
            $posicionIVA = (float) ($row['PosicionIVA'] ?? 0);

            return [
                "salesVat" => $debitoFiscal + $percepcionesIVA,      // IVA de ventas (Débito Fiscal)
                "buysVat" => $creditoFiscal + $retencionesIVA + $percepcionesIVA,      // IVA de compras (Crédito Fiscal)
                "totalVat" => $posicionIVA        // Posición total de IVA
            ];

        } catch (Exception $e) {

            throw new ContabiliumException('VAT_POSITION_ERROR');
        }
    }

    /**
     * Obtener unidades vendidas del mes actual, mes anterior y mismo mes año pasado
     *
     * @param int $userId
     * @return array
     */
    public function getUnitsSold(int $userId): array
    {
        try {
            $query = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario
                SELECT
                    COALESCE(SUM(total) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(now())
                                                AND c.FechaComprobante < toStartOfMonth(addMonths(now(), 1))), 0) AS total_current_month,

                    COALESCE(SUM(total) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(addMonths(now(), -1))
                                                AND c.FechaComprobante < toStartOfMonth(now())), 0) AS total_last_month,

                    COALESCE(SUM(total) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(addYears(now(), -1))
                                                AND c.FechaComprobante < toStartOfMonth(addMonths(addYears(now(), -1), 1))), 0) AS total_same_month_last_year
                FROM (
                    SELECT 
                        c.FechaComprobante,
                        SUM(
                            multiIf(
                                NOT has(NC, c.Tipo), cd.Cantidad,    -- Si no es NC, suma
                                has(NC, c.Tipo), -cd.Cantidad,       -- Si es NC, resta
                                0                                    -- Caso por defecto
                            )
                        ) AS total
                    FROM Comprobantes AS c
                    INNER JOIN ComprobantesDetalle AS cd
                        ON c.IDComprobante = cd.IDComprobante
                        AND cd.IDUsuario = V_IDUsuario
                    WHERE c.IDUsuario = V_IDUsuario
                        AND c.FechaComprobante >= toStartOfMonth(addYears(now(), -1))  
                    GROUP BY c.FechaComprobante
                ) c;
            ";

            $result = $this->select($query, [
                'user_id' => $userId
            ]);

            $currentMonthTotal = $result[0]['total_current_month'];
            $lastMonthTotal = $result[0]['total_last_month'];
            $lastYearSameMonthTotal = $result[0]['total_same_month_last_year'];

            $variation = 0;
            if ($lastYearSameMonthTotal > 0) {
                $variation = (($currentMonthTotal - $lastYearSameMonthTotal) / $lastYearSameMonthTotal) * 100;
            } elseif ($currentMonthTotal > 0) {
                $variation = 100;
            }

            return [
                "total" => $currentMonthTotal,
                "lastMonth" => $lastMonthTotal,
                "lastYearSameMonth" => $lastYearSameMonthTotal,
                "variation" => round($variation, 2)
            ];

        } catch (Exception $e) {
            Log::error('Error obteniendo unidades vendidas: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            throw new ContabiliumException('UNITS_SOLD_ERROR');
        }
    }



    /**
     * Obtener rango de fechas según el período
     *
     * @param string $period
     * @return array
     */
    private function getDateRangeForPeriod(string $period): array
    {
        switch ($period) {
            case 'current_month':
                return [
                    'start' => date('Y-m-01'),
                    'end' => date('Y-m-t')
                ];
                
            case 'last_month':
                return [
                    'start' => date('Y-m-01', strtotime('first day of last month')),
                    'end' => date('Y-m-t', strtotime('last day of last month'))
                ];
                
            case 'last_year_same_month':
                return [
                    'start' => date('Y-m-01', strtotime('-1 year')),
                    'end' => date('Y-m-t', strtotime('-1 year'))
                ];
                
            default:
                return [
                    'start' => date('Y-m-01'),
                    'end' => date('Y-m-t')
                ];
        }
    }


    /**
     * Obtener facturas pendientes (para el endpoint pendingBills)
     *
     * @param int $userId
     * @param array $filters
     * @return array
     */
    public function getPendingBills(int $userId): array
    {
        try {
            $corte = date('Y-m-d H:i:s'); 

            $pendingBillsQuery = "
                WITH
                    toDateTime('$corte') AS corte,
                    ['NCA','NCB','NCC','NCE','NCM','NCT'] AS NC,
                    {user_id:UInt32} as V_IDUsuario
                SELECT 
                    (
                        (SELECT SUM(c.ImporteTotalNeto) FROM Comprobantes c WHERE NOT has(NC,c.Tipo) AND c.FechaComprobante <= corte AND c.IDUsuario = V_IDUsuario)
                        -
                        (SELECT SUM(c.Saldo) FROM Comprobantes c WHERE has(NC, c.Tipo) AND c.Saldo > 0 AND c.FechaComprobante <= corte AND c.IDUsuario = V_IDUsuario)
                        -
                        (SELECT SUM(c.ImporteTotalNeto) FROM PendientesDeCobroComprobantesCobranzasDetalle c WHERE c.FechaCobranza <= corte AND c.IDUsuario = V_IDUsuario AND c.Saldo = 0 AND has(NC, c.Tipo) AND ifnull(c.IDCobranza,0)!=0)
                    )
                    +
                    (
                        -(SELECT SUM(pdc.Importe) FROM CobranzasDetalle pdc WHERE pdc.FechaCobranza <= corte AND pdc.IDUsuario = V_IDUsuario)
                        -(SELECT SUM(pdc.Importe) FROM PendientesDeCobroCobranzasFormasDePagoSaldoAFavor pdc WHERE pdc.FechaCobranza <= corte AND pdc.IDUsuario = V_IDUsuario)
                    ) AS total
            ";

            $result = $this->select($pendingBillsQuery, [
            'user_id' => $userId
        ]);

            $total = 0;
            if (isset($result[0]['total'])) {
                $total = $result[0]['total'];
            } else {
                $firstRow = $result[0] ?? [];
                foreach ($firstRow as $key => $value) {
                    if (is_numeric($value)) {
                        $total = $value;
                        break;
                    }
                }
            }
            
            return [
                'total' => (float) round($total, 2)
            ];

        } catch (Exception $e) {
            Log::error('Error obteniendo facturas pendientes: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            throw new ContabiliumException('PENDING_BILLS_ERROR');
        }
    }

    /**
     * Obtener la última actualización del dashboard por usuario
     *
     * @param int $userId
     * @return array
     */
    public function getLastDashboardUpdate(int $userId): array
    {
        try {
            $query = "
                SELECT 
                    FechaUltimaActualizacion
                FROM ultima_actualizacion_usuarios 
                WHERE IDUsuario = {user_id:UInt32}
                ORDER BY FechaUltimaActualizacion DESC
                LIMIT 1
            ";

            $result = $this->select($query, [
                'user_id' => $userId
            ]);

            if (empty($result)) {
                return [
                    'lastUpdate' => null
                ];
            }

            // Formatear la fecha a dd/mm/yyyy con validación robusta
            $fecha = $result[0]['FechaUltimaActualizacion'];
            $fechaFormateada = null;
            
            if ($fecha) {
                try {
                    // Intentar diferentes formatos de fecha
                    $formatos = ['Y-m-d H:i:s', 'Y-m-d', 'd/m/Y', 'Y-m-d\TH:i:s\Z'];
                    $fechaObj = null;
                    
                    foreach ($formatos as $formato) {
                        $fechaObj = \DateTime::createFromFormat($formato, $fecha);
                        if ($fechaObj !== false) {
                            break;
                        }
                    }
                    
                    if ($fechaObj !== false) {
                        $fechaFormateada = $fechaObj->format('d/m/Y');
                    } else {
                        // Si no se puede parsear, usar la fecha original
                        $fechaFormateada = $fecha;
                    }
                } catch (\Exception $e) {
                    Log::warning('Error formateando fecha de última actualización: ' . $e->getMessage(), [
                        'fecha_original' => $fecha
                    ]);
                    $fechaFormateada = $fecha;
                }
            }

            return [
                'lastUpdate' => $fechaFormateada
            ];

        } catch (Exception $e) {
            Log::error('Error obteniendo última actualización del dashboard: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            throw new ContabiliumException('LAST_UPDATE_ERROR');
        }
    }

}


  