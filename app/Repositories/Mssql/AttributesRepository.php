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
        
        Attributes::where('IDAtributo', $deleted)->update([...$attribute]);
        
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
        $query = Attributes::query()->with(['items' => fn ($query) => $query->orderBy('Nombre')]);
        $query = $query->configQuery($queryParams);

        if($queryParams['active'] ?? null) $query->where('Activo', $queryParams['active']);

        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);

        return $query->orderBy('Nombre');
    }

    public function getById($id){
        return Attributes::where('IDAtributo',$id)->first();
    }

    public function getByIdWhitItems($id){
        return Attributes::where('IDAtributo',$id)->with(['items' => fn ($query) => $query->orderBy('Nombre')])->first();        
    }

    public function updateAttribute($attribute, $id){
        try {
            return Attributes::where('IDAtributo', $id)->update([...$attribute]);
        } catch (Exception $e) {
            throw new ContabiliumException("SQL_FAILED", $e->getMessage());
        }
    }


    public function isExist($name, $attributeID){
        $exist = Attributes::withTrashed()->where([['Nombre', $name],['IDAtributo','!=', $attributeID]])->first();
        if ($exist) return $exist;
        return false;
    }
    

    public function deleteAttribute($id){
        $attribute = Attributes::find($id);
        return$attribute->delete($id);
    }


    public function activateAttribute($id, $activate){
        return Attributes::where('IDAtributo', $id)->update(['Activo' => $activate]);
    }

    public function getsByIdsWhitItems($ids){
        return Attributes::whereIn('IDAtributo',$ids)->with(['items' => fn ($query) => $query->orderBy('Nombre')]);        
    }
    
    public function getItemAttribute($idAttr, $itemName) {
        return Attributes::join('ItemsAtributos', 'Atributos.IDAtributo', '=', 'ItemsAtributos.IDAtributo')
                ->where('Atributos.IDAtributo', $idAttr)
                ->where('ItemsAtributos.Nombre', $itemName)
                ->first();
    }
}
