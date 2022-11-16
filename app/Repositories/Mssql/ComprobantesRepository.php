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



    public function salesVsBuys($IDMoneda, $isAdditional, $fechaQA) #Borrar fechaQA
    {
        if ($isAdditional) {
            $condition = " WHERE IDUsuarioAdicional = $this->user_id ";
        } else {
            $condition = " WHERE IDUsuario = $this->user_id AND IDUsuarioAdicional IS NULL ";
        }
        
        # Query Original ¡¡NO TOCAR!!
        /* 
        $query =
        "SELECT
        case 
            when replace(a.x, concat(year(getdate()), '-'), '') = 1 then concat('ENERO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 2 then concat('FEBRERO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 3 then concat('MARZO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 4 then concat('ABRIL ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 5 then concat('MAYO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 6 then concat('JUNIO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 7 then concat('JULIO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 8 then concat('AGOSTO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 9 then concat('SEPTIEMBRE ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 10 then concat('OCTUBRE ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 11 then concat('NOVIEMBRE ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 12 then concat('DICIEMBRE ', year(getdate()))
        end as x,
        a.y 
        from (SELECT format(FechaComprobante, 'yyyy-M') as x,
                        sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                            CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                            ELSE ImporteTotalBruto * -1 
                            END,
                        TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y,
                        ROW_NUMBER() OVER (ORDER BY format(FechaComprobante, 'yyyy-M') DESC) AS RowNum
                 FROM 
                    Comprobantes c (nolock)
                 ".$condition."
                 and FechaComprobante >= cast(dateadd(m, -6, getdate() - datepart(d, getdate()) + 1) as date)
                 group by format(FechaComprobante, 'yyyy-M')) as a; 
        ";
        */

        $query =
        "SELECT
        case 
            when replace(a.x, concat(year(getdate()), '-'), '') = 1 then concat('ENE ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 2 then concat('FEB ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 3 then concat('MAR ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 4 then concat('ABR ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 5 then concat('MAY ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 6 then concat('JUN ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 7 then concat('JUL ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 8 then concat('AGO ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 9 then concat('SEP ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 10 then concat('OCT ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 11 then concat('NOV ', year(getdate()))
            when replace(a.x, concat(year(getdate()), '-'), '') = 12 then concat('DIC ', year(getdate()))
        end as x,
        a.y 
        from (SELECT format(FechaComprobante, 'yyyy-M') as x,
                        sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                            CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto 
                            ELSE ImporteTotalBruto * -1 
                            END,
                        TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y,
                        ROW_NUMBER() OVER (ORDER BY format(FechaComprobante, 'yyyy-M') DESC) AS RowNum
                 FROM 
                    Comprobantes c (nolock)
                 ".$condition."
                 and FechaComprobante >= cast(dateadd(m, -6, ".$fechaQA." - datepart(d, getdate()) + 1) as date)
                 group by format(FechaComprobante, 'yyyy-M')) as a; 
        ";

        return DB::connection($this->country)->select($query);
    }


    public function sixPreviusMonth($queryValues)
    {
        $sixMonthValues = [];
        $values = [];

        foreach($queryValues as $row)
        {
            # x = Clave[M Y] (Octubre 2022) y = Valor total ($2000)
            $sixMonthValues[$row->x] = $row->y; 
        }
        
        for ($i=0; $i < 6; $i++) {
            $x = strtoupper(config("month.".date('F', strtotime(date('Y/m/01'). '-'.$i .' month')))." ".date('Y'));

            $values[] = [
                'x' => $x,
                'y' => isset($sixMonthValues[$x]) ? (float) round($sixMonthValues[$x],2) : 0
            ];
           
        }

        return $values;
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