<?php

namespace App\Repositories\Mssql;

use App\Models\PriceHistorical;
use DateTime;
use Illuminate\Database\Eloquent\Collection;

class PriceHistoricalRepository
{

    public function getHistoricalPrices(int $conceptId, DateTime $date): Collection
    {
        return PriceHistorical::where('IDConcepto', $conceptId)
            ->where('Fecha', '<=', $date->format('Y-m-d H:i:s'))
            ->orderBy('Fecha', 'DESC')
            ->get();
    }
}
