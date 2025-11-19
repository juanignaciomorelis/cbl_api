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



    public function salesVsBuys($IDMoneda)
    {
        $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";

        // Usar UTC para evitar problemas de zona horaria
        $yesterday_date = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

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
        and FechaAlta <= '" . $yesterday_date . "'
        and (FechaComprobante between Dateadd(Month, Datediff(Month, 0, DATEADD(m, -5,'" . $yesterday_date . "')), 0)
		and 
		cast('". $yesterday_date ."' as datetime))
        group by format(FechaComprobante, 'yyyy-MM');";

        return DB::connection($this->country)->select($query);
    }


    public function sixPreviusMonth($rows)
    {
        $startDate = (new \DateTime('first day of this month'))->modify("-5 months");
        $endDate = new \DateTime('last day of this month');
        $interval = new \DateInterval('P1M');

        $periods = new \DatePeriod($startDate, $interval, $endDate);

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
        foreach($periods as $period) {
            $periods_string[] =  date_format($period, "Y-m");
        }
        
        $rows_periods = [];
        foreach($rows as $row) {
            $rows_periods[$row->x] = $row->y;
        }

        $response = [];
        foreach($periods_string as $period_string) {
            $date = new \DateTime($period_string);

            if ($this->country == "cl") {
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
        and cd.IDConcepto IS NOT NULL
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
        and cd.IDConcepto IS NOT NULL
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
        and cd.IDConcepto IS NOT NULL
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
        and cd.IDConcepto IS NOT NULL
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
        and cd.IDConcepto IS NOT NULL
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
        and cd.IDConcepto IS NOT NULL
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
                        WHEN @MonedaReporte <> '$monedaReporte' AND ISNULL(mb.CodigoISO,'$monedaReporte') = '$monedaReporte' THEN 1 / NULLIF(ISNULL(c.TipoDeCambio,1),0)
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

            $result = DB::connection($this->country)->select($query);
    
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
