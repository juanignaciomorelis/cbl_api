<?php
namespace App\Repositories\Mssql;

use App\Models\Comprobantes;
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


    public function getCurrentMonth( int $IDMoneda, bool $isAdditional ) {
        
        $startOfMonth = date('Y/m/01');

        if ($isAdditional) {
            $condition = " WHERE IDUsuarioAdicional = $this->user_id ";
        } else {
            $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        }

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
        and FechaComprobante <= GETDATE()
        and FechaComprobante >= '$startOfMonth'
        GROUP BY CAST(FechaComprobante AS DATE);
         ";

       return DB::connection($this->country)->select($query);
    }

    public function getTotalCurrentMonth( int $IDMoneda, bool $isAdditional) {
        
        $startOfMonth = date('Y/m/01');
       
        if ($isAdditional) {
            $condition = " WHERE IDUsuarioAdicional = $this->user_id ";
        } else {
            $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        }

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
        and FechaComprobante <= GETDATE()
        and FechaComprobante >= '$startOfMonth'
         ";

       return DB::connection($this->country)->select($query);
    }


    public function getPreviousMonth($IDMoneda, bool $isAdditional) {

        $currentMonth   = date('Y/m/01');
        $previusMonth   = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));
        
        if ($isAdditional) {
            $condition = " WHERE IDUsuarioAdicional = $this->user_id ";
        } else {
            $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        }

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

    public function getTotalPreviousMonth($IDMoneda, bool $isAdditional) {

        $currentMonth   = date('Y/m/01');
        $previusMonth   = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));
        
        if ($isAdditional) {
            $condition = " WHERE IDUsuarioAdicional = $this->user_id ";
        } else {
            $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        }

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
        and FechaComprobante < '$currentMonth'
        and FechaComprobante >= '$previusMonth'
         ";

       return DB::connection($this->country)->select($query);
    }


    public function dayToDay($queryValues, $monthDate)
    { 

        $dayOfMonth =  cal_days_in_month(CAL_GREGORIAN, $monthDate, date('Y')) + 1;

        $monthValues = [];
        $values = [];

        foreach($queryValues as $row)
        {
            $monthValues[$row->Clave] = $row->Total; 
        }

        for ($i=1; $i < $dayOfMonth ; $i++) { 
            $day = str_pad($i,2,"0",STR_PAD_LEFT);
            $date = date('Y') . '-' . $monthDate . '-' . $day;

            $values[] = (object) [
                'x' => $date,
                'y' => isset($monthValues[$date]) ? (float) round($monthValues[$date],2) : 0
            ];
        }

        return $values;
    }



    public function salesVsBuys($IDMoneda, $isAdditional)
    {
        if ($isAdditional) {
            $condition = " WHERE IDUsuarioAdicional = $this->user_id ";
        } else {
            $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        }

        //$today_date = date('Y-m-d H:i:s');
        $today_date = '2023-05-31';

        $query =
        "SELECT 
            format(FechaComprobante, 'yyyy-MM') as x,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
        FROM Comprobantes c (nolock)
        ".$condition ."
        and (FechaComprobante between Dateadd(Month, Datediff(Month, 0, DATEADD(m, -5,'" . $today_date . "')), 0)
		and
		cast('". $today_date ."' as datetime))
        group by format(FechaComprobante, 'yyyy-MM');";

        return DB::connection($this->country)->select($query);
    }


    public function sixPreviusMonth($rows)
    {
        //MODIFICAR VARIABLES EN SALESVSBUY DE COMPROBANTES REPOSITORY Y COMPRASREPOSITORY
        $test_date = date('2023-05-01');
        //$startDate = (new \DateTime('first day of this month'))->modify("-5 months");
        $startDate = (new \DateTime($test_date))->modify("-5 months");
        //$endDate = new \DateTime();
        $endDate = new \DateTime('2023-05-31');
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

            $y = (key_exists($period_string, $rows_periods)) ? (float) round($rows_periods[$period_string], 2) : 0;

            $response[] = (object) [
                'x' => $strMonths[date_format($date, "m")] . " " . date_format($date, "Y"),
                'y' => $y
            ];
        }

        return $response;
    }
       
    public function getCurrentYear( int $IDMoneda, bool $isAdditional) {

        if ($isAdditional) {
            $condition = " WHERE IDUsuarioAdicional = $this->user_id ";
        } else {
            $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        }
        
        $start = date('Y/01/01');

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
        ".$condition."
        and FechaComprobante <= GETDATE()
        and FechaComprobante >= '$start'
         ";

       return DB::connection($this->country)->select($query);
    }
}
