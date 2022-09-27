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


    public function getCurrentMonth( int $monedaBase, $date) {
        
        $date  = date('Y/m/d', strtotime($date)); 
        
        $query =
        "SELECT
            CAST(FechaComprobante AS DATE) Clave,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
        CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN ImporteTotalBruto ELSE ImporteTotalBruto * -1 END
        , TipoDeCambio, 3195, IDMoneda, 3195)) as Total        
        FROM 
            Comprobantes c (nolock)
        where IDUsuario = $this->user_id
        and FechaComprobante <= GETDATE()
        and FechaComprobante >= $date
        GROUP BY CAST(FechaComprobante AS DATE);
        ";

       return DB::select($query);
    }

    public function getPreviusMonth() {

        $currentMonth   = date('Y/m/01');
        $beforeMonth    = date('Y/m/d', strtotime($currentMonth. ' - 1 month'));

        return Comprobantes::on($this->country)->where([
            ['IDUsuario', '=', $this->user_id], 
            ['FechaComprobante', '<', $currentMonth],
            ['FechaComprobante', '>=', $beforeMonth]
            ])->get();
    }
}