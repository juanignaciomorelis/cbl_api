<?php

namespace App\Repositories\Mssql;

use App\Models\Heading;

use Illuminate\Support\Arr;


class HeadingRepository extends Heading{
    public function __construct(){
        parent::__construct();
    }
    
    public function getHeadings($queryParams){
        $query = Heading::query()->where('IDRubroPadre', null)->orderBy('Nombre', 'ASC');
        $query = $query->configQuery($queryParams);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);

        return $query;
    }

    
    public function getSubHeagins($queryParams, int $id)
    {
        $query = Heading::where('IDRubroPadre', $id)->orderBy('Nombre', 'ASC');
        $query = $query->configQuery($queryParams);
        if($queryParams['search'] ?? null)
            $query->search($queryParams['search']);
            
        return $query;
    }
    
    public function getHeadingByName(string $name) {
        return Heading::where('Nombre', $name)->first();
    }


    public function getSubHeadingsList(array $ids){
        return Heading::whereIn('IDRubroPadre', $ids)->orderBy('Nombre', 'ASC');
    }


    public function getSubHeadingByName(string $name, $parent){
        return Heading::where([['IDRubroPadre', $parent],['Nombre', $name]])->first();
    }
    
    public function createHeadingWithIdUser($userId, $parentId){
        $query = Heading::create([
            'Nombre' => 'General',
            'Activo' => true,
            'IDRubroPadre' => $parentId,
            'IDUsuario' => $userId
        ]);
        
        return $query;
    }
}