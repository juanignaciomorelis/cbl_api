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
        and FechaComprobante >= cast(dateadd(m, -6, getdate() - datepart(d, getdate()) + 1) as date)
        group by format(FechaComprobante, 'yyyy-MM');";

        return DB::connection($this->country)->select($query);
    }


    public function sixPreviusMonth($queryValues)
    {
        $startDate = (new \DateTime('first day of this month'))->modify("-6 months");
        $endDate = new \DateTime();
        $interval = new \DateInterval('P1M');

        $period = new \DatePeriod($startDate, $interval, $endDate);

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

        $response = [];

        foreach ($period as $periodDate) {

            $response[] = 
                (object)[
                    'x' =>  $strMonths[date_format($periodDate, "m")] . " " . date_format($periodDate, "Y"),
                    'y' => (float) 0
                ];

            foreach ($queryValues as $values) {
                if (date_format($periodDate, "Y-m") == $values->x) {

                    $response[] =
                        (object)[
                            'x' =>  $strMonths[date_format($periodDate, "m")] . " " . date_format($periodDate, "Y"),
                            'y' => (float) round($values->y, 2)
                        ];
                }
            }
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