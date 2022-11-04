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

        return DB::connection($this->country)->select($query);
    }
}