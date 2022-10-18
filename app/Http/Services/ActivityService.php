<?php

namespace App\Http\Services;

class ActivityService
{

    public function is_valid($activity)
    {   
        return in_array($activity, config('fillable.activities'));
    }

    public function es_contador($activity)
    {   
        return $activity == 'Soy contador';
    }



}
