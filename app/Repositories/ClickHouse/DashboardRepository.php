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
     * Preparar query reemplazando nombres de tabla según validación
     *
     * @param string $query
     * @param array $tableNames Array de nombres de tabla a validar
     * @return string Query con nombres de tabla reemplazados
     * @throws ContabiliumException
     */
    private function prepareQuery(string $query, array $tableNames): string
    {
        // Validar todas las tablas y obtener el mapeo
        $tableMap = $this->validateTables($tableNames);
        
        // Reemplazar cada tabla en la query
        $preparedQuery = $query;
        foreach ($tableMap as $originalTable => $replacementTable) {
            if ($originalTable !== $replacementTable) {
                // Reemplazo directo respetando límites de palabras para evitar reemplazos parciales
                $preparedQuery = preg_replace(
                    '/\b' . preg_quote($originalTable, '/') . '\b/',
                    $replacementTable,
                    $preparedQuery
                );
            }
        }
        
        return $preparedQuery;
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

        $query = $this->prepareQuery($query, ['Compras']);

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
            
            // Si no hay moneda, usar valores por defecto
            if (!$currency) {
                $currency = (object) [
                    'idCurrency' => 1,
                    'idCurrencyBase' => 1,
                    'curencySymbol' => 'ARS'
                ];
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
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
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
        try {
            $salesQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario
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
                    AND FechaComprobante >= toDateTime(addMonths(toStartOfMonth(toDate(now('America/Argentina/Buenos_Aires'))), -5))
                    AND FechaComprobante <= toDateTime(toStartOfDay(now('America/Argentina/Buenos_Aires')) - INTERVAL 1 SECOND)
                GROUP BY formatDateTime(c.FechaComprobante, '%Y-%m')
                ORDER BY x
            ";

            $salesQuery = $this->prepareQuery($salesQuery, ['Comprobantes']);

            $result = $this->select($salesQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            return [];
        }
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
        try {
            $buysQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32} AS V_IDUsuario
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
                    AND FechaEmision >= toDateTime(addMonths(toStartOfMonth(toDate(now('America/Argentina/Buenos_Aires'))), -5))
                    AND FechaEmision <= toDateTime(toStartOfDay(now('America/Argentina/Buenos_Aires')) - INTERVAL 1 SECOND)
                GROUP BY formatDateTime(FechaEmision, '%Y-%m')
                ORDER BY x
            ";

            $buysQuery = $this->prepareQuery($buysQuery, ['Compras']);

            $result = $this->select($buysQuery, [
                'user_id' => $userId
            ]);

            return is_array($result) ? $result : [];
        } catch (\Exception $e) {
            return [];
        }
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
                // Usar la semana previa de lunes a domingo por defecto
                $periodStart = (new \DateTime('last week monday'))->format('Y-m-d 00:00:00');
                $periodEnd = (new \DateTime('last week sunday'))->format('Y-m-d 23:59:59');
            }
            
            $rankingQuery = "
                WITH
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    {user_id:UInt32}  AS V_IDUsuario, 
                    toDateTime('$periodStart','America/Argentina/Buenos_Aires') AS period_start,
                    toDateTime('$periodEnd','America/Argentina/Buenos_Aires') AS period_end,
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
                GROUP BY c.IDPersona, p.RazonSocial
                HAVING ImporteTotal > 0
                AND Cantidad > 0
                ORDER BY ImporteTotal DESC, Cantidad DESC        
                LIMIT {limit:UInt32};
            ";

            $rankingQuery = $this->prepareQuery($rankingQuery, [
                'ComprobantesDetalle',
                'Comprobantes',
                'Monedas',
                'MonedasBase',
                'Personas'
            ]);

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
            $dateRange = $this->formatDateRange($periodStart, $periodEnd);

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
     * Formatear rango de fechas como DD/MM al DD/MM
     *
     * @param string $startDate
     * @param string $endDate
     * @return string
     */
    private function formatDateRange(string $startDate, string $endDate): string
    {
        try {
            // Extraer solo la fecha (sin hora) si viene con hora
            $startDateOnly = explode(' ', $startDate)[0];
            $endDateOnly = explode(' ', $endDate)[0];
            
            // Validar que las fechas no estén vacías
            if (empty($startDateOnly) || empty($endDateOnly)) {
                return 'N/A';
            }
            
            $start = new \DateTime($startDateOnly);
            $end = new \DateTime($endDateOnly);
            
            return $start->format('d/m') . ' al ' . $end->format('d/m');
        } catch (\Exception $e) {
            // En caso de error, devolver un formato por defecto
            return 'N/A';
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
                    md.IDMoneda as idCurrency,
                    md.IDMonedaBase as idCurrencyBase,
                    md.CodigoMoneda as curencySymbol
                FROM MonedasDefecto md
                WHERE md.IDUsuario = {user_id:UInt32}
            ";

            $currencyQuery = $this->prepareQuery($currencyQuery, ['MonedasDefecto']);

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
                ) c;
            ";

            $query = $this->prepareQuery($query, ['Comprobantes', 'MonedasDefecto']);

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
                ORDER BY c.FechaPrimerVencimiento ASC, c.Fecha ASC
                LIMIT {limit:UInt32};
            ";

            $query = $this->prepareQuery($query, ['Compras', 'Personas', 'Monedas', 'MonedasBase']);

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
            // Calcular fechas según el parámetro currentMonth
            if ($currentMonth) {
                // Mes actual - desde el primer día a las 00:00:00 hasta ayer a las 23:59:59
                $fechaDesde = "toStartOfMonth(now('America/Argentina/Buenos_Aires'))";
                $fechaHasta = "toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))";
            } else {
                // Mes anterior - desde el primer día a las 00:00:00 hasta el último día a las 23:59:59
                $fechaDesde = "toStartOfMonth(addMonths(now('America/Argentina/Buenos_Aires'), -1))";
                $fechaHasta = "toDateTime(formatDateTime(toStartOfMonth(now('America/Argentina/Buenos_Aires')) - INTERVAL 1 SECOND, '%Y-%m-%d 23:59:59'))";
            }

            $query = "
                WITH
                    {user_id:UInt32} AS V_IDUsuario,
                    $fechaDesde AS FechaDesde,
                    $fechaHasta AS FechaHasta

                -- DebitoFiscal
                , DebitoFiscal AS (
                    SELECT round(SUM(
                        multiIf(
                            c.Tipo IN ('NCA','NCB','NCC','NCE','NCM'),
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
                            ObtenerImporteTotalMonedaDelRpt(IVA, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt(IVA, c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) 
                        )
                    ) * -1, 2) AS Valor
                    FROM Compras c
                    INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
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
                            ObtenerImporteTotalMonedaDelRpt((PercepcionIVA + PercepcionRG5329), c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase) * (-1),
                            ObtenerImporteTotalMonedaDelRpt((PercepcionIVA + PercepcionRG5329), c.TipoDeCambio, md.IDMoneda, c.IDMoneda, md.IDMonedaBase)
                        )
                    ) * -1, 2) AS Valor
                    FROM Compras c
                    INNER JOIN MonedasDefecto md ON c.IDUsuario = md.IDUsuario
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
                        AND ((upper(c.Modo)='E' AND c.FechaCAE IS NOT NULL AND c.FechaCAE <> '') OR upper(c.Modo)='T')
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

            $query = $this->prepareQuery($query, [
                'Comprobantes',
                'ComprobantesDetalle',
                'MonedasDefecto',
                'Compras',
                'Cobranzas',
                'CobranzasRetenciones'
            ]);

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
                    {user_id:UInt32} AS V_IDUsuario
                SELECT
                    COALESCE(SUM(total) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(now('America/Argentina/Buenos_Aires'))
                                                AND c.FechaComprobante <= toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))), 0) AS total_current_month,
                    COALESCE(SUM(total) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(addMonths(now('America/Argentina/Buenos_Aires'), -1))
                                                AND c.FechaComprobante < toStartOfMonth(now('America/Argentina/Buenos_Aires'))), 0) AS total_last_month,
                    COALESCE(SUM(total) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(addYears(now('America/Argentina/Buenos_Aires'), -1))
                                                AND c.FechaComprobante < toStartOfMonth(addMonths(addYears(now('America/Argentina/Buenos_Aires'), -1), 1))), 0) AS total_same_month_last_year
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
                        AND cd.IDConcepto IS NOT NULL
                        AND c.FechaComprobante >= toStartOfMonth(addYears(now(), -1))  
                    GROUP BY c.FechaComprobante
                ) c;
            ";

            $query = $this->prepareQuery($query, ['Comprobantes', 'ComprobantesDetalle']);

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

        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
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
            $fechaHasta = "toDateTime(concat(toString(toDate(now('America/Argentina/Buenos_Aires') - INTERVAL 1 DAY)), ' 23:59:59'))";
            
            $pendingBillsQuery = "
                SELECT sum(pc.Saldo) as total FROM (
                    SELECT IDPersona, sum(Importe) AS Saldo
                    FROM PendientesCobro
                    WHERE Fecha < $fechaHasta
                        AND IDUsuario = {user_id:UInt32}
                    GROUP BY IDUsuario, IDPersona
                    HAVING sum(Importe) > 0.01 OR sum(Importe) < -0.01
                ) pc 
            ";

            $pendingBillsQuery = $this->prepareQuery($pendingBillsQuery, ['PendientesCobro']);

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

            $query = $this->prepareQuery($query, ['ultima_actualizacion_usuarios']);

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

}


  