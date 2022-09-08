<?php

namespace App\Repositories\Mongo;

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

    public function getPendingPayment($collection_name) {
        return DB::connection('comprobantes')->collection($collection_name)->where([
            ['Saldo', '>', 0], 
            ['Tipo', '!=', 'NCA'], 
            ['Tipo', '!=', 'NCB'], 
            ['Tipo', '!=', 'NCC'], 
            ['Tipo', '!=', 'NCM'], 
            ['Tipo', '!=', 'NCE'], 
            ['Tipo', '!=', 'NCT']])->sum('Saldo');
    }
}