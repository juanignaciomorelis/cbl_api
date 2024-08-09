<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;
use Carbon\Carbon;

class UsuariosRepository
{   
    private  $user_id;
    private  $country;

    public function __construct( int $user_id, string $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function companiesList( $parentID )
    {
        $IdParent = $parentID ? $parentID : $this->user_id;

        $query = Usuario::on($this->country)
                ->select('IDUsuario', 'RazonSocial')
                ->where('IDUsuario', $IdParent)
                ->orWhere('IDUsuarioPadre', $IdParent);

        return $query->where([['Activo', 1],['EstaBloqueado', 0]])->orderBy('FechaAlta', 'asc')
                ->get();
    }

    public function getCompaniesData(mixed $parentID)
    {
        $IdParent = $parentID ? $parentID  : $this->user_id;

        $query = Usuario::on($this->country)
                ->select('IDUsuario', 'Email', 'IDUsuarioPadre')
                ->where('IDUsuario', $this->user_id)
                ->orWhere('IDUsuarioPadre', $IdParent);

        return $query->where([['Activo', 1],['EstaBloqueado', 0]])->orderBy('FechaAlta', 'asc')
                ->get();
    }

    public function setLastLogin()
    {
       return Usuario::on($this->country)
        ->where('IDUsuario', $this->user_id)
        ->update([
            'FechaUltLogin' => date("Y-m-d H:i:s")
        ]);
    }
    
    public function getParentData( int $userID)
    {
        return Usuario::on($this->country)
        ->select('IDUsuario', 'Email', 'IDUsuarioPadre')
        ->where([
            ['IDUsuario', $userID],
            ['IDUsuarioPadre', null],
            ['Activo', 1],
            ['EstaBloqueado', 0]
            ])
        ->orderBy('FechaAlta', 'asc')
        ->get();
    }


    public function getPhone( int $userID)
    {
        return Usuario::on($this->country)
        ->select('Telefono')
        ->where([
            ['IDUsuario', $userID],
            ['IDUsuarioPadre', null],
            ['Activo', 1],
            ['EstaBloqueado', 0]
            ])
        ->get('Telefono');
    }

    /**
     * @param int $userId
     * @param string $country
     * @param string|null $date
     * @return bool
     */
    public static function validateLoadLimitDate(int $userId, string $country, ?string $date): bool
    {
        if ($date) {
            $dateLimitLoad = Usuario::on($country)->where('IDUsuario', $userId)->value('FechaLimiteCarga');
            if ($dateLimitLoad) {
                $date = Carbon::parse($date);
                $dateLimitLoad = Carbon::parse($dateLimitLoad);

                return $date->lt($dateLimitLoad);
            }
        }

        return false;
    }
}