<?php

namespace App\Repositories\ClickHouse;

use Exception;
use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\Log;
use App\Exceptions\ContabiliumException;
use App\Http\Helper\DashboardDateHelper;
use App\Http\Helper\DashboardDataFormatter;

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
            WHERE IDUsuario = {user_id:UInt32}
            AND Saldo > 0
            AND Tipo NOT IN ('NCA', 'NCB', 'NCC', 'NCM', 'NCE', 'NCT')
        ";

        $result = $this->select($query, [
            'user_id' => $userId
        ]);

        return $result[0]['total'] ?? 0;
    }

    /**
    * Obtener información de moneda del usuario desde ClickHouse
    * @param int $userId
    * @return object|null
    */
    public function getUserAndCurrency(int $userId): ?object
    {
        try {

            $currencyQuery = "
                SELECT 
                    md.IDMoneda as idCurrency,
                    md.IDMonedaBase as idCurrencyBase,
                    md.CodigoMoneda as curencySymbol
                FROM MonedasDefecto md
                WHERE md.IDUsuario = {user_id:UInt32}
            ";

            $currencyResult = $this->select($currencyQuery, [
                'user_id' => $userId
            ]);

        
            if (empty($currencyResult)) {
                return null;
            }

            $currency = $currencyResult[0];
            
            $moneda = new \stdClass();
            $moneda->idCurrency = $currency['idCurrency'];
            $moneda->idCurrencyBase = $currency['idCurrencyBase'];
            $moneda->curencySymbol = $currency['curencySymbol'];

            return $moneda;

        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new ContabiliumException('USER_CURRENCY_ERROR');
        }
    }

    /**
     * Obtener comparación de ventas vs compras
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public function getSalesVsBuys(int $userId, string $reportCurrency = 'ARS', ?string $startDate = null, ?string $endDate = null, ?string $period = null): array
    {
        try {
            $currency = $this->getUserAndCurrency($userId);
            
            if (!$currency) {
                $currency = (object) [
                    'idCurrency' => 1,
                    'idCurrencyBase' => 1,
                    'curencySymbol' => 'ARS'
                ];
            }

            if ($period === 'lastWeek') {
                $salesData = $this->getSalesDataForDays($userId, $reportCurrency, $startDate, $endDate);
                $buysData = $this->getBuysDataForDays($userId, $reportCurrency, $startDate, $endDate);
                $formattedSales = DashboardDataFormatter::formatDaysData($salesData, $startDate, $endDate);
                $formattedBuys = DashboardDataFormatter::formatDaysData($buysData, $startDate, $endDate);
            } elseif ($period === 'currentMonth') {
                $startDateCurrentMonth = (new \DateTime('first day of this month'))->format('Y-m-d 00:00:00');
                $endDateCurrentMonth = (new \DateTime('last day of this month'))->format('Y-m-d 23:59:59');
                $salesData = $this->getSalesDataForWeeks($userId, $reportCurrency, $startDateCurrentMonth, $endDateCurrentMonth);
                $buysData = $this->getBuysDataForWeeks($userId, $reportCurrency, $startDateCurrentMonth, $endDateCurrentMonth);
                $formattedSales = DashboardDataFormatter::formatWeeksData($salesData, $startDateCurrentMonth, $endDateCurrentMonth);
                $formattedBuys = DashboardDataFormatter::formatWeeksData($buysData, $startDateCurrentMonth, $endDateCurrentMonth);
            } else {
                $salesData = $this->getSalesDataForPeriod($userId, $reportCurrency, $startDate, $endDate);
                $buysData = $this->getBuysDataForPeriod($userId, $reportCurrency, $startDate, $endDate);
                $formattedSales = DashboardDataFormatter::formatPeriodData($salesData, $startDate, $endDate);
                $formattedBuys = DashboardDataFormatter::formatPeriodData($buysData, $startDate, $endDate);
            }
            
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
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('SALES_VS_BUYS_ERROR');
        }
    }

    /**
     * Obtener datos de ventas para un periodo
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    private function getSalesDataForPeriod(int $userId, string $reportCurrency = 'ARS', ?string $startDate = null, ?string $endDate = null): array
    {
        try {
            if (empty($startDate) || empty($endDate)) {
                $startDate = (new \DateTime('first day of -5 months'))->format('Y-m-d 00:00:00');
                $endDate = (new \DateTime('last day of this month'))->format('Y-m-d 23:59:59');
            }

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $salesQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDateTime('$startDate') AS period_start,
                    toDateTime('$endDate') AS period_end,
                    toDateTime('$yesterday') AS yesterday
                SELECT 
                    formatDateTime(c.FechaComprobante, '%Y-%m') as x,
                    COALESCE(sum(
                        multiIf(
                            has(NC, c.Tipo),
                            ObtenerImporteTotalMonedaDelRpt(c.ImporteTotalBruto, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(c.ImporteTotalBruto, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ), 0) as y
                FROM Comprobantes AS c
                INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                WHERE c.IDUsuario = V_IDUsuario
                    AND c.FechaComprobante >= period_start
                    AND c.FechaComprobante <= period_end
                    AND c.FechaAlta <= yesterday
                GROUP BY formatDateTime(c.FechaComprobante, '%Y-%m')
                ORDER BY x
            ";

            $result = $this->select($salesQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Obtener datos de ventas por dia (para currentWeek)
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    private function getSalesDataForDays(int $userId, string $reportCurrency = 'ARS', ?string $startDate = null, ?string $endDate = null): array
    {
        try {
            if (empty($startDate) || empty($endDate)) {
                $endDate = (new \DateTime('today'))->format('Y-m-d 23:59:59');
                $startDate = (new \DateTime('-6 days'))->format('Y-m-d 00:00:00');
            }

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $salesQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDateTime('$startDate') AS period_start,
                    toDateTime('$endDate') AS period_end,
                    toDateTime('$yesterday') AS yesterday
                SELECT 
                    formatDateTime(c.FechaComprobante, '%Y-%m-%d') as x,
                    COALESCE(sum(
                        multiIf(
                            has(NC, c.Tipo),
                            ObtenerImporteTotalMonedaDelRpt(c.ImporteTotalBruto, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(c.ImporteTotalBruto, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ), 0) as y
                FROM Comprobantes AS c
                INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                WHERE c.IDUsuario = V_IDUsuario
                    AND c.FechaComprobante >= period_start
                    AND c.FechaComprobante <= period_end
                    AND c.FechaAlta <= yesterday
                GROUP BY formatDateTime(c.FechaComprobante, '%Y-%m-%d')
                ORDER BY x
            ";

            $result = $this->select($salesQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Obtener datos de compras por dia (para currentWeek)
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    private function getBuysDataForDays(int $userId, string $reportCurrency = 'ARS', ?string $startDate = null, ?string $endDate = null): array
    {
        try {
            if (empty($startDate) || empty($endDate)) {
                $endDate = (new \DateTime('today'))->format('Y-m-d 23:59:59');
                $startDate = (new \DateTime('-6 days'))->format('Y-m-d 00:00:00');
            }

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $buysQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDateTime('$startDate') AS period_start,
                    toDateTime('$endDate') AS period_end,
                    toDateTime('$yesterday') AS yesterday
                SELECT 
                    formatDateTime(FechaEmision, '%Y-%m-%d') as x,
                    COALESCE(sum(  
                        multiIf(
                            has(NC, c.Tipo),
                            ObtenerImporteTotalMonedaDelRpt(c.Total, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(c.Total, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ), 0) as y
                FROM Compras AS c
                INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                WHERE c.IDUsuario = V_IDUsuario
                    AND FechaEmision >= period_start
                    AND FechaEmision <= period_end
                    AND FechaAlta <= yesterday
                GROUP BY formatDateTime(FechaEmision, '%Y-%m-%d')
                ORDER BY x
            ";

            $result = $this->select($buysQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            \Log::error('Error en getBuysDataForDays: ' . $e->getMessage(), ['user_id' => $userId]);
            return [];
        }
    }

    /**
     * Obtener datos de ventas por semana (para currentMonth)
     * Obtiene datos por dia, luego se agrupan en semanas en formatWeeksData
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    private function getSalesDataForWeeks(int $userId, string $reportCurrency = 'ARS', ?string $startDate = null, ?string $endDate = null): array
    {
        try {
            if (empty($startDate) || empty($endDate)) {
                $firstDay = new \DateTime('first day of this month');
                $lastDay = new \DateTime('last day of this month');
                $startDate = $firstDay->format('Y-m-d 00:00:00');
                $endDate = $lastDay->format('Y-m-d 23:59:59');
            }

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $salesQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDateTime('$startDate') AS period_start,
                    toDateTime('$endDate') AS period_end,
                    toDateTime('$yesterday') AS yesterday
                SELECT 
                    formatDateTime(c.FechaComprobante, '%Y-%m-%d') as x,
                    COALESCE(sum(
                        multiIf(
                            has(NC, c.Tipo),
                            ObtenerImporteTotalMonedaDelRpt(c.ImporteTotalBruto, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(c.ImporteTotalBruto, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ), 0) as y
                FROM Comprobantes AS c
                INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                WHERE c.IDUsuario = V_IDUsuario
                    AND c.FechaComprobante >= period_start
                    AND c.FechaComprobante <= period_end
                    AND c.FechaAlta <= yesterday
                GROUP BY formatDateTime(c.FechaComprobante, '%Y-%m-%d')
                ORDER BY x
            ";

            $result = $this->select($salesQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Obtener datos de compras por semana (para currentMonth)
     * Obtiene datos por dia, luego se agrupan en semanas en formatWeeksData
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    private function getBuysDataForWeeks(int $userId, string $reportCurrency = 'ARS', ?string $startDate = null, ?string $endDate = null): array
    {
        try {
            if (empty($startDate) || empty($endDate)) {
                $firstDay = new \DateTime('first day of this month');
                $lastDay = new \DateTime('last day of this month');
                $startDate = $firstDay->format('Y-m-d 00:00:00');
                $endDate = $lastDay->format('Y-m-d 23:59:59');
            }

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $buysQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDateTime('$startDate') AS period_start,
                    toDateTime('$endDate') AS period_end,
                    toDateTime('$yesterday') AS yesterday
                SELECT 
                    formatDateTime(FechaEmision, '%Y-%m-%d') as x,
                    COALESCE(sum(  
                        multiIf(
                            has(NC, c.Tipo),
                            ObtenerImporteTotalMonedaDelRpt(c.Total, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(c.Total, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ), 0) as y
                FROM Compras AS c
                INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                WHERE c.IDUsuario = V_IDUsuario
                    AND FechaEmision >= period_start
                    AND FechaEmision <= period_end
                    AND FechaAlta <= yesterday
                GROUP BY formatDateTime(FechaEmision, '%Y-%m-%d')
                ORDER BY x
            ";

            $result = $this->select($buysQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Obtener datos de compras para un periodo
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    private function getBuysDataForPeriod(int $userId, string $reportCurrency = 'ARS', ?string $startDate = null, ?string $endDate = null): array
    {
        try {
            if (empty($startDate) || empty($endDate)) {
                $startDate = (new \DateTime('first day of -5 months'))->format('Y-m-d 00:00:00');
                $endDate = (new \DateTime('last day of this month'))->format('Y-m-d 23:59:59');
            }

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $buysQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDateTime('$startDate') AS period_start,
                    toDateTime('$endDate') AS period_end,
                    toDateTime('$yesterday') AS yesterday

                SELECT 
                    formatDateTime(FechaEmision, '%Y-%m') as x,
                    COALESCE(sum(  
                        multiIf(
                            has(NC, c.Tipo),
                            ObtenerImporteTotalMonedaDelRpt(c.Total, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(c.Total, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ), 0) as y
                FROM Compras AS c
                INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                WHERE c.IDUsuario = V_IDUsuario
                    AND c.FechaEmision >= period_start
                    AND c.FechaEmision <= period_end
                    AND c.FechaAlta <= yesterday
                GROUP BY formatDateTime(FechaEmision, '%Y-%m')
                ORDER BY x
            ";

            $result = $this->select($buysQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            return [];
        }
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
            $limit = min($limit, 100);
            $limit = max($limit, 1);

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            if (!empty($startDate) && !empty($endDate)) {
                $periodStart = $startDate;
                $periodEnd = $endDate;
            } else {
                $periodStart = (new \DateTime('last week monday'))->format('Y-m-d 00:00:00');
                $periodEnd = (new \DateTime('last week sunday'))->format('Y-m-d 23:59:59');
            }
            
            $rankingQuery = "
                WITH
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32}  AS V_IDUsuario, 
                    toDateTime('$periodStart','America/Argentina/Buenos_Aires') AS period_start,
                    toDateTime('$periodEnd','America/Argentina/Buenos_Aires') AS period_end,
                    toDateTime('$yesterday','America/Argentina/Buenos_Aires') AS yesterday,
                    'ARS' AS MonedaReporte
                SELECT
                    c.IDPersona,
                    p.RazonSocial,
                    sum(
                        multiIf(
                            NOT has(NC, c.Tipo),
                                (cd.PrecioUnitario * (1 - (cd.Bonificacion / 100))) * cd.Cantidad,
                            has(NC, c.Tipo),
                                -((cd.PrecioUnitario * (1 - (cd.Bonificacion / 100))) * cd.Cantidad),
                            0
                        )
                        *
                        case
                            when MonedaReporte = 'ARS'
                                and c.IDMoneda IS NOT NULL
                                and coalesce(mb.CodigoISO, 'ARS') != 'ARS'
                                then c.TipoDeCambio

                            when MonedaReporte != 'ARS'
                                and (c.IDMoneda IS NULL or coalesce(mb.CodigoISO, 'ARS') = 'ARS')
                                then toDecimal128(1, 10) / toDecimal128(c.TipoDeCambio, 10)

                            else 1
                        end
                    ) AS ImporteTotal,
                     sum(multiIf(
                                NOT has(NC, c.Tipo), cd.Cantidad,
                                has(NC, c.Tipo), -cd.Cantidad,
                                0
                            )) AS Cantidad
                FROM ComprobantesDetalle AS cd
                JOIN Comprobantes AS c 
                    ON cd.IDComprobante = c.IDComprobante
                    AND c.IDUsuario = V_IDUsuario

                ANY LEFT JOIN Monedas AS m
                    ON c.IDMoneda = m.IDMoneda
                    AND m.IDUsuario = V_IDUsuario

                ANY LEFT JOIN MonedasBase AS mb
                    ON m.IDMonedaBase = mb.IDMonedaBase

                ANY LEFT JOIN (
                    SELECT IDPersona, RazonSocial
                    FROM Personas
                    WHERE IDUsuario = V_IDUsuario
                ) AS p ON c.IDPersona = p.IDPersona

                WHERE
                    cd.IDUsuario = V_IDUsuario
                    AND cd.FechaComprobante >= period_start
                    AND cd.FechaComprobante <= period_end
                    AND c.FechaComprobante >= period_start
                    AND c.FechaComprobante <= period_end
                    AND c.FechaAlta <= yesterday
                GROUP BY c.IDPersona, p.RazonSocial
                HAVING ImporteTotal > 0
                AND Cantidad > 0
                ORDER BY ImporteTotal DESC, Cantidad DESC        
                LIMIT {limit:UInt32};
            ";

            $result = $this->select($rankingQuery, [
                'user_id' => $userId,
                'limit' => $limit
            ]);

            $formattedResult = [];
            foreach ($result as $row) {
                $formattedResult[] = [
                    'customer' => (string) $row['RazonSocial'],
                    'total' => (float) round($row['ImporteTotal'], 6),
                    'totalProduct' => (float) round($row['Cantidad'], 2)
                ];
            }

            // Formatear el rango de fechas
            $dateRange = DashboardDateHelper::formatDateRange($periodStart, $periodEnd);

            return [
                'items' => $formattedResult,
                'dateRange' => $dateRange
            ];

        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('CUSTOMERS_RANKING_ERROR');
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
                    1 AS MonedaReporte          
                SELECT
                    COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(now('America/Argentina/Buenos_Aires'))
                                                AND c.FechaComprobante <= toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))), 0) AS total_mes_actual,
                    COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(addMonths(now('America/Argentina/Buenos_Aires'), -1))
                                                AND c.FechaComprobante < toStartOfMonth(now('America/Argentina/Buenos_Aires'))), 0) AS total_mes_anterior,
                    COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfYear(now('America/Argentina/Buenos_Aires'))
                                                AND c.FechaComprobante <= toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))), 0) AS total_anio_actual
                FROM (
                    SELECT 
                        c.FechaComprobante,
                        (
                            if(has(NC, c.Tipo), -1, 1)
                            * ObtenerImporteTotalMonedaDelRpt(
                                toDecimal128(c.ImporteTotalBruto, 10),   -- Precio
                                c.TipoDeCambio,                          -- TipoDeCambio 
                                md.IDMoneda,                             -- IDMonedaDef (moneda defecto del usuario)
                                c.IDMoneda,                              -- IDMonedaComp (moneda del comprobante)
                                MonedaReporte                            -- BaseDef (1 si la base es ARS)
                            )
                        ) AS monto
                    FROM Comprobantes c
                    INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                    WHERE c.IDUsuario = V_IDUsuario
                    AND c.FechaAlta < toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))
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

        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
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
                    AND c.Fecha <= toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))
                    AND c.FechaAlta < toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))
                ORDER BY c.FechaPrimerVencimiento ASC, c.Fecha ASC, c.Saldo ASC
                LIMIT {limit:UInt32};
            ";

            $items = $this->select($query, [
                'user_id' => $userId,
                'limit' => $limit
            ]);
            
            $formattedResult = [];
            foreach ($items as $row) {
                $date = $row['Fecha'] ?? '';
                $expirationDate = $row['FechaPrimerVencimiento'] ?? '';
                
                // Si viene como datetime, extraer solo la parte de la fecha (Y-m-d)
                if (is_string($date) && strlen($date) > 10) {
                    $date = substr($date, 0, 10);
                }
                if (is_string($expirationDate) && strlen($expirationDate) > 10) {
                    $expirationDate = substr($expirationDate, 0, 10);
                }
                
                $formattedResult[] = [
                    'id' => $row['IDCompra'],
                    'date' => $date,
                    'expirationDate' => $expirationDate,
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
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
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

            if ($currentMonth) {
                $fechaDesde = "toStartOfMonth(now('America/Argentina/Buenos_Aires'))";
                $fechaHasta = "toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))";
            } else {
                $fechaDesde = "toStartOfMonth(addMonths(now('America/Argentina/Buenos_Aires'), -1))";
                $fechaHasta = "toDateTime(formatDateTime(toStartOfMonth(now('America/Argentina/Buenos_Aires')) - INTERVAL 1 SECOND, '%Y-%m-%d 23:59:59'))";
            }

            $fechaAyer = "toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))";

            $query = "
                WITH
                    {user_id:UInt32} AS V_IDUsuario,
                    $fechaDesde AS FechaDesde,
                    $fechaHasta AS FechaHasta,
                    $fechaAyer AS FechaAyer,
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    ['COT','NCT'] AS NOCOMP
                -- DebitoFiscal
                , DebitoFiscal AS (
                    SELECT round(SUM(
                        multiIf(
                            c.Tipo IN NC,
                            ObtenerImporteTotalMonedaDelRpt(t.TotalIVA, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(t.TotalIVA, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ), 2) AS Valor
                    FROM Comprobantes AS c
                    INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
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
                        FROM ComprobantesDetalle AS cd
                        WHERE cd.IDUsuario = V_IDUsuario
                            AND cd.FechaComprobante >= FechaDesde AND cd.FechaComprobante <= FechaHasta
                        GROUP BY cd.IDComprobante
                    ) AS t ON t.IDComprobante = c.IDComprobante
                    WHERE c.IDUsuario = V_IDUsuario
                        AND ((upper(c.Modo) = 'E' AND c.FechaCAE IS NOT NULL) OR upper(c.Modo) = 'T')
                        AND c.FechaComprobante >= FechaDesde AND c.FechaComprobante <= FechaHasta
                        AND c.FechaAlta <= FechaAyer
                        AND c.Tipo NOT IN NOCOMP
                )

                -- CreditoFiscal
                , CreditoFiscal AS (
                    SELECT round(SUM(
                        multiIf(
                            Tipo IN NC,
                            ObtenerImporteTotalMonedaDelRpt(IVA, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(IVA, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) 
                        )
                    ) * -1, 2) AS Valor
                    FROM Compras c
                    INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                    WHERE IDUsuario = V_IDUsuario
                        AND IVA > 0
                        AND Fecha >= FechaDesde AND Fecha <= FechaHasta
                        AND FechaAlta <= FechaAyer
                        AND Tipo NOT IN NOCOMP
                )

                -- PercepcionesIVA
                , PercepcionesIVA AS (
                    SELECT round(SUM(
                        multiIf(
                            Tipo IN NC,        
                            ObtenerImporteTotalMonedaDelRpt((PercepcionIVA + PercepcionRG5329), c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt((PercepcionIVA + PercepcionRG5329), c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ) * -1, 2) AS Valor
                    FROM Compras c
                    INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
                    WHERE IDUsuario = V_IDUsuario
                        AND (PercepcionIVA>0 OR PercepcionRG5329>0)
                        AND Fecha >= FechaDesde AND Fecha <= FechaHasta
                        AND FechaAlta <= FechaAyer
                        AND Tipo NOT IN NOCOMP
                )

                -- RetencionesIVA
                , RetencionesIVA AS (
                    SELECT round(SUM(
                        multiIf(c.Tipo IN NC, cr.Importe * -1, cr.Importe)
                    ) * -1, 2) AS Valor
                    FROM Cobranzas AS c
                    INNER JOIN CobranzasRetenciones AS cr ON cr.IDCobranza = c.IDCobranza
                    WHERE c.IDUsuario = V_IDUsuario
                        AND cr.Tipo='IVA'
                        AND c.FechaCobranza >= FechaDesde AND c.FechaCobranza <= FechaHasta
                        AND c.FechaAlta <= FechaAyer
                        AND ((upper(c.Modo)='E' AND c.FechaCAE IS NOT NULL AND c.FechaCAE <> '') OR upper(c.Modo)='T')
                        AND c.Tipo NOT IN NOCOMP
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
            
            $debitoFiscal = (float) ($row['DebitoFiscal'] ?? 0);
            $creditoFiscal = (float) ($row['CreditoFiscal'] ?? 0);
            $percepcionesIVA = (float) ($row['PercepcionesIVA'] ?? 0);
            $retencionesIVA = (float) ($row['RetencionesIVA'] ?? 0);
            $posicionIVA = (float) ($row['PosicionIVA'] ?? 0);

            return [
                "salesVat" => $debitoFiscal,      // IVA de ventas (Débito Fiscal)
                "buysVat" => $creditoFiscal + $retencionesIVA + $percepcionesIVA,      // IVA de compras (Crédito Fiscal)
                "totalVat" => $posicionIVA        // Posición total de IVA
            ];

        } catch (ContabiliumException $e) {
            throw $e;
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
                    {user_id:UInt32} AS V_IDUsuario,
                    now('America/Argentina/Buenos_Aires') AS ts_now,
                    toStartOfMonth(ts_now) AS cur_month_start,
                    toStartOfMonth(ts_now - INTERVAL 1 MONTH) AS last_month_start,
                    toStartOfMonth(ts_now - INTERVAL 1 YEAR) AS last_year_month_start,
                    toStartOfMonth(ts_now - INTERVAL 1 YEAR + INTERVAL 1 MONTH) AS last_year_month_end,
                    toStartOfDay(ts_now) AS today_start
                SELECT
                    period,
                    sum(amount) AS Total
                FROM
                (
                    SELECT
                        multiIf(
                            c.FechaComprobante >= cur_month_start
                                AND c.FechaComprobante < today_start,
                                'total_current_month',
                            c.FechaComprobante >= last_month_start
                                AND c.FechaComprobante < cur_month_start,
                                'total_last_month',
                            c.FechaComprobante >= last_year_month_start
                                AND c.FechaComprobante < last_year_month_end,
                                'total_same_month_last_year',
                            ''
                        ) AS period,
                        cd.Cantidad * if(c.Tipo IN NC, -1, 1) AS amount
                    FROM Comprobantes AS c
                    INNER JOIN ComprobantesDetalle AS cd
                        ON c.IDComprobante = cd.IDComprobante
                    AND c.IDUsuario = cd.IDUsuario
                    WHERE c.IDUsuario = V_IDUsuario
                    AND cd.IDConcepto IS NOT NULL
                    AND c.FechaComprobante >= last_year_month_start
                    AND c.FechaComprobante < today_start
                    AND c.FechaAlta < today_start
                )
                WHERE period != ''
                GROUP BY period
            ";

            $result = $this->select($query, [
                'user_id' => $userId
            ]);

            $totals = [
                'total_current_month' => 0,
                'total_last_month' => 0,
                'total_same_month_last_year' => 0,
            ];
            
            foreach ($result as $row) {
                $totals[$row['period']] = $row['Total'];
            }
            
            $currentMonthTotal = $totals['total_current_month'];
            $lastMonthTotal = $totals['total_last_month'];
            $lastYearSameMonthTotal = $totals['total_same_month_last_year'];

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

        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new ContabiliumException('UNITS_SOLD_ERROR');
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
            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $pendingBillsQuery = "
                    WITH
                        toDateTime('$yesterday', 'America/Argentina/Buenos_Aires') AS corte,
                        {user_id:UInt32} AS v_idusuario
                    SELECT
                        sumIf(SaldoTotal, SaldoTotal < 0) AS SaldoAFavor, 
                        sumIf(SaldoVencido, SaldoTotal >= 0 AND abs(SaldoVencido) > 0.01) AS Vencidas, 
                        sumIf(SaldoPorVencer, SaldoTotal >= 0 AND abs(SaldoPorVencer) > 0.01) AS PorVencer,
                        sum(SaldoTotal) AS PendienteDeCobro
                    FROM
                    (
                        SELECT
                            IDPersona,
                            sumIf(Importe, Fecha <= corte) AS SaldoTotal,
                            sumIf(Importe, FechaVencimiento <= corte) AS SaldoVencido, 
                            sumIf(Importe, FechaVencimiento > corte) AS SaldoPorVencer
                        FROM PendientesCobro
                        WHERE IDUsuario = v_idusuario
                        GROUP BY IDPersona
                    ) pc
                    WHERE abs(SaldoTotal) > 0.01; 
            ";

            $result = $this->select($pendingBillsQuery, [
                'user_id' => $userId
            ]);

            $row = $result[0] ?? [];
            $creditBalance = (float) ($row['SaldoAFavor'] ?? 0);
            $expired = (float) ($row['Vencidas'] ?? 0);
            $upcoming = (float) ($row['PorVencer'] ?? 0);
            $pendienteDeCobro = (float) ($row['PendienteDeCobro'] ?? 0);
            
            return [
                'total' => (float) $pendienteDeCobro,
                'expired' => (float) $expired,
                'upcoming' => (float) $upcoming,
                'creditBalance' => (float) $creditBalance
            ];

        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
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
                    $fechaFormateada = $fecha;
                }
            }

            return [
                'lastUpdate' => $fechaFormateada
            ];

        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new ContabiliumException('LAST_UPDATE_ERROR');
        }
    }

    /**
     * Obtener stock mínimo (ClickHouse) - para Argentina
     *
     * @param int $userId
     * @return array
     */
    public function getMinimumStock(int $userId): array
    {
        try {
            $query = "
                WITH
                    {user_id:UInt32} AS V_IDUsuario
                SELECT
                    c.Tipo,
                    count(1) AS TotalMinimunStock
                FROM Conceptos c
                INNER JOIN StockConceptos AS s 
                    ON s.IDConcepto = c.IDConcepto 
                    AND s.IDUsuario = c.IDUsuario
                WHERE 
                    c.IDUsuario = V_IDUsuario
                    AND c.Tipo IN ('P', 'C')
                    AND c.Estado = 'A'
                    AND s.StockMinimo > 0
                    AND (s.Stock - s.Reserva) <= s.StockMinimo
                GROUP BY
                    c.Tipo;
            ";

            $results = $this->select($query, [
                'user_id' => $userId
            ]);

            $totalProducts = 0;
            $totalCombos = 0;

            foreach ($results as $row) {
                if ($row['Tipo'] === 'P') {
                    $totalProducts = (int) $row['TotalMinimunStock'];
                } elseif ($row['Tipo'] === 'C') {
                    $totalCombos = (int) $row['TotalMinimunStock'];
                }
            }

            return [
                'totalProducts' => $totalProducts,
                'totalCombos' => $totalCombos
            ];
        } catch (Exception $e) {
            throw new ContabiliumException('MINIMUM_STOCK_ERROR');
        }
    }

    /**
     * Verificar si el usuario tiene el addin PDV activo
     *
     * @param int $userId
     * @return bool
     */
    private function hasAddinPdv(int $userId): bool
    {
        try {
            $addinQuery = "
                SELECT TOP 1
                    a.IDAddin AS id,
                    a.Nombre AS name
                FROM Addins a
                INNER JOIN UsuarioAddins ua 
                    ON a.IDAddin = ua.IDAddin
                WHERE 
                    ua.IDUsuario = ?
                    AND a.IDAddin = 23
                    AND ua.FechaHasta > GETDATE()
            ";
            $addin = \DB::connection('ar')->select($addinQuery, [$userId]);
            return !empty($addin);
        } catch (\Exception $e) {
            Log::warning('Error al verificar addin PDV', [
                'userId' => $userId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Obtener ventas por canal (ClickHouse)
     *
     * @param int $userId
     * @param string $period
     * @param string $channelsId
     * @return array
     */
    public function getSalesByChannel(int $userId, string $period = 'last3Months', string $channelsId = ''): array
    {
        try {
            $dateRange = DashboardDateHelper::calculateDateRangeForPeriod($period);
            $fechaDesde = $dateRange['start'];
            $fechaHasta = $dateRange['end'];

            $yesterday = (new DateTime('yesterday 23:59:59', new DateTimeZone('America/Argentina/Buenos_Aires')))
            ->format('Y-m-d H:i:s');

            $isTop5Mode = ($channelsId === '1');
            $integracionesArray = [];
            
            if (!empty($channelsId) && !$isTop5Mode) {
                $integracionesArray = array_map('trim', explode(',', $channelsId));
                $integracionesArray = array_filter($integracionesArray, function($id) {
                    return !empty($id) && is_numeric($id);
                });
                $integracionesArray = array_map('intval', $integracionesArray);
            }

            $hasAddinPdv = false;
            if ($isTop5Mode) {
                $hasAddinPdv = $this->hasAddinPdv($userId);
            } else if (!empty($integracionesArray) && in_array(3, $integracionesArray)) {
                $hasAddinPdv = true;
            }

            $integracionesParaQuery = array_filter($integracionesArray, function($id) {
                return $id != 2 && $id != 3;
            });

            $integracionesStr = empty($integracionesParaQuery) ? '[]' : '[' . implode(', ', $integracionesParaQuery) . ']';
            
            $isApp = (in_array(2, $integracionesArray, true) || $isTop5Mode) ? 1 : 0;
            $isPos = ($hasAddinPdv && (in_array(3, $integracionesArray, true) || $isTop5Mode)) ? 1 : 0;

            $query = "
                WITH
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDate('$fechaDesde') AS FechaDesde,
                    toDateTime('$fechaHasta') AS FechaHasta,
                    toDateTime('$yesterday') AS FechaAyer,
                    $integracionesStr AS V_Integraciones,
                    $isApp AS V_IncluirApp,
                    $isPos AS V_IncluirPDV
                , Datos AS (
                    SELECT
                        c.IDComprobante,
                        c.Tipo,
                        c.IDMoneda,
                        c.TipoDeCambio,
                        CASE
                            WHEN c.IDOrigenPos = 1 THEN 1          -- PDV
                            WHEN c.IDIntegracion IS NULL THEN 0    -- App
                            ELSE c.IDIntegracion
                        END AS IDIntegracion,
                        if(c.IDIntegracion IS NULL, 1, 0) AS EsApp,
                        if(c.IDOrigenPos = 1, 1, 0) AS EsPos,
                        (
                            ObtenerImporteTotalMonedaDelRpt(
                                c.ImporteTotalBruto,
                                c.TipoDeCambio,
                                md.IDMoneda,
                                c.IDMoneda,
                                md.IDMonedaBase
                            ) * if(has(NC, c.Tipo), -1, 1) 
                        ) AS ImporteTotalBruto

                    FROM Comprobantes AS c
                    INNER JOIN MonedasDefecto md 
                        ON md.IDUsuario = c.IDUsuario
                    LEFT JOIN OrigenPos o ON c.IDOrigenPos = o.ID
                    WHERE
                        c.IDUsuario = V_IDUsuario
                        AND c.FechaComprobante BETWEEN FechaDesde AND FechaHasta
                        AND c.FechaAlta <= FechaAyer
                        AND (
                            (V_IncluirApp = 1 AND c.IDIntegracion IS NULL)
                            OR (V_IncluirPDV = 1 AND c.IDOrigenPos = 1)
                            OR (
                                c.IDIntegracion IS NOT NULL
                                AND (
                                    V_Integraciones != []
                                    OR V_IncluirApp = 1
                                    OR V_IncluirPDV = 1
                                )
                            )
                        )
                        AND (
                            V_Integraciones = []
                            OR has(
                                V_Integraciones,
                                CASE
                                    WHEN c.IDOrigenPos = 1 THEN 1
                                    WHEN c.IDIntegracion IS NULL THEN 0
                                    ELSE c.IDIntegracion
                                END
                            )
                        )
                )
                , Parametros AS (
                    SELECT
                        IDIntegracion,
                        maxIf(Valor, Clave = 'Email') AS Email,
                        maxIf(Valor, Clave = 'AccountName') AS AccountName,
                        maxIf(Valor, Clave = 'Nickname') AS Nickname
                    FROM ParametrosIntegracion
                    WHERE IDIntegracion IN (
                        SELECT DISTINCT IDIntegracion
                        FROM Integraciones
                        WHERE IDUsuario = V_IDUsuario
                    )
                    GROUP BY IDIntegracion
                )
                , IntegracionesFiltradas AS (
                    SELECT i.IDIntegracion, i.Tipo
                    FROM Integraciones AS i
                    WHERE
                        i.IDUsuario = V_IDUsuario
                        AND (V_Integraciones = [] OR has(V_Integraciones, i.IDIntegracion))
                        AND i.FechaEliminacion IS NULL
                    UNION ALL
                    SELECT 0, 'App' WHERE V_IncluirApp = 1
                    UNION ALL
                    SELECT 1, 'PDV' WHERE V_IncluirPDV = 1
                )
                -- RESULTADO FINAL
                SELECT
                    i.Tipo AS Tipo,
                    CASE
                        WHEN i.Tipo = 'PDV' THEN 'Punto de venta'
                        WHEN i.Tipo = 'App' THEN 'Web'
                        ELSE ifNull(p.Nickname, '')
                    END AS Nickname,
                    ifNull(p.Email, '') AS Email,
                    ifNull(p.AccountName, '') AS AccountName,
                    sum(d.ImporteTotalBruto) AS ImporteTotalBruto,
                    i.IDIntegracion
                FROM IntegracionesFiltradas AS i
                    LEFT JOIN Datos AS d ON i.IDIntegracion = d.IDIntegracion
                    LEFT JOIN Parametros AS p ON i.IDIntegracion = p.IDIntegracion
                GROUP BY
                    i.Tipo, Nickname, Email, AccountName, i.IDIntegracion
                ORDER BY ImporteTotalBruto DESC
                LIMIT 5;
            ";

            $results = $this->select($query, [
                'user_id' => $userId
            ]);

            $items = [];
            $total = 0;
            
            foreach ($results as $row) {
                $idIntegracion = (int)($row['i.IDIntegracion'] ?? 0);
                $importeTotalNeto = (float)($row['ImporteTotalBruto'] ?? 0);
                
                $tipo = trim($row['Tipo'] ?? '');
                
                if (!$hasAddinPdv && ($tipo === 'PDV' || $idIntegracion === 1)) {
                    continue;
                }
                
                $email = trim($row['Email'] ?? '');
                $nickname = trim($row['Nickname'] ?? '');
                $accountName = trim($row['AccountName'] ?? '');
                
                if ($tipo === 'App' || $idIntegracion === 0) {
                    $name = 'App - Web';
                } elseif ($tipo === 'PDV' || $idIntegracion === 1) {
                    $name = 'PDV - Punto de venta';
                } else {
                    $name = "#{$idIntegracion}";
                    
                    if (!empty($email)) {
                        $name .= " - {$email}";
                    } else {
                        $name .= " -";
                    }
                    
                    $nameOrAccount = !empty($nickname) ? $nickname : $accountName;
                    if (!empty($nameOrAccount)) {
                        $name .= " {$nameOrAccount}";
                    }
                }

                if (!$isTop5Mode && !empty($integracionesArray)) {
                    $shouldInclude = ($idIntegracion === 0 && in_array(2, $integracionesArray)) 
                        || ($idIntegracion === 1 && in_array(3, $integracionesArray))
                        || ($idIntegracion !== 0 && $idIntegracion !== 1 && in_array($idIntegracion, $integracionesArray));
                    if (!$shouldInclude) continue;
                }

                $items[] = [
                    'id' => $idIntegracion,
                    'name' => $name,
                    'total' => round($importeTotalNeto, 2)
                ];
                $total += $importeTotalNeto;
            }

            $total = round($total, 2);
            array_walk($items, function(&$item) use ($total) {
                $item['percent'] = round($total > 0 ? ($item['total'] / $total) * 100 : 0, 2);
            });
            usort($items, fn($a, $b) => $b['total'] <=> $a['total']);

            if ($isTop5Mode) {
                $items = array_slice($items, 0, 5);
            }

            return ['items' => $items, 'total' => $total];
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }


}




