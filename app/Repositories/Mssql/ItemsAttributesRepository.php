<?php

namespace App\Repositories\Mssql;

use Exception;
use App\Models\ItemsAttribute;
use App\Exceptions\ContabiliumException;

class ItemsAttributesRepository
{
    public function saveItemAttribute(array $item, int $idAttribute){
        if (!$this->isDeleted($item, $idAttribute)) {
            try {
                return ItemsAttribute::create([...$item, 'IDAtributo' => $idAttribute]);
            }catch(Exception $e){
                throw new ContabiliumException("SQL_FAILED", $e->getMessage());
            } 
        }
        
        return [ 'code' => 'recovered successfully'];
    }

    public function isDeleted(array $item, int $idAttribute){
        $response = false;

        $deleted = ItemsAttribute::onlyTrashed()->where([['Nombre', $item['Nombre']],['IDAtributo', $idAttribute]])->first();
        if ($deleted) {
            $deleted->restore();
            $response = ItemsAttribute::getByName($item['Nombre'], $idAttribute)->first()->IDItemsAtributos;
        }
        return $response;
    }

    public function deleteByAttribute($idAttribute){
        return ItemsAttribute::where('IDAtributo', $idAttribute)->delete();
    }
}