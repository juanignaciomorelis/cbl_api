<?php

namespace App\Repositories\Mssql;

use App\Models\Compras;
use Illuminate\Support\Facades\DB;

class ComprasRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getPendingBillsBuilder() {
        return Compras::on($this->country)->with('persona')->where([
            ['IDUsuario', '=', $this->user_id], 
            ['Saldo', '>', 0], 
            ['Tipo', '!=', 'NCA'], 
            ['Tipo', '!=', 'NCB'], 
            ['Tipo', '!=', 'NCC'], 
            ['Tipo', '!=', 'NCM'], 
            ['Tipo', '!=', 'NCE'], 
            ['Tipo', '!=', 'NCT']]);
    }

    public function salesVsBuys($IDMoneda)
    {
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
        from (SELECT format(FechaEmision, 'yyyy-M') as x,
                        sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                            CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN Total 
                            ELSE Total * -1 
                            END,
                        TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y,
                        ROW_NUMBER() OVER (ORDER BY format(FechaEmision, 'yyyy-M') DESC) AS RowNum
                 FROM 
                    Compras c (nolock)
                 where IDUsuario = $this->user_id
                 and FechaEmision >= cast(dateadd(m, -6, getdate() - datepart(d, getdate()) + 1) as date)
                 group by format(FechaEmision, 'yyyy-M')) as a; 
        ";
        */

        return DB::connection($this->country)->select($query);
    }
}