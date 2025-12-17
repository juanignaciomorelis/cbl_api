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

    public function salesVsBuys($IDMoneda, ?string $startDate = null, ?string $endDate = null)
    {
        // Usar UTC para evitar problemas de zona horaria
        $yesterday_date = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        // Si no se proporcionan fechas, usar ultimos 6 meses por defecto
        if (empty($startDate) || empty($endDate)) {
            $startDate = (new \DateTime('first day of -5 months'))->format('Y-m-d 00:00:00');
            $endDate = $yesterday_date;
        }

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
        and FechaAlta <= '" . $endDate . "'
        and FechaEmision between '" . $startDate . "' and '" . $endDate . "'
        group by format(FechaEmision, 'yyyy-MM');";

        return DB::connection($this->country)->select($query);
    }

    /**
     * Obtener datos de compras por dia (para currentWeek)
     *
     * @param int $IDMoneda
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public function salesVsBuysDays($IDMoneda, ?string $startDate = null, ?string $endDate = null)
    {
        // Usar UTC para evitar problemas de zona horaria
        $yesterday_date = gmdate('Y-m-d 23:59:59', strtotime('yesterday'));

        if (empty($startDate) || empty($endDate)) {
            $endDate = (new \DateTime('today'))->format('Y-m-d 23:59:59');
            $startDate = (new \DateTime('-6 days'))->format('Y-m-d 00:00:00');
        }

        $query =
        "SELECT 
            format(FechaEmision, 'yyyy-MM-dd') as x,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN Total 
                ELSE Total * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
        FROM Compras c (nolock)
        where IDUsuario = $this->user_id
        and FechaAlta <= '" . $endDate . "'
        and FechaEmision between '" . $startDate . "' and '" . $endDate . "'
        group by format(FechaEmision, 'yyyy-MM-dd');";

        return DB::connection($this->country)->select($query);
    }

    /**
     * Obtener datos de compras por semana (para currentMonth)
     * Obtiene datos por dia, luego se agrupan en semanas en formatWeeksData
     *
     * @param int $IDMoneda
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array
     */
    public function salesVsBuysWeeks($IDMoneda, ?string $startDate = null, ?string $endDate = null)
    {
        // Usar UTC para evitar problemas de zona horaria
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
            format(FechaEmision, 'yyyy-MM-dd') as x,
            sum(dbo.ObtenerImporteTotalMonedaDelRpt(IDUsuario, 
                CASE WHEN SUBSTRING(Tipo,1,2) <> 'NC' THEN Total 
                ELSE Total * -1 
                END,
            TipoDeCambio, $IDMoneda, IDMoneda, $IDMoneda)) as y
        FROM Compras c (nolock)
        where IDUsuario = $this->user_id
        and FechaAlta <= '" . $endDate . "'
        and FechaEmision between '" . $startDate . "' and '" . $endDate . "'
        group by format(FechaEmision, 'yyyy-MM-dd')
        order by x;";

        return DB::connection($this->country)->select($query);
    }

}
