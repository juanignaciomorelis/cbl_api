<?php

namespace App\Repositories\Mssql;

use App\Models\UsuariosAdicionales;
use Illuminate\Support\Facades\DB;

class UsuariosAdicionalesRepository
{   
    private  $user_id;
    private  $country;

    public function __construct( int $user_id, string $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

}