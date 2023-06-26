<?php

namespace App\Repositories\Mssql;

use App\Models\ItemsAttribute;

class ItemsAttributesRepository
{
    public function saveItemAttribute($items){

        
    }

    public function duplicateName($name){
        return ItemsAttribute::duplicateName($name);
    }
}