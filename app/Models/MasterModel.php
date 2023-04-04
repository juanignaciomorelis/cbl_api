<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterModel extends Model{
    
    public function scopeSearch($query, $search){
        return $query->where('Nombre', 'like', "%{$search}%");
    }

    public function scopeSetSelect($query, $select){
        return $query->select($select);
    }
}