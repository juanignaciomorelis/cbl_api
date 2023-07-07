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
        $deleted = $this->isDeleted($attribute);
        if (!$deleted) {
            try {
                return Attributes::create([...$attribute, 'IDUsuario' => JWTAuth::id()])->IDAtributo;
            }catch(Exception $e){
                throw new ContabiliumException("SQL_FAILED", $e->getMessage());
            }
        }
        
        return $deleted;
    }


    public function getByName($name){
        return Attributes::duplicateName($name)->first();
    }


    public function isDeleted(array $attribute){
        $response = false;

        $deleted = Attributes::onlyTrashed()->where('Nombre', $attribute['Nombre'])->first();
        if($deleted){
            $deleted->restore();
            $response = $this->getByName($attribute['Nombre'])->IDAtributo;
        }
        
        return $response;        
    }

    public function getAttribute($queryParams){
        $query = Attributes::query()->with('items');
        $query = $query->configQuery($queryParams);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);

        return $query; 
    }
}
