<?php

namespace App\Repositories\Mssql;

use Exception;
use App\Models\Attributes;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;

class AttributesRepository
{
    function saveAttribute($attribute)
    {
        if (Attributes::duplicateName($attribute['Nombre'])->first()) {
            return 'The name is already in use';
        }

        $deleted = Attributes::withTrashed()->where('Nombre', $attribute['Nombre'])->first();
        if($deleted) return $deleted->restore();

        if (!$attribute['Descripcion']) {
            unset($attribute['Descripcion']);
        }

        try {
            return Attributes::create([...$attribute, 'IDUsuario' => JWTAuth::id()]);
        }catch(Exception $e){
            throw new ContabiliumException("SQL_FAILED", $e->getMessage());
        }
    }


}
