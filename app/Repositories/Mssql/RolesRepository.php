<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Rubro;

class RolesRepository
{   
    private $user_id;
    private string $country;

    public function __construct($country, $user_id)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }
}