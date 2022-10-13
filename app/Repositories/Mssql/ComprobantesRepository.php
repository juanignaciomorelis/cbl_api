<?php
namespace App\Repositories\Mssql;

use App\Models\Comprobantes;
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


    public function getCurrentMonth( int $IDMoneda) {
        
        $startOfMonth = date('Y/m/01');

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
        where IDUsuario = $this->user_id
        and FechaComprobante <= GETDATE()
        and FechaComprobante >= '$startOfMonth'
        GROUP BY CAST(FechaComprobante AS DATE);
        ";

       return DB::connection($this->country)->select($query);
    }

    public function getTotalCurrentMonth( int $IDMoneda) {
        
        $startOfMonth = date('Y/m/01');

        $query =
        "SELECT
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END, 
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as Total        
        FROM 
            Comprobantes c (nolock)
        where IDUsuario = $this->user_id
        and FechaComprobante <= GETDATE()
        and FechaComprobante >= '$startOfMonth'
        ";

       return DB::connection($this->country)->select($query);
    }


    public function getPreviousMonth($IDMoneda) {

        $currentMonth   = date('Y/m/01');
        $previusMonth   = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));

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
        where IDUsuario = $this->user_id
        and FechaComprobante < '$currentMonth'
        and FechaComprobante >= '$previusMonth'
        GROUP BY CAST(FechaComprobante AS DATE)
        ";

       return DB::connection($this->country)->select($query);
    }

    public function getTotalPreviousMonth($IDMoneda) {

        $currentMonth   = date('Y/m/01');
        $previusMonth   = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));

        $query =
        "SELECT
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                ELSE ImporteTotalBruto * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as Total        
        FROM 
            Comprobantes c (nolock)
        where IDUsuario = $this->user_id
        and FechaComprobante < '$currentMonth'
        and FechaComprobante >= '$previusMonth'
        ";

       return DB::connection($this->country)->select($query);
    }

    public function dayToDay($queryValues, $monthDate)
    {        
        $monthValues = [];
        $values = [];

        foreach($queryValues as $row)
        {
            $monthValues[$row->Clave] = $row->Total; 
        }

        for ($i=1; $i < 32 ; $i++) { 
            $day = str_pad($i,2,"0",STR_PAD_LEFT);
            $date = date('Y') . '-' . $monthDate . '-' . $day;

            $values[] = (object) [
                'x' => $date,
                'y' => isset($monthValues[$date]) ? (float) round($monthValues[$date],2) : 0
            ];
        }

        return $values;
    }


    public function salesIncome($IDMoneda)
    {
        $query =
        "SELECT
            concat(
             case
                 when DATENAME(MONTH, FechaComprobante) = 'January' THEN 'ENERO' 
                 when DATENAME(MONTH, FechaComprobante) = 'February' THEN 'FEBRERO'
                 when DATENAME(MONTH, FechaComprobante) = 'March' THEN 'MARZO'
                 when DATENAME(MONTH, FechaComprobante) = 'April' THEN 'ABRIL'
                 when DATENAME(MONTH, FechaComprobante) = 'May' THEN 'MAYO'
                 when DATENAME(MONTH, FechaComprobante) = 'June' THEN 'JUNIO'
                 when DATENAME(MONTH, FechaComprobante) = 'July' THEN 'JULIO'
                 when DATENAME(MONTH, FechaComprobante) = 'August' THEN 'AGOSTO'
                 when DATENAME(MONTH, FechaComprobante) = 'September' THEN 'SEPTIEMBRE'
                 when DATENAME(MONTH, FechaComprobante) = 'October' THEN 'OCTUBRE'
                 when DATENAME(MONTH, FechaComprobante) = 'November' THEN 'NOVIEMBRE'
                 when DATENAME(MONTH, FechaComprobante) = 'December' THEN 'DICIEMBRE'
             END,
             ' ', 
             YEAR(FechaComprobante)
            ) as x,
                sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                    CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                    ELSE ImporteTotalBruto * -1 
                    END,
                TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
         FROM 
            Comprobantes c (nolock)
         where IDUsuario = $this->user_id
         and FechaComprobante >= cast(dateadd(m, -6, getdate() - datepart(d, getdate()) + 1) as date)
         group by concat(
                    case
                        when DATENAME(MONTH, FechaComprobante) = 'January' THEN 'ENERO' 
                        when DATENAME(MONTH, FechaComprobante) = 'February' THEN 'FEBRERO'
                        when DATENAME(MONTH, FechaComprobante) = 'March' THEN 'MARZO'
                        when DATENAME(MONTH, FechaComprobante) = 'April' THEN 'ABRIL'
                        when DATENAME(MONTH, FechaComprobante) = 'May' THEN 'MAYO'
                        when DATENAME(MONTH, FechaComprobante) = 'June' THEN 'JUNIO'
                        when DATENAME(MONTH, FechaComprobante) = 'July' THEN 'JULIO'
                        when DATENAME(MONTH, FechaComprobante) = 'August' THEN 'AGOSTO'
                        when DATENAME(MONTH, FechaComprobante) = 'September' THEN 'SEPTIEMBRE'
                        when DATENAME(MONTH, FechaComprobante) = 'October' THEN 'OCTUBRE'
                        when DATENAME(MONTH, FechaComprobante) = 'November' THEN 'NOVIEMBRE'
                        when DATENAME(MONTH, FechaComprobante) = 'December' THEN 'DICIEMBRE'
                    END,
                    ' ', 
                YEAR(FechaComprobante)
            );
        ";

        return DB::connection($this->country)->select($query);
    }


    public function buysExpenses($IDMoneda)
    {
       $query = 
       "SELECT 
            concat(
                case
                    when DATENAME(MONTH, FechaEmision) = 'January' THEN 'ENERO' 
                    when DATENAME(MONTH, FechaEmision) = 'February' THEN 'FEBRERO'
                    when DATENAME(MONTH, FechaEmision) = 'March' THEN 'MARZO'
                    when DATENAME(MONTH, FechaEmision) = 'April' THEN 'ABRIL'
                    when DATENAME(MONTH, FechaEmision) = 'May' THEN 'MAYO'
                    when DATENAME(MONTH, FechaEmision) = 'June' THEN 'JUNIO'
                    when DATENAME(MONTH, FechaEmision) = 'July' THEN 'JULIO'
                    when DATENAME(MONTH, FechaEmision) = 'August' THEN 'AGOSTO'
                    when DATENAME(MONTH, FechaEmision) = 'September' THEN 'SEPTIEMBRE'
                    when DATENAME(MONTH, FechaEmision) = 'October' THEN 'OCTUBRE'
                    when DATENAME(MONTH, FechaEmision) = 'November' THEN 'NOVIEMBRE'
                    when DATENAME(MONTH, FechaEmision) = 'December' THEN 'DICIEMBRE'
                END,
                ' ', 
                YEAR(FechaEmision)
            ) as x,
            sum(
                dbo.ObtenerImporteTotalMonedaDelRpt(
                    IDUsuario,
                    CASE 
                        WHEN Tipo not in ('NCA', 'NCB','NCC','NCE','NCM','NCT') 
                        THEN Total 
                        ELSE Total * -1 
                    END,
                    TipoDeCambio,
                    $IDMoneda,
                    IDMoneda,
                    $IDMoneda
                )
            ) as y
        from compras with(nolock)
        where IDUsuario = $this->user_id
        and FechaEmision >= cast(dateadd(m, -6, getdate() - datepart(d, getdate()) + 1) as date)
        group by concat(
           case
               when DATENAME(MONTH, FechaEmision) = 'January' THEN 'ENERO' 
               when DATENAME(MONTH, FechaEmision) = 'February' THEN 'FEBRERO'
               when DATENAME(MONTH, FechaEmision) = 'March' THEN 'MARZO'
               when DATENAME(MONTH, FechaEmision) = 'April' THEN 'ABRIL'
               when DATENAME(MONTH, FechaEmision) = 'May' THEN 'MAYO'
               when DATENAME(MONTH, FechaEmision) = 'June' THEN 'JUNIO'
               when DATENAME(MONTH, FechaEmision) = 'July' THEN 'JULIO'
               when DATENAME(MONTH, FechaEmision) = 'August' THEN 'AGOSTO'
               when DATENAME(MONTH, FechaEmision) = 'September' THEN 'SEPTIEMBRE'
               when DATENAME(MONTH, FechaEmision) = 'October' THEN 'OCTUBRE'
               when DATENAME(MONTH, FechaEmision) = 'November' THEN 'NOVIEMBRE'
               when DATENAME(MONTH, FechaEmision) = 'December' THEN 'DICIEMBRE'
           END,
           ' ', 
           YEAR(FechaEmision)
        );";

        return DB::connection($this->country)->select($query);
    }

    
    public function monthToMonth($queryValues)
    {
        $data = [];

        foreach ($queryValues as $values) {
            $data[] = [
                'x' => (string) $values->x,
                'y' => (float) round($values->y,2)
            ];
        }

        return $data;
    }
}