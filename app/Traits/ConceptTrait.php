<?php 
namespace App\Traits;

use Illuminate\Support\Arr;

trait ConceptTrait{

    public function diffCombo($in, $db){
        
        $inCollection = collect(Arr::dot($in));
        $dbCollection = collect(Arr::dot($db));

        if(count($in) > count($db))
            return true;

        if(count($in) < count($db))
            return true;
            
        if(count($in) === count($db))
            return ($inCollection->diff($dbCollection)->count() > 0);
        
        return false;
    }
}
