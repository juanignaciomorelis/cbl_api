<?php
namespace App\Repositories\Mssql;

use App\Models\Comprobantes;
use DateTime;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class ComprobantesRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }


    public function getCurrentMonth( int $IDMoneda ) {
        
        $startOfMonth = date('Y/m/01');
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";

        $query =
        "SELECT
            CAST(FechaComprobante AS DATE) Clave,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END, 
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as Total        
        FROM 
            Comprobantes c (nolock)
        ".$condition."
        and FechaComprobante <= '$yesterday'
        and FechaComprobante >= '$startOfMonth'
        and FechaAlta <= '$yesterday'
        GROUP BY CAST(FechaComprobante AS DATE);
         ";

       return DB::connection($this->country)->select($query);
    }

    public function getTotalCurrentMonth( int $IDMoneda) {
        
        $startOfMonth = date('Y/m/01');
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
       
        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        
        $query =
        "SELECT
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END, 
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as Total        
        FROM 
            Comprobantes c (nolock)
        ".$condition."
        and FechaAlta <= '$yesterday'
        and FechaComprobante <= '$yesterday'
        and FechaComprobante >= '$startOfMonth'
         ";

       return DB::connection($this->country)->select($query);
    }


    public function getPreviousMonth($IDMoneda) {

        $currentMonth   = date('Y/m/01');
        $previusMonth   = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));
        
        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";

        $query =
        "SELECT
            CAST(FechaComprobante AS DATE) Clave,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as Total        
        FROM 
            Comprobantes c (nolock)
        ".$condition."
        and FechaComprobante < '$currentMonth'
        and FechaComprobante >= '$previusMonth'
        GROUP BY CAST(FechaComprobante AS DATE)
         ";

       return DB::connection($this->country)->select($query);
    }

    public function getTotalPreviousMonth($IDMoneda) {

        $currentMonth   = date('Y/m/01');
        $previusMonth   = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
        
        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        
        $query =
        "SELECT
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as Total        
        FROM 
            Comprobantes c (nolock)
        ".$condition."
        and FechaAlta <= '$yesterday'
        and FechaComprobante <= '$yesterday'
        and FechaComprobante < '$currentMonth'
        and FechaComprobante >= '$previusMonth'
         ";

       return DB::connection($this->country)->select($query);
    }


    public function dayToDay($queryValues, $monthDate)
    { 
        $dayOfMonth =  cal_days_in_month(CAL_GREGORIAN, $monthDate->format('m'), $monthDate->format('Y')) + 1;

        $monthValues = [];
        $values = [];

        foreach($queryValues as $row)
        {
            $monthValues[$row->Clave] = $row->Total; 
        }

        for ($i=1; $i < $dayOfMonth ; $i++) { 
            $day = str_pad($i,2,"0",STR_PAD_LEFT);
            $date = $monthDate->format("Y-m").'-'. $day;

            $values[] = (object) [
                'x' => $date,
                'y' => isset($monthValues[$date]) ? (float) round($monthValues[$date],2) : 0
            ];
        }

        return $values;
    }



    public function salesVsBuys($IDMoneda, ?string $startDate = null, ?string $endDate = null)
    {
        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";

        // Usar UTC para evitar problemas de zona horaria
        $yesterday_date = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        // Si no se proporcionan fechas, usar ultimos 6 meses por defecto
        if (empty($startDate) || empty($endDate)) {
            $startDate = (new \DateTime('first day of -5 months'))->format('Y-m-d 00:00:00');
            $endDate = $yesterday_date;
        }

        $query =
        "SELECT 
            format(FechaComprobante, 'yyyy-MM') as x,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
        FROM Comprobantes c (nolock)
        WHERE IDUsuario = " . $this->user_id . "  
        and FechaAlta <= '" . $endDate . "'
        and FechaComprobante between '" . $startDate . "' and '" . $endDate . "'
        group by format(FechaComprobante, 'yyyy-MM');";

        return DB::connection($this->country)->select($query);
    }


    public function sixPreviusMonth($rows)
    {
        $startDate = (new \DateTime('first day of this month'))->modify("-5 months");
        $endDate = new \DateTime('last day of this month');
        return $this->formatPeriodData($rows, $startDate->format('Y-m-d 00:00:00'), $endDate->format('Y-m-d 23:59:59'));
    }

    public function formatPeriodData($rows, ?string $startDate = null, ?string $endDate = null, ?string $db_country = null)
    {
        // Si no se proporcionan fechas, usar ultimos 6 meses por defecto
        if (empty($startDate) || empty($endDate)) {
            $startDateObj = (new \DateTime('first day of -5 months'));
            $endDateObj = new \DateTime('last day of this month');
        } else {
            $startDateObj = new \DateTime($startDate);
            $endDateObj = new \DateTime($endDate);
        }

        // Calcular el primer dia del mes de inicio y el ultimo dia del mes de fin
        $startMonth = new \DateTime($startDateObj->format('Y-m-01'));
        // Usar el último día del mes de endDate, pero no más allá
        $endMonthDate = new \DateTime($endDateObj->format('Y-m-t'));
        // Si endDate es menor que el último día del mes, usar endDate directamente
        if ($endDateObj < $endMonthDate) {
            $endMonth = clone $endDateObj;
        } else {
            $endMonth = $endMonthDate;
        }

        // Calcular cuantos meses hay entre start y end (inclusive)
        $startYear = (int)$startMonth->format('Y');
        $startMonthNum = (int)$startMonth->format('m');
        $endYear = (int)$endMonth->format('Y');
        $endMonthNum = (int)$endMonth->format('m');

        // Calcular diferencia en meses: (año_fin - año_inicio) * 12 + (mes_fin - mes_inicio) + 1
        // Ejemplo: ago (08) a oct (10): (2025-2025)*12 + (10-8) + 1 = 3
        $totalMonths = ($endYear - $startYear) * 12 + ($endMonthNum - $startMonthNum) + 1;

        $interval = new \DateInterval('P1M');
        // Usar el numero de meses como recurrencias (DatePeriod cuenta desde startMonth, totalMonths veces)
        // Pero limitar a la fecha final para evitar incluir meses fuera del rango
        $periods = new \DatePeriod($startMonth, $interval, $totalMonths);

        $strMonths = [
            '01'    =>  'ENE',
            '02'    =>  'FEB',
            '03'    =>  'MAR',
            '04'    =>  'ABR',
            '05'    =>  'MAY',
            '06'    =>  'JUN',
            '07'    =>  'JUL',
            '08'    =>  'AGO',
            '09'    =>  'SEP',
            '10'    =>  'OCT',
            '11'    =>  'NOV',
            '12'    =>  'DIC'
        ];

        $periods_string = [];
        $endDateLimit = $endDateObj->format('Y-m');
        foreach($periods as $period) {
            $periodString = date_format($period, "Y-m");
            // Solo incluir meses hasta el mes de endDate (inclusive)
            if ($periodString <= $endDateLimit) {
                $periods_string[] = $periodString;
            }
        }
        
        $rows_periods = [];
        foreach($rows as $row) {
            $rows_periods[$row->x] = $row->y;
        }

        $response = [];
        foreach($periods_string as $period_string) {
            $date = new \DateTime($period_string);

            // Usar db_country si se proporciona, sino usar $this->country
            $country = $db_country ?? $this->country;
            if ($country == "cl") {
                $y = (key_exists($period_string, $rows_periods)) ? (float) round($rows_periods[$period_string], 0) : 0;
            } else {
                $y = (key_exists($period_string, $rows_periods)) ? (float) round($rows_periods[$period_string], 2) : 0;
            }
           
            $response[] = (object) [
                'x' => $strMonths[date_format($date, "m")] . " " . date_format($date, "Y"),
                'y' => $y
            ];
        }

        return $response;
    }

    /**
     * Obtener datos de ventas por dia (para currentWeek)
     *
     * @param int $IDMoneda
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public function salesVsBuysDays(int $IDMoneda, ?string $startDate = null, ?string $endDate = null)
    {
        $yesterday_date = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        if (empty($startDate) || empty($endDate)) {
            $endDate = (new \DateTime('today'))->format('Y-m-d 23:59:59');
            $startDate = (new \DateTime('-6 days'))->format('Y-m-d 00:00:00');
        }

        $query =
        "SELECT 
            format(FechaComprobante, 'yyyy-MM-dd') as x,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
        FROM Comprobantes c (nolock)
        WHERE IDUsuario = " . $this->user_id . "  
        and FechaAlta <= '" . $endDate . "'
        and FechaComprobante between '" . $startDate . "' and '" . $endDate . "'
        group by format(FechaComprobante, 'yyyy-MM-dd');";

        return DB::connection($this->country)->select($query);
    }

    /**
     * Obtener datos de ventas por semana (para currentMonth)
     * Obtiene datos por dia, luego se agrupan en semanas en formatWeeksData
     *
     * @param int $IDMoneda
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public function salesVsBuysWeeks(int $IDMoneda, ?string $startDate = null, ?string $endDate = null)
    {
        $yesterday_date = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        if (empty($startDate) || empty($endDate)) {
            $firstDay = new \DateTime('first day of this month');
            $lastDay = new \DateTime('last day of this month');
            $startDate = $firstDay->format('Y-m-d 00:00:00');
            $endDate = $lastDay->format('Y-m-d 23:59:59');
        }

        // Obtener datos por dia para luego agrupar en semanas
        $query =
        "SELECT 
            format(FechaComprobante, 'yyyy-MM-dd') as x,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
        FROM Comprobantes c (nolock)
        WHERE IDUsuario = " . $this->user_id . "  
        and FechaAlta <= '" . $endDate . "'
        and FechaComprobante between '" . $startDate . "' and '" . $endDate . "'
        group by format(FechaComprobante, 'yyyy-MM-dd')
        order by x;";

        return DB::connection($this->country)->select($query);
    }

    /**
     * Formatear datos por dia (para currentWeek)
     *
     * @param array $rows
     * @param string|null $startDate
     * @param string|null $endDate
     * @param string|null $db_country
     * @return array
     */
    public function formatDaysData($rows, ?string $startDate = null, ?string $endDate = null, ?string $db_country = null)
    {
        // Si no se proporcionan fechas, usar ultimos 7 dias por defecto
        if (empty($startDate) || empty($endDate)) {
            $endDateObj = new \DateTime('today');
            $startDateObj = clone $endDateObj;
            $startDateObj->modify('-6 days');
        } else {
            $startDateObj = new \DateTime($startDate);
            $endDateObj = new \DateTime($endDate);
        }

        // Crear un mapa de datos por fecha (key: 'Y-m-d', value: y)
        $dataMap = [];
        foreach ($rows as $row) {
            $dataMap[$row->x] = (float) $row->y;
        }

        $strMonths = [
            '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR',
            '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO',
            '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'
        ];

        $response = [];
        $currentDate = clone $startDateObj;
        $interval = new \DateInterval('P1D');
        $endDateObj->setTime(23, 59, 59);

        // Usar db_country si se proporciona, sino usar $this->country
        $country = $db_country ?? $this->country;

        // Generar los 7 dias con datos reales
        $days = 0;
        while ($currentDate <= $endDateObj && $days < 7) {
            $dateKey = $currentDate->format('Y-m-d');
            $monthAbbr = $strMonths[$currentDate->format('m')];
            $dayNumber = (int)$currentDate->format('d');

            // Obtener el valor real del día o 0 si no existe
            $y = isset($dataMap[$dateKey]) ? (float) $dataMap[$dateKey] : 0;
            
            if ($country == "cl") {
                $y = round($y, 0);
            } else {
                $y = round($y, 2);
            }

            $response[] = (object) [
                'x' => $dayNumber . " " . $monthAbbr,
                'y' => (float) $y
            ];

            $currentDate->add($interval);
            $days++;
        }

        return $response;
    }

    /**
     * Formatear datos por semana (para currentMonth)
     * Divide el mes en semanas (1-7, 8-14, 15-21, 22-fin del mes) usando datos reales por dia
     *
     * @param array $rows
     * @param string|null $startDate
     * @param string|null $endDate
     * @param string|null $db_country
     * @return array
     */
    public function formatWeeksData($rows, ?string $startDate = null, ?string $endDate = null, ?string $db_country = null)
    {
        // Si no se proporcionan fechas, usar mes actual por defecto
        if (empty($startDate) || empty($endDate)) {
            $startDateObj = new \DateTime('first day of this month');
            $endDateObj = new \DateTime('last day of this month');
        } else {
            $startDateObj = new \DateTime($startDate);
            $endDateObj = new \DateTime($endDate);
        }

        // Crear un mapa de datos por fecha (key: 'Y-m-d', value: y)
        $dataMap = [];
        foreach ($rows as $row) {
            $dataMap[$row->x] = (float) $row->y;
        }

        $strMonths = [
            '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR',
            '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO',
            '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'
        ];

        $monthAbbr = $strMonths[$startDateObj->format('m')];
        $lastDay = (int)$endDateObj->format('d');
        
        // Calcular semanas del mes
        $weeks = [];
        $currentStart = 1;
        
        while ($currentStart <= $lastDay) {
            $currentEnd = min($currentStart + 6, $lastDay);
            $weeks[] = [
                'start' => $currentStart,
                'end' => $currentEnd
            ];
            $currentStart = $currentEnd + 1;
        }

        // Usar db_country si se proporciona, sino usar $this->country
        $country = $db_country ?? $this->country;

        // Agrupar datos reales por semana
        $response = [];
        $year = $startDateObj->format('Y');
        $month = $startDateObj->format('m');
        
        foreach ($weeks as $week) {
            $weekTotal = 0;
            
            // Sumar los valores reales de cada dia de la semana
            for ($day = $week['start']; $day <= $week['end']; $day++) {
                $dateKey = sprintf('%s-%s-%02d', $year, $month, $day);
                if (isset($dataMap[$dateKey])) {
                    $weekTotal += $dataMap[$dateKey];
                }
            }

            if ($country == "cl") {
                $weekTotal = round($weekTotal, 0);
            } else {
                $weekTotal = round($weekTotal, 2);
            }

            $response[] = (object) [
                'x' => $week['start'] . '-' . $week['end'] . " " . $monthAbbr,
                'y' => (float) $weekTotal
            ];
        }

        return $response;
    }
       
    public function getCurrentYear( int $IDMoneda) {

        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        
        $start = date('Y/01/01');
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        $query =
        "SELECT
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(
                IDUsuario, 
                CASE 
                    WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                        THEN ImporteTotalBruto 
                        ELSE ImporteTotalBruto * -1 
                    END, 
                TipoDeCambio, 
                $IDMoneda, 
                IDMoneda, 
                $IDMoneda)
            ) as Total        
        FROM 
            Comprobantes c (nolock)
        WHERE IDUsuario = " . $this->user_id .  " 
        and FechaComprobante <= '$yesterday'
        and FechaComprobante >= '$start'
        and FechaAlta <= '$yesterday'
         ";

       return DB::connection($this->country)->select($query);
    }

    public function getPendingPayment() {
        $response = 0;
        $result = DB::connection($this->country)->select('exec Dashboard_ObtenerPendienteDeCobro ' . $this->user_id);

        if (!empty($result)) {
            $response = $result[0]->Total;
        }

        return $response;
    }

    /**
     * Obtener unidades vendidas del mes actual
     */
    public function getCurrentMonthUnits(int $IDMoneda) {
        $startOfMonth = date('Y/m/01');
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
        $condition = " WHERE c.IDUsuario = $this->user_id AND c.IDUsuarioAdicional IS NULL ";

        $query = "
        SELECT
            CAST(c.FechaComprobante AS DATE) Clave,
            SUM(CASE 
                WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                    THEN cd.Cantidad 
                    ELSE cd.Cantidad * -1 
                END
            ) AS Total         
        FROM 
            Comprobantes c (nolock)
            INNER JOIN ComprobantesDetalle cd ON c.IDComprobante = cd.IDComprobante
        ".$condition."
        and c.FechaAlta <= '$yesterday'
        and c.FechaComprobante <= '$yesterday'
        and c.FechaComprobante >= '$startOfMonth'
        GROUP BY CAST(c.FechaComprobante AS DATE);
        ";

        return DB::connection($this->country)->select($query);
    }

    /**
     * Obtener total de unidades vendidas del mes actual
     */
    public function getTotalCurrentMonthUnits(int $IDMoneda) {
        $startOfMonth = date('Y/m/01');
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
        $condition = " WHERE c.IDUsuario = $this->user_id AND c.IDUsuarioAdicional IS NULL ";
        
        $query = "
        SELECT
            SUM(CASE 
                WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                    THEN cd.Cantidad 
                    ELSE cd.Cantidad * -1 
                END
            ) AS Total  
        FROM 
            Comprobantes c (nolock)
            INNER JOIN ComprobantesDetalle cd ON c.IDComprobante = cd.IDComprobante
        ".$condition."
        and c.FechaAlta <= '$yesterday'
        and c.FechaComprobante <= '$yesterday'
        and c.FechaComprobante >= '$startOfMonth'
        ";

        $result = DB::connection($this->country)->select($query);
        return $result[0]->Total ?? 0;
    }

    /**
     * Obtener unidades vendidas del mes anterior
     */
    public function getPreviousMonthUnits(int $IDMoneda) {
        $currentMonth = date('Y/m/01');
        $previousMonth = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
        $condition = " WHERE c.IDUsuario = $this->user_id AND c.IDUsuarioAdicional IS NULL ";

        $query = "
        SELECT
            CAST(c.FechaComprobante AS DATE) Clave,
            SUM(CASE 
                WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                    THEN cd.Cantidad 
                    ELSE cd.Cantidad * -1 
                END
            ) AS Total        
        FROM 
            Comprobantes c (nolock)
            INNER JOIN ComprobantesDetalle cd ON c.IDComprobante = cd.IDComprobante
        ".$condition."
        and c.FechaAlta <= '$yesterday'
        and c.FechaComprobante <= '$yesterday'
        and c.FechaComprobante < '$currentMonth'
        and c.FechaComprobante >= '$previousMonth'
        GROUP BY CAST(c.FechaComprobante AS DATE)
        ";

        return DB::connection($this->country)->select($query);
    }

    /**
     * Obtener total de unidades vendidas del mes anterior
     */
    public function getTotalPreviousMonthUnits(int $IDMoneda) {
        $currentMonth = date('Y/m/01');
        $previousMonth = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
        $condition = " WHERE c.IDUsuario = $this->user_id AND c.IDUsuarioAdicional IS NULL ";
        
        $query = "
        SELECT
            SUM(CASE 
                WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                    THEN cd.Cantidad 
                    ELSE cd.Cantidad * -1 
                END
            ) AS Total          
        FROM 
            Comprobantes c (nolock)
            INNER JOIN ComprobantesDetalle cd ON c.IDComprobante = cd.IDComprobante
        ".$condition."
        and c.FechaAlta <= '$yesterday'
        and c.FechaComprobante <= '$yesterday'
        and c.FechaComprobante < '$currentMonth'
        and c.FechaComprobante >= '$previousMonth'
        ";

        $result = DB::connection($this->country)->select($query);
        return $result[0]->Total ?? 0;
    }

    /**
     * Obtener unidades vendidas del mismo mes año pasado
     */
    public function getLastYearSameMonthUnits(int $IDMoneda) {
        $currentMonth = date('Y/m/01');
        $lastYearSameMonth = date('Y/m/d', strtotime($currentMonth. ' - 1 year'));
        $lastYearSameMonthEnd = date('Y/m/d', strtotime($currentMonth. ' - 1 year + 1 month - 1 day'));
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
        $condition = " WHERE c.IDUsuario = $this->user_id AND c.IDUsuarioAdicional IS NULL ";

        $query = "
        SELECT
            CAST(c.FechaComprobante AS DATE) Clave,
            SUM(CASE 
                WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                    THEN cd.Cantidad 
                    ELSE cd.Cantidad * -1 
                END
            ) AS Total          
        FROM 
            Comprobantes c (nolock)
            INNER JOIN ComprobantesDetalle cd ON c.IDComprobante = cd.IDComprobante
        ".$condition."
        and c.FechaAlta <= '$yesterday'
        and c.FechaComprobante <= '$yesterday'
        and c.FechaComprobante >= '$lastYearSameMonth'
        and c.FechaComprobante <= '$lastYearSameMonthEnd'
        GROUP BY CAST(c.FechaComprobante AS DATE)
        ";

        return DB::connection($this->country)->select($query);
    }

    /**
     * Obtener total de unidades vendidas del mismo mes año pasado
     */
    public function getTotalLastYearSameMonthUnits(int $IDMoneda) {
        $currentMonth = date('Y/m/01');
        $lastYearSameMonth = date('Y/m/d', strtotime($currentMonth. ' - 1 year'));
        $lastYearSameMonthEnd = date('Y/m/d', strtotime($currentMonth. ' - 1 year + 1 month - 1 day'));
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));
        $condition = " WHERE c.IDUsuario = $this->user_id AND c.IDUsuarioAdicional IS NULL ";
        
        $query = "
        SELECT
            SUM(CASE 
                WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                    THEN cd.Cantidad 
                    ELSE cd.Cantidad * -1 
                END
            ) AS Total          
        FROM 
            Comprobantes c (nolock)
            INNER JOIN ComprobantesDetalle cd ON c.IDComprobante = cd.IDComprobante
        ".$condition."
        and c.FechaAlta <= '$yesterday'
        and c.FechaComprobante <= '$yesterday'
        and c.FechaComprobante >= '$lastYearSameMonth'
        and c.FechaComprobante <= '$lastYearSameMonthEnd'
        ";

        $result = DB::connection($this->country)->select($query);
        return $result[0]->Total ?? 0;
    }

    /**
     * Obtener ranking de clientes
     */
    public function getCustomersRanking(int $IDMoneda, string $startDate, string $endDate, int $limit = 5) {
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday')); 
        
        $monedaReporte = 'CLP';
        if ($this->country == 'cl') {
            $monedaReporte = 'CLP';
        } else if ($this->country == 'uy')  {
            $monedaReporte = 'UYU';
        } else if ($this->country == 'py')  {
            $monedaReporte = 'GS';
        }
        
        $query = "
        DECLARE @V_IDUsuario INT = $this->user_id;
        DECLARE @MonedaReporte NVARCHAR(10) = '$monedaReporte';
        DECLARE @WeekStart DATE = '$startDate';
        DECLARE @WeekEnd DATE = '$endDate';

        WITH NC AS (
            SELECT 'NCA' AS Tipo UNION ALL SELECT 'NCB' UNION ALL SELECT 'NCC'
            UNION ALL SELECT 'NCT' UNION ALL SELECT 'NCE' UNION ALL SELECT 'NCM'
        ),
        Totales AS (
            SELECT
                c.IDPersona,
                p.RazonSocial,
                SUM(
                    CAST((cd.PrecioUnitario * (1 - (ISNULL(cd.Bonificacion, 0) / 100))) * cd.Cantidad AS DECIMAL(18,10))
                    * CASE 
                        WHEN SUBSTRING(c.Tipo,1,2) <> 'NC' 
                        THEN 1
                        ELSE -1
                      END
                    * CASE
                        WHEN @MonedaReporte = '$monedaReporte' AND ISNULL(mb.CodigoISO,'$monedaReporte') <> '$monedaReporte' THEN ISNULL(c.TipoDeCambio,1)
                        WHEN @MonedaReporte <> '$monedaReporte' AND ISNULL(mb.CodigoISO,'$monedaReporte') = '$monedaReporte' THEN 1 / 
                        ELSE 1
                      END
                ) AS ImporteTotal,
                SUM(CASE 
                    WHEN SUBSTRING(c.Tipo,1,2) <> 'NC' 
                        THEN cd.Cantidad 
                        ELSE cd.Cantidad * -1 
                    END
                ) AS Cantidad
            FROM ComprobantesDetalle cd
            INNER JOIN Comprobantes c 
                ON cd.IDComprobante = c.IDComprobante
                AND c.IDUsuario = @V_IDUsuario
            LEFT JOIN Personas p 
                ON c.IDPersona = p.IDPersona
                AND p.IDUsuario = @V_IDUsuario
            LEFT JOIN Monedas m 
                ON c.IDMoneda = m.IDMoneda
                AND m.IDUsuario = @V_IDUsuario
            LEFT JOIN MonedasBase mb 
                ON m.IDMonedaBase = mb.IDMonedaBase
            LEFT JOIN NC nc 
                ON LEFT(c.Tipo,3) = nc.Tipo
            WHERE c.FechaComprobante >= @WeekStart 
            AND c.FechaComprobante <= @WeekEnd
            AND c.FechaAlta <= '$yesterday'
            GROUP BY c.IDPersona, p.RazonSocial
        )
        SELECT TOP $limit *
        FROM Totales
        WHERE ImporteTotal > 0
        AND Cantidad > 0
        ORDER BY ImporteTotal DESC, Cantidad DESC;
        ";



        try {
            // Log de la consulta para debugging
            \Log::info('ComprobantesRepository - getCustomersRanking query', [
                'user_id' => $this->user_id,
                'country' => $this->country,
                'IDMoneda' => $IDMoneda,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'limit' => $limit
            ]);
            
            $result = DB::connection($this->country)->select($query);
            
            \Log::info('ComprobantesRepository - getCustomersRanking result', [
                'user_id' => $this->user_id,
                'result_count' => count($result),
                'result' => $result
            ]);

            return $result;
        } catch (\Exception $e) {
            \Log::error('Error en getCustomersRanking: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Obtener el código de moneda de reporte
     */
    private function getMonedaReporte(int $IDMoneda): string {
        try {
            $query = "
            SELECT mb.CodigoISO
            FROM Monedas m
            INNER JOIN MonedasBase mb ON m.IDMonedaBase = mb.IDMonedaBase
            WHERE m.IDMoneda = $IDMoneda AND m.IDUsuario = $this->user_id
            ";
            
            $result = DB::connection($this->country)->select($query);
            return $result[0]->CodigoISO ?? 'ARS';
        } catch (\Exception $e) {
            return 'ARS'; // Por defecto ARS si hay error
        }
    }

    /**
     * Obtener total de ventas del año actual
     */
    public function getTotalCurrentYear(int $IDMoneda) {
        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        
        $start = date('Y/01/01');
        // Usar UTC para evitar problemas de zona horaria
        $yesterday = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        $query = "
        SELECT
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(
                IDUsuario, 
                CASE 
                    WHEN SUBSTRING(Tipo,1,2) <> 'NC' 
                        THEN ImporteTotalBruto 
                        ELSE ImporteTotalBruto * -1 
                    END, 
                TipoDeCambio, 
                $IDMoneda, 
                IDMoneda, 
                $IDMoneda)
            ) as Total        
        FROM 
            Comprobantes c (nolock)
        WHERE IDUsuario = " . $this->user_id .  " 
        and FechaAlta <= '$yesterday'
        and FechaComprobante <= '$yesterday'
        and FechaComprobante >= '$start'
         ";

       return DB::connection($this->country)->select($query);
    }

}
