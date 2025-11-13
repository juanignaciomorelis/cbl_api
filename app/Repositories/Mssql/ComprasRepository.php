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
        return Compras::on($this->country)->with(['persona', 'moneda.monedabase'])->where([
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
        $yesterday_date = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        $query =
        "SELECT 
            format(FechaEmision, 'yyyy-MM') as x,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN Total 
                ELSE Total * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
        FROM Compras c (nolock)
        where IDUsuario = $this->user_id
        and FechaAlta <= '" . $yesterday_date . "'
        and (
            FechaEmision between
            Dateadd(Month, Datediff(Month, 0, DATEADD(m, -5,'" . $yesterday_date . "')), 0)
		    and
		    cast('". $yesterday_date ."' as datetime)
        ) group by format(FechaEmision, 'yyyy-MM');";

        return DB::connection($this->country)->select($query);
    }

}
