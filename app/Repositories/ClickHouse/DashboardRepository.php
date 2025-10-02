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
    public function getSalesVsBuys(int $userId, string $startDate = '', string $endDate = ''): array
    {
        try {

            // Obtener información de moneda del usuario
            $currency = $this->getUserAndCurrency($userId);
            
            if (!$currency) {
                throw new \Exception('No se pudo obtener la información de moneda del usuario');
            }

            // Obtener ventas de los últimos 6 meses

            $salesData = $this->getSalesDataForSixMonths($userId, $currency->idCurrency);
          
            // Obtener compras de los últimos 6 meses
            $buysData = $this->getBuysDataForSixMonths($userId, $currency->idCurrency);
            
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
            // throw new ContabiliumException('INTERNAL_CODE_ERROR');
            // Temporal: retornar datos mockeados
            return [
                [
                    "name" => "Ventas",
                    "data" => [
                        ["x" => "MAR 2025", "y" => 171520],
                        ["x" => "ABR 2025", "y" => 152000],
                        ["x" => "MAY 2025", "y" => 50804708],
                        ["x" => "JUN 2025", "y" => 162429],
                        ["x" => "JUL 2025", "y" => 360945],
                        ["x" => "AGO 2025", "y" => 267886]
                    ]
                ],
                [
                    "name" => "Compras", 
                    "data" => [
                        ["x" => "MAR 2025", "y" => 0],
                        ["x" => "ABR 2025", "y" => 0],
                        ["x" => "MAY 2025", "y" => 10683850],
                        ["x" => "JUN 2025", "y" => 0],
                        ["x" => "JUL 2025", "y" => 799250],
                        ["x" => "AGO 2025", "y" => 550000]
                    ]
                ],
                [
                    "lastUpdate" => null,
                    "Currency" => "CLP"
                ]
            ];
        }
    }

    /**
     * Obtener datos de ventas para los últimos 6 meses
     *
     * @param int $userId
     * @param int $currencyId
     * @return array
     */
    private function getSalesDataForSixMonths(int $userId, int $currencyId): array
    {
        $salesQuery = "
            SELECT 
                formatDateTime(FechaComprobante, '%Y-%m') as x,
                sum(
                    if(
                        {currency_id:UInt32} = IDMoneda,
                        -- mismo IDMoneda => usar importe tal cual
                        toFloat64(
                            if(substring(Tipo, 1, 2) = 'NC', ImporteTotalBruto * -1, ImporteTotalBruto)
                        ),
                        -- distinto IDMoneda => multiplicar o dividir
                        toFloat64(
                            if(substring(Tipo, 1, 2) = 'NC', ImporteTotalBruto * -1, ImporteTotalBruto) * TipoDeCambio
                        )
                    )
                ) as y
            FROM Comprobantes 
            WHERE IDUsuario = {user_id:UInt32}
            AND FechaComprobante >= addMonths(toStartOfMonth(today()), -5)
            AND FechaComprobante <= today()
            GROUP BY formatDateTime(FechaComprobante, '%Y-%m')
            ORDER BY x
        ";

        return $this->select($salesQuery, [
            'user_id' => $userId,
            'currency_id' => $currencyId
        ]);
    }

    /**
     * Obtener datos de compras para los últimos 6 meses
     *
     * @param int $userId
     * @param int $currencyId
     * @return array
     */
    private function getBuysDataForSixMonths(int $userId, int $currencyId): array
    {
        $buysQuery = "
            SELECT 
                formatDateTime(FechaEmision, '%Y-%m') as x,
                sum(
                    if(
                        {currency_id:UInt32} = IDMoneda,
                        toFloat64(
                            if(substring(Tipo, 1, 2) = 'NC', Total * -1, Total)
                        ),
                        toFloat64(
                            if(substring(Tipo, 1, 2) = 'NC', Total * -1, Total) * TipoDeCambio
                        )
                    )
                ) as y
            FROM Compras 
            WHERE IDUsuario = {user_id:UInt32}
            AND FechaEmision >= addMonths(toStartOfMonth(today()), -5)
            AND FechaEmision <= today()
            GROUP BY formatDateTime(FechaEmision, '%Y-%m')
            ORDER BY x
        ";

        $result = $this->select($buysQuery, [
            'user_id' => $userId,
            'currency_id' => $currencyId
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
     * @return array
     */
    public function getCustomersRanking(int $userId, string $startDate = '', string $endDate = '', int $limit = 5): array
    {
        try {

            $lastWeekStart = $this->getLastWeekStart();
            $lastWeekEnd = $this->getLastWeekEnd();
            
            $rankingQuery = "
                WITH 
                    ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                    ['NDA','NDB','NDC','NDT','NDE','NDM'] AS ND,
                    {user_id:UInt32} AS V_IDUsuario,
                    toDate('$lastWeekStart') AS week_start,
                    toDate('$lastWeekEnd') AS week_end
                SELECT
                    c.IDPersona,
                    p.RazonSocial,
                    sum(
                        multiIf(
                            NOT has(NC, c.Tipo),  cd.PrecioUnitario*cd.Cantidad,
                            has(NC, c.Tipo) AND NOT has(ND, c.Tipo), -cd.PrecioUnitario *cd.Cantidad,
                            0
                        )
                    ) AS ImporteTotal,
                    sum(cd.Cantidad) AS Cantidad
                FROM ComprobantesDetalle AS cd
                JOIN Comprobantes AS c ON cd.IDComprobante = c.IDComprobante AND c.IDUsuario = V_IDUsuario
                ANY LEFT JOIN (
                    SELECT IDPersona, RazonSocial
                    FROM Personas
                    WHERE IDUsuario = V_IDUsuario
                ) AS p ON c.IDPersona = p.IDPersona
                WHERE
                    cd.IDUsuario = V_IDUsuario
                    AND cd.FechaComprobante >= week_start
                    AND cd.FechaComprobante <= week_end
                    AND c.FechaComprobante >= week_start
                    AND c.FechaComprobante <= week_end
                GROUP BY c.IDPersona, p.RazonSocial
                ORDER BY ImporteTotal DESC, Cantidad DESC
                LIMIT {limit:UInt32}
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
                    'totalProduct' => (int) $row['Cantidad']
                ];
            }

            return $formattedResult;

        } catch (\Exception $e) {
            // throw new ContabiliumException('INTERNAL_CODE_ERROR');
            // Temporal: retornar datos mockeados
            return [
                [
                    "customer" => "Cliente Ejemplo 1",
                    "total" => 15000.50,
                    "totalProduct" => 25
                ],
                [
                    "customer" => "Cliente Ejemplo 2", 
                    "total" => 12000.75,
                    "totalProduct" => 18
                ],
                [
                    "customer" => "Cliente Ejemplo 3",
                    "total" => 8500.25,
                    "totalProduct" => 12
                ],
                [
                    "customer" => "Cliente Ejemplo 4",
                    "total" => 6200.00,
                    "totalProduct" => 8
                ],
                [
                    "customer" => "Cliente Ejemplo 5",
                    "total" => 4500.30,
                    "totalProduct" => 6
                ]
            ];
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

            // $currencyQuery = "
            //     SELECT 
            //         m.IDMoneda as idCurrency,
            //         m.IDMonedaBase as idCurrencyBase,
            //         mb.CodigoMoneda as curencySymbol
            //     FROM Monedas m
            //     LEFT JOIN MonedasBase mb ON m.IDMonedaBase = mb.IDMonedaBase
            //     WHERE m.IDUsuario = {user_id:UInt32} 
            //     AND m.PorDefecto = 1
            //     LIMIT 1
            // ";

            $currencyQuery = "
                SELECT 
                    m.IDMoneda as idCurrency,
                    m.IDMonedaBase as idCurrencyBase,
                    mb.CodigoMoneda as curencySymbol
                FROM Monedas m
                LEFT JOIN MonedasBase mb ON m.IDMonedaBase = mb.IDMonedaBase
                WHERE m.IDUsuario = {user_id:UInt32} 
                AND m.Activa = 1
                LIMIT 1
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

        } catch (Exception $e) {
            // throw new ContabiliumException('INTERNAL_CODE_ERROR');
            // Temporal: retornar datos mockeados
            $moneda = new \stdClass();
            $moneda->idCurrency = 3195;
            $moneda->idCurrencyBase = 3195;
            $moneda->curencySymbol = '$';
            return $moneda;
        }
    }

    /**
     * Obtener ventas del mes, mes anterior y año actual
     *
     * @param int $userId
     * @return array
     */
    public function getSales(int $userId): array
    {
        try {
            $currency = $this->getUserAndCurrency($userId);
            $currencyId = $currency ? $currency->idCurrency : 1;
            
            $query = "
            WITH 
                ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                {id_moneda:UInt32} AS MONEDA_REF
            SELECT
                COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(now())
                                            AND c.FechaComprobante < toStartOfMonth(addMonths(now(), 1))), 0) AS total_current_month,

                COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfMonth(addMonths(now(), -1))
                                            AND c.FechaComprobante < toStartOfMonth(now())), 0) AS total_last_month,

                COALESCE(SUM(monto) FILTER (WHERE c.FechaComprobante >= toStartOfYear(now())
                                            AND c.FechaComprobante < toStartOfYear(addYears(now(), 1))), 0) AS total_current_year
            FROM (
                SELECT 
                    FechaComprobante,
                    (toDecimal128(ImporteTotalBruto, 10) 
                    * if(IDMoneda = MONEDA_REF, 1, TipoDeCambio)
                    * if(has(NC, Tipo), -1, 1)) AS monto
                FROM Comprobantes
                WHERE IDUsuario = {user_id:UInt32}
            ) c;
            ";

            $result = $this->select($query, [
                'user_id' => $userId,
                'id_moneda' => $currencyId
            ]);

            $currentMonthTotal = $result[0]['total_current_month'];
            $lastMonthTotal = $result[0]['total_last_month'];
            $currentYearTotal = $result[0]['total_current_year'];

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
            // throw new ContabiliumException('INTERNAL_CODE_ERROR');
            // Temporal: retornar datos mockeados
            return [
                "total" => 150000.50,
                "lastMonth" => 120000.75,
                "actualYear" => 1800000.25,
                "variation" => 25.0
            ];
        }
    }


    /**
     * Obtener cuentas a pagar
     *
     * @param int $userId
     * @return array
     */
    public function getPendingPayments(int $userId): array
    {

        try {
            // $query = "
            //     WITH ['NCA','NCB','NCC','NCM','NCE','NCT'] AS NC,
            //         now() AS hoy
            //     SELECT 
            //         c.IDCompra,
            //         c.Fecha,
            //         c.Tipo,
            //         c.NroFactura,
            //         c.Saldo,
            //         c.IDPersona,
            //         p.RazonSocial,
            //         c.FechaPrimerVencimiento,
            //         mb.CodigoMoneda AS CodigoMoneda 
            //     FROM Compras AS c
            //     ANY LEFT JOIN Personas AS p
            //         ON c.IDPersona = p.IDPersona AND p.IDUsuario = {user_id:UInt32}
            //     LEFT JOIN Monedas AS m
            //         ON c.IDMoneda = m.IDMoneda AND m.IDUsuario = {user_id:UInt32}
            //     LEFT JOIN MonedasBase AS mb
            //         ON m.IDMonedaBase = mb.IDMonedaBase
            //     WHERE c.IDUsuario = :user_id 
            //     AND c.Saldo > 0
            //     AND NOT has(NC, c.Tipo)
            //     ORDER BY c.FechaPrimerVencimiento DESC
            //     LIMIT 5;
            // ";

            $query = "
                SELECT 
                    c.IDCompra,
                    c.Fecha,
                    c.Tipo,
                    c.NroFactura,
                    c.Saldo,
                    c.IDPersona,
                    p.RazonSocial,
                    mb.CodigoMoneda AS CodigoMoneda 
                FROM 
                (
                    SELECT *
                    FROM Compras
                    WHERE IDUsuario = {user_id:UInt32}
                    AND Saldo > 0
                    AND Tipo NOT IN ('NCA','NCB','NCC','NCM','NCE','NCT')
                    ORDER BY Fecha DESC
                    LIMIT 5
                ) AS c
                ANY LEFT JOIN (
                    SELECT IDPersona, RazonSocial
                    FROM Personas
                    WHERE IDUsuario = {user_id:UInt32}
                ) AS p ON c.IDPersona = p.IDPersona
                LEFT JOIN (
                    SELECT IDMoneda, IDMonedaBase
                    FROM Monedas
                    WHERE IDUsuario = {user_id:UInt32}
                ) AS m ON c.IDMoneda = m.IDMoneda
                LEFT JOIN MonedasBase AS mb
                    ON m.IDMonedaBase = mb.IDMonedaBase
            ";

            $items = $this->select($query, [
                'user_id' => $userId
            ]);
            

            // Formatear los datos según la estructura requerida
            $formattedItems = [];
            foreach ($items as $item) {
                $formattedItems[] = [
                    "id" => $item['IDCompra'],
                    "expirationDate" => date("Y-m-d", strtotime($item['Fecha'])),
                    "socialReason" => $item['RazonSocial'],
                    "number" => "{$item['Tipo']} {$item['NroFactura']}",
                    "curencySymbol" =>$item['CodigoMoneda'] ,
                    "totalAmount" => (float) $item['Saldo']
                ];
            }

            return [
                "Items" => $formattedItems,
                "TotalItems" => $this->countPendingBills($userId)
            ];
        } catch (Exception $e) {
            // throw new ContabiliumException('INTERNAL_CODE_ERROR');
            // Temporal: retornar datos mockeados
            return [
                "Items" => [
                    [
                        "id" => "Cliente Ejemplo 1",
                        "expirationDate" => "2025-09-24",
                        "socialReason" => "VIGIL EDGARDO Y LICHTER CYNTHIA KARINA SH",
                        "number" => "$",
                        "curencySymbol" => "$",
                        "totalAmount" => 15000.50
                    ],
                    [
                        "id" => "Cliente Ejemplo 1",
                        "expirationDate" => "2025-09-24",
                        "socialReason" => "VIGIL EDGARDO Y LICHTER CYNTHIA KARINA SH",
                        "number" => "$",
                        "curencySymbol" => "$",
                        "totalAmount" => 15000.50
                    ],
                    [
                        "id" => "Cliente Ejemplo 1",
                        "expirationDate" => "2025-09-24",
                        "socialReason" => "VIGIL EDGARDO Y LICHTER CYNTHIA KARINA SH",
                        "number" => "$",
                        "curencySymbol" => "$",
                        "totalAmount" => 15000.50
                    ],
                    [
                        "id" => "Cliente Ejemplo 1",
                        "expirationDate" => "2025-09-24",
                        "socialReason" => "VIGIL EDGARDO Y LICHTER CYNTHIA KARINA SH",
                        "number" => "$",
                        "curencySymbol" => "$",
                        "totalAmount" => 15000.50
                    ],
                    [
                        "id" => "Cliente Ejemplo 1",
                        "expirationDate" => "2025-09-24",
                        "socialReason" => "VIGIL EDGARDO Y LICHTER CYNTHIA KARINA SH",
                        "number" => "$",
                        "curencySymbol" => "$",
                        "totalAmount" => 15000.50
                    ],
                  ],
                "TotalItems" => 7676
            ];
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
        // TODO: Implementar consulta a ClickHouse
        // Por ahora retorna datos mock para validar la estructura
        
        if ($currentMonth) {
            // Datos para el mes actual
            return [
                "salesVat" => 28500.50,
                "buysVat" => 12000.25,
                "totalVat" => 16500.25
            ];
        } else {
            // Datos para período diferente (año completo, trimestre, etc.)
            return [
                "salesVat" => 125000.75,
                "buysVat" => 45000.30,
                "totalVat" => 80000.45
            ];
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

            $currency = $this->getUserAndCurrency($userId);
            $currencyId = $currency ? $currency->idCurrency : 3195;

            $query = "
                WITH 
                ['NCA','NCB','NCC','NCT','NCE','NCM'] AS NC,
                ['NDA','NDB','NDC','NDT','NDE','NDM'] AS ND,
                {id_moneda:UInt32} AS MONEDA_REF,
                now() AS hoy,
                toStartOfMonth(hoy) AS inicio_mes_actual,
                toStartOfMonth(addMonths(hoy, -1)) AS inicio_mes_anterior,
                toStartOfMonth(addYears(hoy, -1)) AS inicio_mes_anio_pasado,
                toStartOfMonth(addMonths(addYears(hoy, -1), 1)) AS fin_mes_anio_pasado
            SELECT
                SUM(
                    multiIf(
                        c.FechaComprobante >= inicio_mes_actual AND c.FechaComprobante < addMonths(inicio_mes_actual, 1), 
                        multiIf(NOT has(NC, c.Tipo), cd.Cantidad, has(NC, c.Tipo) AND NOT has(ND, c.Tipo), -cd.Cantidad, 0),
                        0
                    )
                ) AS total_current_month,
                SUM(
                    multiIf(
                        c.FechaComprobante >= inicio_mes_anterior AND c.FechaComprobante < inicio_mes_actual,
                        multiIf(NOT has(NC, c.Tipo), cd.Cantidad, has(NC, c.Tipo) AND NOT has(ND, c.Tipo), -cd.Cantidad, 0),
                        0
                    )
                ) AS total_last_month,
                SUM(
                    multiIf(
                        c.FechaComprobante >= inicio_mes_anio_pasado AND c.FechaComprobante < fin_mes_anio_pasado,
                        multiIf(NOT has(NC, c.Tipo), cd.Cantidad, has(NC, c.Tipo) AND NOT has(ND, c.Tipo), -cd.Cantidad, 0),
                        0
                    )
                ) AS total_same_month_last_year
            FROM 
            (
                SELECT * FROM Comprobantes
                WHERE IDUsuario = {user_id:UInt32}
                AND FechaComprobante >= inicio_mes_anio_pasado
            ) AS c
            INNER JOIN ComprobantesDetalle AS cd
                ON c.IDComprobante = cd.IDComprobante
                AND cd.IDUsuario = {user_id:UInt32};
            ";

            $result = $this->select($query, [
                'user_id' => $userId,
                'id_moneda' => $currencyId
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
            // throw new ContabiliumException('INTERNAL_CODE_ERROR');
            // Temporal: retornar datos mockeados
            return [
                "total" => 1250,
                "lastMonth" => 1100,
                "lastYearSameMonth" => 1000,
                "variation" => 25.0
            ];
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
            // throw new ContabiliumException('INTERNAL_CODE_ERROR');
            // Temporal: retornar datos mockeados
            return [
                'total' => 425000.50
            ];
        }
    }

}
