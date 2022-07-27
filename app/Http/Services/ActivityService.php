<?php

namespace App\Http\Services;

class ActivityService
{

    public function is_valid(string $activity)
    {   
        return in_array($activity, config('fillable.activities'));
    }



}
